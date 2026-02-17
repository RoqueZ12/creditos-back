<?php

namespace App\Console\Commands;

use App\Services\RecordatorioService;
use App\Jobs\VerificarCreditosVencidos;
use Illuminate\Console\Command;

class ProcesarRecordatoriosDiarios extends Command
{
    protected $signature = 'recordatorios:procesar';
    protected $description = 'Procesa y envía recordatorios diarios de créditos';

    protected $recordatorioService;

    public function __construct(RecordatorioService $recordatorioService)
    {
        parent::__construct();
        $this->recordatorioService = $recordatorioService;
    }

    public function handle(): int
    {
        $this->info('Iniciando procesamiento de recordatorios...');

        try {
            // 1. Verificar créditos vencidos
            $this->info('Verificando créditos vencidos...');
            VerificarCreditosVencidos::dispatch();
            $this->line('✓ Job de verificación despachado');

            // 2. Crear recordatorios previos (3 días antes)
            $this->info('Creando recordatorios previos...');
            $previos = $this->recordatorioService->crearRecordatoriosPrevios();
            $this->line("✓ {$previos} recordatorios previos creados");

            // 3. Crear recordatorios de vencimiento (hoy)
            $this->info('Creando recordatorios de vencimiento...');
            $vencimiento = $this->recordatorioService->crearRecordatoriosVencimiento();
            $this->line("✓ {$vencimiento} recordatorios de vencimiento creados");

            // 4. Crear recordatorios moratorios (7 días después)
            $this->info('Creando recordatorios moratorios...');
            $moratorios = $this->recordatorioService->crearRecordatoriosMoratorios();
            $this->line("✓ {$moratorios} recordatorios moratorios creados");

            // 5. Enviar recordatorios pendientes
            $this->info('Enviando recordatorios pendientes...');
            $enviados = $this->recordatorioService->enviarRecordatoriosPendientes();
            $this->line("✓ {$enviados} recordatorios despachados para envío");

            $total = $previos + $vencimiento + $moratorios;
            $this->info("Procesamiento completado. Total: {$total} recordatorios creados");

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Error al procesar recordatorios: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
