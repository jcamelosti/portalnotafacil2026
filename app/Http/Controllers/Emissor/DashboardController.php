<?php

namespace App\Http\Controllers\Emissor;

use App\Business\NotasBO;
use App\Http\Controllers\Controller;
use App\Models\Certificado;
use App\Models\CreditoUser;
use App\Models\Empresa;
use App\Models\EmpresaCompartilhada;
use App\Models\License;
use App\Models\NotaEmitida;
//use App\Models\NotaEmitida;
use App\Models\PlanoVariacao;
use App\Models\Servico;
use App\Utilitarios\Utilitarios;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    private $empresaModel;
    private $empresa;
    private $creditoUserModel;
    private $empresaCompartilhadaModel;
    private $variacaoPlanoModel;
    private $notasEmitidas;

    public function __construct(
        Empresa $empresaModel, 
        CreditoUser $creditoUserModel, 
        EmpresaCompartilhada $empresaCompartilhadaModel, 
        PlanoVariacao $variacaoPlanoModel, 
        NotaEmitida $notasEmitidas
    ){
        $this->empresaModel = $empresaModel;
        $this->creditoUserModel = $creditoUserModel;
        $this->empresaCompartilhadaModel = $empresaCompartilhadaModel;
        $this->variacaoPlanoModel = $variacaoPlanoModel;
        $this->notasEmitidas = $notasEmitidas;
    }

    public function index(){
        $sessionData = Session::get('empresa_selecionada');
        $this->empresa = $this->empresaModel->find($sessionData);

        if(is_null($this->empresa)){
            return redirect('/c');
        }

        /*$notasEmitidas = NotaEmitida::whereMonth('created_at', '=', date('m'))
            ->where('empresa_id', $this->empresa->id)
            ->count();          

        $notasCanceladas = NotaEmitida::whereMonth('created_at', '=', date('m'))
            ->where('cancelada', 1)
            ->where('empresa_id', $this->empresa->id)
            ->count();
        
        $notasEmitidasTotal = NotaEmitida::
            where('empresa_id', $this->empresa->id)
            ->count();          

        $notasCanceladasTotal = NotaEmitida::
            where('cancelada', 1)
            ->where('empresa_id', $this->empresa->id)
            ->count();

        $notas = NotaEmitida::where('empresa_id', $this->empresa->id)
            ->orderBy('num_nfse', 'desc')
            ->take(4)
            ->get();

        if($this->empresa->is_mei == 1){
            $this->empresa->regime_esp_tributacao = 5;
        }else{
            $dados = Utilitarios::consultarEmpresaCNPJ($this->empresa->cpf_cnpj);
        }
        $this->empresa->save();*/

        $certificadoCliente = Certificado::where('empresa_id', Session::get('empresa_selecionada'))
            ->first();

        if(is_null($certificadoCliente)){
            session()->flash('danger', 'Opss! A empresa não possui um Certificado Digital válido cadastrado. Não é possível consultar ou emitir notas.');
            return redirect()->route('empresas-certificados.index', [
                'empresa_id' => Session::get('empresa_selecionada')
            ]);
        }else{
            if ($certificadoCliente && Carbon::parse($certificadoCliente->data_validade)->lte(Carbon::today())) {
                session()->flash('danger', 'Opss! Certificado Digital Vencido. Edite e adicione o novo certificado.');
                return redirect()->route('empresas-certificados.index', [
                    'empresa_id' => Session::get('empresa_selecionada')
                ]);
            }
        }

        // MEI emite pela NFS-e Nacional: as notas ficam em `servicos` (chave_nfse preenchida).
        // Demais empresas: `notas_emitidas`.
        $ehMei = (int) $this->empresa->is_mei === 1;
        $dados = $ehMei
            ? $this->dadosPainelMei($this->empresa->id)
            : $this->dadosPainelPadrao($this->empresa->id);

        return view('dashboard_cliente')->with(array_merge([
            'empresa' => $this->empresa,
            'ehMei' => $ehMei,
            'certificado' => $certificadoCliente,
        ], $dados));
    }

    /**
     * Painel de empresa não MEI: notas_emitidas.
     */
    private function dadosPainelPadrao(int $empresaId): array
    {
        $inicioMes = Carbon::now()->startOfMonth();

        $resumo = NotaEmitida::where('empresa_id', $empresaId)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN created_at >= ? AND cancelada = '0' THEN 1 ELSE 0 END) AS emitidas_mes", [$inicioMes])
            ->selectRaw("COALESCE(SUM(CASE WHEN created_at >= ? AND cancelada = '0' THEN valor ELSE 0 END), 0) AS valor_mes", [$inicioMes])
            ->selectRaw("SUM(CASE WHEN created_at >= ? AND cancelada <> '0' THEN 1 ELSE 0 END) AS canceladas_mes", [$inicioMes])
            ->first();

        $notas = NotaEmitida::with('tomador')
            ->where('empresa_id', $empresaId)
            ->orderBy('id', 'desc')
            ->paginate(10);

        return compact('resumo', 'notas');
    }

    /**
     * Painel de empresa MEI: servicos com NFS-e Nacional emitida (chave_nfse).
     */
    private function dadosPainelMei(int $empresaId): array
    {
        $inicioMes = Carbon::now()->startOfMonth();
        $emitida = "(chave_nfse IS NOT NULL AND chave_nfse <> '')";

        $resumo = Servico::where('empresa_id', $empresaId)
            ->selectRaw("SUM(CASE WHEN {$emitida} THEN 1 ELSE 0 END) AS total")
            ->selectRaw("SUM(CASE WHEN {$emitida} AND COALESCE(data_emissao, created_at) >= ? THEN 1 ELSE 0 END) AS emitidas_mes", [$inicioMes->toDateString()])
            ->selectRaw("COALESCE(SUM(CASE WHEN {$emitida} AND COALESCE(data_emissao, created_at) >= ? THEN valor_servico ELSE 0 END), 0) AS valor_mes", [$inicioMes->toDateString()])
            ->selectRaw("SUM(CASE WHEN NOT {$emitida} THEN 1 ELSE 0 END) AS pendentes")
            ->first();

        $notas = Servico::with(['tomador', 'empresa_cliente'])
            ->where('empresa_id', $empresaId)
            ->whereNotNull('chave_nfse')
            ->where('chave_nfse', '<>', '')
            ->orderBy('id', 'desc')
            ->paginate(10);

        return compact('resumo', 'notas');
    }

    public function dashboard(){
        $userId = Auth::user()->id;
        $credito = $this->creditoUserModel->where('user_id', Auth::user()->id)->first();
        $empresas = $this->empresaModel
            ->where(function($q) use ($userId) {
                $q->where('user_id', $userId)
                ->orWhereExists(function($sub) use ($userId) {
                    $sub->select(DB::raw(1))
                        ->from('empresas_compartilhadas')
                        ->whereColumn('empresas_compartilhadas.empresa_id', 'empresas.id')
                        ->where('empresas_compartilhadas.solicitante_user_id', $userId)
                        ->where('empresas_compartilhadas.autorizado', 'S');
                });
            })
            ->get();

        $temLicencaValida = true;
        $license = null;

        $liberarCompartilhamentoEmpresa = $this->empresaCompartilhadaModel
            ->where('proprietario_user_id', Auth::user()->id)
            ->where('autorizado', 'N')->count();
        
        if($empresas->count() == 1){
            $license = License::whereDate('validate', '>=', DB::raw('CURDATE()'))
                ->where('empresa_id', $empresas->first()->id)->first();
            
            $temLicencaValida = true;
            $hj = date('Y-m-d');

            if(is_null($license)){
                $temLicencaValida = false;
            }else{
                if ($hj > $license->validate) {
                    $temLicencaValida = false;
                }
            }

            if(!$temLicencaValida){
                $license = License::whereDate('validate', '<=', DB::raw('CURDATE()'))
                    ->where('empresa_id', $empresas->first()->id)->first();
            }
        }

        // Várias empresas: quantas não possuem licença válida (mesmo critério do caso de empresa única)
        $qtdEmpresasLicencaVencida = 0;
        if ($empresas->count() > 1) {
            $idsEmpresas = $empresas->pluck('id');
            $idsComLicencaValida = License::whereIn('empresa_id', $idsEmpresas)
                ->whereDate('validate', '>=', Carbon::today())
                ->distinct()
                ->pluck('empresa_id');

            $qtdEmpresasLicencaVencida = $idsEmpresas->diff($idsComLicencaValida)->count();
        }

        /*$dados_faturamento = auth()->user()->cliente?->cpf_cnpj;
        if (
            !$dados_faturamento ||
            //empty($dados_faturamento->dt_nasc) ||
            empty($dados_faturamento->cpf_cnpj) ||
            empty($dados_faturamento->cep) ||
            empty($dados_faturamento->numero) ||
            empty($dados_faturamento->endereco) ||
            empty($dados_faturamento->bairro) ||
            empty($dados_faturamento->cidade_id) ||
            empty($dados_faturamento->telefone1)
        ) {
            return redirect()
                ->route('dados-faturamento.form')
                ->with('error', 'Complete seus dados cadastrais.');
        }*/

         //Plano do Reajuste
        $valorPlano = $this->variacaoPlanoModel->where('plano_id', 4)->get();
        $cores = [
            0 => 'indigo',
            1 => 'green',
            2 => 'orange',
            3 => 'blue',
            4 => 'red',
            5 => 'yellow'
        ];

        shuffle($cores);

        // Banner de renovação: certificado que vence primeiro entre as empresas do usuário
        $certificadoRenovacao = Certificado::whereIn('empresa_id', $empresas->pluck('id'))
            ->whereNotNull('data_validade')
            ->whereDate('data_validade', '<=', Carbon::today()->addDays(60))
            ->orderBy('data_validade')
            ->first();

        $diasVencimentoCertificado = $certificadoRenovacao
            ? Carbon::today()->diffInDays(Carbon::parse($certificadoRenovacao->data_validade), false)
            : null;

        return view('dashboard')->with([
            'certificadoRenovacao' => $certificadoRenovacao,
            'diasVencimentoCertificado' => $diasVencimentoCertificado,
            'credito' => $credito,
            'temLicencaValida' => $temLicencaValida,
            'qtdEmpresasLicencaVencida' => $qtdEmpresasLicencaVencida,
            'license' => $license,
            'empresa' => $empresas->first(),
            'quantCompartilhamentosSolicitados' => $liberarCompartilhamentoEmpresa,
            'variacaoPlanos' => $valorPlano,
            'cores' => $cores,
            'empresas' => $empresas
        ]);
    }

    public function pagamentoRealizado(){
        return view('confirmacao-pagamento-realizado');
    }
}
