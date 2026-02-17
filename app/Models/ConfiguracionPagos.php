<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfiguracionPagos extends Model
{
    use HasFactory;

    protected $table = 'configuracion_pagos';

    protected $fillable = [
        'orden_aplicacion_pago',
        'permitir_pagos_parciales',
        'permitir_pagos_anticipados',
        'permitir_abonos_capital',
        'recalcular_tras_abono',
        'generar_mora_automatica',
        'dias_tolerancia_puntualidad',
        'formato_numero_recibo',
        'prefijo_recibo',
        'secuencia_recibo_actual',
        'configuraciones_adicionales',
    ];

    protected $casts = [
        'orden_aplicacion_pago' => 'array',
        'permitir_pagos_parciales' => 'boolean',
        'permitir_pagos_anticipados' => 'boolean',
        'permitir_abonos_capital' => 'boolean',
        'recalcular_tras_abono' => 'boolean',
        'generar_mora_automatica' => 'boolean',
        'configuraciones_adicionales' => 'array',
    ];

    // ============================================
    // MÉTODOS DE UTILIDAD
    // ============================================

    /**
     * Obtener la configuración actual (singleton)
     */
    public static function actual(): self
    {
        return static::first() ?? static::create([
            'orden_aplicacion_pago' => ['mora', 'interes', 'capital'],
            'permitir_pagos_parciales' => true,
            'permitir_pagos_anticipados' => true,
            'permitir_abonos_capital' => true,
            'recalcular_tras_abono' => false,
            'generar_mora_automatica' => true,
            'dias_tolerancia_puntualidad' => 0,
            'formato_numero_recibo' => 'REC-{YEAR}-{SEQUENCE}',
            'prefijo_recibo' => 'REC',
            'secuencia_recibo_actual' => 0,
        ]);
    }

    /**
     * Generar el próximo número de recibo
     */
    public function generarNumeroRecibo(): string
    {
        $this->increment('secuencia_recibo_actual');
        $this->refresh();

        $numero = str_replace(
            ['{YEAR}', '{MONTH}', '{SEQUENCE}'],
            [
                date('Y'),
                date('m'),
                str_pad($this->secuencia_recibo_actual, 6, '0', STR_PAD_LEFT)
            ],
            $this->formato_numero_recibo
        );

        return $numero;
    }

    /**
     * Obtener el orden de aplicación de pagos
     */
    public function getOrdenAplicacion(): array
    {
        return $this->orden_aplicacion_pago ?? ['mora', 'interes', 'capital'];
    }

    /**
     * Verificar si se permiten pagos parciales
     */
    public function permitePagosParciales(): bool
    {
        return $this->permitir_pagos_parciales;
    }

    /**
     * Verificar si se permiten pagos anticipados
     */
    public function permitePagosAnticipados(): bool
    {
        return $this->permitir_pagos_anticipados;
    }

    /**
     * Verificar si se permiten abonos a capital
     */
    public function permiteAbonosCapital(): bool
    {
        return $this->permitir_abonos_capital;
    }

    /**
     * Verificar si se debe recalcular tras abono
     */
    public function debeRecalcularTrasAbono(): bool
    {
        return $this->recalcular_tras_abono;
    }

    /**
     * Verificar si se genera mora automáticamente
     */
    public function generaMoraAutomatica(): bool
    {
        return $this->generar_mora_automatica;
    }
}
