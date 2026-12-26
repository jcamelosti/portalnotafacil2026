<?php

namespace App\Http\Controllers\Emissor;

use App\Http\Controllers\Controller;
use App\Models\Certificado;
use App\Models\Empresa;
use App\Utilitarios\CertificadoDigital;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use NFePHP\Common\Certificado as CommonCertificado;

class CertificadoController extends Controller
{
    private $certificadoModel;
    private $empresaModel;

    //Injetado TypeHint
    public function __construct(Certificado $certificadoModel, Empresa $empresaModel)
    {
        $this->certificadoModel = $certificadoModel;
        $this->empresaModel = $empresaModel;
    }

    public function index(Request $request)
    {
        $empresasList = $this->empresaModel
            ->empresasList(Auth::user()->id);
     
        $campos = $request->all();

        $userId = Auth::id();

        /*$certificados = $this->certificadoModel
            ->where(function($query) use($campos) {
                if(isset($campos['empresa_id']) && $campos['empresa_id'] != '0'){
                    $query->where('id', $campos['empresa_id']);
                }
            })
            ->where('user_id', Auth::user()->id)
            ->orderBy('razao_social', 'ASC')
            ->paginate();*/

        // Certificados das empresas próprias ou compartilhadas com o usuário
        $acessiveis = $this->certificadoModel
            ->whereExists(function ($q) use ($userId) {
                $q->select(DB::raw(1))
                    ->from('empresas')
                    ->whereColumn('empresas.id', 'certificados.empresa_id')
                    ->where(function ($empresa) use ($userId) {
                        // Empresa pertence ao usuário
                        $empresa->where('empresas.user_id', $userId)

                            // Ou empresa compartilhada com o usuário
                            ->orWhereExists(function ($sub) use ($userId) {
                                $sub->select(DB::raw(1))
                                    ->from('empresas_compartilhadas')
                                    ->whereColumn(
                                        'empresas_compartilhadas.empresa_id',
                                        'empresas.id'
                                    )
                                    ->where(
                                        'empresas_compartilhadas.solicitante_user_id',
                                        $userId
                                    )
                                    ->where('empresas_compartilhadas.autorizado', 'S');
                            });
                    });
            });

        // Indicadores: sobre todos os certificados acessíveis, sem o filtro da pesquisa
        $hoje = Carbon::today()->toDateString();
        $resumo = (clone $acessiveis)->toBase()
            ->selectRaw(
                'COUNT(*) AS total,
                 COALESCE(SUM(CASE WHEN data_validade >= ? THEN 1 ELSE 0 END), 0) AS validos,
                 COALESCE(SUM(CASE WHEN data_validade >= ? AND data_validade <= ? THEN 1 ELSE 0 END), 0) AS vencendo,
                 COALESCE(SUM(CASE WHEN data_validade < ? THEN 1 ELSE 0 END), 0) AS vencidos',
                [$hoje, $hoje, Carbon::today()->addDays(30)->toDateString(), $hoje]
            )
            ->first();

        // '' e '0' = "Selecione a Empresa" (todas)
        $empresaFiltro = !empty($campos['empresa_id']) ? $campos['empresa_id'] : null;

        $certificados = (clone $acessiveis)
            ->with('empresa')
            ->when($empresaFiltro, function ($query) use ($empresaFiltro) {
                $query->where('empresa_id', $empresaFiltro);
            })
            ->orderBy('razao_social', 'ASC')
            ->paginate()
            ->withQueryString();

        return view('certificados.index')->with([
            'certificados' => $certificados,
            'empresasList' => $empresasList,
            'resumo' => $resumo,
            'empresaFiltro' => $empresaFiltro,
        ]);
    }

    /**
     * Painel de vencimento dos certificados de todas as empresas
     * que o usuário possui ou que foram compartilhadas com ele.
     */
    public function vencimentos(Request $request)
    {
        $userId = Auth::id();
        $hoje = Carbon::today();

        $filtrosValidos = ['30', '60', '90', 'vencidos', 'sem', 'todos'];
        $filtro = in_array($request->get('filtro'), $filtrosValidos, true)
            ? $request->get('filtro')
            : '60';

        $empresas = $this->empresaModel
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->orWhereExists(function ($sub) use ($userId) {
                        $sub->select(DB::raw(1))
                            ->from('empresas_compartilhadas')
                            ->whereColumn('empresas_compartilhadas.empresa_id', 'empresas.id')
                            ->where('empresas_compartilhadas.solicitante_user_id', $userId)
                            ->where('empresas_compartilhadas.autorizado', 'S');
                    });
            })
            ->orderBy('razao_social')
            ->get();

        // Se a empresa tiver mais de um certificado, vale o de maior validade
        $certificados = $this->certificadoModel
            ->whereIn('empresa_id', $empresas->pluck('id'))
            ->whereNotNull('data_validade')
            ->orderBy('data_validade', 'desc')
            ->get()
            ->unique('empresa_id')
            ->keyBy('empresa_id');

        $linhas = $empresas->map(function ($empresa) use ($certificados, $hoje) {
            $certificado = $certificados->get($empresa->id);
            $dias = $certificado
                ? $hoje->diffInDays($certificado->data_validade, false)
                : null;

            if (is_null($dias)) {
                $situacao = 'sem';
            } elseif ($dias < 0) {
                $situacao = 'vencido';
            } elseif ($dias <= 30) {
                $situacao = 'critico';
            } elseif ($dias <= 90) {
                $situacao = 'atencao';
            } else {
                $situacao = 'ok';
            }

            return (object) [
                'empresa' => $empresa,
                'certificado' => $certificado,
                'dias' => $dias,
                'situacao' => $situacao,
            ];
        });

        $resumo = [
            'vencido' => $linhas->where('situacao', 'vencido')->count(),
            'critico' => $linhas->where('situacao', 'critico')->count(),
            'atencao' => $linhas->where('situacao', 'atencao')->count(),
            'ok' => $linhas->where('situacao', 'ok')->count(),
            'sem' => $linhas->where('situacao', 'sem')->count(),
        ];

        $linhas = $linhas->filter(function ($linha) use ($filtro) {
            switch ($filtro) {
                case 'todos':
                    return true;
                case 'sem':
                    return $linha->situacao === 'sem';
                case 'vencidos':
                    return $linha->situacao === 'vencido';
                default: // 30, 60, 90: vencidos + vencendo dentro do prazo
                    return !is_null($linha->dias) && $linha->dias <= (int) $filtro;
            }
        });

        // Mais urgentes primeiro; empresas sem certificado no final
        $linhas = $linhas->sortBy(function ($linha) {
            return is_null($linha->dias) ? PHP_INT_MAX : $linha->dias;
        })->values();

        return view('certificados.vencimentos', compact('linhas', 'resumo', 'filtro'));
    }

    public function create()
    {
        $empresas = ['' => 'Selecione a Empresa'] + $this->empresaModel
                ->where('user_id', Auth::user()->id)
                ->orderBy('razao_social', 'asc')
                ->pluck('razao_social', 'id')
                ->all();

        return view('certificados.criar', compact('empresas'));
    }

    public function store(Request $request)
    {
        $data = $request->all();

        // Só empresa própria ou compartilhada: o arquivo é gravado em disco com o CNPJ dela.
        if ($request->filled('empresa_id')
            && !$this->empresaModel->acessivelPor(Auth::id())->whereKey($request->get('empresa_id'))->exists()) {
            abort(403, 'Você não possui permissão para acessar esta empresa.');
        }

        $certificado = $this->certificadoModel
            //->where('user_id', Auth::user()->id)
            ->where('empresa_id', $data['empresa_id'] ?? null)
            ->first();

        if($certificado){
            session()->flash('danger', 'Já existe um certificado cadastrado para esta empresa. Altere o certificado existente ou exclua-o para cadastrar um novo.');
            return redirect()->route('empresas-certificados.index');   
        }

        $rules = array(
            'empresa_id' => 'required',
            'password' => 'required|between:4,100|confirmed',
            // Sem arquivo (ou upload recusado pelo PHP por tamanho) a tela ficava em branco
            'certificado' => 'required|file'
        );
        $messages = array(
            'empresa_id' => 'Informe a Empresa',
            'password.required' => 'É necessário informar a Senha do Certificado.',
            'password.between' => 'A senha deve possui de 4 a 100 digitos.',
            'password.confirmed' => 'As Senhas não coincidem. Redigite-as',
            'certificado.required' => 'Selecione o arquivo do certificado.',
            'certificado.file' => 'Selecione o arquivo do certificado.',
            'certificado.uploaded' => 'Não foi possível receber o arquivo do certificado (ele pode ser grande demais). Tente novamente.',
        );

        $validator = Validator::make($data, $rules, $messages);

        if ($validator->fails()) {
            return redirect()->route('empresas-certificados.create')->withErrors($validator);
        }else{
            $empresa = $this->empresaModel->find($request->get('empresa_id'));

            if($request->hasFile('certificado')){
                $certificado = $request->file('certificado');
                $nameArquivo = preg_replace('/[^0-9]/', '', $empresa->cpf_cnpj).'.'.$certificado->getClientOriginalExtension();
                $conteudoPfx = (string) file_get_contents($certificado->getRealPath());
                $senha = $request->get('password');

                // Valida antes de gravar qualquer coisa
                $dadosCertificado = CertificadoDigital::lerDadosCertificadoConteudo($conteudoPfx, $senha);

                if(isset($dadosCertificado['data_validade'])){
                    try {
                        $valorConteudo = Certificado::valorParaGravarConteudo($conteudoPfx);

                        DB::transaction(function () use ($request, $dadosCertificado, $senha, $nameArquivo, $conteudoPfx, $valorConteudo) {
                            $novoCertificado = $this->certificadoModel->create([
                                'user_id' => Auth::user()->id,
                                'empresa_id' => $request->get('empresa_id'),
                                'razao_social' =>  $dadosCertificado['razao_social'],
                                'senha' => Certificado::valorParaGravarSenha($senha),
                                'arquivo' => $nameArquivo,
                                'arquivo_conteudo' => $valorConteudo,
                                'data_validade' => $dadosCertificado['data_validade']
                            ]);

                            $novoCertificado->garantirSenhaGravada($senha);
                            $novoCertificado->garantirConteudoGravado($conteudoPfx);
                        });
                    } catch (\RuntimeException $e) {
                        Log::critical('Falha ao gravar o certificado.', ['empresa_id' => $empresa->id, 'motivo' => $e->getMessage()]);
                        session()->flash('danger', 'Não foi possível gravar o certificado. Tente novamente ou fale com o suporte.');
                        return redirect()->route('empresas-certificados.create');
                    }

                    $this->gravarArquivoDisco($certificado, $nameArquivo);

                    $this->gerarPem($empresa, $conteudoPfx, $senha);

                    session()->flash('message', 'Cadastro de Certificado realizado com sucesso.');
                    return redirect()->route('empresas-certificados.index');
                }else{
                    return redirect()->route('empresas-certificados.create')->withErrors($dadosCertificado);
                }
            }

            // Segurança: nunca terminar sem resposta (a validação já exige o arquivo)
            return redirect()->route('empresas-certificados.create')
                ->withErrors(['certificado' => 'Selecione o arquivo do certificado.']);
        }
    }

     /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $userId = Auth::id();
        
        /*$certificado = $this->certificadoModel
            //->where('user_id', Auth::user()->id)
            ->find($id);*/

        $certificado = $this->certificadoModel
        ->whereExists(function ($q) use ($userId) {
            $q->select(DB::raw(1))
                ->from('empresas')
                ->whereColumn('empresas.id', 'certificados.empresa_id')
                ->where(function ($empresa) use ($userId) {
                    $empresa->where('empresas.user_id', $userId)
                        ->orWhereExists(function ($sub) use ($userId) {
                            $sub->select(DB::raw(1))
                                ->from('empresas_compartilhadas')
                                ->whereColumn(
                                    'empresas_compartilhadas.empresa_id',
                                    'empresas.id'
                                )
                                ->where('empresas_compartilhadas.solicitante_user_id', $userId)
                                ->where('empresas_compartilhadas.autorizado', 'S');
                        });
                });
        })
        ->find($id);

        // Inexistente ou de empresa sem acesso: antes a view quebrava com erro 500
        abort_if(!$certificado, 404);

        $certificado->load('empresa');

        $empresas = ['' => 'Selecione a Empresa'] + $this->empresaModel
            ->where('user_id', Auth::user()->id)
            ->orderBy('razao_social', 'asc')
            ->pluck('razao_social', 'id')
            ->all();

        return view('certificados.editar', compact('certificado', 'empresas'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $data = $request->all();
        $userId = Auth::id();

        //$certificadoUpd = $this->certificadoModel->find($id);
        $certificadoUpd = $this->certificadoModel->whereExists(function ($q) use ($userId) {
            $q->select(DB::raw(1))
                ->from('empresas')
                ->whereColumn('empresas.id', 'certificados.empresa_id')
                ->where(function ($empresa) use ($userId) {
                    $empresa->where('empresas.user_id', $userId)
                        ->orWhereExists(function ($sub) use ($userId) {
                            $sub->select(DB::raw(1))
                                ->from('empresas_compartilhadas')
                                ->whereColumn(
                                    'empresas_compartilhadas.empresa_id',
                                    'empresas.id'
                                )
                                ->where('empresas_compartilhadas.solicitante_user_id', $userId)
                                ->where('empresas_compartilhadas.autorizado', 'S');
                        });
                });
        })
        ->find($id);

        if(!$certificadoUpd){
            session()->flash('danger', 'Não foi possível atualizar o certificado.');
            return redirect()->route('empresas-certificados.index');
        }

        try{
            $rules = array(
                'empresa_id' => 'required',
                'password' => 'required|between:4,100|confirmed',
                // Sem arquivo (ou upload recusado pelo PHP por tamanho) a tela ficava em branco
                'certificado' => 'required|file'
            );
            $messages = array(
                'empresa_id' => 'Informe a Empresa',
                'password.required' => 'É necessário informar a Senha do Certificado.',
                'password.between' => 'A senha deve possui de 4 a 100 digitos.',
                'password.confirmed' => 'As Senhas não coincidem. Redigite-as',
                'certificado.required' => 'Selecione o arquivo do certificado.',
                'certificado.file' => 'Selecione o arquivo do certificado.',
                'certificado.uploaded' => 'Não foi possível receber o arquivo do certificado (ele pode ser grande demais). Tente novamente.',
            );

            $validator = Validator::make($data, $rules, $messages);
            
            if ($validator->fails()) {
                session()->flash('danger', 'Não foi possível atualizar o certificado.');
                return redirect()->route('empresas-certificados.edit', $certificadoUpd->id)->withErrors($validator);
            }else{
                // Sempre a empresa do certificado editado: o empresa_id enviado poderia apontar para outra.
                $empresa = $this->empresaModel->find($certificadoUpd->empresa_id);

                if($request->hasFile('certificado')){
                    $certificado = $request->file('certificado');
                    $nameArquivo = preg_replace('/[^0-9]/', '', $empresa->cpf_cnpj).'.'.$certificado->getClientOriginalExtension();
                    $conteudoPfx = (string) file_get_contents($certificado->getRealPath());
                    $senha = $request->get('password');

                    // Valida antes de gravar: um upload inválido não pode substituir o certificado atual
                    $dadosCertificado = CertificadoDigital::lerDadosCertificadoConteudo($conteudoPfx, $senha);

                    if(isset($dadosCertificado['data_validade'])){
                        try {
                            $valorConteudo = Certificado::valorParaGravarConteudo($conteudoPfx);

                            DB::transaction(function () use ($certificadoUpd, $dadosCertificado, $senha, $nameArquivo, $conteudoPfx, $valorConteudo) {
                                $certificadoUpd->update([
                                    'razao_social' =>  $dadosCertificado['razao_social'],
                                    'senha' => Certificado::valorParaGravarSenha($senha),
                                    'arquivo' => $nameArquivo,
                                    'arquivo_conteudo' => $valorConteudo,
                                    'data_validade' => $dadosCertificado['data_validade']
                                ]);

                                $certificadoUpd->garantirSenhaGravada($senha);
                                $certificadoUpd->garantirConteudoGravado($conteudoPfx);
                            });
                        } catch (\RuntimeException $e) {
                            Log::critical('Falha ao gravar o certificado.', ['certificado_id' => $certificadoUpd->id, 'motivo' => $e->getMessage()]);
                            session()->flash('danger', 'Não foi possível gravar o certificado. Tente novamente ou fale com o suporte.');
                            return redirect()->route('empresas-certificados.edit', $certificadoUpd->id);
                        }

                        $this->gravarArquivoDisco($certificado, $nameArquivo);

                        $this->gerarPem($empresa, $conteudoPfx, $senha);
                        
                        session()->flash('message', 'Registro Atualizado com Sucesso.');
                        return redirect()->route('empresas-certificados.edit', $certificadoUpd->id)->withErrors($dadosCertificado);
                    }else{
                        
                        session()->flash('danger', 'Não foi possível atualizar o certificado.');
                        return redirect()->route('empresas-certificados.edit', $certificadoUpd->id)->withErrors($dadosCertificado);
                    }
                }

                // Segurança: nunca terminar sem resposta (a validação já exige o arquivo)
                return redirect()->route('empresas-certificados.edit', $certificadoUpd->id)
                    ->withErrors(['certificado' => 'Selecione o arquivo do certificado.']);
            }
        }catch(\Exception $e){
            // A mensagem fica só no log: pode conter caminho ou detalhe interno
            Log::error('Erro ao atualizar o certificado.', [
                'certificado_id' => $certificadoUpd->id,
                'empresa_id' => $certificadoUpd->empresa_id,
                'erro' => $e->getMessage(),
            ]);
            session()->flash('danger', 'Não foi possível atualizar o certificado.');
            return redirect()->route('empresas-certificados.edit', $certificadoUpd->id);
        }
    }

    /**
     * Grava o .pfx em storage/certificados enquanto CERTIFICADO_GRAVAR_ARQUIVO_DISCO=true
     * (rede de segurança da transição para o banco). Só depois de validado e salvo no banco.
     */
    protected function gravarArquivoDisco($arquivoEnviado, string $nameArquivo): void
    {
        if (!config('certificados.gravar_arquivo_disco')) {
            return;
        }

        $arquivoEnviado->move(storage_path('certificados/'), $nameArquivo);
    }

    protected function gerarPem($empresa, $conteudoPfx, $senhaCertificado){
        try{
            $oCert = new CommonCertificado();
            $oCert->pathCerts = Certificado::pastaCertificados();
            $oCert->cnpj = $empresa->cpf_cnpj;
            $oCert->loadPfx(
                $conteudoPfx,
                $senhaCertificado
            );

            $oCert->signXML('<root><item>1</item></root>', 'root');
        }catch(\Exception $e){
            // O certificado já foi validado e salvo; os .pem são regerados a cada uso
            // (loadPfx), então uma falha aqui não impede o cadastro.
            Log::warning('Não foi possível gerar os .pem do certificado após o cadastro.', [
                'empresa_id' => $empresa->id,
                'erro' => $e->getMessage(),
            ]);
        }
    }
}
