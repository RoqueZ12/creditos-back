# 🔍 Ejemplo de Implementación: Sistema de Auditoría

Este es un ejemplo práctico de cómo implementar el sistema de auditoría (una de las funcionalidades críticas).

## Paso 1: Crear la Migración

```bash
php artisan make:migration create_actividad_logs_table
```

## Paso 2: Contenido de la Migración

```php
<?php
// database/migrations/2026_02_13_XXXXXX_create_actividad_logs_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actividad_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('modelo_type'); // Cliente, Credito, Pago
            $table->unsignedBigInteger('modelo_id');
            $table->string('accion'); // created, updated, deleted, restored
            $table->json('campos_anteriores')->nullable();
            $table->json('campos_nuevos')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('descripcion')->nullable();
            $table->timestampsTz();
            
            // Índices
            $table->index(['modelo_type', 'modelo_id']);
            $table->index('user_id');
            $table->index('accion');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actividad_logs');
    }
};
```

## Paso 3: Crear el Modelo

```php
<?php
// app/Models/ActividadLog.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActividadLog extends Model
{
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
```

## Paso 4: Crear el Trait para Modelos

```php
<?php
// app/Traits/RegistraActividad.php

namespace App\Traits;

use App\Models\ActividadLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait RegistraActividad
{
    protected static function bootRegistraActividad()
    {
        // Cuando se crea
        static::created(function ($modelo) {
            static::registrarActividad($modelo, 'created');
        });

        // Cuando se actualiza
        static::updated(function ($modelo) {
            static::registrarActividad($modelo, 'updated', $modelo->getOriginal());
        });

        // Cuando se elimina
        static::deleted(function ($modelo) {
            static::registrarActividad($modelo, 'deleted');
        });

        // Cuando se restaura (soft delete)
        if (method_exists(static::class, 'restored')) {
            static::restored(function ($modelo) {
                static::registrarActividad($modelo, 'restored');
            });
        }
    }

    protected static function registrarActividad($modelo, $accion, $original = null)
    {
        $camposNuevos = $modelo->getAttributes();
        $camposAnteriores = $original ?? [];

        // Filtrar campos que no queremos registrar
        $camposIgnorados = ['created_at', 'updated_at', 'deleted_at', 'password'];
        $camposNuevos = array_diff_key($camposNuevos, array_flip($camposIgnorados));
        $camposAnteriores = array_diff_key($camposAnteriores, array_flip($camposIgnorados));

        // Solo registrar si hay cambios reales
        if ($accion === 'updated' && $camposNuevos === $camposAnteriores) {
            return;
        }

        ActividadLog::create([
            'user_id' => Auth::id(),
            'modelo_type' => get_class($modelo),
            'modelo_id' => $modelo->id,
            'accion' => $accion,
            'campos_anteriores' => $camposAnteriores ?: null,
            'campos_nuevos' => $camposNuevos ?: null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'descripcion' => static::generarDescripcion($modelo, $accion),
        ]);
    }

    protected static function generarDescripcion($modelo, $accion): string
    {
        $nombreModelo = class_basename($modelo);
        
        return match($accion) {
            'created' => "Se creó {$nombreModelo} #{$modelo->id}",
            'updated' => "Se actualizó {$nombreModelo} #{$modelo->id}",
            'deleted' => "Se eliminó {$nombreModelo} #{$modelo->id}",
            'restored' => "Se restauró {$nombreModelo} #{$modelo->id}",
            default => "Acción {$accion} en {$nombreModelo} #{$modelo->id}",
        };
    }

    // Relación para obtener el historial
    public function actividadLogs()
    {
        return $this->morphMany(ActividadLog::class, 'modelo');
    }
}
```

## Paso 5: Usar el Trait en los Modelos

```php
<?php
// app/Models/Cliente.php

namespace App\Models;

use App\Traits\RegistraActividad;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Model
{
    use HasFactory, SoftDeletes, RegistraActividad; // ← Agregar el trait
    
    // ... resto del código
}
```

```php
<?php
// app/Models/Credito.php

namespace App\Models;

use App\Traits\RegistraActividad;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Credito extends Model
{
    use HasFactory, SoftDeletes, RegistraActividad; // ← Agregar el trait
    
    // ... resto del código
}
```

```php
<?php
// app/Models/Pago.php

namespace App\Models;

use App\Traits\RegistraActividad;
use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    use HasFactory, RegistraActividad; // ← Agregar el trait
    
    // ... resto del código
}
```

## Paso 6: Crear el Controlador de Auditoría

```php
<?php
// app/Http/Controllers/Api/AuditoriaController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActividadLog;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        $query = ActividadLog::with('usuario')
            ->orderBy('created_at', 'desc');

        // Filtros
        if ($request->has('modelo_type')) {
            $query->where('modelo_type', $request->modelo_type);
        }

        if ($request->has('modelo_id')) {
            $query->where('modelo_id', $request->modelo_id);
        }

        if ($request->has('accion')) {
            $query->where('accion', $request->accion);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('fecha_desde')) {
            $query->whereDate('created_at', '>=', $request->fecha_desde);
        }

        if ($request->has('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $request->fecha_hasta);
        }

        return response()->json([
            'data' => $query->paginate($request->per_page ?? 15),
        ]);
    }

    public function show($modeloType, $modeloId)
    {
        $logs = ActividadLog::with('usuario')
            ->where('modelo_type', $modeloType)
            ->where('modelo_id', $modeloId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $logs,
        ]);
    }
}
```

## Paso 7: Agregar Rutas

```php
<?php
// routes/api.php

// Dentro del grupo auth:sanctum
Route::prefix('auditoria')->group(function () {
    Route::get('/', [AuditoriaController::class, 'index']);
    Route::get('/{modelo_type}/{modelo_id}', [AuditoriaController::class, 'show']);
});
```

## Paso 8: Ejecutar Migración

```bash
php artisan migrate
```

## Uso

### Ver historial de un cliente:
```
GET /api/auditoria/App\Models\Cliente/1
```

### Ver todas las actividades:
```
GET /api/auditoria?modelo_type=App\Models\Credito&accion=created
```

### Ver actividades de un usuario:
```
GET /api/auditoria?user_id=1&fecha_desde=2026-01-01
```

## Resultado

Ahora cada vez que:
- ✅ Se crea un cliente → Se registra en auditoría
- ✅ Se actualiza un crédito → Se registra qué cambió
- ✅ Se elimina un pago → Se registra quién lo eliminó
- ✅ Se restaura un registro → Se registra la restauración

**¡Trazabilidad completa de todos los cambios!** 🔍
