<?php

namespace App\Services\FocuNfe\Municipios;

use App\Models\Empresa;
use App\Services\FocuNfe\Contracts\FocunfseMunicipioInterface;
use Carbon\Carbon;
use JCamelo\NfseNacionalLib\DTO\DPSDataSnDTO;

/**
 * Sorocaba-SP (IBGE 3552205) - Provedor DSF.
 *
 * Guia: https://focusnfe.com.br/guides/nfse/municipios-integrados/sorocaba-sp/
 * Usa o LAYOUT NACIONAL (campos planos), porém o município NÃO opera no Ambiente Nacional.
 * Envio: empresas.tipo_envio = 1 -> POST /v2/nfse?ref=  (NÃO habilitar "Ambiente Nacional" no painel Focus).
 *
 * Campos marcados com "PREENCHER_AQUI" não têm origem definida no DTO e devem ser ajustados.
 */
class Municipio3552205 implements FocunfseMunicipioInterface
{
    public const PREENCHER = 'PREENCHER_AQUI';

    public function getNumDoc(string $cpf_cnpj): string
    {
        $cnpj = preg_replace('/\D/', '', $cpf_cnpj);
        $timestamp = now()->format('YmdHis');
        $aleatorio = random_int(100000, 999999);
        return $timestamp . $aleatorio . substr($cnpj, -4);
    }

    public function gerarPayload(
        Empresa $empresa,
        DPSDataSnDTO $dados
    ): array {
        $dadosSend = [
            // removido do corpo e enviado como ?ref= pelo FocunfseService::enviar()
            'ref' => $this->getNumDoc($empresa->cpf_cnpj),

            // DPS
            'data_emissao' => now('America/Sao_Paulo')->format('Y-m-d\TH:i:sO'),
            'data_competencia' => Carbon::parse($dados->dataEmissao)->format('Y-m-d'),
            'codigo_municipio_emissora' => (int) $empresa->cidade_id,

            // Prestador
            'cnpj_prestador' => preg_replace('/\D/', '', (string) $empresa->cpf_cnpj),
            'inscricao_municipal_prestador' => $empresa->inscricao_municipal,
            'codigo_opcao_simples_nacional' => (int) $dados->opSimpNac,
            'regime_tributario_simples_nacional' => $dados->regApTribSN !== null ? (int) $dados->regApTribSN : null,
            'regime_especial_tributacao' => (int) $dados->regEspTrib,

            // Tomador
            'cnpj_tomador' => $dados->cnpjTomador,
            'cpf_tomador' => $dados->cpfTomador,
            'razao_social_tomador' => $dados->razaoTomador,
            'codigo_municipio_tomador' => $dados->codigoMunicipioTomador !== null ? (int) $dados->codigoMunicipioTomador : null,
            'cep_tomador' => $dados->cepTomador,
            'logradouro_tomador' => $dados->logradouroTomador,
            'numero_tomador' => $dados->numeroTomador,
            'complemento_tomador' => $dados->complementoTomador,
            'bairro_tomador' => $dados->bairroTomador,
            'telefone_tomador' => $dados->foneTomador,
            'email_tomador' => $dados->emailTomador,

            // Serviço
            'codigo_municipio_prestacao' => (int) ($dados->codigoMunicipioPrestacao ?? $dados->localPrestacaoMunicipio),
            'codigo_tributacao_nacional_iss' => (string) $dados->codigoTributacaoNacional,
            // código tributário municipal de Sorocaba (ex. guia: "010"). DTO só tem empresa_atividade_id.
            'codigo_tributacao_municipal_iss' => self::PREENCHER,
            'descricao_servico' => $dados->descricaoServico,
            'valor_servico' => (float) $dados->valorServico,
            'codigo_nbs' => $dados->codigoNbs,

            // ISS
            'percentual_aliquota_relativa_municipio' => (float) $dados->aliquotaIss,
            'tributacao_iss' => (int) ($dados->tributaIss ?? 1),
            'tipo_retencao_iss' => (int) ($dados->tipoRetencaoIss ?? 1),

            // Total de tributos (guia usa "0"). Mapear a partir de $dados->tipoInfoTributos.
            'indicador_total_tributacao' => self::PREENCHER,

            // PIS/COFINS
            'situacao_tributaria_pis_cofins' => $dados->cstPisCofins,

            // Reforma tributária IBS/CBS
            'finalidade_emissao' => (int) ($dados->finNfse ?? 0),
            'codigo_indicador_operacao' => $dados->cIndOp,
            'ibs_cbs_situacao_tributaria' => $dados->cstIbsCbs,
            'ibs_cbs_classificacao_tributaria' => $dados->cClassTrib,
            'indicador_destinatario' => (int) ($dados->indDest ?? 0),
        ];

        // Não envia campos nulos/vazios
        return array_filter(
            $dadosSend,
            fn ($v) => $v !== null && $v !== ''
        );
    }
}
