<?php

namespace Tests\Feature;

use App\Models\Certificado;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Gravação da senha do A1 (passo 1c da proteção do certificado):
 * valorParaGravarSenha() e garantirSenhaGravada().
 */
class CertificadoSenhaGravacaoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Banco próprio em memória: nunca usa o banco configurado no .env.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'certificados.senha_chave' => $this->novaChave(),
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());

        Schema::create('certificados', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->text('senha');
            $table->date('data_validade');
            $table->string('razao_social');
            $table->string('arquivo');
            $table->timestamps();
        });
    }

    protected function novaChave(): string
    {
        return 'base64:' . base64_encode(Encrypter::generateKey('AES-256-CBC'));
    }

    protected function criar(string $senha): Certificado
    {
        return Certificado::create([
            'user_id' => 1,
            'empresa_id' => 10,
            'razao_social' => 'EMPRESA TESTE LTDA',
            'senha' => Certificado::valorParaGravarSenha($senha),
            'arquivo' => '11222333000181.pfx',
            'data_validade' => '2030-01-01',
        ]);
    }

    protected function valorNoBanco(Certificado $certificado): string
    {
        return DB::table('certificados')->where('id', $certificado->id)->value('senha');
    }

    public function test_grava_criptografado_com_chave_valida()
    {
        $certificado = $this->criar('S3nh@!çã');

        $this->assertStringStartsWith(Certificado::PREFIXO_SENHA_CIFRADA, $this->valorNoBanco($certificado));
        $this->assertSame('S3nh@!çã', $certificado->fresh()->senhaDecifrada());
    }

    public function test_sem_chave_grava_em_base64_e_alerta()
    {
        config(['certificados.senha_chave' => null]);
        Log::spy();

        $certificado = $this->criar('abc123');

        $this->assertSame(base64_encode('abc123'), $this->valorNoBanco($certificado));
        $this->assertSame('abc123', $certificado->fresh()->senhaDecifrada());
        Log::shouldHaveReceived('critical')->once();
    }

    public function test_chave_invalida_grava_em_base64_e_alerta()
    {
        config(['certificados.senha_chave' => 'curta']);
        Log::spy();

        $certificado = $this->criar('abc123');

        $this->assertSame(base64_encode('abc123'), $this->valorNoBanco($certificado));
        Log::shouldHaveReceived('critical')->once();
    }

    public function test_conferencia_mantem_valor_quando_confere()
    {
        $certificado = $this->criar('abc123');
        $antes = $this->valorNoBanco($certificado);
        Log::spy();

        $certificado->garantirSenhaGravada('abc123');

        $this->assertSame($antes, $this->valorNoBanco($certificado));
        Log::shouldNotHaveReceived('critical');
    }

    public function test_conferencia_regrava_em_base64_se_valor_foi_cortado()
    {
        $certificado = $this->criar(str_repeat('x', 100));

        // Simula o banco cortando o valor (coluna ainda em varchar(255), sem modo strict)
        DB::table('certificados')->where('id', $certificado->id)
            ->update(['senha' => substr($this->valorNoBanco($certificado), 0, 255)]);
        Log::spy();

        $certificado->garantirSenhaGravada(str_repeat('x', 100));

        $this->assertSame(base64_encode(str_repeat('x', 100)), $this->valorNoBanco($certificado));
        $this->assertSame(str_repeat('x', 100), $certificado->fresh()->senhaDecifrada());
        Log::shouldHaveReceived('critical')->once();
    }

    public function test_conferencia_regrava_em_base64_se_senha_nao_bate()
    {
        $certificado = $this->criar('senha-antiga');
        Log::spy();

        $certificado->garantirSenhaGravada('senha-nova');

        $this->assertSame(base64_encode('senha-nova'), $this->valorNoBanco($certificado));
        Log::shouldHaveReceived('critical')->once();
    }

    public function test_atualizacao_troca_formato_antigo_por_criptografado()
    {
        $certificado = Certificado::create([
            'user_id' => 1,
            'empresa_id' => 10,
            'razao_social' => 'EMPRESA TESTE LTDA',
            'senha' => base64_encode('antiga'),
            'arquivo' => '11222333000181.pfx',
            'data_validade' => '2030-01-01',
        ]);

        $certificado->update(['senha' => Certificado::valorParaGravarSenha('nova')]);
        $certificado->garantirSenhaGravada('nova');

        $this->assertStringStartsWith(Certificado::PREFIXO_SENHA_CIFRADA, $this->valorNoBanco($certificado));
        $this->assertSame('nova', $certificado->fresh()->senhaDecifrada());
    }

    public function test_alerta_nao_expoe_a_senha()
    {
        config(['certificados.senha_chave' => null]);
        Log::spy();

        $this->criar('SenhaSecreta!');

        Log::shouldHaveReceived('critical')->withArgs(function ($mensagem, $contexto = []) {
            return strpos($mensagem . json_encode($contexto), 'SenhaSecreta') === false;
        });
    }
}
