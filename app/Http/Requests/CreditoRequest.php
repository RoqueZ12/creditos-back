<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreditoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->route('credito') !== null;

        $rules = [
            'cliente_id' => 'required|exists:clientes,id',
            'monto_total' => 'required|numeric|min:0.01|max:999999.99',
            'plazo_dias' => 'required|integer|min:1|max:365',
            'tasa_interes' => 'nullable|numeric|min:0|max:100',
            'fecha_credito' => 'nullable|date',
            'concepto' => 'required|string|max:500',
            'observaciones' => 'nullable|string',
        ];

        // En actualización, permitir campos opcionales
        if ($isUpdate) {
            $rules['cliente_id'] = 'sometimes|exists:clientes,id';
            $rules['monto_total'] = 'sometimes|numeric|min:0.01|max:999999.99';
            $rules['plazo_dias'] = 'sometimes|integer|min:1|max:365';
            $rules['concepto'] = 'sometimes|string|max:500';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'cliente_id.required' => 'El cliente es obligatorio',
            'cliente_id.exists' => 'El cliente seleccionado no existe',
            'monto_total.required' => 'El monto total es obligatorio',
            'monto_total.numeric' => 'El monto total debe ser un número',
            'monto_total.min' => 'El monto total debe ser mayor a cero',
            'plazo_dias.required' => 'El plazo en días es obligatorio',
            'plazo_dias.integer' => 'El plazo debe ser un número entero',
            'plazo_dias.min' => 'El plazo debe ser al menos 1 día',
            'plazo_dias.max' => 'El plazo no puede exceder 365 días',
            'tasa_interes.numeric' => 'La tasa de interés debe ser un número',
            'concepto.required' => 'El concepto es obligatorio',
        ];
    }
}
