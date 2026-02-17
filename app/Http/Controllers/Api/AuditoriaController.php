<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActividadLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    private const MODELO_MAP = [
        'clientes' => \App\Models\Cliente::class,
        'creditos' => \App\Models\Credito::class,
        'pagos' => \App\Models\Pago::class,
    ];

    public function index(Request $request): JsonResponse
    {
        $query = ActividadLog::with('usuario:id,name,email,role')
            ->orderBy('created_at', 'desc');

        if ($request->filled('modelo_type')) {
            $modeloType = self::resolveModeloType($request->modelo_type);
            if ($modeloType) {
                $query->where('modelo_type', $modeloType);
            }
        }

        if ($request->filled('modelo_id')) {
            $query->where('modelo_id', $request->modelo_id);
        }

        if ($request->filled('accion')) {
            $query->where('accion', $request->accion);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('created_at', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $request->fecha_hasta);
        }

        $perPage = min((int) $request->get('per_page', 15), 100);
        $logs = $query->paginate($perPage);

        return response()->json($logs);
    }

    public function show(string $modeloType, int $modeloId): JsonResponse
    {
        $modeloTypeResolved = self::resolveModeloType($modeloType);
        if (!$modeloTypeResolved) {
            return response()->json([
                'message' => 'Tipo de modelo no válido. Use: clientes, creditos o pagos',
            ], 422);
        }

        $logs = ActividadLog::with('usuario:id,name,email,role')
            ->where('modelo_type', $modeloTypeResolved)
            ->where('modelo_id', $modeloId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $logs,
        ]);
    }

    private static function resolveModeloType(string $value): ?string
    {
        return self::MODELO_MAP[$value] ?? (class_exists($value) ? $value : null);
    }
}
