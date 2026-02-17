<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActividadLog extends Model
{
    protected $table = 'actividad_logs';

    protected $fillable = [
        'user_id',
        'modelo_type',
        'modelo_id',
        'accion',
        'campos_anteriores',
        'campos_nuevos',
        'ip_address',
        'user_agent',
        'descripcion',
    ];

    protected function casts(): array
    {
        return [
            'campos_anteriores' => 'array',
            'campos_nuevos' => 'array',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function modelo(): MorphTo
    {
        return $this->morphTo();
    }
}
