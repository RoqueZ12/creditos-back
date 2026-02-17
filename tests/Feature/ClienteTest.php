<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClienteTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create(['role' => 'admin']);
        $this->token = $this->user->createToken('test-token')->plainTextToken;
    }

    public function test_can_list_clientes(): void
    {
        Cliente::factory()->count(3)->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/clientes');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => [
                             'id',
                             'codigo_cliente',
                             'nombre',
                             'apellido',
                             'dni',
                             'telefono',
                             'limite_credito',
                             'credito_disponible',
                             'estado',
                         ],
                     ],
                     'links',
                     'meta',
                 ]);
    }

    public function test_can_create_cliente(): void
    {
        $clienteData = [
            'nombre' => 'Juan',
            'apellido' => 'Pérez',
            'dni' => '12345678',
            'telefono' => '987654321',
            'email' => 'juan@example.com',
            'direccion' => 'Av. Lima 123',
            'ciudad' => 'Piura',
            'departamento' => 'Piura',
            'limite_credito' => 5000.00,
            'estado' => 'activo',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/clientes', $clienteData);

        $response->assertStatus(201)
                 ->assertJsonPath('data.nombre', 'Juan')
                 ->assertJsonPath('data.apellido', 'Pérez');

        $this->assertDatabaseHas('clientes', [
            'dni' => '12345678',
            'nombre' => 'Juan',
        ]);
    }

    public function test_cannot_create_cliente_with_duplicate_dni(): void
    {
        Cliente::factory()->create(['dni' => '12345678']);

        $clienteData = [
            'nombre' => 'Pedro',
            'apellido' => 'García',
            'dni' => '12345678',
            'telefono' => '987654321',
            'direccion' => 'Av. Lima 123',
            'ciudad' => 'Piura',
            'limite_credito' => 5000.00,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/clientes', $clienteData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['dni']);
    }

    public function test_can_update_cliente(): void
    {
        $cliente = Cliente::factory()->create();

        $updateData = [
            'telefono' => '999888777',
            'limite_credito' => 8000.00,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/clientes/{$cliente->id}", $updateData);

        $response->assertStatus(200)
                 ->assertJsonPath('data.telefono', '999888777');

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'telefono' => '999888777',
        ]);
    }

    public function test_can_get_cliente_estado_cuenta(): void
    {
        $cliente = Cliente::factory()->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/clientes/{$cliente->id}/estado-cuenta");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'cliente',
                     'limite_credito',
                     'credito_disponible',
                     'total_deuda',
                     'creditos_activos',
                     'creditos_vencidos',
                     'creditos',
                 ]);
    }
}
