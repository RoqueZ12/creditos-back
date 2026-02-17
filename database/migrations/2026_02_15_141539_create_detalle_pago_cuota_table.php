<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla de DETALLE_PAGO_CUOTA
     * 
     * Registra cómo se distribuyó cada pago entre las cuotas del crédito.
     * Un pago puede aplicarse a múltiples cuotas (por ejemplo, pagar 3 cuotas vencidas).
     * Esta tabla permite trazabilidad exacta de qué cuota recibió qué monto.
     */
    public function up(): void
    {
        Schema::create('detalle_pago_cuota', function (Blueprint $table) {
            $table->id();

            // Relaciones
            $table->foreignId('pago_id')
                ->constrained('pagos')
                ->onDelete('cascade'); // Si se elimina el pago, se elimina el detalle

            $table->foreignId('cuota_id')
                ->constrained('cuotas')
                ->onDelete('restrict');

            // Distribución del monto aplicado a esta cuota
            $table->decimal('monto_aplicado', 10, 2); // Total aplicado a esta cuota
            $table->decimal('monto_a_mora', 10, 2)->default(0); // De ese total, cuánto fue a mora
            $table->decimal('monto_a_interes', 10, 2)->default(0); // Cuánto a interés
            $table->decimal('monto_a_capital', 10, 2)->default(0); // Cuánto a capital

            // Estado de la cuota ANTES de aplicar este pago (para auditoría)
            $table->decimal('saldo_capital_anterior', 10, 2);
            $table->decimal('interes_pendiente_anterior', 10, 2);
            $table->decimal('mora_pendiente_anterior', 10, 2);

            // Estado de la cuota DESPUÉS de aplicar este pago
            $table->decimal('saldo_capital_posterior', 10, 2);
            $table->decimal('interes_pendiente_posterior', 10, 2);
            $table->decimal('mora_pendiente_posterior', 10, 2);

            $table->timestampsTz();

            // Índices
            $table->index('pago_id');
            $table->index('cuota_id');
            $table->index(['pago_id', 'cuota_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_pago_cuota');
    }
};
