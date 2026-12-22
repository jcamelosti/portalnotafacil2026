<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AcessoCertificadoLog;
use App\Models\Empresa;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Rules\ValidHumanName;
use App\Services\CertificadoDigital\AcessoCertificadoService;
use App\Services\CertificadoDigital\LeitorCertificadoCliente;
use App\Services\Empresas\CadastroEmpresaService;
use App\Utilitarios\Utilitarios;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CertificadoLoginController extends Controller
{
    private const SESSAO_STATE = 'certificado_state';
    public const SESSAO_CERTIFICADO = 'certificado_login';

    /** Curto: outra pessoa pode usar o mesmo navegador em seguida. */
    private const VALIDADE_MINUTOS = 5;

    private AcessoCertificadoService $acessos;

    public function __construct(AcessoCertificadoService $acessos)
    {
        $this->acessos = $acessos;
    }

    /** 1. Site principal: guarda o state e envia o navegador ao host mTLS. */
    public function iniciar(Request $request)
    {
        $url = config('services.certificado_login.url');
        abort_if(blank($url), 404);

        $state = Str::random(40);
        $request->session()->put(self::SESSAO_STATE, $state);

        return redirect()->away(rtrim($url, '/') . route('login.certificado.validar', ['state' => $state], false));
    }

    /**
     * 2. Host mTLS (sem sessão): lê o certificado e devolve um token de uso único.
     * Só confia em variáveis definidas pelo servidor web; cabeçalhos HTTP podem ser forjados.
     */
    public function validar(Request $request, LeitorCertificadoCliente $leitor)
    {
        abort_if(blank(config('services.certificado_login.url')), 404);

        $dados = $request->validate(['state' => ['required', 'string', 'size:40']]);
        $resultado = ['state' => $dados['state'], 'certificado' => null, 'erro' => null];

        if ($request->server('SSL_CLIENT_VERIFY') !== 'SUCCESS') {
            $resultado['erro'] = 'Nenhum certificado digital válido foi apresentado pelo navegador.';
        } else {
            $certificado = $leitor->ler(rawurldecode((string) $request->server('SSL_CLIENT_CERT')));

            if (!$certificado) {
                $resultado['erro'] = 'O certificado apresentado não identifica uma empresa. Utilize um e-CNPJ.';
            } elseif (!ctype_digit($certificado['cnpj'])) {
                $resultado['erro'] = 'O login com certificado ainda não está disponível para CNPJ alfanumérico.';
            } else {
                $resultado['certificado'] = $certificado;
            }
        }

        $token = Str::random(64);
        Cache::put($this->chaveCache($token), $resultado, now()->addMinutes(2));

        return redirect()->away(
            rtrim(config('app.url'), '/') . route('login.certificado.retorno', ['token' => $token], false)
        );
    }

    /** 3. Site principal: confere token e state e decide entre entrar ou pedir identificação. */
    public function retorno(Request $request)
    {
        $state = $request->session()->pull(self::SESSAO_STATE);
        $resultado = Cache::pull($this->chaveCache((string) $request->query('token')));

        if (!is_string($state) || !is_array($resultado) || !hash_equals($state, $resultado['state'])) {
            return $this->falhar('A autenticação com certificado expirou. Tente novamente.');
        }

        if (!$resultado['certificado']) {
            return $this->falhar($resultado['erro']);
        }

        $acesso = $this->acessos->resolver($resultado['certificado']['cnpj']);

        if ($acesso['erro'] && !$acesso['bloqueado']) {
            return $this->falhar($acesso['erro']);
        }

        $request->session()->put(
            self::SESSAO_CERTIFICADO,
            $resultado['certificado'] + ['expira_em' => now()->addMinutes(self::VALIDADE_MINUTOS)->timestamp]
        );

        // Quem tem o certificado pode ser o titular, bloqueado por quem cadastrou a empresa antes.
        if ($acesso['bloqueado']) {
            return redirect()->route('login.certificado.contestar')->withErrors(['certificado' => $acesso['erro']]);
        }

        return $acesso['user']
            ? $this->entrar($request, $acesso['user'])
            : redirect()->route('login.certificado.identificar');
    }

    /** 4. CNPJ sem usuário definido: tela com "criar acesso" e "já tenho conta". */
    public function identificar(Request $request)
    {
        $certificado = $this->certificado($request);

        if (!$certificado || !$this->pendenteDeIdentificacao($certificado['cnpj'])) {
            return $this->falhar('A autenticação com certificado expirou. Tente novamente.');
        }

        // Quem optar por "já tenho conta" volta ao vínculo depois da senha (e do 2FA, se houver).
        $request->session()->put('url.intended', route('login.certificado.vincular'));

        return view('auth.certificado.identificar', [
            'certificado' => $certificado,
            'empresaExiste' => Empresa::where('cpf_cnpj', $certificado['cnpj'])->exists(),
        ]);
    }

    public function criarUsuario(Request $request)
    {
        $certificado = $this->certificado($request);

        if (!$certificado || !$this->pendenteDeIdentificacao($certificado['cnpj'])) {
            return $this->falhar('A autenticação com certificado expirou. Tente novamente.');
        }

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255', new ValidHumanName()],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
        ], [
            'email.unique' => 'Este e-mail já possui cadastro. Use a opção de entrar e vincular o certificado.',
        ]);

        $user = $this->acessos->criarUsuario($certificado['cnpj'], $dados['name'], $dados['email']);
        event(new Registered($user)); // envia o link de verificação de e-mail

        return $this->entrar($request, $user);
    }

    /** CNPJ cadastrado na conta de um terceiro: o portador do certificado pede a análise do suporte. */
    public function contestar(Request $request)
    {
        $certificado = $this->certificado($request);

        return $certificado && Empresa::where('cpf_cnpj', $certificado['cnpj'])->exists()
            ? view('auth.certificado.contestar', ['certificado' => $certificado])
            : $this->falhar('A autenticação com certificado expirou. Tente novamente.');
    }

    public function registrarContestacao(Request $request)
    {
        $certificado = $this->certificado($request);

        if (!$certificado || !Empresa::where('cpf_cnpj', $certificado['cnpj'])->exists()) {
            return $this->falhar('A autenticação com certificado expirou. Tente novamente.');
        }

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255', new ValidHumanName()],
            'email' => ['required', 'string', 'email', 'max:255'],
            'telefone' => ['required', 'string', 'max:20'],
            'mensagem' => ['nullable', 'string', 'max:1000'],
        ]);

        AcessoCertificadoLog::registrar(AcessoCertificadoLog::CONTESTACAO, $certificado['cnpj'], null, $dados);
        $request->session()->forget(self::SESSAO_CERTIFICADO);

        Utilitarios::sendMessage('Contestação de titularidade do CNPJ ' . $certificado['cnpj']
            . ' (confirmada por certificado digital). Veja os dados em Acessos por Certificado, no painel administrativo.');

        return redirect()->route('login')
            ->with('status', 'Contestação registrada. O suporte entrará em contato para confirmar a titularidade.');
    }

    /** 5. Usuário já autenticado por senha confirma o vínculo do CNPJ com a sua conta. */
    public function confirmarVinculo(Request $request)
    {
        $certificado = $this->certificado($request);

        if (!$certificado) {
            return redirect(RouteServiceProvider::HOME);
        }

        $somenteSenha = $this->acessos->alcancaOutrasEmpresas($request->user(), $certificado['cnpj']);
        $empresa = Empresa::where('cpf_cnpj', $certificado['cnpj'])->first();

        // Nada a adicionar nem a vincular: evita uma confirmação sem efeito.
        if ($somenteSenha && $empresa && $this->acessos->podeAcessar($request->user(), $empresa)) {
            $request->session()->forget(self::SESSAO_CERTIFICADO);

            return redirect(RouteServiceProvider::HOME)
                ->with('info', 'Sua conta tem acesso a mais de uma empresa. Por segurança, entre sempre com e-mail e senha.');
        }

        return view('auth.certificado.vincular', [
            'certificado' => $certificado,
            'somenteSenha' => $somenteSenha,
        ]);
    }

    public function vincular(Request $request)
    {
        $certificado = $this->certificado($request);

        if (!$certificado || !$this->pendenteDeIdentificacao($certificado['cnpj'])) {
            return redirect(RouteServiceProvider::HOME);
        }

        abort_if(
            $this->acessos->ehAdmin($request->user()),
            403,
            'Contas administrativas não podem usar login com certificado.'
        );

        $this->acessos->vincular($request->user(), $certificado['cnpj']);
        $request->session()->put(self::SESSAO_CERTIFICADO . '.user_id', $request->user()->id);

        return redirect()->route('login.certificado.concluir');
    }

    /** 6. Já autenticado: cadastra a empresa, se faltar, e leva ao cadastro a completar. */
    public function concluir(Request $request, CadastroEmpresaService $cadastro)
    {
        $certificado = $this->certificado($request);
        $request->session()->forget(self::SESSAO_CERTIFICADO);

        // Só age para quem entrou ou vinculou com este certificado (ex.: login por senha de outra conta na mesma sessão).
        if (!$certificado || (int) ($certificado['user_id'] ?? 0) !== (int) $request->user()->id) {
            return redirect(RouteServiceProvider::HOME);
        }

        $cnpj = $certificado['cnpj'];

        $empresa = Empresa::where('cpf_cnpj', $cnpj)->first()
            ?? $cadastro->criarPorCertificado($request->user(), $cnpj, $certificado['razao_social']);

        if (!$empresa) {
            // Mesma chave usada pela busca por CNPJ: empresas.create abre preenchido.
            $request->session()->put('nova_empresa_prest', [
                'cpf_cnpj' => $cnpj,
                'razao_social' => $certificado['razao_social'],
                'municipio' => '',
                'uf' => '',
            ]);

            return redirect()->route('empresas.create')
                ->with('info', 'Não foi possível consultar os dados da empresa. Complete o cadastro manualmente.');
        }

        if ($empresa->cadastro_pendente && (int) $empresa->user_id === (int) $request->user()->id) {
            return redirect()->route('empresas.edit', $empresa->id)
                ->with('info', 'Empresa adicionada. Confira os dados e complete o cadastro.');
        }

        return redirect(RouteServiceProvider::HOME);
    }

    private function entrar(Request $request, User $user)
    {
        // Lido por RegistrarLoginCertificado (auditoria) e por concluir().
        $request->session()->put(self::SESSAO_CERTIFICADO . '.user_id', $user->id);

        // Mesma sessão que o Fortify usa no login por senha de contas com 2FA.
        if ($user->two_factor_secret) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => false,
                'url.intended' => route('login.certificado.concluir'),
            ]);

            return redirect()->route('two-factor.login');
        }

        Auth::guard('web')->login($user);
        $request->session()->forget('url.intended');
        $request->session()->regenerate();

        return redirect()->route('login.certificado.concluir');
    }

    private function certificado(Request $request): ?array
    {
        $certificado = $request->session()->get(self::SESSAO_CERTIFICADO);

        return is_array($certificado) && $certificado['expira_em'] >= now()->timestamp ? $certificado : null;
    }

    /** Refaz a decisão no POST: a situação do CNPJ pode ter mudado com a tela aberta. */
    private function pendenteDeIdentificacao(string $cnpj): bool
    {
        $acesso = $this->acessos->resolver($cnpj);

        return !$acesso['user'] && !$acesso['erro'];
    }

    private function falhar(string $mensagem)
    {
        return redirect()->route('login')->withErrors(['certificado' => $mensagem]);
    }

    private function chaveCache(string $token): string
    {
        return 'certificado-login:' . hash('sha256', $token);
    }
}
