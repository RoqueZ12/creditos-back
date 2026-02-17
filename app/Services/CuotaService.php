<?php

namespace App\Services;

use App\Models\Credito;
use App\Models\Cuota;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CuotaService
{
    /**
     * Generar plan de pagos para un crédito
     */
    public function generarPlanPagos(Credito $credito): array
    {
        // Verificar que no tenga plan generado
        if ($credito->plan_pagos_generado) {
            throw new \Exception('El crédito ya tiene un plan de pagos generado');
        }

        DB::beginTransaction();
        try {
            // Calcular número de cuotas
            $numeroCuotas = $this->calcularNumeroCuotas($credito);

            // Calcular monto de cada cuota
            $cuotas = $this->calcularCuotas($credito, $numeroCuotas);

            // Guardar cuotas en la base de datos
            foreach ($cuotas as $cuota) {
                Cuota::create($cuota);
            }

            // Actualizar crédito
            $credito->update([
                'numero_cuotas' => $numeroCuotas,
                'total_intereses' => array_sum(array_column($cuotas, 'interes_programado')),
                'total_a_pagar' => array_sum(array_column($cuotas, 'monto_cuota')),
                'plan_pagos_generado' => true,
            ]);

            DB::commit();

            return $cuotas;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Calcular número de cuotas según periodicidad
     */
    private function calcularNumeroCuotas(Credito $credito): int
    {
        $plazoMeses = $credito->plazo_meses ?? ceil($credito->plazo_dias / 30);

        return match ($credito->periodicidad_pago) {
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

    /**
     * Calcular todas las cuotas del crédito
     */
    private function calcularCuotas(Credito $credito, int $numeroCuotas): array
    {
        $cuotas = [];
        $saldoCapital = $credito->monto_total;
        $tasaMensual = $credito->tasa_interes / 100;

        // Calcular monto de cuota según sistema de amortización
        $montoCuota = $this->calcularMontoCuota($credito, $numeroCuotas, $tasaMensual);

        $fechaBase = Carbon::parse($credito->fecha_credito);

        for ($i = 1; $i <= $numeroCuotas; $i++) {
            // Calcular fecha de vencimiento
            $fechaVencimiento = $this->calcularFechaVencimiento($fechaBase, $i, $credito->periodicidad_pago);

            // Calcular interés y capital según sistema de amortización
            $cuota = $this->calcularCuotaIndividual(
                $credito,
                $i,
                $saldoCapital,
                $montoCuota,
                $tasaMensual,
                $fechaVencimiento,
                $numeroCuotas
            );

            $cuotas[] = $cuota;
            $saldoCapital -= $cuota['capital_programado'];
        }

        return $cuotas;
    }

    /**
     * Calcular monto de cuota según sistema de amortización
     */
    private function calcularMontoCuota(Credito $credito, int $numeroCuotas, float $tasaMensual): float
    {
        $monto = $credito->monto_total;

        return match ($credito->sistema_amortizacion) {
            'frances' => $this->calcularCuotaFrances($monto, $tasaMensual, $numeroCuotas),
            'aleman' => $monto / $numeroCuotas, // Capital fijo, interés variable
            'americano' => $monto * $tasaMensual, // Solo intereses, capital al final
            default => $this->calcularCuotaFrances($monto, $tasaMensual, $numeroCuotas),
        };
    }

    /**
     * Sistema Francés: Cuota fija
     * Fórmula: C = P * [i(1+i)^n] / [(1+i)^n - 1]
     */
    private function calcularCuotaFrances(float $monto, float $tasa, int $cuotas): float
    {
        if ($tasa == 0) {
            return $monto / $cuotas;
        }

        $factor = pow(1 + $tasa, $cuotas);
        return $monto * ($tasa * $factor) / ($factor - 1);
    }

    /**
     * Calcular una cuota individual
     */
    private function calcularCuotaIndividual(
        Credito $credito,
        int $numeroCuota,
        float $saldoCapital,
        float $montoCuota,
        float $tasaMensual,
        string $fechaVencimiento,
        int $totalCuotas
    ): array {
        $interesCuota = 0;
        $capitalCuota = 0;

        // Calcular según sistema de amortización
        switch ($credito->sistema_amortizacion) {
            case 'frances':
                // Cuota fija: primero interés, luego capital
                $interesCuota = $saldoCapital * $tasaMensual;
                $capitalCuota = $montoCuota - $interesCuota;
                break;

            case 'aleman':
                // Capital fijo: capital constante, interés variable
                $capitalCuota = $credito->monto_total / $totalCuotas;
                $interesCuota = $saldoCapital * $tasaMensual;
                $montoCuota = $capitalCuota + $interesCuota;
                break;

            case 'americano':
                // Solo intereses, capital al final
                if ($numeroCuota < $totalCuotas) {
                    $interesCuota = $credito->monto_total * $tasaMensual;
                    $capitalCuota = 0;
                    $montoCuota = $interesCuota;
                } else {
                    // Última cuota: capital completo + interés
                    $interesCuota = $credito->monto_total * $tasaMensual;
                    $capitalCuota = $credito->monto_total;
                    $montoCuota = $capitalCuota + $interesCuota;
                }
                break;
        }

        // Ajustar última cuota para eliminar diferencias de redondeo
        if ($numeroCuota == $totalCuotas && $credito->sistema_amortizacion !== 'americano') {
            $capitalCuota = $saldoCapital;
            $montoCuota = $capitalCuota + $interesCuota;
        }

        // Determinar estado inicial
        $estado = $this->determinarEstadoInicial($fechaVencimiento, $credito);

        return [
            'credito_id' => $credito->id,
            'numero_cuota' => $numeroCuota,
            'fecha_vencimiento' => $fechaVencimiento,
            'monto_cuota' => round($montoCuota, 2),
            'capital_programado' => round($capitalCuota, 2),
            'interes_programado' => round($interesCuota, 2),
            'capital_pagado' => 0,
            'interes_pagado' => 0,
            'mora_pagada' => 0,
            'saldo_capital' => round($capitalCuota, 2),
            'dias_mora' => 0,
            'interes_moratorio' => 0,
            'estado' => $estado,
            'fecha_pago_completo' => null,
        ];
    }

    /**
     * Calcular fecha de vencimiento de la cuota
     */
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

    /**
     * Determinar estado inicial de la cuota
     */
    private function determinarEstadoInicial(string $fechaVencimiento, Credito $credito): string
    {
        $hoy = Carbon::now();
        $vencimiento = Carbon::parse($fechaVencimiento);

        // Si el crédito está pagado/cancelado
        if (in_array($credito->estado, ['pagado', 'cancelado'])) {
            return 'pagada_total';
        }

        // Si ya está vencida
        if ($vencimiento->lt($hoy)) {
            return 'vencida';
        }

        return 'pendiente';
    }

    /**
     * Recalcular cuotas tras abono extraordinario
     */
    public function recalcularCuotasTrasAbono(Credito $credito, float $montoAbono): void
    {
        // Obtener cuotas pendientes
        $cuotasPendientes = $credito->cuotas()
            ->whereIn('estado', ['pendiente', 'vencida'])
            ->orderBy('numero_cuota')
            ->get();

        if ($cuotasPendientes->isEmpty()) {
            return;
        }

        // Nuevo saldo después del abono
        $nuevoSaldo = $credito->saldo_pendiente - $montoAbono;
        $numeroCuotasPendientes = $cuotasPendientes->count();

        // Recalcular cuotas con el nuevo saldo
        $tasaMensual = $credito->tasa_interes / 100;
        $nuevaMontoCuota = $this->calcularCuotaFrances($nuevoSaldo, $tasaMensual, $numeroCuotasPendientes);

        $saldoRestante = $nuevoSaldo;

        foreach ($cuotasPendientes as $cuota) {
            $interes = $saldoRestante * $tasaMensual;
            $capital = $nuevaMontoCuota - $interes;

            $cuota->update([
                'monto_cuota' => round($nuevaMontoCuota, 2),
                'capital_programado' => round($capital, 2),
                'interes_programado' => round($interes, 2),
                'saldo_capital' => round($capital, 2),
            ]);

            $saldoRestante -= $capital;
        }
    }

    /**
     * Obtener proyección del plan de pagos
     */
    public function obtenerProyeccion(Credito $credito): array
    {
        if (!$credito->plan_pagos_generado) {
            throw new \Exception('El crédito no tiene plan de pagos generado');
        }

        $cuotas = $credito->cuotas()->orderBy('numero_cuota')->get();

        $proyeccion = [
            'resumen' => [
                'monto_credito' => $credito->monto_total,
                'tasa_interes' => $credito->tasa_interes,
                'numero_cuotas' => $credito->numero_cuotas,
                'total_intereses' => $credito->total_intereses,
                'total_a_pagar' => $credito->total_a_pagar,
                'sistema_amortizacion' => $credito->sistema_amortizacion,
            ],
            'cuotas' => $cuotas->map(function ($cuota) {
                return [
                    'numero' => $cuota->numero_cuota,
                    'fecha_vencimiento' => $cuota->fecha_vencimiento->format('Y-m-d'),
                    'monto_cuota' => $cuota->monto_cuota,
                    'capital' => $cuota->capital_programado,
                    'interes' => $cuota->interes_programado,
                    'saldo_capital' => $cuota->saldo_capital,
                    'estado' => $cuota->estado,
                ];
            })->toArray(),
        ];

        return $proyeccion;
    }
}
