<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Credito;
use App\Models\Pago;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function kpis()
    {
        // Total de clientes activos
        $totalClientes = Cliente::activos()->count();
        $clientesConDeuda = Cliente::conDeuda()->count();

        // Cartera total
        $carteraTotal = Credito::activos()->sum('saldo_pendiente');
        
        // Cartera vencida
        $carteraVencida = Credito::vencidos()->sum('saldo_pendiente');
        
        // Créditos por estado
        $creditosPorEstado = Credito::select('estado', DB::raw('COUNT(*) as cantidad'))
            ->groupBy('estado')
            ->get()
            ->pluck('cantidad', 'estado');

        // Pagos del mes actual
        $pagosMesActual = Pago::whereMonth('fecha_pago', now()->month)
            ->whereYear('fecha_pago', now()->year)
            ->sum('monto');

        // Créditos otorgados este mes
        $creditosMesActual = Credito::whereMonth('fecha_credito', now()->month)
            ->whereYear('fecha_credito', now()->year)
            ->sum('monto_total');

        // Tasa de morosidad
        $tasaMorosidad = $carteraTotal > 0 
            ? round(($carteraVencida / $carteraTotal) * 100, 2)
            : 0;

        // Créditos próximos a vencer (próximos 7 días)
        $proximosVencer = Credito::proximosVencer(7)->count();

        return response()->json([
            'clientes' => [
                'total' => $totalClientes,
                'con_deuda' => $clientesConDeuda,
            ],
            'cartera' => [
                'total' => $carteraTotal,
                'vencida' => $carteraVencida,
                'tasa_morosidad' => $tasaMorosidad,
            ],
            'creditos' => [
                'por_estado' => $creditosPorEstado,
                'mes_actual' => $creditosMesActual,
                'proximos_vencer' => $proximosVencer,
            ],
            'pagos' => [
                'mes_actual' => $pagosMesActual,
            ],
        ]);
    }

    public function graficas()
    {
        // Evolución de cartera últimos 6 meses
        $evolucionCartera = [];
        for ($i = 5; $i >= 0; $i--) {
            $fecha = now()->subMonths($i);
            $mes = $fecha->format('Y-m');
            
            $cartera = Credito::where('fecha_credito', '<=', $fecha->endOfMonth())
                ->activos()
                ->sum('saldo_pendiente');
            
            $evolucionCartera[] = [
                'mes' => $mes,
                'cartera' => $cartera,
            ];
        }

        // Pagos por mes últimos 6 meses
        $pagosPorMes = [];
        for ($i = 5; $i >= 0; $i--) {
            $fecha = now()->subMonths($i);
            $mes = $fecha->format('Y-m');
            
            $total = Pago::whereYear('fecha_pago', $fecha->year)
                ->whereMonth('fecha_pago', $fecha->month)
                ->sum('monto');
            
            $pagosPorMes[] = [
                'mes' => $mes,
                'total' => $total,
            ];
        }

        // Distribución de créditos por estado
        $distribucionEstados = Credito::select('estado', DB::raw('COUNT(*) as cantidad'))
            ->groupBy('estado')
            ->get();

        // Top 10 clientes con mayor deuda
        $topDeudores = Cliente::select('clientes.*')
            ->where('total_deuda', '>', 0)
            ->orderBy('total_deuda', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($cliente) {
                return [
                    'nombre' => $cliente->nombre_completo,
                    'deuda' => $cliente->total_deuda,
                ];
            });

        // Cobranza diaria del mes actual
        $cobranzaDiaria = Pago::whereMonth('fecha_pago', now()->month)
            ->whereYear('fecha_pago', now()->year)
            ->select(DB::raw('DATE(fecha_pago) as fecha'), DB::raw('SUM(monto) as total'))
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->get();

        return response()->json([
            'evolucion_cartera' => $evolucionCartera,
            'pagos_por_mes' => $pagosPorMes,
            'distribucion_estados' => $distribucionEstados,
            'top_deudores' => $topDeudores,
            'cobranza_diaria' => $cobranzaDiaria,
        ]);
    }
}
