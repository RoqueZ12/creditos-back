<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creditos', function (Blueprint $table) {

            if (!Schema::hasColumn('creditos', 'plazo_meses'))
                $table->integer('plazo_meses')->nullable()->after('plazo_dias');

            if (!Schema::hasColumn('creditos', 'tasa_interes_moratorio'))
                $table->decimal('tasa_interes_moratorio', 5, 2)->default(0.05)->after('tasa_interes');

            if (!Schema::hasColumn('creditos', 'periodicidad_pago'))
                $table->enum('periodicidad_pago', ['diario', 'semanal', 'quincenal', 'mensual'])->default('mensual')->after('tasa_interes_moratorio');

            if (!Schema::hasColumn('creditos', 'tipo_calculo_interes'))
                $table->enum('tipo_calculo_interes', ['simple', 'compuesto'])->default('simple')->after('periodicidad_pago');

            if (!Schema::hasColumn('creditos', 'sistema_amortizacion'))
                $table->enum('sistema_amortizacion', ['frances', 'aleman', 'americano'])->default('frances')->after('tipo_calculo_interes');

            if (!Schema::hasColumn('creditos', 'dias_gracia'))
                $table->integer('dias_gracia')->default(0)->after('sistema_amortizacion');

            if (!Schema::hasColumn('creditos', 'total_intereses'))
                $table->decimal('total_intereses', 10, 2)->default(0)->after('dias_gracia');

            if (!Schema::hasColumn('creditos', 'total_a_pagar'))
                $table->decimal('total_a_pagar', 10, 2)->default(0)->after('total_intereses');

            if (!Schema::hasColumn('creditos', 'numero_cuotas'))
                $table->integer('numero_cuotas')->default(1)->after('total_a_pagar');

            if (!Schema::hasColumn('creditos', 'plan_pagos_generado'))
                $table->boolean('plan_pagos_generado')->default(false)->after('numero_cuotas');
        });
    }

    public function down(): void
    {
        Schema::table('creditos', function (Blueprint $table) {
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
            foreach ($columns as $col) {
                if (Schema::hasColumn('creditos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
