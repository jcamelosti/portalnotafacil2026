<?php

namespace App\Console\Commands;

use App\Models\Certificado;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Leva o .pfx de storage/certificados para certificados.arquivo_conteudo (cifrado).
 *
 * - Importar (padrão): só registros com a coluna vazia; confere a ida e volta antes de
 *   gravar; gravação condicional (coluna ainda NULL), então um upload feito durante a
 *   execução não é sobrescrito. Não apaga nem altera arquivos.
 * - --verificar: só leitura. Diz se todos os certificados funcionam sem o disco.
 * - --reverter: devolve o conteúdo ao disco (cria ou sobrescreve o arquivo com o que
 *   está no banco, que é a versão em uso), confere e limpa a coluna.
 * - Não altera updated_at e nunca exibe conteúdo ou senha.
 */
class ImportarArquivosCertificados extends Command
{
    protected $signature = 'certificados:importar-arquivos
                            {--dry-run : Apenas mostrar o relatório, sem gravar}
                            {--verificar : Conferir se o sistema funciona sem os arquivos em disco (não grava)}
                            {--reverter : Devolver os arquivos ao disco e limpar a coluna}
                            {--force : Não pedir confirmação}';

    protected $description = 'Importa os .pfx do disco para o banco (cifrados), verifica ou reverte';

    /** @var array<string, int[]> */
    protected array $relatorio = [];

    protected const ROTULOS = [
        'importados' => 'Importados para o banco',
        'ja_no_banco' => 'Já estavam no banco',
        'revertidos' => 'Devolvidos ao disco e removidos do banco',
        'sem_conteudo_no_banco' => 'Sem conteúdo no banco (nada a reverter)',
        'ok' => 'OK: funcionam sem o disco',
        'pendentes' => 'PENDENTE: sem conteúdo no banco (dependem do disco)',
        'diferente_do_disco' => 'Informativo: banco diferente do arquivo em disco (vale o banco)',
        'alterados_durante_execucao' => 'Pulados: alterados durante a execução',
        'falhas' => 'FALHA: conteúdo não conferiu ou não decifrou',
        'sem_arquivo' => 'Sem arquivo em disco nem no banco (já não funcionavam)',
        'pfx_nao_abre' => 'Informativo: .pfx não abre com a senha (já não funcionava)',
    ];

    public function handle(): int
    {
        $verificar = (bool) $this->option('verificar');
        $reverter = (bool) $this->option('reverter');
        $simular = (bool) $this->option('dry-run') || $verificar;

        if ($verificar && $reverter) {
            $this->error('Use --verificar ou --reverter, não os dois.');
            return self::FAILURE;
        }

        try {
            $teste = random_bytes(64);
            if ((new Certificado(['arquivo_conteudo' => Certificado::cifrarConteudoPfx($teste)]))->conteudoPfx() !== $teste) {
                throw new RuntimeException('a chave não decifra o próprio valor.');
            }
        } catch (RuntimeException $e) {
            $this->error('Chave de criptografia indisponível: ' . $e->getMessage());
            return self::FAILURE;
        }

        $acao = $verificar ? 'verificar' : ($reverter ? 'reverter para o disco' : 'importar para o banco');

        if (!$simular && !$this->option('force')) {
            $this->warn("Esta operação vai {$acao} os certificados.");
            $this->warn('Confirme que há backup do banco, da pasta de certificados e da CERTIFICADO_SENHA_CHAVE.');

            if (!$this->confirm('Continuar?', false)) {
                $this->info('Operação cancelada.');
                return self::SUCCESS;
            }
        }

        $this->relatorio = array_fill_keys(array_keys(self::ROTULOS), []);

        if (Certificado::pastaCertificados() === '' && !$verificar) {
            $this->error('Pasta de certificados não configurada (CAMINHO_CERTIFICADO_LOCAL/PROD).');
            return self::FAILURE;
        }

        Certificado::query()
            ->select(['id', 'empresa_id', 'senha', 'arquivo', 'arquivo_conteudo'])
            ->chunkById(50, function ($certificados) use ($verificar, $reverter, $simular) {
                foreach ($certificados as $certificado) {
                    if ($verificar) {
                        $this->verificarRegistro($certificado);
                    } elseif ($reverter) {
                        $this->reverterRegistro($certificado, $simular);
                    } else {
                        $this->importarRegistro($certificado, $simular);
                    }
                }
            });

        $this->exibirRelatorio($simular, $acao, $verificar);

        Log::info('certificados:importar-arquivos executado.', [
            'acao' => $acao,
            'simulacao' => $simular,
            'totais' => array_map('count', $this->relatorio),
        ]);

        $problemas = $verificar
            ? count($this->relatorio['pendentes']) + count($this->relatorio['falhas'])
            : count($this->relatorio['falhas']);

        return $problemas > 0 ? self::FAILURE : self::SUCCESS;
    }

    protected function importarRegistro(Certificado $certificado, bool $simular): void
    {
        $id = $certificado->id;

        if ($certificado->conteudoNoBanco()) {
            $this->relatorio['ja_no_banco'][] = $id;
            return;
        }

        $caminho = $certificado->caminhoArquivoDisco();

        if ($caminho === null || !is_file($caminho)) {
            $this->relatorio['sem_arquivo'][] = $id;
            return;
        }

        $bytes = file_get_contents($caminho);

        if ($bytes === false || $bytes === '') {
            $this->relatorio['falhas'][] = $id;
            return;
        }

        $this->verificarPfx($certificado, $bytes);

        $valor = Certificado::cifrarConteudoPfx($bytes);

        if (!$this->conteudoConfere($valor, $bytes)) {
            $this->relatorio['falhas'][] = $id;
            return;
        }

        if ($simular) {
            $this->relatorio['importados'][] = $id;
            return;
        }

        $afetados = DB::table('certificados')
            ->where('id', $id)
            ->whereNull('arquivo_conteudo')
            ->update(['arquivo_conteudo' => $valor]);

        $this->relatorio[$afetados === 1 ? 'importados' : 'alterados_durante_execucao'][] = $id;
    }

    protected function verificarRegistro(Certificado $certificado): void
    {
        $id = $certificado->id;

        if (!$certificado->conteudoNoBanco()) {
            $caminho = $certificado->caminhoArquivoDisco();
            // Sem banco e sem disco já não funciona hoje: remover o disco não muda nada para ele
            $this->relatorio[$caminho !== null && is_file($caminho) ? 'pendentes' : 'sem_arquivo'][] = $id;
            return;
        }

        try {
            $bytes = $certificado->conteudoPfx();
        } catch (RuntimeException $e) {
            $this->relatorio['falhas'][] = $id;
            return;
        }

        $this->relatorio['ok'][] = $id;
        $this->verificarPfx($certificado, $bytes);

        $caminho = $certificado->caminhoArquivoDisco();
        if ($caminho !== null && is_file($caminho)
            && !hash_equals(hash('sha256', $bytes), (string) hash_file('sha256', $caminho))) {
            $this->relatorio['diferente_do_disco'][] = $id;
        }
    }

    protected function reverterRegistro(Certificado $certificado, bool $simular): void
    {
        $id = $certificado->id;

        if (!$certificado->conteudoNoBanco()) {
            $this->relatorio['sem_conteudo_no_banco'][] = $id;
            return;
        }

        $valorAtual = $certificado->arquivo_conteudo;
        $caminho = $certificado->caminhoArquivoDisco();

        try {
            $bytes = $certificado->conteudoPfx();
        } catch (RuntimeException $e) {
            $this->relatorio['falhas'][] = $id;
            return;
        }

        if ($caminho === null) {
            $this->relatorio['falhas'][] = $id;
            return;
        }

        if ($simular) {
            $this->relatorio['revertidos'][] = $id;
            return;
        }

        // O banco é a versão em uso: o disco passa a ter exatamente esses bytes
        $noDisco = is_file($caminho) ? hash_file('sha256', $caminho) : null;
        if ($noDisco !== hash('sha256', $bytes)) {
            if (file_put_contents($caminho, $bytes, LOCK_EX) !== strlen($bytes)
                || hash_file('sha256', $caminho) !== hash('sha256', $bytes)) {
                $this->relatorio['falhas'][] = $id;
                return;
            }
        }

        $afetados = DB::table('certificados')
            ->where('id', $id)
            ->where('arquivo_conteudo', $valorAtual)
            ->update(['arquivo_conteudo' => null]);

        $this->relatorio[$afetados === 1 ? 'revertidos' : 'alterados_durante_execucao'][] = $id;
    }

    protected function conteudoConfere(string $valor, string $bytes): bool
    {
        try {
            $lido = (new Certificado(['arquivo_conteudo' => $valor]))->conteudoPfx();
        } catch (RuntimeException $e) {
            return false;
        }

        return hash_equals(hash('sha256', $bytes), hash('sha256', $lido));
    }

    /** Informativo: o .pfx abre com a senha gravada? Não impede a importação. */
    protected function verificarPfx(Certificado $certificado, string $bytes): void
    {
        try {
            $senha = $certificado->senhaDecifrada();
        } catch (RuntimeException $e) {
            $senha = null;
        }

        $dados = [];
        if ($senha === null || !@openssl_pkcs12_read($bytes, $dados, $senha)) {
            $this->relatorio['pfx_nao_abre'][] = $certificado->id;
        }
    }

    protected function exibirRelatorio(bool $simular, string $acao, bool $verificar): void
    {
        $this->line('');
        $this->info($simular ? "Simulação ({$acao}) — nada foi gravado." : "Concluído ({$acao}).");

        $linhas = [];
        foreach (self::ROTULOS as $chave => $rotulo) {
            if (count($this->relatorio[$chave]) > 0) {
                $linhas[] = [$rotulo, count($this->relatorio[$chave])];
            }
        }
        $this->table(['Situação', 'Quantidade'], $linhas);

        foreach (['pendentes', 'falhas', 'sem_arquivo', 'alterados_durante_execucao', 'diferente_do_disco', 'pfx_nao_abre'] as $chave) {
            if (count($this->relatorio[$chave]) > 0) {
                $this->line(self::ROTULOS[$chave] . ' — IDs: ' . implode(', ', $this->relatorio[$chave]));
            }
        }

        if ($verificar) {
            $this->line('');
            if (count($this->relatorio['pendentes']) + count($this->relatorio['falhas']) === 0) {
                $this->info('Todos os certificados estão no banco e decifram: os arquivos .pfx em disco não são mais necessários.');
            } else {
                $this->error('Ainda há certificados que dependem do disco ou não decifram: NÃO remova os arquivos.');
            }
        }
    }
}
