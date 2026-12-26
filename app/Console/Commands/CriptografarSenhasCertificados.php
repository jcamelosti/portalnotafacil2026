<?php

namespace App\Console\Commands;

use App\Models\Certificado;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Converte certificados.senha de base64 (formato antigo) para criptografado (enc:v1:),
 * ou o inverso com --reverter. Passo 1d da proteção do certificado A1.
 *
 * - Pode ser repetido: pula o que já está no formato de destino.
 * - Sem perda: a senha decifrada continua idêntica; cada registro é conferido antes de gravar.
 * - Gravação condicional (id + valor lido): se o usuário trocar o certificado durante a
 *   execução, o registro é pulado em vez de sobrescrever a senha nova.
 * - Não altera updated_at e nunca exibe senhas.
 * - Rodar só com backup do banco e da CERTIFICADO_SENHA_CHAVE.
 */
class CriptografarSenhasCertificados extends Command
{
    protected $signature = 'certificados:criptografar-senhas
                            {--dry-run : Apenas mostrar o relatório, sem gravar}
                            {--reverter : Voltar as senhas criptografadas para base64}
                            {--force : Não pedir confirmação}';

    protected $description = 'Criptografa as senhas dos certificados A1 gravadas em base64 (ou reverte com --reverter)';

    /** @var array<string, int[]> */
    protected array $relatorio = [];

    public function handle(): int
    {
        $reverter = (bool) $this->option('reverter');
        $simular = (bool) $this->option('dry-run');

        // A conversão nunca cai para base64: sem chave válida, não começa
        try {
            $teste = Certificado::cifrarSenha('verificacao');
            if ((new Certificado(['senha' => $teste]))->senhaDecifrada() !== 'verificacao') {
                throw new RuntimeException('a chave não decifra o próprio valor.');
            }
        } catch (RuntimeException $e) {
            $this->error('Chave de criptografia indisponível: ' . $e->getMessage());
            return self::FAILURE;
        }

        $acao = $reverter ? 'reverter para base64' : 'criptografar';

        if (!$simular && !$this->option('force')) {
            $this->warn("Esta operação vai {$acao} as senhas dos certificados.");
            $this->warn('Confirme que há backup do banco e da CERTIFICADO_SENHA_CHAVE.');

            if (!$this->confirm('Continuar?', false)) {
                $this->info('Operação cancelada.');
                return self::SUCCESS;
            }
        }

        $this->relatorio = [
            'convertidos' => [],
            'ja_no_formato' => [],
            'alterados_durante_execucao' => [],
            'falhas' => [],
            'pfx_nao_abre' => [],
            'sem_arquivo' => [],
        ];

        $pasta = getenv('AMBIENTE_PRODUCAO') == 0
            ? getenv('CAMINHO_CERTIFICADO_LOCAL')
            : getenv('CAMINHO_CERTIFICADO_PROD');

        Certificado::query()
            ->select(['id', 'empresa_id', 'senha', 'arquivo'])
            ->chunkById(100, function ($certificados) use ($reverter, $simular, $pasta) {
                foreach ($certificados as $certificado) {
                    $this->processar($certificado, $reverter, $simular, (string) $pasta);
                }
            });

        $this->exibirRelatorio($simular, $acao);

        if (!$simular) {
            Log::info('Conversão de senhas de certificados executada.', [
                'acao' => $acao,
                'totais' => array_map('count', $this->relatorio),
                'falhas' => $this->relatorio['falhas'],
            ]);
        }

        return empty($this->relatorio['falhas']) ? self::SUCCESS : self::FAILURE;
    }

    protected function processar(Certificado $certificado, bool $reverter, bool $simular, string $pasta): void
    {
        $id = $certificado->id;
        $valorAtual = $certificado->senha;

        if ($certificado->senhaEstaCifrada() !== $reverter) {
            $this->relatorio['ja_no_formato'][] = $id;
            return;
        }

        try {
            $senha = $certificado->senhaDecifrada();

            $novoValor = $reverter ? base64_encode($senha) : Certificado::cifrarSenha($senha);

            // Confere antes de gravar: o valor novo precisa devolver exatamente a mesma senha
            if (!hash_equals($senha, (new Certificado(['senha' => $novoValor]))->senhaDecifrada())) {
                throw new RuntimeException('o valor convertido não devolve a mesma senha.');
            }
        } catch (RuntimeException $e) {
            $this->relatorio['falhas'][] = $id;
            Log::error('Falha ao converter a senha do certificado.', [
                'certificado_id' => $id,
                'motivo' => $e->getMessage(),
            ]);
            return;
        }

        // Informativo: o certificado já não funcionava antes; a conversão não muda isso
        $this->verificarPfx($certificado, $senha, $pasta);

        if ($simular) {
            $this->relatorio['convertidos'][] = $id;
            return;
        }

        $afetados = DB::table('certificados')
            ->where('id', $id)
            ->where('senha', $valorAtual)
            ->update(['senha' => $novoValor]);

        $this->relatorio[$afetados === 1 ? 'convertidos' : 'alterados_durante_execucao'][] = $id;
    }

    protected function verificarPfx(Certificado $certificado, string $senha, string $pasta): void
    {
        // Banco (arquivo_conteudo) ou, se ainda não importado, o arquivo em disco
        try {
            $conteudo = $certificado->conteudoPfx();
        } catch (\RuntimeException $e) {
            $this->relatorio['sem_arquivo'][] = $certificado->id;
            return;
        }

        $dados = [];
        if (!@openssl_pkcs12_read($conteudo, $dados, $senha)) {
            $this->relatorio['pfx_nao_abre'][] = $certificado->id;
        }
    }

    protected function exibirRelatorio(bool $simular, string $acao): void
    {
        $this->line('');
        $this->info($simular ? "Simulação ({$acao}) — nada foi gravado." : "Concluído ({$acao}).");

        $rotulos = [
            'convertidos' => $simular ? 'Seriam convertidos' : 'Convertidos',
            'ja_no_formato' => 'Já estavam no formato de destino',
            'alterados_durante_execucao' => 'Pulados: alterados durante a execução (rodar de novo)',
            'falhas' => 'Falhas (não alterados; ver log)',
            'pfx_nao_abre' => 'Informativo: .pfx não abre com a senha (já não funcionava)',
            'sem_arquivo' => 'Informativo: .pfx ausente no banco e no disco',
        ];

        $this->table(['Situação', 'Qtd'], array_map(function ($chave, $rotulo) {
            return [$rotulo, count($this->relatorio[$chave])];
        }, array_keys($rotulos), $rotulos));

        foreach (['falhas', 'alterados_durante_execucao', 'pfx_nao_abre', 'sem_arquivo'] as $chave) {
            if (!empty($this->relatorio[$chave])) {
                $this->line($rotulos[$chave] . ' — IDs: ' . implode(', ', $this->relatorio[$chave]));
            }
        }
    }
}
