<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_cliente')->unique();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('dni', 20)->unique();
            $table->string('telefono', 20);
            $table->string('email')->nullable();
            $table->text('direccion');
            $table->string('ciudad', 100);
            $table->string('departamento', 100)->nullable();
            $table->decimal('limite_credito', 10, 2)->default(0);
            $table->decimal('credito_disponible', 10, 2)->default(0);
            $table->decimal('total_deuda', 10, 2)->default(0);
            $table->enum('estado', ['activo', 'inactivo', 'bloqueado'])->default('activo');
            $table->text('observaciones')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
            
            // Índices para búsquedas frecuentes
            $table->index('dni');
            $table->index('estado');
            $table->index(['nombre', 'apellido']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
