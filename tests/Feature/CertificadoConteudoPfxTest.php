<?php

namespace Tests\Feature;

use App\Models\Certificado;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use JCamelo\NfseNacionalLib\Manager\CertificateManager;
use RuntimeException;
use Tests\TestCase;

/**
 * .pfx no banco (certificados.arquivo_conteudo): leitura com fallback para o disco,
 * gravação conferida, comando certificados:importar-arquivos e CertificateManager.
 */
class CertificadoConteudoPfxTest extends TestCase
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
            'certificados.gravar_arquivo_disco' => true,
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
            $table->text('arquivo_conteudo')->nullable();
            $table->timestamps();
        });

        // Pasta temporária de certificados: nunca usa a pasta real
        $this->pasta = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cert_pfx_test_' . uniqid() . DIRECTORY_SEPARATOR;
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

    protected function inserir(string $arquivo, ?string $conteudo = null, string $senha = 'certa', int $empresaId = 10): int
    {
        return DB::table('certificados')->insertGetId([
            'user_id' => 1,
            'empresa_id' => $empresaId,
            'razao_social' => 'EMPRESA TESTE LTDA',
            'senha' => base64_encode($senha),
            'arquivo' => $arquivo,
            'arquivo_conteudo' => $conteudo,
            'data_validade' => '2030-01-01',
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
    }

    protected function colunaConteudo(int $id): ?string
    {
        return DB::table('certificados')->where('id', $id)->value('arquivo_conteudo');
    }

    /** .pfx real (autoassinado), para os fluxos que abrem o certificado. */
    protected function gerarPfx(string $senha = 'certa'): string
    {
        $config = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
        $opcoes = is_file($config) ? ['config' => $config] : [];
        $chave = @openssl_pkey_new(['private_key_bits' => 2048] + $opcoes);
        if (!$chave) {
            $this->markTestSkipped('OpenSSL sem configuração para gerar chave neste ambiente.');
        }
        $crt = openssl_csr_sign(openssl_csr_new(['commonName' => 'teste'], $chave, $opcoes), null, $chave, 1, $opcoes);
        openssl_pkcs12_export($crt, $pfx, $chave, $senha);

        return $pfx;
    }

    // ---------------------------------------------------------------- leitura

    public function test_le_do_banco_sem_precisar_do_disco()
    {
        $bytes = random_bytes(3000) . "\0\xff";
        $id = $this->inserir('11222333000181.pfx', Certificado::cifrarConteudoPfx($bytes));

        $this->assertFileDoesNotExist($this->pasta . '11222333000181.pfx');
        $this->assertSame($bytes, Certificado::find($id)->conteudoPfx());
    }

    public function test_sem_conteudo_no_banco_le_o_disco_como_antes()
    {
        $bytes = random_bytes(2000);
        file_put_contents($this->pasta . '11222333000181.pfx', $bytes);
        $id = $this->inserir('11222333000181.pfx');

        $this->assertSame($bytes, Certificado::find($id)->conteudoPfx());
    }

    public function test_banco_tem_prioridade_sobre_o_disco()
    {
        file_put_contents($this->pasta . '11222333000181.pfx', 'versao antiga');
        $id = $this->inserir('11222333000181.pfx', Certificado::cifrarConteudoPfx('versao do banco'));

        $this->assertSame('versao do banco', Certificado::find($id)->conteudoPfx());
    }

    public function test_sem_banco_e_sem_disco_lanca_excecao()
    {
        $id = $this->inserir('inexistente.pfx');

        $this->expectException(RuntimeException::class);
        Certificado::find($id)->conteudoPfx();
    }

    public function test_select_parcial_busca_a_coluna_em_vez_de_cair_para_o_disco()
    {
        file_put_contents($this->pasta . '11222333000181.pfx', 'disco');
        $id = $this->inserir('11222333000181.pfx', Certificado::cifrarConteudoPfx('banco'));

        $certificado = Certificado::select(['id', 'arquivo', 'senha'])->find($id);

        $this->assertSame('banco', $certificado->conteudoPfx());
    }

    public function test_tabela_sem_a_coluna_segue_pelo_disco()
    {
        // Código publicado antes da migration
        Schema::drop('certificados');
        Schema::create('certificados', function (Blueprint $table) {
            $table->id();
            $table->text('senha');
            $table->date('data_validade');
            $table->string('razao_social');
            $table->string('arquivo');
            $table->timestamps();
        });
        file_put_contents($this->pasta . '11222333000181.pfx', 'disco');
        $id = DB::table('certificados')->insertGetId([
            'senha' => base64_encode('x'), 'arquivo' => '11222333000181.pfx',
            'razao_social' => 'X', 'data_validade' => '2030-01-01',
        ]);

        $this->assertSame('disco', Certificado::find($id)->conteudoPfx());
    }

    public function test_chave_errada_lanca_excecao_sem_expor_conteudo()
    {
        $id = $this->inserir('a.pfx', Certificado::cifrarConteudoPfx('segredo'));
        config(['certificados.senha_chave' => 'base64:' . base64_encode(Encrypter::generateKey('AES-256-CBC'))]);

        try {
            Certificado::find($id)->conteudoPfx();
            $this->fail('Deveria lançar exceção.');
        } catch (RuntimeException $e) {
            $this->assertStringNotContainsString('segredo', $e->getMessage());
        }
    }

    public function test_conteudo_nao_aparece_em_to_array()
    {
        $id = $this->inserir('a.pfx', Certificado::cifrarConteudoPfx('segredo'));

        $this->assertArrayNotHasKey('arquivo_conteudo', Certificado::find($id)->toArray());
    }

    // --------------------------------------------------------------- gravação

    public function test_sem_chave_e_disco_ligado_grava_so_no_disco_e_alerta()
    {
        config(['certificados.senha_chave' => null]);
        Log::spy();

        $this->assertNull(Certificado::valorParaGravarConteudo('bytes'));
        Log::shouldHaveReceived('critical')->once();
    }

    public function test_sem_chave_e_disco_desligado_lanca_excecao()
    {
        config(['certificados.senha_chave' => null, 'certificados.gravar_arquivo_disco' => false]);

        $this->expectException(RuntimeException::class);
        Certificado::valorParaGravarConteudo('bytes');
    }

    public function test_conferencia_mantem_quando_confere()
    {
        $id = $this->inserir('a.pfx', Certificado::cifrarConteudoPfx('bytes'));
        $certificado = Certificado::find($id);
        $antes = $this->colunaConteudo($id);

        $certificado->garantirConteudoGravado('bytes');

        $this->assertSame($antes, $this->colunaConteudo($id));
    }

    public function test_conferencia_limpa_a_coluna_se_nao_bate_e_disco_ligado()
    {
        Log::spy();
        $id = $this->inserir('a.pfx', Certificado::cifrarConteudoPfx('outro'));

        Certificado::find($id)->garantirConteudoGravado('bytes');

        $this->assertNull($this->colunaConteudo($id));
        Log::shouldHaveReceived('critical')->once();
    }

    public function test_conferencia_lanca_excecao_se_nao_bate_e_disco_desligado()
    {
        config(['certificados.gravar_arquivo_disco' => false]);
        $id = $this->inserir('a.pfx', Certificado::cifrarConteudoPfx('outro'));

        $this->expectException(RuntimeException::class);
        Certificado::find($id)->garantirConteudoGravado('bytes');
    }

    public function test_conferencia_sem_conteudo_e_disco_desligado_lanca_excecao()
    {
        config(['certificados.gravar_arquivo_disco' => false]);
        $id = $this->inserir('a.pfx');

        $this->expectException(RuntimeException::class);
        Certificado::find($id)->garantirConteudoGravado('bytes');
    }

    // ---------------------------------------------------------------- comando

    public function test_importa_sem_perda_e_sem_tocar_nos_arquivos()
    {
        $bytesA = random_bytes(4000);
        $bytesB = random_bytes(9500);
        file_put_contents($this->pasta . 'a.pfx', $bytesA);
        file_put_contents($this->pasta . 'b.pfx', $bytesB);
        $a = $this->inserir('a.pfx');
        $b = $this->inserir('b.pfx');
        $mtime = filemtime($this->pasta . 'a.pfx');

        $this->artisan('certificados:importar-arquivos', ['--force' => true])->assertExitCode(0);

        $this->assertStringStartsWith(Certificado::PREFIXO_SENHA_CIFRADA, $this->colunaConteudo($a));
        $this->assertSame($bytesA, Certificado::find($a)->conteudoPfx());
        $this->assertSame($bytesB, Certificado::find($b)->conteudoPfx());
        $this->assertSame($bytesA, file_get_contents($this->pasta . 'a.pfx'));
        $this->assertSame($mtime, filemtime($this->pasta . 'a.pfx'));
        $this->assertSame('2026-01-01 10:00:00', DB::table('certificados')->where('id', $a)->value('updated_at'));

        // Sem o disco, continua lendo os mesmos bytes
        unlink($this->pasta . 'a.pfx');
        $this->assertSame($bytesA, Certificado::find($a)->conteudoPfx());
    }

    public function test_dry_run_nao_grava()
    {
        file_put_contents($this->pasta . 'a.pfx', 'bytes');
        $id = $this->inserir('a.pfx');

        $this->artisan('certificados:importar-arquivos', ['--dry-run' => true])->assertExitCode(0);

        $this->assertNull($this->colunaConteudo($id));
    }

    public function test_repetir_nao_altera_o_que_ja_foi_importado()
    {
        file_put_contents($this->pasta . 'a.pfx', 'bytes');
        $id = $this->inserir('a.pfx');

        $this->artisan('certificados:importar-arquivos', ['--force' => true]);
        $primeira = $this->colunaConteudo($id);

        // Disco alterado depois: o banco (versão em uso) não é sobrescrito
        file_put_contents($this->pasta . 'a.pfx', 'outro');
        $this->artisan('certificados:importar-arquivos', ['--force' => true])->assertExitCode(0);

        $this->assertSame($primeira, $this->colunaConteudo($id));
    }

    public function test_registro_sem_arquivo_fica_como_esta()
    {
        $id = $this->inserir('inexistente.pfx');

        $this->artisan('certificados:importar-arquivos', ['--force' => true])->assertExitCode(0);

        $this->assertNull($this->colunaConteudo($id));
    }

    public function test_nao_sobrescreve_upload_feito_durante_a_execucao()
    {
        file_put_contents($this->pasta . 'a.pfx', 'antigo');
        $id = $this->inserir('a.pfx');
        $novo = Certificado::cifrarConteudoPfx('upload novo');

        // Simula um upload entre a leitura e a gravação do comando
        Certificado::retrieved(function (Certificado $c) use ($id, $novo) {
            if ($c->id === $id) {
                DB::table('certificados')->where('id', $id)->update(['arquivo_conteudo' => $novo]);
            }
        });

        $this->artisan('certificados:importar-arquivos', ['--force' => true])->assertExitCode(0);

        $this->assertSame($novo, $this->colunaConteudo($id));
    }

    public function test_sem_chave_nao_comeca()
    {
        config(['certificados.senha_chave' => null]);
        file_put_contents($this->pasta . 'a.pfx', 'bytes');
        $id = $this->inserir('a.pfx');

        $this->artisan('certificados:importar-arquivos', ['--force' => true])->assertExitCode(1);

        $this->assertNull($this->colunaConteudo($id));
    }

    public function test_verificar_falha_enquanto_ha_pendentes_e_passa_depois_da_importacao()
    {
        file_put_contents($this->pasta . 'a.pfx', 'bytes');
        $this->inserir('a.pfx');
        $this->inserir('sumiu.pfx'); // sem banco e sem disco: não bloqueia

        $this->artisan('certificados:importar-arquivos', ['--verificar' => true])->assertExitCode(1);

        $this->artisan('certificados:importar-arquivos', ['--force' => true]);

        $this->artisan('certificados:importar-arquivos', ['--verificar' => true])->assertExitCode(0);
    }

    public function test_reverter_devolve_ao_disco_identico_e_limpa_a_coluna()
    {
        $bytes = random_bytes(5000);
        file_put_contents($this->pasta . 'a.pfx', $bytes);
        $id = $this->inserir('a.pfx');
        $this->artisan('certificados:importar-arquivos', ['--force' => true]);

        // Disco removido depois da importação
        unlink($this->pasta . 'a.pfx');

        $this->artisan('certificados:importar-arquivos', ['--reverter' => true, '--force' => true])->assertExitCode(0);

        $this->assertNull($this->colunaConteudo($id));
        $this->assertSame($bytes, file_get_contents($this->pasta . 'a.pfx'));
        $this->assertSame($bytes, Certificado::find($id)->conteudoPfx());
    }

    public function test_reverter_usa_a_versao_do_banco_quando_o_disco_difere()
    {
        file_put_contents($this->pasta . 'a.pfx', 'disco antigo');
        $id = $this->inserir('a.pfx', Certificado::cifrarConteudoPfx('banco atual'));

        $this->artisan('certificados:importar-arquivos', ['--reverter' => true, '--force' => true])->assertExitCode(0);

        $this->assertSame('banco atual', file_get_contents($this->pasta . 'a.pfx'));
        $this->assertNull($this->colunaConteudo($id));
    }

    // ----------------------------------------------------- CertificateManager

    public function test_certificate_manager_funciona_sem_o_pfx_em_disco()
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('cpf_cnpj');
            $table->timestamps();
            $table->softDeletes();
        });
        $empresaId = DB::table('empresas')->insertGetId(['cpf_cnpj' => '11222333000181']);

        $pfx = $this->gerarPfx('certa');
        $this->inserir('11222333000181.pfx', Certificado::cifrarConteudoPfx($pfx), 'certa', $empresaId);
        $this->assertFileDoesNotExist($this->pasta . '11222333000181.pfx');

        $cd = (new CertificateManager())->getCertificate($empresaId);

        $this->assertSame($pfx, $cd['pfx_conteudo']);
        $this->assertSame('11222333000181.pfx', $cd['pfx_nome']);
        $this->assertSame('certa', $cd['password']);
        $this->assertArrayNotHasKey('pfx', $cd);
        // O .pem usado por SOAP/curl continua sendo gerado na pasta
        $this->assertFileExists($cd['cert']);
        $this->assertStringContainsString('PRIVATE KEY', file_get_contents($cd['cert']));
        // E o conteúdo abre na biblioteca usada pelo Ambiente Nacional
        $this->assertNotNull(\NFePHP\Common\Certificate::readPfx($cd['pfx_conteudo'], 'certa'));
    }

    // ------------------------------------------------- pasta segura para .pem

    /** storage/ e public/ temporários: nunca toca nas pastas reais. */
    protected function pastasTemporarias(): array
    {
        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cert_pastas_' . uniqid() . DIRECTORY_SEPARATOR;
        mkdir($base . 'storage', 0777, true);
        mkdir($base . 'public', 0777, true);
        $this->app->useStoragePath($base . 'storage');
        $this->app->instance('path.public', $base . 'public');

        return [$base . 'storage' . DIRECTORY_SEPARATOR . 'certificados' . DIRECTORY_SEPARATOR, $base . 'public' . DIRECTORY_SEPARATOR];
    }

    public function test_pasta_vazia_relativa_ou_em_public_vira_storage_certificados()
    {
        [$padrao, $publica] = $this->pastasTemporarias();

        $this->assertSame($padrao, Certificado::pastaSegura(''));
        $this->assertSame($padrao, Certificado::pastaSegura(null));
        $this->assertSame($padrao, Certificado::pastaSegura('certificados/'));
        $this->assertSame($padrao, Certificado::pastaSegura($publica));
        $this->assertSame($padrao, Certificado::pastaSegura($publica . 'sub' . DIRECTORY_SEPARATOR));
        $this->assertDirectoryExists($padrao);

        // Pasta válida fora de public/ é mantida (com separador no fim)
        $this->assertSame($this->pasta, Certificado::pastaSegura(rtrim($this->pasta, '/\\')));

        putenv('CAMINHO_CERTIFICADO_LOCAL=');
        $this->assertSame($padrao, Certificado::pastaCertificados());
    }

    public function test_load_pfx_com_pasta_vazia_nao_grava_em_public()
    {
        [$padrao, $publica] = $this->pastasTemporarias();
        $anterior = getcwd();
        chdir($publica); // como numa requisição web

        try {
            $oCert = new \NFePHP\Common\Certificado();
            $oCert->pathCerts = '';
            $oCert->cnpj = '11222333000181';
            $oCert->loadPfx($this->gerarPfx('certa'), 'certa');
        } finally {
            chdir($anterior);
        }

        $this->assertSame([], glob($publica . '*.pem'));
        $this->assertFileExists($padrao . '11222333000181_certKEY.pem');
        $this->assertSame($padrao . '11222333000181_certKEY.pem', $oCert->certKeyFile);
    }

    public function test_job_remove_chave_exposta_em_public_e_preserva_outros_arquivos()
    {
        [, $publica] = $this->pastasTemporarias();
        Log::spy();
        file_put_contents($publica . '51424140000128_certKEY.pem', 'chave');
        file_put_contents($publica . '51424140000128_pubKEY.pem', 'pub');
        file_put_contents($publica . 'index.php', '<?php');
        file_put_contents($publica . 'manual_KEY.pem', 'nao segue o padrao');

        // Pasta temporária própria: nunca limpa a pasta real do sistema
        (new \App\Jobs\LimparArquivosPemCertificadoJob(5, $this->pasta . 'nfse'))->handle();

        $this->assertFileDoesNotExist($publica . '51424140000128_certKEY.pem');
        $this->assertFileDoesNotExist($publica . '51424140000128_pubKEY.pem');
        $this->assertFileExists($publica . 'index.php');
        $this->assertFileExists($publica . 'manual_KEY.pem');
        Log::shouldHaveReceived('critical')->twice();
    }
}
