<?php
namespace JCamelo\NfseNacionalLib\Services;

use App\Models\Empresa;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\Log;
use JCamelo\NfseNacionalLib\Manager\CertificateManager;
use JCamelo\NfseNacionalLib\Manager\WebServicesManager;
use SimpleXMLElement;

/**
 * Integração com o webservice NFS-e Nacional da Fiorilli (IssWebWSNacional), válido para
 * qualquer município que emita pelo sistema Fiorilli. A URL vem do cadastro de endpoints
 * (provedor "fiorilli").
 *
 * Contrato (WSDL IssWebWSNacional): SOAP 1.1 document/literal, namespace
 * http://www.fiorilli.com.br/nfse-nacional. Operações usadas: recepcionarDps (SOAPAction
 * "recepcionarDPS"), consultarNfse e cancelarNFSe.
 *
 * O fluxo de emissão (EmissorNotaService) foi escrito para o ISSNet. Por isso, as respostas
 * de gerarNfse, validarXml e consultarXml são devolvidas no mesmo formato do ISSNet
 * (sBody->GerarNfseResponse->GerarNfseResposta...), e o fluxo não precisa conhecer o provedor.
 */
class FiorilliService
{
    public const NS_SOAP = 'http://schemas.xmlsoap.org/soap/envelope/';
    public const NS_FIORILLI = 'http://www.fiorilli.com.br/nfse-nacional';
    public const NS_NFSE = 'http://www.sped.fazenda.gov.br/nfse';
    public const NS_DSIG = 'http://www.w3.org/2000/09/xmldsig#';

    /** SOAPAction declarado no binding: difere do nome da operação em recepcionarDps. */
    private const SOAP_ACTIONS = [
        'recepcionarDps' => 'recepcionarDPS',
        'consultarNfse' => 'consultarNfse',
        'cancelarNFSe' => 'cancelarNFSe',
    ];

    /** Campos aceitos em ConsultarNfseEnvio, na ordem do schema. */
    private const FILTROS_CONSULTA = ['CNPJ', 'CPF', 'IM', 'ChaveNFSe', 'IdDPS', 'NumeroDPS', 'SerieDPS'];

    /**
     * NFS-e recebidas na requisição atual, por "empresa:número". O Fiorilli não consulta pelo
     * número da NFS-e, mas o fluxo de emissão chama consultarXml(número) logo após gerarNfse:
     * a NFS-e devolvida pelo recepcionarDps é reaproveitada aqui.
     */
    private static array $nfsesRecebidas = [];

    public function __construct(
        private CertificateManager $certManager,
        private WebServicesManager $wsManager
    ) {}

    // ------------------------------------------------------------------
    // Operações chamadas pelo FiorilliProvider
    // ------------------------------------------------------------------

    /**
     * O Fiorilli não oferece validação sem emissão (chamar recepcionarDps aqui emitiria a nota).
     * A validação é local: confere a DPS assinada e a montagem do envelope, sem transmitir.
     * Retorna uma resposta vazia no formato esperado pelo fluxo (sem ValidarXmlResponse).
     */
    public function validarXml(string $xml, int $empresaId): SimpleXMLElement
    {
        $this->montarEnvelopeRecepcionarDps($xml);

        return new SimpleXMLElement('<Envelope><Body/></Envelope>');
    }

    /**
     * Transmite a DPS assinada (recepcionarDps) e devolve a resposta no formato do ISSNet.
     *
     * @param string $xml GerarNfseEnvio ou DPS (namespace nacional), já assinado
     */
    public function gerarNfse(string $xml, int $empresaId): SimpleXMLElement
    {
        $envelope = $this->montarEnvelopeRecepcionarDps($xml);
        
        $response = $this->enviar($empresaId, 'recepcionarDps', $envelope);
        $resultado = $this->interpretarResposta($response, 'RecepcionarDpsResposta');

        foreach ($resultado['nfses'] as $nfse) {
            $this->registrarNfseRecebida($empresaId, $nfse);
        }

        return $this->respostaGerarNfse($resultado, $empresaId);
    }

    /**
     * Consulta usada pelo fluxo logo após a emissão (formato ConsultarNfseServicoPrestadoEnvio
     * do ISSNet, com NumeroNfse). Atende com a NFS-e recebida nesta requisição.
     */
    public function consultarXml(string $xml, int $empresaId): SimpleXMLElement
    {
        $numero = $this->numeroNfseDaConsulta($xml);
        $nfse = self::$nfsesRecebidas[$empresaId . ':' . $numero] ?? null;

        if ($nfse === null) {
            throw new \DomainException(
                'O webservice Fiorilli não permite consultar a NFS-e pelo número (' . e($numero) . '). '
                . 'Use a chave de acesso ou o identificador da DPS.'
            );
        }

        return $this->respostaFormatoIssnet(
            'ConsultarNfseServicoPrestadoResponse',
            'ConsultarNfseServicoPrestadoResposta',
            $this->listaNfse([$nfse])
        );
    }

    /**
     * Consulta remota (consultarNfse) por chave de acesso ou DPS.
     *
     * @param string $xml ConsultarNfseEnvio (ver xmlConsultaNfse)
     * @return array{data_recebimento: ?string, status: ?string, nfses: string[], mensagens: array}
     */
    public function consultarNfse(string $xml, int $empresaId): array
    {
        $documento = $this->carregarXml($xml, 'consulta');
        $raiz = $documento->documentElement;

        if ($raiz->localName !== 'ConsultarNfseEnvio' || $raiz->namespaceURI !== self::NS_FIORILLI) {
            throw new \DomainException('A consulta Fiorilli deve ter a raiz ConsultarNfseEnvio.');
        }

        // Sem assinatura: a serialização pelo DOM é suficiente (a raiz declara o próprio namespace)
        $envelope = $this->montarEnvelope($documento->saveXML($raiz));
        $response = $this->enviar($empresaId, 'consultarNfse', $envelope);

        return $this->interpretarResposta($response, 'ConsultarNfseResposta');
    }

    /**
     * Cancelamento (cancelarNFSe): envia o pedido de registro de evento já assinado.
     *
     * @param string $xml pedRegEvento assinado (namespace nacional)
     * @return array{data_recebimento: ?string, status: ?string, nfses: string[], mensagens: array}
     */
    public function cancelarNfse(string $xml, int $empresaId): array
    {
        $documento = $this->carregarXml($xml, 'pedido de cancelamento');
        $pedido = $this->elementoUnico($documento, self::NS_NFSE, 'pedRegEvento');
        $this->exigirAssinatura($pedido, 'infPedReg', 'pedido de cancelamento');

        $im = trim((string) optional(Empresa::find($empresaId))->inscricao_municipal);
        if ($im === '') {
            throw new \DomainException('A empresa não possui inscrição municipal, exigida no cancelamento Fiorilli.');
        }

        $envelope = $this->montarEnvelope(
            '<CancelarNFSeEnvio xmlns="' . self::NS_FIORILLI . '">'
            . '<IM>' . htmlspecialchars($im, ENT_XML1, 'UTF-8') . '</IM>'
            // Mesmo tratamento do DPS (namespace nacional); não confirmado no servidor
            . $this->nacionalCanonico($pedido)
            . '</CancelarNFSeEnvio>'
        );

        $response = $this->enviar($empresaId, 'cancelarNFSe', $envelope);

        return $this->interpretarResposta($response, 'CancelarNFSeResposta');
    }

    /**
     * Monta o ConsultarNfseEnvio. Informe a chave (ChaveNFSe) ou a DPS (IdDPS, ou NumeroDPS + SerieDPS).
     */
    public static function xmlConsultaNfse(array $filtros): string
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $raiz = $doc->appendChild($doc->createElementNS(self::NS_FIORILLI, 'ConsultarNfseEnvio'));

        foreach (self::FILTROS_CONSULTA as $campo) {
            $valor = trim((string) ($filtros[$campo] ?? ''));
            if ($valor !== '') {
                $raiz->appendChild($doc->createElementNS(self::NS_FIORILLI, $campo))->appendChild($doc->createTextNode($valor));
            }
        }

        return $doc->saveXML($raiz);
    }

    // ------------------------------------------------------------------
    // Envelope
    // ------------------------------------------------------------------

    /**
     * Encapsula a DPS assinada: RecepcionarDpsEnvio (namespace Fiorilli) > DPS (namespace NACIONAL).
     *
     * O WSDL declara DPS como form="qualified" no schema Fiorilli, mas o servidor (JAXB) recusa
     * esse formato: "unexpected element {fiorilli}DPS. Expected elements are <{nfse}DPS>"
     * (Santana, 2026-12-08). Vale o servidor, não o WSDL.
     *
     * O conteúdo assinado não pode mudar nem um byte na forma canônica. Por isso:
     * - o envelope usa só namespaces default (sem prefixos soapenv:/fio:): prefixos em escopo
     *   entrariam no C14N inclusivo do infDPS e mudariam o digest;
     * - a DPS é copiada pela própria forma canônica, e não por importNode: o libxml reescreve
     *   namespaces default como prefixos "default:" ao importar, o que invalidaria a assinatura.
     */
    public function montarEnvelopeRecepcionarDps(string $xmlAssinado): string
    {
        $documento = $this->carregarXml($xmlAssinado, 'DPS');
        $dps = $this->elementoUnico($documento, self::NS_NFSE, 'DPS');
        $this->exigirAssinatura($dps, 'infDPS', 'DPS');

        return $this->montarEnvelope(
            '<RecepcionarDpsEnvio xmlns="' . self::NS_FIORILLI . '">'
            . $this->nacionalCanonico($dps)
            . '</RecepcionarDpsEnvio>'
        );
    }

    /** Envelope SOAP 1.1 com o conteúdo (XML já serializado) no Body. */
    private function montarEnvelope(string $conteudo): string
    {
        $envelope = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Envelope xmlns="' . self::NS_SOAP . '"><Header/><Body>' . $conteudo . '</Body></Envelope>';

        // Garante XML bem formado antes de transmitir
        $this->carregarXml($envelope, 'envelope SOAP');

        return $envelope;
    }

    /**
     * Elemento nacional assinado (DPS, pedRegEvento) na forma canônica usada pelo assinador
     * (XmlSigner: C14N exclusivo, sem comentários). Sai autocontido, com o próprio
     * xmlns nacional, e mantém o namespace nacional dentro do elemento Fiorilli.
     */
    private function nacionalCanonico(DOMElement $nacional): string
    {
        return $nacional->C14N(true, false);
    }

    private function exigirAssinatura(DOMElement $elemento, string $infTag, string $descricao): void
    {
        $inf = $this->filhoDireto($elemento, self::NS_NFSE, $infTag);

        if ($inf === null || trim($inf->getAttribute('Id')) === '') {
            throw new \DomainException("O XML da {$descricao} não contém {$infTag} com o atributo Id.");
        }

        if ($this->filhoDireto($elemento, self::NS_DSIG, 'Signature') === null) {
            throw new \DomainException("A {$descricao} precisa estar assinada antes do envio ao Fiorilli.");
        }
    }

    // ------------------------------------------------------------------
    // Transporte
    // ------------------------------------------------------------------

    /**
     * POST SOAP 1.1. O WSDL não declara certificado de cliente; em URLs https o certificado da
     * empresa é apresentado mesmo assim (TLS mútuo, quando o município exigir).
     */
    private function enviar(int $empresaId, string $operacao, string $envelope): string
    {
        $url = $this->urlServico($empresaId);
        $soapAction = self::SOAP_ACTIONS[$operacao];

        $opcoes = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $envelope,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_HTTPHEADER => [
                'Content-Type: text/xml; charset=UTF-8',
                'SOAPAction: "' . $soapAction . '"',
            ],
        ];

        if (stripos($url, 'https://') === 0) {
            $cert = $this->certManager->getCertificate($empresaId);
            $opcoes += [
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_SSLCERT => $cert['cert'],
                CURLOPT_SSLCERTPASSWD => $cert['password'],
            ];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, $opcoes);
        $response = curl_exec($ch);
        $erro = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch); // curl_close() é no-op desde o PHP 8

        Log::info('Fiorilli: resposta ' . $operacao, [
            'empresa_id' => $empresaId,
            'url' => $url,
            'http_code' => $httpCode,
            'response' => $response,
        ]);

        if ($response === false) {
            throw new \DomainException(
                'Falha de comunicação com o webservice Fiorilli da prefeitura: ' . e($erro) . '. '
                . ($operacao === 'recepcionarDps'
                    ? 'A DPS pode ter sido recebida: confira no sistema da prefeitura antes de transmitir novamente.'
                    : 'Tente novamente.')
            );
        }

        // SOAP Fault chega com HTTP 500 e é tratada na interpretação da resposta
        if ($httpCode >= 400 && stripos($response, 'Fault') === false) {
            throw new \DomainException(
                "O webservice Fiorilli respondeu HTTP {$httpCode}: "
                . e(mb_substr(trim(strip_tags($response)), 0, 300))
            );
        }

        return $response;
    }

    private function urlServico(int $empresaId): string
    {
        $url = trim((string) ($this->wsManager->getWsUrl($empresaId)['url'] ?? ''));

        // O cadastro costuma guardar o endereço do WSDL; o POST vai para o endereço do serviço
        $url = preg_replace('/\?wsdl$/i', '', $url);

        if ($url === '' || $url === \App\Models\EndPoint::URL_NAO_UTILIZADA) {
            throw new \DomainException('A URL do webservice Fiorilli não está cadastrada para o município da empresa (Admin > Endpoints de Emissão).');
        }

        return $url;
    }

    // ------------------------------------------------------------------
    // Resposta
    // ------------------------------------------------------------------

    /**
     * Lê a resposta SOAP: SOAP Fault, NFS-e devolvidas e ListaMensagens/mensagem.
     *
     * @return array{data_recebimento: ?string, status: ?string, nfses: string[], mensagens: array}
     */
    public function interpretarResposta(string $response, string $elementoResposta): array
    {
        $documento = $this->carregarXml(preg_replace('/^\xEF\xBB\xBF/', '', $response), 'resposta do webservice Fiorilli');

        $fault = $documento->getElementsByTagNameNS(self::NS_SOAP, 'Fault')->item(0);
        if ($fault instanceof DOMElement) {
            return [
                'data_recebimento' => null,
                'status' => null,
                'nfses' => [],
                'mensagens' => [[
                    'codigo' => trim($this->textoFilho($fault, 'faultcode')) ?: 'SOAP-Fault',
                    'mensagem' => trim($this->textoFilho($fault, 'faultstring')) ?: 'Erro não detalhado pelo webservice.',
                    'correcao' => '',
                    'id_dps' => '',
                ]],
            ];
        }

        $resposta = null;
        foreach ($documento->getElementsByTagNameNS('*', $elementoResposta) as $no) {
            $resposta = $no;
            break;
        }

        if (!$resposta instanceof DOMElement) {
            throw new \DomainException("A resposta do webservice Fiorilli não contém {$elementoResposta}.");
        }

        // C14N exclusivo: elemento autocontido. saveXML() de um subnó perde o xmlns declarado no
        // ancestral (comum em respostas JAX-WS) e a NFS-e ficaria sem o namespace nacional.
        $nfses = [];
        foreach ($resposta->getElementsByTagNameNS(self::NS_NFSE, 'NFSe') as $nfse) {
            $nfses[] = $nfse->C14N(true, false);
        }

        $mensagens = [];
        foreach ($resposta->getElementsByTagNameNS('*', 'mensagem') as $mensagem) {
            if ($mensagem->namespaceURI === self::NS_NFSE) {
                continue; // homônimo de elemento nacional (não é item de ListaMensagens)
            }
            $mensagens[] = [
                'codigo' => trim($this->textoFilho($mensagem, 'Codigo')),
                'mensagem' => trim($this->textoFilho($mensagem, 'Mensagem')),
                'correcao' => trim($this->textoFilho($mensagem, 'Correcao')),
                'id_dps' => trim($this->textoFilho($mensagem, 'IdDPS')),
            ];
        }

        return [
            'data_recebimento' => trim($this->textoFilho($resposta, 'DataRecebimento')) ?: null,
            'status' => trim($this->textoFilho($resposta, 'status')) ?: null,
            'nfses' => $nfses,
            'mensagens' => $mensagens,
        ];
    }

    /**
     * Resposta no formato do ISSNet lido pelo EmissorNotaService:
     * sBody->GerarNfseResponse->GerarNfseResposta->(ListaNfse->CompNfse->NFSe | ListaMensagemRetorno).
     *
     * Com NFS-e emitida, mensagens que vierem junto são alertas e vão só para o log: devolvê-las
     * como erro faria o fluxo abortar com a nota já emitida (e o usuário reenviaria a DPS).
     */
    private function respostaGerarNfse(array $resultado, int $empresaId): SimpleXMLElement
    {
        if (!empty($resultado['nfses'])) {
            if (!empty($resultado['mensagens'])) {
                Log::warning('Fiorilli: NFS-e emitida com mensagens de alerta', [
                    'empresa_id' => $empresaId,
                    'mensagens' => $resultado['mensagens'],
                ]);
            }

            return $this->respostaFormatoIssnet('GerarNfseResponse', 'GerarNfseResposta', $this->listaNfse([$resultado['nfses'][0]]));
        }

        $mensagens = $resultado['mensagens'] ?: [[
            'codigo' => 'FIORILLI',
            'mensagem' => 'O webservice da prefeitura não devolveu a NFS-e nem mensagens de erro.',
            'correcao' => 'Confira no sistema da prefeitura se a nota foi gerada antes de transmitir novamente.',
        ]];

        $lista = '';
        foreach ($mensagens as $mensagem) {
            $lista .= '<MensagemRetorno>';
            foreach (['Codigo' => 'codigo', 'Mensagem' => 'mensagem', 'Correcao' => 'correcao'] as $tag => $chave) {
                // e(): o fluxo exibe estes textos como HTML; htmlspecialchars: escape do XML
                $lista .= "<{$tag}>" . htmlspecialchars(e($mensagem[$chave] ?? ''), ENT_XML1, 'UTF-8') . "</{$tag}>";
            }
            $lista .= '</MensagemRetorno>';
        }

        return $this->respostaFormatoIssnet('GerarNfseResponse', 'GerarNfseResposta', '<ListaMensagemRetorno>' . $lista . '</ListaMensagemRetorno>');
    }

    /**
     * sEnvelope/sBody/{Response}/{Resposta}: o ISSNet remove os prefixos (s:Body vira sBody) antes do
     * simplexml_load_string, e o fluxo navega por esses nomes. Montado por string (e não por
     * importNode) para a NFS-e manter os namespaces exatamente como recebidos.
     */
    private function respostaFormatoIssnet(string $response, string $resposta, string $conteudo): SimpleXMLElement
    {
        $xml = '<sEnvelope><sBody><' . $response . ' xmlns="' . self::NS_NFSE . '"><' . $resposta . '>'
            . $conteudo
            . '</' . $resposta . '></' . $response . '></sBody></sEnvelope>';

        return simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);
    }

    /** ListaNfse/CompNfse/NFSe, mesma estrutura gravada em notas_emitidas.nfse_xml pelo ISSNet. */
    private function listaNfse(array $nfses): string
    {
        $comps = '';
        foreach ($nfses as $xmlNfse) {
            $comps .= '<CompNfse>' . $xmlNfse . '</CompNfse>';
        }

        return '<ListaNfse>' . $comps . '</ListaNfse>';
    }

    private function registrarNfseRecebida(int $empresaId, string $xmlNfse): void
    {
        $documento = $this->carregarXml($xmlNfse, 'NFS-e');
        $numero = trim((string) optional($documento->getElementsByTagNameNS(self::NS_NFSE, 'nNFSe')->item(0))->textContent);

        if ($numero !== '') {
            self::$nfsesRecebidas[$empresaId . ':' . (int) $numero] = $xmlNfse;
        }
    }

    private function numeroNfseDaConsulta(string $xml): int
    {
        $documento = $this->carregarXml($xml, 'consulta');
        $no = $documento->getElementsByTagNameNS('*', 'NumeroNfse')->item(0);

        if ($no === null || trim($no->textContent) === '') {
            throw new \DomainException('A consulta Fiorilli exige o número da NFS-e emitida nesta transmissão.');
        }

        return (int) $no->textContent;
    }

    // ------------------------------------------------------------------
    // Utilitários XML
    // ------------------------------------------------------------------

    private function carregarXml(string $xml, string $descricao): DOMDocument
    {
        $documento = new DOMDocument('1.0', 'UTF-8');
        $documento->preserveWhiteSpace = true;

        $anterior = libxml_use_internal_errors(true);
        $ok = trim($xml) !== '' && $documento->loadXML(trim($xml), LIBXML_NONET);
        $erros = array_map(fn ($erro) => trim($erro->message), libxml_get_errors());
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        if (!$ok) {
            Log::error("Fiorilli: XML inválido ({$descricao})", ['erros' => $erros]);
            throw new \DomainException("XML inválido ({$descricao}): " . e(implode('; ', array_slice($erros, 0, 3))));
        }

        return $documento;
    }

    private function elementoUnico(DOMDocument $documento, string $ns, string $nome): DOMElement
    {
        $nos = $documento->getElementsByTagNameNS($ns, $nome);

        if ($nos->length !== 1) {
            throw new \DomainException("O XML deve conter exatamente um elemento {$nome} no namespace nacional (encontrados: {$nos->length}).");
        }

        return $nos->item(0);
    }

    private function filhoDireto(DOMElement $pai, string $ns, string $nome): ?DOMElement
    {
        foreach ($pai->childNodes as $filho) {
            if ($filho instanceof DOMElement && $filho->localName === $nome && $filho->namespaceURI === $ns) {
                return $filho;
            }
        }

        return null;
    }

    /** Texto do primeiro filho direto com o nome local informado (qualificado ou não). */
    private function textoFilho(DOMElement $pai, string $nome): string
    {
        foreach ($pai->childNodes as $filho) {
            if ($filho instanceof DOMElement && $filho->localName === $nome) {
                return $filho->textContent;
            }
        }

        return '';
    }
}
