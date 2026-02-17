<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::query();

        // Búsqueda
        if ($request->has('search')) {
            $query->search($request->search);
        }

        // Filtro por estado
        if ($request->has('estado')) {
            $query->where('estado', $request->estado);
        }

        // Filtro por ciudad
        if ($request->has('ciudad')) {
            $query->where('ciudad', 'ILIKE', "%{$request->ciudad}%");
        }

        // Filtro clientes con deuda
        if ($request->boolean('con_deuda')) {
            $query->conDeuda();
        }

        // Ordenamiento
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 15);
        $clientes = $query->paginate($perPage);

        return ClienteResource::collection($clientes);
    }

    public function store(ClienteRequest $request)
    {
        $data = $request->validated();
        
        // Generar código de cliente único
        $data['codigo_cliente'] = $this->generarCodigoCliente();
        
        // Inicializar crédito disponible igual al límite
        $data['credito_disponible'] = $data['limite_credito'];
        
        $cliente = Cliente::create($data);

        return new ClienteResource($cliente);
    }

    public function show(Cliente $cliente)
    {
        return new ClienteResource($cliente->load(['creditos', 'creditosActivos']));
    }

    public function update(ClienteRequest $request, Cliente $cliente)
    {
        $data = $request->validated();
        
        // Si cambia el límite de crédito, ajustar el disponible proporcionalmente
        if (isset($data['limite_credito']) && $data['limite_credito'] != $cliente->limite_credito) {
            $creditoUtilizado = $cliente->limite_credito - $cliente->credito_disponible;
            $nuevoDisponible = $data['limite_credito'] - $creditoUtilizado;
            
            if ($nuevoDisponible < 0) {
                return response()->json([
                    'message' => 'El nuevo límite de crédito es insuficiente para la deuda actual',
                    'errors' => [
                        'limite_credito' => ['El límite debe ser al menos ' . $creditoUtilizado]
                    ]
                ], 422);
            }
            
            $data['credito_disponible'] = $nuevoDisponible;
        }
        
        $cliente->update($data);

        return new ClienteResource($cliente);
    }

    public function destroy(Cliente $cliente)
    {
        // No permitir eliminar si tiene créditos activos
        if ($cliente->creditosActivos()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un cliente con créditos activos',
            ], 422);
        }

        $cliente->delete();

        return response()->json([
            'message' => 'Cliente eliminado exitosamente',
        ]);
    }

    public function estadoCuenta(Cliente $cliente)
    {
        $creditos = $cliente->creditos()
            ->with(['pagos'])
            ->orderBy('fecha_credito', 'desc')
            ->get();

        $resumen = [
            'cliente' => new ClienteResource($cliente),
            'limite_credito' => $cliente->limite_credito,
            'credito_disponible' => $cliente->credito_disponible,
            'total_deuda' => $cliente->total_deuda,
            'creditos_activos' => $cliente->creditosActivos()->count(),
            'creditos_vencidos' => $cliente->creditosVencidos()->count(),
            'creditos' => $creditos->map(function ($credito) {
                return [
                    'id' => $credito->id,
                    'numero_credito' => $credito->numero_credito,
                    'monto_total' => $credito->monto_total,
                    'saldo_pendiente' => $credito->saldo_pendiente,
                    'fecha_credito' => $credito->fecha_credito,
                    'fecha_vencimiento' => $credito->fecha_vencimiento,
                    'estado' => $credito->estado,
                    'dias_vencidos' => $credito->dias_vencidos,
                    'total_pagos' => $credito->pagos->count(),
                    'monto_pagado' => $credito->monto_total - $credito->saldo_pendiente,
                ];
            }),
        ];

        return response()->json($resumen);
    }

    public function historialCreditos(Cliente $cliente)
    {
        $creditos = $cliente->creditos()
            ->with(['usuario', 'pagos.usuario'])
            ->orderBy('fecha_credito', 'desc')
            ->get();

        return response()->json([
            'cliente' => new ClienteResource($cliente),
            'creditos' => $creditos,
        ]);
    }

    private function generarCodigoCliente(): string
    {
        $ultimoCliente = Cliente::withTrashed()
            ->orderBy('id', 'desc')
            ->first();
        
        if ($ultimoCliente && preg_match('/CLI-(\d+)/', $ultimoCliente->codigo_cliente, $matches)) {
            $nuevoNumero = (int)$matches[1] + 1;
        } else {
            $nuevoNumero = 1;
        }
        
        return sprintf('CLI-%05d', $nuevoNumero);
    }
}
