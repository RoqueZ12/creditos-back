<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $clienteId = $this->route('cliente') ? $this->route('cliente')->id : null;

        return [
            'nombre' => 'required|string|max:255',
            'apellido' => 'required|string|max:255',
            'dni' => [
                'required',
                'string',
                'max:20',
                'unique:clientes,dni,' . $clienteId,
            ],
            'telefono' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'direccion' => 'required|string',
            'ciudad' => 'required|string|max:100',
            'departamento' => 'nullable|string|max:100',
            'limite_credito' => 'required|numeric|min:0|max:999999.99',
            'estado' => 'sometimes|in:activo,inactivo,bloqueado',
            'observaciones' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio',
            'apellido.required' => 'El apellido es obligatorio',
            'dni.required' => 'El DNI es obligatorio',
            'dni.unique' => 'Ya existe un cliente con este DNI',
            'telefono.required' => 'El teléfono es obligatorio',
            'email.email' => 'El email no tiene un formato válido',
            'direccion.required' => 'La dirección es obligatoria',
            'ciudad.required' => 'La ciudad es obligatoria',
            'limite_credito.required' => 'El límite de crédito es obligatorio',
            'limite_credito.numeric' => 'El límite de crédito debe ser un número',
            'limite_credito.min' => 'El límite de crédito no puede ser negativo',
        ];
    }
}
