<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Remove da pasta de certificados os arquivos <CNPJ>_certKEY.pem e <CNPJ>_pubKEY.pem.
 *
 * Esses arquivos são regravados por NFePHP\Common\Certificado::loadPfx() sempre que
 * um fluxo vai assinar ou transmitir (IssnetTrait, CertificateManager), então podem
 * ser apagados entre um uso e outro. Os .pfx e demais arquivos não são tocados.
 */
class LimparArquivosPemCertificadoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Sufixos removidos (comparação exata, sensível a maiúsculas). */
    public const SUFIXOS = ['_certKEY.pem', '_pubKEY.pem'];

    public int $tries = 1;

    public int $timeout = 120;

    /**
     * @param int $idadeMinimaMinutos Só remove arquivos sem alteração há pelo menos
     *                                esse tempo, para não apagar um .pem que acabou de
     *                                ser gerado e ainda vai ser lido pelo SoapClient.
     */
    public function __construct(
        public int $idadeMinimaMinutos = 5
    ) {}

    public function handle(): void
    {
        $pasta = getenv('AMBIENTE_PRODUCAO') == 0
            ? getenv('CAMINHO_CERTIFICADO_LOCAL')
            : getenv('CAMINHO_CERTIFICADO_PROD');

        // Sem pasta configurada não há o que limpar; evita operar no diretório corrente
        if (empty($pasta) || !is_dir($pasta)) {
            Log::warning('Limpeza de .pem ignorada: pasta de certificados inválida.', [
                'pasta' => $pasta,
            ]);
            return;
        }

        $pasta = rtrim($pasta, '/\\') . DIRECTORY_SEPARATOR;
        $limite = time() - ($this->idadeMinimaMinutos * 60);

        $removidos = 0;
        $falhas = 0;

        foreach (new \DirectoryIterator($pasta) as $item) {
            // Apenas arquivos regulares da própria pasta (sem subpastas nem links)
            if ($item->isDot() || !$item->isFile() || $item->isLink()) {
                continue;
            }

            $nome = $item->getFilename();

            if (!$this->possuiSufixo($nome)) {
                continue;
            }

            if ($item->getMTime() > $limite) {
                continue;
            }

            if (@unlink($pasta . $nome)) {
                $removidos++;
                continue;
            }

            // Pode ter sido removido por outro processo entre a listagem e o unlink
            if (is_file($pasta . $nome)) {
                $falhas++;
                Log::error('Não foi possível remover arquivo .pem do certificado.', [
                    'arquivo' => $nome,
                ]);
            }
        }

        if ($removidos > 0 || $falhas > 0) {
            Log::info('Limpeza de arquivos .pem de certificados concluída.', [
                'removidos' => $removidos,
                'falhas' => $falhas,
            ]);
        }
    }

    protected function possuiSufixo(string $nome): bool
    {
        foreach (self::SUFIXOS as $sufixo) {
            if (substr($nome, -strlen($sufixo)) === $sufixo) {
                return true;
            }
        }

        return false;
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Falha na limpeza de arquivos .pem de certificados.', [
            'erro' => $exception->getMessage(),
        ]);
    }
}
