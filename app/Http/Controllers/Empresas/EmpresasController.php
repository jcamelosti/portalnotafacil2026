<?php

namespace App\Http\Controllers\Empresas;

use App\Http\Controllers\Controller;
use App\Jobs\SincronizarAtividadesCnaeJob;
use App\Models\Certificado;
use App\Models\Empresa;
use App\Models\EmpresaAtividade;
use App\Models\EmpresaCompartilhada;
use App\Models\License;
use App\Models\LicenseLog;
use App\Models\Municipio;
use App\Models\Nbs;
use App\Models\Uf;
use App\Services\FocuNfe\GestaoService;
use App\Services\OpenCnpj\OpenCnpjService;
use App\Traits\IssnetTrait;
use App\Utilitarios\Utilitarios;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use JCamelo\NfseNacionalLib\Manager\CertificateManager;
use JCamelo\NfseNacionalLib\Services\NFSeService;

class EmpresasController extends Controller
{
    use IssnetTrait;

    private $empresaModel;
    private $estadoModel;
    private $municipioModel;
    private $atividadeModel;
    private $licenseModel;
    private $certificadoModel;
    private $empresaCompartilhadaModel;
    private $nbsModel;
    private NFSeService $nfse;

    public function __construct(
        NFSeService $nfse,
        Empresa $empresaModel, Uf $estadoModel, 
        Municipio $municipioModel, 
        EmpresaAtividade $atividadeModel,
        License $licenseModel, Certificado $certificadoModel, EmpresaCompartilhada $empresaCompartilhadaModel, Nbs $nbsModel,
        private CertificateManager $certManager, 
        private GestaoService $focuNfeService,
        private OpenCnpjService $openCnpjService
    )
    {
        $this->empresaModel = $empresaModel;
        $this->estadoModel = $estadoModel;
        $this->municipioModel = $municipioModel;
        $this->atividadeModel = $atividadeModel;
        $this->licenseModel = $licenseModel;
        $this->certificadoModel = $certificadoModel;
        $this->empresaCompartilhadaModel = $empresaCompartilhadaModel;
        $this->nbsModel = $nbsModel;
        $this->nfse = $nfse;
    }

    public function json(){
        $empresasList = $this->empresaModel
            ->select(['id', 'razao_social'])
            ->where('user_id', Auth::user()->id)->get();
        return response()->json( $empresasList );
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $userId = Auth::user()->id;

        $empresasList = $this->empresaModel
            ->empresasList(Auth::user()->id);
         
        $campos = $request->all();

        $empresas = $this->empresaModel
            ->select('empresas.*')
            ->with('cidade')
            // Última validade de licença (Y-m-d) numa única consulta. Alias diferente de
            // validate_licenca: esse nome tem accessor no model, que consulta por linha e só retorna licença válida.
            ->selectSub(function ($sub) {
                $sub->from('licenses')
                    ->selectRaw('MAX(validate)')
                    ->whereColumn('licenses.empresa_id', 'empresas.id');
            }, 'validade_licenca')
            ->orderBy('id', 'desc')
            ->where(function($query) use($campos) {
                // empty(): a opção "Selecione a Empresa" envia '' e não deve filtrar.
                if(!empty($campos['empresa_id'])){
                    $query->where('id', $campos['empresa_id']);
                }
            })
            /*->where('user_id', $userId )
             // OU empresas compartilhadas com ele
            ->orWhereIn('id', function($sub) use ($userId) {
                $sub->select('empresa_id')
                    ->from('empresas_compartilhadas')
                    ->where('solicitante_user_id', $userId)
                    ->where('autorizado', 'S');
            })*/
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
            ->paginate()
            ->withQueryString();

        // Indicadores sobre todas as empresas acessíveis ao usuário (sem o filtro da pesquisa).
        $resumo = $this->empresaModel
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
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(user_id <> ?), 0) as compartilhadas', [$userId])
            ->selectRaw('COALESCE(SUM(EXISTS(SELECT 1 FROM licenses WHERE licenses.empresa_id = empresas.id AND licenses.validate >= CURDATE())), 0) as licencas_ativas')
            ->first();

        return view('empresas.index')->with([
            'empresas' => $empresas,
            'empresasList' => $empresasList,
            'resumo' => $resumo,
            'pesquisa' => ['empresa_id' => $campos['empresa_id'] ?? null],
            'user_id' => $userId
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $referer = request()->headers->get('referer');
       
        $estados = $this->estadoModel->getListaEstados();
        $atividades = [];
        $estado = null;
        $empresa = new Empresa();
        $regimeEspecialTributacaoList = $this->empresaModel->getRegimeEspecialTributacao();
        
        $dados_busca_cnpj = Session::has('nova_empresa_prest');

        if ($referer && str_contains($referer, '/area-cliente/empresas')) {
            $dados_busca_cnpj = false;            
        }

        if($dados_busca_cnpj){
            $dadosEmpresa = Session::get('nova_empresa_prest');
            if(!empty($dadosEmpresa)){
                $cidade = $this->municipioModel
                    ->leftJoin('ufs', 'ufs.id', '=', 'municipios_ibge.uf_id')
                    ->where('municipios_ibge.municipio', $dadosEmpresa['municipio'])
                    ->where('ufs.sigla', $dadosEmpresa['uf'])
                    ->first();
                $dadosEmpresa['cidade_id'] = optional($cidade)->codigo;
                $dadosEmpresa['ambiente_emissao'] = 'PRODUCAO';
                $empresa->fill($dadosEmpresa);
                $estado = $this->estadoModel->where('sigla', $dadosEmpresa['uf'])->first();
            }else{
                session()->flash('danger', 'Não foi possível consultar o CNPJ informado. Insira os Dados Manualmente');
            }
        }

        $provedores = Empresa::getProvedorEmissao();
        $ambientes_emissao = Empresa::getAmbienteEmissao();
        $regimes = $this->empresaModel->getRegimes();

        // Cidades da UF da empresa (consulta por CNPJ) ou de GO (9), padrão anterior.
        $uf_id = !empty($estado) ? $estado->id : 9;
        $cidades = $this->municipioModel->municipiosComEndPoint($uf_id);

        return view('empresas.criar')->with([
            'empresa' => $empresa,
            'uf_id' => $uf_id,
            'estados' => $estados,
            'cidades' => $cidades,
            'ufSiglas' => $this->estadoModel->pluck('id', 'sigla'),
            'atividades' => $atividades,
            'reg_esp_trib' => $regimeEspecialTributacaoList,
            'estado' => $estado,
            'provedores' => $provedores,
            'ambientes_emissao' => $ambientes_emissao,
            'regimes' => $regimes,
            'situacao_simples_nacional' => Empresa::getOpcaoSimplesNacional(),
            'tipos_regime_esp_trib_mun' => Empresa::getTiposRegimeEspecialTributacaoMunicipio(),
        ]);
    }

    public function buscarDadosEmpresa(){
        try{
            if(request()->method() == 'POST'){
                $dadosEmpresa = Utilitarios::consultarEmpresaCNPJ(request()->get('cpf_cnpj'));
                Session::put('nova_empresa_prest', $dadosEmpresa);
                return redirect()->route('empresas.create');
            }
        }catch(Exception $e){
            session()->flash('info', 'Adicione os Dados Manualmente. Não foi possível adicionar via Consulta na Base da Receita Federal.');
            return redirect()->route('empresas.create');
        }
        
        return view('empresas.adicionar-empresa');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $dados = $request->all();
        $dados['user_id'] = Auth::user()->id;

        $empresaExiste = $this->empresaModel->where('cpf_cnpj', preg_replace('/[^[:alnum:]_]/', '', $dados['cpf_cnpj']))->first();

        if(!is_null($empresaExiste)){
            session()->flash('info', 'Não foi possível adicionar a Empresa. A empresa já encontra-se cadastrada no sistema.');
            return redirect()->back();
        }

        //salvamento de dados cadastrais para empresas diversas para evitar erros
        $opcaoSimplesNacional = (int) $dados['op_simp_nac'];
        $dados['dados_cadastrais'] = json_encode([
            'opcaoMei' => $opcaoSimplesNacional === 2 ? 1 : 2,
            'optanteSimplesNacional' => in_array($opcaoSimplesNacional, [2, 3], true) ? 1 : 2,
            'simplesNacional' => [],
            'permiteOutrasDeducoes' => 2,
            'permiteDescontoCondicionado' => 2,
            'permiteDescontoIncondicionado' => 2,
            'permiteExigibilidadeSuspensaDecisaoJudicial' => 2,
            'permiteExigibilidadeSuspensaProcAdm' => 2,
            'permiteTributarFora' => 2,
            'tributacoesPermitidas' => [
                'tribISSQN' => ['1'],
            ],
        ]);

        /*if($dados['is_optante_simples_nac'] == 1){
            $dados['op_simp_nac'] = 3;
            $dados['regime_tributario'] = 'simples';
            $dados['regime'] = 'simplesNacional';
            
            if($dados['is_mei'] != "0"){
                $dados['op_simp_nac'] = 2;
                $dados['regime_tributario'] = 'mei';
                $dados['regime'] = 'simplesNacionalMEI';
            }
            $dados['regime'] = '-';
        }else{
            $dados['op_simp_nac'] = 1;
            $dados['regime'] = 'regimeNormal';
            $dados['regime_tributario'] = 'normal';
        }*/

        $empresa = $this
            ->empresaModel
            ->create($dados);

        

        //$this->saveOrUpdateSpedy($empresa);
        //$this->saveOrUpdateFocuNfe($empresa);

        if ($empresa->id != null) {
            // Usuário no período de teste: licença liberada por 48h a partir do cadastro da empresa.
            // `validate` é DATE: vale até o fim do dia em que completam as 48h.
            $licencaTeste = auth()->user()->emPeriodoTeste();

            $licenca = License::create([
                'empresa_id' => $empresa->id,
                'validate' => $licencaTeste
                    ? Carbon::now()->addHours(\App\Models\User::PERIODO_TESTE_HORAS)->format('Y-m-d')
                    : Carbon::now()->subDay(1)->format('Y-m-d')
            ]);

            if ($licencaTeste) {
                LicenseLog::create([
                    'license_id' => $licenca->id,
                    'empresa_id' => $empresa->id,
                    'user_id' => null, // liberação automática do sistema
                    'validate_anterior' => null,
                    'validate_nova' => $licenca->validate,
                    'plano_anterior_id' => $empresa->plano_id,
                    'plano_novo_id' => $empresa->plano_id,
                    'observacao' => 'Licença de teste de ' . \App\Models\User::PERIODO_TESTE_HORAS . 'h liberada automaticamente no cadastro da empresa.',
                ]);
            }

            try {
                $this->openCnpjService->sincronizarCnaes($empresa);
            } catch (Exception $e) {
                Log::warning('OpenCNPJ: não foi possível sincronizar CNAEs da empresa ' . $empresa->id . ': ' . $e->getMessage());
            }

            // Busca os itens da LC 116 dos CNAEs da empresa e adiciona nas atividades
            SincronizarAtividadesCnaeJob::dispatch($empresa->id);


            Utilitarios::sendMessage('Nova empresa cadastrada: ' . $empresa->razao_social . ' - CNPJ: ' . $empresa->cpf_cnpj . ' - Usuário: ' . auth()->user()->id . '  ' .auth()->user()->name . ' - WhatsApp: ' . (auth()->user()->whatsapp ?: 'não informado'));

            session()->flash('message', 'Empresa cadastrada com sucesso. Agora fale com o suporte para configurarmos a emissão de notas fiscais.'
                . ($licencaTeste ? ' Licença de teste liberada até ' . Carbon::parse($licenca->validate)->format('d/m/Y') . '.' : ''));
        } else {
            session()->flash('message', 'Não foi possível adicionar a Empresa. Tente novamente');
            return redirect()->back();
        }

        return redirect()->route('empresas.edit', $empresa->id);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $userId = Auth::user()->id;
        
        $empresa = $this->empresaModel
            //->with(['cnaes'])
            //->where('user_id', $userId)
             // OU empresas compartilhadas com ele
            /*->orWhereIn('id', function($sub) use ($userId) {
                $sub->select('empresa_id')
                    ->from('empresas_compartilhadas')
                    ->where('solicitante_user_id', $userId)
                    ->where('autorizado', 'S');
            })*/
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
            ->find($id);
       
        if(empty($empresa)){
            session()->flash('message', 'Empresa não encontrada.');
            return redirect()->route('empresas.index');
        }

        $estados = $this->estadoModel->getListaEstados();
        $cidade = $empresa->cidade()->first();
        $uf_id = $empresa->cidade()->first()->estado()->first()->id;
        $cidades = $this->municipioModel->municipiosComEndPoint($uf_id);
        $atividades = $this->atividadeModel->atividadesList($empresa->id);    
               
        $provedores = Empresa::getProvedorEmissao();
        $ambientes_emissao = Empresa::getAmbienteEmissao();
        


        $situacao_simples_nacional = Empresa::getOpcaoSimplesNacional();//Regime de Apuração Tributária pelo Simples Nacional, campo regApTribSN em regTrib
        //Regime de Apuração Tributária pelo Simples Nacional.
        $regimes_apuracao_sn = Empresa::getRegimeApuracaoSimplesNacional();
        //Tipos de Regimes Especiais de Tributação Municipal:
        $tipos_regime_esp_trib_mun = Empresa::getTiposRegimeEspecialTributacaoMunicipio();
        $regimeEspecialTributacaoList = $this->empresaModel->getRegimeEspecialTributacao();
        $regimes = $this->empresaModel->getRegimes();

        return view('empresas.editar')->with([
            'estados' => $estados,
            'empresa' => $empresa,
            'uf_id' => $uf_id,
            'cidade' => $cidade,
            'cidades' => $cidades,
            'atividades' => $atividades,
            'provedores' => $provedores,
            'ambientes_emissao' => $ambientes_emissao,
            'situacao_simples_nacional' => $situacao_simples_nacional,
            'regimes_apuracao_sn' => $regimes_apuracao_sn,
            'tipos_regime_esp_trib_mun' => $tipos_regime_esp_trib_mun,
            'reg_esp_trib' => $regimeEspecialTributacaoList,
            'regimes' => $regimes,
            'pendenciasParametrizacao' => $empresa->pendenciasParametrizacao(),
            'ufSiglas' => $this->estadoModel->pluck('id', 'sigla'),
        ]);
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
        // Somente os campos do formulário da área do cliente. Campos como user_id, plano_id,
        // tokens FocusNFe e dados_cadastrais não podem ser alterados pelo cliente.
        $dados = $request->only([
            'razao_social', 'nome_fantasia', 'cpf_cnpj', 'inscricao_municipal',
            'email', 'telefone1', 'telefone2',
            'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade_id',
            'disparar_email_tomador', 'empresa_atividade_id',
            'sigla_provedor', 'ambiente_emissao', 'op_simp_nac', 'regime', 'regime_esp_tributacao',
            'tp_regime_esp_trib_mun', 'tp_reg_apuracao_sn', 'num_ultimo_dps', 'serie_dps',
        ]);
        $userId = Auth::user()->id;
        $empresa = $this->empresaModel->acessivelPor($userId)->find($id);

        if (is_null($empresa)) {
            session()->flash('danger', 'Empresa não encontrada ou você não tem permissão para editá-la.');
            return redirect()->route('empresas.index');
        }

        /*if($dados['is_optante_simples_nac'] == 1){
            $dados['op_simp_nac'] = 3;
            $dados['regime_tributario'] = 'simples';
            $dados['regime'] = 'simplesNacional';
            
            if($dados['is_mei'] != "0"){
                $dados['op_simp_nac'] = 2;
                $dados['regime_tributario'] = 'mei';
                $dados['regime'] = 'simplesNacionalMEI';
            }
            $dados['regime'] = '-';
        }else{
            $dados['op_simp_nac'] = 1;
            $dados['regime'] = 'regimeNormal';
            $dados['regime_tributario'] = 'normal';
        }*/

        $empresa->update($dados);

        // Busca os itens da LC 116 dos CNAEs da empresa e adiciona nas atividades
        SincronizarAtividadesCnaeJob::dispatch($empresa->id);

        //$this->saveOrUpdateSpedy($empresa);
        //$this->saveOrUpdateFocuNfe($empresa);

        session()->flash('message', 'Registro Atualizado com Sucesso.');

        return redirect()->route('empresas.edit', $id);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function selecionarEmpresa(Request $request){
        $userId = Auth::user()->id;

        if($request->method() != 'POST'){
            $empresasList = $this->empresaModel
                ->empresasList(Auth::user()->id);
            
            //$qtdEmpresas = $this->empresaModel->where('user_id', Auth::user()->id)->count();
            $qtdEmpresas = $this->empresaModel
            ->where(function($query) use ($userId) {
                $query->where('user_id', $userId)
                ->orWhereExists(function($sub) use ($userId) {
                    $sub->select(DB::raw(1))
                        ->from('empresas_compartilhadas')
                        ->whereColumn('empresas_compartilhadas.empresa_id', 'empresas.id')
                        ->where('empresas_compartilhadas.solicitante_user_id', $userId)
                        ->where('empresas_compartilhadas.autorizado', 'S');
                }); 
            })
            ->count();
            
            if($qtdEmpresas == 1){
                //$empresaSelecionada = $this->empresaModel->where('user_id', Auth::user()->id)->first();
                $empresaSelecionada = $this->empresaModel
                ->where(function ($query) {
                    $query->where('user_id', Auth::user()->id)
                        ->orWhereExists(function ($sub) {
                            $sub->select(DB::raw(1))
                                ->from('empresas_compartilhadas')
                                ->whereColumn(
                                    'empresas_compartilhadas.empresa_id',
                                    'empresas.id'
                                )
                                ->where('empresas_compartilhadas.solicitante_user_id', Auth::user()->id)
                                ->where('empresas_compartilhadas.autorizado', 'S');
                        });
                })
                ->first();
                
                $license = $this->licenseModel
                    ->whereDate('validate', '>=', DB::raw('CURDATE()'))
                    ->where('empresa_id', $empresaSelecionada->id)->first();
            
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
                    session()->flash('danger', 'A Empresa '. $empresaSelecionada->razao_social .' não possui licença ativada.');
                    return redirect()->route('dashboard');
                }

                Session::put('empresa', $empresaSelecionada);
                Session::put('empresa_selecionada', $empresaSelecionada->id);
                                
                return redirect()->route('area-cliente');
            }elseif($qtdEmpresas == 0){
                session()->flash('danger', 'Não há empresa Cadastradas para seu Usuário.');
                return redirect()->route('dashboard');
            }

            
            // Lista para a tela: empresas acessíveis com a última validade de licença
            // (mesma regra do POST: licença válida = validate >= hoje).
            $empresas = $this->empresaModel
                ->acessivelPor($userId)
                ->select('empresas.id', 'empresas.user_id', 'empresas.razao_social', 'empresas.nome_fantasia', 'empresas.cpf_cnpj')
                ->selectSub(function ($sub) {
                    $sub->from('licenses')
                        ->selectRaw('MAX(validate)')
                        ->whereColumn('licenses.empresa_id', 'empresas.id');
                }, 'validade_licenca')
                ->orderBy('razao_social')
                ->get();

            return view('empresas.selecionar_empresa',[
                'empresasList' => $empresasList,
                'empresas' => $empresas,
            ]);
        }else{
            // Só aceita empresa própria ou compartilhada com autorização (antes aceitava qualquer ID).
            $empresaSelecionada = $this->empresaModel
                ->acessivelPor($userId)
                ->find($request->get('empresa_id'));

            if (is_null($empresaSelecionada)) {
                session()->flash('danger', 'Selecione uma empresa válida.');
                return redirect()->route('empresas.selecionar-empresa');
            }

            $license = $this->licenseModel
                ->whereDate('validate', '>=', DB::raw('CURDATE()'))
                ->where('empresa_id', $empresaSelecionada->id)->first();
            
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
                session()->flash('danger', 'A Empresa '. $empresaSelecionada->razao_social .' não possui licença ativada.');
                return redirect()->route('dashboard');
            }

            Session::put('empresa', $empresaSelecionada);
            Session::put('empresa_selecionada', $empresaSelecionada->id);
            return redirect()->route('area-cliente');
        }
    }

    public function sincronizarDadosIss($empresaId){
        $ehAdmin = Auth::user()->is_admin == 1;

        // Admin sincroniza qualquer empresa; cliente, só as que acessa.
        $empresa = $ehAdmin
            ? $this->empresaModel->find($empresaId)
            : $this->empresaModel->acessivelPor(Auth::id())->find($empresaId);

        if (is_null($empresa)) {
            session()->flash('danger', 'Empresa não encontrada.');
            return redirect()->route($ehAdmin ? 'admin.empresas.index' : 'empresas.index');
        }

        try{
            request()->session()->put('dados_empresa', $empresa);

            if(trim($empresa->inscricao_municipal) == '' || $empresa->inscricao_municipal == '00000'){
                session()->flash('danger', 'A Empresa '. $empresa->razao_social .' não possui inscrição municipal. A Inscrição Municipal deve ser informada.');
                return redirect()->route('empresas.edit', $empresa->id);
            }

            $certificadoValido = $this->certificadoModel
                ->where('empresa_id', $empresa->id)
                ->where('data_validade', '>=', now()->format('Y-m-d'))
                ->count();
            
            if($certificadoValido < 1){
                session()->flash('danger', 'A Empresa '. $empresa->razao_social .' não possui um certificado digital válido cadastrado. O Certificado Digital é necessário para a comunicação com o Sistema da Prefeitura.');
                return redirect()->route('empresas.edit', $empresa->id);
            }
            
            $consultarDadosCadastraisDTO = $this->nfse->consultarDadosCadastrais(
                $empresa->sigla_provedor,
                $empresaId, // 🔥 empresa dinâmica - referencia para buscar certificado digital,
                $empresa->cpf_cnpj, // 🔥 cnpj dinâmico
                $empresa->inscricao_municipal // 🔥 inscrição municipal dinâmica
            );
                        
            if(isset($dados['error'])){
                session()->flash('danger', $dados['message']);

                if(auth()->user()->is_admin){
                    return redirect()->route('admin.empresas.edit', $empresa->id);
                }else{
                    return redirect()->route('empresas.edit', $empresa->id);
                }
            }
            
            /*if(!isset($dados['Atividades']['Atividade']['CodigoTributacaoMunicipio'])){
                foreach ($dados['Atividades']['Atividade'] as $atividade) {
                    $empresaAtividade = new EmpresaAtividade();
                    $empresaAtividade->insere([
                        'empresa_id' => $empresa->id,
                        'codigo_atividade' => $atividade['CodigoTributacaoMunicipio'],
                        'descricao_atividade' => $atividade['DescricaoCodigoTributacaoMunicípio'],
                        'vigencia_inicial' => date('Y-m-d', strtotime($atividade['Vigencias']['Vigencia']['DataInicial'])),
                        'vigencia_final'   => (isset($atividade['Vigencias']['Vigencia']['DataFinal'])) 
                            ? date('Y-m-d', strtotime($atividade['Vigencias']['Vigencia']['DataFinal'])) : null,
                        'aliquota' => 0
                    ]);
                }
            }else{
                $empresaAtividade = new EmpresaAtividade();
                $empresaAtividade->insere([
                    'empresa_id' => $empresa->id,
                    'codigo_atividade' => $dados['Atividades']['Atividade']['CodigoTributacaoMunicipio'],
                    'descricao_atividade' => $dados['Atividades']['Atividade']['DescricaoCodigoTributacaoMunicípio'],
                    'vigencia_inicial' => date('Y-m-d', strtotime($dados['Atividades']['Atividade']['Vigencias']['Vigencia']['DataInicial'])),
                    'vigencia_final'   => (isset($dados['Atividades']['Atividade']['Vigencias']['Vigencia']['DataFinal'])) 
                        ? date('Y-m-d', strtotime($dados['Atividades']['Atividade']['Vigencias']['Vigencia']['DataFinal'])) : null,
                    'aliquota' => 0
                ]);
            }

            $baseCnaes = CnaeLc::pluck('descricao_cnae', 'cnae');

            $empresaCnae = new EmpresaCnae();
            if(is_array($dados['Cnaes']['CodigoCnae'])){
                foreach ($dados['Cnaes']['CodigoCnae'] as $key => $cnae) {
                    $descricao = $baseCnaes->get($cnae, 'CNAE não encontrado na base de dados do sistema.');
                    $empresaCnae->insere([
                        'empresa_id' => $empresa->id,
                        'codigo_cnae' => $cnae,
                        'descricao_cnae' => $descricao,
                        'principal' => ($key == 0) ? 1 : 2,
                    ]);
                }
            }else{
                $descricao = $baseCnaes->get($dados['Cnaes']['CodigoCnae'], 'CNAE não encontrado na base de dados do sistema.');
                $empresaCnae->insere([
                    'empresa_id' => $empresa->id,
                    'codigo_cnae' => $dados['Cnaes']['CodigoCnae'],
                    'descricao_cnae' => $descricao,
                    'principal' => 2,
                ]);
            }

            //MODIFICAR OS DADOS A SEREM SALVOS
            $empresa->is_mei = ($dados['OpcaoMei']['OptanteMei'] == 1) ? $dados['OpcaoMei']['OptanteMei'] : 0;
            $empresa->is_optante_simples_nac = ($dados['OpcaoSimplesNacional']['OptanteSimplesNacional'] == 1) ? 1 : 2;

            if($empresa->is_mei == 1){
                $empresa->regime_esp_tributacao = 5;
            }

            $empresa->dados_cadastrais = json_encode($dados);
            $empresa->save();*/

            $atividades = [];
            foreach ($consultarDadosCadastraisDTO->atividades as $atividade) {
                $atividades[] = [
                    'empresa_id' => $empresa->id,
                    'codigo_atividade' => $atividade['cTribMun'],
                    'descricao_atividade' => $atividade['xTribMun'],
                    'vigencia_inicial' => date('Y-m-d', strtotime($atividade['vigencia_data_inicial'])),
                    'vigencia_final'   => (isset($atividade['vigencia_data_final'])) ? $atividade['vigencia_data_final'] : null,
                    'aliquota' => $atividade['pAliq']
                ];
            }
            EmpresaAtividade::where('empresa_id', $empresa->id)->delete();
            EmpresaAtividade::insert($atividades);

            $empresa->dados_cadastrais = json_encode($consultarDadosCadastraisDTO);
            $empresa->save();
            
        }catch(\Exception $e){
            Log::error('Erro ao sincronizar dados cadastrais da empresa no provedor.', [
                'empresa_id' => $empresa->id,
                'erro' => $e->getMessage(),
            ]);
            session()->flash('danger', 'Não foi possível sincronizar os dados com a prefeitura. Tente novamente mais tarde.');
        }

        if(Auth::user()->is_admin == 1){
            return redirect()->route('admin.empresas.edit', $empresa->id);
        }

        return redirect()->route('empresas.edit', $empresa->id);
    }

    public function listagemSolicitacaoCompartilhamentoEmpresa(){
        $userId = Auth::user()->id;
        
        $solicitacoes = $this->empresaCompartilhadaModel
            ->with(['empresa', 'responsavel'])
            ->where('solicitante_user_id', $userId)
            //->where('autorizado', 'N')
            ->orderBy('created_at', 'desc')->paginate();
        
        return view('empresas.listagem_solicitacao_acesso_empresa')->with([
            'solicitacoes' => $solicitacoes
        ]);
    }

    public function novaSolicitacaoCompartilhamentoEmpresa(Request $request){
       return view('empresas.nova_solicitacao_acesso_empresa');
    }

    public function gravarSolicitacaoCompartilhamentoEmpresa(Request $request){
        $dados = $request->all();
        $userId = Auth::user()->id;
        $cnpj = preg_replace('/[^[:alnum:]_]/', '', $dados['cpf_cnpj']);
        $empresaSolicitada = $this->empresaModel
            ->where('user_id','<>', $userId)//não tem sentido solicitar acesso a minha propria empresa, apenas de terceiros
            ->where('cpf_cnpj', $cnpj)
            ->first();

        if(!is_null($empresaSolicitada)){
            $solicitacaoExiste = $this->empresaCompartilhadaModel->where('solicitante_user_id', $userId)
                ->where('empresa_id', $empresaSolicitada->id)
                //->where('autorizado', '')
                ->first();

            if(is_null($solicitacaoExiste)){
                $this->empresaCompartilhadaModel->create([
                    'empresa_id' => $empresaSolicitada->id,
                    'solicitante_user_id' => $userId,
                    'proprietario_user_id' => $empresaSolicitada->user_id,
                ]);

                session()->flash('success', 'Solicitação realizada com sucesso. Aguarde o usuário responsável pela empresa efetuar a liberação.');    
            }else{
                session()->flash('info', 'Você já solicitou acesso a esta empresa, verifique os status da liberação com o Usuário Responsável.');    
            }
        }else{
            session()->flash('danger', 'A Empresa solicitada do CNPJ informado não foi encontrada. Verifique se a empresa está cadastrada no sistema.');
        }

        return redirect()->route('empresas.listar-solicitacao-acesso-empresa');
    }

    public function listagemCompartilhamentoEmpresa(){
        $userId = Auth::user()->id;
        
        $solicitacoes = $this->empresaCompartilhadaModel
            ->with(['empresa', 'solicitante'])
            ->where('proprietario_user_id', $userId)
            //->where('autorizado', 'N')
            ->orderBy('created_at', 'desc')->paginate();
        
        return view('empresas.listagem_acesso_empresa')->with([
            'solicitacoes' => $solicitacoes
        ]);
    }

    public function alteraSolicitacaoCompartilhamentoEmpresa(Request $request, $id){
        $dados = $request->all();
        $id = base64_decode($id);
        $userId = Auth::user()->id;
        
        $solicitacao = $this->empresaCompartilhadaModel
            ->where('proprietario_user_id', $userId)
            //->where('autorizado', 'N')
            ->where('id', $id)
            ->first();
        
        if($solicitacao->autorizado === 'S'){
            $solicitacao->autorizado = 'N';
            session()->flash('danger', 'Bloqueio Realizado com Sucesso. O usuário solicitante não pode mais acessar a Empresa.');    
        }else{
            session()->flash('success', 'Liberação de acesso realizado com Sucesso. Agora o usuário solicitante pode Gerenciar a Empresa.');    
            $solicitacao->autorizado = 'S';
        }
        $solicitacao->save();
        
        return redirect()->route('empresas.list-solicitar-acesso-empresa');
    }

    public function removerCompartilhamento(Request $request, $id){
        $id = base64_decode($id);
        $userId = Auth::user()->id;
        
        $solicitacao = $this->empresaCompartilhadaModel
            ->where('proprietario_user_id', $userId)
            //->where('autorizado', 'N')
            ->where('id', $id)
            ->first();
        $solicitacao->delete();
        session()->flash('success', 'Solicitação de Compartilhamento de Empresa removido com sucesso.');    
        return redirect()->route('empresas.list-solicitar-acesso-empresa');
    }

    protected function saveOrUpdateSpedy($empresa){
        $spedyService = app(\App\Services\Spedy\SpedyService::class);

        try {
            if(is_null($empresa->spedy_id)){
                $data = [
                    'name' => $empresa->razao_social, //required
                    'legalName' => $empresa->nome_fantasia, //required
                    'federalTaxNumber' => $empresa->cpf_cnpj, //required
                    'address' => [ //required
                        'street' => $empresa->logradouro,
                        'district' => $empresa->bairro,
                        'postalCode' => Utilitarios::somenteNumeros($empresa->cep),
                        'number' => $empresa->numero,
                        'additionalInformation' => $empresa->complemento,
                        'city' => [
                                'code' => $empresa->cidade_id,
                                'name' => $empresa->cidade()->first()->municipio,
                                'state' => strtolower($empresa->cidade()->first()->estado()->first()->sigla)
                        ],
                        'country' => [
                                'code' => '1058',
                                'name' => 'Brasil',
                        ],
                        'cityName' => $empresa->cidade()->first()->municipio
                    ],
                    'stateTaxNumber' => null,//inscrição estadual
                    'cityTaxNumber' => $empresa->inscricao_municipal,
                    'email' => $empresa->email,
                    'phone' =>  Utilitarios::somenteNumeros($empresa->telefone1),
                    'mobilePhone' => Utilitarios::somenteNumeros($empresa->telefone2),
                    'taxRegime' => $empresa->regime,//taxRegime
                    'specialTaxRegime' => $empresa->regime_especial_tributacao,//specialTaxRegime
                    'simplesNacionalTaxRegime' => $empresa->simples_nacional_regime,//
                ];

                //Atividades Econômicas
                foreach($empresa->atividadesEmpresa()->get() as $key => $atividade){
                    $data['economicActivities'][] = [
                        'code' => $atividade->codigo_atividade,
                        'type' => ($key == 0) ? 'main' : 'secondary'
                    ];
                }
                
                $response = $spedyService->createCompany($data);
                $empresa->spedy_id = $response['id'];
                $empresa->spedy_api_key = $response['apiCredentials']['apiKey'];
                $empresa->save();
            } else {
                $data = [
                    'id' => $empresa->spedy_id,
                    'name' => $empresa->razao_social, //required
                    'legalName' => $empresa->nome_fantasia, //required
                    'federalTaxNumber' => $empresa->cpf_cnpj, //required
                    'address' => [ //required
                        'street' => $empresa->logradouro,
                        'district' => $empresa->bairro,
                        'postalCode' => Utilitarios::somenteNumeros($empresa->cep),
                        'number' => $empresa->numero,
                        'additionalInformation' => $empresa->complemento,
                        'city' => [
                                'code' => $empresa->cidade_id,
                                'name' => $empresa->cidade()->first()->municipio,
                                'state' => strtolower($empresa->cidade()->first()->estado()->first()->sigla)
                        ],
                        'country' => [
                                'code' => '1058',
                                'name' => 'Brasil',
                        ],
                        'cityName' => $empresa->cidade()->first()->municipio
                    ],
                    'stateTaxNumber' => null,//inscrição estadual
                    'cityTaxNumber' => $empresa->inscricao_municipal,
                    'email' => $empresa->email,
                    'phone' =>  Utilitarios::somenteNumeros($empresa->telefone1),
                    'mobilePhone' => Utilitarios::somenteNumeros($empresa->telefone2),
                    'taxRegime' => $empresa->regime,//taxRegime
                    'specialTaxRegime' => $empresa->regime_especial_tributacao,//specialTaxRegime
                    'simplesNacionalTaxRegime' => $empresa->simples_nacional_regime,//
                ];

                //Atividades Econômicas
                foreach($empresa->atividadesEmpresa()->get() as $key => $atividade){
                    $data['economicActivities'][] = [
                        'code' => $atividade->codigo_atividade,
                        'type' => ($key == 0) ? 'main' : 'secondary'
                    ];
                }
                $spedyService->updateCompany($empresa->spedy_id, $data);
            }

           
            $certificado = $empresa->certificado->first();
            $certificadoSpedy = $spedyService->verificarCertificado($empresa->spedy_id);

            if($certificado && !isset($certificadoSpedy[0]['id'])){
                $cd = $this->certManager->getCertificate($empresa->id);
                $certificadoUpload = $spedyService->uploadCertificate(
                    $empresa->spedy_id,
                    $cd['pfx'],
                    $cd['password']
                );
            }

            $dados =[
                'serviceInvoice' => [
                    'series' => $empresa->serie_dps,
                    'issueType' => 'website',
                    'environmentType'=> $empresa->ambiente_emissao == 'HOMOLOGACAO' ? 'development': 'production',
                    'nextNumber' => $empresa->num_ultimo_dps //número do próximo rps/dps
                ],
            ];
            $spedyService->setConfigurations($empresa->spedy_id, $dados);
        } catch (\RuntimeException $e) {
            Log::error('Erro ao configurar empresa na Spedy.', [
                'empresa_id' => $empresa->id,
                'erro' => $e->getMessage(),
            ]);
        }
    }

    protected function saveOrUpdateFocuNfe(Empresa $empresa){
        $regime_tributario = match ($empresa->regime) {
            'simplesNacional' => 1,
            'simplesNacionalExcessoSublimite' => 2,
            'regimeNormal' => 3,
            'simplesNacionalMEI' => 4,
            default => 1,
        };

        $dados = [
            'nome' => $empresa->razao_social,
            'nome_fantasia' => $empresa->nome_fantasia,
            'cnpj' => $empresa->cpf_cnpj,
            //'inscricao_estadual' => '123456',
            'inscricao_municipal' => $empresa->inscricao_municipal,

            'cep' => $empresa->cep,
            'bairro' => $empresa->bairro ,
            'complemento' => $empresa->complemento,
            'logradouro' => $empresa->logradouro,
            'municipio' => $empresa->cidade()->first()->municipio,
            'numero' => $empresa->numero,
            'pais' => 'Brasil',
            'regime_tributario' => $regime_tributario,
            'telefone' => '',
            'uf' => $empresa->cidade()->first()->estado()->first()->sigla,
            
            //Nfse
            'habilita_nfse' => true,

            //produção
            'proximo_numero_nfse_producao' => null,
            'serie_nfse_producao' => null,

            //homologacao
            'proximo_numero_nfse_homologacao' => '7',
            'serie_nfse_homologacao' => '0008',
        ];

        $certificado = $empresa->certificado->first();
        if($certificado){
            $cd = $this->certManager->getCertificate($empresa->id);
            $dados['arquivo_certificado_base64'] = base64_encode(file_get_contents($cd['pfx']));
            $dados['senha_certificado'] = $cd['password'];
        }

        if(!empty($empresa->focunfe_id)){
            $resultado = $this->focuNfeService->atualizarEmpresa($empresa->focunfe_id, $dados);
        }else{
            $resultado = $this->focuNfeService->criarEmpresa($dados);
        }
        
        $empresa->focunfe_id = $resultado['id'];
        $empresa->focunfe_token_hmg = $resultado['token_homologacao'];
        $empresa->focunfe_token_prd = $resultado['token_producao'];
        $empresa->save();
    }
}
