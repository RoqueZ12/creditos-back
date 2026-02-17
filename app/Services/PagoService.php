<?php

namespace App\Services;

use App\Models\Credito;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\DetallePagoCuota;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PagoService
{
    /**
     * Obtener cuotas pendientes con mora actualizada
     */
    public function obtenerCuotasPendientes(int $creditoId): array
    {
        $credito = Credito::findOrFail($creditoId);

        // Actualizar mora de todas las cuotas pendientes
        $this->actualizarMoraCuotas($credito);

        // Obtener cuotas pendientes o parciales
        $cuotas = $credito->cuotas()
            ->whereIn('estado', ['pendiente', 'vencida', 'pagada_parcial'])
            ->orderBy('numero_cuota')
            ->get();

        $totalMora = 0;
        $totalInteres = 0;
        $totalCapital = 0;
        $cuotasVencidas = 0;

        $cuotasDetalle = [];

        foreach ($cuotas as $cuota) {
            $moraPendiente = $cuota->interes_moratorio - $cuota->mora_pagada;
            $interesPendiente = $cuota->interes_programado - $cuota->interes_pagado;
            $capitalPendiente = $cuota->saldo_capital;

            if ($cuota->estado === 'vencida') {
                $cuotasVencidas++;
            }

            $totalMora += $moraPendiente;
            $totalInteres += $interesPendiente;
            $totalCapital += $capitalPendiente;

            $cuotasDetalle[] = [
                'id' => $cuota->id,
                'numero_cuota' => $cuota->numero_cuota,
                'fecha_vencimiento' => $cuota->fecha_vencimiento->format('Y-m-d'),
                'monto_cuota' => $cuota->monto_cuota,
                'capital_pendiente' => $capitalPendiente,
                'interes_pendiente' => $interesPendiente,
                'mora_pendiente' => $moraPendiente,
                'total_pendiente' => $capitalPendiente + $interesPendiente + $moraPendiente,
                'dias_mora' => $cuota->dias_mora,
                'estado' => $cuota->estado,
            ];
        }

        // El monto mínimo ya no se calcula aquí - el cajero decide
        $montoMinimo = 0.01; // Mínimo simbólico

        return [
            'cuotas' => $cuotasDetalle,
            'total_mora' => round($totalMora, 2),
            'total_interes_pendiente' => round($totalInteres, 2),
            'total_capital_pendiente' => round($totalCapital, 2),
            'cuotas_vencidas' => $cuotasVencidas,
            'monto_minimo' => $montoMinimo,
        ];
    }

    /**
     * Simular cómo se distribuiría un pago (sugerencia automática)
     */
    public function simularPago(int $creditoId, float $monto): array
    {
        $credito = Credito::findOrFail($creditoId);

        // Actualizar mora
        $this->actualizarMoraCuotas($credito);

        // Obtener cuotas pendientes ordenadas
        $cuotas = $credito->cuotas()
            ->whereIn('estado', ['pendiente', 'vencida', 'pagada_parcial'])
            ->orderBy('numero_cuota')
            ->get();

        $distribucion = [
            'mora' => 0,
            'interes' => 0,
            'capital' => 0,
        ];

        $montoRestante = $monto;

        foreach ($cuotas as $cuota) {
            if ($montoRestante <= 0) {
                break;
            }

            // Simular aplicación a esta cuota
            $moraPendiente = $cuota->interes_moratorio - $cuota->mora_pagada;
            $interesPendiente = $cuota->interes_programado - $cuota->interes_pagado;
            $capitalPendiente = $cuota->saldo_capital;

            // 1. Mora
            if ($moraPendiente > 0 && $montoRestante > 0) {
                $aplicarMora = min($montoRestante, $moraPendiente);
                $distribucion['mora'] += $aplicarMora;
                $montoRestante -= $aplicarMora;
            }

            // 2. Interés
            if ($interesPendiente > 0 && $montoRestante > 0) {
                $aplicarInteres = min($montoRestante, $interesPendiente);
                $distribucion['interes'] += $aplicarInteres;
                $montoRestante -= $aplicarInteres;
            }

            // 3. Capital
            if ($capitalPendiente > 0 && $montoRestante > 0) {
                $aplicarCapital = min($montoRestante, $capitalPendiente);
                $distribucion['capital'] += $aplicarCapital;
                $montoRestante -= $aplicarCapital;
            }
        }

        return [
            'distribucion' => [
                'mora' => round($distribucion['mora'], 2),
                'interes' => round($distribucion['interes'], 2),
                'capital' => round($distribucion['capital'], 2),
            ],
            'saldo_posterior' => round($credito->saldo_pendiente - $distribucion['capital'], 2),
            'monto_aplicado' => round($monto - $montoRestante, 2),
            'sobrante' => round($montoRestante, 2),
        ];
    }

    /**
     * Registrar un nuevo pago CON DISTRIBUCIÓN MANUAL
     */
    public function registrar(array $datos, int $usuarioId): Pago
    {
        DB::beginTransaction();
        try {
            $credito = Credito::findOrFail($datos['credito_id']);

            // Validar monto
            if ($datos['monto'] > $credito->saldo_pendiente) {
                throw new \Exception('El monto del pago excede el saldo pendiente del crédito');
            }

            // Actualizar mora
            $this->actualizarMoraCuotas($credito);

            // Validar distribución manual si viene
            $distribucionManual = null;
            if (isset($datos['distribucion'])) {
                $distribucionManual = $datos['distribucion'];
                $this->validarDistribucionManual($distribucionManual, $credito, $datos['monto']);
            }

            // Generar número de recibo
            $numeroRecibo = $this->generarNumeroRecibo();

            // Crear el pago
            $pago = Pago::create([
                'numero_recibo' => $numeroRecibo,
                'credito_id' => $credito->id,
                'usuario_id' => $usuarioId,
                'monto' => $datos['monto'],
                'monto_total' => $datos['monto'],
                'fecha_pago' => $datos['fecha_pago'] ?? now(),
                'metodo_pago' => $datos['metodo_pago'],
                'referencia_pago' => $datos['referencia_pago'] ?? null,
                'observaciones' => $datos['observaciones'] ?? null,
                'estado' => 'aplicado',
                'monto_a_mora' => 0,
                'monto_a_interes' => 0,
                'monto_a_capital' => 0,
            ]);

            // Aplicar el pago a las cuotas
            if ($distribucionManual) {
                $this->aplicarPagoManual($pago, $credito, $distribucionManual);
            } else {
                $this->aplicarPagoACuotas($pago, $credito, $datos['monto']);
            }

            // Actualizar saldo del crédito
            $credito->saldo_pendiente -= $pago->monto_a_capital;

            // Actualizar estado del crédito si está pagado
            if ($credito->saldo_pendiente <= 0) {
                $credito->estado = 'pagado';
                $credito->fecha_pago_total = now();
            }

            $credito->save();

            // Guardar saldo posterior en el pago
            $pago->saldo_credito_posterior = $credito->saldo_pendiente;
            $pago->save();

            DB::commit();

            return $pago->load(['credito.cliente', 'usuario', 'detallesCuotas.cuota']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Validar distribución manual
     */
    private function validarDistribucionManual(array $distribucion, Credito $credito, float $montoTotal): void
    {
        $mora = $distribucion['mora'] ?? 0;
        $interes = $distribucion['interes'] ?? 0;
        $capital = $distribucion['capital'] ?? 0;

        $suma = $mora + $interes + $capital;

        if (abs($suma - $montoTotal) > 0.01) {
            throw new \Exception("La suma de la distribución ({$suma}) no coincide con el monto total ({$montoTotal})");
        }

        // Obtener totales pendientes
        $cuotas = $credito->cuotas()
            ->whereIn('estado', ['pendiente', 'vencida', 'pagada_parcial'])
            ->get();

        $totalMora = $cuotas->sum(fn($c) => $c->interes_moratorio - $c->mora_pagada);
        $totalInteres = $cuotas->sum(fn($c) => $c->interes_programado - $c->interes_pagado);
        $totalCapital = $cuotas->sum(fn($c) => $c->saldo_capital);

        if ($mora > $totalMora + 0.01) {
            throw new \Exception("La mora a aplicar ({$mora}) excede la mora pendiente ({$totalMora})");
        }

        if ($interes > $totalInteres + 0.01) {
            throw new \Exception("El interés a aplicar ({$interes}) excede el interés pendiente ({$totalInteres})");
        }

        if ($capital > $totalCapital + 0.01) {
            throw new \Exception("El capital a aplicar ({$capital}) excede el capital pendiente ({$totalCapital})");
        }
    }

    /**
     * Aplicar pago manual según distribución especificada
     */
    private function aplicarPagoManual(Pago $pago, Credito $credito, array $distribucion): void
    {
        $moraAplicar = $distribucion['mora'] ?? 0;
        $interesAplicar = $distribucion['interes'] ?? 0;
        $capitalAplicar = $distribucion['capital'] ?? 0;

        // Obtener cuotas pendientes
        $cuotas = $credito->cuotas()
            ->whereIn('estado', ['pendiente', 'vencida', 'pagada_parcial'])
            ->orderBy('numero_cuota')
            ->get();

        $totalMora = 0;
        $totalInteres = 0;
        $totalCapital = 0;

        foreach ($cuotas as $cuota) {
            if ($moraAplicar <= 0 && $interesAplicar <= 0 && $capitalAplicar <= 0) {
                break;
            }

            $saldoCapitalAnterior = $cuota->saldo_capital;
            $interesPendienteAnterior = $cuota->interes_programado - $cuota->interes_pagado;
            $moraPendienteAnterior = $cuota->interes_moratorio - $cuota->mora_pagada;

            $aplicadoMora = 0;
            $aplicadoInteres = 0;
            $aplicadoCapital = 0;

            // Aplicar mora
            if ($moraAplicar > 0 && $moraPendienteAnterior > 0) {
                $aplicadoMora = min($moraAplicar, $moraPendienteAnterior);
                $cuota->mora_pagada += $aplicadoMora;
                $moraAplicar -= $aplicadoMora;
                $totalMora += $aplicadoMora;
            }

            // Aplicar interés
            if ($interesAplicar > 0 && $interesPendienteAnterior > 0) {
                $aplicadoInteres = min($interesAplicar, $interesPendienteAnterior);
                $cuota->interes_pagado += $aplicadoInteres;
                $interesAplicar -= $aplicadoInteres;
                $totalInteres += $aplicadoInteres;
            }

            // Aplicar capital
            if ($capitalAplicar > 0 && $saldoCapitalAnterior > 0) {
                $aplicadoCapital = min($capitalAplicar, $saldoCapitalAnterior);
                $cuota->capital_pagado += $aplicadoCapital;
                $cuota->saldo_capital -= $aplicadoCapital;
                $capitalAplicar -= $aplicadoCapital;
                $totalCapital += $aplicadoCapital;
            }

            // Actualizar estado de la cuota
            $cuota->actualizarEstado();
            $cuota->save();

            // Crear detalle del pago
            if ($aplicadoMora > 0 || $aplicadoInteres > 0 || $aplicadoCapital > 0) {
                DetallePagoCuota::create([
                    'pago_id' => $pago->id,
                    'cuota_id' => $cuota->id,
                    'monto_aplicado' => $aplicadoMora + $aplicadoInteres + $aplicadoCapital,
                    'monto_a_mora' => $aplicadoMora,
                    'monto_a_interes' => $aplicadoInteres,
                    'monto_a_capital' => $aplicadoCapital,
                    'saldo_capital_anterior' => $saldoCapitalAnterior,
                    'interes_pendiente_anterior' => $interesPendienteAnterior,
                    'mora_pendiente_anterior' => $moraPendienteAnterior,
                    'saldo_capital_posterior' => $cuota->saldo_capital,
                    'interes_pendiente_posterior' => $cuota->interes_programado - $cuota->interes_pagado,
                    'mora_pendiente_posterior' => $cuota->interes_moratorio - $cuota->mora_pagada,
                ]);
            }
        }

        // Actualizar totales del pago
        $pago->monto_a_mora = round($totalMora, 2);
        $pago->monto_a_interes = round($totalInteres, 2);
        $pago->monto_a_capital = round($totalCapital, 2);
        $pago->save();
    }

    /**
     * Aplicar pago automático (cascada: mora → interés → capital)
     */
    private function aplicarPagoACuotas(Pago $pago, Credito $credito, float $monto): void
    {
        // Obtener cuotas pendientes
        $cuotas = $credito->cuotas()
            ->whereIn('estado', ['pendiente', 'vencida', 'pagada_parcial'])
            ->orderBy('numero_cuota')
            ->get();

        $montoRestante = $monto;
        $totalMora = 0;
        $totalInteres = 0;
        $totalCapital = 0;

        foreach ($cuotas as $cuota) {
            if ($montoRestante <= 0) {
                break;
            }

            // Guardar estado anterior
            $saldoCapitalAnterior = $cuota->saldo_capital;
            $interesPendienteAnterior = $cuota->interes_programado - $cuota->interes_pagado;
            $moraPendienteAnterior = $cuota->interes_moratorio - $cuota->mora_pagada;

            // Aplicar pago a la cuota
            $distribucion = $cuota->aplicarPago($montoRestante);

            // Crear detalle del pago
            DetallePagoCuota::create([
                'pago_id' => $pago->id,
                'cuota_id' => $cuota->id,
                'monto_aplicado' => $distribucion['mora'] + $distribucion['interes'] + $distribucion['capital'],
                'monto_a_mora' => $distribucion['mora'],
                'monto_a_interes' => $distribucion['interes'],
                'monto_a_capital' => $distribucion['capital'],
                'saldo_capital_anterior' => $saldoCapitalAnterior,
                'interes_pendiente_anterior' => $interesPendienteAnterior,
                'mora_pendiente_anterior' => $moraPendienteAnterior,
                'saldo_capital_posterior' => $cuota->saldo_capital,
                'interes_pendiente_posterior' => $cuota->interes_programado - $cuota->interes_pagado,
                'mora_pendiente_posterior' => $cuota->interes_moratorio - $cuota->mora_pagada,
            ]);

            // Acumular totales
            $totalMora += $distribucion['mora'];
            $totalInteres += $distribucion['interes'];
            $totalCapital += $distribucion['capital'];

            // Reducir monto restante
            $montoRestante -= ($distribucion['mora'] + $distribucion['interes'] + $distribucion['capital']);
        }

        // Actualizar totales del pago
        $pago->monto_a_mora = round($totalMora, 2);
        $pago->monto_a_interes = round($totalInteres, 2);
        $pago->monto_a_capital = round($totalCapital, 2);
        $pago->save();
    }

    /**
     * Actualizar mora de todas las cuotas pendientes
     */
    private function actualizarMoraCuotas(Credito $credito): void
    {
        $cuotas = $credito->cuotas()
            ->whereIn('estado', ['pendiente', 'vencida', 'pagada_parcial'])
            ->get();

        foreach ($cuotas as $cuota) {
            $cuota->calcularMora();
        }
    }

    /**
     * Generar número de recibo único
     */
    private function generarNumeroRecibo(): string
    {
        $fecha = now()->format('Ymd');
        $ultimo = Pago::whereDate('created_at', now())->count() + 1;
        return "REC-{$fecha}-" . str_pad($ultimo, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Obtener historial de pagos de un crédito
     */
    public function obtenerHistorial(int $creditoId): array
    {
        $credito = Credito::findOrFail($creditoId);

        $pagos = $credito->pagos()
            ->with(['usuario', 'detallesCuotas.cuota'])
            ->orderBy('fecha_pago', 'desc')
            ->get();

        return $pagos->map(function ($pago) {
            return [
                'id' => $pago->id,
                'numero_recibo' => $pago->numero_recibo,
                'fecha_pago' => $pago->fecha_pago->format('Y-m-d H:i:s'),
                'monto_total' => $pago->monto_total,
                'distribucion' => [
                    'mora' => $pago->monto_a_mora,
                    'interes' => $pago->monto_a_interes,
                    'capital' => $pago->monto_a_capital,
                ],
                'metodo_pago' => $pago->metodo_pago,
                'referencia' => $pago->referencia_pago,
                'estado' => $pago->estado,
                'usuario' => $pago->usuario->name,
                'cuotas_afectadas' => $pago->detallesCuotas->map(function ($detalle) {
                    return [
                        'numero_cuota' => $detalle->cuota->numero_cuota,
                        'monto_aplicado' => $detalle->monto_aplicado,
                    ];
                }),
            ];
        })->toArray();
    }
}
