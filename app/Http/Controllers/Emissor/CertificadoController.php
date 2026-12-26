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
            'password' => 'required|between:4,100|confirmed'
        );
        $messages = array(
            'empresa_id' => 'Informe a Empresa',
            'password.required' => 'É necessário informar a Senha do Certificado.',
            'password.between' => 'A senha deve possui de 4 a 100 digitos.',
            'password.confirmed' => 'As Senhas não coincidem. Redigite-as',
        );

        $validator = Validator::make($data, $rules, $messages);

        if ($validator->fails()) {
            return redirect()->route('empresas-certificados.create')->withErrors($validator);
        }else{
            $empresa = $this->empresaModel->find($request->get('empresa_id'));

            if($request->hasFile('certificado')){
                $certificado = $request->file('certificado');
                $nameArquivo = preg_replace('/[^0-9]/', '', $empresa->cpf_cnpj).'.'.$certificado->getClientOriginalExtension();
                $destinationPath = storage_path('/certificados/');
                $certificado->move($destinationPath, $nameArquivo);
                $caminhoCertificado = storage_path('/certificados/').$nameArquivo;
                $dadosCertificado = CertificadoDigital::lerDadosCertificado($caminhoCertificado, $request->get('password'));

                if(isset($dadosCertificado['data_validade'])){
                    $novoCertificado = $this->certificadoModel->create([
                        'user_id' => Auth::user()->id,
                        'empresa_id' => $request->get('empresa_id'),
                        'razao_social' =>  $dadosCertificado['razao_social'],
                        'senha' => Certificado::valorParaGravarSenha($request->get('password')),
                        'arquivo' => $nameArquivo,
                        'data_validade' => $dadosCertificado['data_validade']
                    ]);

                    $novoCertificado->garantirSenhaGravada($request->get('password'));

                    $this->gerarPem($empresa, $caminhoCertificado, $request->get('password'));

                    session()->flash('message', 'Cadastro de Certificado realizado com sucesso.');
                    return redirect()->route('empresas-certificados.index');
                }else{
                    return redirect()->route('empresas-certificados.create')->withErrors($dadosCertificado);
                }
            }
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
                'password' => 'required|between:4,100|confirmed'
            );
            $messages = array(
                'empresa_id' => 'Informe a Empresa',
                'password.required' => 'É necessário informar a Senha do Certificado.',
                'password.between' => 'A senha deve possui de 4 a 100 digitos.',
                'password.confirmed' => 'As Senhas não coincidem. Redigite-as',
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
                    $destinationPath = storage_path('certificados/');
                    $certificado->move($destinationPath, $nameArquivo);
                    $caminhoCertificado = storage_path('certificados/').$nameArquivo;
                 
                    $dadosCertificado = CertificadoDigital::lerDadosCertificado($caminhoCertificado, $request->get('password'));
                    
                    if(isset($dadosCertificado['data_validade'])){
                        $certificadoUpd->update([
                            'razao_social' =>  $dadosCertificado['razao_social'],
                            'senha' => Certificado::valorParaGravarSenha($request->get('password')),
                            'arquivo' => $nameArquivo,
                            'data_validade' => $dadosCertificado['data_validade']
                        ]);

                        $certificadoUpd->garantirSenhaGravada($request->get('password'));
                        
                        $this->gerarPem($empresa, $caminhoCertificado, $request->get('password'));
                        
                        session()->flash('message', 'Registro Atualizado com Sucesso.');
                        return redirect()->route('empresas-certificados.edit', $certificadoUpd->id)->withErrors($dadosCertificado);
                    }else{
                        
                        session()->flash('danger', 'Não foi possível atualizar o certificado.');
                        return redirect()->route('empresas-certificados.edit', $certificadoUpd->id)->withErrors($dadosCertificado);
                    }
                }
            }
        }catch(\Exception $e){
            dd($e->getMessage());
            session()->flash('danger', 'Não foi possível atualizar o certificado.');
            return redirect()->route('empresas-certificados.edit', $certificadoUpd->id);
        }
    }

    protected function gerarPem($empresa, $caminhoCertificado, $senhaCertificado){
        try{
            $oCert = new CommonCertificado();
                    
            if(getenv("AMBIENTE_PRODUCAO") == 0){
                $oCert->pathCerts = getenv("CAMINHO_CERTIFICADO_LOCAL");
            }else{
                $oCert->pathCerts = getenv("CAMINHO_CERTIFICADO_PROD");
            }

            $oCert->cnpj = $empresa->cpf_cnpj;
            $oCert->loadPfxFile(
                $caminhoCertificado,
                $senhaCertificado
            );

            $oCert->signXML('<root><item>1</item></root>', 'root');
        }catch(\Exception $e){
            dd($e->getMessage());
        }
    }
}
