<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Cliente;
use App\Models\Credito;
use App\Models\Pago;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Crear usuarios
        $this->crearUsuarios();
        
        // Crear clientes
        $this->crearClientes();
        
        // Crear créditos
        $this->crearCreditos();
        
        // Crear algunos pagos
        $this->crearPagos();
    }

    private function crearUsuarios(): void
    {
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@creditos.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        User::create([
            'name' => 'Juan Cobrador',
            'email' => 'cobrador@creditos.com',
            'password' => Hash::make('password'),
            'role' => 'cobrador',
            'active' => true,
        ]);

        User::create([
            'name' => 'María Contador',
            'email' => 'contador@creditos.com',
            'password' => Hash::make('password'),
            'role' => 'contador',
            'active' => true,
        ]);

        User::create([
            'name' => 'Pedro Consulta',
            'email' => 'consulta@creditos.com',
            'password' => Hash::make('password'),
            'role' => 'consulta',
            'active' => true,
        ]);
    }

    private function crearClientes(): void
    {
        $ciudades = ['Piura', 'Lima', 'Arequipa', 'Trujillo', 'Chiclayo'];
        $departamentos = ['Piura', 'Lima', 'Arequipa', 'La Libertad', 'Lambayeque'];
        
        for ($i = 1; $i <= 20; $i++) {
            $limiteCredito = rand(500, 10000);
            $creditoUtilizado = rand(0, $limiteCredito * 0.8);
            
            Cliente::create([
                'codigo_cliente' => sprintf('CLI-%05d', $i),
                'nombre' => $this->generarNombre(),
                'apellido' => $this->generarApellido(),
                'dni' => sprintf('7%07d', rand(1000000, 9999999)),
                'telefono' => sprintf('9%08d', rand(10000000, 99999999)),
                'email' => 'cliente' . $i . '@example.com',
                'direccion' => $this->generarDireccion(),
                'ciudad' => $ciudades[array_rand($ciudades)],
                'departamento' => $departamentos[array_rand($departamentos)],
                'limite_credito' => $limiteCredito,
                'credito_disponible' => $limiteCredito - $creditoUtilizado,
                'total_deuda' => $creditoUtilizado,
                'estado' => rand(1, 10) > 2 ? 'activo' : 'inactivo',
            ]);
        }
    }

    private function crearCreditos(): void
    {
        $clientes = Cliente::where('estado', 'activo')->get();
        $usuarios = User::whereIn('role', ['admin', 'cobrador'])->get();
        $estados = ['pendiente', 'parcial', 'vencido', 'pagado'];
        $conceptos = [
            'Compra de mercadería',
            'Préstamo personal',
            'Financiamiento de equipo',
            'Capital de trabajo',
            'Compra de insumos',
        ];

        $contador = 1;
        foreach ($clientes as $cliente) {
            $numCreditos = rand(1, 4);
            
            for ($i = 0; $i < $numCreditos; $i++) {
                $monto = rand(100, $cliente->limite_credito / 2);
                $plazo = rand(15, 90);
                $fechaCredito = Carbon::now()->subDays(rand(0, 180));
                $fechaVencimiento = $fechaCredito->copy()->addDays($plazo);
                
                // Determinar estado basado en fecha
                if ($fechaVencimiento->isFuture()) {
                    $estado = rand(1, 5) > 3 ? 'parcial' : 'pendiente';
                } else {
                    $estado = rand(1, 5) > 2 ? 'vencido' : 'pagado';
                }
                
                $saldoPendiente = $estado === 'pagado' ? 0 : 
                                ($estado === 'parcial' ? $monto * rand(30, 80) / 100 : $monto);

                Credito::create([
                    'numero_credito' => sprintf('CRD-%s-%05d', date('Y'), $contador++),
                    'cliente_id' => $cliente->id,
                    'usuario_id' => $usuarios->random()->id,
                    'monto_total' => $monto,
                    'saldo_pendiente' => $saldoPendiente,
                    'plazo_dias' => $plazo,
                    'tasa_interes' => rand(0, 5),
                    'fecha_credito' => $fechaCredito,
                    'fecha_vencimiento' => $fechaVencimiento,
                    'estado' => $estado,
                    'concepto' => $conceptos[array_rand($conceptos)],
                    'observaciones' => rand(1, 5) > 3 ? 'Observaciones del crédito' : null,
                ]);
            }
        }
    }

    private function crearPagos(): void
    {
        $creditos = Credito::whereIn('estado', ['parcial', 'pagado'])->get();
        $usuarios = User::whereIn('role', ['admin', 'cobrador'])->get();
        $metodosPago = ['efectivo', 'transferencia', 'cheque', 'tarjeta'];
        
        $contador = 1;
        foreach ($creditos as $credito) {
            $montoPagado = $credito->monto_total - $credito->saldo_pendiente;
            $numPagos = rand(1, 3);
            
            if ($montoPagado > 0) {
                $montoPorPago = $montoPagado / $numPagos;
                
                for ($i = 0; $i < $numPagos; $i++) {
                    $fechaPago = Carbon::parse($credito->fecha_credito)
                        ->addDays(rand(1, $credito->plazo_dias - 5));
                    
                    Pago::create([
                        'numero_recibo' => sprintf('REC-%s-%05d', date('Y'), $contador++),
                        'credito_id' => $credito->id,
                        'usuario_id' => $usuarios->random()->id,
                        'monto' => round($montoPorPago, 2),
                        'fecha_pago' => $fechaPago,
                        'metodo_pago' => $metodosPago[array_rand($metodosPago)],
                        'referencia_pago' => rand(1, 3) > 1 ? 'REF-' . rand(100000, 999999) : null,
                        'observaciones' => null,
                    ]);
                }
            }
        }
    }

    private function generarNombre(): string
    {
        $nombres = ['Juan', 'María', 'Pedro', 'Ana', 'Luis', 'Carmen', 'Carlos', 'Rosa', 
                    'José', 'Elena', 'Miguel', 'Isabel', 'Antonio', 'Patricia', 'Francisco'];
        return $nombres[array_rand($nombres)];
    }

    private function generarApellido(): string
    {
        $apellidos = ['García', 'Rodríguez', 'Martínez', 'López', 'González', 'Pérez', 
                      'Sánchez', 'Ramírez', 'Torres', 'Flores', 'Rivera', 'Gómez'];
        return $apellidos[array_rand($apellidos)];
    }

    private function generarDireccion(): string
    {
        $calles = ['Av. Grau', 'Jr. Lima', 'Calle Los Pinos', 'Av. Bolognesi', 'Jr. Arequipa'];
        return $calles[array_rand($calles)] . ' ' . rand(100, 999);
    }
}
