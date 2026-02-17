<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recordatorios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credito_id')->constrained('creditos')->onDelete('cascade');
            $table->enum('tipo', ['previo', 'vencimiento', 'moratorio']);
            $table->timestampTz('fecha_envio');
            $table->enum('canal', ['email', 'sms', 'sistema'])->default('email');
            $table->boolean('enviado')->default(false);
            $table->timestampTz('fecha_enviado')->nullable();
            $table->text('mensaje')->nullable();
            $table->timestampsTz();
            
            // Índices
            $table->index(['credito_id', 'tipo']);
            $table->index('enviado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recordatorios');
    }
};
