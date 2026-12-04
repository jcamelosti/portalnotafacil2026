<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\NotaEmitida;
use App\Services\EmissorNotaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotaController extends Controller
{
    private $empresaModel;
    private $nfseModel;
    private $emissorService;

    public function __construct(Empresa $empresaModel, NotaEmitida $nfseModel, EmissorNotaService $emissorService){
        $this->empresaModel = $empresaModel;
        $this->nfseModel = $nfseModel;
        $this->emissorService = $emissorService;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $empresasList = $this->empresaModel
            ->empresasList();

        $campos = request()->only(['empresa_id', 'situacao', 'data_inicial', 'data_final']);

        // Datas só são usadas se vierem no formato do input date (Y-m-d).
        $data = function ($valor) {
            return is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) ? $valor : null;
        };
        $dataInicial = $data($campos['data_inicial'] ?? null);
        $dataFinal = $data($campos['data_final'] ?? null);

        $base = $this->nfseModel
            ->when(!empty($campos['empresa_id']) && $campos['empresa_id'] != '0', function ($q) use ($campos) {
                $q->where('notas_emitidas.empresa_id', $campos['empresa_id']);
            })
            ->when(($campos['situacao'] ?? '') === 'normal', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('notas_emitidas.cancelada', 0)->orWhereNull('notas_emitidas.cancelada');
                });
            })
            ->when(($campos['situacao'] ?? '') === 'cancelada', function ($q) {
                $q->where('notas_emitidas.cancelada', 1);
            })
            ->when($dataInicial, function ($q) use ($dataInicial) {
                $q->where('notas_emitidas.created_at', '>=', $dataInicial . ' 00:00:00');
            })
            ->when($dataFinal, function ($q) use ($dataFinal) {
                $q->where('notas_emitidas.created_at', '<=', $dataFinal . ' 23:59:59');
            });

        // Indicadores do conjunto filtrado, em uma única consulta.
        $resumo = (clone $base)->toBase()->selectRaw("
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN cancelada = 1 THEN 0 ELSE valor END), 0) as valor_normais,
                COALESCE(SUM(cancelada = 1), 0) as canceladas,
                COUNT(DISTINCT empresa_id) as empresas
            ")->first();

        // Sem as colunas longtext (nfse_xml, dados_emissao), que a listagem não usa.
        $notas = $base
            ->select('id', 'empresa_id', 'tomador_id', 'num_nfse', 'valor', 'cancelada', 'data_cancelamento', 'created_at')
            ->with(['empresa:id,razao_social,nome_fantasia,cpf_cnpj', 'tomador:id,razao_social,cpf_cnpj'])
            ->orderBy('id', 'DESC')
            ->paginate(20)
            ->withQueryString();

        return view('admin.notas-emitidas.index', [
            'notas' => $notas,
            'empresasList' => $empresasList,
            'pesquisa' => $campos,
            'resumo' => $resumo,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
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
        //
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
        //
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

    public function errosUsuarios(){
        DB::table('internal_logs')
            ->where('created_at', '<', DB::raw('NOW() - INTERVAL 1 HOUR'))
            ->delete();

        $erros = DB::table('internal_logs as il')
            ->join('empresas as e', 'e.id', '=', 'il.empresa_id')
            ->select(
                'e.cpf_cnpj',
                'e.razao_social',
                'il.description',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('e.cpf_cnpj', 'e.razao_social', 'il.description')
            ->orderByDesc('total')
            ->get();
        
        return view('admin.notas-emitidas.erros', [
            'erros' => $erros,
        ]);
    }

    public function obterUrlNfse(NotaEmitida $nota)
    {
        if (!$nota) {
            return response()->json(['error' => 'Nota não encontrada'], 404);
        }

        $consulta = $this->emissorService->consultarUrlNota($nota->empresa, $nota->num_nfse);

        if($consulta['error']){
            session()->flash('danger', $consulta['message']);
            return redirect()->back();
        }
        
        return $consulta;
    }

    public function validacoes(){
        DB::table('validacoes_xml')
            ->where('created_at', '<', DB::raw('NOW() - INTERVAL 1 HOUR'))
            ->delete();

        $registros = DB::table('validacoes_xml as il')
            ->join('empresas as e', 'e.id', '=', 'il.empresa_id')
            ->select(
                'e.cpf_cnpj',
                'e.razao_social',
                'il.xml',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('e.cpf_cnpj', 'e.razao_social', 'il.xml')
            ->orderByDesc('total')
            ->get();
        
        $resultados = [];

    foreach ($registros as $registro) {

            $xml = simplexml_load_string($registro->xml);

            if ($xml === false) {
                $resultados[] = [
                    'cpf_cnpj' => $registro->cpf_cnpj,
                    'razao_social' => $registro->razao_social,
                    'codigo' => null,
                    'mensagem' => 'Não foi possível interpretar o XML.',
                    'sucesso' => false,
                ];

                continue;
            }

            $mensagens = $xml->xpath(
                '//*[local-name()="MensagemRetorno"]'
            );

            foreach ($mensagens as $item) {

                $codigoNode = $item->xpath('./*[local-name()="Codigo"]');
                $mensagemNode = $item->xpath('./*[local-name()="Mensagem"]');

                $codigo = isset($codigoNode[0])
                    ? (string) $codigoNode[0]
                    : '';

                $mensagem = isset($mensagemNode[0])
                    ? (string) $mensagemNode[0]
                    : 'Mensagem não informada.';

                $resultados[] = [
                    'cpf_cnpj' => $registro->cpf_cnpj,
                    'razao_social' => $registro->razao_social,
                    'codigo' => $codigo,
                    'mensagem' => $mensagem,
                    'sucesso' => $codigo === 'S000',
                ];
            }
        }
        
        return view('admin.notas-emitidas.validacoes', [
            'resultados' => $resultados,
        ]);
    }
}
