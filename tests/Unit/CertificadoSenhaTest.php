<?php

namespace Tests\Unit;

use App\Models\Certificado;
use Illuminate\Encryption\Encrypter;
use RuntimeException;
use Tests\TestCase;

/**
 * Leitura da senha do A1 nos dois formatos (passo 1b da proteção do certificado).
 * Não usa banco: o model é só instanciado.
 */
class CertificadoSenhaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['certificados.senha_chave' => $this->novaChave()]);
    }

    protected function novaChave(): string
    {
        return 'base64:' . base64_encode(Encrypter::generateKey('AES-256-CBC'));
    }

    protected function certificado(string $senhaGravada): Certificado
    {
        $certificado = new Certificado(['senha' => $senhaGravada]);
        $certificado->id = 123;

        return $certificado;
    }

    /** @dataProvider senhas */
    public function test_formato_antigo_base64_continua_identico(string $senha)
    {
        $gravada = base64_encode($senha);

        $this->assertSame(base64_decode($gravada), $this->certificado($gravada)->senhaDecifrada());
    }

    public function test_formato_antigo_nao_exige_chave()
    {
        config(['certificados.senha_chave' => null]);

        $this->assertSame('abc123', $this->certificado(base64_encode('abc123'))->senhaDecifrada());
    }

    /** @dataProvider senhas */
    public function test_formato_cifrado_ida_e_volta(string $senha)
    {
        $gravada = Certificado::cifrarSenha($senha);

        $this->assertStringStartsWith(Certificado::PREFIXO_SENHA_CIFRADA, $gravada);
        if ($senha !== '') {
            $this->assertStringNotContainsString(base64_encode($senha), $gravada);
        }
        $this->assertSame($senha, $this->certificado($gravada)->senhaDecifrada());
    }

    public function test_valor_cifrado_cabe_folgado_na_coluna_text()
    {
        $gravada = Certificado::cifrarSenha(str_repeat('x', 100));

        $this->assertGreaterThan(255, strlen($gravada));
        $this->assertLessThan(65535, strlen($gravada));
    }

    public function test_detecta_formato()
    {
        $this->assertFalse($this->certificado(base64_encode('abc'))->senhaEstaCifrada());
        $this->assertTrue($this->certificado(Certificado::cifrarSenha('abc'))->senhaEstaCifrada());
    }

    public function test_chave_errada_gera_erro_claro_sem_expor_a_senha()
    {
        $gravada = Certificado::cifrarSenha('SenhaSecreta!');
        config(['certificados.senha_chave' => $this->novaChave()]);

        try {
            $this->certificado($gravada)->senhaDecifrada();
            $this->fail('Deveria lançar exceção com a chave errada.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('não pôde ser decifrada', $e->getMessage());
            $this->assertStringNotContainsString('SenhaSecreta', $e->getMessage());
        }
    }

    public function test_valor_cifrado_sem_chave_configurada()
    {
        $gravada = Certificado::cifrarSenha('abc');
        config(['certificados.senha_chave' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('não está configurada');

        $this->certificado($gravada)->senhaDecifrada();
    }

    public function test_valor_cifrado_corrompido()
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('não pôde ser decifrada');

        $this->certificado(Certificado::PREFIXO_SENHA_CIFRADA . 'lixo')->senhaDecifrada();
    }

    public function test_chave_com_tamanho_invalido()
    {
        config(['certificados.senha_chave' => 'base64:' . base64_encode('curta')]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('precisa ter 32 bytes');

        Certificado::cifrarSenha('abc');
    }

    public function test_chave_igual_a_app_key_e_recusada()
    {
        config(['certificados.senha_chave' => config('app.key')]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_KEY');

        Certificado::cifrarSenha('abc');
    }

    public function senhas(): array
    {
        return [
            'simples' => ['abc123'],
            'acentos e símbolos' => ['S3nh@!çã#$%'],
            'vazia' => [''],
            'espaços' => [' com espaço '],
            'longa' => [str_repeat('x', 100)],
        ];
    }
}
