<?php

namespace App\Jobs;

use App\Services\CreditoService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class VerificarCreditosVencidos implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(CreditoService $creditoService): void
    {
        try {
            $creditosActualizados = $creditoService->verificarVencimientos();
            
            Log::info("Verificación de créditos vencidos completada", [
                'creditos_actualizados' => $creditosActualizados,
                'fecha' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            Log::error("Error al verificar créditos vencidos: {$e->getMessage()}", [
                'exception' => $e,
            ]);
            
            throw $e;
        }
    }
}
