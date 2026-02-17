<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'credito_id' => 'required|exists:creditos,id',
            'monto' => 'required|numeric|min:0.01|max:999999.99',
            'fecha_pago' => 'nullable|date',
            'metodo_pago' => 'required|in:efectivo,transferencia,cheque,tarjeta',
            'referencia_pago' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'credito_id.required' => 'El crédito es obligatorio',
            'credito_id.exists' => 'El crédito seleccionado no existe',
            'monto.required' => 'El monto es obligatorio',
            'monto.numeric' => 'El monto debe ser un número',
            'monto.min' => 'El monto debe ser mayor a cero',
            'metodo_pago.required' => 'El método de pago es obligatorio',
            'metodo_pago.in' => 'El método de pago no es válido',
        ];
    }
}
