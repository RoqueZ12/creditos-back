<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('garantias', function (Blueprint $table) {
            $table->id();

            // Relación con crédito
            $table->foreignId('credito_id')
                ->constrained('creditos')
                ->onDelete('cascade')
                ->comment('Crédito al que pertenece la garantía');

            // Tipo de garantía
            $table->enum('tipo', ['vehiculo', 'inmueble', 'aval', 'prenda', 'hipoteca', 'otro'])
                ->comment('Tipo de garantía ofrecida');

            // Detalles de la garantía
            $table->text('descripcion')
                ->comment('Descripción detallada de la garantía');

            $table->decimal('valor_estimado', 12, 2)
                ->comment('Valor estimado de la garantía');

            // Documentos relacionados (JSON para flexibilidad)
            $table->json('documentos')->nullable()
                ->comment('Rutas de documentos de respaldo (escrituras, títulos, etc.)');

            // Estado de la garantía
            $table->enum('estado', ['activa', 'liberada', 'ejecutada'])
                ->default('activa')
                ->comment('Estado actual de la garantía');

            // Fechas de control
            $table->date('fecha_tasacion')->nullable()
                ->comment('Fecha de tasación del bien');

            $table->date('fecha_liberacion')->nullable()
                ->comment('Fecha en que se liberó la garantía');

            // Observaciones
            $table->text('observaciones')->nullable();

            $table->timestamps();

            // Índices
            $table->index('credito_id');
            $table->index('tipo');
            $table->index('estado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('garantias');
    }
};
