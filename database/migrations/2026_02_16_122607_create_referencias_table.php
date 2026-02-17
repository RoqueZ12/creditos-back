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
        Schema::create('referencias', function (Blueprint $table) {
            $table->id();

            // Relación con cliente
            $table->foreignId('cliente_id')
                ->constrained('clientes')
                ->onDelete('cascade')
                ->comment('Cliente al que pertenece la referencia');

            // Tipo de referencia
            $table->enum('tipo', ['personal', 'comercial', 'bancaria', 'laboral'])
                ->comment('Tipo de referencia');

            // Datos de contacto
            $table->string('nombre', 200)
                ->comment('Nombre completo de la referencia');

            $table->string('telefono', 20)
                ->comment('Teléfono de contacto');

            $table->string('email', 150)->nullable()
                ->comment('Email de contacto (opcional)');

            $table->string('empresa', 200)->nullable()
                ->comment('Empresa donde trabaja (si aplica)');

            $table->string('cargo', 150)->nullable()
                ->comment('Cargo que desempeña');

            // Relación con el cliente
            $table->string('relacion', 150)
                ->comment('Relación con el cliente (amigo, familiar, jefe, etc.)');

            $table->integer('tiempo_conocido')->nullable()
                ->comment('Tiempo que conoce al cliente (en años)');

            // Estado de verificación
            $table->boolean('verificada')->default(false)
                ->comment('Indica si la referencia fue verificada');

            $table->date('fecha_verificacion')->nullable()
                ->comment('Fecha en que se verificó la referencia');

            $table->foreignId('verificado_por')->nullable()
                ->constrained('users')
                ->onDelete('set null')
                ->comment('Usuario que verificó la referencia');

            // Resultado de verificación
            $table->enum('resultado_verificacion', ['positiva', 'neutral', 'negativa'])->nullable()
                ->comment('Resultado de la verificación');

            $table->text('observaciones_verificacion')->nullable()
                ->comment('Observaciones de la verificación');

            $table->timestamps();

            // Índices
            $table->index('cliente_id');
            $table->index('tipo');
            $table->index('verificada');
            $table->index('resultado_verificacion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('referencias');
    }
};
