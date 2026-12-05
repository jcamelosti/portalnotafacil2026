<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Usuarios\ExclusaoUsuarioService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Remove um usuário que terminou o período de teste sem cadastrar empresa
 * e sem solicitar compartilhamento. A elegibilidade é verificada de novo
 * aqui, pois o usuário pode ter cadastrado uma empresa depois do disparo.
 */
class ExcluirUsuarioSemEmpresaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(
        public int $userId,
        public int $horas = User::PERIODO_TESTE_HORAS
    ) {}

    public function handle(ExclusaoUsuarioService $exclusao): void
    {
        DB::transaction(function () use ($exclusao) {
            $user = User::query()
                ->semEmpresaAposPeriodoTeste($this->horas)
                ->where('users.id', $this->userId)
                ->lockForUpdate()
                ->first();

            if (!$user) {
                Log::info('Exclusão de usuário sem empresa cancelada: usuário não encontrado ou não é mais elegível.', [
                    'user_id' => $this->userId,
                ]);
                return;
            }

            $exclusao->excluir($user);

            Log::info('Usuário removido por não cadastrar empresa no período de teste.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'cadastrado_em' => (string) $user->created_at,
                'horas' => $this->horas,
            ]);
        });
    }
}
