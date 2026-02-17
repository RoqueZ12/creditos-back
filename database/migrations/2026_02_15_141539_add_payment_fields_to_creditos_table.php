<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Modificación de la tabla CREDITOS
     * 
     * ADAPTADO a tu estructura existente:
     * - Usa 'monto_total' (no 'monto_aprobado')
     * - Usa 'plazo_dias' (no 'plazo_meses')
     * - Usa 'fecha_credito' (no 'fecha_aprobacion')
     */
    public function up(): void
    {
        Schema::table('creditos', function (Blueprint $table) {
            // Tasa de interés MORATORIO (para calcular multas por atraso)
            if (!Schema::hasColumn('creditos', 'tasa_interes_moratorio')) {
                $table->decimal('tasa_interes_moratorio', 5, 2)
                    ->default(2.0)
                    ->after('tasa_interes')
                    ->comment('Tasa de interés por mora (%). Ejemplo: 2.5 = 2.5% mensual');
            }

            // Periodicidad del pago
            if (!Schema::hasColumn('creditos', 'periodicidad_pago')) {
                $table->enum('periodicidad_pago', [
                    'diario',       // Cada día
                    'semanal',      // Cada 7 días
                    'quincenal',    // Cada 15 días
                    'mensual',      // Cada 30 días
                    'bimestral',    // Cada 60 días
                    'trimestral',   // Cada 90 días
                    'unico'         // Pago único al final
                ])->default('mensual')
                    ->after('plazo_dias')
                    ->comment('Frecuencia de pago de las cuotas');
            }

            // Tipo de cálculo de interés
            if (!Schema::hasColumn('creditos', 'tipo_calculo_interes')) {
                $table->enum('tipo_calculo_interes', [
                    'simple',       // Interés simple
                    'compuesto'     // Interés compuesto
                ])->default('simple')
                    ->after('tasa_interes_moratorio')
                    ->comment('Método de cálculo de intereses');
            }

            // Sistema de amortización
            if (!Schema::hasColumn('creditos', 'sistema_amortizacion')) {
                $table->enum('sistema_amortizacion', [
                    'frances',      // Cuota fija (sistema francés)
                    'aleman',       // Capital fijo (sistema alemán)
                    'americano'     // Solo intereses, capital al final
                ])->default('frances')
                    ->after('tipo_calculo_interes')
                    ->comment('Sistema de amortización del crédito');
            }

            // Días de gracia
            if (!Schema::hasColumn('creditos', 'dias_gracia')) {
                $table->integer('dias_gracia')
                    ->default(0)
                    ->after('sistema_amortizacion')
                    ->comment('Días de gracia antes de generar mora');
            }

            // Montos calculados totales
            if (!Schema::hasColumn('creditos', 'total_intereses')) {
                $table->decimal('total_intereses', 10, 2)
                    ->default(0)
                    ->after('monto_total')
                    ->comment('Total de intereses a pagar en todo el crédito');
            }

            if (!Schema::hasColumn('creditos', 'total_a_pagar')) {
                $table->decimal('total_a_pagar', 10, 2)
                    ->default(0)
                    ->after('total_intereses')
                    ->comment('Monto total a pagar (capital + intereses)');
            }

            // Número de cuotas
            if (!Schema::hasColumn('creditos', 'numero_cuotas')) {
                $table->integer('numero_cuotas')
                    ->default(0)
                    ->after('plazo_dias')
                    ->comment('Cantidad total de cuotas del crédito');
            }

            // Indicador si el plan de pagos fue generado
            if (!Schema::hasColumn('creditos', 'plan_pagos_generado')) {
                $table->boolean('plan_pagos_generado')
                    ->default(false)
                    ->after('numero_cuotas')
                    ->comment('Indica si ya se generó el plan de cuotas');
            }

            // NUEVO: Plazo en meses (calculado automáticamente desde plazo_dias)
            // Esto es útil para el cálculo de cuotas mensuales
            if (!Schema::hasColumn('creditos', 'plazo_meses')) {
                $table->integer('plazo_meses')
                    ->default(0)
                    ->after('plazo_dias')
                    ->comment('Plazo en meses (calculado desde plazo_dias)');
            }
        });

        // Calcular plazo_meses desde plazo_dias para registros existentes
        DB::statement('UPDATE creditos SET plazo_meses = CEIL(plazo_dias / 30.0) WHERE plazo_meses = 0');
    }

    public function down(): void
    {
        Schema::table('creditos', function (Blueprint $table) {
            $columns = [
                'tasa_interes_moratorio',
                'periodicidad_pago',
                'tipo_calculo_interes',
                'sistema_amortizacion',
                'dias_gracia',
                'total_intereses',
                'total_a_pagar',
                'numero_cuotas',
                'plan_pagos_generado',
                'plazo_meses'
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('creditos', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
