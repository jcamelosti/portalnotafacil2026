<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CertificadoController extends Controller
{
    /** Janela (em dias) para considerar um certificado "a vencer". */
    const DIAS_A_VENCER = 30;

    /** Janela (em dias) para "atenção" (entre DIAS_A_VENCER+1 e este valor). */
    const DIAS_ATENCAO = 90;

    private $empresaModel;

    public function __construct(Empresa $empresaModel)
    {
        $this->empresaModel = $empresaModel;
    }

    /**
     * Listagem de certificados digitais das empresas e seus vencimentos.
     */
    public function index(Request $request)
    {
        $filtros = $request->only(['busca', 'situacao']);
        $hoje = Carbon::today()->toDateString();
        $limite = Carbon::today()->addDays(self::DIAS_A_VENCER)->toDateString();
        $limiteAtencao = Carbon::today()->addDays(self::DIAS_ATENCAO)->toDateString();

        // Contadores respeitam a busca, mas não a situação (servem de filtro rápido)
        $contadores = $this->queryBase($filtros)
            ->selectRaw('SUM(CASE WHEN cert.data_validade IS NULL THEN 1 ELSE 0 END) as sem_certificado')
            ->selectRaw('SUM(CASE WHEN cert.data_validade < ? THEN 1 ELSE 0 END) as vencidos', [$hoje])
            ->selectRaw('SUM(CASE WHEN cert.data_validade >= ? AND cert.data_validade <= ? THEN 1 ELSE 0 END) as a_vencer', [$hoje, $limite])
            ->selectRaw('SUM(CASE WHEN cert.data_validade > ? AND cert.data_validade <= ? THEN 1 ELSE 0 END) as atencao', [$limite, $limiteAtencao])
            ->selectRaw('SUM(CASE WHEN cert.data_validade > ? THEN 1 ELSE 0 END) as validos', [$limiteAtencao])
            ->first();

        $certificados = $this->queryBase($filtros)
            ->select(
                'empresas.id',
                'empresas.razao_social',
                'empresas.cpf_cnpj',
                'empresas.telefone1',
                'users.name as responsavel',
                'users.email as responsavel_email',
                'cert.data_validade'
            )
            ->selectSub(function ($query) {
                $query->from('licenses')
                    ->selectRaw('MAX(validate)')
                    ->whereColumn('licenses.empresa_id', 'empresas.id');
            }, 'licenca_validade')
            ->leftJoin('users', 'users.id', '=', 'empresas.user_id')
            ->when(isset($filtros['situacao']) && $filtros['situacao'] !== '', function ($query) use ($filtros, $hoje, $limite, $limiteAtencao) {
                switch ($filtros['situacao']) {
                    case 'sem_certificado':
                        $query->whereNull('cert.data_validade');
                        break;
                    case 'vencidos':
                        $query->where('cert.data_validade', '<', $hoje);
                        break;
                    case 'a_vencer':
                        $query->whereBetween('cert.data_validade', [$hoje, $limite]);
                        break;
                    case 'atencao':
                        $query->where('cert.data_validade', '>', $limite)
                            ->where('cert.data_validade', '<=', $limiteAtencao);
                        break;
                    case 'validos':
                        $query->where('cert.data_validade', '>', $limiteAtencao);
                        break;
                }
            })
            // Mais urgentes primeiro; empresas sem certificado no final
            ->orderByRaw('cert.data_validade IS NULL ASC')
            ->orderBy('cert.data_validade', 'ASC')
            ->orderBy('empresas.razao_social', 'ASC')
            ->paginate(20)
            ->withQueryString();

        return view('admin.certificados.index', [
            'certificados' => $certificados,
            'contadores' => $contadores,
            'filtros' => $filtros,
            'hoje' => Carbon::today(),
            'diasAVencer' => self::DIAS_A_VENCER,
            'diasAtencao' => self::DIAS_ATENCAO,
        ]);
    }

    /**
     * Empresas (não excluídas) com a maior validade de certificado de cada uma.
     */
    private function queryBase(array $filtros)
    {
        $ultimoCertificado = DB::table('certificados')
            ->select('empresa_id', DB::raw('MAX(data_validade) as data_validade'))
            ->whereNotNull('data_validade')
            ->groupBy('empresa_id');

        return $this->empresaModel->newQuery()
            ->leftJoinSub($ultimoCertificado, 'cert', 'cert.empresa_id', '=', 'empresas.id')
            ->when(!empty($filtros['busca']), function ($query) use ($filtros) {
                $busca = trim($filtros['busca']);
                $numeros = preg_replace('/\D/', '', $busca);

                $query->where(function ($q) use ($busca, $numeros) {
                    $q->where('empresas.razao_social', 'like', "%{$busca}%")
                        ->orWhere('empresas.nome_fantasia', 'like', "%{$busca}%")
                        ->orWhere('empresas.cpf_cnpj', 'like', "%{$busca}%");

                    if ($numeros !== '') {
                        $q->orWhere('empresas.cpf_cnpj', 'like', "%{$numeros}%");
                        if (ctype_digit($busca)) {
                            $q->orWhere('empresas.id', (int) $busca);
                        }
                    }
                });
            });
    }
}
