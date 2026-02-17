<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * MODIFICAR tabla PAGOS existente - Agregar campos nuevos
     * VERSIÓN CORREGIDA: Sin usar Doctrine (compatible con Laravel 11)
     */
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            // Desglose del pago (NUEVOS)
            if (!Schema::hasColumn('pagos', 'monto_total')) {
                $table->decimal('monto_total', 10, 2)
                    ->after('usuario_id')
                    ->nullable()
                    ->comment('Copia del monto original para referencia');
            }

            if (!Schema::hasColumn('pagos', 'monto_a_mora')) {
                $table->decimal('monto_a_mora', 10, 2)
                    ->default(0)
                    ->after('monto')
                    ->comment('Monto aplicado a mora');
            }

            if (!Schema::hasColumn('pagos', 'monto_a_interes')) {
                $table->decimal('monto_a_interes', 10, 2)
                    ->default(0)
                    ->after('monto_a_mora')
                    ->comment('Monto aplicado a intereses');
            }

            if (!Schema::hasColumn('pagos', 'monto_a_capital')) {
                $table->decimal('monto_a_capital', 10, 2)
                    ->default(0)
                    ->after('monto_a_interes')
                    ->comment('Monto aplicado a capital');
            }

            // Control de estado (NUEVOS)
            if (!Schema::hasColumn('pagos', 'estado')) {
                $table->enum('estado', ['aplicado', 'anulado'])
                    ->default('aplicado')
                    ->after('observaciones')
                    ->comment('Estado del pago');
            }

            // Campos de anulación (NUEVOS)
            if (!Schema::hasColumn('pagos', 'usuario_anula_id')) {
                $table->foreignId('usuario_anula_id')
                    ->nullable()
                    ->after('estado')
                    ->constrained('users')
                    ->onDelete('restrict')
                    ->comment('Usuario que anula el pago');
            }

            if (!Schema::hasColumn('pagos', 'fecha_anulacion')) {
                $table->timestamp('fecha_anulacion')
                    ->nullable()
                    ->after('usuario_anula_id')
                    ->comment('Fecha de anulación');
            }

            if (!Schema::hasColumn('pagos', 'motivo_anulacion')) {
                $table->text('motivo_anulacion')
                    ->nullable()
                    ->after('fecha_anulacion')
                    ->comment('Motivo de la anulación');
            }

            // Saldo posterior (NUEVO)
            if (!Schema::hasColumn('pagos', 'saldo_credito_posterior')) {
                $table->decimal('saldo_credito_posterior', 10, 2)
                    ->nullable()
                    ->after('motivo_anulacion')
                    ->comment('Saldo del crédito después del pago');
            }
        });

        // Migrar datos existentes: copiar 'monto' a 'monto_total' y 'monto_a_capital'
        DB::statement('UPDATE pagos SET monto_total = monto WHERE monto_total IS NULL OR monto_total = 0');
        DB::statement('UPDATE pagos SET monto_a_capital = monto WHERE monto_a_capital = 0');

        // Actualizar saldo_credito_posterior con el saldo actual (aproximado)
        $pagos = DB::table('pagos')->whereNull('saldo_credito_posterior')->get();
        foreach ($pagos as $pago) {
            $credito = DB::table('creditos')->find($pago->credito_id);
            if ($credito) {
                DB::table('pagos')
                    ->where('id', $pago->id)
                    ->update(['saldo_credito_posterior' => $credito->saldo_pendiente]);
            }
        }

        // Crear índice de estado (verificar primero si existe)
        try {
            Schema::table('pagos', function (Blueprint $table) {
                $table->index('estado');
            });
        } catch (\Exception $e) {
            // El índice ya existe, continuar
        }
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            // Eliminar foreign key primero
            if (Schema::hasColumn('pagos', 'usuario_anula_id')) {
                $table->dropForeign(['usuario_anula_id']);
            }

            // Eliminar columnas agregadas
            $columns = [
                'saldo_credito_posterior',
                'motivo_anulacion',
                'fecha_anulacion',
                'usuario_anula_id',
                'estado',
                'monto_a_capital',
                'monto_a_interes',
                'monto_a_mora',
                'monto_total',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('pagos', $column)) {
                    $table->dropColumn($column);
                }
            }

            // Eliminar índice
            try {
                $table->dropIndex(['estado']);
            } catch (\Exception $e) {
                // El índice no existe, continuar
            }
        });
    }
};
