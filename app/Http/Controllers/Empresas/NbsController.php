<?php

namespace App\Http\Controllers\Empresas;

use App\Http\Controllers\Controller;
use App\Models\CorrelacaoTribMunTribNac;
use App\Models\Empresa;
use App\Models\EmpresaNbs;
use App\Models\Nbs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NbsController extends Controller
{
    private $correlacaoTribMunTribNacModel;
    private $nbsModel;

    public function __construct(
        CorrelacaoTribMunTribNac $correlacaoTribMunTribNacModel, Nbs $nbsModel
    )
    {
        $this->correlacaoTribMunTribNacModel = $correlacaoTribMunTribNacModel;
        $this->nbsModel = $nbsModel;
    }

    public function index(Request $request, Empresa $empresa){
        $this->autorizar($empresa);
        $query = EmpresaNbs::porEmpresa($empresa->id)->with('correlacaoTrib');

        $empresasNbss = $query
            ->paginate(15)
            ->withQueryString();

        return view('empresas.empresa-nbs.index')->with([
            'empresasNbss' => $empresasNbss,
            'empresa' => $empresa
        ]);
    }

    public function edit(Empresa $empresa, EmpresaNbs $empresaNbs){
        $this->autorizar($empresa, $empresaNbs);
        $tributacaoNacList = $this->correlacaoTribMunTribNacModel->listCorrelacao($empresa->id);
        $nbsList = $this->nbsModel->getListaNbsPorCodigo();

        return view('empresas.empresa-nbs.edit')->with([
            'empresa' => $empresa,
            'empresaNbs' => $empresaNbs,
            'tributacaoNacList' => $tributacaoNacList,
            'nbsList' => $nbsList
        ]);
    }

    public function update(Request $request, Empresa $empresa, EmpresaNbs $empresaNbs){
        $this->autorizar($empresa, $empresaNbs);

        $dados = $request->all();

        if (!$this->correlacaoDaEmpresa($empresa, $dados['correlaca_trib_id'] ?? null)) {
            session()->flash('danger', 'Correlação tributária inválida para esta empresa.');
            return back()->withInput();
        }
        
        $nbs = $this->nbsModel->where('codigo', $dados['nbs_id'] ?? null)->first();

        if (!$nbs) {
            session()->flash('danger', 'NBS não encontrado.');
            return back()->withInput();
        }
        
        $empresaNbs->correlaca_trib_id = $dados['correlaca_trib_id'];
        $empresaNbs->codigo = $nbs->codigo;
        $empresaNbs->descricao = $nbs->descricao;

        $empresaNbsExiste = EmpresaNbs::where('empresa_id', $empresa->id)
            ->where('codigo', $nbs->codigo)
            ->where('id', '<>', $empresaNbs->id)
            ->first();
    
        if($empresaNbsExiste){
            session()->flash('danger', 'Já existe um registro com os dados informado. Confira');
            return redirect()->route('empresa-nbs.edit', [$empresa, $empresaNbsExiste]);
        }
        
        $empresaNbs->save();

        session()->flash('message', 'Registro Alterado com Sucesso.');

        return redirect()->route('empresa-nbs.index', $empresa);
    }

    public function create(Empresa $empresa){
        $this->autorizar($empresa);
        $tributacaoNacList = $this->correlacaoTribMunTribNacModel->listCorrelacao($empresa->id);
        $nbsList = $this->nbsModel->getListaNbsPorCodigo();

        return view('empresas.empresa-nbs.create')->with([
            'empresa' => $empresa,
            'empresaNbs' => new EmpresaNbs(),
            'tributacaoNacList' => $tributacaoNacList,
            'nbsList' => $nbsList
        ]);
    }

    public function store(Request $request, Empresa $empresa){
        $this->autorizar($empresa);

        $dados = $request->all();

        if (!$this->correlacaoDaEmpresa($empresa, $dados['correlaca_trib_id'] ?? null)) {
            session()->flash('danger', 'Correlação tributária inválida para esta empresa.');
            return back()->withInput();
        }

        $empresaNbsExiste = EmpresaNbs::where('empresa_id', $empresa->id)
            ->where('correlaca_trib_id', $dados['correlaca_trib_id'])
            ->where('codigo', '<>', $dados['nbs_id'])
            ->first();
    
        if($empresaNbsExiste){
            session()->flash('danger', 'Já existe um registro com os dados informado. Confira');
            return redirect()->route('empresa-nbs.edit', [$empresa, $empresaNbsExiste]);
        }

        $nbs = $this->nbsModel->where('codigo', $dados['nbs_id'] ?? null)->first();

        if (!$nbs) {
            session()->flash('danger', 'NBS não encontrado.');
            return back()->withInput();
        }

        $empresaNbs = [
            'empresa_id' => $empresa->id,
            'correlaca_trib_id' => $dados['correlaca_trib_id'],
            'codigo' => $nbs->codigo,
            'descricao' => $nbs->descricao,
        ];

        $ins = EmpresaNbs::create($empresaNbs);
        session()->flash('success', 'Registro adicionado com sucesso!');
        
        return redirect()->route('empresa-nbs.edit', [$empresa, $ins]);
    }

    /**
     * Garante que o usuário logado acessa a empresa (dono ou compartilhamento autorizado)
     * e, quando informado, que o registro pertence a ela. Evita acesso por troca de ID na URL.
     */
    private function autorizar(Empresa $empresa, $registro = null): void
    {
        abort_unless(Empresa::acessivelPor(Auth::id())->whereKey($empresa->id)->exists(), 403);

        if ($registro !== null) {
            abort_unless((int) $registro->empresa_id === (int) $empresa->id, 404);
        }
    }

    private function correlacaoDaEmpresa(Empresa $empresa, $correlacaoId): bool
    {
        return $correlacaoId !== null && $correlacaoId !== ''
            && CorrelacaoTribMunTribNac::where('id', $correlacaoId)->where('empresa_id', $empresa->id)->exists();
    }
}
