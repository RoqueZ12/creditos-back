<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Recordatorio extends Model
{
    use HasFactory;

    protected $fillable = [
        'credito_id',
        'tipo',
        'fecha_envio',
        'canal',
        'enviado',
        'fecha_enviado',
        'mensaje',
    ];

    protected function casts(): array
    {
        return [
            'fecha_envio' => 'datetime',
            'fecha_enviado' => 'datetime',
            'enviado' => 'boolean',
        ];
    }

    // Relaciones
    public function credito()
    {
        return $this->belongsTo(Credito::class);
    }

    // Scopes
    public function scopePendientes($query)
    {
        return $query->where('enviado', false)
            ->where('fecha_envio', '<=', now());
    }

    public function scopeEnviados($query)
    {
        return $query->where('enviado', true);
    }

    public function scopeByTipo($query, $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    // Métodos de utilidad
    public function marcarComoEnviado(): void
    {
        $this->enviado = true;
        $this->fecha_enviado = now();
        $this->save();
    }
}
