<?php

namespace App\Models;

use App\Traits\RegistraActividad;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Credito extends Model
{
    use HasFactory, RegistraActividad, SoftDeletes;

    protected $fillable = [
        'numero_credito',
        'cliente_id',
        'usuario_id',
        'monto_total',
        'saldo_pendiente',
        'plazo_dias',
        'plazo_meses',
        'tasa_interes',
        'tasa_interes_moratorio',
        'periodicidad_pago',
        'tipo_calculo_interes',
        'sistema_amortizacion',
        'dias_gracia',
        'total_intereses',
        'total_a_pagar',
        'numero_cuotas',
        'plan_pagos_generado',
        'fecha_credito',
        'fecha_vencimiento',
        'estado',
        'concepto',
        'observaciones',
    ];

    protected $casts = [
        'monto_total' => 'decimal:2',
        'saldo_pendiente' => 'decimal:2',
        'tasa_interes' => 'decimal:2',
        'tasa_interes_moratorio' => 'decimal:2',
        'total_intereses' => 'decimal:2',
        'total_a_pagar' => 'decimal:2',
        'plan_pagos_generado' => 'boolean',
        'fecha_credito' => 'datetime',
        'fecha_vencimiento' => 'datetime',
    ];

    // ============================================
    // RELACIONES
    // ============================================

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }

    public function cuotas()
    {
        return $this->hasMany(Cuota::class)->orderBy('numero_cuota');
    }

    public function recordatorios()
    {
        return $this->hasMany(Recordatorio::class);
    }

    // ============================================
    // SCOPES EXISTENTES
    // ============================================

    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente');
    }

    public function scopePagados($query)
    {
        return $query->where('estado', 'pagado');
    }

    public function scopeVencidos($query)
    {
        return $query->where('estado', 'vencido');
    }

    public function scopeActivos($query)
    {
        return $query->whereIn('estado', ['pendiente', 'parcial', 'vencido']);
    }

    public function scopeProximosVencer($query, $dias = 7)
    {
        return $query->whereIn('estado', ['pendiente', 'parcial'])
            ->whereBetween('fecha_vencimiento', [now(), now()->addDays($dias)]);
    }

    public function scopeVencidosHoy($query)
    {
        return $query->whereIn('estado', ['pendiente', 'parcial'])
            ->whereDate('fecha_vencimiento', '<=', now());
    }

    public function scopeByCliente($query, $clienteId)
    {
        return $query->where('cliente_id', $clienteId);
    }

    public function scopeByEstado($query, $estado)
    {
        return $query->where('estado', $estado);
    }

    // ============================================
    // SCOPES NUEVOS
    // ============================================

    public function scopeConPlanGenerado($query)
    {
        return $query->where('plan_pagos_generado', true);
    }

    public function scopeSinPlanGenerado($query)
    {
        return $query->where('plan_pagos_generado', false);
    }

    public function scopeConMora($query)
    {
        return $query->whereHas('cuotas', function ($q) {
            $q->where('dias_mora', '>', 0);
        });
    }

    // ============================================
    // ACCESSORS EXISTENTES
    // ============================================

    public function getDiasVencidosAttribute(): int
    {
        if ($this->estado !== 'vencido') {
            return 0;
        }
        return Carbon::parse($this->fecha_vencimiento)->diffInDays(now(), false);
    }

    public function getDiasParaVencerAttribute(): int
    {
        if (in_array($this->estado, ['pagado', 'cancelado'])) {
            return 0;
        }
        return now()->diffInDays($this->fecha_vencimiento, false);
    }

    public function getPorcentajePagadoAttribute(): float
    {
        if ($this->monto_total == 0) {
            return 0;
        }
        return round((($this->monto_total - $this->saldo_pendiente) / $this->monto_total) * 100, 2);
    }

    public function getEstaVencidoAttribute(): bool
    {
        return $this->estado === 'vencido' ||
            (in_array($this->estado, ['pendiente', 'parcial']) &&
                Carbon::parse($this->fecha_vencimiento)->isPast());
    }

    // ============================================
    // ACCESSORS NUEVOS
    // ============================================

    public function getTotalMoraAttribute(): float
    {
        return $this->cuotas()->sum('interes_moratorio');
    }

    public function getCuotasVencidasAttribute()
    {
        return $this->cuotas()->vencidas()->count();
    }

    public function getCuotasPagadasAttribute()
    {
        return $this->cuotas()->pagadas()->count();
    }

    public function getCuotasPendientesAttribute()
    {
        return $this->cuotas()->activas()->count();
    }

    public function getProximaCuotaAttribute()
    {
        return $this->cuotas()
            ->whereIn('estado', ['pendiente', 'vencida', 'pagada_parcial'])
            ->orderBy('fecha_vencimiento')
            ->first();
    }

    // ============================================
    // MÉTODOS DE UTILIDAD EXISTENTES (ACTUALIZADOS)
    // ============================================

    /**
     * Registrar un pago al crédito
     * NOTA: Este método ahora es más simple, la lógica compleja está en PagoService
     */
    public function registrarPago(float $monto): void
    {
        $this->saldo_pendiente -= $monto;

        if ($this->saldo_pendiente <= 0) {
            $this->saldo_pendiente = 0;
            $this->estado = 'pagado';
        } elseif ($this->saldo_pendiente < $this->monto_total) {
            $this->estado = 'parcial';
        }

        $this->save();
    }

    public function marcarComoVencido(): void
    {
        if (in_array($this->estado, ['pendiente', 'parcial'])) {
            $this->estado = 'vencido';
            $this->save();
        }
    }

    public function cancelar(): void
    {
        $this->estado = 'cancelado';
        $this->save();

        // Restaurar crédito disponible del cliente
        if ($this->cliente && method_exists($this->cliente, 'restaurarCreditoDisponible')) {
            $this->cliente->restaurarCreditoDisponible($this->saldo_pendiente);
        }
        $this->saldo_pendiente = 0;
        $this->save();
    }

    public function calcularInteres(): float
    {
        if ($this->tasa_interes == 0) {
            return 0;
        }

        return round(($this->monto_total * $this->tasa_interes / 100), 2);
    }

    // ============================================
    // MÉTODOS NUEVOS PARA MANEJO DE CUOTAS
    // ============================================

    /**
     * Obtener el estado de cuenta del crédito
     */
    public function getEstadoCuenta(): array
    {
        return [
            'numero_credito' => $this->numero_credito,
            'cliente' => $this->cliente->nombre_completo,
            'monto_original' => $this->monto_total,
            'total_a_pagar' => $this->total_a_pagar,
            'total_intereses' => $this->total_intereses,
            'saldo_pendiente' => $this->saldo_pendiente,
            'total_mora' => $this->total_mora,
            'numero_cuotas' => $this->numero_cuotas,
            'cuotas_pagadas' => $this->cuotas_pagadas,
            'cuotas_vencidas' => $this->cuotas_vencidas,
            'cuotas_pendientes' => $this->cuotas_pendientes,
            'proxima_cuota' => $this->proxima_cuota ? [
                'numero' => $this->proxima_cuota->numero_cuota,
                'fecha_vencimiento' => $this->proxima_cuota->fecha_vencimiento->format('Y-m-d'),
                'monto' => $this->proxima_cuota->monto_cuota,
                'saldo_pendiente' => $this->proxima_cuota->saldo_pendiente,
            ] : null,
            'estado' => $this->estado,
            'porcentaje_pagado' => $this->porcentaje_pagado,
        ];
    }

    /**
     * Actualizar estado del crédito basado en cuotas
     */
    public function actualizarEstadoDesdeCuotas(): void
    {
        // Si todas las cuotas están pagadas
        $cuotasPagadas = $this->cuotas()->pagadas()->count();
        if ($cuotasPagadas === $this->numero_cuotas && $this->saldo_pendiente <= 0) {
            $this->estado = 'pagado';
        }
        // Si hay cuotas vencidas
        elseif ($this->cuotas()->vencidas()->count() > 0) {
            $this->estado = 'vencido';
        }
        // Si hay pagos parciales
        elseif ($this->saldo_pendiente < $this->monto_total) {
            $this->estado = 'parcial';
        }
        // Si está pendiente
        else {
            $this->estado = 'pendiente';
        }

        $this->save();
    }

    /**
     * Calcular mora de todas las cuotas vencidas
     */
    public function calcularMoraTodasCuotas(): void
    {
        $cuotasVencidas = $this->cuotas()->vencidasHoy()->get();

        foreach ($cuotasVencidas as $cuota) {
            $cuota->calcularMora();
        }
    }

    /**
     * Obtener resumen de cuotas
     */
    public function getResumenCuotas(): array
    {
        return $this->cuotas->map(function ($cuota) {
            return $cuota->getResumen();
        })->toArray();
    }

    /**
     * Verificar si el crédito tiene plan de pagos generado
     */
    public function tienePlanPagos(): bool
    {
        return $this->plan_pagos_generado && $this->cuotas()->count() > 0;
    }
}
