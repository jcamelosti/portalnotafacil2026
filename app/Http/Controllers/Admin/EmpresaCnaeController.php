<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\EmpresaCnae;
//use App\Models\EmpresaCnae;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;

class EmpresaCnaeController extends Controller
{
    private $cnaesModel;

    public function __construct(EmpresaCnae $cnaesModel)
    {
        $this->cnaesModel = $cnaesModel;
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
        
        $cnaes = $this->cnaesModel
            ->where('empresa_id', $empresaId)
            ->orderBy('principal')
            ->orderBy('codigo_cnae')
            ->paginate(15)
            ->appends($request->all());
        
        return view('admin.empresa-cnaes.index')->with([
            'cnaes' => $cnaes,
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
            session()->flash('danger', 'Selecione a empresa antes de cadastrar um CNAE.');
            return redirect()->route('admin.empresas.index');
        }

        // Antes: new stdClass() sem import (a classe não existe no namespace Admin) gerava erro 500.
        $cnae = new EmpresaCnae(['empresa_id' => $empresa->id, 'principal' => 2]);

        return view('admin.empresa-cnaes.criar')->with([
            'cnae' => $cnae,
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
            session()->flash('danger', 'Empresa não informada. Abra os CNAEs a partir da edição da empresa.');
            return redirect()->route('admin.empresas.index');
        }

        $cnae = $this
            ->cnaesModel
            ->create($dados);

        if ($cnae->id != null) {
            session()->flash('message', 'Registro Inserido com Sucesso.');
        } else {
            session()->flash('danger', 'O Registro não pode ser Inserido. Tente Novamente.');
        }

        return redirect()->route('admin.empresa-cnaes.edit', $cnae->id);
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
        $cnae = $this->cnaesModel
            ->find($id);
                    
        return view('admin.empresa-cnaes.editar')->with([
            'cnae' => $cnae,
            'empresa' => Empresa::find($cnae->empresa_id),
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
        $cnae = $this->cnaesModel->find($id);       
        $cnae->update($dados);

        session()->flash('message', 'Registro Atualizado com Sucesso.');
        return redirect()->route('admin.empresa-cnaes.edit', $id);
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
