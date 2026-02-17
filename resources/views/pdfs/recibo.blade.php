<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibo de Pago - {{ $pago->numero_recibo }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #333;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .info-section {
            margin-bottom: 20px;
        }
        .info-section h3 {
            background-color: #f0f0f0;
            padding: 8px;
            margin: 10px 0 5px 0;
            border-left: 4px solid #333;
        }
        .info-row {
            display: table;
            width: 100%;
            margin: 5px 0;
        }
        .info-label {
            display: table-cell;
            width: 180px;
            font-weight: bold;
            color: #555;
        }
        .info-value {
            display: table-cell;
            color: #333;
        }
        .amount-box {
            background-color: #f9f9f9;
            border: 2px solid #333;
            padding: 15px;
            margin: 20px 0;
            text-align: center;
        }
        .amount-box .label {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        .amount-box .amount {
            font-size: 28px;
            font-weight: bold;
            color: #333;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ccc;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
        .signature {
            margin-top: 60px;
            text-align: center;
        }
        .signature-line {
            width: 250px;
            margin: 0 auto;
            border-top: 1px solid #333;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>RECIBO DE PAGO</h1>
        <p>Sistema de Control de Créditos y Cuentas por Cobrar</p>
        <p>{{ $pago->numero_recibo }}</p>
    </div>

    <div class="info-section">
        <h3>Información del Cliente</h3>
        <div class="info-row">
            <div class="info-label">Nombre:</div>
            <div class="info-value">{{ $cliente->nombre_completo }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">DNI:</div>
            <div class="info-value">{{ $cliente->dni }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Teléfono:</div>
            <div class="info-value">{{ $cliente->telefono }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Dirección:</div>
            <div class="info-value">{{ $cliente->direccion }}, {{ $cliente->ciudad }}</div>
        </div>
    </div>

    <div class="info-section">
        <h3>Información del Crédito</h3>
        <div class="info-row">
            <div class="info-label">Número de Crédito:</div>
            <div class="info-value">{{ $credito->numero_credito }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Monto Total del Crédito:</div>
            <div class="info-value">S/ {{ number_format($credito->monto_total, 2) }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Saldo Pendiente:</div>
            <div class="info-value">S/ {{ number_format($credito->saldo_pendiente, 2) }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Estado:</div>
            <div class="info-value">{{ strtoupper($credito->estado) }}</div>
        </div>
    </div>

    <div class="amount-box">
        <div class="label">Monto Pagado</div>
        <div class="amount">S/ {{ number_format($pago->monto, 2) }}</div>
    </div>

    <div class="info-section">
        <h3>Detalles del Pago</h3>
        <div class="info-row">
            <div class="info-label">Fecha de Pago:</div>
            <div class="info-value">{{ $pago->fecha_pago->format('d/m/Y H:i') }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Método de Pago:</div>
            <div class="info-value">{{ strtoupper($pago->metodo_pago) }}</div>
        </div>
        @if($pago->referencia_pago)
        <div class="info-row">
            <div class="info-label">Referencia:</div>
            <div class="info-value">{{ $pago->referencia_pago }}</div>
        </div>
        @endif
        <div class="info-row">
            <div class="info-label">Recibido por:</div>
            <div class="info-value">{{ $usuario->name }}</div>
        </div>
        @if($pago->observaciones)
        <div class="info-row">
            <div class="info-label">Observaciones:</div>
            <div class="info-value">{{ $pago->observaciones }}</div>
        </div>
        @endif
    </div>

    <div class="signature">
        <p>_________________________________</p>
        <p><strong>Firma del Receptor</strong></p>
    </div>

    <div class="footer">
        <p>Este documento es un comprobante válido de pago</p>
        <p>Generado el {{ now()->format('d/m/Y H:i:s') }}</p>
    </div>
</body>
</html>
