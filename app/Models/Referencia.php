<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Referencia extends Model
{
    use HasFactory;

    protected $table = 'referencias';

    protected $fillable = [
        'cliente_id',
        'tipo',
        'nombre',
        'telefono',
        'email',
        'empresa',
        'cargo',
        'relacion',
        'tiempo_conocido',
        'verificada',
        'fecha_verificacion',
        'verificado_por',
        'resultado_verificacion',
        'observaciones_verificacion',
    ];

    protected $casts = [
        'verificada' => 'boolean',
        'fecha_verificacion' => 'date',
        'tiempo_conocido' => 'integer',
    ];

    /**
     * Relación con el cliente
     */
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * Relación con el usuario que verificó
     */
    public function verificador()
    {
        return $this->belongsTo(User::class, 'verificado_por');
    }

    /**
     * Scope para referencias verificadas
     */
    public function scopeVerificadas($query)
    {
        return $query->where('verificada', true);
    }

    /**
     * Scope para referencias por tipo
     */
    public function scopeTipo($query, $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    /**
     * Scope para referencias positivas
     */
    public function scopePositivas($query)
    {
        return $query->where('resultado_verificacion', 'positiva');
    }

    /**
     * Verifica la referencia
     */
    public function verificar($userId, $resultado, $observaciones = null): void
    {
        $this->update([
            'verificada' => true,
            'fecha_verificacion' => now(),
            'verificado_por' => $userId,
            'resultado_verificacion' => $resultado,
            'observaciones_verificacion' => $observaciones,
        ]);
    }
}
