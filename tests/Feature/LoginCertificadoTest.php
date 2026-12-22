<?php

namespace Tests\Feature;

use App\Mail\AcessoCertificadoLiberadoMail;
use App\Mail\AvisoLoginCertificadoMail;
use App\Models\AcessoCertificado;
use App\Models\AcessoCertificadoLog;
use App\Models\Empresa;
use App\Models\EmpresaCompartilhada;
use App\Models\User;
use App\Services\Empresas\CadastroEmpresaService;
use App\Services\OpenCnpj\OpenCnpjService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Jetstream\Http\Livewire\TwoFactorAuthenticationForm;
use Livewire\Livewire;
use Tests\TestCase;

class LoginCertificadoTest extends TestCase
{
    private const CNPJ = '11222333000181';
    private const HOST = 'https://certificado.example.com';

    private array $receita = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Banco próprio em memória: nunca usa o banco configurado no .env.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'services.certificado_login.url' => self::HOST,
            'services.telegram.token' => null,
        ]);
        DB::purge('sqlite');
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->criarTabelas();

        Mail::fake();
        Notification::fake();
        Bus::fake();

        $this->receita = [
            'cpf_cnpj' => self::CNPJ, 'razao_social' => 'EMPRESA DA JOANA LTDA', 'nome_fantasia' => '', 'email' => '',
            'telefone1' => '62999998888', 'cep' => '74000-000', 'logradouro' => 'RUA 1', 'bairro' => 'CENTRO',
            'complemento' => '', 'numero' => '10', 'municipio' => 'GOIANIA', 'uf' => 'GO',
        ];

        $openCnpj = $this->createMock(OpenCnpjService::class);
        $test = $this;
        $this->app->bind(CadastroEmpresaService::class, function () use ($openCnpj, $test) {
            return new class($openCnpj, $test) extends CadastroEmpresaService {
                private $test;
                public function __construct($openCnpj, $test) { parent::__construct($openCnpj); $this->test = $test; }
                protected function consultarReceita(string $cnpj): array { return $this->test->receita(); }
            };
        });
    }

    public function receita(): array
    {
        return $this->receita;
    }

    public function test_dono_de_uma_unica_empresa_so_entra_direto_depois_de_aderir(): void
    {
        $dono = $this->usuario();
        $this->empresa($dono);

        // Sem adesão, ter o certificado não abre a conta do dono.
        $this->apresentar()->assertRedirect(route('login.certificado.identificar'));
        $this->assertGuest();

        $this->get(route('login.certificado.identificar'))->assertOk();
        $this->post(route('login'), ['email' => $dono->email, 'password' => 'senha-teste'])->assertRedirect(route('login.certificado.vincular'));
        $this->get(route('login.certificado.vincular'))->assertOk();
        $this->post(route('login.certificado.vincular'))->assertRedirect(route('login.certificado.concluir'));
        $this->get(route('login.certificado.concluir'))->assertRedirect('/c');
        Mail::assertQueued(AvisoLoginCertificadoMail::class, fn ($mail) => $mail->vinculo && $mail->hasTo($dono->email));

        $this->sair();
        $this->apresentar()->assertRedirect(route('login.certificado.concluir'));
        $this->assertAuthenticatedAs($dono);
    }

    public function test_dono_de_varias_empresas_nao_e_exposto_e_novo_usuario_recebe_so_a_empresa_do_certificado(): void
    {
        $contador = $this->usuario();
        $empresa = $this->empresa($contador);
        $outra = $this->empresa($contador, '00000000000191');

        $this->apresentar()->assertRedirect(route('login.certificado.identificar'));
        $this->assertGuest();
        $this->get(route('login.certificado.identificar'))->assertOk()->assertSee('Esta empresa já está no portal');

        $this->post(route('login.certificado.criar-usuario'), ['name' => 'Joana Silva', 'email' => 'joana@example.com'])
            ->assertRedirect(route('login.certificado.concluir'));
        $this->get(route('login.certificado.concluir'))->assertRedirect('/c');

        $joana = User::where('email', 'joana@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($joana);
        $this->assertNull($joana->email_verified_at);
        $this->assertSame([$empresa->id], Empresa::acessivelPor($joana->id)->pluck('id')->all());
        $this->assertSame($contador->id, (int) $empresa->fresh()->user_id);
        Notification::assertSentTo($joana, VerifyEmail::class);
        Mail::assertQueued(AcessoCertificadoLiberadoMail::class, fn ($mail) => $mail->hasTo($contador->email));
        $this->assertStringContainsString('11.222.333/0001-81', (string) app(\Illuminate\Mail\Markdown::class)->render('emails.acesso-certificado-liberado', ['empresa' => $empresa, 'usuario' => $joana]));

        // Próximo login: direto.
        $this->post(route('logout')); $this->app['auth']->forgetGuards(); $this->app['auth']->shouldUse('web');
        $this->apresentar()->assertRedirect(route('login.certificado.concluir'));
        $this->assertAuthenticatedAs($joana);

        // Dono bloqueia: o certificado deixa de entrar.
        $this->post(route('logout')); $this->app['auth']->forgetGuards(); $this->app['auth']->shouldUse('web');
        EmpresaCompartilhada::query()->update(['autorizado' => 'N']);
        $this->apresentar()->assertRedirect(route('login.certificado.contestar'))
            ->assertSessionHasErrors(['certificado' => 'O acesso a esta empresa foi bloqueado pelo usuário responsável.']);
        $this->post(route('login.certificado.criar-usuario'), ['name' => 'Joana Silva', 'email' => 'joana2@example.com'])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sem_usuario_e_sem_empresa_cria_os_dois_e_leva_ao_cadastro_da_empresa(): void
    {
        $this->apresentar()->assertRedirect(route('login.certificado.identificar'));
        $this->get(route('login.certificado.identificar'))->assertSee('ainda não está no portal');
        $this->post(route('login.certificado.criar-usuario'), ['name' => 'Joana Silva', 'email' => 'joana@example.com']);
        $resposta = $this->get(route('login.certificado.concluir'));

        $joana = User::where('email', 'joana@example.com')->firstOrFail();
        $empresa = Empresa::where('cpf_cnpj', self::CNPJ)->firstOrFail();
        $resposta->assertRedirect(route('empresas.edit', $empresa->id));
        $this->assertSame($joana->id, (int) $empresa->user_id);
        $this->assertSame('5208707', $empresa->cidade_id);
        $this->assertNull($empresa->sigla_provedor);
        $this->assertTrue((bool) $empresa->cadastro_pendente);
        $this->assertSame(now()->addHours(48)->format('Y-m-d'), DB::table('licenses')->value('validate'));
        $this->assertSame(1, DB::table('license_logs')->count());

        // Onboarding existente: e-mail, depois WhatsApp, e volta para a empresa.
        $this->get(route('empresas.edit', $empresa->id))->assertRedirect(route('verification.notice'));
        $joana->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($joana->fresh());
        $this->get(route('empresas.edit', $empresa->id))->assertRedirect(route('meu-cadastro.edit'));
        $this->put(route('meu-cadastro.update'), ['whatsapp' => '(62) 99999-8888'])
            ->assertRedirect(route('empresas.edit', $empresa->id));

        // Completar recalcula dados_cadastrais e encerra a pendência.
        $this->put(route('empresas.update', $empresa->id), ['op_simp_nac' => '3', 'razao_social' => 'X'])->assertRedirect();
        $empresa->refresh();
        $this->assertFalse((bool) $empresa->cadastro_pendente);
        $this->assertSame(1, json_decode($empresa->dados_cadastrais)->optanteSimplesNacional);
    }

    public function test_usuario_existente_vincula_e_a_empresa_e_adicionada_a_conta_dele(): void
    {
        $user = $this->usuario();
        $this->empresa($user, '00000000000191');

        $this->apresentar();
        $this->get(route('login.certificado.identificar'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'senha-teste'])
            ->assertRedirect(route('login.certificado.vincular'));
        $this->get(route('login.certificado.vincular'))->assertOk()->assertSee($user->email);
        $this->assertSame(0, AcessoCertificado::count());
        $this->post(route('login.certificado.vincular'))->assertRedirect(route('login.certificado.concluir'));
        $this->get(route('login.certificado.concluir'))
            ->assertRedirect(route('empresas.edit', Empresa::where('cpf_cnpj', self::CNPJ)->value('id')));

        $this->assertSame(2, $user->empresas()->count());
        $this->assertSame(0, AcessoCertificado::count()); // com outra empresa, o login continua por senha
    }

    public function test_dono_de_varias_empresas_continua_entrando_por_senha(): void
    {
        $dono = $this->usuario();
        $this->empresa($dono);
        $this->empresa($dono, '00000000000191');

        $this->apresentar();
        $this->actingAs($dono)->post(route('login.certificado.vincular'));
        $this->assertSame(0, AcessoCertificado::count());
        $this->assertSame(0, EmpresaCompartilhada::count());

        $this->get(route('login.certificado.vincular'))->assertRedirect('/c')->assertSessionHas('info');
    }

    public function test_consulta_indisponivel_abre_cadastro_manual_preenchido(): void
    {
        $this->receita = [];
        $this->apresentar();
        $this->post(route('login.certificado.criar-usuario'), ['name' => 'Joana Silva', 'email' => 'joana@example.com']);

        $this->get(route('login.certificado.concluir'))->assertRedirect(route('empresas.create'))
            ->assertSessionHas('nova_empresa_prest.cpf_cnpj', self::CNPJ);
        $this->assertSame(0, Empresa::count());
    }

    public function test_conta_com_2fa_passa_pelo_desafio(): void
    {
        $dono = $this->usuario(['two_factor_secret' => encrypt('SEGREDO'), 'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1']))]);
        $this->vinculo($dono, $this->empresa($dono));

        $this->apresentar()->assertRedirect(route('two-factor.login'))->assertSessionHas('login.id', $dono->id);
        $this->assertGuest();
        $this->assertSame(0, AcessoCertificadoLog::where('evento', 'login')->count());

        $this->post('/two-factor-challenge', ['recovery_code' => 'codigo-1'])->assertRedirect(route('login.certificado.concluir'));
        $this->assertAuthenticatedAs($dono);
        $this->assertSame(1, AcessoCertificadoLog::where('evento', 'login')->count());
    }

    public function test_admin_nao_entra_nem_vincula(): void
    {
        $admin = $this->usuario(['is_admin' => '1']);
        $this->empresa($admin);

        $this->apresentar()->assertRedirect(route('login.certificado.identificar'));
        $this->actingAs($admin)->post(route('login.certificado.vincular'))->assertForbidden();
        $this->assertSame(0, AcessoCertificado::count());
    }

    public function test_email_ja_cadastrado_nao_e_assumido(): void
    {
        $user = $this->usuario();
        $this->apresentar();

        $this->post(route('login.certificado.criar-usuario'), ['name' => 'Joana Silva', 'email' => $user->email])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_recusas_do_host_mtls(): void
    {
        $this->empresa($this->usuario());

        $this->apresentar('e-cpf.pem')->assertSessionHasErrors('certificado');
        $this->apresentar('e-cnpj.pem', 'GENEROUS')->assertSessionHasErrors('certificado');

        $url = $this->get(route('login.certificado.iniciar'))->headers->get('Location');
        $retorno = $this->withHeaders(['SSL_CLIENT_VERIFY' => 'SUCCESS', 'SSL_CLIENT_CERT' => rawurlencode($this->pem('e-cnpj.pem'))])->get($url);
        $this->get($retorno->headers->get('Location'))->assertSessionHasErrors('certificado');

        $this->assertGuest();
    }

    public function test_token_de_outra_sessao_e_recusado(): void
    {
        $this->empresa($this->usuario());
        $retorno = $this->validar();
        $this->flushSession();
        $this->get(route('login.certificado.iniciar'));

        $this->get($retorno)->assertSessionHasErrors('certificado');
        $this->assertGuest();
    }

    public function test_login_por_senha_continua_igual_e_recurso_desligado_some(): void
    {
        $user = $this->usuario();
        $this->get(route('login'))->assertSee('Entrar com certificado digital');
        config(['services.certificado_login.url' => null]);
        $this->get(route('login'))->assertOk()->assertDontSee('Entrar com certificado digital');
        $this->get(route('login.certificado.iniciar'))->assertNotFound();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'senha-teste'])->assertRedirect('/c');
        $this->assertAuthenticatedAs($user);
    }

    public function test_cadastro_manual_de_empresa_mantem_o_comportamento(): void
    {
        $user = $this->usuario(['whatsapp' => '5562999998888', 'whatsapp_atualizado_em' => now()]);

        $this->actingAs($user)->post(route('empresas.store'), $this->receita + ['cidade_id' => '5208707', 'op_simp_nac' => '2', 'sigla_provedor' => 'nacional'])
            ->assertRedirect(route('empresas.edit', 1));

        $empresa = Empresa::firstOrFail();
        $this->assertSame('nacional', $empresa->sigla_provedor);
        $this->assertFalse((bool) $empresa->cadastro_pendente);
        $this->assertSame(1, json_decode($empresa->dados_cadastrais)->opcaoMei);
        $this->assertSame(1, DB::table('licenses')->count());
    }

    public function test_edicao_pelo_admin_encerra_a_pendencia(): void
    {
        $this->app->instance(OpenCnpjService::class, $this->createMock(OpenCnpjService::class));
        $empresa = $this->empresa($this->usuario());
        $empresa->forceFill(['cadastro_pendente' => true])->save();

        $this->actingAs($this->usuario(['is_admin' => '1']))
            ->put(route('admin.empresas.update', $empresa->id), ['is_optante_simples_nac' => '1', 'is_mei' => '0'])
            ->assertRedirect();

        $this->assertFalse((bool) $empresa->fresh()->cadastro_pendente);
    }

    public function test_sem_migration_e_com_recurso_desligado_o_portal_funciona_como_antes(): void
    {
        config(['services.certificado_login.url' => null]);
        DB::statement('ALTER TABLE empresas DROP COLUMN cadastro_pendente');
        Schema::drop('acessos_certificado_logs');
        Schema::drop('acessos_certificado');
        $user = $this->usuario();

        $this->actingAs($user)->put(route('meu-cadastro.update'), ['whatsapp' => '(62) 99999-8888'])
            ->assertRedirect(route('dashboard'));
        $this->post(route('empresas.store'), $this->receita + ['cidade_id' => '5208707', 'op_simp_nac' => '1'])
            ->assertRedirect(route('empresas.edit', 1));
        $this->put(route('empresas.update', 1), ['razao_social' => 'NOVO NOME'])
            ->assertRedirect(route('empresas.edit', 1));

        $this->assertSame('NOVO NOME', Empresa::firstOrFail()->razao_social);
    }

    public function test_certificado_vinculado_deixa_de_entrar_quando_o_usuario_alcanca_outra_empresa(): void
    {
        $user = $this->usuario();
        $this->vinculo($user, $this->empresa($user));
        $this->apresentar()->assertRedirect(route('login.certificado.concluir'));
        $this->sair();

        // Compartilhada com ele conta tanto quanto empresa própria.
        $terceira = $this->empresa($this->usuario(), '00000000000191');
        $this->compartilhar($terceira, $user);
        $this->apresentar()->assertRedirect(route('login.certificado.identificar'));
        $this->assertGuest();

        EmpresaCompartilhada::query()->delete();
        $this->empresa($user, '00000000000272');
        $this->apresentar()->assertRedirect(route('login.certificado.identificar'));
        $this->assertGuest();
    }

    public function test_titular_assume_vinculo_que_nao_permite_mais_login_direto(): void
    {
        $contador = $this->usuario();
        $empresa = $this->empresa($contador);
        $this->vinculo($contador, $empresa);
        $outra = $this->empresa($contador, '00000000000191');

        $this->apresentar();
        $this->post(route('login.certificado.criar-usuario'), ['name' => 'Joana Silva', 'email' => 'joana@example.com'])
            ->assertRedirect(route('login.certificado.concluir'));

        $joana = User::where('email', 'joana@example.com')->firstOrFail();
        $this->assertSame($joana->id, (int) AcessoCertificado::where('cnpj', self::CNPJ)->value('user_id'));
        $this->assertFalse(Empresa::acessivelPor($joana->id)->whereKey($outra->id)->exists());
    }

    public function test_cnpj_nao_pode_ser_trocado_pelo_cliente(): void
    {
        $dono = $this->pronto();
        $empresa = $this->empresa($dono, '00000000000191');
        $compartilhado = $this->pronto();
        $this->compartilhar($empresa, $compartilhado);

        foreach ([$compartilhado, $dono] as $user) {
            $this->trocarUsuario($user)->put(route('empresas.update', $empresa->id), ['cpf_cnpj' => self::CNPJ, 'razao_social' => 'NOVA', 'op_simp_nac' => '1'])
                ->assertRedirect(route('empresas.edit', $empresa->id));
            $this->assertSame('00000000000191', $empresa->fresh()->cpf_cnpj);
            $this->assertSame('NOVA', $empresa->fresh()->razao_social);
        }
    }

    public function test_cnpj_duplicado_e_recusado_no_cadastro_e_no_admin(): void
    {
        $this->empresa($this->pronto());
        $user = $this->pronto();
        $this->actingAs($user)->post(route('empresas.store'), $this->receita + ['cidade_id' => '5208707', 'op_simp_nac' => '1'])
            ->assertSessionHas('info');
        $this->assertSame(1, Empresa::count());

        $outra = $this->empresa($user, '00000000000191');
        $this->trocarUsuario($this->usuario(['is_admin' => '1']))
            ->put(route('admin.empresas.update', $outra->id), ['cpf_cnpj' => '11.222.333/0001-81', 'is_optante_simples_nac' => '1', 'is_mei' => '0'])
            ->assertSessionHasErrors('cpf_cnpj');
        $this->assertSame('00000000000191', $outra->fresh()->cpf_cnpj);
    }

    public function test_titular_nao_entra_na_conta_de_quem_cadastrou_o_cnpj_e_pode_contestar(): void
    {
        $this->empresa($this->usuario());

        $this->apresentar()->assertRedirect(route('login.certificado.identificar'));
        $this->assertGuest();
        $this->get(route('login.certificado.identificar'))->assertSee('Contestar titularidade');
        $this->get(route('login.certificado.contestar'))->assertOk();
        $this->post(route('login.certificado.contestar.store'), ['name' => 'Joana Silva', 'email' => 'joana@example.com', 'telefone' => '62999998888'])
            ->assertRedirect(route('login'))->assertSessionHas('status');

        $log = AcessoCertificadoLog::where('evento', 'contestacao')->firstOrFail();
        $this->assertSame('joana@example.com', $log->detalhes['email']);

        // Cada contestação exige apresentar o certificado de novo.
        $this->post(route('login.certificado.contestar.store'), ['name' => 'Joana Silva', 'email' => 'a@example.com', 'telefone' => '1'])
            ->assertSessionHasErrors('certificado');

        $this->actingAs($this->usuario(['is_admin' => '1']))->get(route('admin.acessos-certificado.index'))
            ->assertOk()->assertSee('joana@example.com');
    }

    public function test_bloqueio_ou_pendencia_nao_e_revertido_pelo_vinculo(): void
    {
        $empresa = $this->empresa($this->usuario());
        $user = $this->usuario();
        $this->compartilhar($empresa, $user, 'N');

        $this->apresentar();
        $this->actingAs($user)->post(route('login.certificado.vincular'))->assertSessionHasErrors('certificado');

        $this->assertSame('N', EmpresaCompartilhada::value('autorizado'));
        $this->assertSame(0, AcessoCertificado::count());
    }

    public function test_certificado_pendente_na_sessao_expira_em_cinco_minutos(): void
    {
        $this->apresentar()->assertRedirect(route('login.certificado.identificar'));
        $this->travel(6)->minutes();

        $this->actingAs($this->usuario())->post(route('login.certificado.vincular'))->assertRedirect('/c');
        $this->assertSame(0, AcessoCertificado::count());
    }

    public function test_login_e_auditado_e_avisa_somente_ip_novo(): void
    {
        $user = $this->usuario();
        $this->vinculo($user, $this->empresa($user));

        $this->apresentar();
        $this->sair();
        $this->apresentar();
        $this->sair();

        $this->assertSame(2, AcessoCertificadoLog::where('evento', 'login')->where('user_id', $user->id)->count());
        $this->assertNotNull(AcessoCertificado::first()->ultimo_acesso_em);
        Mail::assertQueued(AvisoLoginCertificadoMail::class, 1);
        $this->assertStringContainsString('11.222.333/0001-81', (string) app(\Illuminate\Mail\Markdown::class)
            ->render('emails.aviso-login-certificado', (new AvisoLoginCertificadoMail($user, self::CNPJ, '10.0.0.1', false))->buildViewData()));

        // Login por senha não gera registro.
        $this->post(route('login'), ['email' => $user->email, 'password' => 'senha-teste']);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(2, AcessoCertificadoLog::count());
    }

    public function test_usuario_e_admin_removem_vinculo(): void
    {
        $user = $this->pronto();
        $empresa = $this->empresa($user);
        $this->empresa($estranho = $this->pronto(), '00000000000191');
        $acesso = $this->vinculo($user, $empresa);

        $this->actingAs($estranho)->delete(route('meu-cadastro.certificados.destroy', $acesso->id))->assertNotFound();
        $this->assertSame(1, AcessoCertificado::count());

        $this->trocarUsuario($user)->get(route('meu-cadastro.edit'))->assertOk()->assertSee('11.222.333/0001-81');
        $this->delete(route('meu-cadastro.certificados.destroy', $acesso->id))->assertSessionHas('success');
        $this->assertSame(0, AcessoCertificado::count());
        $this->sair();
        $this->apresentar()->assertRedirect(route('login.certificado.identificar'));

        $acesso = $this->vinculo($user, $empresa);
        $this->trocarUsuario($this->usuario(['is_admin' => '1']))->delete(route('admin.acessos-certificado.destroy', $acesso->id))->assertRedirect();
        $this->assertSame(0, AcessoCertificado::count());
        $this->assertSame(2, AcessoCertificadoLog::where('evento', 'revogacao')->count());
    }

    public function test_usuario_bloqueado_nao_remove_o_vinculo_para_contornar_o_bloqueio(): void
    {
        $user = $this->pronto();
        $empresa = $this->empresa($this->usuario());
        $this->compartilhar($empresa, $user, 'N');
        $this->empresa($user, '00000000000191');
        $acesso = $this->vinculo($user, $empresa);

        $this->actingAs($user)->delete(route('meu-cadastro.certificados.destroy', $acesso->id))->assertSessionHas('danger');
        $this->assertSame(1, AcessoCertificado::count());
    }

    public function test_troca_de_email_exige_senha_e_nova_verificacao(): void
    {
        $user = $this->usuario();
        $original = $user->email;
        $this->actingAs($user);

        $this->put('/user/profile-information', ['name' => 'X Y', 'email' => 'novo@example.com'])
            ->assertSessionHasErrorsIn('updateProfileInformation', 'current_password');
        $this->assertSame($original, $user->fresh()->email);

        $this->put('/user/profile-information', ['name' => 'Outro Nome', 'email' => $original])->assertSessionHasNoErrors();
        $this->assertSame('Outro Nome', $user->fresh()->name);
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->put('/user/profile-information', ['name' => 'X Y', 'email' => 'novo@example.com', 'current_password' => 'senha-teste'])->assertSessionHasNoErrors();
        $this->assertSame('novo@example.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_2fa_exige_confirmacao_de_senha(): void
    {
        $user = $this->usuario(['two_factor_secret' => encrypt('SEGREDO'), 'two_factor_recovery_codes' => encrypt(json_encode(['codigo-secreto']))]);
        $this->actingAs($user);

        Livewire::test(TwoFactorAuthenticationForm::class)
            ->set('showingRecoveryCodes', true)->assertDontSee('codigo-secreto')
            ->call('disableTwoFactorAuthentication')->assertForbidden();
        $this->assertNotNull($user->fresh()->two_factor_secret);

        Livewire::test(TwoFactorAuthenticationForm::class)
            ->set('confirmablePassword', 'senha-teste')->call('confirmPassword')
            ->call('showRecoveryCodes')->assertSee('codigo-secreto')
            ->call('disableTwoFactorAuthentication');
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    private function sair(): void
    {
        $this->post(route('logout')); $this->app['auth']->forgetGuards(); $this->app['auth']->shouldUse('web');
    }

    /** Sessão nova: AuthenticateSession derruba quem troca de usuário na mesma sessão. */
    private function trocarUsuario(User $user): self
    {
        $this->flushSession();

        return $this->actingAs($user);
    }

    private function pronto(): User
    {
        return $this->usuario(['whatsapp' => '5562999998888', 'whatsapp_atualizado_em' => now()]);
    }

    private function vinculo(User $user, Empresa $empresa): AcessoCertificado
    {
        return AcessoCertificado::create(['user_id' => $user->id, 'cnpj' => $empresa->cpf_cnpj]);
    }

    private function compartilhar(Empresa $empresa, User $user, string $autorizado = 'S'): void
    {
        EmpresaCompartilhada::create([
            'empresa_id' => $empresa->id, 'solicitante_user_id' => $user->id,
            'proprietario_user_id' => $empresa->user_id, 'autorizado' => $autorizado,
        ]);
    }

    private function validar(string $arquivo = 'e-cnpj.pem', string $verify = 'SUCCESS'): string
    {
        $url = $this->get(route('login.certificado.iniciar'))->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith(self::HOST . '/login/certificado/validar?state=', $url);
        $resposta = $this->call('GET', $url, [], [], [], ['SSL_CLIENT_VERIFY' => $verify, 'SSL_CLIENT_CERT' => $this->pem($arquivo)]);
        $resposta->assertCookieMissing(config('session.cookie'));

        return $resposta->assertRedirect()->headers->get('Location');
    }

    private function apresentar(string $arquivo = 'e-cnpj.pem', string $verify = 'SUCCESS')
    {
        return $this->get($this->validar($arquivo, $verify));
    }

    private function pem(string $arquivo): string
    {
        return file_get_contents(base_path('tests/Fixtures/' . $arquivo));
    }

    private function usuario(array $extra = []): User
    {
        $user = new User();
        $user->forceFill($extra + [
            'name' => 'Usuario Teste', 'email' => uniqid() . '@example.com',
            'password' => Hash::make('senha-teste'), 'email_verified_at' => now(), 'is_admin' => '0',
        ])->save();

        return $user->fresh();
    }

    private function empresa(User $user, string $cnpj = self::CNPJ): Empresa
    {
        return Empresa::create([
            'user_id' => $user->id, 'cpf_cnpj' => $cnpj, 'razao_social' => 'Empresa ' . $cnpj,
            'cep' => '1', 'logradouro' => 'R', 'bairro' => 'B', 'cidade_id' => '5208707',
        ]);
    }

    private function criarTabelas(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email'); $t->string('whatsapp')->nullable();
            $t->timestamp('whatsapp_atualizado_em')->nullable(); $t->timestamp('email_verified_at')->nullable();
            $t->string('password'); $t->text('two_factor_secret')->nullable(); $t->text('two_factor_recovery_codes')->nullable();
            $t->rememberToken(); $t->string('current_team_id')->nullable(); $t->text('profile_photo_path')->nullable();
            $t->string('is_admin')->default('0'); $t->string('can_insert_credit')->default('0'); $t->timestamps();
        });
        Schema::create('empresas', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id');
            foreach (['cep', 'logradouro', 'bairro', 'cidade_id', 'cpf_cnpj'] as $c) { $t->string($c); }
            foreach (array_diff((new Empresa())->getFillable(), ['user_id', 'cep', 'logradouro', 'bairro', 'cidade_id', 'cpf_cnpj', 'sigla_provedor']) as $c) { $t->text($c)->nullable(); }
            $t->string('sigla_provedor')->nullable()->default('issnet');
            $t->timestamps(); $t->softDeletes(); $t->unique(['user_id', 'cpf_cnpj']);
        });
        Schema::create('empresas_compartilhadas', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('solicitante_user_id'); $t->unsignedBigInteger('proprietario_user_id');
            $t->unsignedBigInteger('empresa_id'); $t->string('autorizado')->default('N'); $t->timestamps();
        });
        Schema::create('licenses', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('empresa_id')->unique(); $t->date('validate'); $t->timestamps();
        });
        Schema::create('license_logs', function (Blueprint $t) {
            $t->id(); foreach (['license_id', 'empresa_id', 'user_id', 'plano_anterior_id', 'plano_novo_id'] as $c) { $t->unsignedBigInteger($c)->nullable(); }
            $t->date('validate_anterior')->nullable(); $t->date('validate_nova')->nullable(); $t->text('observacao')->nullable(); $t->timestamps();
        });
        Schema::create('clientes', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->timestamps(); $t->softDeletes(); });
        Schema::create('ufs', function (Blueprint $t) { $t->id(); $t->string('sigla'); });
        Schema::create('municipios_ibge', function (Blueprint $t) { $t->id(); $t->string('codigo'); $t->string('municipio'); $t->unsignedBigInteger('uf_id'); });
        DB::table('ufs')->insert(['id' => 9, 'sigla' => 'GO']);
        DB::table('municipios_ibge')->insert(['codigo' => '5208707', 'municipio' => 'GOIANIA', 'uf_id' => 9]);

        require_once database_path('migrations/2026_12_17_100000_create_acessos_certificado_table.php');
        (new \CreateAcessosCertificadoTable())->up();
        require_once database_path('migrations/2026_12_17_110000_create_acessos_certificado_logs_table.php');
        (new \CreateAcessosCertificadoLogsTable())->up();
    }
}
