<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreditoRequest;
use App\Http\Resources\CreditoResource;
use App\Models\Credito;
use App\Services\CreditoService;
use Illuminate\Http\Request;

class CreditoController extends Controller
{
    protected $creditoService;

    public function __construct(CreditoService $creditoService)
    {
        $this->creditoService = $creditoService;
    }

    public function index(Request $request)
    {
        $query = Credito::with(['cliente', 'usuario']);

        if ($request->has('cliente_id')) {
            $query->byCliente($request->cliente_id);
        }

        if ($request->has('estado')) {
            $query->byEstado($request->estado);
        }

        if ($request->has('fecha_vencimiento_desde')) {
            $query->where('fecha_vencimiento', '>=', $request->fecha_vencimiento_desde);
        }

        if ($request->has('fecha_vencimiento_hasta')) {
            $query->where('fecha_vencimiento', '<=', $request->fecha_vencimiento_hasta);
        }

        if ($request->has('fecha_desde')) {
            $query->where('fecha_credito', '>=', $request->fecha_desde);
        }

        if ($request->has('fecha_hasta')) {
            $query->where('fecha_credito', '<=', $request->fecha_hasta);
        }

        if ($request->has('numero_credito')) {
            $query->where('numero_credito', 'ILIKE', "%{$request->numero_credito}%");
        }

        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 15);
        $creditos = $query->paginate($perPage);

        return CreditoResource::collection($creditos);
    }

    public function store(CreditoRequest $request)
    {
        try {
            $credito = $this->creditoService->crear(
                $request->validated(),
                $request->user()->id
            );

            return (new CreditoResource($credito))
                ->response()
                ->setStatusCode(201);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'tipo'    => 'validacion_negocio',
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function show(Credito $credito)
    {
        return new CreditoResource($credito->load(['cliente', 'usuario', 'pagos.usuario']));
    }

    public function update(CreditoRequest $request, Credito $credito)
    {
        try {
            $creditoActualizado = $this->creditoService->actualizar(
                $credito,
                $request->validated()
            );

            return new CreditoResource($creditoActualizado);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function destroy(Credito $credito)
    {
        if ($credito->pagos()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un crédito que ya tiene pagos registrados',
            ], 422);
        }

        $cliente = $credito->cliente;
        $cliente->restaurarCreditoDisponible($credito->saldo_pendiente);

        $credito->delete();

        // Actualizar score y riesgo del cliente
        $cliente->actualizarIndicadores();

        return response()->json([
            'message' => 'Crédito eliminado exitosamente',
        ]);
    }

    public function cancelar(Credito $credito)
    {
        try {
            $this->creditoService->cancelar($credito);

            return response()->json([
                'message' => 'Crédito cancelado exitosamente',
                'credito' => new CreditoResource($credito->fresh()),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function vencimientosProximos(Request $request)
    {
        $dias = $request->get('dias', 7);
        $creditos = $this->creditoService->obtenerProximosVencer($dias);

        return CreditoResource::collection($creditos);
    }

    public function vencidos()
    {
        $creditos = $this->creditoService->obtenerVencidos();

        return CreditoResource::collection($creditos);
    }

    /**
     * Obtener estado de cuenta completo de un crédito
     */
    public function estadoCuenta(Credito $credito)
    {
        return response()->json([
            'data' => $credito->load(['cliente', 'garantias'])->getEstadoCuenta(),
        ]);
    }

    /**
     * Marcar créditos vencidos automáticamente.
     * Busca créditos con fecha_vencimiento pasada que aún no estén marcados como vencidos.
     */
    public function marcarVencidos()
    {
        $creditos = Credito::whereIn('estado', ['pendiente', 'parcial'])
            ->where('fecha_vencimiento', '<', now())
            ->get();

        $actualizados = 0;

        foreach ($creditos as $credito) {
            $credito->update(['estado' => 'vencido']);

            // Actualizar indicadores del cliente afectado
            $credito->cliente->actualizarIndicadores();

            $actualizados++;
        }

        return response()->json([
            'message'      => "{$actualizados} crédito(s) marcados como vencidos",
            'actualizados' => $actualizados,
        ]);
    }
}
