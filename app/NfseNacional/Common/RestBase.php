<?php

namespace Hadder\NfseNacional\Common;

use Exception;
use NFePHP\Common\Certificate;
use NFePHP\Common\Exception\RuntimeException;
use NFePHP\Common\Files;
use NFePHP\Common\Strings;

class RestBase
{
    /** Subpasta de <temp>/nfse-<uid>/<cnpj>/ onde os .pem são gravados */
    public const PASTA_CERTS = 'certs/';

    protected $certificate;
    protected $disableCertValidation = false;
    protected $tempdir;
    private Files $filesystem;
    private string $certsdir;
    protected $prifile;
    protected $pubfile;
    protected $certfile;
    public $waitingTime = 45;

    public function __construct(Certificate $certificate = null)
    {
        $this->loadCertificate($certificate);
    }

    /**
     * Setao certificado pra comunicação SSL
     * @param Certificate $certificate
     * @return void
     */
    public function loadCertificate(Certificate $certificate = null)
    {
        $this->isCertificateExpired($certificate);
        if (null !== $certificate) {
            $this->certificate = $certificate;
        }
    }

    /**
     * Verifica se o certificado é valido na data atual
     * @param Certificate $certificate
     * @return void
     * @throws Certificate\Exception\Expired
     */
    private function isCertificateExpired(Certificate $certificate = null)
    {
        if (!$this->disableCertValidation) {
            if (null !== $certificate && $certificate->isExpired()) {
                throw new Certificate\Exception\Expired($certificate);
            }
        }
    }

    /**
     * Apenas para testes, seta a validação de validade do certificado
     * @param bool $flag
     * @return bool
     */
    public function disableCertValidation($flag = true)
    {
        return $this->disableCertValidation = $flag;
    }

    /**
     * Set another temporayfolder for saving certificates for SOAP utilization
     * @param string | null $folderRealPath
     * @return void
     */
    public function setTemporaryFolder($folderRealPath = null)
    {
        $mapto = !empty($this->certificate->getCnpj())
            ? $this->certificate->getCnpj()
            : $this->certificate->getCpf();
        if (empty($mapto)) {
            throw new RuntimeException(
                'Foi impossivel identificar o OID do CNPJ ou do CPF.'
            );
        }
        if (empty($folderRealPath)) {
            $folderRealPath = self::pastaTemporariaBase() . $mapto . '/';
        }
        if (substr($folderRealPath, -1) !== '/') {
            $folderRealPath .= '/';
        }
        $this->tempdir = $folderRealPath;
        $this->setLocalFolder($folderRealPath);
    }

    /**
     * Temporarily saves the certificate keys for use cURL or SoapClient
     * @return void
     */
    public function saveTemporarilyKeyFiles()
    {
        //certs already exists
        if (!empty($this->certsdir) && $this->arquivosTemporariosExistem()) {
            return;
        }
        if (!is_object($this->certificate)) {
            throw new RuntimeException(
                'Certificate not found.'
            );
        }
        if (empty($this->filesystem)) {
            $this->setTemporaryFolder();
        }
        //clear dir cert
        $this->removeTemporarilyFiles();
        $this->certsdir = self::PASTA_CERTS;
        $this->prifile = $this->randomName();
        $this->pubfile = $this->randomName();
        $this->certfile = $this->randomName();
        $ret = true;
        //load private key pem
        $private = $this->certificate->privateKey;
//        if ($this->encriptPrivateKey) {
//            //replace private key pem with password
//            $this->temppass = Strings::randomString(16);
//            //encripta a chave privada entes da gravação do filesystem
//            openssl_pkey_export(
//                $this->certificate->privateKey,
//                $private,
//                $this->temppass
//            );
//        }
        $ret &= $this->filesystem->put(
            $this->prifile,
            $private
        );
        $ret &= $this->filesystem->put(
            $this->pubfile,
            $this->certificate->publicKey
        );
        $ret &= $this->filesystem->put(
            $this->certfile,
            $private . "{$this->certificate}"
        );
        if (!$ret) {
            throw new RuntimeException(
                'Unable to save temporary key files in folder.'
            );
        }
    }

    /**
     * Pasta temporária deste usuário do sistema, com uma subpasta por CNPJ/CPF.
     * Também usada pelo LimparArquivosPemCertificadoJob.
     */
    public static function pastaTemporariaBase(): string
    {
        return sys_get_temp_dir() . '/nfse-' . self::uid() . '/';
    }

    /**
     * Return uid from user
     * @return string
     */
    protected static function uid()
    {
        return function_exists('posix_getuid') ? posix_getuid() : getmyuid();
    }

    /**
     * Set Local folder for flysystem
     * @param string $folder
     * @throws Exception
     */
    protected function setLocalFolder($folder = '')
    {
        $this->filesystem = new Files($folder);
    }

    /**
     * Remove os .pem desta instância e os abandonados por processos interrompidos
     * (sem alteração há mais de $waitingTime minutos) na pasta do mesmo CNPJ/CPF.
     * @return void
     */
    public function removeTemporarilyFiles()
    {
        if (empty($this->tempdir)) {
            return;
        }

        foreach ([$this->certfile, $this->prifile, $this->pubfile] as $arquivo) {
            if (!empty($arquivo)) {
                @unlink($this->tempdir . $arquivo);
            }
        }
        // Sem certsdir, a próxima requisição grava arquivos novos
        $this->certsdir = '';
        $this->certfile = $this->prifile = $this->pubfile = null;

        $limite = time() - ($this->waitingTime * 60);
        foreach (glob($this->tempdir . self::PASTA_CERTS . '*.pem') ?: [] as $caminho) {
            // Outro processo pode remover o arquivo entre a listagem e a leitura
            $alteradoEm = @filemtime($caminho);
            if ($alteradoEm !== false && $alteradoEm < $limite) {
                @unlink($caminho);
            }
        }
    }

    /**
     * Os .pem contêm a chave privada sem senha: não podem ficar no disco após o uso.
     * Se o processo for morto antes daqui, o LimparArquivosPemCertificadoJob remove.
     */
    public function __destruct()
    {
        $this->removeTemporarilyFiles();
    }

    /** Os três .pem desta instância continuam no disco? */
    private function arquivosTemporariosExistem(): bool
    {
        foreach ([$this->certfile, $this->prifile, $this->pubfile] as $arquivo) {
            if (empty($arquivo) || !is_file($this->tempdir . $arquivo)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Create a unique random file name
     * @param integer $n
     * @return string
     */
    protected function randomName($n = 10)
    {
        $name = $this->certsdir . Strings::randomString($n) . '.pem';
        if (!$this->filesystem->has($name)) {
            return $name;
        }
        $this->randomName($n + 5);
    }
}