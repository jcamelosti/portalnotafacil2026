<?php

namespace App\Jobs;

use Hadder\NfseNacional\Common\RestBase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Remove da pasta de certificados os arquivos <CNPJ>_certKEY.pem, _pubKEY.pem e _priKEY.pem.
 *
 * O _priKEY.pem não é mais gerado nem lido (só restam cópias antigas). Os outros são
 * regravados por NFePHP\Common\Certificado::loadPfx() sempre que um fluxo vai assinar
 * ou transmitir (IssnetTrait, CertificateManager), então podem ser apagados entre um uso
 * e outro. Os .pfx e demais arquivos não são tocados.
 * Também remove os .pem temporários do Ambiente Nacional deixados por processos
 * interrompidos (ver RestBase) e chaves que tenham parado em public/ (ver
 * removerChavesExpostasEmPublic).
 */
class LimparArquivosPemCertificadoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Sufixos removidos (comparação exata, sensível a maiúsculas). */
    public const SUFIXOS = ['_certKEY.pem', '_pubKEY.pem', '_priKEY.pem'];

    public int $tries = 1;

    public int $timeout = 120;

    /**
     * @param int $idadeMinimaMinutos Só remove arquivos sem alteração há pelo menos
     *                                esse tempo, para não apagar um .pem que acabou de
     *                                ser gerado e ainda vai ser lido pelo SoapClient.
     * @param string|null $pastaTemporaria Base dos .pem temporários; null usa a do RestBase.
     */
    public function __construct(
        public int $idadeMinimaMinutos = 5,
        public ?string $pastaTemporaria = null
    ) {}

    public function handle(): void
    {
        // Mesma pasta onde o loadPfx grava (nunca vazia, relativa ou dentro de public/)
        $pasta = \App\Models\Certificado::pastaCertificados();

        if (is_dir($pasta)) {
            $this->limparPasta($pasta);
        }

        $this->limparTemporariosAmbienteNacional();

        $this->removerChavesExpostasEmPublic();
    }

    protected function limparPasta(string $pasta): void
    {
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

    /**
     * O RestBase apaga os próprios .pem ao fim do uso; aqui saem os que sobraram de
     * processos mortos no meio (timeout, erro fatal). Se um arquivo ainda em uso por uma
     * instância longa for removido, o RestBase o regrava na requisição seguinte.
     */
    protected function limparTemporariosAmbienteNacional(): void
    {
        $base = rtrim($this->pastaTemporaria ?? RestBase::pastaTemporariaBase(), '/\\') . '/';
        $limite = time() - ($this->idadeMinimaMinutos * 60);

        $removidos = 0;
        $falhas = 0;

        foreach (glob($base . '*/' . RestBase::PASTA_CERTS . '*.pem') ?: [] as $caminho) {
            $alteradoEm = is_link($caminho) ? false : @filemtime($caminho);

            if ($alteradoEm === false || $alteradoEm > $limite) {
                continue;
            }

            if (@unlink($caminho)) {
                $removidos++;
            } elseif (is_file($caminho)) {
                $falhas++;
            }
        }

        if ($removidos > 0 || $falhas > 0) {
            Log::log($falhas > 0 ? 'error' : 'info', 'Limpeza de arquivos .pem temporários do Ambiente Nacional concluída.', [
                'removidos' => $removidos,
                'falhas' => $falhas,
            ]);
        }
    }

    /**
     * Rede de segurança: antes da correção da pasta, caminho vazio fazia o loadPfx gravar
     * <cnpj>_certKEY.pem (chave privada sem senha) em public/, baixável pela URL.
     * Qualquer <cnpj>_(cert|pub|pri)KEY.pem na raiz de public/ é removido na hora.
     */
    protected function removerChavesExpostasEmPublic(): void
    {
        $publica = rtrim(public_path(), '/\\') . DIRECTORY_SEPARATOR;

        foreach (glob($publica . '*KEY.pem') ?: [] as $caminho) {
            $nome = basename($caminho);

            if (!preg_match('/^\d{11,14}_(cert|pub|pri)KEY\.pem$/', $nome) || !is_file($caminho) || is_link($caminho)) {
                continue;
            }

            $removido = @unlink($caminho);

            Log::critical('Chave de certificado encontrada em public/ (exposta pela URL).', [
                'arquivo' => $nome,
                'removido' => $removido,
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
