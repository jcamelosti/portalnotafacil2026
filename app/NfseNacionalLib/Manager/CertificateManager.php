<?php

namespace JCamelo\NfseNacionalLib\Manager;

use App\Models\Empresa;
use App\Models\Certificado as CertificadoModel;
use Illuminate\Support\Facades\Log;

class CertificateManager
{
    public function getCertificate(int $empresaId): array
    {
        $empresa = Empresa::findOrFail($empresaId);

        $cert = CertificadoModel::where('empresa_id', $empresaId)->firstOrFail();
        
        $password = $cert->senhaDecifrada();

        $pfxConteudo = $cert->conteudoPfx();

        $oCert = new \NFePHP\Common\Certificado();
        $oCert->pathCerts = CertificadoModel::pastaCertificados();
        $oCert->cnpj = $empresa->cpf_cnpj;

        // Regrava <cnpj>_certKEY.pem / _pubKEY.pem, usados como caminho por SOAP e curl
        $oCert->loadPfx($pfxConteudo, $password);

        $pem = $oCert->pathCerts . $empresa->cpf_cnpj . "_certKEY.pem";

        return [
            'cert' => $pem,
            // Bytes do .pfx (banco ou disco); não há mais caminho do .pfx aqui
            'pfx_conteudo' => $pfxConteudo,
            'pfx_nome' => basename((string) $cert->arquivo),
            'password' => $password,
            'refClassCertificado' => $oCert
        ];
    }
}