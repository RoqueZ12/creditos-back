<?php

use App\Http\Controllers\Api\AuditoriaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\CreditoController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PagoController;
use App\Http\Controllers\Api\ReporteController;
use Illuminate\Support\Facades\Route;

// ============================================
// RUTAS PÚBLICAS
// ============================================
Route::post('/login', [AuthController::class, 'login'])->name('login');

// ============================================
// RUTAS PROTEGIDAS
// ============================================
Route::middleware('auth:sanctum')->group(function () {

    // ========================================
    // AUTH
    // ========================================
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // ========================================
    // CLIENTES
    // ========================================
    Route::apiResource('clientes', ClienteController::class);
    Route::get('/clientes/{cliente}/estado-cuenta', [ClienteController::class, 'estadoCuenta']);
    Route::get('/clientes/{cliente}/historial-creditos', [ClienteController::class, 'historialCreditos']);

    // ========================================
    // CRÉDITOS
    // IMPORTANTE: rutas específicas ANTES del apiResource
    // ========================================

    // Rutas específicas (deben ir ANTES de apiResource para evitar conflictos)
    Route::get('/creditos-vencimientos-proximos', [CreditoController::class, 'vencimientosProximos']);
    Route::get('/creditos-vencidos', [CreditoController::class, 'vencidos']);
    Route::patch('/creditos/marcar-vencidos', [CreditoController::class, 'marcarVencidos']);  // ⭐ NUEVO

    // Rutas resource
    Route::apiResource('creditos', CreditoController::class);

    // Rutas sobre instancia específica (van después del resource)
    Route::patch('/creditos/{credito}/cancelar', [CreditoController::class, 'cancelar']);
    Route::get('/creditos/{credito}/estado-cuenta', [CreditoController::class, 'estadoCuenta']); // ⭐ NUEVO

    // ========================================
    // PAGOS - ORDEN CRÍTICO: ESPECÍFICAS ANTES DE RESOURCE
    // ========================================
    Route::get('/pagos/cuotas-pendientes/{credito_id}', [PagoController::class, 'cuotasPendientes']);
    Route::post('/pagos/simular', [PagoController::class, 'simular']);
    Route::get('/pagos/historial/{credito_id}', [PagoController::class, 'historial']);
    Route::get('/pagos/{pago}/desglose', [PagoController::class, 'desglose']);
    Route::post('/pagos/{pago}/anular', [PagoController::class, 'anular']);
    Route::get('/pagos/{pago}/recibo-pdf', [PagoController::class, 'reciboPdf']);

    Route::apiResource('pagos', PagoController::class);

    // ========================================
    // REPORTES
    // ========================================
    Route::prefix('reportes')->group(function () {
        Route::get('/cartera-total', [ReporteController::class, 'carteraTotal']);
        Route::get('/cartera-vencida', [ReporteController::class, 'carteraVencida']);
        Route::get('/flujo-caja', [ReporteController::class, 'flujoCaja']);
        Route::get('/clientes-morosos', [ReporteController::class, 'clientesMorosos']);
        Route::get('/cobranza-mensual', [ReporteController::class, 'cobranzaMensual']);
        Route::post('/exportar-excel', [ReporteController::class, 'exportarExcel']);
        Route::get('/cobranza-historico', [ReporteController::class, 'cobranzaHistorico']);
    });

    // ========================================
    // DASHBOARD
    // ========================================
    Route::prefix('dashboard')->group(function () {
        Route::get('/kpis', [DashboardController::class, 'kpis']);
        Route::get('/graficas', [DashboardController::class, 'graficas']);
    });

    // ========================================
    // AUDITORÍA
    // ========================================
    Route::prefix('auditoria')->group(function () {
        Route::get('/', [AuditoriaController::class, 'index']);
        Route::get('/{modelo_type}/{modelo_id}', [AuditoriaController::class, 'show']);
    });
});
