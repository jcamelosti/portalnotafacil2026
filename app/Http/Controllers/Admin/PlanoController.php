<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\Plano;
use App\Models\PlanoVariacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cadastro de planos (admin). As variações (período/valor) ficam em PlanoVariacaoController,
 * exibidas dentro da edição do plano.
 */
class PlanoController extends Controller
{
    public function index()
    {
        $planos = Plano::withCount(['variacoes', 'empresas'])
            ->withMin('variacoes', 'valor')
            ->withMax('variacoes', 'valor')
            ->orderBy('id', 'desc')
            ->paginate(15);

        // Indicadores gerais (independem da paginação)
        $resumo = (object) [
            'planos' => Plano::count(),
            'variacoes' => PlanoVariacao::count(),
            'empresas' => Empresa::whereNotNull('plano_id')->count(),
            'sem_variacao_visivel' => Plano::whereDoesntHave('variacoes', fn ($q) => $q->where('exibir_site', 1))->count(),
        ];

        return view('admin.planos.index')->with(['planos' => $planos, 'resumo' => $resumo]);
    }

    public function create()
    {
        $plano = new Plano();
        $plano->exibir_site = 1;
        $plano->emitir_nfse = 1;
        $plano->consulta_dfe = 0;

        return view('admin.planos.criar')->with(['plano' => $plano]);
    }

    public function store(Request $request)
    {
        $plano = Plano::create($this->dadosValidados($request));

        session()->flash('message', 'Plano cadastrado com sucesso. Agora cadastre as variações (períodos e valores).');
        return redirect()->route('admin.planos.edit', $plano);
    }

    public function edit(Plano $plano)
    {
        $variacoes = $plano->variacoes()
            ->withCount('faturaItens')
            ->orderBy('fator_vigencia')
            ->orderBy('id')
            ->get();

        return view('admin.planos.editar')->with([
            'plano' => $plano,
            'variacoes' => $variacoes,
            'empresasAtivas' => $plano->totalEmpresasVinculadas(false),
            'totalEmpresasVinculadas' => $plano->totalEmpresasVinculadas(true),
        ]);
    }

    public function update(Request $request, Plano $plano)
    {
        $plano->update($this->dadosValidados($request));

        session()->flash('message', 'Plano atualizado com sucesso.');
        return redirect()->route('admin.planos.edit', $plano);
    }

    /**
     * Soft delete do plano e de suas variações. Bloqueado enquanto houver empresa vinculada
     * (inclusive excluídas), pois empresas.plano_id não tem FK e a renovação depende do plano.
     */
    public function destroy(Plano $plano)
    {
        $vinculadas = $plano->totalEmpresasVinculadas(true);

        if ($vinculadas > 0) {
            session()->flash('danger', "O plano <b>" . e($plano->plano_nome) . "</b> não pode ser excluído: há {$vinculadas} empresa(s) vinculada(s). Altere o plano dessas empresas antes.");
            return redirect()->route('admin.planos.edit', $plano);
        }

        DB::transaction(function () use ($plano) {
            $plano->variacoes()->delete();
            $plano->delete();
        });

        session()->flash('message', 'Plano <b>' . e($plano->plano_nome) . '</b> excluído.');
        return redirect()->route('admin.planos.index');
    }

    private function dadosValidados(Request $request): array
    {
        $dados = $request->validate([
            'plano_nome' => ['required', 'string', 'max:255'],
            'plano_descricao' => ['nullable', 'string', 'max:5000'],
            'plano_detalhes' => ['nullable', 'string', 'max:5000'],
        ], [], [
            'plano_nome' => 'nome do plano',
            'plano_descricao' => 'descrição',
            'plano_detalhes' => 'recursos do plano',
        ]);

        // Colunas text NOT NULL sem default: vazio vira ''
        $dados['plano_descricao'] = trim($dados['plano_descricao'] ?? '');

        // Recursos: um por linha no formulário; gravados separados por ";" (formato lido nas telas de licença)
        $dados['plano_detalhes'] = collect(preg_split('/\r\n|\r|\n|;/', $dados['plano_detalhes'] ?? ''))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->implode(';');

        $dados['exibir_site'] = $request->boolean('exibir_site') ? 1 : 0;
        $dados['emitir_nfse'] = $request->boolean('emitir_nfse') ? 1 : 0;
        $dados['consulta_dfe'] = $request->boolean('consulta_dfe') ? 1 : 0;

        return $dados;
    }
}
