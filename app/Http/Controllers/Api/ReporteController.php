<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Credito;
use App\Models\Pago;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ReporteExport;

class ReporteController extends Controller
{
    public function carteraTotal()
    {
        $cartera = Credito::activos()
            ->sum('saldo_pendiente');

        $porEstado = Credito::activos()
            ->select('estado', DB::raw('SUM(saldo_pendiente) as total'))
            ->groupBy('estado')
            ->get();

        $totalCreditos = Credito::activos()->count();

        return response()->json([
            'cartera_total' => $cartera,
            'total_creditos' => $totalCreditos,
            'por_estado' => $porEstado,
        ]);
    }

    public function carteraVencida()
    {
        $carteraVencida = Credito::vencidos()
            ->sum('saldo_pendiente');

        $creditosVencidos = Credito::vencidos()
            ->with(['cliente'])
            ->orderBy('fecha_vencimiento')
            ->get()
            ->map(function ($credito) {
                return [
                    'credito_id' => $credito->id,
                    'numero_credito' => $credito->numero_credito,
                    'cliente' => $credito->cliente->nombre_completo,
                    'monto_total' => $credito->monto_total,
                    'saldo_pendiente' => $credito->saldo_pendiente,
                    'fecha_vencimiento' => $credito->fecha_vencimiento,
                    'dias_vencidos' => $credito->dias_vencidos,
                ];
            });

        return response()->json([
            'cartera_vencida' => $carteraVencida,
            'total_creditos_vencidos' => $creditosVencidos->count(),
            'creditos' => $creditosVencidos,
        ]);
    }

    public function flujoCaja(Request $request)
    {
        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        $fechaInicio = Carbon::parse($request->fecha_inicio)->startOfDay();
        $fechaFin = Carbon::parse($request->fecha_fin)->endOfDay();

        // Créditos otorgados en el período
        $creditosOtorgados = Credito::whereBetween('fecha_credito', [$fechaInicio, $fechaFin])
            ->sum('monto_total');

        // Pagos recibidos en el período
        $pagosRecibidos = Pago::whereBetween('fecha_pago', [$fechaInicio, $fechaFin])
            ->sum('monto');

        // Pagos por método
        $pagosPorMetodo = Pago::whereBetween('fecha_pago', [$fechaInicio, $fechaFin])
            ->select('metodo_pago', DB::raw('SUM(monto) as total'))
            ->groupBy('metodo_pago')
            ->get();

        // Flujo neto
        $flujoNeto = $pagosRecibidos - $creditosOtorgados;

        return response()->json([
            'periodo' => [
                'fecha_inicio' => $fechaInicio->format('Y-m-d'),
                'fecha_fin' => $fechaFin->format('Y-m-d'),
            ],
            'creditos_otorgados' => $creditosOtorgados,
            'pagos_recibidos' => $pagosRecibidos,
            'flujo_neto' => $flujoNeto,
            'pagos_por_metodo' => $pagosPorMetodo,
        ]);
    }

    public function clientesMorosos()
    {
        $clientes = Cliente::whereHas('creditosVencidos')
            ->with(['creditosVencidos'])
            ->get()
            ->map(function ($cliente) {
                $deudaVencida = $cliente->creditosVencidos->sum('saldo_pendiente');
                $creditosVencidos = $cliente->creditosVencidos->count();

                return [
                    'cliente_id' => $cliente->id,
                    'codigo_cliente' => $cliente->codigo_cliente,
                    'nombre_completo' => $cliente->nombre_completo,
                    'telefono' => $cliente->telefono,
                    'deuda_vencida' => $deudaVencida,
                    'creditos_vencidos' => $creditosVencidos,
                    'dias_vencido_maximo' => $cliente->creditosVencidos->max('dias_vencidos'),
                ];
            })
            ->sortByDesc('deuda_vencida')
            ->values();

        return response()->json([
            'total_clientes_morosos' => $clientes->count(),
            'deuda_total_vencida' => $clientes->sum('deuda_vencida'),
            'clientes' => $clientes,
        ]);
    }

    public function cobranzaMensual(Request $request)
    {
        $request->validate([
            'mes' => 'required|integer|min:1|max:12',
            'anio' => 'required|integer|min:2020',
        ]);

        $mes = $request->mes;
        $anio = $request->anio;

        $fechaInicio = Carbon::create($anio, $mes, 1)->startOfMonth();
        $fechaFin = Carbon::create($anio, $mes, 1)->endOfMonth();

        // Pagos del mes
        $pagosMes = Pago::whereBetween('fecha_pago', [$fechaInicio, $fechaFin])
            ->sum('monto');

        // Pagos por día
        $pagosPorDia = Pago::whereBetween('fecha_pago', [$fechaInicio, $fechaFin])
            ->select(DB::raw('DATE(fecha_pago) as fecha'), DB::raw('SUM(monto) as total'))
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->get();

        // Pagos por cobrador
        $pagosPorCobrador = Pago::whereBetween('fecha_pago', [$fechaInicio, $fechaFin])
            ->join('users', 'pagos.usuario_id', '=', 'users.id')
            ->select('users.name', DB::raw('SUM(pagos.monto) as total'))
            ->groupBy('users.id', 'users.name')
            ->get();

        return response()->json([
            'periodo' => [
                'mes' => $mes,
                'anio' => $anio,
            ],
            'total_cobranza' => $pagosMes,
            'pagos_por_dia' => $pagosPorDia,
            'pagos_por_cobrador' => $pagosPorCobrador,
        ]);
    }

    public function exportarExcel(Request $request)
    {
        $request->validate([
            'tipo' => 'required|in:creditos,pagos,clientes,cartera_vencida',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        $tipo = $request->tipo;
        $nombreArchivo = $tipo . '_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(
            new ReporteExport($tipo, $request->all()),
            $nombreArchivo
        );
    }
    public function cobranzaHistorico(Request $request)
    {
        $request->validate([
            'meses' => 'nullable|integer|min:1|max:24',
        ]);

        $meses = $request->input('meses', 6);
        $resultado = [];

        for ($i = $meses - 1; $i >= 0; $i--) {
            $fecha = Carbon::now()->subMonths($i);
            $inicio = $fecha->copy()->startOfMonth();
            $fin    = $fecha->copy()->endOfMonth();

            $cobrado = Pago::whereBetween('fecha_pago', [$inicio, $fin])
                ->sum('monto');

            $emitido = Credito::whereBetween('fecha_credito', [$inicio, $fin])
                ->sum('monto_total');

            $resultado[] = [
                'mes'     => $fecha->locale('es')->isoFormat('MMM'),   // "ene", "feb"…
                'mes_num' => (int) $fecha->format('m'),
                'anio'    => (int) $fecha->format('Y'),
                'cobrado' => (float) $cobrado,
                'emitido' => (float) $emitido,
            ];
        }

        return response()->json([
            'meses'  => $meses,
            'data'   => $resultado,
        ]);
    }
}
