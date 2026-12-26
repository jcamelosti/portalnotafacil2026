<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')->hourly();

        $schedule->command('send-email-alert-licence:cron')->dailyAt('09:00');
          // Executar todo dia às 02:00
        $schedule->command('empresas:excluir-licencas-vencidas --dias=90')
            ->dailyAt('02:00')
            ->withoutOverlapping();

        // Excluir certificados digitais vencidos todo dia às 03:00
        $schedule->command('certificados:excluir-vencidos')
            ->dailyAt('03:00')
            ->withoutOverlapping();

        // Remover os arquivos .pem de certificados (regerados a partir do .pfx sempre que
        // um fluxo precisa deles). Executa no próprio agendador, sem depender do queue:work.
        $schedule->call(function () {
            \App\Jobs\LimparArquivosPemCertificadoJob::dispatchSync();
        })
            ->name('certificados:limpar-pem')
            ->everyFifteenMinutes();

        // Excluir usuários sem empresa após 48h de teste (de hora em hora)
        $schedule->command('usuarios:excluir-sem-empresa --horas=' . \App\Models\User::PERIODO_TESTE_HORAS)
            ->hourly()
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
