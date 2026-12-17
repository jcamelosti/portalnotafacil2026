<?php

namespace App\Http\Controllers\Emissor;

use App\Business\NotasBO;
use App\Http\Controllers\Controller;
use App\Http\Requests\NotaCreateRequest;
use App\Jobs\ImportarServicosPrestadosJob;
use App\Models\Certificado;
use App\Models\ClassificacaoTributaria;
use App\Models\CorrelacaoTribMunTribNac;
use App\Models\CorrelacaoTribNacNbs;
use App\Models\CstIbsCbs;
use App\Models\Empresa;
use App\Models\EmpresaAtividade;
use App\Models\EmpresaNbs;
use App\Models\IndOpIbsCbs;
use App\Models\Moeda;
use App\Models\Municipio;
use App\Models\Nbs;
use App\Models\NotaEmitida;
use App\Models\Pais;
use App\Models\Tomador;
use App\Models\Uf;
use App\Services\EmissorAmbienteNacionalService;
use App\Services\EmissorNotaService;
use App\Services\FocuNfe\FocunfseService;
use App\Services\FocuNfe\GerarDadosNfseService;
use App\Services\NotaFiscalAuthorization;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

use function PHPUnit\Framework\isNull;

class NotaController extends Controller
{
    private $empresaModel;
    private $tomadorModel;
    private $estadoModel;
    private $municipioModel;
    private $nbsModel;
    private $atividadeModel;
    private $indOperModel;
    private $cstIbsCsbModel;
    private $classificacaoTributariaModel;   
    private $notaBO;
    private $notasEmitidas;
    private $moedaModel;
    private $paisesModel;

    private EmissorNotaService $emissorService;
    protected NotaFiscalAuthorization $notaAuthorization;
    private $consultaCorrelacaoModel;
    private EmissorAmbienteNacionalService $emissorAmbienteNacionalService;
    private FocunfseService $focuNfService;
    
    public function __construct(
        Empresa $empresaModel, 
        Tomador $tomadorModel, 
        Uf $estadoModel, 
        Municipio $municipioModel,
        EmpresaAtividade $atividadeModel,
        Nbs $nbsModel, 
        IndOpIbsCbs $indOperModel, 
        CstIbsCbs $cstIbsCsbModel, 
        ClassificacaoTributaria $classificacaoTributariaModel,
        EmissorNotaService $emissorService, 
        NotaEmitida $notasEmitidas, 
        Moeda $moedaModel,
        Pais $paisesModel, 
        NotaFiscalAuthorization $notaAuthorization,
        CorrelacaoTribNacNbs $consultaCorrelacaoModel,
        EmissorAmbienteNacionalService $emissorAmbienteNacionalService,
        FocunfseService $focuNfService
    ){
        $this->empresaModel = $empresaModel;
        $this->tomadorModel = $tomadorModel;
        $this->estadoModel = $estadoModel;
        $this->municipioModel = $municipioModel;
        $this->atividadeModel = $atividadeModel;
        $this->nbsModel = $nbsModel;
        $this->indOperModel = $indOperModel;
        $this->cstIbsCsbModel = $cstIbsCsbModel;
        $this->classificacaoTributariaModel = $classificacaoTributariaModel;
        $this->notaBO = NotasBO::newInstance();
        $this->emissorService = $emissorService;

        $this->notasEmitidas = $notasEmitidas;
        $this->moedaModel = $moedaModel;
        $this->paisesModel = $paisesModel;    

        $this->notaAuthorization = $notaAuthorization;
        $this->consultaCorrelacaoModel = $consultaCorrelacaoModel;
        $this->emissorAmbienteNacionalService = $emissorAmbienteNacionalService;

        $this->focuNfService = $focuNfService;
    }

    public function index(){
        $campos = request()->all();
        $empresaSelecionada = Session::get('empresa');

        $data = [
            'data_inicio' => request()->data_inicio ?? Carbon::today()->subDays(30)->format('Y-m-d'),
            'data_fim'    => request()->data_fim ?? Carbon::today()->format('Y-m-d'),
        ];

        // converter para Carbon
        $inicio = Carbon::parse($data['data_inicio']);
        $fim    = Carbon::parse($data['data_fim']);

        // validação
        if ($inicio->diffInDays($fim) > 30) {
            session()->flash('danger', 'Opss! O período máximo permitido é de 30 dias.');
            return redirect()->route('nota.index');
        }

        $base = $this->notasEmitidas
            ->where('empresa_id', Session::get('empresa_selecionada'))
            ->when(!empty($data['data_inicio']) && !empty($data['data_fim']), function ($query) use ($data) {
                $query->whereBetween('created_at', [
                    $data['data_inicio'].' 00:00:00',
                    $data['data_fim'].' 23:59:59'
                ]);
            })
            ->where(function($query) use($campos) {
                // "" (opção "Selecione") e "0" significam todos os tomadores
                if(!empty($campos['tomador_id']) && $campos['tomador_id'] != '0'){
                    $query->where('tomador_id', $campos['tomador_id']);
                }
            });

        // Indicadores do período filtrado
        $resumo = (clone $base)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN cancelada = '0' THEN 1 ELSE 0 END) AS ativas")
            ->selectRaw("COALESCE(SUM(CASE WHEN cancelada = '0' THEN valor ELSE 0 END), 0) AS valor_ativas")
            ->selectRaw("SUM(CASE WHEN cancelada <> '0' THEN 1 ELSE 0 END) AS canceladas")
            ->first();

        $notas = (clone $base)
            ->with(['tomador', 'empresa'])
            ->orderBy('num_nfse', 'desc')
            ->paginate(10)
            ->withQueryString();

        $tomadoresList = $this->tomadorModel
            ->tomadoresList(Session::get('empresa_selecionada'));
        
        return view('emissor.listagem_notas', [
            'notas' => $notas, 
            'empresa' => $empresaSelecionada,
            'data' => $data,
            'tomadoresList' => $tomadoresList,
            'resumo' => $resumo,
        ]);
    }

    public function create(){
        $tomador = $this->tomadorModel->find(Session::get('tomador_selecionado'));
        $empresa = $this->empresaModel->with(['atividadesEmpresa'])
            ->find(Session::get('empresa_selecionada'));

        /*if(is_null($empresa->codigo_atividade)){
            session()->flash('danger', 'Opss! A empresa não possui uma Atividade no Municipio selecionada. Sincronize os dados com Issnet e selecione uma Atividade no Municipio para prosseguir com a emissão da NFS-e.');
            return redirect()->route('empresas.edit', $empresa->id);
        }*/
        
        $estados = $this->estadoModel->getListaEstados();
        $uf_id = $empresa->cidade()->first()->uf_id;
        $cidades = $this->municipioModel->municipios($uf_id);

        $dadosCadastrais = json_decode($empresa->dados_cadastrais);

        $verificar_validade_atividade = $empresa->atividadesEmpresa()
            ->where('id', $empresa->empresa_atividade_id)
            ->where(function ($query) {
                $query->whereNull('vigencia_final')
                    ->orWhere('vigencia_final', '>=', now());
            })
            ->first();
        
        if(!is_null($verificar_validade_atividade)){
            if (!isNull($verificar_validade_atividade->vigencia_final) && Carbon::parse($verificar_validade_atividade->vigencia_final)->isPast()) {
                session()->flash('danger', 'Opss! A vigência da Atividade no Municipio('. $verificar_validade_atividade->descricao_atividade .') selecionada está Expirada!');
                return redirect()->route('empresas.edit', $empresa->id);
            }
        }

        $certificadoCliente = Certificado::where('empresa_id', $empresa->id)
            ->first();

        if(is_null($certificadoCliente)){
            session()->flash('danger', 'Opss! A empresa não possui um Certificado Digital válido cadastrado.');
            return redirect()->route('empresas.edit', $empresa->id);
        }else{
            if ($certificadoCliente && Carbon::parse($certificadoCliente->data_validade)->lte(Carbon::today())) {
                session()->flash('danger', 'Opss! Certificado Digital Vencido. Edite e adicione o novo certificado.');
                return redirect()->route('empresas-certificados.index', [
                    'empresa_id' => $empresa->id
                ]);
            }
        }
    
        $atividades = $this->atividadeModel->atividadesByCTribMunList($empresa->id);
        $atividade = $this->atividadeModel
            ->where('empresa_id', $empresa->id)
            ->where('id', $empresa->empresa_atividade_id)->first();

        $data_competencia = date('Y-m-d');

        if(is_null($atividade)){
            session()->flash('danger', 'Opss! É necessário informar a atividade principal no Cadastro da Empresa. Altere o campo "Atividade no Município" e Salve. Depois tente emitir a NFSe."');
            return redirect()->route('empresas.edit', $empresa->id);
        }
        
        $cod_trib_nac = [null => 'Selecione o Código de Tributação Nacional'] + CorrelacaoTribMunTribNac::select(
                'cTribNac',
                DB::raw("concat(cTribNac, ' - ', LEFT(IFNULL(xTribNac, ''), 60)) as field1")
            )
            ->where('cTribMun', $atividade->codigo_atividade)
            ->where('empresa_id', $empresa->id)
            ->orderBy('cTribMun', 'asc')
            ->pluck('field1', 'cTribNac')
            ->all();

        $situacao_simples_nacional = Empresa::getOpcaoSimplesNacional();//Regime de Apuração Tributária pelo Simples Nacional, campo regApTribSN em regTrib
        //Regime de Apuração Tributária pelo Simples Nacional.
        $regimes_apuracao_sn = Empresa::getRegimeApuracaoSimplesNacional();
        //Tipos de Regimes Especiais de Tributação Municipal:
        
        $situacao_simples_nacional = array_filter($situacao_simples_nacional, function($chave) use ($empresa) {
            return (int)$chave === (int)$empresa->op_simp_nac;
        }, ARRAY_FILTER_USE_KEY);
        
        $regimes_apuracao_sn = array_filter($regimes_apuracao_sn, function($chave) use ($empresa) {
            return (int)$chave === (int)$empresa->tp_reg_apuracao_sn;
        }, ARRAY_FILTER_USE_KEY);

        ///Campo ddlTribISSQN
        $dadosCadastrais = json_decode($empresa->dados_cadastrais, true);
        
        $tributacaoIssqnList = [
            null => 'Selecione',
            1 => 'Operação Tributável',
		    2 => 'Imunidade',
			3 => 'Exportação de serviço',
			4 => 'Não Incidência',
        ];

        $tributacoesPermitidas = $dadosCadastrais['tributacoesPermitidas']['tribISSQN'];
        $tributacaoIssqnPermitidas = [null => 'Selecione'] + array_filter(
            $tributacaoIssqnList,
            fn ($descricao, $id) =>
                in_array((int) $id, array_map('intval', $tributacoesPermitidas)),
            ARRAY_FILTER_USE_BOTH
        );

        $tiposImunidadeList = [
            null => 'Selecione',
            0 => 'Imunidade',
            1 => 'Patrimônio, renda ou serviços, uns dos outros (CF88, Art 150, VI, a)',
            2 => 'Templos de qualquer culto (CF88, Art 150, VI, b)',
            3 => 'Patrimônio, renda ou serviços dos partidos políticos, inclusive suas fundações, das entidades sindicais dos trabalhadores, das instituições de educação e de assistência social, sem fins lucrativos, atendidos os requisitos da lei (CF88, Art 150, VI, c)',
            4 => 'Livros, jornais, periódicos e o papel destinado a sua impressão (CF88, Art 150, VI, d)',
            5 => 'Fonogramas e videofonogramas musicais produzidos no Brasil contendo obras musicais ou literomusicais de autores brasileiros e/ou obras em geral interpretadas por artistas brasileiros bem como os suportes materiais ou arquivos digitais que os contenham, salvo na etapa de replicação industrial de mídias ópticas de leitura a laser. (CF88, Art 150, VI, e)',
        ];

        $tiposSuspencaoExigibilidade = [
            null => 'Selecione',
            1 => 'Exigibilidade Suspensa por Decisão Judicial',
			2 => 'Exigibilidade Suspensa por Processo Administrativo'
        ];

        $tipos_regime_esp_trib_mun = Empresa::getTiposRegimeEspecialTributacaoMunicipio();
        
        $tipos_regime_esp_trib_mun = array_filter($tipos_regime_esp_trib_mun, function($chave) use ($empresa) {
            return (int)$chave === (int)$empresa->tp_regime_esp_trib_mun;
        }, ARRAY_FILTER_USE_KEY);
        
        $tipos_regime_esp_trib_mun = ['' => 'Selecione'] + $tipos_regime_esp_trib_mun;

        $tipos_retencoes = [
            1 => 'Não retido',
            2 => 'Retido pelo Tomador',
            3 => 'Retido pelo Intermediário'
        ];

        //$municipio_incidencia = $empresa->cidade_id;
        $municipio_incidencia = Municipio::where('codigo', $empresa->cidade_id)->first();

        //indicador de operação
        $indOpIbsCbs = $this->indOperModel->indicadorOperacoes();
        $cstIbsCsb = $this->cstIbsCsbModel->listar();

        $dados_cadastrais = json_decode($empresa->dados_cadastrais, true);

        $moedas = $this->moedaModel->getListaMoedas();
        
        $paises = $this->paisesModel->paises(); 
        
        if(empty($tomador->cpf_cnpj) && $tomador->codigo_pais_bacen != '1058'){
            $paises = [
                '' => 'Selecione o Pais',
                $tomador->pais => $paises[$tomador->pais]
            ];
        }

        return view('emissor.create', [
            'dados_cadastrais' => $dados_cadastrais,
            'data_competencia' => $data_competencia,
            'tomador' => $tomador,
            'empresa' => $empresa,
            'estados' => $estados,
            'uf_id' => $uf_id,
            'cidades' => $cidades,
            'dados_cadastrais' => $dadosCadastrais,
            'atividades' => $atividades,
            'cod_trib_nac' => $cod_trib_nac,
            'atividade' => $atividade,
            'situacao_simples_nacional' => $situacao_simples_nacional,
            'regimes_apuracao_sn' => $regimes_apuracao_sn,
            'tributacao_issqn_list' => $tributacaoIssqnPermitidas,
            'tiposImunidadeList' => $tiposImunidadeList,
            'tiposSuspencaoExigibilidade' => $tiposSuspencaoExigibilidade,
            'tipos_regime_esp_trib_mun' => $tipos_regime_esp_trib_mun,
            'tipos_retencoes' => $tipos_retencoes,
            'municipio_incidencia' => $municipio_incidencia,
            'indOpIbsCbs' => $indOpIbsCbs,
            'cstIbsCsb' => $cstIbsCsb,
            'moedas' => $moedas,
            'paises' => $paises,
        ]);
    }

    public function store(NotaCreateRequest $request){
        /*try{
            $empresaSessao = request()->session()->get('empresa_selecionada');
            $empresaSessao = $this->empresaModel->find($empresaSessao);
            
            $dados = $request->all();
            $dados = $request->except('_token');

            $dados = $this->notaBO->tratarDados($dados);
            
            $retorno = $this->emissorService->emitir($dados);

            return redirect()->route('notas.show', $retorno['registro']->id);
        } catch (\Throwable $e) {
            Log::info('Erro ao emitir NFS-e', [
                'empresa_id' => $empresaSessao->id ?? null,
                'mensagem'   => $e->getMessage(),
                'arquivo'    => $e->getFile(),
                'linha'      => $e->getLine(),
                'trace'      => $e->getTraceAsString(),
            ]);

            session()->flash('danger', $e->getMessage());
            
            DB::insert(
                'INSERT INTO internal_logs (empresa_id, description) VALUES (?, ?)',
                [
                    $empresaSessao->id,
                    $e->getMessage()
                ]
            );
            return back()
                ->withInput();
        }catch(\DomainException $e){
            Log::info('Erro ao emitir NFS-e', [
                'empresa_id' => $empresaSessao->id ?? null,
                'mensagem'   => $e->getMessage(),
                'arquivo'    => $e->getFile(),
                'linha'      => $e->getLine(),
                'trace'      => $e->getTraceAsString(),
            ]);
            
            DB::insert(
                'INSERT INTO internal_logs (empresa_id, description) VALUES (?, ?)',
                [
                    $empresaSessao->id,
                    $e->getMessage()
                ]
            );
            session()->flash('danger', $e->getMessage());
            return back()
                ->withInput();
        }catch(\Exception $e){
            Log::info('Erro ao emitir NFS-e', [
                'empresa_id' => $empresaSessao->id ?? null,
                'mensagem'   => $e->getMessage(),
                'arquivo'    => $e->getFile(),
                'linha'      => $e->getLine(),
                'trace'      => $e->getTraceAsString(),
            ]);
            
            DB::insert(
                'INSERT INTO internal_logs (empresa_id, description) VALUES (?, ?)',
                [
                    $empresaSessao->id,
                    $e->getMessage()
                ]
            );
            session()->flash('danger', $e->getMessage());
            return back()
                ->withInput();
        }*/

        
        try {
            $empresaSessao = request()->session()->get('empresa_selecionada');
            $empresaSessao = $this->empresaModel->find($empresaSessao);

            $dados = $request->all();
            $dados = $request->except('_token');

            $dados = $this->notaBO->tratarDados($dados);
                        
            /*if( $empresaSessao->sigla_provedor == 'issnet' ||  $empresaSessao->sigla_provedor == 'fiorilli'){
                $retorno = $this->emissorService->emitir($dados);
            }elseif( $empresaSessao->sigla_provedor == 'nacional' ){
                $retorno = $this->emissorAmbienteNacionalService->emitir($dados);
                
                if(isset($retorno['error']) && $retorno['error'] === true){
                    session()->flash('danger', $retorno['mensagem']);
                    return back()
                        ->withInput();
                }else{
                    session()->flash('success', $retorno['mensagem']);
                    return redirect()->route('nota.index');
                }
            }else{
                dd('não implementado');
                $servico = new GerarDadosNfseService;
                $dados = $servico->gerarDados($dados);
                $payload = $this->focuNfService->gerarPayload($empresaSessao, $dados);
                $retorno = $this->focuNfService->enviar($empresaSessao, $payload);
            }*/

            //correção do if para ficar mais limpo e legível
            if ($empresaSessao->sigla_provedor === 'nacional') {
                $retorno = $this->emissorAmbienteNacionalService->emitir($dados);

                if (isset($retorno['error']) && $retorno['error'] === true) {
                    session()->flash('danger', $retorno['mensagem']);
                    return back()->withInput();
                }

                session()->flash('success', $retorno['mensagem']);
                return redirect()->route('nota.index');
            } elseif ($empresaSessao->sigla_provedor === 'outros') {
                dd('não implementado');
                $servico = new GerarDadosNfseService;
                $dados = $servico->gerarDados($dados);
                $payload = $this->focuNfService->gerarPayload($empresaSessao, $dados);
                $retorno = $this->focuNfService->enviar($empresaSessao, $payload);
            } else {
                $retorno = $this->emissorService->emitir($dados);
            }
            
            return redirect()->route('notas.show', $retorno['registro']->id);

        } catch (\DomainException $e) {
            Log::info('Erro ao emitir NFS-e', [
                'empresa_id' => $empresaSessao->id ?? null,
                'mensagem'   => $e->getMessage(),
                'arquivo'    => $e->getFile(),
                'linha'      => $e->getLine(),
                'trace'      => $e->getTraceAsString(),
            ]);

            DB::insert(
                'INSERT INTO internal_logs (empresa_id, description) VALUES (?, ?)',
                [
                    $empresaSessao->id,
                    $e->getMessage()
                ]
            );

            session()->flash('danger', $e->getMessage());

            return back()
                ->withInput();

        } catch (\Exception $e) {
            Log::info('Erro ao emitir NFS-e', [
                'empresa_id' => $empresaSessao->id ?? null,
                'mensagem'   => $e->getMessage(),
                'arquivo'    => $e->getFile(),
                'linha'      => $e->getLine(),
                'trace'      => $e->getTraceAsString(),
            ]);

            DB::insert(
                'INSERT INTO internal_logs (empresa_id, description) VALUES (?, ?)',
                [
                    $empresaSessao->id,
                    $e->getMessage()
                ]
            );

            session()->flash('danger', $e->getMessage());

            return back()
                ->withInput();

        } catch (\Throwable $e) {
            Log::info('Erro ao emitir NFS-e', [
                'empresa_id' => $empresaSessao->id ?? null,
                'mensagem'   => $e->getMessage(),
                'arquivo'    => $e->getFile(),
                'linha'      => $e->getLine(),
                'trace'      => $e->getTraceAsString(),
            ]);

            session()->flash('danger', $e->getMessage());

            DB::insert(
                'INSERT INTO internal_logs (empresa_id, description) VALUES (?, ?)',
                [
                    $empresaSessao->id,
                    $e->getMessage()
                ]
            );

            return back()
                ->withInput();
        }
    }

    /* Pesquisas */
    public function obterTributacaoNacionalPorAtividadeMun(Request $request)
    {                
        $dados = CorrelacaoTribMunTribNac::query()->
        select(
                'cTribNac',
                DB::raw("concat(cTribNac, ' - ', IFNULL(xTribNac, '')) as descricao")
            )
            ->where('cTribMun', $request->cTribMun)
            ->where('empresa_id', Session::get('empresa_selecionada'))
            ->orderBy('cTribMun', 'asc')
            ->get();
        
        return response()->json($dados,200,[],JSON_UNESCAPED_UNICODE);
    }  

    public function obterNbs(Request $request){
        $corrTrib = CorrelacaoTribMunTribNac::where('cTribNac', $request->cTribNac)
            ->where('empresa_id', Session::get('empresa_selecionada'))
            ->first();

        $dados = EmpresaNbs::query()->
        select(
                'codigo',
                DB::raw("concat(codigo, ' - ', IFNULL(descricao, '')) as descricao")
            )
            ->where('correlaca_trib_id', $corrTrib->id)
            ->where('empresa_id', Session::get('empresa_selecionada'))
            ->orderBy('codigo', 'asc')
            ->get();
        
        return response()->json($dados,200,[],JSON_UNESCAPED_UNICODE);
    }

    public function obterPercentualAtividadeMunicipio(){
        $identificador = request()->q;
        $atividade = EmpresaAtividade::where('empresa_id', Session::get('empresa_selecionada'))
            ->where('codigo_atividade', $identificador)
            ->first();

        return response()->json($atividade,200,[],JSON_UNESCAPED_UNICODE);
    }

    public function obterPercentualTribNac(){
        $identificador = request()->q;

        $corrTrib = CorrelacaoTribMunTribNac::where('cTribNac', $identificador)
            ->where('empresa_id', Session::get('empresa_selecionada'))
            ->first();
        
        return response()->json($corrTrib,200,[],JSON_UNESCAPED_UNICODE);
    }

    public function obterClassificacoesTributarias(){
        $identificador = request()->q;

        $classificacoes = CstIbsCbs::where('codigo', $identificador)
            ->first()
            ->classificacoesTributarias()
            ->ativos()
            ->orderBy('codigo')
            ->get();

        return response()->json($classificacoes,200,[],JSON_UNESCAPED_UNICODE);
    }

    public function show(NotaEmitida $nota){
        if($nota->empresa_id != Session::get('empresa_selecionada')){
            session()->flash('danger', 'Acesso negado.');
            return redirect()->route('nota.index');
        }

        return view('emissor.exibir')->with([
            'nota' => $nota
        ]);
    }

    public function visualizarXmlNota(NotaEmitida $nota){  
        $empresa = $this->empresaModel->find($nota->empresa->id);

        if($nota->empresa_id != Session::get('empresa_selecionada')){
            session()->flash('danger', 'Acesso negado.');
            return redirect()->route('nota.index');
        }

        $nomeArquivo = $empresa->inscricao_municipal . '_NotaFiscaldeServicoEletronicaNFSe_' . str_pad($nota->num_nfse, 8, '0', STR_PAD_LEFT) . '.xml';
        Storage::disk('local')->put('public/' . $empresa->id . '/' . $nomeArquivo, $nota->nfse_xml);
        $caminhoDownload = storage_path() . '/app/public/' . $empresa->id . '/' . $nomeArquivo;
        header('Content-disposition: attachment; filename="' . $nomeArquivo . '"');
        header('Content-type: "text/xml"; charset="utf8"');
        readfile($caminhoDownload);
    }

    public function consultarServicosPrestados(Request $request){
        $empresaId = Session::get('empresa_selecionada');

        if (empty($empresaId)) {
            session()->flash('danger', 'Nenhuma empresa selecionada.');
            return redirect()->route('nota.index');
        }

        // Consulta hoje + 60 dias para trás, em janelas de 10 dias (em segundo plano)
        ImportarServicosPrestadosJob::dispatch((int) $empresaId);

        session()->flash('message', 'Consulta das notas dos últimos '
            . ImportarServicosPrestadosJob::DIAS_RETROATIVOS
            . ' dias agendada. As notas aparecerão na listagem em alguns minutos.');

        $urlAnterior = url()->previous();
        $call_route = app('router')->getRoutes()
                ->match(
                    Request::create($urlAnterior)
                )->uri();
      
        if($call_route === 'c/area-cliente'){
            return redirect()->route('area-cliente');
        }

        return redirect()->route('nota.index');
    }

    public function duplicar(string $id){
        $id = base64_decode($id);
        $nota = $this->notasEmitidas->find($id);

        $this->notaAuthorization->autorizar($nota, $nota->empresa);

        //dados da nota a ser duplicada
        $nota = $nota->dados_emissao;

        if(!isset($nota['txtTotal'])){
            session()->flash('danger', 'Não foi possível duplicar está Nota.');
            return redirect()->back();
        }
        
        $nota['txtTotal'] = number_format($nota['txtTotal'], 2, ',', '.');
        if($nota['txtDeducaoBaseCalculo'] > 0){
            $nota['txtDeducaoBaseCalculo'] = number_format($nota['txtDeducaoBaseCalculo'], 2, ',', '.');
        }else{
            $nota['txtDeducaoBaseCalculo'] = null;
        }

        $nota['txtAliquota'] = number_format($nota['txtAliquota'], 2, ',', '.');

        $campos = [
            'txtBaseCalcFederal',
            'txtAliqCOFINS',
            'txtAliqPIS',
            'txtAliqCOFINS',
            'txtValorIRRF',
            'txtValorCSLL',
            'txtValorCP',
        ];

        foreach ($campos as $campo) {
            if (isset($nota[$campo]) && (float) $nota[$campo] == 0) {
                $nota[$campo] = null;
            }
        }
        
        // Troca de tomador na duplicação (?tomador_id=): só tomadores disponíveis para a empresa selecionada
        $tomadorTroca = (int) request()->query('tomador_id');
        if ($tomadorTroca > 0) {
            $permitido = $this->tomadorModel
                ->disponivelParaEmpresa(Session::get('empresa_selecionada'))
                ->whereKey($tomadorTroca)
                ->exists();

            if ($permitido) {
                $nota['tomador_id'] = $tomadorTroca;
            } else {
                session()->now('danger', 'Tomador inválido para a empresa selecionada. Mantido o tomador da nota original.');
            }
        }

        //recriando os itens na tela preenchidos
        $tomador = $this->tomadorModel->find($nota['tomador_id']);
        $empresa = $this->empresaModel->with(['atividadesEmpresa'])
            ->find(Session::get('empresa_selecionada'));

        /*if(is_null($empresa->codigo_atividade)){
            session()->flash('danger', 'Opss! A empresa não possui uma Atividade no Municipio selecionada. Sincronize os dados com Issnet e selecione uma Atividade no Municipio para prosseguir com a emissão da NFS-e.');
            return redirect()->route('empresas.edit', $empresa->id);
        }*/
        
        $estados = $this->estadoModel->getListaEstados();
        $uf_id = $empresa->cidade()->first()->uf_id;
        $cidades = $this->municipioModel->municipios($uf_id);

        $dadosCadastrais = json_decode($empresa->dados_cadastrais);

        $verificar_validade_atividade = $empresa->atividadesEmpresa()
            ->where('id', $empresa->empresa_atividade_id)
            ->where(function ($query) {
                $query->whereNull('vigencia_final')
                    ->orWhere('vigencia_final', '>=', now());
            })
            ->first();
        
        if(!is_null($verificar_validade_atividade)){
            if (!isNull($verificar_validade_atividade->vigencia_final) && Carbon::parse($verificar_validade_atividade->vigencia_final)->isPast()) {
                session()->flash('danger', 'Opss! A vigência da Atividade no Municipio('. $verificar_validade_atividade->descricao_atividade .') selecionada está Expirada!');
                return redirect()->route('empresas.edit', $empresa->id);
            }
        }

        $certificadoCliente = Certificado::where('empresa_id', $empresa->id)
            ->first();

        if(is_null($certificadoCliente)){
            session()->flash('danger', 'Opss! A empresa não possui um Certificado Digital válido cadastrado.');
            return redirect()->route('empresas.edit', $empresa->id);
        }
    
        $atividades = $this->atividadeModel->atividadesByCTribMunList($empresa->id);
        $atividade = $this->atividadeModel
            ->where('empresa_id', $empresa->id)
            ->where('id', $empresa->empresa_atividade_id)->first();

        $data_competencia = date('Y-m-d');

        if(is_null($atividade)){
            session()->flash('danger', 'Opss! É necessário informar a atividade principal no Cadastro da Empresa. Altere o campo "Atividade no Município" e Salve. Depois tente emitir a NFSe."');
            return redirect()->route('empresas.edit', $empresa->id);
        }

        $cod_trib_nac = [null => 'Selecione o Código de Tributação Nacional'] + CorrelacaoTribMunTribNac::select(
                'cTribNac',
                DB::raw("concat(cTribNac, ' - ', IFNULL(xTribNac, '')) as field1")
            )
            ->where('cTribMun', $atividade->codigo_atividade)
            ->where('empresa_id', $empresa->id)
            ->orderBy('cTribMun', 'asc')
            ->pluck('field1', 'cTribNac')
            ->all();

        $situacao_simples_nacional = Empresa::getOpcaoSimplesNacional();//Regime de Apuração Tributária pelo Simples Nacional, campo regApTribSN em regTrib
        //Regime de Apuração Tributária pelo Simples Nacional.
        $regimes_apuracao_sn = Empresa::getRegimeApuracaoSimplesNacional();
        //Tipos de Regimes Especiais de Tributação Municipal:
        
        $situacao_simples_nacional = array_filter($situacao_simples_nacional, function($chave) use ($empresa) {
            return (int)$chave === (int)$empresa->op_simp_nac;
        }, ARRAY_FILTER_USE_KEY);
        
        $regimes_apuracao_sn = array_filter($regimes_apuracao_sn, function($chave) use ($empresa) {
            return (int)$chave === (int)$empresa->tp_reg_apuracao_sn;
        }, ARRAY_FILTER_USE_KEY);

        ///Campo ddlTribISSQN
        $dadosCadastrais = json_decode($empresa->dados_cadastrais, true);
        
        $tributacaoIssqnList = [
            null => 'Selecione',
            1 => 'Operação Tributável',
		    2 => 'Imunidade',
			3 => 'Exportação de serviço',
			4 => 'Não Incidência',
        ];

        $tributacoesPermitidas = $dadosCadastrais['tributacoesPermitidas']['tribISSQN'];
        $tributacaoIssqnPermitidas = [null => 'Selecione'] + array_filter(
            $tributacaoIssqnList,
            fn ($descricao, $id) =>
                in_array((int) $id, array_map('intval', $tributacoesPermitidas)),
            ARRAY_FILTER_USE_BOTH
        );

        $tiposImunidadeList = [
            null => 'Selecione',
            0 => 'Imunidade',
            1 => 'Patrimônio, renda ou serviços, uns dos outros (CF88, Art 150, VI, a)',
            2 => 'Templos de qualquer culto (CF88, Art 150, VI, b)',
            3 => 'Patrimônio, renda ou serviços dos partidos políticos, inclusive suas fundações, das entidades sindicais dos trabalhadores, das instituições de educação e de assistência social, sem fins lucrativos, atendidos os requisitos da lei (CF88, Art 150, VI, c)',
            4 => 'Livros, jornais, periódicos e o papel destinado a sua impressão (CF88, Art 150, VI, d)',
            5 => 'Fonogramas e videofonogramas musicais produzidos no Brasil contendo obras musicais ou literomusicais de autores brasileiros e/ou obras em geral interpretadas por artistas brasileiros bem como os suportes materiais ou arquivos digitais que os contenham, salvo na etapa de replicação industrial de mídias ópticas de leitura a laser. (CF88, Art 150, VI, e)',
        ];

        $tiposSuspencaoExigibilidade = [
            null => 'Selecione',
            1 => 'Exigibilidade Suspensa por Decisão Judicial',
			2 => 'Exigibilidade Suspensa por Processo Administrativo'
        ];

        $tipos_regime_esp_trib_mun = Empresa::getTiposRegimeEspecialTributacaoMunicipio();
        
        $tipos_regime_esp_trib_mun = array_filter($tipos_regime_esp_trib_mun, function($chave) use ($empresa) {
            return (int)$chave === (int)$empresa->tp_regime_esp_trib_mun;
        }, ARRAY_FILTER_USE_KEY);
        
        $tipos_regime_esp_trib_mun = ['' => 'Selecione'] + $tipos_regime_esp_trib_mun;

        $tipos_retencoes = [
            1 => 'Não retido',
            2 => 'Retido pelo Tomador',
            3 => 'Retido pelo Intermediário'
        ];

        //$municipio_incidencia = $empresa->cidade_id;
        $municipio_incidencia = Municipio::where('codigo', $empresa->cidade_id)->first();

        //indicador de operação
        $indOpIbsCbs = $this->indOperModel->indicadorOperacoes();
        $cstIbsCsb = $this->cstIbsCsbModel->listar();

        $dados_cadastrais = json_decode($empresa->dados_cadastrais, true);

        $moedas = $this->moedaModel->getListaMoedas();
        
        $paises = $this->paisesModel->paises(); 
        
        if(empty($tomador->cpf_cnpj) && $tomador->codigo_pais_bacen != '1058'){
            $paises = [
                '' => 'Selecione o Pais',
                $tomador->pais => $paises[$tomador->pais]
            ];
        }

        return view('emissor.duplicar', [
            'dados_cadastrais' => $dados_cadastrais,
            'data_competencia' => $data_competencia,
            'tomador' => $tomador,
            'empresa' => $empresa,
            'estados' => $estados,
            'uf_id' => $uf_id,
            'cidades' => $cidades,
            'dados_cadastrais' => $dadosCadastrais,
            'atividades' => $atividades,
            'cod_trib_nac' => $cod_trib_nac,
            'atividade' => $atividade,
            'situacao_simples_nacional' => $situacao_simples_nacional,
            'regimes_apuracao_sn' => $regimes_apuracao_sn,
            'tributacao_issqn_list' => $tributacaoIssqnPermitidas,
            'tiposImunidadeList' => $tiposImunidadeList,
            'tiposSuspencaoExigibilidade' => $tiposSuspencaoExigibilidade,
            'tipos_regime_esp_trib_mun' => $tipos_regime_esp_trib_mun,
            'tipos_retencoes' => $tipos_retencoes,
            'municipio_incidencia' => $municipio_incidencia,
            'indOpIbsCbs' => $indOpIbsCbs,
            'cstIbsCsb' => $cstIbsCsb,
            'moedas' => $moedas,
            'paises' => $paises,
            'nota' => $nota
        ]);
    }

    public function retornarIndicadorOperacao(Request $request){
        /*$retIndOps = $this->consultaCorrelacaoModel->select('c_ind_op')
            ->where('c_trib_nac', $request->c_trib_nac)
            ->where('c_nbs', $request->c_nbs)
            ->get();*/

        $retIndOps = $this->consultaCorrelacaoModel
            ->where('c_trib_nac', $request->c_trib_nac)
            ->where('c_nbs', $request->c_nbs)
            ->pluck('c_ind_op')
            ->unique()
            ->values()
            ->toArray();

        $retIndOps = null;

        if(!empty($retIndOps)){
            $indOpIbsCbs = $this->indOperModel->whereIn('codigo', $retIndOps)->get();
        }else{
            $indOpIbsCbs = $this->indOperModel->get();
        }
                
        
        return response()->json($indOpIbsCbs,200,[],JSON_UNESCAPED_UNICODE);
    }

    public function cancelar(int $id){
        $nota = $this->notasEmitidas->findOrFail($id);

        // Mesma regra de show(): só notas da empresa selecionada, no GET e no POST.
        if($nota->empresa_id != Session::get('empresa_selecionada')){
            session()->flash('danger', 'Acesso negado.');
            return redirect()->route('nota.index');
        }

        if(request()->method() == 'GET'){
            $xml = simplexml_load_string($nota->nfse_xml);
            $xml->registerXPathNamespace(
                'ns',
                'http://www.sped.fazenda.gov.br/nfse'
            );

            $resultado = $xml->xpath('//ns:infNFSe/@Id');

            $chaveNfse = (string) $resultado[0];

            $motivo = [
                null => 'Informe o Motivo',
                1 => 'Erro na Emissão',
                2 => 'Serviço não Prestado',
                9 => 'Outros'
            ];

            return view('emissor.cancelamento_nacional')->with([
                'nota' => $nota,
                'motivo' => $motivo,
                'chave_nfse' => $chaveNfse
            ]);
        }else{
            $dados = request()->all();
            $retorno = $this->emissorAmbienteNacionalService->cancelar($dados, $nota);

            session()->flash('success', 'Nota Cancelada com Sucesso.');
            return redirect()->route('notas.show', $retorno['registro']->id);
        }
    }
}
