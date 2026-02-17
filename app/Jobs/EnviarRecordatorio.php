<?php

namespace App\Jobs;

use App\Models\Recordatorio;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EnviarRecordatorio implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $recordatorio;

    public function __construct(Recordatorio $recordatorio)
    {
        $this->recordatorio = $recordatorio;
    }

    public function handle(): void
    {
        try {
            $recordatorio = $this->recordatorio;
            $credito = $recordatorio->credito;
            $cliente = $credito->cliente;

            // Enviar según el canal
            switch ($recordatorio->canal) {
                case 'email':
                    if ($cliente->email) {
                        $this->enviarEmail($recordatorio, $credito, $cliente);
                    }
                    break;
                
                case 'sms':
                    if ($cliente->telefono) {
                        $this->enviarSMS($recordatorio, $credito, $cliente);
                    }
                    break;
                
                case 'sistema':
                default:
                    // Solo registrar en logs
                    Log::info('Recordatorio del sistema', [
                        'recordatorio_id' => $recordatorio->id,
                        'credito' => $credito->numero_credito,
                        'cliente' => $cliente->nombre_completo,
                        'tipo' => $recordatorio->tipo,
                    ]);
                    break;
            }

            // Marcar como enviado
            $recordatorio->marcarComoEnviado();

            Log::info("Recordatorio enviado exitosamente: {$recordatorio->id}");
        } catch (\Exception $e) {
            Log::error("Error al enviar recordatorio: {$e->getMessage()}", [
                'recordatorio_id' => $this->recordatorio->id,
                'exception' => $e,
            ]);
            
            // Reintentar el job
            throw $e;
        }
    }

    private function enviarEmail($recordatorio, $credito, $cliente): void
    {
        // Aquí iría la lógica real de envío de email
        // Por ejemplo, usando Mail::send() con una vista de email
        
        Log::info('Email enviado', [
            'to' => $cliente->email,
            'credito' => $credito->numero_credito,
            'tipo' => $recordatorio->tipo,
        ]);
        
        // Ejemplo de implementación:
        /*
        Mail::send('emails.recordatorio', [
            'cliente' => $cliente,
            'credito' => $credito,
            'mensaje' => $recordatorio->mensaje,
            'tipo' => $recordatorio->tipo,
        ], function ($message) use ($cliente, $recordatorio) {
            $message->to($cliente->email)
                    ->subject('Recordatorio de Pago - ' . ucfirst($recordatorio->tipo));
        });
        */
    }

    private function enviarSMS($recordatorio, $credito, $cliente): void
    {
        // Aquí iría la integración con un servicio de SMS
        // Por ejemplo: Twilio, Nexmo, etc.
        
        Log::info('SMS enviado', [
            'to' => $cliente->telefono,
            'credito' => $credito->numero_credito,
            'tipo' => $recordatorio->tipo,
        ]);
        
        // Ejemplo de implementación:
        /*
        $twilioSid = config('services.twilio.sid');
        $twilioToken = config('services.twilio.token');
        $twilioNumber = config('services.twilio.number');
        
        $client = new Twilio\Rest\Client($twilioSid, $twilioToken);
        $client->messages->create(
            $cliente->telefono,
            [
                'from' => $twilioNumber,
                'body' => $recordatorio->mensaje
            ]
        );
        */
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Job EnviarRecordatorio falló definitivamente", [
            'recordatorio_id' => $this->recordatorio->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}
