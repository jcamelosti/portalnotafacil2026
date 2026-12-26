<?php
namespace App\Utilitarios;

class CertificadoDigital
{
    public static function lerDadosCertificado($path, $password)
    {
        if (!file_exists($path)) {
            return ["Certificado não encontrado!! " . $path];
        }

        return self::lerDadosCertificadoConteudo(file_get_contents($path), $password);
    }

    /**
     * Mesmo retorno de lerDadosCertificado, a partir dos bytes do .pfx:
     * ['data_validade', 'razao_social'] ou a lista de erros.
     */
    public static function lerDadosCertificadoConteudo($pfxContent, $password)
    {
        $erros = [];

        if (!is_string($pfxContent) || !openssl_pkcs12_read($pfxContent, $x509certdata, $password)) {
            $erros[] = "O certificado não pode ser lido!!";
        } else {
            $CertPriv = openssl_x509_parse(openssl_x509_read($x509certdata['cert']));
            $validadeCertificado = date('Y-m-d', $CertPriv['validTo_time_t']);
            $razao_social = $CertPriv['subject']['CN'];

            return ['data_validade' => $validadeCertificado, 'razao_social' => $razao_social];
        }

        return $erros;
    }
}
