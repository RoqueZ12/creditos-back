<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creditos', function (Blueprint $table) {
            $table->id();
            $table->string('numero_credito')->unique();
            $table->foreignId('cliente_id')->constrained('clientes')->onDelete('restrict');
            $table->foreignId('usuario_id')->constrained('users')->onDelete('restrict');
            $table->decimal('monto_total', 10, 2);
            $table->decimal('saldo_pendiente', 10, 2);
            $table->integer('plazo_dias');
            $table->decimal('tasa_interes', 5, 2)->default(0);
            $table->date('fecha_credito');
            $table->date('fecha_vencimiento');

            $table->enum('estado', ['pendiente', 'parcial', 'pagado', 'vencido', 'cancelado'])->default('pendiente');
            $table->text('concepto');
            $table->text('observaciones')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            // Índices
            $table->index('numero_credito');
            $table->index('cliente_id');
            $table->index('estado');
            $table->index('fecha_vencimiento');
            $table->index(['cliente_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creditos');
    }
};
