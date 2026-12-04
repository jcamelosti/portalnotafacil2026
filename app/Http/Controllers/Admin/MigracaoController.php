<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Execução de migrations pelo painel admin (substitui a antiga rota pública GET /executar-migrate).
 *
 * Somente "migrate --force" (aplica pendentes). Rollback/fresh/seed não são expostos
 * por serem destrutivos.
 */
class MigracaoController extends Controller
{
    public function index()
    {
        $migrator = app('migrator');
        $repositorioExiste = $migrator->repositoryExists();

        $arquivos = $migrator->getMigrationFiles(
            array_merge($migrator->paths(), [database_path('migrations')])
        );

        $executadas = $repositorioExiste ? $migrator->getRepository()->getRan() : [];
        $pendentes = array_values(array_diff(array_keys($arquivos), $executadas));

        $ultimas = $repositorioExiste
            ? $migrator->getRepository()->getConnectionResolver()
                ->connection($migrator->getConnection())
                ->table(config('database.migrations'))
                ->orderByDesc('id')
                ->limit(10)
                ->get()
            : collect();

        return view('admin.migracoes.index', [
            'pendentes' => $pendentes,
            'totalArquivos' => count($arquivos),
            'totalExecutadas' => count($executadas),
            'ultimas' => $ultimas,
            'repositorioExiste' => $repositorioExiste,
        ]);
    }

    public function executar()
    {
        // Impede execuções simultâneas (duplo clique / duas abas).
        $lock = Cache::lock('admin:executar-migrate', 600);

        if (!$lock->get()) {
            return redirect()->route('admin.migracoes.index')
                ->with('danger', 'Já existe uma execução de migrations em andamento. Aguarde e tente novamente.');
        }

        $usuario = auth()->user();

        try {
            $codigo = Artisan::call('migrate', ['--force' => true]);
            $saida = trim(Artisan::output());

            Log::info('Admin executou migrations', [
                'user_id' => $usuario->id,
                'email' => $usuario->email,
                'exit_code' => $codigo,
                'saida' => $saida,
            ]);

            return redirect()->route('admin.migracoes.index')
                ->with($codigo === 0 ? 'success' : 'danger', $codigo === 0
                    ? 'Migrations executadas com sucesso.'
                    : "O comando terminou com código {$codigo}.")
                ->with('saida_migrate', $saida !== '' ? $saida : 'Nada a migrar.');
        } catch (\Throwable $e) {
            Log::error('Falha ao executar migrations pelo admin', [
                'user_id' => $usuario->id,
                'exception' => $e,
            ]);

            return redirect()->route('admin.migracoes.index')
                ->with('danger', 'Falha ao executar as migrations. Verifique o log da aplicação.')
                ->with('saida_migrate', trim(Artisan::output()) . "\n" . $e->getMessage());
        } finally {
            $lock->release();
        }
    }
}
