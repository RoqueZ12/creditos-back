<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla de CUOTAS - Plan de Pagos del Crédito
     * 
     * Esta tabla almacena el plan de amortización del crédito.
     * Cada cuota representa un pago programado con su desglose.
     */
    public function up(): void
    {
        Schema::create('cuotas', function (Blueprint $table) {
            $table->id();

            // Relación con el crédito
            $table->foreignId('credito_id')
                ->constrained('creditos')
                ->onDelete('restrict');

            // Identificación de la cuota
            $table->integer('numero_cuota'); // 1, 2, 3, etc.
            $table->date('fecha_vencimiento');

            // Montos PROGRAMADOS (plan original)
            $table->decimal('monto_cuota', 10, 2); // Total de la cuota
            $table->decimal('capital_programado', 10, 2); // Capital de esta cuota
            $table->decimal('interes_programado', 10, 2); // Interés de esta cuota

            // Montos PAGADOS (acumulado de pagos aplicados)
            $table->decimal('capital_pagado', 10, 2)->default(0);
            $table->decimal('interes_pagado', 10, 2)->default(0);
            $table->decimal('mora_pagada', 10, 2)->default(0);

            // Saldos y mora
            $table->decimal('saldo_capital', 10, 2); // Saldo de capital de esta cuota
            $table->integer('dias_mora')->default(0); // Días de atraso
            $table->decimal('interes_moratorio', 10, 2)->default(0); // Mora acumulada

            // Estado de la cuota
            $table->enum('estado', [
                'pendiente',      // No vencida, sin pagar
                'vencida',        // Vencida sin pagar
                'pagada_parcial', // Pagada parcialmente
                'pagada_total'    // Pagada completamente
            ])->default('pendiente');

            // Fecha de pago completo (cuando se paga totalmente)
            $table->date('fecha_pago_completo')->nullable();

            $table->timestampsTz();

            // Índices para optimizar consultas
            $table->index('credito_id');
            $table->index('fecha_vencimiento');
            $table->index('estado');
            $table->index(['credito_id', 'numero_cuota']);

            // Constraint: una cuota única por crédito
            $table->unique(['credito_id', 'numero_cuota']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuotas');
    }
};
