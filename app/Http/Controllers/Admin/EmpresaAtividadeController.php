<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\EmpresaAtividade;
use Illuminate\Http\Request;

class EmpresaAtividadeController extends Controller
{
    private $atividadesModel;

    public function __construct(EmpresaAtividade $atividadesModel)
    {
        $this->atividadesModel = $atividadesModel;
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $empresaId = $request->input('empresa-id');
        session()->put('empresa_id', $empresaId);
        
        $atividades = $this->atividadesModel
            ->where('empresa_id', $empresaId)
            ->orderBy('codigo_atividade')
            ->paginate(15)
            ->appends($request->all());
        
        return view('admin.empresa-atividades.index')->with([
            'atividades' => $atividades,
            'empresaId' => $empresaId,
            'empresa' => Empresa::find($empresaId),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        // A empresa vem explícita no link (?empresa-id=); a sessão fica como fallback.
        $empresa = Empresa::find($request->input('empresa-id', session()->get('empresa_id')));

        if (is_null($empresa)) {
            session()->flash('danger', 'Selecione a empresa antes de cadastrar uma atividade.');
            return redirect()->route('admin.empresas.index');
        }

        $atividade = new EmpresaAtividade();
        $atividade->empresa_id = $empresa->id;
                
        return view('admin.empresa-atividades.criar')->with([
            'atividade' => $atividade,
            'empresa' => $empresa,
        ]);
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
        // Empresa enviada pelo formulário (hidden); a sessão fica como fallback.
        $dados['empresa_id'] = $request->input('empresa_id') ?: session()->get('empresa_id');

        if (!Empresa::whereKey($dados['empresa_id'])->exists()) {
            session()->flash('danger', 'Empresa não informada. Abra as atividades a partir da edição da empresa.');
            return redirect()->route('admin.empresas.index');
        }

        $dados['aliquota'] = 0.0;
        $cnae = $this
            ->atividadesModel
            ->create($dados);

        if ($cnae->id != null) {
            session()->flash('message', 'Registro Inserido com Sucesso.');
        } else {
            session()->flash('danger', 'O Registro não pode ser Inserido. Tente Novamente.');
        }

        return redirect()->route('admin.empresa-atividades.edit', $cnae->id);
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
        $atividade = $this->atividadesModel
            ->find($id);
        
        return view('admin.empresa-atividades.editar')->with([
            'atividade' => $atividade,
            'empresa' => Empresa::find($atividade->empresa_id),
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
        $dados = $request->all();
        $cnae = $this->atividadesModel->find($id);       
        $cnae->update($dados);

        session()->flash('message', 'Registro Atualizado com Sucesso.');
        return redirect()->route('admin.empresa-atividades.edit', $id);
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
}
