# Integração NFS-e Nacional — ISSWeb / Fiorilli (Santana)

## 1. Objetivo

Este documento registra a análise do WSDL fornecido para integração do Portal Nota Fácil com o serviço `IssWebWSNacional`, publicado em:

```text
http://tributossantana.transparenciabr.net:5662/IssWeb-ejb/IssWebWSNacional/IssWebWSNacionalPortType?wsdl
```

O arquivo analisado foi `santana.wsdl`.

> **Importante:** este documento descreve o contrato declarado no WSDL. A transmissão ainda precisa ser testada no ambiente do município com uma DPS válida e assinada. O WSDL, por si só, não confirma regras de negócio, autenticação adicional ou disponibilidade do endpoint.

## 2. Informações extraídas do WSDL

| Item | Valor |
|---|---|
| Serviço | `IssWebWSNacional` |
| Port | `IssWebWSNacionalPort` |
| Binding | `IssWebWSNacionalSoapBinding` |
| Namespace do serviço | `http://www.fiorilli.com.br/nfse-nacional` |
| Namespace do documento nacional | `http://www.sped.fazenda.gov.br/nfse` |
| Namespace XMLDSig | `http://www.w3.org/2000/09/xmldsig#` |
| Estilo SOAP | `document` |
| Uso SOAP | `literal` |
| Transporte | SOAP sobre HTTP |
| Endereço publicado no WSDL | `http://localhost:5662/IssWeb-ejb/IssWebWSNacional/IssWebWSNacionalPortType` |
| Endereço externo informado | `http://tributossantana.transparenciabr.net:5662/IssWeb-ejb/IssWebWSNacional/IssWebWSNacionalPortType` |

O endereço `localhost` é o endereço declarado no `soap:address` do WSDL. Para acesso externo, foi informado o host `tributossantana.transparenciabr.net`. A utilização do endereço externo deve ser validada por teste de conectividade.

## 3. Operações disponíveis

O `portType` declara as seguintes operações:

| Operação | SOAPAction | Finalidade indicada pelo nome |
|---|---|---|
| `recepcionarDps` | `recepcionarDPS` | Recepção de uma DPS |
| `recepcionarLoteDps` | `recepcionarLoteDps` | Recepção de lote de DPS |
| `recepcionarLoteDpsSincrono` | `recepcionarLoteDpsSincrono` | Recepção síncrona de lote |
| `consultarLoteDps` | `consultarLoteDps` | Consulta de lote |
| `consultarNfse` | `consultarNfse` | Consulta de NFS-e |
| `cancelarNFSe` | `cancelarNFSe` | Cancelamento de NFS-e |

Para o primeiro teste do Portal Nota Fácil, a operação indicada é `recepcionarDps`.

**Atenção à capitalização:** o nome da operação no WSDL é `recepcionarDps`, mas o `soapAction` declarado é exatamente `recepcionarDPS`.

## 4. Estrutura da requisição `recepcionarDps`

O WSDL declara a mensagem de entrada `recepcionarDps` com uma única parte:

```xml
<wsdl:part
    element="tns:RecepcionarDpsEnvio"
    name="RecepcionarDpsEnvio"/>
```

O elemento global `RecepcionarDpsEnvio` pertence ao namespace Fiorilli e contém um elemento `DPS`, qualificado no namespace Fiorilli, cujo tipo é `TCDPS` do namespace nacional.

Em termos de estrutura, o corpo SOAP deve seguir este formato:

```xml
<soapenv:Envelope
    xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"
    xmlns:fio="http://www.fiorilli.com.br/nfse-nacional"
    xmlns:nfse="http://www.sped.fazenda.gov.br/nfse">

    <soapenv:Header/>

    <soapenv:Body>
        <fio:RecepcionarDpsEnvio>
            <fio:DPS versao="1.01">
                <nfse:infDPS Id="DPS...">
                    <!-- Demais campos da DPS conforme o XSD nacional -->
                </nfse:infDPS>

                <!-- Assinatura XMLDSig, quando aplicável ao leiaute -->
            </fio:DPS>
        </fio:RecepcionarDpsEnvio>
    </soapenv:Body>
</soapenv:Envelope>
```

O trecho acima é um **modelo estrutural ilustrativo**, não uma DPS completa nem um XML pronto para produção. A ordem, obrigatoriedade e conteúdo dos elementos internos devem seguir o XSD nacional aplicável à versão da DPS.

### 4.1. Distinção importante entre os namespaces

Há dois níveis diferentes:

- `RecepcionarDpsEnvio` e o elemento externo `DPS` são elementos do contrato Fiorilli.
- O conteúdo tipado de `DPS` segue o tipo nacional `TCDPS`, incluindo `infDPS` e os elementos do documento nacional.
- A assinatura digital utiliza o namespace XMLDSig.

Por isso, não se deve simplesmente colocar a raiz nacional `<DPS>` diretamente dentro do `Body` SOAP. É necessário respeitar o elemento de entrada `RecepcionarDpsEnvio` definido no WSDL e o elemento externo `DPS` esperado pelo schema Fiorilli.

## 5. Cabeçalhos HTTP/SOAP

Para uma chamada SOAP 1.1, o teste inicial pode utilizar:

```http
Content-Type: text/xml; charset=UTF-8
SOAPAction: "recepcionarDPS"
```

O binding declara SOAP `document/literal`. O WSDL não declara, no binding apresentado, exigência de WS-Security ou certificado cliente TLS. Isso **não prova** que o servidor não tenha exigências adicionais de infraestrutura ou autenticação; esse ponto deve ser confirmado durante o teste de integração.

## 6. Exemplo de montagem do envelope em PHP 8.4

O exemplo abaixo recebe o XML da DPS já gerado e assinado, cria o envelope SOAP e encapsula o documento no elemento externo Fiorilli.

```php
<?php

class FiorilliNacionalService
{
    private const ENDPOINT =
        'http://tributossantana.transparenciabr.net:5662/IssWeb-ejb/IssWebWSNacional/IssWebWSNacionalPortType';

    private const NS_SOAP =
        'http://schemas.xmlsoap.org/soap/envelope/';

    private const NS_FIORILLI =
        'http://www.fiorilli.com.br/nfse-nacional';

    private const NS_NFSE =
        'http://www.sped.fazenda.gov.br/nfse';

    public function montarEnvelope(string $xmlDps): string
    {
        $dpsOriginal = new DOMDocument('1.0', 'UTF-8');
        $dpsOriginal->preserveWhiteSpace = true;

        if (!$dpsOriginal->loadXML($xmlDps, LIBXML_NONET)) {
            throw new RuntimeException('XML da DPS inválido.');
        }

        $raizOriginal = $dpsOriginal->documentElement;

        if (
            $raizOriginal->localName !== 'DPS' ||
            $raizOriginal->namespaceURI !== self::NS_NFSE
        ) {
            throw new RuntimeException(
                'A raiz do documento deve ser DPS no namespace nacional.'
            );
        }

        $soap = new DOMDocument('1.0', 'UTF-8');
        $soap->formatOutput = false;

        $envelope = $soap->createElementNS(
            self::NS_SOAP,
            'soapenv:Envelope'
        );
        $soap->appendChild($envelope);

        $header = $soap->createElementNS(
            self::NS_SOAP,
            'soapenv:Header'
        );
        $envelope->appendChild($header);

        $body = $soap->createElementNS(
            self::NS_SOAP,
            'soapenv:Body'
        );
        $envelope->appendChild($body);

        $envio = $soap->createElementNS(
            self::NS_FIORILLI,
            'fio:RecepcionarDpsEnvio'
        );
        $body->appendChild($envio);

        // O elemento externo DPS pertence ao namespace Fiorilli.
        // Seu conteúdo é tipado pelo tipo TCDPS do namespace nacional.
        $dpsExterno = $soap->createElementNS(
            self::NS_FIORILLI,
            'fio:DPS'
        );

        if ($raizOriginal->hasAttribute('versao')) {
            $dpsExterno->setAttribute(
                'versao',
                $raizOriginal->getAttribute('versao')
            );
        }

        foreach ($raizOriginal->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $dpsExterno->appendChild(
                    $soap->importNode($child, true)
                );
            }
        }

        $envio->appendChild($dpsExterno);

        return $soap->saveXML();
    }

    public function recepcionarDps(string $xmlDps): string
    {
        $xmlSoap = $this->montarEnvelope($xmlDps);

        $ch = curl_init(self::ENDPOINT);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $xmlSoap,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_HTTPHEADER => [
                'Content-Type: text/xml; charset=UTF-8',
                'SOAPAction: "recepcionarDPS"',
            ],
        ]);

        $resposta = curl_exec($ch);

        if ($resposta === false) {
            $erro = curl_error($ch);
            curl_close($ch);

            throw new RuntimeException(
                'Falha na comunicação SOAP: ' . $erro
            );
        }

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 400) {
            throw new RuntimeException(
                "HTTP {$httpCode}: {$resposta}"
            );
        }

        return $resposta;
    }
}
```

### 6.1. Cuidados com a assinatura digital

- Gere e assine a DPS conforme o leiaute nacional antes de encapsulá-la.
- Não altere o conteúdo de `infDPS` depois da assinatura.
- A montagem do envelope deve preservar os namespaces dos elementos importados.
- Valide a assinatura XMLDSig após a montagem, quando possível, para garantir que a importação não modificou o conteúdo assinado.
- O exemplo não implementa assinatura digital: pressupõe que `$xmlDps` já esteja assinado.
- O exemplo precisa ser testado contra o XSD efetivamente utilizado pelo município e contra o serviço remoto.

## 7. Estrutura da resposta

O elemento `RecepcionarDpsResposta` declara a seguinte sequência:

1. `DataRecebimento` — obrigatório, tipo `xs:dateTime`.
2. `NFSe` — opcional, referência ao elemento nacional `NFSe`.
3. `ListaMensagens` — opcional, tipo `ListaMensagens` do namespace Fiorilli.

Estrutura ilustrativa:

```xml
<soapenv:Envelope
    xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"
    xmlns:fio="http://www.fiorilli.com.br/nfse-nacional"
    xmlns:nfse="http://www.sped.fazenda.gov.br/nfse">

    <soapenv:Body>
        <fio:RecepcionarDpsResposta>
            <fio:DataRecebimento>2026-12-08T10:00:00</fio:DataRecebimento>

            <!-- NFSe pode ser retornada quando disponível -->
            <!-- <nfse:NFSe versao="...">...</nfse:NFSe> -->

            <!-- ListaMensagens pode ser retornada -->
        </fio:RecepcionarDpsResposta>
    </soapenv:Body>
</soapenv:Envelope>
```

A resposta real deve ser interpretada pelo namespace e pelos elementos efetivamente retornados. O WSDL também declara o tipo `Mensagem` usado dentro de `ListaMensagens`; consulte o schema do arquivo para mapear todos os seus campos.

## 8. Integração sugerida no Portal Nota Fácil

Para evitar duplicação de regras de negócio e de geração de XML, a integração pode ser isolada em um adaptador:

```text
Portal Nota Fácil
    |
    +-- DPSDataDTO
    |
    +-- DPSXmlBuilder
    |
    +-- XmlSigner
    |
    +-- FiorilliNacionalService
            |
            +-- montarEnvelope()
            |
            +-- recepcionarDps()
            |
            +-- interpretarResposta()
```

Responsabilidades sugeridas:

| Componente | Responsabilidade |
|---|---|
| `DPSDataDTO` | Dados da declaração |
| `DPSXmlBuilder` | Construção do XML nacional |
| `XmlSigner` | Assinatura digital |
| `FiorilliNacionalService` | Envelope e comunicação SOAP |
| Interpretador de resposta | Leitura de `DataRecebimento`, `NFSe`, `ListaMensagens` e SOAP Fault |

## 9. Checklist de validação

- [ ] Confirmar conectividade com o endpoint externo.
- [ ] Confirmar que o endpoint aceita HTTP na porta `5662`.
- [ ] Obter/confirmar o XSD nacional compatível com a versão da DPS utilizada.
- [ ] Gerar uma DPS válida para o município.
- [ ] Assinar a DPS com o certificado exigido.
- [ ] Conferir os namespaces do envelope e do elemento externo `DPS`.
- [ ] Conferir o cabeçalho `SOAPAction: "recepcionarDPS"`.
- [ ] Executar teste controlado de transmissão.
- [ ] Registrar XML enviado e resposta, protegendo dados pessoais e certificados.
- [ ] Implementar leitura de retorno e tratamento de SOAP Fault.
- [ ] Confirmar com o provedor se há requisitos adicionais de autenticação ou homologação.

## 10. Limitações e pontos ainda não confirmados

O WSDL permite identificar o contrato SOAP, as operações, os namespaces, os elementos de entrada e a estrutura principal da resposta. Ele não confirma sozinho:

- regras municipais de validação da DPS;
- credenciais ou autorizações necessárias;
- exigência de certificado cliente no transporte;
- disponibilidade de ambiente de homologação;
- comportamento de emissão em cada situação tributária;
- se a resposta sempre contém a NFS-e ou pode conter somente mensagens.

Esses pontos devem ser validados com uma transmissão de teste e com a documentação operacional do provedor/município.

---

**Fonte técnica:** arquivo `santana.wsdl` fornecido na conversa. Os exemplos de envelope e PHP deste documento são modelos de implementação derivados do contrato SOAP; não representam uma transmissão já testada no servidor municipal.
