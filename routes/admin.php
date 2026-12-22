<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CertificadoController;
use App\Http\Controllers\Admin\CodTribMunCodTribNacController;
use App\Http\Controllers\Admin\EmpresaAtividadeController;
use App\Http\Controllers\Admin\EmpresaCnaeController;
use App\Http\Controllers\Admin\EmpresasController;
use App\Http\Controllers\Admin\EmpresaTributacaoController;
use App\Http\Controllers\Admin\EndPointController;
use App\Http\Controllers\Admin\AcessoCertificadoController;
use App\Http\Controllers\Admin\FaturaController;
use App\Http\Controllers\Admin\LicencaController;
use App\Http\Controllers\Admin\MigracaoController;
use App\Http\Controllers\Admin\NbsController;
use App\Http\Controllers\Admin\NotaController;
use App\Http\Controllers\Admin\PlanoController;
use App\Http\Controllers\Admin\PlanoVariacaoController;
use App\Http\Controllers\Admin\ProtocoloController;
use App\Http\Controllers\Admin\UsuariosController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group(['middleware' => ['auth:sanctum', 'verified', 'controle.licenca']], function () {
    Route::group(['prefix' => 'a', 'middleware'=>'controle.acesso', 'as'=>'admin.'], function() {
        Route::get('/', function () {
            return redirect()->route('admin.faturas.index');
        });
        Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('autenticar/usuario/{id}', [UsuariosController::class, 'autenticar'])->name('usuarios.autenticar');
        //Route::resource('photos', PhotoController::class);
        Route::resource('empresas', EmpresasController::class);
        Route::get('/remover-dados/empresa/{id}', [EmpresasController::class, 'removerDados'])->name('empresas.remover-dados');
        Route::get('/api-externa/empresas', [EmpresasController::class, 'empresasApiTecnospeed'])->name('empresas.tecnospeed');
        Route::get('/empresas-por-estado', [EmpresasController::class, 'empresasPorEstado'])->name('empresas.por-estado');

        Route::prefix('correlacao/codtribmun-codtribnac/{empresa}')->group(function () {
                Route::get(
                    'listagem',
                    [CodTribMunCodTribNacController::class,'index']
                )->name('codtrimun-codtribnac.index');
                
                Route::get(
                    'criar',
                    [CodTribMunCodTribNacController::class,'create']
                )->name('codtrimun-codtribnac.create');
                
                Route::post(
                    'store',
                    [CodTribMunCodTribNacController::class,'store']
                )->name('codtrimun-codtribnac.store');

                Route::get(
                    '{correlacaoTribMunTribNac}/editar',
                    [CodTribMunCodTribNacController::class,'edit']
                )->name('codtrimun-codtribnac.edit');

                Route::put(
                    '{correlacaoTribMunTribNac}/atualizar',
                    [CodTribMunCodTribNacController::class,'update']
                )->name('codtrimun-codtribnac.update');
            });

            Route::prefix('empresa/nbs/{empresa}')->group(function () {
                Route::get(
                    'listagem',
                    [NbsController::class,'index']
                )->name('empresa-nbs.index');
                
                Route::get(
                    'criar',
                    [NbsController::class,'create']
                )->name('empresa-nbs.create');
                
                Route::post(
                    'store',
                    [NbsController::class,'store']
                )->name('empresa-nbs.store');

                Route::get(
                    '{empresaNbs}/editar',
                    [NbsController::class,'edit']
                )->name('empresa-nbs.edit');

                Route::put(
                    '{empresaNbs}/atualizar',
                    [NbsController::class,'update']
                )->name('empresa-nbs.update');
            });

        // Login com certificado: vínculos, histórico e contestações
        Route::get('acessos-certificado', [AcessoCertificadoController::class, 'index'])->name('acessos-certificado.index');
        Route::delete('acessos-certificado/{acesso}', [AcessoCertificadoController::class, 'destroy'])->name('acessos-certificado.destroy');

        Route::get('usuarios/{usuario}/excluir', [UsuariosController::class, 'confirmarExclusao'])->name('usuarios.excluir');
        Route::resource('usuarios', UsuariosController::class);
        Route::resource('empresa-cnaes', EmpresaCnaeController::class);
        Route::resource('empresa-atividades', EmpresaAtividadeController::class);
        // Tributação IBS/CBS por empresa (a emissão também grava nesta tabela via firstOrCreate)
        Route::resource('empresas.tributacoes', EmpresaTributacaoController::class)
            ->except(['show'])
            ->parameters(['tributacoes' => 'tributacao']);
        // Planos e suas variações (período/valor); a listagem de variações fica na edição do plano
        Route::resource('planos', PlanoController::class)->except(['show']);
        Route::resource('planos.variacoes', PlanoVariacaoController::class)
            ->except(['index', 'show'])
            ->parameters(['variacoes' => 'variacao']);
        // Endpoints de emissão por município; sem exclusão (o registro libera o município no cadastro de empresa)
        Route::resource('endpoints', EndPointController::class)->except(['show', 'destroy']);
        // Rotas específicas de licenças ANTES do resource, para não serem capturadas por licencas/{empresa}
        Route::group(['prefix' => 'licencas', 'as'=>'licencas.'], function () {
            Route::get('/licenca/{id}', [LicencaController::class, 'licenca'])->name('licenca');
            Route::get('renovar/{id}', [LicencaController::class, 'renovar'])->name('renovar');
            Route::get('vencimentos', [LicencaController::class, 'vencimentosLicencas'])->name('vencimentos');
        });
        // Gestão de Licenças: o parâmetro é o ID da EMPRESA (empresas sem licença também podem ser editadas)
        Route::resource('licencas', LicencaController::class)
            ->only(['index', 'edit', 'update'])
            ->parameters(['licencas' => 'empresa']);
        Route::get('certificados', [CertificadoController::class, 'index'])->name('certificados.index');
        Route::patch('faturas/{fatura}/status', [FaturaController::class, 'alterarStatus'])->name('faturas.alterar-status');
        Route::resource('faturas', FaturaController::class);
        Route::resource('notas', NotaController::class);
        Route::get('notas/consultar-url/{nota}', [NotaController::class, 'obterUrlNfse'])->name('notas.consultar-url');     
        Route::resource('protocolos', ProtocoloController::class);    

        Route::get('servico/gerar/{fatura}', [FaturaController::class, 'gerarServico'])->name('faturas.gerar-servico');

        //atualizarRegimeEspecial
        Route::get('atualiza/dados/empresas/{id}', [EmpresasController::class, 'atualizarRegimeEspecial'])->name('empresas.dados-receita');

        // Migrações do banco (substitui a antiga rota pública /executar-migrate)
        Route::get('migracoes', [MigracaoController::class, 'index'])->name('migracoes.index');
        Route::post('migracoes/executar', [MigracaoController::class, 'executar'])->name('migracoes.executar');

        Route::get("erros", [NotaController::class, 'errosUsuarios'])->name('erros-sistema');
        Route::get("validacoes", [NotaController::class, 'validacoes'])->name('validacoes-xml-sistema');
    });
});
