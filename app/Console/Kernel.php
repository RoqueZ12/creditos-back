<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Procesar recordatorios diarios a las 8:00 AM
        $schedule->command('recordatorios:procesar')
                 ->dailyAt('08:00')
                 ->timezone('America/Lima');

        // Verificar créditos vencidos cada 6 horas
        $schedule->job(new \App\Jobs\VerificarCreditosVencidos)
                 ->everySixHours();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
