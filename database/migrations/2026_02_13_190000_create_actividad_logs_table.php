<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actividad_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('modelo_type');
            $table->unsignedBigInteger('modelo_id');
            $table->string('accion', 50);
            $table->json('campos_anteriores')->nullable();
            $table->json('campos_nuevos')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('descripcion')->nullable();
            $table->timestampsTz();

            $table->index(['modelo_type', 'modelo_id']);
            $table->index('user_id');
            $table->index('accion');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actividad_logs');
    }
};
