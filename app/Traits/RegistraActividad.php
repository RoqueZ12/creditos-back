<?php

namespace App\Traits;

use App\Models\ActividadLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait RegistraActividad
{
    public static function bootRegistraActividad(): void
    {
        static::created(function ($modelo) {
            static::registrarActividad($modelo, 'created');
        });

        static::updated(function ($modelo) {
            static::registrarActividad($modelo, 'updated', $modelo->getOriginal());
        });

        static::deleted(function ($modelo) {
            static::registrarActividad($modelo, 'deleted');
        });

        if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive(static::class))) {
            static::restored(function ($modelo) {
                static::registrarActividad($modelo, 'restored');
            });
        }
    }

    protected static function registrarActividad($modelo, string $accion, ?array $original = null): void
    {
        $camposNuevos = $modelo->getAttributes();
        $camposAnteriores = $original ?? [];

        $camposIgnorados = ['created_at', 'updated_at', 'deleted_at', 'password', 'remember_token'];
        $camposNuevos = array_diff_key($camposNuevos, array_flip($camposIgnorados));
        $camposAnteriores = array_diff_key($camposAnteriores, array_flip($camposIgnorados));

        if ($accion === 'updated') {
            $diff1 = array_diff_assoc($camposAnteriores, $camposNuevos);
            $diff2 = array_diff_assoc($camposNuevos, $camposAnteriores);
            if (empty($diff1) && empty($diff2)) {
                return;
            }
        }

        ActividadLog::create([
            'user_id' => Auth::id(),
            'modelo_type' => get_class($modelo),
            'modelo_id' => $modelo->getKey(),
            'accion' => $accion,
            'campos_anteriores' => $camposAnteriores ?: null,
            'campos_nuevos' => $accion !== 'deleted' ? $camposNuevos : null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'descripcion' => static::generarDescripcionActividad($modelo, $accion),
        ]);
    }

    protected static function generarDescripcionActividad($modelo, string $accion): string
    {
        $nombreModelo = class_basename($modelo);
        $id = $modelo->getKey();

        return match ($accion) {
            'created' => "Se creó {$nombreModelo} #{$id}",
            'updated' => "Se actualizó {$nombreModelo} #{$id}",
            'deleted' => "Se eliminó {$nombreModelo} #{$id}",
            'restored' => "Se restauró {$nombreModelo} #{$id}",
            default => "Acción {$accion} en {$nombreModelo} #{$id}",
        };
    }

    public function actividadLogs()
    {
        return $this->morphMany(ActividadLog::class, 'modelo');
    }
}
