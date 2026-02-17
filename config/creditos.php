<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configuración de Créditos
    |--------------------------------------------------------------------------
    |
    | Parámetros de negocio para el otorgamiento y gestión de créditos
    |
    */

    // Montos
    'monto_minimo' => env('CREDITO_MONTO_MINIMO', 100.00),
    'monto_maximo' => env('CREDITO_MONTO_MAXIMO', 50000.00),
    'porcentaje_maximo_limite' => env('CREDITO_PORCENTAJE_MAX_LIMITE', 0.80), // 80%

    // Plazos permitidos (en días)
    'plazos_permitidos' => [7, 15, 30, 45, 60, 90, 120, 180, 365],

    // Límites de créditos
    'max_creditos_simultaneos' => env('CREDITO_MAX_SIMULTANEOS', 3),
    'permitir_con_vencidos' => env('CREDITO_PERMITIR_CON_VENCIDOS', false),
    'dias_mora_maximos' => env('CREDITO_DIAS_MORA_MAXIMOS', 30),

    // Capacidad de pago
    'porcentaje_compromiso_maximo' => env('CREDITO_PORCENTAJE_COMPROMISO', 0.30), // 30%

    // Tasas de interés base (anual)
    'tasas_base' => [
        'hasta_30_dias' => 2.0,
        'hasta_60_dias' => 3.0,
        'hasta_90_dias' => 4.0,
        'hasta_180_dias' => 5.0,
        'mas_180_dias' => 6.0,
    ],

    // Tasa de mora (diaria)
    'tasa_mora_diaria' => env('CREDITO_TASA_MORA_DIARIA', 0.05), // 0.05% diario

    // Score crediticio
    'score_minimo_aprobacion' => env('CREDITO_SCORE_MINIMO', 40),
    'score_excelente' => 80,
    'score_bueno' => 60,
    'score_regular' => 40,

    // Descuentos/incrementos por score
    'descuento_score_excelente' => 0.20, // 20% descuento en tasa
    'incremento_score_regular' => 0.20, // 20% incremento en tasa
    'incremento_score_malo' => 0.50, // 50% incremento en tasa

    // Periodicidades permitidas
    'periodicidades' => ['diario', 'semanal', 'quincenal', 'mensual'],

    // Sistemas de amortización
    'sistemas_amortizacion' => ['frances', 'aleman', 'americano'],

    // Días de gracia por defecto
    'dias_gracia_default' => 0,

    // Prefijos
    'numero_prefijo' => env('CREDITO_NUMERO_PREFIJO', 'CRD'),
];
