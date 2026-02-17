<?php

namespace App\Models;

use App\Traits\RegistraActividad;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    use HasFactory, RegistraActividad;

    protected $fillable = [
        'numero_recibo',
        'credito_id',
        'usuario_id',
        'monto',
        'monto_total',
        'monto_a_mora',
        'monto_a_interes',
        'monto_a_capital',
        'fecha_pago',
        'metodo_pago',
        'referencia_pago',
        'observaciones',
        'estado',
        'usuario_anula_id',
        'fecha_anulacion',
        'motivo_anulacion',
        'saldo_credito_posterior',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'monto_total' => 'decimal:2',
        'monto_a_mora' => 'decimal:2',
        'monto_a_interes' => 'decimal:2',
        'monto_a_capital' => 'decimal:2',
        'saldo_credito_posterior' => 'decimal:2',
        'fecha_pago' => 'datetime',
        'fecha_anulacion' => 'datetime',
    ];

    // ============================================
    // RELACIONES
    // ============================================

    public function credito()
    {
        return $this->belongsTo(Credito::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function usuarioAnula()
    {
        return $this->belongsTo(User::class, 'usuario_anula_id');
    }

    public function detallesCuotas()
    {
        return $this->hasMany(DetallePagoCuota::class);
    }

    // Relación para obtener las cuotas afectadas por este pago
    public function cuotasAfectadas()
    {
        return $this->belongsToMany(Cuota::class, 'detalle_pago_cuota')
            ->withPivot([
                'monto_aplicado',
                'monto_a_mora',
                'monto_a_interes',
                'monto_a_capital'
            ])
            ->withTimestamps();
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopeByCredito($query, $creditoId)
    {
        return $query->where('credito_id', $creditoId);
    }

    public function scopeByCliente($query, $clienteId)
    {
        return $query->whereHas('credito', function ($q) use ($clienteId) {
            $q->where('cliente_id', $clienteId);
        });
    }

    public function scopeByFechaRange($query, $fechaInicio, $fechaFin)
    {
        return $query->whereBetween('fecha_pago', [$fechaInicio, $fechaFin]);
    }

    public function scopeByMetodoPago($query, $metodo)
    {
        return $query->where('metodo_pago', $metodo);
    }

    public function scopeAplicados($query)
    {
        return $query->where('estado', 'aplicado');
    }

    public function scopeAnulados($query)
    {
        return $query->where('estado', 'anulado');
    }

    public function scopeRecientes($query, $dias = 30)
    {
        return $query->where('fecha_pago', '>=', now()->subDays($dias));
    }

    public function scopeHoy($query)
    {
        return $query->whereDate('fecha_pago', now());
    }

    // ============================================
    // ACCESSORS
    // ============================================

    public function getMetodoPagoFormateadoAttribute(): string
    {
        return ucfirst($this->metodo_pago);
    }

    public function getEstaAnuladoAttribute(): bool
    {
        return $this->estado === 'anulado';
    }

    public function getEstaAplicadoAttribute(): bool
    {
        return $this->estado === 'aplicado';
    }

    public function getTieneDetalleAttribute(): bool
    {
        return $this->detallesCuotas()->count() > 0;
    }

    // ============================================
    // MÉTODOS DE UTILIDAD
    // ============================================

    /**
     * Anular el pago
     */
    public function anular(int $usuarioId, string $motivo): bool
    {
        if ($this->estado === 'anulado') {
            return false;
        }

        // Revertir los cambios en las cuotas
        foreach ($this->detallesCuotas as $detalle) {
            $cuota = $detalle->cuota;

            // Restaurar montos
            $cuota->capital_pagado -= $detalle->monto_a_capital;
            $cuota->interes_pagado -= $detalle->monto_a_interes;
            $cuota->mora_pagada -= $detalle->monto_a_mora;
            $cuota->saldo_capital += $detalle->monto_a_capital;

            // Actualizar estado
            $cuota->actualizarEstado();
            $cuota->save();
        }

        // Restaurar saldo del crédito
        $this->credito->saldo_pendiente += $this->monto_total;
        $this->credito->save();

        // Marcar pago como anulado
        $this->estado = 'anulado';
        $this->usuario_anula_id = $usuarioId;
        $this->fecha_anulacion = now();
        $this->motivo_anulacion = $motivo;
        $this->save();

        return true;
    }

    /**
     * Obtener resumen del pago
     */
    public function getResumen(): array
    {
        return [
            'numero_recibo' => $this->numero_recibo,
            'fecha_pago' => $this->fecha_pago->format('Y-m-d H:i:s'),
            'monto_total' => $this->monto_total,
            'distribucion' => [
                'mora' => $this->monto_a_mora,
                'interes' => $this->monto_a_interes,
                'capital' => $this->monto_a_capital,
            ],
            'metodo_pago' => $this->metodo_pago_formateado,
            'referencia' => $this->referencia_pago,
            'estado' => $this->estado,
            'credito' => [
                'numero' => $this->credito->numero_credito,
                'cliente' => $this->credito->cliente->nombre_completo,
                'saldo_posterior' => $this->saldo_credito_posterior,
            ],
            'usuario' => $this->usuario->name,
            'cuotas_afectadas' => $this->detallesCuotas->map(function ($detalle) {
                return [
                    'numero_cuota' => $detalle->cuota->numero_cuota,
                    'monto_aplicado' => $detalle->monto_aplicado,
                ];
            }),
        ];
    }

    /**
     * Obtener desglose detallado del pago
     */
    public function getDesglose(): array
    {
        $desglose = [];

        foreach ($this->detallesCuotas as $detalle) {
            $desglose[] = [
                'cuota_numero' => $detalle->cuota->numero_cuota,
                'monto_aplicado' => $detalle->monto_aplicado,
                'mora' => $detalle->monto_a_mora,
                'interes' => $detalle->monto_a_interes,
                'capital' => $detalle->monto_a_capital,
                'saldo_anterior' => [
                    'capital' => $detalle->saldo_capital_anterior,
                    'interes' => $detalle->interes_pendiente_anterior,
                    'mora' => $detalle->mora_pendiente_anterior,
                ],
                'saldo_posterior' => [
                    'capital' => $detalle->saldo_capital_posterior,
                    'interes' => $detalle->interes_pendiente_posterior,
                    'mora' => $detalle->mora_pendiente_posterior,
                ],
            ];
        }

        return $desglose;
    }
}
