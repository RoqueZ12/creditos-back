<?php

namespace App\Services;

use App\Models\Recordatorio;
use App\Models\Credito;
use App\Jobs\EnviarRecordatorio;
use Carbon\Carbon;

class RecordatorioService
{
    public function crearRecordatoriosPrevios(): int
    {
        $diasPrevios = config('app.credito_dias_recordatorio_previo', 3);
        $fechaObjetivo = now()->addDays($diasPrevios)->startOfDay();
        
        $creditos = Credito::whereIn('estado', ['pendiente', 'parcial'])
            ->whereDate('fecha_vencimiento', $fechaObjetivo)
            ->whereDoesntHave('recordatorios', function ($q) {
                $q->where('tipo', 'previo');
            })
            ->with('cliente')
            ->get();
        
        $contador = 0;
        foreach ($creditos as $credito) {
            $this->crearRecordatorio($credito, 'previo');
            $contador++;
        }
        
        return $contador;
    }

    public function crearRecordatoriosVencimiento(): int
    {
        $creditos = Credito::whereIn('estado', ['pendiente', 'parcial'])
            ->whereDate('fecha_vencimiento', now())
            ->whereDoesntHave('recordatorios', function ($q) {
                $q->where('tipo', 'vencimiento')
                  ->whereDate('created_at', now());
            })
            ->with('cliente')
            ->get();
        
        $contador = 0;
        foreach ($creditos as $credito) {
            $this->crearRecordatorio($credito, 'vencimiento');
            $contador++;
        }
        
        return $contador;
    }

    public function crearRecordatoriosMoratorios(): int
    {
        $diasMoratorio = config('app.credito_dias_recordatorio_moratorio', 7);
        $fechaMoratorio = now()->subDays($diasMoratorio)->startOfDay();
        
        $creditos = Credito::where('estado', 'vencido')
            ->whereDate('fecha_vencimiento', $fechaMoratorio)
            ->whereDoesntHave('recordatorios', function ($q) {
                $q->where('tipo', 'moratorio');
            })
            ->with('cliente')
            ->get();
        
        $contador = 0;
        foreach ($creditos as $credito) {
            $this->crearRecordatorio($credito, 'moratorio');
            $contador++;
        }
        
        return $contador;
    }

    private function crearRecordatorio(Credito $credito, string $tipo): Recordatorio
    {
        $mensaje = $this->generarMensaje($credito, $tipo);
        
        $recordatorio = Recordatorio::create([
            'credito_id' => $credito->id,
            'tipo' => $tipo,
            'fecha_envio' => now(),
            'canal' => $credito->cliente->email ? 'email' : 'sistema',
            'mensaje' => $mensaje,
            'enviado' => false,
        ]);
        
        // Despachar job para enviar el recordatorio
        EnviarRecordatorio::dispatch($recordatorio);
        
        return $recordatorio;
    }

    private function generarMensaje(Credito $credito, string $tipo): string
    {
        $cliente = $credito->cliente;
        $nombreCliente = $cliente->nombre_completo;
        
        switch ($tipo) {
            case 'previo':
                $diasRestantes = $credito->dias_para_vencer;
                return "Estimado/a {$nombreCliente}, le recordamos que su crédito {$credito->numero_credito} " .
                       "vence en {$diasRestantes} días. Saldo pendiente: S/ " . number_format($credito->saldo_pendiente, 2);
            
            case 'vencimiento':
                return "Estimado/a {$nombreCliente}, su crédito {$credito->numero_credito} vence HOY. " .
                       "Saldo pendiente: S/ " . number_format($credito->saldo_pendiente, 2) . ". " .
                       "Por favor, realice su pago a la brevedad.";
            
            case 'moratorio':
                $diasVencidos = abs($credito->dias_vencidos);
                return "Estimado/a {$nombreCliente}, su crédito {$credito->numero_credito} se encuentra VENCIDO " .
                       "desde hace {$diasVencidos} días. Saldo pendiente: S/ " . number_format($credito->saldo_pendiente, 2) . ". " .
                       "Solicitamos regularizar su situación a la brevedad.";
            
            default:
                return "Recordatorio de pago para el crédito {$credito->numero_credito}";
        }
    }

    public function enviarRecordatoriosPendientes(): int
    {
        $recordatorios = Recordatorio::with(['credito.cliente'])
            ->pendientes()
            ->get();
        
        $contador = 0;
        foreach ($recordatorios as $recordatorio) {
            EnviarRecordatorio::dispatch($recordatorio);
            $contador++;
        }
        
        return $contador;
    }

    public function obtenerPorCredito(int $creditoId)
    {
        return Recordatorio::where('credito_id', $creditoId)
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
