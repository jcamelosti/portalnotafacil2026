<?php

namespace Tests\Feature;

use App\Jobs\LimparArquivosPemCertificadoJob;
use Hadder\NfseNacional\Common\RestBase;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use NFePHP\Common\Certificate;
use Tests\TestCase;

/**
 * Remoção dos .pem (chave privada sem senha): RestBase apaga os próprios arquivos e
 * o job agendado remove os que sobraram. Só usa pastas temporárias próprias.
 */
class LimpezaArquivosPemTest extends TestCase
{
    protected string $raiz;

    protected $ambienteAnterior;

    protected $caminhoAnterior;

    protected function setUp(): void
    {
        parent::setUp();
        Log::spy();

        $this->raiz = str_replace('\\', '/', sys_get_temp_dir()) . '/pem_test_' . uniqid() . '/';
        mkdir($this->raiz . 'certificados', 0700, true);

        $this->ambienteAnterior = getenv('AMBIENTE_PRODUCAO');
        $this->caminhoAnterior = getenv('CAMINHO_CERTIFICADO_LOCAL');
        putenv('AMBIENTE_PRODUCAO=0');
        putenv('CAMINHO_CERTIFICADO_LOCAL=' . $this->raiz . 'certificados/');
    }

    protected function tearDown(): void
    {
        putenv('AMBIENTE_PRODUCAO' . ($this->ambienteAnterior === false ? '' : '=' . $this->ambienteAnterior));
        putenv('CAMINHO_CERTIFICADO_LOCAL' . ($this->caminhoAnterior === false ? '' : '=' . $this->caminhoAnterior));
        File::deleteDirectory($this->raiz);

        parent::tearDown();
    }

    protected function arquivo(string $relativo, int $idadeMinutos): string
    {
        $caminho = $this->raiz . $relativo;
        File::ensureDirectoryExists(dirname($caminho));
        file_put_contents($caminho, 'x');
        touch($caminho, time() - $idadeMinutos * 60);

        return $caminho;
    }

    protected function restBase(): RestBase
    {
        $certificado = $this->createMock(Certificate::class);
        $certificado->method('isExpired')->willReturn(false);
        $certificado->method('getCnpj')->willReturn('11222333000181');
        $certificado->method('__toString')->willReturn('certificado');
        $certificado->privateKey = $this->createConfiguredMock(\NFePHP\Common\Certificate\PrivateKey::class, ['__toString' => 'privada']);
        $certificado->publicKey = $this->createConfiguredMock(\NFePHP\Common\Certificate\PublicKey::class, ['__toString' => 'publica']);

        $rest = new RestBase($certificado);
        $rest->setTemporaryFolder($this->raiz . 'nfse/11222333000181/');

        return $rest;
    }

    protected function temporarios(): array
    {
        return glob($this->raiz . 'nfse/11222333000181/certs/*.pem') ?: [];
    }

    public function test_job_remove_pem_antigos_e_preserva_recentes_e_pfx()
    {
        $removidos = [
            $this->arquivo('certificados/11222333000181_certKEY.pem', 10),
            $this->arquivo('certificados/11222333000181_pubKEY.pem', 10),
            $this->arquivo('certificados/11222333000181_priKEY.pem', 10),
            $this->arquivo('nfse/11222333000181/certs/abcdefghij.pem', 10),
        ];
        $mantidos = [
            $this->arquivo('certificados/11222333000181.pfx', 10),
            $this->arquivo('certificados/99888777000166_certKEY.pem', 1),
            $this->arquivo('nfse/11222333000181/certs/recente123.pem', 1),
            $this->arquivo('nfse/11222333000181/outro.pem', 10),
        ];

        (new LimparArquivosPemCertificadoJob(5, $this->raiz . 'nfse'))->handle();

        foreach ($removidos as $caminho) {
            $this->assertFileDoesNotExist($caminho);
        }
        foreach ($mantidos as $caminho) {
            $this->assertFileExists($caminho);
        }
    }

    public function test_rest_base_apaga_os_pem_ao_ser_destruido()
    {
        $rest = $this->restBase();
        $rest->saveTemporarilyKeyFiles();
        $this->assertCount(3, $this->temporarios());

        unset($rest);

        $this->assertCount(0, $this->temporarios());
    }

    public function test_rest_base_remove_abandonados_e_preserva_os_de_outro_processo()
    {
        $abandonado = $this->arquivo('nfse/11222333000181/certs/abandonado.pem', 60);
        $emUso = $this->arquivo('nfse/11222333000181/certs/emusooutro.pem', 1);

        $rest = $this->restBase();
        $rest->saveTemporarilyKeyFiles();
        $this->assertFileDoesNotExist($abandonado);
        unset($rest);

        $this->assertFileExists($emUso);
    }

    public function test_rest_base_reutiliza_os_pem_e_regrava_se_forem_removidos()
    {
        $rest = $this->restBase();
        $rest->saveTemporarilyKeyFiles();
        $primeiros = $this->temporarios();

        $rest->saveTemporarilyKeyFiles();
        $this->assertSame($primeiros, $this->temporarios());

        array_map('unlink', $primeiros);
        $rest->saveTemporarilyKeyFiles();
        $this->assertCount(3, $this->temporarios());
    }

    public function test_agendamento_executa_a_limpeza_sem_passar_pela_fila()
    {
        $eventos = collect($this->app->make(Schedule::class)->events())
            ->filter(fn ($evento) => $evento->description === 'certificados:limpar-pem');

        $this->assertCount(1, $eventos);
        $this->assertSame('*/15 * * * *', $eventos->first()->expression);

        // Troca o handler para o teste não limpar as pastas reais
        $executou = false;
        $this->app->bindMethod(LimparArquivosPemCertificadoJob::class . '@handle', function () use (&$executou) {
            $executou = true;
        });

        // Conexão que descarta os jobs: só executa se não passar pela fila
        config(['queue.default' => 'descarte', 'queue.connections.descarte' => ['driver' => 'null']]);
        $eventos->first()->run($this->app);

        $this->assertTrue($executou);
    }
}
