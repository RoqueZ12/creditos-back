<?php

namespace App\Models;

use App\Traits\RegistraActividad;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetallePagoCuota extends Model
{
    use HasFactory, RegistraActividad;

    protected $table = 'detalle_pago_cuota';

    protected $fillable = [
        'pago_id',
        'cuota_id',
        'monto_aplicado',
        'monto_a_mora',
        'monto_a_interes',
        'monto_a_capital',
        'saldo_capital_anterior',
        'interes_pendiente_anterior',
        'mora_pendiente_anterior',
        'saldo_capital_posterior',
        'interes_pendiente_posterior',
        'mora_pendiente_posterior',
    ];

    protected $casts = [
        'monto_aplicado' => 'decimal:2',
        'monto_a_mora' => 'decimal:2',
        'monto_a_interes' => 'decimal:2',
        'monto_a_capital' => 'decimal:2',
        'saldo_capital_anterior' => 'decimal:2',
        'interes_pendiente_anterior' => 'decimal:2',
        'mora_pendiente_anterior' => 'decimal:2',
        'saldo_capital_posterior' => 'decimal:2',
        'interes_pendiente_posterior' => 'decimal:2',
        'mora_pendiente_posterior' => 'decimal:2',
    ];

    // ============================================
    // RELACIONES
    // ============================================

    public function pago()
    {
        return $this->belongsTo(Pago::class);
    }

    public function cuota()
    {
        return $this->belongsTo(Cuota::class);
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopeByPago($query, $pagoId)
    {
        return $query->where('pago_id', $pagoId);
    }

    public function scopeByCuota($query, $cuotaId)
    {
        return $query->where('cuota_id', $cuotaId);
    }

    // ============================================
    // ACCESSORS
    // ============================================

    public function getReduccionCapitalAttribute(): float
    {
        return $this->saldo_capital_anterior - $this->saldo_capital_posterior;
    }

    public function getReduccionInteresAttribute(): float
    {
        return $this->interes_pendiente_anterior - $this->interes_pendiente_posterior;
    }

    public function getReduccionMoraAttribute(): float
    {
        return $this->mora_pendiente_anterior - $this->mora_pendiente_posterior;
    }

    // ============================================
    // MÉTODOS DE UTILIDAD
    // ============================================

    /**
     * Obtener resumen del detalle
     */
    public function getResumen(): array
    {
        return [
            'cuota_numero' => $this->cuota->numero_cuota,
            'monto_aplicado' => $this->monto_aplicado,
            'distribucion' => [
                'mora' => $this->monto_a_mora,
                'interes' => $this->monto_a_interes,
                'capital' => $this->monto_a_capital,
            ],
            'estado_anterior' => [
                'capital' => $this->saldo_capital_anterior,
                'interes' => $this->interes_pendiente_anterior,
                'mora' => $this->mora_pendiente_anterior,
            ],
            'estado_posterior' => [
                'capital' => $this->saldo_capital_posterior,
                'interes' => $this->interes_pendiente_posterior,
                'mora' => $this->mora_pendiente_posterior,
            ],
        ];
    }
}
