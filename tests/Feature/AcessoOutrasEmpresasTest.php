<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Fatura;
use App\Models\NotaEmitida;
use App\Models\User;
use App\Services\EmissorAmbienteNacionalService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Rotas que recebem ID pela URL ou formulário não podem alcançar dados de empresa alheia. */
class AcessoOutrasEmpresasTest extends TestCase
{
    private User $user;
    private Empresa $propria;
    private Empresa $alheia;

    protected function setUp(): void
    {
        parent::setUp();

        // Banco próprio em memória: nunca usa o banco configurado no .env.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->criarTabelas();

        $this->user = $this->usuario();
        $this->propria = $this->empresa($this->user, '11222333000181');
        $this->alheia = $this->empresa($this->usuario(), '00000000000191');
        $this->actingAs($this->user);
    }

    public function test_fatura_de_outra_empresa_nao_e_exibida_nem_paga(): void
    {
        $id = $this->fatura($this->alheia);

        $this->get(route('faturas.show', $id))->assertNotFound();
        $this->get(route('licenca.gerar-pix', base64_encode($id)))->assertNotFound();
        $this->get(route('licenca.inifite-pay-gerar-pix', base64_encode($id)))->assertNotFound();
    }

    public function test_escopo_de_faturas_inclui_as_do_usuario_e_das_empresas_dele(): void
    {
        $alheia = $this->fatura($this->alheia);
        $propria = $this->fatura($this->propria);
        $daEmpresaDele = $this->fatura($this->propria, $this->alheia->user_id); // empresa transferida para ele

        $this->assertSame([$propria, $daEmpresaDele], Fatura::acessivelPor($this->user)->orderBy('id')->pluck('id')->all());
        $this->assertTrue(Fatura::acessivelPor($this->usuario(['is_admin' => '1']))->whereKey($alheia)->exists());
    }

    public function test_cancelamento_recusa_nota_de_outra_empresa(): void
    {
        $alheia = $this->nota($this->alheia);
        $propria = $this->nota($this->propria);
        $sessao = ['empresa' => $this->propria, 'empresa_selecionada' => $this->propria->id];

        // Nenhuma chamada ao Ambiente Nacional pode ocorrer.
        $this->mock(EmissorAmbienteNacionalService::class)->shouldNotReceive('cancelar');

        $this->withSession($sessao)->get(route('notas.adn-cancelar', $alheia))->assertRedirect(route('nota.index'));
        $this->withSession($sessao)->post(route('notas.adn-cancelar', $alheia), ['motivo' => 1])->assertRedirect(route('nota.index'));
        $this->withSession($sessao)->get(route('notas.adn-cancelar', 999))->assertNotFound();
        $this->withSession($sessao)->get(route('notas.adn-cancelar', $propria))->assertOk()->assertSee('NFS123');
    }

    public function test_certificado_nao_e_gravado_para_empresa_alheia(): void
    {
        $pasta = $this->storageTemporario();

        $this->post(route('empresas-certificados.store'), $this->upload($this->alheia))->assertForbidden();

        $this->assertFileDoesNotExist($pasta . '/00000000000191.pfx');
        $this->assertSame(0, DB::table('certificados')->count());
    }

    /** Sem arquivo (ou upload recusado pelo PHP), a tela ficava em branco: precisa voltar com a mensagem. */
    public function test_cadastro_e_edicao_sem_arquivo_voltam_ao_formulario_com_mensagem(): void
    {
        $this->storageTemporario();
        $dados = ['empresa_id' => $this->propria->id, 'password' => 'senha1', 'password_confirmation' => 'senha1'];

        $this->post(route('empresas-certificados.store'), $dados)
            ->assertRedirect(route('empresas-certificados.create'))
            ->assertSessionHasErrors(['certificado' => 'Selecione o arquivo do certificado.']);
        $this->assertSame(0, DB::table('certificados')->count());

        $proprio = $this->certificado($this->propria);
        $antes = DB::table('certificados')->where('id', $proprio)->first();

        $this->post(route('empresas-certificados.update', $proprio), $dados)
            ->assertRedirect(route('empresas-certificados.edit', $proprio))
            ->assertSessionHasErrors(['certificado' => 'Selecione o arquivo do certificado.']);
        $this->assertEquals($antes, DB::table('certificados')->where('id', $proprio)->first());
    }

    public function test_upload_recusado_por_tamanho_volta_com_mensagem(): void
    {
        $this->storageTemporario();
        $arquivo = tempnam(sys_get_temp_dir(), 'pfx');
        // Como o PHP entrega um upload acima do upload_max_filesize
        $recusado = new UploadedFile($arquivo, 'cert.pfx', null, UPLOAD_ERR_INI_SIZE, true);

        $this->post(route('empresas-certificados.store'), [
            'empresa_id' => $this->propria->id, 'password' => 'senha1', 'password_confirmation' => 'senha1',
            'certificado' => $recusado,
        ])
            ->assertRedirect(route('empresas-certificados.create'))
            ->assertSessionHasErrors(['certificado' => 'Não foi possível receber o arquivo do certificado (ele pode ser grande demais). Tente novamente.']);
        $this->assertSame(0, DB::table('certificados')->count());
        @unlink($arquivo);
    }

    public function test_edicao_de_certificado_alheio_e_recusada(): void
    {
        $pasta = $this->storageTemporario();
        file_put_contents($pasta . '/00000000000191.pfx', 'original');
        $alheio = $this->certificado($this->alheia);

        $this->post(route('empresas-certificados.update', $alheio), $this->upload($this->alheia))
            ->assertRedirect(route('empresas-certificados.index'));

        $this->assertSame('original', file_get_contents($pasta . '/00000000000191.pfx'));
    }

    public function test_edicao_do_proprio_certificado_ignora_empresa_alheia_enviada_no_formulario(): void
    {
        $pasta = $this->storageTemporario();
        file_put_contents($pasta . '/00000000000191.pfx', 'original');
        $proprio = $this->certificado($this->propria);

        // Este teste confere o nome do arquivo em disco: não pode depender do .env local
        config(['certificados.gravar_arquivo_disco' => true]);

        // .pfx válido: só um certificado que abre é gravado (o inválido é recusado antes).
        // Os .pem gerados vão para a pasta temporária, nunca para a real.
        $caminhoAnterior = getenv('CAMINHO_CERTIFICADO_LOCAL');
        $ambienteAnterior = getenv('AMBIENTE_PRODUCAO');
        putenv('AMBIENTE_PRODUCAO=0');
        putenv('CAMINHO_CERTIFICADO_LOCAL=' . $pasta . '/');

        try {
            $pfx = $this->pfxValido('senha1');
            $this->post(route('empresas-certificados.update', $proprio), $this->upload($this->alheia, $pfx));
        } finally {
            putenv('CAMINHO_CERTIFICADO_LOCAL' . ($caminhoAnterior === false ? '' : '=' . $caminhoAnterior));
            putenv('AMBIENTE_PRODUCAO' . ($ambienteAnterior === false ? '' : '=' . $ambienteAnterior));
        }

        $this->assertSame('original', file_get_contents($pasta . '/00000000000191.pfx'));
        $this->assertSame($pfx, file_get_contents($pasta . '/11222333000181.pfx'));
        $this->assertSame('11222333000181.pfx', DB::table('certificados')->where('id', $proprio)->value('arquivo'));
    }

    private function pfxValido(string $senha): string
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

    /** Redireciona storage_path() para a pasta temporária do sistema: o storage real não é tocado. */
    private function storageTemporario(): string
    {
        $base = sys_get_temp_dir() . '/pnf-teste-' . uniqid();
        mkdir($base . '/certificados', 0777, true);
        $this->app->useStoragePath($base);

        return $base . '/certificados';
    }

    private function upload(Empresa $empresa, string $conteudo = 'novo'): array
    {
        return [
            'empresa_id' => $empresa->id, 'password' => 'senha1', 'password_confirmation' => 'senha1',
            'certificado' => UploadedFile::fake()->createWithContent('cert.pfx', $conteudo),
        ];
    }

    private function certificado(Empresa $empresa): int
    {
        return DB::table('certificados')->insertGetId([
            'empresa_id' => $empresa->id, 'user_id' => $empresa->user_id, 'arquivo' => $empresa->cpf_cnpj . '.pfx', 'senha' => 'x',
        ]);
    }

    private function fatura(Empresa $empresa, ?int $userId = null): int
    {
        return DB::table('faturas')->insertGetId([
            'user_id' => $userId ?? $empresa->user_id, 'empresa_id' => $empresa->id, 'fatura_status_id' => 1, 'total' => 10, 'num_doc' => uniqid(),
        ]);
    }

    private function nota(Empresa $empresa): int
    {
        return DB::table((new NotaEmitida())->getTable())->insertGetId([
            'empresa_id' => $empresa->id,
            'tomador_id' => DB::table('tomadores')->insertGetId(['empresa_id' => $empresa->id, 'razao_social' => 'Tomador', 'cpf_cnpj' => '52998224725']),
            'nfse_xml' => '<NFSe xmlns="http://www.sped.fazenda.gov.br/nfse"><infNFSe Id="NFS123"/></NFSe>',
        ]);
    }

    private function usuario(array $extra = []): User
    {
        $user = new User();
        $user->forceFill($extra + [
            'name' => 'Usuario Teste', 'email' => uniqid() . '@example.com', 'password' => 'x', 'email_verified_at' => now(),
            'is_admin' => '0', 'whatsapp' => '5562999998888', 'whatsapp_atualizado_em' => now(),
        ])->save();

        return $user->fresh();
    }

    private function empresa(User $user, string $cnpj): Empresa
    {
        return Empresa::create(['user_id' => $user->id, 'cpf_cnpj' => $cnpj, 'razao_social' => 'Empresa ' . $cnpj])->fresh();
    }

    private function criarTabelas(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email'); $t->string('whatsapp')->nullable();
            $t->timestamp('whatsapp_atualizado_em')->nullable(); $t->timestamp('email_verified_at')->nullable();
            $t->string('password'); $t->text('two_factor_secret')->nullable(); $t->rememberToken();
            $t->text('profile_photo_path')->nullable(); $t->string('is_admin')->default('0');
            $t->string('can_insert_credit')->default('0'); $t->timestamps();
        });
        Schema::create('empresas', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->string('cpf_cnpj'); $t->string('razao_social');
            $t->string('nome_fantasia')->nullable(); $t->string('is_mei')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('empresas_compartilhadas', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('solicitante_user_id'); $t->unsignedBigInteger('proprietario_user_id');
            $t->unsignedBigInteger('empresa_id'); $t->string('autorizado')->default('N'); $t->timestamps();
        });
        Schema::create('clientes', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('faturas', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('empresa_id'); $t->integer('fatura_status_id');
            $t->decimal('total'); $t->string('num_doc'); $t->timestamps();
        });
        Schema::create('certificados', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('empresa_id'); $t->string('razao_social')->nullable();
            $t->string('arquivo'); $t->text('arquivo_conteudo')->nullable(); $t->string('senha'); $t->date('data_validade')->nullable(); $t->timestamps();
        });
        Schema::create('tomadores', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('empresa_id'); $t->string('razao_social'); $t->string('cpf_cnpj'); $t->timestamps(); $t->softDeletes();
        });
        Schema::create((new NotaEmitida())->getTable(), function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('empresa_id'); $t->unsignedBigInteger('tomador_id'); $t->text('nfse_xml')->nullable(); $t->timestamps(); $t->softDeletes();
        });
    }
}
