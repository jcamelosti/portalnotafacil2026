<?php

namespace App\Services\FocuNfe;

use App\Models\Empresa;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Cliente HTTP da API Focus NFe (por empresa).
 *
 * Endpoints (base já inclui /v2 via FOCUNFE_API_URL / FOCUNFE_HMG_API_URL):
 *  - POST nfse?ref=   -> emitirNfse         (municipal / sistema próprio do município)
 *  - POST nfsen?ref=  -> emitirNfseNacional (Ambiente Nacional - DPS)
 *  - GET  nfse/{ref}  -> consultarNfse
 *  - GET  nfsen/{ref} -> consultarNfseNacional
 *  - POST hooks       -> cadastrarWebhook
 *
 * Autenticação: HTTP Basic, usuário = token, senha vazia.
 */
class NotaService
{
    protected Client $client;

    public function __construct(Empresa $empresa)
    {
        $base_url = rtrim(env('FOCUNFE_API_URL'), '/') . '/';
        $token = $empresa->focunfe_token_prd;

        if ($empresa->ambiente_emissao == 'HOMOLOGACAO') {
            $base_url = rtrim(env('FOCUNFE_HMG_API_URL'), '/') . '/';
            $token = $empresa->focunfe_token_hmg;
        }

        if (empty($token)) {
            throw new RuntimeException(
                'Token da API Portal Nota Fácil não configurado para a empresa (' . $empresa->ambiente_emissao . ').'
            );
        }

        $this->client = new Client([
            'base_uri' => $base_url,
            'timeout' => 30,
            'connect_timeout' => 10,
            'auth' => [$token, ''],
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * Emissão NFSe municipal (tipo_envio = 1).
     */
    public function emitirNfse(array $dados, string $ref): array
    {
        return $this->request('POST', 'nfse', [
            'query' => ['ref' => $ref],
            'json' => $dados,
        ], 'Erro ao Emitir NFSe no Portal Nota Fácil');
    }

    /**
     * Emissão NFSe Nacional / DPS (tipo_envio = 2).
     */
    public function emitirNfseNacional(array $dados, string $ref): array
    {
        return $this->request('POST', 'nfsen', [
            'query' => ['ref' => $ref],
            'json' => $dados,
        ], 'Erro ao Emitir NFSe Nacional no Portal Nota Fácil');
    }

    public function consultarNfse(string $referencia): array
    {
        return $this->request('GET', 'nfse/' . rawurlencode($referencia), [],
            'Erro ao Consultar NFSe no Portal Nota Fácil');
    }

    public function consultarNfseNacional(string $referencia): array
    {
        return $this->request('GET', 'nfsen/' . rawurlencode($referencia), [],
            'Erro ao Consultar NFSe Nacional no Portal Nota Fácil');
    }

    /**
     * Cadastra gatilho (webhook).
     * Campos: event (nfse|nfsen) obrigatório, url obrigatório, cnpj|cpf,
     * authorization, authorization_header.
     */
    public function cadastrarWebhook(array $dados): array
    {
        return $this->request('POST', 'hooks', [
            'json' => $dados,
        ], 'Erro ao cadastrar webhook no Portal Nota Fácil');
    }

    /**
     * Baixa um arquivo retornado pela API (ex.: caminho_xml_nota_fiscal "/arquivos/...").
     */
    public function baixarArquivo(string $caminho): string
    {
        try {
            $response = $this->client->get($caminho, [
                'headers' => ['Accept' => '*/*'],
            ]);

            return $response->getBody()->getContents();
        } catch (RequestException $e) {
            throw new RuntimeException(
                'Erro ao baixar arquivo no Portal Nota Fácil: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    protected function request(string $method, string $uri, array $options, string $prefixoErro): array
    {
        try {
            $response = $this->client->request($method, $uri, $options);

            return json_decode(
                $response->getBody()->getContents(),
                true
            ) ?? [];
        } catch (ClientException $e) {
            $body = $e->getResponse()
                ? $e->getResponse()->getBody()->getContents()
                : null;

            $mensagemErro = $body ?: $e->getMessage();
            $json = json_decode((string) $body, true);
            if (is_array($json) && isset($json['mensagem'])) {
                $mensagemErro = $json['mensagem'];
                if (!empty($json['erros']) && is_array($json['erros'])) {
                    foreach ($json['erros'] as $erro) {
                        $mensagemErro .= ' | ' . ($erro['codigo'] ?? '') . ' - ' . ($erro['mensagem'] ?? '');
                    }
                }
            }

            $mensagemErro = str_ireplace(
                'focusnfe.com.br',
                'portalnotafacil.com.br',
                $mensagemErro
            );

            Log::info($prefixoErro . ': ' . $mensagemErro);

            throw new RuntimeException(
                $prefixoErro . ': ' . $mensagemErro,
                (int) $e->getCode(),
                $e
            );
        } catch (RequestException $e) {
            throw new RuntimeException(
                'Erro de comunicação com a API da Portal Nota Fácil: ' .
                $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }
}
