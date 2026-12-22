<?php

namespace App\Services\CertificadoDigital;

use Illuminate\Support\Str;

/**
 * Extrai CNPJ e razão social de um e-CNPJ ICP-Brasil (DOC-ICP-04).
 *
 * Não valida a cadeia de confiança: só deve receber certificados já validados pelo servidor web.
 */
class LeitorCertificadoCliente
{
    private const OID_SUBJECT_ALT_NAME = "\x55\x1D\x11"; // 2.5.29.17
    private const OID_CNPJ = "\x60\x4C\x01\x03\x03"; // 2.16.76.1.3.3
    private const TAG_OID = 0x06;
    private const TAG_CONTEXTO_0 = 0xA0;
    private const TAG_CONTEXTO_3 = 0xA3;

    /**
     * @return array{cnpj: string, razao_social: string}|null Null quando o certificado não identifica uma empresa.
     */
    public function ler(string $pem): ?array
    {
        $certificado = @openssl_x509_read($pem);

        if ($certificado === false || !openssl_x509_export($certificado, $pemNormalizado)) {
            return null;
        }

        $der = base64_decode(preg_replace('/-----[^-]+-----|\s+/', '', $pemNormalizado));
        $cnpj = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', (string) $this->otherName($der, self::OID_CNPJ)));

        if (!self::cnpjValido($cnpj)) {
            return null;
        }

        $nome = openssl_x509_parse($certificado)['subject']['CN'] ?? '';
        $nome = is_array($nome) ? (string) end($nome) : $nome;

        return [
            'cnpj' => $cnpj,
            'razao_social' => Str::limit(trim(Str::beforeLast($nome, ':')), 255, ''),
        ];
    }

    /** Aceita CNPJ numérico e alfanumérico. */
    public static function cnpjValido(string $cnpj): bool
    {
        if (!preg_match('/^[A-Z0-9]{12}\d{2}$/', $cnpj) || preg_match('/^(.)\1{13}$/', $cnpj)) {
            return false;
        }

        $pesosPorPosicao = [
            12 => [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
            13 => [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        ];

        foreach ($pesosPorPosicao as $posicao => $pesos) {
            $soma = 0;

            foreach ($pesos as $indice => $peso) {
                $soma += (ord($cnpj[$indice]) - 48) * $peso;
            }

            $resto = $soma % 11;

            if ((int) $cnpj[$posicao] !== ($resto < 2 ? 0 : 11 - $resto)) {
                return false;
            }
        }

        return true;
    }

    /** A extensão OpenSSL do PHP não expõe "otherName"; por isso a estrutura DER é percorrida aqui. */
    private function otherName(string $der, string $oid): ?string
    {
        $tbsCertificate = $this->elementos($this->elementos($der)[0]['valor'] ?? '')[0]['valor'] ?? '';

        foreach ($this->elementos($tbsCertificate) as $campo) {
            if ($campo['tag'] !== self::TAG_CONTEXTO_3) {
                continue;
            }

            foreach ($this->elementos($this->elementos($campo['valor'])[0]['valor'] ?? '') as $extensao) {
                $partes = $this->elementos($extensao['valor']);

                if (!$this->ehOid($partes[0] ?? null, self::OID_SUBJECT_ALT_NAME)) {
                    continue;
                }

                foreach ($this->elementos($this->elementos(end($partes)['valor'])[0]['valor'] ?? '') as $nome) {
                    $otherName = $nome['tag'] === self::TAG_CONTEXTO_0 ? $this->elementos($nome['valor']) : [];

                    if ($this->ehOid($otherName[0] ?? null, $oid)) {
                        return $this->elementos($otherName[1]['valor'] ?? '')[0]['valor'] ?? null;
                    }
                }
            }
        }

        return null;
    }

    private function ehOid(?array $elemento, string $oid): bool
    {
        return $elemento !== null && $elemento['tag'] === self::TAG_OID && $elemento['valor'] === $oid;
    }

    /**
     * Divide uma sequência DER em elementos irmãos. Dados malformados encerram a lista.
     *
     * @return array<int, array{tag: int, valor: string}>
     */
    private function elementos(string $der): array
    {
        $elementos = [];
        $posicao = 0;
        $total = strlen($der);

        while ($posicao + 2 <= $total) {
            $tag = ord($der[$posicao]);
            $tamanho = ord($der[$posicao + 1]);
            $posicao += 2;

            if ($tamanho >= 0x80) {
                $bytes = $tamanho & 0x7F;

                if ($bytes === 0 || $bytes > 4 || $posicao + $bytes > $total) {
                    break;
                }

                $tamanho = (int) hexdec(bin2hex(substr($der, $posicao, $bytes)));
                $posicao += $bytes;
            }

            if ($posicao + $tamanho > $total) {
                break;
            }

            $elementos[] = ['tag' => $tag, 'valor' => substr($der, $posicao, $tamanho)];
            $posicao += $tamanho;
        }

        return $elementos;
    }
}
