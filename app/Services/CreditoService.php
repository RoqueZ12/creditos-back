<?php

namespace App\Services;

use App\Models\Credito;
use App\Models\Cliente;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class CreditoService
{
    /**
     * Crear un nuevo crédito con todas las validaciones profesionales
     */
    public function crear(array $datos, int $usuarioId): Credito
    {
        return DB::transaction(function () use ($datos, $usuarioId) {
            $cliente = Cliente::findOrFail($datos['cliente_id']);

            // ============================================
            // VALIDACIONES DE NEGOCIO PROFESIONALES
            // ============================================

            $this->validarCliente($cliente);
            $this->validarMonto($datos['monto_total'], $cliente);
            $this->validarPlazo($datos['plazo_dias']);
            $this->validarCreditosActivos($cliente);
            $this->validarCreditosVencidos($cliente);
            $this->validarCapacidadPago($cliente, $datos);

            // ============================================
            // CÁLCULOS Y PREPARACIÓN
            // ============================================

            // Generar número de crédito único
            $datos['numero_credito'] = $this->generarNumeroCredito();

            // Calcular fechas
            $datos['fecha_credito'] = Carbon::parse($datos['fecha_credito'] ?? now());
            $datos['fecha_vencimiento'] = $datos['fecha_credito']->copy()->addDays($datos['plazo_dias']);

            // Inicializar valores
            $datos['saldo_pendiente'] = $datos['monto_total'];
            $datos['usuario_id'] = $usuarioId;
            $datos['estado'] = 'pendiente';

            // Aplicar tasa de interés según perfil del cliente
            if (!isset($datos['tasa_interes'])) {
                $datos['tasa_interes'] = $this->calcularTasaInteres($cliente, $datos['plazo_dias']);
            }

            // Calcular total de intereses y total a pagar
            $datos['total_intereses'] = $this->calcularIntereses(
                $datos['monto_total'],
                $datos['tasa_interes'],
                $datos['plazo_dias']
            );
            $datos['total_a_pagar'] = $datos['monto_total'] + $datos['total_intereses'];

            // ============================================
            // CREAR CRÉDITO Y ACTUALIZAR CLIENTE
            // ============================================

            // Crear el crédito
            $credito = Credito::create($datos);

            // Reducir crédito disponible del cliente
            $cliente->reducirCreditoDisponible($datos['monto_total']);

            // Actualizar score crediticio
            $this->actualizarScoreCrediticio($cliente);

            return $credito->fresh();
        });
    }

    /**
     * Validar que el cliente puede solicitar crédito
     */
    private function validarCliente(Cliente $cliente): void
    {
        // 1. Cliente debe estar activo
        if ($cliente->estado !== 'activo') {
            throw new \Exception('El cliente no está activo. Estado actual: ' . $cliente->estado);
        }

        // 2. Cliente no debe estar bloqueado
        if ($cliente->estado === 'bloqueado') {
            throw new \Exception('El cliente está bloqueado y no puede solicitar créditos');
        }
    }

    /**
     * Validar monto del crédito
     */
    private function validarMonto(float $monto, Cliente $cliente): void
    {
        // 1. Monto mínimo y máximo del sistema
        $montoMinimo = config('creditos.monto_minimo', 100.00);
        $montoMaximo = config('creditos.monto_maximo', 50000.00);

        if ($monto < $montoMinimo) {
            throw new \Exception("El monto mínimo del crédito es S/ " . number_format($montoMinimo, 2));
        }

        if ($monto > $montoMaximo) {
            throw new \Exception("El monto máximo del crédito es S/ " . number_format($montoMaximo, 2));
        }

        // 2. Validar crédito disponible
        if (!$cliente->tieneCreditoDisponible($monto)) {
            throw new \Exception(
                "Crédito insuficiente. Disponible: S/ " . number_format($cliente->credito_disponible, 2) .
                    " - Solicitado: S/ " . number_format($monto, 2)
            );
        }

        // 3. No exceder el 80% del límite de crédito en un solo crédito
        $porcentajeMaximo = config('creditos.porcentaje_maximo_limite', 0.80);
        $montoMaximoPorCliente = $cliente->limite_credito * $porcentajeMaximo;

        if ($monto > $montoMaximoPorCliente) {
            throw new \Exception(
                "El monto no puede exceder el " . ($porcentajeMaximo * 100) . "% del límite de crédito. " .
                    "Máximo permitido: S/ " . number_format($montoMaximoPorCliente, 2)
            );
        }
    }

    /**
     * Validar plazo del crédito
     */
    private function validarPlazo(int $plazoDias): void
    {
        $plazosPermitidos = config('creditos.plazos_permitidos', [7, 15, 30, 45, 60, 90, 120, 180, 365]);

        if (!in_array($plazoDias, $plazosPermitidos)) {
            throw new \Exception(
                'Plazo no permitido. Plazos válidos: ' . implode(', ', $plazosPermitidos) . ' días'
            );
        }
    }

    /**
     * Validar número de créditos activos
     */
    private function validarCreditosActivos(Cliente $cliente): void
    {
        $maxCreditosActivos = config('creditos.max_creditos_simultaneos', 3);
        $creditosActivos = $cliente->creditosActivos()->count();

        if ($creditosActivos >= $maxCreditosActivos) {
            throw new \Exception(
                "El cliente ya tiene {$creditosActivos} crédito(s) activo(s). " .
                    "Máximo permitido: {$maxCreditosActivos}"
            );
        }
    }

    /**
     * Validar que no tenga créditos vencidos
     */
    private function validarCreditosVencidos(Cliente $cliente): void
    {
        $permitirConVencidos = config('creditos.permitir_con_vencidos', false);

        if (!$permitirConVencidos) {
            $creditosVencidos = $cliente->creditosVencidos()->count();

            if ($creditosVencidos > 0) {
                throw new \Exception(
                    "El cliente tiene {$creditosVencidos} crédito(s) vencido(s). " .
                        "Debe ponerse al día antes de solicitar un nuevo crédito."
                );
            }
        }

        // Validar días de mora máximos permitidos
        $diasMoraMaximos = config('creditos.dias_mora_maximos', 30);
        $tieneMoraExcesiva = $cliente->creditos()
            ->whereHas('cuotas', function ($q) use ($diasMoraMaximos) {
                $q->where('dias_mora', '>', $diasMoraMaximos);
            })
            ->exists();

        if ($tieneMoraExcesiva) {
            throw new \Exception(
                "El cliente tiene cuotas con más de {$diasMoraMaximos} días de mora. " .
                    "Debe regularizar su situación."
            );
        }
    }

    /**
     * Validar capacidad de pago (opcional si se tienen datos)
     */
    private function validarCapacidadPago(Cliente $cliente, array $datos): void
    {
        // Solo validar si el cliente tiene datos de ingresos
        if (!isset($cliente->ingreso_mensual) || !isset($cliente->gastos_mensuales)) {
            return; // Skip validation
        }

        // Calcular capacidad de pago (30% de ingresos netos)
        $ingresosNetos = $cliente->ingreso_mensual - $cliente->gastos_mensuales;
        $capacidadPagoMensual = $ingresosNetos * 0.30; // 30% máximo de compromiso

        // Estimar cuota mensual aproximada
        $cuotaMensual = $this->estimarCuotaMensual(
            $datos['monto_total'],
            $datos['plazo_dias'],
            $datos['tasa_interes'] ?? 0
        );

        if ($cuotaMensual > $capacidadPagoMensual) {
            throw new \Exception(
                "La cuota mensual estimada (S/ " . number_format($cuotaMensual, 2) . ") " .
                    "excede la capacidad de pago del cliente (S/ " . number_format($capacidadPagoMensual, 2) . ")"
            );
        }
    }

    /**
     * Calcular tasa de interés según perfil del cliente
     */
    private function calcularTasaInteres(Cliente $cliente, int $plazoDias): float
    {
        $score = $this->calcularScoreCrediticio($cliente);

        // Tasa base según plazo
        $tasaBase = match (true) {
            $plazoDias <= 30 => 2.0,
            $plazoDias <= 60 => 3.0,
            $plazoDias <= 90 => 4.0,
            $plazoDias <= 180 => 5.0,
            default => 6.0
        };

        // Ajustar según score (mejor score = menor tasa)
        if ($score >= 80) {
            return $tasaBase * 0.8; // 20% descuento
        } elseif ($score >= 60) {
            return $tasaBase;
        } elseif ($score >= 40) {
            return $tasaBase * 1.2; // 20% incremento
        } else {
            return $tasaBase * 1.5; // 50% incremento (alto riesgo)
        }
    }

    /**
     * Calcular score crediticio del cliente
     */
    private function calcularScoreCrediticio(Cliente $cliente): int
    {
        $score = 100; // Puntaje perfecto

        // Penalizar por créditos vencidos históricos
        $creditosVencidos = $cliente->creditos()
            ->withTrashed()
            ->where('estado', 'vencido')
            ->count();
        $score -= ($creditosVencidos * 10);

        // Penalizar por mora actual
        $cuotasConMora = $cliente->creditos()
            ->whereHas('cuotas', function ($q) {
                $q->where('dias_mora', '>', 0);
            })
            ->count();
        $score -= ($cuotasConMora * 5);

        // Bonificar por créditos pagados correctamente
        $creditosPagados = $cliente->creditos()
            ->where('estado', 'pagado')
            ->count();
        $score += ($creditosPagados * 3);

        // Bonificar por antigüedad como cliente
        $mesesAntiguedad = $cliente->created_at->diffInMonths(now());
        $score += min(10, floor($mesesAntiguedad / 6)); // +1 punto cada 6 meses, max 10

        return max(0, min(100, $score));
    }

    /**
     * Actualizar score crediticio del cliente
     */
    private function actualizarScoreCrediticio(Cliente $cliente): void
    {
        // Cambia schema() por Schema:: (con S mayúscula y el Facade)
        if (Schema::hasColumn('clientes', 'score_crediticio')) {
            $score = $this->calcularScoreCrediticio($cliente);
            $cliente->update(['score_crediticio' => $score]);
        }
    }

    /**
     * Calcular intereses totales
     */
    private function calcularIntereses(float $capital, float $tasaAnual, int $dias): float
    {
        // Interés simple: I = C * (r/100) * (d/365)
        return round($capital * ($tasaAnual / 100) * ($dias / 365), 2);
    }

    /**
     * Estimar cuota mensual aproximada
     */
    private function estimarCuotaMensual(float $monto, int $dias, float $tasaAnual): float
    {
        $meses = ceil($dias / 30);
        if ($meses <= 0) $meses = 1;

        $interesMensual = ($tasaAnual / 12) / 100;
        $totalAPagar = $monto + $this->calcularIntereses($monto, $tasaAnual, $dias);

        return round($totalAPagar / $meses, 2);
    }

    /**
     * Actualizar un crédito existente
     */
    public function actualizar(Credito $credito, array $datos): Credito
    {
        return DB::transaction(function () use ($credito, $datos) {
            // No permitir actualizar si ya está pagado
            if ($credito->estado === 'pagado') {
                throw new \Exception('No se puede actualizar un crédito pagado');
            }

            // Si cambia el monto y hay pagos, validar
            if (isset($datos['monto_total']) && $datos['monto_total'] != $credito->monto_total) {
                $totalPagado = $credito->monto_total - $credito->saldo_pendiente;

                if ($datos['monto_total'] < $totalPagado) {
                    throw new \Exception('El nuevo monto no puede ser menor a lo ya pagado');
                }

                // Ajustar saldo pendiente
                $datos['saldo_pendiente'] = $datos['monto_total'] - $totalPagado;

                // Ajustar crédito del cliente
                $diferencia = $datos['monto_total'] - $credito->monto_total;
                $cliente = $credito->cliente;

                if ($diferencia > 0) {
                    // Aumentó el crédito, reducir disponible
                    if (!$cliente->tieneCreditoDisponible($diferencia)) {
                        throw new \Exception('El cliente no tiene crédito disponible para el incremento');
                    }
                    $cliente->reducirCreditoDisponible($diferencia);
                } else {
                    // Disminuyó el crédito, aumentar disponible
                    $cliente->restaurarCreditoDisponible(abs($diferencia));
                }
            }

            // Recalcular fecha vencimiento si cambia plazo
            if (isset($datos['plazo_dias']) && $datos['plazo_dias'] != $credito->plazo_dias) {
                $fechaCredito = Carbon::parse($credito->fecha_credito);
                $datos['fecha_vencimiento'] = $fechaCredito->copy()->addDays($datos['plazo_dias']);
            }

            $credito->update($datos);

            return $credito->fresh();
        });
    }

    /**
     * Cancelar un crédito
     */
    public function cancelar(Credito $credito): bool
    {
        return DB::transaction(function () use ($credito) {
            if ($credito->estado === 'pagado') {
                throw new \Exception('No se puede cancelar un crédito ya pagado');
            }

            if ($credito->estado === 'cancelado') {
                throw new \Exception('El crédito ya está cancelado');
            }

            // Restaurar crédito disponible
            $credito->cliente->restaurarCreditoDisponible($credito->saldo_pendiente);

            // Actualizar estado
            $credito->estado = 'cancelado';
            $credito->saldo_pendiente = 0;
            $credito->save();

            return true;
        });
    }

    /**
     * Verificar vencimientos diarios
     */
    public function verificarVencimientos(): int
    {
        $creditosVencidos = Credito::whereIn('estado', ['pendiente', 'parcial'])
            ->where('fecha_vencimiento', '<', now())
            ->get();

        $contador = 0;
        foreach ($creditosVencidos as $credito) {
            $credito->marcarComoVencido();
            $contador++;
        }

        return $contador;
    }

    /**
     * Generar número de crédito único
     */
    private function generarNumeroCredito(): string
    {
        $prefijo = config('app.credito_numero_prefijo', 'CRD');
        $anio = date('Y');

        // Obtener el último número del año
        $ultimoCredito = Credito::withTrashed()
            ->where('numero_credito', 'LIKE', "{$prefijo}-{$anio}-%")
            ->orderBy('id', 'desc')
            ->first();

        if ($ultimoCredito) {
            $ultimoNumero = (int) substr($ultimoCredito->numero_credito, -5);
            $nuevoNumero = $ultimoNumero + 1;
        } else {
            $nuevoNumero = 1;
        }

        return sprintf('%s-%s-%05d', $prefijo, $anio, $nuevoNumero);
    }

    /**
     * Obtener créditos próximos a vencer
     */
    public function obtenerProximosVencer(int $dias = 7)
    {
        return Credito::with(['cliente', 'usuario'])
            ->proximosVencer($dias)
            ->orderBy('fecha_vencimiento')
            ->get();
    }

    /**
     * Obtener créditos vencidos
     */
    public function obtenerVencidos()
    {
        return Credito::with(['cliente', 'usuario'])
            ->vencidos()
            ->orderBy('fecha_vencimiento')
            ->get();
    }
}
