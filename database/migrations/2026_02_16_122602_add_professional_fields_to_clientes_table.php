<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('creditos', function (Blueprint $table) {
            // Verificar y agregar campos solo si NO existen

            if (!Schema::hasColumn('creditos', 'plazo_meses')) {
                $table->integer('plazo_meses')->nullable()->after('plazo_dias')
                    ->comment('Plazo en meses (alternativo a días)');
            }

            if (!Schema::hasColumn('creditos', 'tasa_interes_moratorio')) {
                $table->decimal('tasa_interes_moratorio', 5, 2)->default(0.05)->after('tasa_interes')
                    ->comment('Tasa de interés moratorio diaria (%)');
            }

            if (!Schema::hasColumn('creditos', 'periodicidad_pago')) {
                $table->enum('periodicidad_pago', ['diario', 'semanal', 'quincenal', 'mensual'])
                    ->default('mensual')->after('tasa_interes_moratorio')
                    ->comment('Frecuencia de pago de cuotas');
            }

            if (!Schema::hasColumn('creditos', 'tipo_calculo_interes')) {
                $table->enum('tipo_calculo_interes', ['simple', 'compuesto'])
                    ->default('simple')->after('periodicidad_pago')
                    ->comment('Método de cálculo de intereses');
            }

            if (!Schema::hasColumn('creditos', 'sistema_amortizacion')) {
                $table->enum('sistema_amortizacion', ['frances', 'aleman', 'americano'])
                    ->default('frances')->after('tipo_calculo_interes')
                    ->comment('Sistema de amortización del crédito');
            }

            if (!Schema::hasColumn('creditos', 'dias_gracia')) {
                $table->integer('dias_gracia')->default(0)->after('sistema_amortizacion')
                    ->comment('Días de gracia antes del primer pago');
            }

            if (!Schema::hasColumn('creditos', 'total_intereses')) {
                $table->decimal('total_intereses', 10, 2)->default(0)->after('dias_gracia')
                    ->comment('Total de intereses a pagar');
            }

            if (!Schema::hasColumn('creditos', 'total_a_pagar')) {
                $table->decimal('total_a_pagar', 10, 2)->default(0)->after('total_intereses')
                    ->comment('Monto total a pagar (capital + intereses)');
            }

            if (!Schema::hasColumn('creditos', 'numero_cuotas')) {
                $table->integer('numero_cuotas')->default(1)->after('total_a_pagar')
                    ->comment('Número de cuotas del plan de pagos');
            }

            if (!Schema::hasColumn('creditos', 'plan_pagos_generado')) {
                $table->boolean('plan_pagos_generado')->default(false)->after('numero_cuotas')
                    ->comment('Indica si ya se generó el plan de pagos');
            }
        });

        // Agregar índices solo si no existen
        $this->addIndexIfNotExists('creditos', 'periodicidad_pago');
        $this->addIndexIfNotExists('creditos', 'sistema_amortizacion');
        $this->addIndexIfNotExists('creditos', 'plan_pagos_generado');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('creditos', function (Blueprint $table) {
            // Eliminar índices si existen
            $this->dropIndexIfExists('creditos', 'creditos_periodicidad_pago_index');
            $this->dropIndexIfExists('creditos', 'creditos_sistema_amortizacion_index');
            $this->dropIndexIfExists('creditos', 'creditos_plan_pagos_generado_index');

            // Eliminar columnas si existen
            $columns = [
                'plazo_meses',
                'tasa_interes_moratorio',
                'periodicidad_pago',
                'tipo_calculo_interes',
                'sistema_amortizacion',
                'dias_gracia',
                'total_intereses',
                'total_a_pagar',
                'numero_cuotas',
                'plan_pagos_generado'
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('creditos', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    /**
     * Agregar índice solo si no existe
     */
    private function addIndexIfNotExists($table, $column)
    {
        $indexName = $table . '_' . $column . '_index';

        $indexes = DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]);

        if (empty($indexes)) {
            Schema::table($table, function (Blueprint $table) use ($column) {
                $table->index($column);
            });
        }
    }

    /**
     * Eliminar índice solo si existe
     */
    private function dropIndexIfExists($table, $indexName)
    {
        $indexes = DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]);

        if (!empty($indexes)) {
            Schema::table($table, function (Blueprint $table) use ($indexName) {
                $table->dropIndex($indexName);
            });
        }
    }
};
