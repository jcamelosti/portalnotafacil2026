<?php

namespace App\Services\FocuNfe;

use App\Models\Empresa;
use App\Models\NotaEmitida;
use App\Services\FocuNfe\Factories\FocunfseFactory;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use JCamelo\NfseNacionalLib\DTO\DPSDataSnDTO;
use Throwable;

class FocunfseService
{
    /** empresas.tipo_envio */
    public const TIPO_ENVIO_MUNICIPAL = 1; // POST /v2/nfse  (sistema próprio do município)
    public const TIPO_ENVIO_NACIONAL = 2;  // POST /v2/nfsen (Ambiente Nacional)

    public function __construct(
        private FocunfseFactory $factory
    ) {}

    /**
     * Gera o payload de acordo com o município da empresa.
     */
    public function gerarPayload(
        Empresa $empresa,
        DPSDataSnDTO $dados
    ): array {
        $municipio = $this->factory->make($empresa);

        return $municipio->gerarPayload(
            $empresa,
            $dados
        );
    }

    /**
     * Tipo de envio da empresa. Padrão = 1 (municipal) quando não informado.
     */
    public function tipoEnvio(Empresa $empresa): int
    {
        $tipo = (int) ($empresa->tipo_envio ?? self::TIPO_ENVIO_MUNICIPAL);

        return $tipo === self::TIPO_ENVIO_NACIONAL
            ? self::TIPO_ENVIO_NACIONAL
            : self::TIPO_ENVIO_MUNICIPAL;
    }

    /**
     * Envia o payload para a API e grava a nota (status processando_autorizacao).
     * Em caso de erro lança DomainException (tratada no controller com flash + back()).
     */
    public function enviar(
        Empresa $empresa,
        array $payload
    ): array {
        $ref = $payload['ref'] ?? $this->gerarRef($empresa);
        unset($payload['ref']); // ref vai na query string (?ref=)

        $tipoEnvio = $this->tipoEnvio($empresa);

        try {
            $emissor = new NotaService($empresa);

            Log::info('FocusNFe envio', [
                'empresa_id' => $empresa->id,
                'tipo_envio' => $tipoEnvio,
                'ref' => $ref,
                'payload' => $payload,
            ]);

            $retorno = $tipoEnvio === self::TIPO_ENVIO_NACIONAL
                ? $emissor->emitirNfseNacional($payload, $ref)
                : $emissor->emitirNfse($payload, $ref);

            Log::info('FocusNFe retorno', ['ref' => $ref, 'retorno' => $retorno]);
        } catch (Throwable $e) {
            $this->registrarLog($empresa, $e->getMessage());

            throw new DomainException($e->getMessage(), 0, $e);
        }

        // Formulário original (usado na duplicação da nota) + metadados Focus
        $dadosEmissao = request()->except('_token');
        $dadosEmissao['_focus'] = [
            'ref' => $ref,
            'tipo_envio' => $tipoEnvio,
            'status' => $retorno['status'] ?? null,
            'retorno_envio' => $retorno,
            'payload' => $payload,
        ];

        $ne = NotaEmitida::create([
            'empresa_id' => $empresa->id,
            'tomador_id' => request('tomador_id'),
            'nfse_xml' => null,
            'num_nfse' => null,
            'valor' => (float) ($payload['valor_servico'] ?? 0),
            'dados_emissao' => $dadosEmissao,
            'chave' => $ref, // ref da Focus; consulta via consultar()
        ]);

        return [
            'error' => false,
            'mensagem' => 'NFSe enviada para processamento (' . ($retorno['status'] ?? 'processando_autorizacao') . ')',
            'registro' => $ne,
            'retorno' => $retorno,
        ];
    }

    /**
     * Consulta a nota na Focus pela ref gravada em `chave` e atualiza o registro
     * (num_nfse, nfse_xml, status em dados_emissao._focus).
     */
    public function consultar(Empresa $empresa, NotaEmitida $nota): array
    {
        $dadosEmissao = $nota->dados_emissao ?? [];
        $focus = $dadosEmissao['_focus'] ?? [];
        $ref = $focus['ref'] ?? $nota->chave;
        $tipoEnvio = (int) ($focus['tipo_envio'] ?? $this->tipoEnvio($empresa));

        $emissor = new NotaService($empresa);

        $retorno = $tipoEnvio === self::TIPO_ENVIO_NACIONAL
            ? $emissor->consultarNfseNacional($ref)
            : $emissor->consultarNfse($ref);

        $status = $retorno['status'] ?? null;

        if ($status === 'autorizado') {
            $nota->num_nfse = $retorno['numero'] ?? $nota->num_nfse;

            if (!empty($retorno['caminho_xml_nota_fiscal']) && empty($nota->nfse_xml)) {
                try {
                    $nota->nfse_xml = $emissor->baixarArquivo($retorno['caminho_xml_nota_fiscal']);
                } catch (Throwable $e) {
                    $this->registrarLog($empresa, $e->getMessage());
                }
            }
        }

        $focus['status'] = $status;
        $focus['retorno_consulta'] = $retorno;
        $dadosEmissao['_focus'] = $focus;
        $nota->dados_emissao = $dadosEmissao;
        $nota->save();

        return [
            'error' => in_array($status, ['erro_autorizacao', 'negado'], true),
            'status' => $status,
            'registro' => $nota,
            'retorno' => $retorno,
        ];
    }

    /**
     * Cadastra webhook na Focus para a empresa.
     * $event: 'nfse' (municipal) ou 'nfsen' (nacional). Se null, deduz pelo tipo_envio.
     */
    public function cadastrarWebhook(
        Empresa $empresa,
        string $url,
        ?string $event = null,
        ?string $authorization = null,
        ?string $authorizationHeader = null
    ): array {
        $event = $event ?? ($this->tipoEnvio($empresa) === self::TIPO_ENVIO_NACIONAL ? 'nfsen' : 'nfse');
        $doc = preg_replace('/\D/', '', (string) $empresa->cpf_cnpj);

        $dados = array_filter([
            'event' => $event,
            'url' => $url,
            strlen($doc) === 11 ? 'cpf' : 'cnpj' => $doc,
            'authorization' => $authorization,
            'authorization_header' => $authorizationHeader,
        ], fn ($v) => $v !== null && $v !== '');

        return (new NotaService($empresa))->cadastrarWebhook($dados);
    }

    public function gerarRef(Empresa $empresa): string
    {
        $doc = preg_replace('/\D/', '', (string) $empresa->cpf_cnpj);

        return now()->format('YmdHis') . random_int(100000, 999999) . substr($doc, -4);
    }

    private function registrarLog(Empresa $empresa, string $mensagem): void
    {
        try {
            DB::insert(
                'INSERT INTO internal_logs (empresa_id, description) VALUES (?, ?)',
                [$empresa->id, $mensagem]
            );
        } catch (Throwable $e) {
            Log::error('Falha ao gravar internal_logs: ' . $e->getMessage());
        }
    }
}
