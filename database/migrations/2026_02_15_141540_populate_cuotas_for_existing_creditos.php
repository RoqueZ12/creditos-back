<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

return new class extends Migration
{
    /**
     * SCRIPT DE MIGRACIÓN DE DATOS - ADAPTADO A TU ESTRUCTURA
     * 
     * Usa tus campos:
     * - monto_total (no monto_aprobado)
     * - plazo_dias (no plazo_meses)
     * - fecha_credito (no fecha_aprobacion/fecha_desembolso)
     */
    public function up(): void
    {
        // Obtener todos los créditos que no tienen plan de pagos generado
        $creditos = DB::table('creditos')
            ->where('plan_pagos_generado', false)
            ->whereIn('estado', ['pendiente', 'parcial', 'vencido'])
            ->get();

        foreach ($creditos as $credito) {
            $this->generarCuotasParaCredito($credito);
        }
    }

    private function generarCuotasParaCredito($credito): void
    {
        // Calcular plazo en meses desde plazo_dias
        $plazoMeses = ceil($credito->plazo_dias / 30);

        // Determinar número de cuotas según periodicidad
        $numeroCuotas = $this->calcularNumeroCuotas(
            $plazoMeses,
            $credito->periodicidad_pago ?? 'mensual'
        );

        // Si es pago único, solo 1 cuota
        if ($credito->periodicidad_pago === 'unico') {
            $numeroCuotas = 1;
        }

        // Calcular cuota usando sistema francés (cuota fija)
        $tasaMensual = ($credito->tasa_interes ?? 0) / 100;
        $montoCredito = $credito->monto_total;

        // Fórmula de cuota fija: C = P * [i(1+i)^n] / [(1+i)^n - 1]
        if ($tasaMensual > 0 && $numeroCuotas > 1) {
            $cuotaMensual = $montoCredito * ($tasaMensual * pow(1 + $tasaMensual, $numeroCuotas))
                / (pow(1 + $tasaMensual, $numeroCuotas) - 1);
        } else {
            // Si no hay interés o es pago único, dividir el monto entre las cuotas
            $cuotaMensual = $montoCredito / $numeroCuotas;
        }

        $saldoCapital = $montoCredito;

        // Usar fecha_credito como base
        $fechaBase = Carbon::parse($credito->fecha_credito ?? now());

        // Generar cada cuota
        for ($i = 1; $i <= $numeroCuotas; $i++) {
            // Calcular fecha de vencimiento
            $fechaVencimiento = $this->calcularFechaVencimiento(
                $fechaBase,
                $i,
                $credito->periodicidad_pago ?? 'mensual'
            );

            // Calcular interés de esta cuota
            $interesCuota = $saldoCapital * $tasaMensual;
            $capitalCuota = $cuotaMensual - $interesCuota;

            // Ajustar última cuota para eliminar diferencias de redondeo
            if ($i == $numeroCuotas) {
                $capitalCuota = $saldoCapital;
                $cuotaMensual = $capitalCuota + $interesCuota;
            }

            // Determinar estado inicial de la cuota
            $estado = $this->determinarEstadoCuota($fechaVencimiento, $credito);

            // Calcular mora si está vencida
            $diasMora = 0;
            $interesMoratorio = 0;
            if ($estado === 'vencida') {
                $diasMora = Carbon::parse($fechaVencimiento)->diffInDays(now());
                $diasGracia = $credito->dias_gracia ?? 0;
                if ($diasMora > $diasGracia) {
                    $diasMora -= $diasGracia;
                    $tasaMora = ($credito->tasa_interes_moratorio ?? 2) / 100;
                    $interesMoratorio = $capitalCuota * $tasaMora * ($diasMora / 30);
                }
            }

            // Insertar cuota
            DB::table('cuotas')->insert([
                'credito_id' => $credito->id,
                'numero_cuota' => $i,
                'fecha_vencimiento' => $fechaVencimiento,
                'monto_cuota' => round($cuotaMensual, 2),
                'capital_programado' => round($capitalCuota, 2),
                'interes_programado' => round($interesCuota, 2),
                'capital_pagado' => 0,
                'interes_pagado' => 0,
                'mora_pagada' => 0,
                'saldo_capital' => round($capitalCuota, 2),
                'dias_mora' => $diasMora,
                'interes_moratorio' => round($interesMoratorio, 2),
                'estado' => $estado,
                'fecha_pago_completo' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $saldoCapital -= $capitalCuota;
        }

        // Actualizar crédito como que ya tiene plan generado
        DB::table('creditos')
            ->where('id', $credito->id)
            ->update([
                'numero_cuotas' => $numeroCuotas,
                'total_intereses' => round($cuotaMensual * $numeroCuotas - $montoCredito, 2),
                'total_a_pagar' => round($cuotaMensual * $numeroCuotas, 2),
                'plan_pagos_generado' => true,
                'plazo_meses' => $plazoMeses,
            ]);
    }

    private function calcularNumeroCuotas(int $plazoMeses, string $periodicidad): int
    {
        return match ($periodicidad) {
            'diario' => $plazoMeses * 30,
            'semanal' => $plazoMeses * 4,
            'quincenal' => $plazoMeses * 2,
            'mensual' => $plazoMeses,
            'bimestral' => (int)ceil($plazoMeses / 2),
            'trimestral' => (int)ceil($plazoMeses / 3),
            'unico' => 1,
            default => $plazoMeses,
        };
    }

    private function calcularFechaVencimiento(Carbon $fechaBase, int $numeroCuota, string $periodicidad): string
    {
        $fecha = clone $fechaBase;

        return match ($periodicidad) {
            'diario' => $fecha->addDays($numeroCuota)->toDateString(),
            'semanal' => $fecha->addWeeks($numeroCuota)->toDateString(),
            'quincenal' => $fecha->addDays($numeroCuota * 15)->toDateString(),
            'mensual' => $fecha->addMonths($numeroCuota)->toDateString(),
            'bimestral' => $fecha->addMonths($numeroCuota * 2)->toDateString(),
            'trimestral' => $fecha->addMonths($numeroCuota * 3)->toDateString(),
            'unico' => $fecha->addMonths($numeroCuota)->toDateString(),
            default => $fecha->addMonths($numeroCuota)->toDateString(),
        };
    }

    private function determinarEstadoCuota(string $fechaVencimiento, $credito): string
    {
        $hoy = Carbon::now();
        $vencimiento = Carbon::parse($fechaVencimiento);

        // Si el crédito está pagado, todas las cuotas están pagadas
        if (in_array($credito->estado, ['pagado', 'cancelado'])) {
            return 'pagada_total';
        }

        // Si la fecha de vencimiento ya pasó
        if ($vencimiento->lt($hoy)) {
            return 'vencida';
        }

        return 'pendiente';
    }

    public function down(): void
    {
        // Eliminar todas las cuotas generadas
        DB::table('cuotas')->truncate();

        // Resetear flag en créditos
        DB::table('creditos')->update([
            'plan_pagos_generado' => false,
            'numero_cuotas' => 0,
        ]);
    }
};
