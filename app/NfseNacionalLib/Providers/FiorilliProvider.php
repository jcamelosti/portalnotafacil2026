<?php
namespace JCamelo\NfseNacionalLib\Providers;

use JCamelo\NfseNacionalLib\Contracts\NFSeProviderInterface;
use JCamelo\NfseNacionalLib\Services\FiorilliService;

/**
 * Provedor Fiorilli (IssWebWSNacional), para qualquer município que emite pelo sistema Fiorilli.
 * Mesmo papel do ISSNetProvider: recebe o XML montado pelo NFSeService e delega ao FiorilliService.
 *
 * Operações que o webservice Fiorilli não oferece lançam DomainException com a explicação,
 * em vez de falhar em silêncio.
 */
class FiorilliProvider implements NFSeProviderInterface
{
    public function gerarNfse(string $xml, int $empresaId)
    {
        return app(FiorilliService::class)->gerarNfse($xml, $empresaId);
    }

    /** Validação local, sem transmissão (o Fiorilli não tem operação de validação). */
    public function validarXml(string $xml, int $empresaId)
    {
        return app(FiorilliService::class)->validarXml($xml, $empresaId);
    }

    /** Atende a consulta feita pelo fluxo logo após a emissão (NFS-e recebida na transmissão). */
    public function consultarXml(string $xml, int $empresaId)
    {
        return app(FiorilliService::class)->consultarXml($xml, $empresaId);
    }

    /**
     * @param string $xml pedRegEvento assinado
     */
    public function cancelarNfse(string $xml, ?int $empresaId = null)
    {
        return app(FiorilliService::class)->cancelarNfse($xml, $this->exigirEmpresa($empresaId, 'cancelamento'));
    }

    /**
     * @param string $xml ConsultarNfseEnvio (FiorilliService::xmlConsultaNfse)
     */
    public function consultarNfse(string $xml, ?int $empresaId = null)
    {
        return app(FiorilliService::class)->consultarNfse($xml, $this->exigirEmpresa($empresaId, 'consulta'));
    }

    public function consultarLote(string $xml)
    {
        $this->naoSuportado('consulta de lote (o portal transmite DPS individuais)');
    }

    public function recepcionarLoteDpsSincrono(string $xml, int $empresaId)
    {
        $this->naoSuportado('envio de lote (o portal transmite DPS individuais)');
    }

    public function consultarDadosCadastrais(string $xml, int $empresaId)
    {
        $this->naoSuportado('consulta de dados cadastrais do contribuinte');
    }

    public function consultarUrlNfse(string $xml, int $empresaId)
    {
        $this->naoSuportado('consulta da URL da NFS-e');
    }

    public function consultarNfseServicosPrestados(string $xml, int $empresaId)
    {
        $this->naoSuportado('consulta de serviços prestados por período');
    }

    public function consultarNfseServicosTomados(string $xml, int $empresaId)
    {
        $this->naoSuportado('consulta de serviços tomados');
    }

    private function exigirEmpresa(?int $empresaId, string $operacao): int
    {
        if ($empresaId === null) {
            throw new \InvalidArgumentException("Informe a empresa na {$operacao} Fiorilli: o endpoint e o certificado dependem dela.");
        }

        return $empresaId;
    }

    private function naoSuportado(string $operacao): void
    {
        throw new \DomainException("O webservice Fiorilli não oferece {$operacao}.");
    }
}
