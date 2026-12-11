<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassificacaoTributaria;
use App\Models\CstIbsCbs;
use App\Models\Empresa;
use App\Models\EmpresaAtividade;
use App\Models\EmpresaNbs;
use App\Models\EmpresaTributacao;
use App\Models\IndOpIbsCbs;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Tributação IBS/CBS da empresa (admin), aninhada em empresas/{empresa}/tributacoes.
 *
 * A emissão (EmissorNotaService / EmissorAmbienteNacionalService) grava os registros com
 * firstOrCreate pela combinação empresa + CST + classificação + cTribNac + cTribMun + NBS + indicador;
 * por isso o cadastro manual não permite duplicar essa combinação.
 */
class EmpresaTributacaoController extends Controller
{
    public function index(Request $request, Empresa $empresa)
    {
        $filtros = [
            'status' => (string) $request->input('status', ''),
            'cst_ibs_cbs_id' => (string) $request->input('cst_ibs_cbs_id', ''),
        ];

        $tributacoes = $empresa->empresaTributacoes()
            ->with(['cstIbsCbs', 'classificacaoTributaria', 'indicadorOperacao', 'empresaNbs'])
            ->when($filtros['status'] === 'vigente', fn ($q) => $q->vigentesEm())
            ->when(in_array($filtros['status'], ['1', '0'], true), fn ($q) => $q->where('ativo', (int) $filtros['status']))
            ->when($filtros['cst_ibs_cbs_id'] !== '', fn ($q) => $q->where('cst_ibs_cbs_id', $filtros['cst_ibs_cbs_id']))
            ->orderByDesc('ativo')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $resumo = (object) [
            'total' => $empresa->empresaTributacoes()->count(),
            'ativas' => $empresa->empresaTributacoes()->where('ativo', true)->count(),
            'vigentes' => $empresa->empresaTributacoes()->vigentesEm()->count(),
            'inativas' => $empresa->empresaTributacoes()->where('ativo', false)->count(),
        ];

        return view('admin.empresas.tributacoes.index')->with([
            'empresa' => $empresa,
            'tributacoes' => $tributacoes,
            'resumo' => $resumo,
            'filtros' => $filtros,
            'cstList' => CstIbsCbs::orderBy('codigo')->get(['id', 'codigo', 'descricao'])
                ->mapWithKeys(fn ($c) => [$c->id => $c->codigo . ' - ' . $c->descricao])->all(),
        ]);
    }

    public function create(Empresa $empresa)
    {
        // Mesma vigência padrão gravada pela emissão
        $tributacao = new EmpresaTributacao([
            'vigencia_inicio' => '2027-01-01',
            'vigencia_fim' => '2032-12-31',
            'ativo' => true,
        ]);

        return view('admin.empresas.tributacoes.criar', $this->dadosFormulario($empresa, $tributacao));
    }

    public function store(Request $request, Empresa $empresa)
    {
        $dados = $this->dadosValidados($request, $empresa);

        if ($existente = $this->duplicada($empresa, $dados)) {
            session()->flash('danger', 'Já existe uma tributação com essa mesma combinação (#' . $existente->id . ').');
            return redirect()->route('admin.empresas.tributacoes.edit', [$empresa, $existente]);
        }

        $tributacao = $empresa->empresaTributacoes()->create($dados);

        session()->flash('message', 'Tributação cadastrada com sucesso.');
        return redirect()->route('admin.empresas.tributacoes.edit', [$empresa, $tributacao]);
    }

    public function edit(Empresa $empresa, EmpresaTributacao $tributacao)
    {
        $this->garantirPertence($empresa, $tributacao);

        return view('admin.empresas.tributacoes.editar', $this->dadosFormulario($empresa, $tributacao));
    }

    public function update(Request $request, Empresa $empresa, EmpresaTributacao $tributacao)
    {
        $this->garantirPertence($empresa, $tributacao);

        $dados = $this->dadosValidados($request, $empresa);

        if ($existente = $this->duplicada($empresa, $dados, $tributacao->id)) {
            session()->flash('danger', 'Já existe uma tributação com essa mesma combinação (#' . $existente->id . '). Nada foi alterado.');
            return redirect()->route('admin.empresas.tributacoes.edit', [$empresa, $tributacao]);
        }

        $tributacao->update($dados);

        session()->flash('message', 'Tributação atualizada com sucesso.');
        return redirect()->route('admin.empresas.tributacoes.edit', [$empresa, $tributacao]);
    }

    /**
     * Nenhuma tabela referencia empresa_tributacoes; a emissão recria o registro se voltar a usar a combinação.
     */
    public function destroy(Empresa $empresa, EmpresaTributacao $tributacao)
    {
        $this->garantirPertence($empresa, $tributacao);

        $tributacao->delete();

        session()->flash('message', 'Tributação #' . $tributacao->id . ' excluída.');
        return redirect()->route('admin.empresas.tributacoes.index', $empresa);
    }

    private function garantirPertence(Empresa $empresa, EmpresaTributacao $tributacao): void
    {
        abort_unless((int) $tributacao->empresa_id === (int) $empresa->id, 404);
    }

    private function dadosValidados(Request $request, Empresa $empresa): array
    {
        $dados = $request->validate([
            'cst_ibs_cbs_id' => ['required', 'integer', Rule::exists('cst_ibs_cbs', 'id')],
            'classificacao_tributaria_id' => [
                'required', 'integer',
                Rule::exists('classificacoes_tributarias', 'id')->where('cst_id', (int) $request->input('cst_ibs_cbs_id')),
            ],
            'empresa_nbs_id' => [
                'required', 'integer',
                Rule::exists('empresa_nbs', 'id')->where('empresa_id', $empresa->id),
            ],
            'indicador_operacao_id' => ['nullable', 'integer', Rule::exists('ind_op_ibs_cbs', 'id')],
            'c_trib_mun' => ['nullable', 'string', 'max:30'],
            'vigencia_inicio' => ['nullable', 'date'],
            'vigencia_fim' => ['nullable', 'date', 'after_or_equal:vigencia_inicio'],
        ], [
            'classificacao_tributaria_id.exists' => 'A classificação tributária não pertence ao CST selecionado.',
            'empresa_nbs_id.exists' => 'O NBS selecionado não pertence a esta empresa.',
        ], [
            'cst_ibs_cbs_id' => 'CST IBS/CBS',
            'classificacao_tributaria_id' => 'classificação tributária',
            'empresa_nbs_id' => 'NBS',
            'indicador_operacao_id' => 'indicador de operação',
            'c_trib_mun' => 'cód. trib. municipal',
            'vigencia_inicio' => 'início da vigência',
            'vigencia_fim' => 'fim da vigência',
        ]);

        // cTribNac vem da correlação do NBS (mesma regra da emissão: NBS vinculado ao cTribNac usado na nota)
        $nbs = EmpresaNbs::with('correlacaoTrib')->find($dados['empresa_nbs_id']);
        $dados['c_trib_nac'] = optional($nbs->correlacaoTrib)->cTribNac;

        $dados['c_trib_mun'] = ($dados['c_trib_mun'] ?? '') !== '' ? trim($dados['c_trib_mun']) : null;
        $dados['indicador_operacao_id'] = $dados['indicador_operacao_id'] ?? null;
        $dados['ativo'] = $request->boolean('ativo');

        return $dados;
    }

    /**
     * Mesma chave do firstOrCreate da emissão.
     */
    private function duplicada(Empresa $empresa, array $dados, ?int $ignorarId = null): ?EmpresaTributacao
    {
        return EmpresaTributacao::where('empresa_id', $empresa->id)
            ->where('cst_ibs_cbs_id', $dados['cst_ibs_cbs_id'])
            ->where('classificacao_tributaria_id', $dados['classificacao_tributaria_id'])
            ->where('c_trib_nac', $dados['c_trib_nac'])
            ->where('c_trib_mun', $dados['c_trib_mun'])
            ->where('empresa_nbs_id', $dados['empresa_nbs_id'])
            ->where('indicador_operacao_id', $dados['indicador_operacao_id'])
            ->when($ignorarId, fn ($q) => $q->where('id', '<>', $ignorarId))
            ->first();
    }

    private function dadosFormulario(Empresa $empresa, EmpresaTributacao $tributacao): array
    {
        $atividades = EmpresaAtividade::where('empresa_id', $empresa->id)
            ->orderBy('codigo_atividade')
            ->get(['codigo_atividade', 'descricao_atividade'])
            ->mapWithKeys(fn ($a) => [
                $a->codigo_atividade => $a->codigo_atividade . ' - ' . mb_substr((string) $a->descricao_atividade, 0, 80),
            ])->all();

        // Valor gravado que não está mais entre as atividades da empresa continua selecionável
        if ($tributacao->c_trib_mun && !array_key_exists($tributacao->c_trib_mun, $atividades)) {
            $atividades = [$tributacao->c_trib_mun => $tributacao->c_trib_mun . ' (atividade não cadastrada)'] + $atividades;
        }

        return [
            'empresa' => $empresa,
            'tributacao' => $tributacao,
            'cstList' => CstIbsCbs::orderBy('codigo')->get(['id', 'codigo', 'descricao'])
                ->mapWithKeys(fn ($c) => [$c->id => $c->codigo . ' - ' . $c->descricao])->all(),
            'classificacoes' => ClassificacaoTributaria::orderBy('codigo')->get(['id', 'codigo', 'descricao', 'cst_id'])
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'cst_id' => $c->cst_id,
                    'texto' => $c->codigo . ' - ' . mb_substr((string) $c->descricao, 0, 120),
                ])->values()->all(),
            'indicadorList' => IndOpIbsCbs::orderBy('codigo')->get(['id', 'codigo', 'descricao'])
                ->mapWithKeys(fn ($i) => [$i->id => $i->codigo . ' - ' . mb_substr((string) $i->descricao, 0, 120)])->all(),
            'nbsList' => EmpresaNbs::porEmpresa($empresa->id)->with('correlacaoTrib')->orderBy('codigo')->get()
                ->mapWithKeys(fn ($n) => [
                    $n->id => $n->codigo . ' - ' . mb_substr((string) $n->descricao, 0, 80)
                        . ($n->correlacaoTrib ? ' · cTribNac ' . $n->correlacaoTrib->cTribNac : ' · sem correlação'),
                ])->all(),
            'atividadeList' => $atividades,
        ];
    }
}
