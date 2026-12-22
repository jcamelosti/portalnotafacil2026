<?php

namespace Tests\Feature\Admin;

use App\Models\ClassificacaoTributaria;
use App\Models\Empresa;
use App\Models\EmpresaNbs;
use App\Models\EmpresaTributacao;
use App\Models\IndOpIbsCbs;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * CRUD admin de tributação IBS/CBS (empresas/{empresa}/tributacoes).
 * Usa o banco configurado com DatabaseTransactions: nada é persistido.
 */
class EmpresaTributacaoTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Empresa $empresa;
    private EmpresaNbs $nbs;
    private ClassificacaoTributaria $classificacao;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::where('is_admin', '1')->whereNotNull('email_verified_at')->first();
        $nbs = EmpresaNbs::whereHas('correlacaoTrib')->with('correlacaoTrib')->first();
        $classificacao = ClassificacaoTributaria::whereNotNull('cst_id')->first();

        if (!$admin || !$nbs || !$classificacao) {
            $this->markTestSkipped('Banco sem admin, NBS com correlação ou classificação tributária.');
        }

        $this->admin = $admin;
        $this->nbs = $nbs;
        $this->empresa = Empresa::findOrFail($nbs->empresa_id);
        $this->classificacao = $classificacao;
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'cst_ibs_cbs_id' => $this->classificacao->cst_id,
            'classificacao_tributaria_id' => $this->classificacao->id,
            'empresa_nbs_id' => $this->nbs->id,
            'indicador_operacao_id' => IndOpIbsCbs::value('id'),
            'c_trib_mun' => 'TESTE-01',
            'vigencia_inicio' => '2027-01-01',
            'vigencia_fim' => '2032-12-31',
            'ativo' => '1',
        ], $extra);
    }

    public function test_fluxo_completo_listar_criar_editar_excluir(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.empresas.tributacoes.index', $this->empresa))->assertOk()->assertSee('Tributação IBS/CBS');
        $this->get(route('admin.empresas.tributacoes.create', $this->empresa))->assertOk()->assertSee('Nova tributação IBS/CBS');

        $this->post(route('admin.empresas.tributacoes.store', $this->empresa), $this->payload())->assertRedirect();

        $tributacao = EmpresaTributacao::where('empresa_id', $this->empresa->id)->where('c_trib_mun', 'TESTE-01')->firstOrFail();
        // cTribNac derivado da correlação do NBS
        $this->assertSame($this->nbs->correlacaoTrib->cTribNac, $tributacao->c_trib_nac);
        $this->assertTrue($tributacao->ativo);

        $this->get(route('admin.empresas.tributacoes.edit', [$this->empresa, $tributacao]))->assertOk()->assertSee('Zona de perigo');
        $this->get(route('admin.empresas.tributacoes.index', $this->empresa))->assertOk()->assertSee('TESTE-01');

        // Desmarcar "ativo" (checkbox ausente) inativa
        $this->put(route('admin.empresas.tributacoes.update', [$this->empresa, $tributacao]), $this->payload(['ativo' => null]))
            ->assertRedirect(route('admin.empresas.tributacoes.edit', [$this->empresa, $tributacao]));
        $this->assertFalse($tributacao->fresh()->ativo);

        $this->delete(route('admin.empresas.tributacoes.destroy', [$this->empresa, $tributacao]))
            ->assertRedirect(route('admin.empresas.tributacoes.index', $this->empresa));
        $this->assertNull(EmpresaTributacao::find($tributacao->id));
    }

    public function test_nao_duplica_a_combinacao_usada_pela_emissao(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.empresas.tributacoes.store', $this->empresa), $this->payload());
        $this->post(route('admin.empresas.tributacoes.store', $this->empresa), $this->payload(['vigencia_fim' => '2030-12-31']))
            ->assertSessionHas('danger');

        $this->assertSame(1, EmpresaTributacao::where('empresa_id', $this->empresa->id)->where('c_trib_mun', 'TESTE-01')->count());
    }

    public function test_valida_classificacao_do_cst_nbs_da_empresa_e_vigencia(): void
    {
        $this->actingAs($this->admin);

        $outraClassificacao = ClassificacaoTributaria::where('cst_id', '<>', $this->classificacao->cst_id)->first();
        $nbsOutraEmpresa = EmpresaNbs::where('empresa_id', '<>', $this->empresa->id)->first();

        $erros = ['vigencia_fim'];
        $payload = ['vigencia_inicio' => '2030-01-01', 'vigencia_fim' => '2029-01-01'];
        if ($outraClassificacao) {
            $erros[] = 'classificacao_tributaria_id';
            $payload['classificacao_tributaria_id'] = $outraClassificacao->id;
        }
        if ($nbsOutraEmpresa) {
            $erros[] = 'empresa_nbs_id';
            $payload['empresa_nbs_id'] = $nbsOutraEmpresa->id;
        }

        $this->post(route('admin.empresas.tributacoes.store', $this->empresa), $this->payload($payload))
            ->assertSessionHasErrors($erros);
    }

    public function test_registro_de_outra_empresa_retorna_404(): void
    {
        $this->actingAs($this->admin);

        $tributacao = $this->empresa->empresaTributacoes()->create($this->payload(['c_trib_nac' => null, 'ativo' => true]));
        $outraEmpresa = Empresa::where('id', '<>', $this->empresa->id)->firstOrFail();

        $this->get(route('admin.empresas.tributacoes.edit', [$outraEmpresa, $tributacao]))->assertNotFound();
        $this->delete(route('admin.empresas.tributacoes.destroy', [$outraEmpresa, $tributacao]))->assertNotFound();
        $this->assertNotNull($tributacao->fresh());
    }

    public function test_usuario_nao_admin_nao_acessa(): void
    {
        $usuario = User::where('is_admin', '0')->whereNotNull('email_verified_at')->first();
        if (!$usuario) {
            $this->markTestSkipped('Banco sem usuário não admin.');
        }

        $this->actingAs($usuario);
        $resposta = $this->get(route('admin.empresas.tributacoes.index', $this->empresa));
        $this->assertNotSame(200, $resposta->getStatusCode());
    }
}
