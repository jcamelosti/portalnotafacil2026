<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EndPoint;
use App\Models\Uf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Cadastro de endpoints de emissão por município (admin).
 * Sem exclusão: remover o registro tira o município do cadastro de empresa e quebra a emissão
 * SOAP das empresas da cidade. Pelo mesmo motivo o município não muda na edição.
 * O campo status é só informativo (nenhuma consulta filtra por ele).
 */
class EndPointController extends Controller
{
    public function index(Request $request)
    {
        $filtros = [
            'q' => trim((string) $request->query('q', '')),
            'uf_id' => (string) $request->query('uf_id', ''),
            'provedor' => (string) $request->query('provedor', ''),
            'status' => (string) $request->query('status', ''),
        ];

        $endpoints = EndPoint::query()
            ->leftJoin('municipios_ibge', 'municipios_ibge.codigo', '=', 'endpoints.codigo_municipio')
            ->leftJoin('ufs', 'ufs.id', '=', 'municipios_ibge.uf_id')
            ->select('endpoints.*', 'municipios_ibge.municipio as municipio_nome', 'ufs.sigla as uf_sigla')
            ->withCount('empresas')
            ->when($filtros['q'] !== '', function ($query) use ($filtros) {
                $query->where(function ($sub) use ($filtros) {
                    $sub->where('municipios_ibge.municipio', 'like', '%' . $filtros['q'] . '%');
                    if (ctype_digit($filtros['q'])) {
                        $sub->orWhere('endpoints.codigo_municipio', $filtros['q']);
                    }
                });
            })
            ->when($filtros['uf_id'] !== '', fn ($query) => $query->where('municipios_ibge.uf_id', $filtros['uf_id']))
            ->when($filtros['provedor'] !== '', fn ($query) => $query->where('endpoints.provedor', $filtros['provedor']))
            ->when($filtros['status'] !== '', fn ($query) => $query->where('endpoints.status', $filtros['status'] === '1' ? 1 : 0))
            // Registros com código fora de municipios_ibge vão para o fim
            ->orderByRaw('municipios_ibge.municipio IS NULL')
            ->orderBy('municipios_ibge.municipio')
            ->orderBy('endpoints.id')
            ->paginate(20)
            ->withQueryString();

        // Indicadores gerais (independem de filtro e paginação)
        $resumo = DB::table('endpoints')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("COALESCE(SUM(provedor IN ('" . implode("','", EndPoint::PROVEDORES_WEBSERVICE) . "')), 0) as webservice")
            ->selectRaw('COALESCE(SUM(EXISTS(SELECT 1 FROM empresas WHERE empresas.cidade_id = endpoints.codigo_municipio AND empresas.deleted_at IS NULL)), 0) as com_empresas')
            ->selectRaw('COALESCE(SUM(status <> 1), 0) as inativos')
            ->first();

        return view('admin.endpoints.index')->with([
            'endpoints' => $endpoints,
            'resumo' => $resumo,
            'filtros' => $filtros,
            'ufs' => $this->listaUfs(),
        ]);
    }

    public function create()
    {
        $endpoint = new EndPoint();
        $endpoint->provedor = 'outros';
        $endpoint->status = 1;

        return view('admin.endpoints.criar')->with([
            'endpoint' => $endpoint,
            'ufs' => $this->listaUfs(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'codigo_municipio' => [
                'required', 'integer',
                Rule::exists('municipios_ibge', 'codigo'),
                Rule::unique('endpoints', 'codigo_municipio'),
            ],
        ], [
            'codigo_municipio.unique' => 'Este município já possui endpoint cadastrado. Use a pesquisa para editá-lo.',
        ], [
            'codigo_municipio' => 'município',
        ]);

        $endpoint = EndPoint::create(
            ['codigo_municipio' => (int) $request->input('codigo_municipio')] + $this->dadosValidados($request)
        );

        session()->flash('message', 'Endpoint cadastrado. O município já pode ser selecionado no cadastro de empresa.');
        return redirect()->route('admin.endpoints.edit', $endpoint);
    }

    public function edit(EndPoint $endpoint)
    {
        $endpoint->load('municipio.estado')->loadCount('empresas');

        return view('admin.endpoints.editar')->with(['endpoint' => $endpoint]);
    }

    public function update(Request $request, EndPoint $endpoint)
    {
        // codigo_municipio fica fora: o município não muda na edição
        $endpoint->update($this->dadosValidados($request));

        session()->flash('message', 'Endpoint atualizado com sucesso.');
        return redirect()->route('admin.endpoints.edit', $endpoint);
    }

    private function dadosValidados(Request $request): array
    {
        $usaWebservice = in_array($request->input('provedor'), EndPoint::PROVEDORES_WEBSERVICE, true);
        $regraUrl = [$usaWebservice ? 'required' : 'nullable', 'string', 'max:2000', 'url'];

        $dados = $request->validate([
            'provedor' => ['required', Rule::in(array_keys(EndPoint::PROVEDORES))],
            'url_endpoint' => $regraUrl,
            'url_endpoint2' => $regraUrl,
        ], [
            'url_endpoint.required' => 'Informe a URL de produção: o provedor selecionado emite por webservice.',
            'url_endpoint2.required' => 'Informe a URL de homologação: o provedor selecionado emite por webservice.',
        ], [
            'provedor' => 'provedor',
            'url_endpoint' => 'URL de produção',
            'url_endpoint2' => 'URL de homologação',
        ]);

        // Colunas NOT NULL: sem URL, grava o marcador já usado nos registros existentes
        foreach (['url_endpoint', 'url_endpoint2'] as $campo) {
            $dados[$campo] = trim((string) ($dados[$campo] ?? '')) ?: EndPoint::URL_NAO_UTILIZADA;
        }

        $dados['status'] = $request->boolean('status') ? 1 : 0;

        return $dados;
    }

    private function listaUfs(): array
    {
        // ids >= 28 não são UFs (mesmo critério de SiteController::buscarEstadosJson)
        return Uf::query()
            ->where('id', '<', 28)
            ->orderBy('sigla')
            ->get(['id', 'sigla', 'nome'])
            ->mapWithKeys(fn ($uf) => [$uf->id => $uf->sigla . ' - ' . trim($uf->nome)])
            ->all();
    }
}
