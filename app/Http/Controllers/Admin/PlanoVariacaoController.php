<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plano;
use App\Models\PlanoVariacao;
use Illuminate\Http\Request;

/**
 * Variações de um plano (período de vigência + valor). A listagem fica na edição do plano.
 *
 * Regra: um plano com empresas ativas precisa manter ao menos uma variação visível
 * (exibir_site = 1), pois a renovação de licença do cliente lista apenas essas.
 */
class PlanoVariacaoController extends Controller
{
    public function create(Plano $plano)
    {
        $variacao = new PlanoVariacao();
        $variacao->plano_id = $plano->id;
        $variacao->fator_vigencia = 30;
        $variacao->exibir_site = 1;

        return view('admin.planos.variacoes.criar')->with([
            'plano' => $plano,
            'variacao' => $variacao,
        ]);
    }

    public function store(Request $request, Plano $plano)
    {
        $dados = $this->dadosValidados($request);
        $dados['plano_id'] = $plano->id;

        PlanoVariacao::create($dados);

        session()->flash('message', 'Variação <b>' . e($dados['descricao']) . '</b> cadastrada com sucesso.');
        return redirect()->route('admin.planos.edit', $plano);
    }

    public function edit(Plano $plano, PlanoVariacao $variacao)
    {
        $this->garantirPertenceAoPlano($plano, $variacao);

        return view('admin.planos.variacoes.editar')->with([
            'plano' => $plano,
            'variacao' => $variacao,
            'faturasVinculadas' => $variacao->faturaItens()->count(),
        ]);
    }

    public function update(Request $request, Plano $plano, PlanoVariacao $variacao)
    {
        $this->garantirPertenceAoPlano($plano, $variacao);
        $dados = $this->dadosValidados($request);

        if ($variacao->exibir_site && !$dados['exibir_site'] && $this->ehUltimaVisivelComEmpresas($plano, $variacao)) {
            session()->flash('danger', 'Esta é a única variação visível de um plano com empresas ativas. Cadastre ou exiba outra variação antes de ocultá-la.');
            return redirect()->route('admin.planos.variacoes.edit', [$plano, $variacao])->withInput();
        }

        $variacao->update($dados);

        session()->flash('message', 'Variação <b>' . e($variacao->descricao) . '</b> atualizada. Faturas já emitidas mantêm o valor original.');
        return redirect()->route('admin.planos.edit', $plano);
    }

    /** Soft delete: faturas antigas continuam exibindo a variação (relação com withTrashed). */
    public function destroy(Plano $plano, PlanoVariacao $variacao)
    {
        $this->garantirPertenceAoPlano($plano, $variacao);

        if ($variacao->exibir_site && $this->ehUltimaVisivelComEmpresas($plano, $variacao)) {
            session()->flash('danger', 'A variação <b>' . e($variacao->descricao) . '</b> não pode ser excluída: é a única visível de um plano com empresas ativas.');
            return redirect()->route('admin.planos.edit', $plano);
        }

        $variacao->delete();

        session()->flash('message', 'Variação <b>' . e($variacao->descricao) . '</b> excluída.');
        return redirect()->route('admin.planos.edit', $plano);
    }

    private function garantirPertenceAoPlano(Plano $plano, PlanoVariacao $variacao): void
    {
        abort_unless((int) $variacao->plano_id === (int) $plano->id, 404);
    }

    private function ehUltimaVisivelComEmpresas(Plano $plano, PlanoVariacao $variacao): bool
    {
        $outrasVisiveis = $plano->variacoes()
            ->where('exibir_site', 1)
            ->where('id', '<>', $variacao->id)
            ->exists();

        return !$outrasVisiveis && $plano->totalEmpresasVinculadas(false) > 0;
    }

    private function dadosValidados(Request $request): array
    {
        // Aceita "1.234,56" ou "1234.56"
        $valor = (string) $request->input('valor');
        if (strpos($valor, ',') !== false) {
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        }
        $request->merge(['valor' => $valor]);

        $dados = $request->validate([
            'descricao' => ['required', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'fator_vigencia' => ['required', 'integer', 'min:1', 'max:3650'],
        ], [], [
            'descricao' => 'descrição',
            'valor' => 'valor',
            'fator_vigencia' => 'vigência (dias)',
        ]);

        $dados['descricao'] = trim($dados['descricao']);
        $dados['valor'] = round((float) $dados['valor'], 2);
        $dados['fator_vigencia'] = (int) $dados['fator_vigencia'];
        $dados['exibir_site'] = $request->boolean('exibir_site') ? 1 : 0;

        return $dados;
    }
}
