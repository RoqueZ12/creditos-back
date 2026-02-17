<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CreditoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_credito' => $this->numero_credito,
            'cliente_id' => $this->cliente_id,
            'cliente' => new ClienteResource($this->whenLoaded('cliente')),
            'usuario_id' => $this->usuario_id,
            'usuario' => [
                'id' => $this->usuario?->id,
                'name' => $this->usuario?->name,
            ],
            'monto_total' => (float) $this->monto_total,
            'saldo_pendiente' => (float) $this->saldo_pendiente,
            'monto_pagado' => (float) ($this->monto_total - $this->saldo_pendiente),
            'porcentaje_pagado' => $this->porcentaje_pagado,
            'plazo_dias' => $this->plazo_dias,
            'tasa_interes' => (float) $this->tasa_interes,
            'fecha_credito' => $this->fecha_credito?->toISOString(),
            'fecha_vencimiento' => $this->fecha_vencimiento?->toISOString(),
            'estado' => $this->estado,
            'concepto' => $this->concepto,
            'observaciones' => $this->observaciones,
            'dias_para_vencer' => $this->dias_para_vencer,
            'dias_vencidos' => $this->dias_vencidos,
            'esta_vencido' => $this->esta_vencido,
            'total_pagos' => $this->whenLoaded('pagos', fn() => $this->pagos->count()),
            'pagos' => PagoResource::collection($this->whenLoaded('pagos')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
