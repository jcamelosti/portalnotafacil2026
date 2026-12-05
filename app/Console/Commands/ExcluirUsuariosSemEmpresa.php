<?php

namespace App\Console\Commands;

use App\Jobs\ExcluirUsuarioSemEmpresaJob;
use App\Models\User;
use Illuminate\Console\Command;

class ExcluirUsuariosSemEmpresa extends Command
{
    protected $signature = 'usuarios:excluir-sem-empresa
                            {--horas= : Prazo de teste em horas desde o cadastro (padrão: User::PERIODO_TESTE_HORAS)}
                            {--dry-run : Apenas listar os usuários}';

    protected $description = 'Exclui usuários que não cadastraram nem solicitaram compartilhamento de empresa dentro do prazo de teste';

    public function handle(): int
    {
        $horas = $this->option('horas') === null
            ? User::PERIODO_TESTE_HORAS
            : (int) $this->option('horas');

        if ($horas < 1) {
            $this->error('A quantidade de horas deve ser maior que zero.');
            return self::FAILURE;
        }

        $total = 0;

        User::query()
            ->semEmpresaAposPeriodoTeste($horas)
            ->select(['users.id', 'users.email', 'users.created_at'])
            ->chunkById(100, function ($usuarios) use ($horas, &$total) {
                foreach ($usuarios as $usuario) {
                    $total++;

                    if ($this->option('dry-run')) {
                        $this->line("Usuário ID: {$usuario->id} | {$usuario->email} | cadastrado em {$usuario->created_at}");
                        continue;
                    }

                    ExcluirUsuarioSemEmpresaJob::dispatch($usuario->id, $horas);
                }
            }, 'users.id', 'id');

        if ($this->option('dry-run')) {
            $this->warn("Simulação concluída. {$total} usuário(s) encontrado(s).");
            return self::SUCCESS;
        }

        $this->info("Processamento iniciado. {$total} usuário(s) enviado(s) para a fila.");

        return self::SUCCESS;
    }
}
