<?php

namespace App\Services\Empresas;

use App\Jobs\SincronizarAtividadesCnaeJob;
use App\Models\Empresa;
use App\Models\License;
use App\Models\LicenseLog;
use App\Models\Municipio;
use App\Models\User;
use App\Services\OpenCnpj\OpenCnpjService;
use App\Utilitarios\Utilitarios;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Regras de cadastro de empresa extraídas de EmpresasController::store,
 * compartilhadas entre o cadastro manual e o login com certificado.
 */
class CadastroEmpresaService
{
    private OpenCnpjService $openCnpjService;

    public function __construct(OpenCnpjService $openCnpjService)
    {
        $this->openCnpjService = $openCnpjService;
    }

    /** Cria empresa, licença e log de licença; depois dispara as sincronizações. */
    public function criar(User $user, array $dados, bool $cadastroPendente = false): Empresa
    {
        $dados['user_id'] = $user->id;
        $dados['dados_cadastrais'] = self::dadosCadastraisPadrao((int) $dados['op_simp_nac']);

        $empresa = DB::transaction(function () use ($user, $dados, $cadastroPendente) {
            $empresa = new Empresa($dados);

            if ($cadastroPendente) {
                $empresa->forceFill(['cadastro_pendente' => true]);
            }

            $empresa->save();

            // `validate` é DATE: vale até o fim do dia em que completam as 48h.
            $licencaTeste = $user->emPeriodoTeste();
            $licenca = License::create([
                'empresa_id' => $empresa->id,
                'validate' => $licencaTeste
                    ? now()->addHours(User::PERIODO_TESTE_HORAS)->format('Y-m-d')
                    : now()->subDay()->format('Y-m-d'),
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
                    'observacao' => 'Licença de teste de ' . User::PERIODO_TESTE_HORAS . 'h liberada automaticamente no cadastro da empresa.',
                ]);
            }

            return $empresa;
        });

        try {
            $this->openCnpjService->sincronizarCnaes($empresa);
        } catch (\Exception $e) {
            Log::warning('OpenCNPJ: não foi possível sincronizar CNAEs da empresa ' . $empresa->id . ': ' . $e->getMessage());
        }

        SincronizarAtividadesCnaeJob::dispatch($empresa->id);

        Utilitarios::sendMessage('Nova empresa cadastrada: ' . $empresa->razao_social . ' - CNPJ: ' . $empresa->cpf_cnpj
            . ' - Usuário: ' . $user->id . '  ' . $user->name . ' - WhatsApp: ' . ($user->whatsapp ?: 'não informado'));

        return $empresa;
    }

    /**
     * Cadastra a empresa do certificado com os dados da Receita.
     * Null quando faltam dados obrigatórios (consulta fora do ar ou município não localizado).
     */
    public function criarPorCertificado(User $user, string $cnpj, string $razaoSocial): ?Empresa
    {
        $dados = $this->consultarReceita($cnpj);
        $cidadeId = $this->cidadeId($dados);

        if (!$cidadeId || empty($dados['cep']) || empty($dados['logradouro']) || empty($dados['bairro'])) {
            return null;
        }

        $dados = array_merge($dados, [
            'cpf_cnpj' => $cnpj,
            'razao_social' => $dados['razao_social'] ?: $razaoSocial,
            'cidade_id' => $cidadeId,
            'ambiente_emissao' => 'PRODUCAO',
            'op_simp_nac' => '1', // recalculado quando o usuário completa o cadastro
            'sigla_provedor' => null, // sem isso valeria o padrão 'issnet' do banco
        ]);

        return $this->criarSeInexistente($user, $dados, true);
    }

    /** Serializa o cadastro por CNPJ para não duplicar. Se já existir, devolve a existente (wasRecentlyCreated = false). */
    public function criarSeInexistente(User $user, array $dados, bool $cadastroPendente = false): Empresa
    {
        $documento = preg_replace('/[^0-9]/', '', (string) ($dados['cpf_cnpj'] ?? ''));

        return Cache::lock('cadastro-empresa:' . $documento, 60)->block(15, function () use ($user, $documento, $dados, $cadastroPendente) {
            return Empresa::where('cpf_cnpj', $documento)->first() ?? $this->criar($user, $dados, $cadastroPendente);
        });
    }

    public static function dadosCadastraisPadrao(int $opcaoSimplesNacional): string
    {
        return json_encode([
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
    }

    protected function consultarReceita(string $cnpj): array
    {
        return Utilitarios::consultarEmpresaCNPJ($cnpj);
    }

    private function cidadeId(array $dados): ?string
    {
        if (empty($dados['municipio']) || empty($dados['uf'])) {
            return null;
        }

        return Municipio::query()
            ->join('ufs', 'ufs.id', '=', 'municipios_ibge.uf_id')
            ->where('municipios_ibge.municipio', $dados['municipio'])
            ->where('ufs.sigla', $dados['uf'])
            ->value('municipios_ibge.codigo');
    }
}
