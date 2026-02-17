<?php

namespace App\Models;

use App\Traits\RegistraActividad;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cuota extends Model
{
    use HasFactory, RegistraActividad;

    protected $table = 'cuotas';

    protected $fillable = [
        'credito_id',
        'numero_cuota',
        'fecha_vencimiento',
        'monto_cuota',
        'capital_programado',
        'interes_programado',
        'capital_pagado',
        'interes_pagado',
        'mora_pagada',
        'saldo_capital',
        'dias_mora',
        'interes_moratorio',
        'estado',
        'fecha_pago_completo',
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
        'monto_cuota' => 'decimal:2',
        'capital_programado' => 'decimal:2',
        'interes_programado' => 'decimal:2',
        'capital_pagado' => 'decimal:2',
        'interes_pagado' => 'decimal:2',
        'mora_pagada' => 'decimal:2',
        'saldo_capital' => 'decimal:2',
        'interes_moratorio' => 'decimal:2',
        'fecha_pago_completo' => 'date',
    ];

    // ============================================
    // RELACIONES
    // ============================================

    public function credito()
    {
        return $this->belongsTo(Credito::class);
    }

    public function detallesPagos()
    {
        return $this->hasMany(DetallePagoCuota::class);
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente');
    }

    public function scopeVencidas($query)
    {
        return $query->where('estado', 'vencida');
    }

    public function scopePagadas($query)
    {
        return $query->where('estado', 'pagada_total');
    }

    public function scopeParciales($query)
    {
        return $query->where('estado', 'pagada_parcial');
    }

    public function scopeActivas($query)
    {
        return $query->whereIn('estado', ['pendiente', 'vencida', 'pagada_parcial']);
    }

    public function scopeVencidasHoy($query)
    {
        return $query->where('estado', '!=', 'pagada_total')
            ->whereDate('fecha_vencimiento', '<=', now());
    }

    public function scopeProximasVencer($query, $dias = 7)
    {
        return $query->where('estado', 'pendiente')
            ->whereBetween('fecha_vencimiento', [now(), now()->addDays($dias)]);
    }

    public function scopeByCredito($query, $creditoId)
    {
        return $query->where('credito_id', $creditoId);
    }

    public function scopeConMora($query)
    {
        return $query->where('dias_mora', '>', 0);
    }

    public function scopeOrdenadas($query)
    {
        return $query->orderBy('numero_cuota', 'asc');
    }

    // ============================================
    // ACCESSORS
    // ============================================

    public function getEstaVencidaAttribute(): bool
    {
        return $this->estado === 'vencida' ||
            ($this->estado !== 'pagada_total' &&
                Carbon::parse($this->fecha_vencimiento)->isPast());
    }

    public function getEstaPagadaAttribute(): bool
    {
        return $this->estado === 'pagada_total';
    }

    public function getTotalPagadoAttribute(): float
    {
        return $this->capital_pagado + $this->interes_pagado + $this->mora_pagada;
    }

    public function getSaldoPendienteAttribute(): float
    {
        return $this->saldo_capital +
            ($this->interes_programado - $this->interes_pagado) +
            ($this->interes_moratorio - $this->mora_pagada);
    }

    public function getPorcentajePagadoAttribute(): float
    {
        if ($this->monto_cuota == 0) {
            return 0;
        }
        return round(($this->total_pagado / $this->monto_cuota) * 100, 2);
    }

    public function getDiasVencidosAttribute(): int
    {
        if (!$this->esta_vencida) {
            return 0;
        }
        return Carbon::parse($this->fecha_vencimiento)->diffInDays(now(), false);
    }

    public function getDiasParaVencerAttribute(): int
    {
        if ($this->esta_pagada) {
            return 0;
        }
        return now()->diffInDays($this->fecha_vencimiento, false);
    }

    // ============================================
    // MÉTODOS DE UTILIDAD
    // ============================================

    /**
     * Aplicar un pago a esta cuota
     * Distribuye el monto en orden: Mora → Interés → Capital
     */
    public function aplicarPago(float $monto): array
    {
        $distribucion = [
            'mora' => 0,
            'interes' => 0,
            'capital' => 0,
            'sobrante' => 0,
        ];

        $montoRestante = $monto;

        // 1. Aplicar a MORA
        $moraPendiente = $this->interes_moratorio - $this->mora_pagada;
        if ($moraPendiente > 0 && $montoRestante > 0) {
            $aplicarMora = min($montoRestante, $moraPendiente);
            $this->mora_pagada += $aplicarMora;
            $distribucion['mora'] = $aplicarMora;
            $montoRestante -= $aplicarMora;
        }

        // 2. Aplicar a INTERÉS
        $interesPendiente = $this->interes_programado - $this->interes_pagado;
        if ($interesPendiente > 0 && $montoRestante > 0) {
            $aplicarInteres = min($montoRestante, $interesPendiente);
            $this->interes_pagado += $aplicarInteres;
            $distribucion['interes'] = $aplicarInteres;
            $montoRestante -= $aplicarInteres;
        }

        // 3. Aplicar a CAPITAL
        if ($this->saldo_capital > 0 && $montoRestante > 0) {
            $aplicarCapital = min($montoRestante, $this->saldo_capital);
            $this->capital_pagado += $aplicarCapital;
            $this->saldo_capital -= $aplicarCapital;
            $distribucion['capital'] = $aplicarCapital;
            $montoRestante -= $aplicarCapital;
        }

        // 4. Sobrante (si el pago es mayor que lo adeudado)
        if ($montoRestante > 0) {
            $distribucion['sobrante'] = $montoRestante;
        }

        // Actualizar estado de la cuota
        $this->actualizarEstado();
        $this->save();

        return $distribucion;
    }

    /**
     * Actualizar el estado de la cuota según lo pagado
     */
    public function actualizarEstado(): void
    {
        $totalAdeudado = $this->capital_programado +
            $this->interes_programado +
            $this->interes_moratorio;

        $totalPagado = $this->capital_pagado +
            $this->interes_pagado +
            $this->mora_pagada;

        // Si está completamente pagada
        if ($totalPagado >= $totalAdeudado && $this->saldo_capital <= 0) {
            $this->estado = 'pagada_total';
            $this->fecha_pago_completo = now();
        }
        // Si tiene pago parcial
        elseif ($totalPagado > 0) {
            $this->estado = 'pagada_parcial';
        }
        // Si está vencida
        elseif (Carbon::parse($this->fecha_vencimiento)->isPast()) {
            $this->estado = 'vencida';
        }
        // Si está pendiente
        else {
            $this->estado = 'pendiente';
        }
    }

    /**
     * Calcular y actualizar mora de la cuota
     */
    public function calcularMora(): void
    {
        // Solo calcular si está vencida y no está pagada
        if ($this->estado === 'pagada_total') {
            $this->dias_mora = 0;
            $this->interes_moratorio = 0;
            return;
        }

        $fechaVencimiento = Carbon::parse($this->fecha_vencimiento);
        $hoy = Carbon::now();

        if ($hoy->gt($fechaVencimiento)) {
            $diasGracia = $this->credito->dias_gracia ?? 0;
            $diasAtraso = $fechaVencimiento->diffInDays($hoy);

            if ($diasAtraso > $diasGracia) {
                $this->dias_mora = $diasAtraso - $diasGracia;

                // Calcular interés moratorio
                $tasaMora = ($this->credito->tasa_interes_moratorio ?? 2) / 100;
                $this->interes_moratorio = $this->saldo_capital * $tasaMora * ($this->dias_mora / 30);

                // Actualizar estado
                if ($this->estado === 'pendiente') {
                    $this->estado = 'vencida';
                }
            }
        }

        $this->save();
    }

    /**
     * Obtener resumen de la cuota
     */
    public function getResumen(): array
    {
        return [
            'numero_cuota' => $this->numero_cuota,
            'fecha_vencimiento' => $this->fecha_vencimiento->format('Y-m-d'),
            'estado' => $this->estado,
            'monto_cuota' => $this->monto_cuota,
            'capital_programado' => $this->capital_programado,
            'interes_programado' => $this->interes_programado,
            'capital_pagado' => $this->capital_pagado,
            'interes_pagado' => $this->interes_pagado,
            'mora_pagada' => $this->mora_pagada,
            'saldo_capital' => $this->saldo_capital,
            'dias_mora' => $this->dias_mora,
            'interes_moratorio' => $this->interes_moratorio,
            'total_pagado' => $this->total_pagado,
            'saldo_pendiente' => $this->saldo_pendiente,
            'porcentaje_pagado' => $this->porcentaje_pagado,
            'esta_vencida' => $this->esta_vencida,
        ];
    }
}
