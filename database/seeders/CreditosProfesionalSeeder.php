<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Cliente;
use App\Models\Credito;
use App\Models\Garantia;
use App\Models\Referencia;
use App\Models\User;
use Carbon\Carbon;

class CreditosProfesionalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Obtener o crear usuario para asignar créditos
        $usuario = User::first();
        if (!$usuario) {
            $usuario = User::create([
                'name' => 'Admin Sistema',
                'email' => 'admin@sistema.com',
                'password' => bcrypt('password'),
            ]);
        }

        $this->command->info('🏦 Creando clientes de prueba...');

        // ========================================
        // CLIENTE 1: Perfil EXCELENTE
        // ========================================
        $cliente1 = Cliente::create([
            'codigo_cliente' => 'CLI-001',
            'nombre' => 'María',
            'apellido' => 'González',
            'dni' => '12345678',
            'telefono' => '987654321',
            'email' => 'maria.gonzalez@email.com',
            'direccion' => 'Av. Principal 123',
            'ciudad' => 'Lima',
            'departamento' => 'Lima',
            'limite_credito' => 50000.00,
            'credito_disponible' => 50000.00,
            'total_deuda' => 0.00,
            'estado' => 'activo',
            // Campos nuevos
            'score_crediticio' => 95,
            'ingreso_mensual' => 8000.00,
            'gastos_mensuales' => 3000.00,
            'nivel_riesgo' => 'bajo',
        ]);

        // Referencias del cliente 1
        Referencia::create([
            'cliente_id' => $cliente1->id,
            'tipo' => 'laboral',
            'nombre' => 'Carlos Empresa SAC',
            'telefono' => '987111222',
            'empresa' => 'Empresa SAC',
            'cargo' => 'Gerente RRHH',
            'relacion' => 'Empleador',
            'tiempo_conocido' => 5,
            'verificada' => true,
            'fecha_verificacion' => now(),
            'verificado_por' => $usuario->id,
            'resultado_verificacion' => 'positiva',
            'observaciones_verificacion' => 'Excelente empleado, 5 años en la empresa',
        ]);

        Referencia::create([
            'cliente_id' => $cliente1->id,
            'tipo' => 'personal',
            'nombre' => 'Ana Torres',
            'telefono' => '987333444',
            'relacion' => 'Amiga',
            'tiempo_conocido' => 10,
            'verificada' => true,
            'fecha_verificacion' => now(),
            'verificado_por' => $usuario->id,
            'resultado_verificacion' => 'positiva',
        ]);

        $this->command->info('✅ Cliente 1: María González (Perfil EXCELENTE)');

        // ========================================
        // CLIENTE 2: Perfil BUENO con 1 crédito activo
        // ========================================
        $cliente2 = Cliente::create([
            'codigo_cliente' => 'CLI-002',
            'nombre' => 'Juan',
            'apellido' => 'Pérez',
            'dni' => '23456789',
            'telefono' => '987654322',
            'email' => 'juan.perez@email.com',
            'direccion' => 'Jr. Comercio 456',
            'ciudad' => 'Lima',
            'departamento' => 'Lima',
            'limite_credito' => 30000.00,
            'credito_disponible' => 25000.00,
            'total_deuda' => 5000.00,
            'estado' => 'activo',
            // Campos nuevos
            'score_crediticio' => 75,
            'ingreso_mensual' => 5000.00,
            'gastos_mensuales' => 2500.00,
            'nivel_riesgo' => 'bajo',
        ]);

        // Crédito activo del cliente 2
        $credito2 = Credito::create([
            'numero_credito' => 'CRD-' . str_pad(1, 8, '0', STR_PAD_LEFT),
            'cliente_id' => $cliente2->id,
            'usuario_id' => $usuario->id,
            'monto_total' => 5000.00,
            'saldo_pendiente' => 3500.00,
            'plazo_dias' => 180,
            'plazo_meses' => 6,
            'tasa_interes' => 5.0,
            'tasa_interes_moratorio' => 0.05,
            'fecha_credito' => Carbon::now()->subDays(60),
            'fecha_vencimiento' => Carbon::now()->addDays(120),
            'estado' => 'parcial',
            'concepto' => 'Capital de trabajo',
            // Campos nuevos
            'periodicidad_pago' => 'mensual',
            'tipo_calculo_interes' => 'simple',
            'sistema_amortizacion' => 'frances',
            'dias_gracia' => 0,
            'total_intereses' => 250.00,
            'total_a_pagar' => 5250.00,
            'numero_cuotas' => 6,
            'plan_pagos_generado' => true,
        ]);

        // Garantía del crédito
        Garantia::create([
            'credito_id' => $credito2->id,
            'tipo' => 'vehiculo',
            'descripcion' => 'Auto Toyota Yaris 2018, Placa ABC-123',
            'valor_estimado' => 25000.00,
            'estado' => 'activa',
            'fecha_tasacion' => Carbon::now()->subDays(65),
            'documentos' => [
                'tarjeta_propiedad' => 'docs/tarjeta_abc123.pdf',
                'soat' => 'docs/soat_abc123.pdf',
            ],
        ]);

        $this->command->info('✅ Cliente 2: Juan Pérez (1 crédito activo)');

        // ========================================
        // CLIENTE 3: Perfil REGULAR con 2 créditos activos
        // ========================================
        $cliente3 = Cliente::create([
            'codigo_cliente' => 'CLI-003',
            'nombre' => 'Ana',
            'apellido' => 'Rodríguez',
            'dni' => '34567890',
            'telefono' => '987654323',
            'email' => 'ana.rodriguez@email.com',
            'direccion' => 'Av. Los Pinos 789',
            'ciudad' => 'Arequipa',
            'departamento' => 'Arequipa',
            'limite_credito' => 20000.00,
            'credito_disponible' => 8000.00,
            'total_deuda' => 12000.00,
            'estado' => 'activo',
            // Campos nuevos
            'score_crediticio' => 55,
            'ingreso_mensual' => 4000.00,
            'gastos_mensuales' => 2000.00,
            'nivel_riesgo' => 'medio',
        ]);

        // Primer crédito
        Credito::create([
            'numero_credito' => 'CRD-' . str_pad(2, 8, '0', STR_PAD_LEFT),
            'cliente_id' => $cliente3->id,
            'usuario_id' => $usuario->id,
            'monto_total' => 8000.00,
            'saldo_pendiente' => 7000.00,
            'plazo_dias' => 365,
            'plazo_meses' => 12,
            'tasa_interes' => 6.0,
            'tasa_interes_moratorio' => 0.05,
            'fecha_credito' => Carbon::now()->subDays(30),
            'fecha_vencimiento' => Carbon::now()->addDays(335),
            'estado' => 'parcial',
            'concepto' => 'Compra de mercadería',
            'periodicidad_pago' => 'mensual',
            'tipo_calculo_interes' => 'simple',
            'sistema_amortizacion' => 'frances',
            'total_intereses' => 480.00,
            'total_a_pagar' => 8480.00,
            'numero_cuotas' => 12,
            'plan_pagos_generado' => true,
        ]);

        // Segundo crédito
        Credito::create([
            'numero_credito' => 'CRD-' . str_pad(3, 8, '0', STR_PAD_LEFT),
            'cliente_id' => $cliente3->id,
            'usuario_id' => $usuario->id,
            'monto_total' => 4000.00,
            'saldo_pendiente' => 4000.00,
            'plazo_dias' => 90,
            'plazo_meses' => 3,
            'tasa_interes' => 4.0,
            'tasa_interes_moratorio' => 0.05,
            'fecha_credito' => Carbon::now()->subDays(10),
            'fecha_vencimiento' => Carbon::now()->addDays(80),
            'estado' => 'pendiente',
            'concepto' => 'Gastos personales',
            'periodicidad_pago' => 'mensual',
            'tipo_calculo_interes' => 'simple',
            'sistema_amortizacion' => 'frances',
            'total_intereses' => 40.00,
            'total_a_pagar' => 4040.00,
            'numero_cuotas' => 3,
            'plan_pagos_generado' => true,
        ]);

        $this->command->info('✅ Cliente 3: Ana Rodríguez (2 créditos activos)');

        // ========================================
        // CLIENTE 4: Perfil MALO con crédito VENCIDO
        // ========================================
        $cliente4 = Cliente::create([
            'codigo_cliente' => 'CLI-004',
            'nombre' => 'Pedro',
            'apellido' => 'Martínez',
            'dni' => '45678901',
            'telefono' => '987654324',
            'email' => 'pedro.martinez@email.com',
            'direccion' => 'Jr. Las Flores 321',
            'ciudad' => 'Cusco',
            'departamento' => 'Cusco',
            'limite_credito' => 15000.00,
            'credito_disponible' => 10000.00,
            'total_deuda' => 5000.00,
            'estado' => 'activo',
            // Campos nuevos
            'score_crediticio' => 25,
            'ingreso_mensual' => 3000.00,
            'gastos_mensuales' => 2200.00,
            'nivel_riesgo' => 'alto',
        ]);

        // Crédito VENCIDO
        Credito::create([
            'numero_credito' => 'CRD-' . str_pad(4, 8, '0', STR_PAD_LEFT),
            'cliente_id' => $cliente4->id,
            'usuario_id' => $usuario->id,
            'monto_total' => 5000.00,
            'saldo_pendiente' => 5000.00,
            'plazo_dias' => 60,
            'plazo_meses' => 2,
            'tasa_interes' => 3.0,
            'tasa_interes_moratorio' => 0.05,
            'fecha_credito' => Carbon::now()->subDays(90),
            'fecha_vencimiento' => Carbon::now()->subDays(30), // ¡VENCIDO!
            'estado' => 'vencido',
            'concepto' => 'Emergencia médica',
            'periodicidad_pago' => 'mensual',
            'tipo_calculo_interes' => 'simple',
            'sistema_amortizacion' => 'frances',
            'total_intereses' => 25.00,
            'total_a_pagar' => 5025.00,
            'numero_cuotas' => 2,
            'plan_pagos_generado' => true,
        ]);

        $this->command->info('✅ Cliente 4: Pedro Martínez (Crédito VENCIDO)');

        // ========================================
        // CLIENTE 5: Perfil BLOQUEADO (3 créditos activos)
        // ========================================
        $cliente5 = Cliente::create([
            'codigo_cliente' => 'CLI-005',
            'nombre' => 'Lucía',
            'apellido' => 'Fernández',
            'dni' => '56789012',
            'telefono' => '987654325',
            'email' => 'lucia.fernandez@email.com',
            'direccion' => 'Av. Central 555',
            'ciudad' => 'Trujillo',
            'departamento' => 'La Libertad',
            'limite_credito' => 25000.00,
            'credito_disponible' => 1000.00,
            'total_deuda' => 24000.00,
            'estado' => 'activo',
            'score_crediticio' => 45,
            'ingreso_mensual' => 6000.00,
            'gastos_mensuales' => 3500.00,
            'nivel_riesgo' => 'medio',
        ]);

        // 3 créditos activos (límite)
        for ($i = 0; $i < 3; $i++) {
            Credito::create([
                'numero_credito' => 'CRD-' . str_pad(5 + $i, 8, '0', STR_PAD_LEFT),
                'cliente_id' => $cliente5->id,
                'usuario_id' => $usuario->id,
                'monto_total' => 8000.00,
                'saldo_pendiente' => 8000.00,
                'plazo_dias' => 180,
                'plazo_meses' => 6,
                'tasa_interes' => 5.0,
                'tasa_interes_moratorio' => 0.05,
                'fecha_credito' => Carbon::now()->subDays(15 + $i),
                'fecha_vencimiento' => Carbon::now()->addDays(165 - $i),
                'estado' => 'pendiente',
                'concepto' => 'Crédito ' . ($i + 1),
                'periodicidad_pago' => 'mensual',
                'tipo_calculo_interes' => 'simple',
                'sistema_amortizacion' => 'frances',
                'total_intereses' => 400.00,
                'total_a_pagar' => 8400.00,
                'numero_cuotas' => 6,
                'plan_pagos_generado' => true,
            ]);
        }

        $this->command->info('✅ Cliente 5: Lucía Fernández (3 créditos = LÍMITE)');

        // ========================================
        // RESUMEN
        // ========================================
        $this->command->info('');
        $this->command->info('═══════════════════════════════════════════════');
        $this->command->info('✅ SEEDER COMPLETADO CON ÉXITO');
        $this->command->info('═══════════════════════════════════════════════');
        $this->command->info('');
        $this->command->info('📊 Datos creados:');
        $this->command->info('   • 5 Clientes con perfiles variados');
        $this->command->info('   • 8 Créditos (activos, parciales, vencidos)');
        $this->command->info('   • 1 Garantía (vehículo)');
        $this->command->info('   • 2 Referencias verificadas');
        $this->command->info('');
        $this->command->info('🧪 Escenarios de prueba disponibles:');
        $this->command->info('   1. Cliente EXCELENTE (score 95) → Debe aprobar');
        $this->command->info('   2. Cliente con 1 crédito activo → Puede más');
        $this->command->info('   3. Cliente con 2 créditos activos → Puede 1 más');
        $this->command->info('   4. Cliente con crédito VENCIDO → Debe RECHAZAR');
        $this->command->info('   5. Cliente con 3 créditos activos → Debe RECHAZAR');
        $this->command->info('');
    }
}
