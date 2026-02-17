<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tabla de CONFIGURACION_PAGOS
     * 
     * Almacena configuraciones globales del sistema de pagos.
     * Permite personalizar el comportamiento sin modificar código.
     */
    public function up(): void
    {
        Schema::create('configuracion_pagos', function (Blueprint $table) {
            $table->id();

            // Orden de aplicación de pagos (JSON)
            // Ejemplo: ["mora", "interes", "capital"]
            $table->json('orden_aplicacion_pago')
                ->default(json_encode(['mora', 'interes', 'capital']))
                ->comment('Orden en que se aplican los pagos');

            // Permitir pagos parciales
            $table->boolean('permitir_pagos_parciales')
                ->default(true)
                ->comment('Si se permiten pagos menores a la cuota');

            // Permitir pagos anticipados
            $table->boolean('permitir_pagos_anticipados')
                ->default(true)
                ->comment('Si se permiten pagos antes de la fecha de vencimiento');

            // Permitir pagos extraordinarios (abonos a capital)
            $table->boolean('permitir_abonos_capital')
                ->default(true)
                ->comment('Si se permiten abonos adicionales al capital');

            // Recalcular cuotas tras abono extraordinario
            $table->boolean('recalcular_tras_abono')
                ->default(false)
                ->comment('Si se recalculan las cuotas futuras tras un abono extraordinario');

            // Generar mora automáticamente
            $table->boolean('generar_mora_automatica')
                ->default(true)
                ->comment('Si se calcula la mora automáticamente');

            // Tolerancia de días para considerar pago puntual
            $table->integer('dias_tolerancia_puntualidad')
                ->default(0)
                ->comment('Días después del vencimiento sin generar mora');

            // Formato de número de recibo
            $table->string('formato_numero_recibo')
                ->default('REC-{YEAR}-{SEQUENCE}')
                ->comment('Formato del número de recibo. Variables: {YEAR}, {MONTH}, {SEQUENCE}');

            // Prefijo de número de recibo
            $table->string('prefijo_recibo')
                ->default('REC')
                ->comment('Prefijo para números de recibo');

            // Secuencia actual de recibos
            $table->integer('secuencia_recibo_actual')
                ->default(0)
                ->comment('Último número de secuencia usado');

            // Configuraciones adicionales (JSON)
            $table->json('configuraciones_adicionales')
                ->nullable()
                ->comment('Configuraciones personalizadas en formato JSON');

            $table->timestampsTz();
        });

        // Insertar configuración por defecto
        DB::table('configuracion_pagos')->insert([
            'orden_aplicacion_pago' => json_encode(['mora', 'interes', 'capital']),
            'permitir_pagos_parciales' => true,
            'permitir_pagos_anticipados' => true,
            'permitir_abonos_capital' => true,
            'recalcular_tras_abono' => false,
            'generar_mora_automatica' => true,
            'dias_tolerancia_puntualidad' => 0,
            'formato_numero_recibo' => 'REC-{YEAR}-{SEQUENCE}',
            'prefijo_recibo' => 'REC',
            'secuencia_recibo_actual' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracion_pagos');
    }
};
