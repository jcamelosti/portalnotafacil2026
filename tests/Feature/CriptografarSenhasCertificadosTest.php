<?php

namespace Tests\Feature;

use App\Models\Certificado;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Comando certificados:criptografar-senhas (passo 1d da proteção do certificado A1).
 */
class CriptografarSenhasCertificadosTest extends TestCase
{
    protected string $pasta;

    protected $ambienteAnterior;

    protected $caminhoAnterior;

    protected function setUp(): void
    {
        parent::setUp();

        // Banco próprio em memória: nunca usa o banco configurado no .env.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'certificados.senha_chave' => 'base64:' . base64_encode(Encrypter::generateKey('AES-256-CBC')),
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

        // Pasta temporária de certificados: nunca usa a pasta real
        $this->pasta = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cert_test_' . uniqid() . DIRECTORY_SEPARATOR;
        mkdir($this->pasta);

        $this->ambienteAnterior = getenv('AMBIENTE_PRODUCAO');
        $this->caminhoAnterior = getenv('CAMINHO_CERTIFICADO_LOCAL');
        putenv('AMBIENTE_PRODUCAO=0');
        putenv('CAMINHO_CERTIFICADO_LOCAL=' . $this->pasta);
    }

    protected function tearDown(): void
    {
        putenv('AMBIENTE_PRODUCAO' . ($this->ambienteAnterior === false ? '' : '=' . $this->ambienteAnterior));
        putenv('CAMINHO_CERTIFICADO_LOCAL' . ($this->caminhoAnterior === false ? '' : '=' . $this->caminhoAnterior));

        array_map('unlink', glob($this->pasta . '*') ?: []);
        @rmdir($this->pasta);

        parent::tearDown();
    }

    protected function inserir(string $senhaGravada, string $arquivo = 'inexistente.pfx', string $atualizadoEm = '2026-01-01 10:00:00'): int
    {
        return DB::table('certificados')->insertGetId([
            'user_id' => 1,
            'empresa_id' => 10,
            'razao_social' => 'EMPRESA TESTE LTDA',
            'senha' => $senhaGravada,
            'arquivo' => $arquivo,
            'data_validade' => '2030-01-01',
            'created_at' => $atualizadoEm,
            'updated_at' => $atualizadoEm,
        ]);
    }

    protected function valor(int $id): string
    {
        return DB::table('certificados')->where('id', $id)->value('senha');
    }

    protected function senha(int $id): string
    {
        return Certificado::find($id)->senhaDecifrada();
    }

    public function test_converte_base64_para_criptografado_sem_perda()
    {
        $a = $this->inserir(base64_encode('abc123'));
        $b = $this->inserir(base64_encode('S3nh@!çã'));
        $c = $this->inserir(base64_encode(''));

        $this->artisan('certificados:criptografar-senhas', ['--force' => true])->assertExitCode(0);

        foreach ([$a => 'abc123', $b => 'S3nh@!çã', $c => ''] as $id => $senha) {
            $this->assertStringStartsWith(Certificado::PREFIXO_SENHA_CIFRADA, $this->valor($id));
            $this->assertSame($senha, $this->senha($id));
        }
    }

    public function test_dry_run_nao_grava()
    {
        $id = $this->inserir(base64_encode('abc123'));

        $this->artisan('certificados:criptografar-senhas', ['--dry-run' => true])->assertExitCode(0);

        $this->assertSame(base64_encode('abc123'), $this->valor($id));
    }

    public function test_pode_rodar_de_novo_sem_alterar_o_que_ja_foi_convertido()
    {
        $id = $this->inserir(base64_encode('abc123'));

        $this->artisan('certificados:criptografar-senhas', ['--force' => true]);
        $depoisDaPrimeira = $this->valor($id);

        $this->artisan('certificados:criptografar-senhas', ['--force' => true])->assertExitCode(0);

        $this->assertSame($depoisDaPrimeira, $this->valor($id));
    }

    public function test_reverter_volta_para_base64()
    {
        $id = $this->inserir(base64_encode('abc123'));
        $this->artisan('certificados:criptografar-senhas', ['--force' => true]);

        $this->artisan('certificados:criptografar-senhas', ['--reverter' => true, '--force' => true])->assertExitCode(0);

        $this->assertSame(base64_encode('abc123'), $this->valor($id));
    }

    public function test_sem_chave_nao_converte_nada()
    {
        $id = $this->inserir(base64_encode('abc123'));
        config(['certificados.senha_chave' => null]);

        $this->artisan('certificados:criptografar-senhas', ['--force' => true])->assertExitCode(1);

        $this->assertSame(base64_encode('abc123'), $this->valor($id));
    }

    public function test_sem_confirmacao_nao_converte()
    {
        $id = $this->inserir(base64_encode('abc123'));

        $this->artisan('certificados:criptografar-senhas')
            ->expectsConfirmation('Continuar?', 'no')
            ->assertExitCode(0);

        $this->assertSame(base64_encode('abc123'), $this->valor($id));
    }

    public function test_nao_altera_updated_at()
    {
        $id = $this->inserir(base64_encode('abc123'), 'inexistente.pfx', '2026-01-01 10:00:00');

        $this->artisan('certificados:criptografar-senhas', ['--force' => true]);

        $this->assertSame('2026-01-01 10:00:00', DB::table('certificados')->where('id', $id)->value('updated_at'));
    }

    public function test_registro_cifrado_com_outra_chave_e_falha_e_nao_e_alterado_no_reverter()
    {
        $ok = $this->inserir(base64_encode('abc123'));
        $this->artisan('certificados:criptografar-senhas', ['--force' => true]);

        // Valor cifrado com uma chave diferente: não pode ser decifrado
        $chaveAtual = config('certificados.senha_chave');
        config(['certificados.senha_chave' => 'base64:' . base64_encode(Encrypter::generateKey('AES-256-CBC'))]);
        $estranho = $this->inserir(Certificado::cifrarSenha('outra'));
        config(['certificados.senha_chave' => $chaveAtual]);
        $valorEstranho = $this->valor($estranho);

        $this->artisan('certificados:criptografar-senhas', ['--reverter' => true, '--force' => true])->assertExitCode(1);

        $this->assertSame(base64_encode('abc123'), $this->valor($ok));
        $this->assertSame($valorEstranho, $this->valor($estranho));
    }

    public function test_nao_sobrescreve_senha_trocada_durante_a_execucao()
    {
        $id = $this->inserir(base64_encode('antiga'));
        $novoValorDoUsuario = Certificado::cifrarSenha('nova-do-usuario');

        // Simula o usuário atualizando o certificado logo depois de o comando ler o registro
        Certificado::retrieved(function (Certificado $certificado) use ($id, $novoValorDoUsuario) {
            if ($certificado->id === $id) {
                DB::table('certificados')->where('id', $id)->update(['senha' => $novoValorDoUsuario]);
            }
        });

        $this->artisan('certificados:criptografar-senhas', ['--force' => true])
            ->expectsOutput("Pulados: alterados durante a execução (rodar de novo) — IDs: {$id}")
            ->assertExitCode(0);

        $this->assertSame($novoValorDoUsuario, $this->valor($id));
        $this->assertSame('nova-do-usuario', $this->senha($id));
    }

    public function test_converte_tambem_pfx_que_nao_abre_e_sem_arquivo_e_informa()
    {
        $config = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
        $opcoes = is_file($config) ? ['config' => $config] : [];
        $chave = @openssl_pkey_new(['private_key_bits' => 2048] + $opcoes);
        if (!$chave) {
            $this->markTestSkipped('OpenSSL sem configuração para gerar chave neste ambiente.');
        }
        $crt = openssl_csr_sign(openssl_csr_new(['commonName' => 'teste'], $chave, $opcoes), null, $chave, 1, $opcoes);
        openssl_pkcs12_export($crt, $pfx, $chave, 'certa');
        file_put_contents($this->pasta . 'abre.pfx', $pfx);
        file_put_contents($this->pasta . 'naoabre.pfx', $pfx);

        $abre = $this->inserir(base64_encode('certa'), 'abre.pfx');
        $naoAbre = $this->inserir(base64_encode('errada'), 'naoabre.pfx');
        $semArquivo = $this->inserir(base64_encode('x'), 'sumiu.pfx');

        $this->artisan('certificados:criptografar-senhas', ['--force' => true])
            ->expectsOutput("Informativo: .pfx não abre com a senha (já não funcionava) — IDs: {$naoAbre}")
            ->expectsOutput("Informativo: .pfx ausente no banco e no disco — IDs: {$semArquivo}")
            ->assertExitCode(0);

        foreach ([$abre => 'certa', $naoAbre => 'errada', $semArquivo => 'x'] as $id => $senha) {
            $this->assertStringStartsWith(Certificado::PREFIXO_SENHA_CIFRADA, $this->valor($id));
            $this->assertSame($senha, $this->senha($id));
        }

        // A senha convertida continua abrindo o .pfx real
        $dados = [];
        $this->assertTrue(openssl_pkcs12_read($pfx, $dados, $this->senha($abre)));
    }
}
