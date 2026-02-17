<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Cliente;
use App\Models\Credito;
use App\Models\User;
use App\Services\CreditoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class CreditoProfesionalTest extends TestCase
{
    use RefreshDatabase;

    protected $service;
    protected $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new CreditoService();

        // Crear usuario para tests
        $this->usuario = User::factory()->create();
    }

    /** @test */
    public function test_cliente_excelente_puede_obtener_credito()
    {
        // Arrange: Cliente con perfil excelente
        $cliente = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-001',
            'nombre' => 'Test',
            'apellido' => 'Excelente',
            'dni' => '11111111',
            'telefono' => '999999999',
            'limite_credito' => 50000.00,
            'credito_disponible' => 50000.00,
            'total_deuda' => 0.00,
            'estado' => 'activo',
            'score_crediticio' => 95,
            'ingreso_mensual' => 10000.00,
            'gastos_mensuales' => 3000.00,
            'nivel_riesgo' => 'bajo',
        ]);

        // Act: Intentar otorgar crédito
        $resultado = $this->service->validarOtorgamiento($cliente, 10000, 90);

        // Assert
        $this->assertTrue($resultado['valido']);
        $this->assertEquals('Validaciones exitosas', $resultado['mensaje']);
    }

    /** @test */
    public function test_rechaza_cliente_con_creditos_vencidos()
    {
        // Arrange: Cliente con crédito vencido
        $cliente = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-002',
            'nombre' => 'Test',
            'apellido' => 'Vencido',
            'dni' => '22222222',
            'telefono' => '999999998',
            'limite_credito' => 20000.00,
            'credito_disponible' => 15000.00,
            'total_deuda' => 5000.00,
            'estado' => 'activo',
            'score_crediticio' => 30,
            'ingreso_mensual' => 4000.00,
            'gastos_mensuales' => 2000.00,
            'nivel_riesgo' => 'alto',
        ]);

        // Crear crédito vencido
        Credito::create([
            'numero_credito' => 'CRD-TEST-001',
            'cliente_id' => $cliente->id,
            'usuario_id' => $this->usuario->id,
            'monto_total' => 5000.00,
            'saldo_pendiente' => 5000.00,
            'plazo_dias' => 30,
            'tasa_interes' => 3.0,
            'fecha_credito' => Carbon::now()->subDays(60),
            'fecha_vencimiento' => Carbon::now()->subDays(30),
            'estado' => 'vencido',
        ]);

        // Act
        $resultado = $this->service->validarOtorgamiento($cliente, 2000, 30);

        // Assert
        $this->assertFalse($resultado['valido']);
        $this->assertStringContainsString('vencidos', $resultado['mensaje']);
    }

    /** @test */
    public function test_rechaza_mas_de_tres_creditos_simultaneos()
    {
        // Arrange: Cliente con 3 créditos activos
        $cliente = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-003',
            'nombre' => 'Test',
            'apellido' => 'Limite',
            'dni' => '33333333',
            'telefono' => '999999997',
            'limite_credito' => 30000.00,
            'credito_disponible' => 6000.00,
            'total_deuda' => 24000.00,
            'estado' => 'activo',
            'score_crediticio' => 50,
            'ingreso_mensual' => 6000.00,
            'gastos_mensuales' => 3000.00,
            'nivel_riesgo' => 'medio',
        ]);

        // Crear 3 créditos activos
        for ($i = 1; $i <= 3; $i++) {
            Credito::create([
                'numero_credito' => "CRD-TEST-00{$i}",
                'cliente_id' => $cliente->id,
                'usuario_id' => $this->usuario->id,
                'monto_total' => 8000.00,
                'saldo_pendiente' => 8000.00,
                'plazo_dias' => 180,
                'tasa_interes' => 5.0,
                'fecha_credito' => Carbon::now()->subDays(10),
                'fecha_vencimiento' => Carbon::now()->addDays(170),
                'estado' => 'pendiente',
            ]);
        }

        // Act: Intentar 4to crédito
        $resultado = $this->service->validarOtorgamiento($cliente, 1000, 30);

        // Assert
        $this->assertFalse($resultado['valido']);
        $this->assertStringContainsString('3 créditos', $resultado['mensaje']);
    }

    /** @test */
    public function test_rechaza_monto_mayor_80_porciento_limite()
    {
        // Arrange
        $cliente = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-004',
            'nombre' => 'Test',
            'apellido' => 'Exceso',
            'dni' => '44444444',
            'telefono' => '999999996',
            'limite_credito' => 10000.00,
            'credito_disponible' => 10000.00,
            'total_deuda' => 0.00,
            'estado' => 'activo',
            'score_crediticio' => 70,
            'ingreso_mensual' => 5000.00,
            'gastos_mensuales' => 2000.00,
            'nivel_riesgo' => 'bajo',
        ]);

        // Act: Intentar crédito de 9000 (90% del límite)
        $resultado = $this->service->validarOtorgamiento($cliente, 9000, 90);

        // Assert
        $this->assertFalse($resultado['valido']);
        $this->assertStringContainsString('80%', $resultado['mensaje']);
    }

    /** @test */
    public function test_rechaza_plazo_no_permitido()
    {
        // Arrange
        $cliente = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-005',
            'nombre' => 'Test',
            'apellido' => 'Plazo',
            'dni' => '55555555',
            'telefono' => '999999995',
            'limite_credito' => 20000.00,
            'credito_disponible' => 20000.00,
            'total_deuda' => 0.00,
            'estado' => 'activo',
            'score_crediticio' => 80,
            'ingreso_mensual' => 6000.00,
            'gastos_mensuales' => 2500.00,
            'nivel_riesgo' => 'bajo',
        ]);

        // Act: Intentar con plazo de 25 días (no permitido)
        $resultado = $this->service->validarOtorgamiento($cliente, 5000, 25);

        // Assert
        $this->assertFalse($resultado['valido']);
        $this->assertStringContainsString('plazo no permitido', $resultado['mensaje']);
    }

    /** @test */
    public function test_rechaza_monto_menor_al_minimo()
    {
        // Arrange
        $cliente = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-006',
            'nombre' => 'Test',
            'apellido' => 'MinMonto',
            'dni' => '66666666',
            'telefono' => '999999994',
            'limite_credito' => 10000.00,
            'credito_disponible' => 10000.00,
            'total_deuda' => 0.00,
            'estado' => 'activo',
            'score_crediticio' => 70,
            'ingreso_mensual' => 4000.00,
            'gastos_mensuales' => 2000.00,
            'nivel_riesgo' => 'bajo',
        ]);

        // Act: Intentar crédito de 50 (menor al mínimo de 100)
        $resultado = $this->service->validarOtorgamiento($cliente, 50, 30);

        // Assert
        $this->assertFalse($resultado['valido']);
        $this->assertStringContainsString('mínimo', $resultado['mensaje']);
    }

    /** @test */
    public function test_rechaza_capacidad_pago_insuficiente()
    {
        // Arrange: Cliente con poco margen
        $cliente = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-007',
            'nombre' => 'Test',
            'apellido' => 'PocoPago',
            'dni' => '77777777',
            'telefono' => '999999993',
            'limite_credito' => 15000.00,
            'credito_disponible' => 15000.00,
            'total_deuda' => 0.00,
            'estado' => 'activo',
            'score_crediticio' => 60,
            'ingreso_mensual' => 2000.00,  // Bajo ingreso
            'gastos_mensuales' => 1700.00,  // Altos gastos
            'nivel_riesgo' => 'medio',
        ]);

        // Act: Intentar crédito que excede capacidad
        $resultado = $this->service->validarOtorgamiento($cliente, 5000, 180);

        // Assert
        $this->assertFalse($resultado['valido']);
        $this->assertStringContainsString('capacidad de pago', $resultado['mensaje']);
    }

    /** @test */
    public function test_rechaza_score_bajo()
    {
        // Arrange
        $cliente = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-008',
            'nombre' => 'Test',
            'apellido' => 'ScoreBajo',
            'dni' => '88888888',
            'telefono' => '999999992',
            'limite_credito' => 10000.00,
            'credito_disponible' => 10000.00,
            'total_deuda' => 0.00,
            'estado' => 'activo',
            'score_crediticio' => 25,  // Score muy bajo
            'ingreso_mensual' => 5000.00,
            'gastos_mensuales' => 2000.00,
            'nivel_riesgo' => 'alto',
        ]);

        // Act
        $resultado = $this->service->validarOtorgamiento($cliente, 3000, 90);

        // Assert
        $this->assertFalse($resultado['valido']);
        $this->assertStringContainsString('score crediticio', $resultado['mensaje']);
    }

    /** @test */
    public function test_rechaza_cliente_inactivo()
    {
        // Arrange
        $cliente = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-009',
            'nombre' => 'Test',
            'apellido' => 'Inactivo',
            'dni' => '99999999',
            'telefono' => '999999991',
            'limite_credito' => 10000.00,
            'credito_disponible' => 10000.00,
            'total_deuda' => 0.00,
            'estado' => 'inactivo',  // Cliente inactivo
            'score_crediticio' => 80,
            'ingreso_mensual' => 5000.00,
            'gastos_mensuales' => 2000.00,
            'nivel_riesgo' => 'bajo',
        ]);

        // Act
        $resultado = $this->service->validarOtorgamiento($cliente, 5000, 90);

        // Assert
        $this->assertFalse($resultado['valido']);
        $this->assertStringContainsString('inactivo', $resultado['mensaje']);
    }

    /** @test */
    public function test_ajusta_tasa_segun_score()
    {
        // Cliente con score excelente
        $clienteExcelente = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-010',
            'nombre' => 'Test',
            'apellido' => 'Excelente',
            'dni' => '10101010',
            'telefono' => '999999990',
            'limite_credito' => 30000.00,
            'credito_disponible' => 30000.00,
            'total_deuda' => 0.00,
            'estado' => 'activo',
            'score_crediticio' => 90,  // Score excelente
            'ingreso_mensual' => 8000.00,
            'gastos_mensuales' => 3000.00,
            'nivel_riesgo' => 'bajo',
        ]);

        // Act
        $tasaExcelente = $this->service->calcularTasaAjustada($clienteExcelente, 60);

        // Cliente con score malo
        $clienteMalo = Cliente::create([
            'codigo_cliente' => 'CLI-TEST-011',
            'nombre' => 'Test',
            'apellido' => 'Malo',
            'dni' => '10101011',
            'telefono' => '999999989',
            'limite_credito' => 10000.00,
            'credito_disponible' => 10000.00,
            'total_deuda' => 0.00,
            'estado' => 'activo',
            'score_crediticio' => 35,  // Score bajo
            'ingreso_mensual' => 3000.00,
            'gastos_mensuales' => 2000.00,
            'nivel_riesgo' => 'alto',
        ]);

        $tasaMala = $this->service->calcularTasaAjustada($clienteMalo, 60);

        // Assert: Tasa de cliente excelente debe ser menor
        $this->assertLessThan($tasaMala, $tasaExcelente);
    }
}
