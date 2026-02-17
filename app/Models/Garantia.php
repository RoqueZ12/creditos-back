<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Garantia extends Model
{
    use HasFactory;

    protected $table = 'garantias';

    protected $fillable = [
        'credito_id',
        'tipo',
        'descripcion',
        'valor_estimado',
        'documentos',
        'estado',
        'fecha_tasacion',
        'fecha_liberacion',
        'observaciones',
    ];

    protected $casts = [
        'valor_estimado' => 'decimal:2',
        'documentos' => 'array',
        'fecha_tasacion' => 'date',
        'fecha_liberacion' => 'date',
    ];

    /**
     * Relación con el crédito
     */
    public function credito()
    {
        return $this->belongsTo(Credito::class);
    }

    /**
     * Scope para garantías activas
     */
    public function scopeActivas($query)
    {
        return $query->where('estado', 'activa');
    }

    /**
     * Scope para garantías por tipo
     */
    public function scopeTipo($query, $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    /**
     * Verifica si la garantía cubre el monto del crédito
     */
    public function cubreMonto(): bool
    {
        return $this->valor_estimado >= $this->credito->monto_total;
    }

    /**
     * Libera la garantía
     */
    public function liberar(): void
    {
        $this->update([
            'estado' => 'liberada',
            'fecha_liberacion' => now(),
        ]);
    }
}
