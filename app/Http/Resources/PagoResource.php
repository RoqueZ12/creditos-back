<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PagoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_recibo' => $this->numero_recibo,

            // ✅ Relaciones Corregidas
            // Usamos una función anónima en whenLoaded para evitar acceder a propiedades de null
            'credito' => $this->whenLoaded('credito', function () {
                return [
                    'id' => $this->credito->id,
                    'numero_credito' => $this->credito->numero_credito,
                    // Corregido: Usamos relationLoaded() porque $this->credito es un Modelo, no un Resource
                    'cliente' => $this->credito->relationLoaded('cliente') ? [
                        'id' => $this->credito->cliente->id,
                        'nombre_completo' => $this->credito->cliente->nombre_completo,
                    ] : null,
                ];
            }),

            // ✅ Montos
            'monto' => $this->monto,
            'monto_total' => $this->monto_total,

            // ✅ Campos planos para el modal de recibo
            'monto_a_mora' => $this->monto_a_mora ?? 0,
            'monto_a_interes' => $this->monto_a_interes ?? 0,
            'monto_a_capital' => $this->monto_a_capital ?? 0,

            'desglose' => [
                'mora' => $this->monto_a_mora ?? 0,
                'interes' => $this->monto_a_interes ?? 0,
                'capital' => $this->monto_a_capital ?? 0,
            ],

            // ✅ Información del pago
            'fecha_pago' => $this->fecha_pago?->format('Y-m-d H:i:s'),
            'metodo_pago' => $this->metodo_pago,
            'metodo_pago_formateado' => $this->metodo_pago_formateado ?? ucfirst($this->metodo_pago),
            'referencia_pago' => $this->referencia_pago,
            'observaciones' => $this->observaciones,

            // ✅ Estado
            'estado' => $this->estado ?? 'aplicado',
            'esta_anulado' => $this->esta_anulado ?? false,

            // ✅ Información de anulación
            'anulacion' => $this->when($this->estado === 'anulado', function () {
                return [
                    'usuario' => $this->relationLoaded('usuarioAnula') ? $this->usuarioAnula?->name : null,
                    'fecha' => $this->fecha_anulacion?->format('Y-m-d H:i:s'),
                    'motivo' => $this->motivo_anulacion,
                ];
            }),

            'saldo_credito_posterior' => $this->saldo_credito_posterior,

            // ✅ Usuario que registró
            'usuario' => $this->whenLoaded('usuario', function () {
                return [
                    'id' => $this->usuario->id,
                    'name' => $this->usuario->name,
                ];
            }),

            // ✅ Cuotas afectadas (Optimizado)
            'cuotas_afectadas' => $this->when(
                $this->relationLoaded('detallesCuotas'),
                function () {
                    return $this->detallesCuotas->map(function ($detalle) {
                        return [
                            'cuota_numero' => $detalle->cuota?->numero_cuota,
                            'monto_aplicado' => $detalle->monto_aplicado,
                            'mora' => $detalle->monto_a_mora,
                            'interes' => $detalle->monto_a_interes,
                            'capital' => $detalle->monto_a_capital,
                        ];
                    });
                }
            ),

            // ✅ Evita consulta extra si la relación ya está cargada
            'tiene_detalle_cuotas' => $this->relationLoaded('detallesCuotas')
                ? $this->detallesCuotas->count() > 0
                : $this->detallesCuotas()->exists(),

            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
