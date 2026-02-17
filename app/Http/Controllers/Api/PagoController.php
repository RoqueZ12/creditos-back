<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PagoRequest;
use App\Http\Resources\PagoResource;
use App\Models\Pago;
use App\Services\PagoService;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class PagoController extends Controller
{
    protected $pagoService;

    public function __construct(PagoService $pagoService)
    {
        $this->pagoService = $pagoService;
    }

    public function index(Request $request)
    {
        $query = Pago::with(['credito.cliente', 'usuario']);

        // Filtro por crédito
        if ($request->has('credito_id')) {
            $query->byCredito($request->credito_id);
        }

        // Filtro por cliente
        if ($request->has('cliente_id')) {
            $query->byCliente($request->cliente_id);
        }

        // Filtro por método de pago
        if ($request->has('metodo_pago')) {
            $query->byMetodoPago($request->metodo_pago);
        }

        // Filtro por rango de fechas
        if ($request->has('fecha_desde') && $request->has('fecha_hasta')) {
            $query->byFechaRange($request->fecha_desde, $request->fecha_hasta);
        }

        // Búsqueda por número de recibo
        if ($request->has('numero_recibo')) {
            $query->where('numero_recibo', 'ILIKE', "%{$request->numero_recibo}%");
        }

        // Filtro por estado (nuevo)
        if ($request->has('estado')) {
            if ($request->estado === 'aplicado') {
                $query->aplicados();
            } elseif ($request->estado === 'anulado') {
                $query->anulados();
            }
        }

        // Ordenamiento
        $sortBy = $request->get('sort_by', 'fecha_pago');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 15);
        $pagos = $query->paginate($perPage);

        return PagoResource::collection($pagos);
    }

    public function store(PagoRequest $request)
    {
        try {
            $pago = $this->pagoService->registrar(
                $request->validated(),
                $request->user()->id
            );

            // ✅ CRÍTICO: Cargar relaciones antes de retornar
            $pago->load([
                'credito.cliente',
                'usuario',
                'detallesCuotas.cuota'
            ]);

            return new PagoResource($pago);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function show(Pago $pago)
    {
        return new PagoResource($pago->load([
            'credito.cliente',
            'usuario',
            'detallesCuotas.cuota',
            'usuarioAnula'
        ]));
    }

    /**
     * NUEVO: Obtener cuotas pendientes de un crédito con mora actualizada
     * GET /api/pagos/cuotas-pendientes/{credito_id}
     */
    public function cuotasPendientes(Request $request, int $creditoId)
    {
        try {
            $resumen = $this->pagoService->obtenerCuotasPendientes($creditoId);

            return response()->json($resumen);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * NUEVO: Simular cómo se distribuiría un pago sin aplicarlo
     * POST /api/pagos/simular
     */
    public function simular(Request $request)
    {
        $request->validate([
            'credito_id' => 'required|exists:creditos,id',
            'monto' => 'required|numeric|min:0.01',
        ]);

        try {
            $simulacion = $this->pagoService->simularPago(
                $request->credito_id,
                $request->monto
            );

            return response()->json($simulacion);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * NUEVO: Obtener historial de pagos de un crédito
     * GET /api/pagos/historial/{credito_id}
     */
    public function historial(int $creditoId)
    {
        try {
            $historial = $this->pagoService->obtenerHistorial($creditoId);

            return response()->json([
                'data' => $historial,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * NUEVO: Obtener desglose detallado de un pago
     * GET /api/pagos/{pago}/desglose
     */
    public function desglose(Pago $pago)
    {
        $pago->load(['detallesCuotas.cuota', 'credito']);

        return response()->json([
            'pago' => [
                'id' => $pago->id,
                'numero_recibo' => $pago->numero_recibo,
                'fecha_pago' => $pago->fecha_pago->format('Y-m-d H:i:s'),
                'monto_total' => $pago->monto_total,
                'estado' => $pago->estado,
            ],
            'distribucion_global' => [
                'mora' => $pago->monto_a_mora,
                'interes' => $pago->monto_a_interes,
                'capital' => $pago->monto_a_capital,
            ],
            'desglose_por_cuota' => $pago->getDesglose(),
            'credito' => [
                'numero_credito' => $pago->credito->numero_credito,
                'saldo_anterior' => $pago->saldo_credito_posterior + $pago->monto_total,
                'saldo_posterior' => $pago->saldo_credito_posterior,
            ],
        ]);
    }

    /**
     * NUEVO: Anular un pago
     * POST /api/pagos/{pago}/anular
     */
    public function anular(Request $request, Pago $pago)
    {
        $request->validate([
            'motivo' => 'required|string|min:10|max:500',
        ]);

        try {
            // Verificar que el pago no esté ya anulado
            if ($pago->estado === 'anulado') {
                return response()->json([
                    'message' => 'El pago ya está anulado',
                ], 422);
            }

            $pago->anular($request->user()->id, $request->motivo);

            return response()->json([
                'message' => 'Pago anulado exitosamente',
                'pago' => new PagoResource($pago->fresh([
                    'credito.cliente',
                    'usuario',
                    'usuarioAnula'
                ])),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Generar PDF del recibo con desglose completo
     */
    public function reciboPdf(Pago $pago)
    {
        $pago->load([
            'credito.cliente',
            'usuario',
            'detallesCuotas.cuota'
        ]);

        $data = [
            'pago' => $pago,
            'credito' => $pago->credito,
            'cliente' => $pago->credito->cliente,
            'usuario' => $pago->usuario,
            'desglose' => $pago->getDesglose(),
        ];

        $pdf = Pdf::loadView('pdfs.recibo', $data);

        return $pdf->download("recibo-{$pago->numero_recibo}.pdf");
    }
}
