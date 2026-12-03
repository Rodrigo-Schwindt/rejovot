<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Carrito\Carrito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class AsesorCarritoTest extends TestCase
{
    use RefreshDatabase;

    public function test_agrega_al_carrito_por_codigo(): void
    {
        $cliente = User::factory()->create(['role' => User::CLIENTE]);

        // Reusa el carrito del sitio; mockeamos el servicio para no depender de su SQL.
        $carrito = Mockery::mock(Carrito::class);
        $carrito->shouldReceive('agregar')->once()->with('4321.0050', 1);
        $carrito->shouldReceive('cantidadTotal')->andReturn(3);
        $this->app->instance(Carrito::class, $carrito);

        $this->actingAs($cliente, 'sitio')
            ->postJson(route('asesor.carrito'), ['codigo' => '4321.0050'])
            ->assertOk()
            ->assertJson(['ok' => true, 'cantidad' => 3]);
    }

    public function test_carrito_exige_codigo(): void
    {
        $cliente = User::factory()->create(['role' => User::CLIENTE]);

        $this->actingAs($cliente, 'sitio')
            ->postJson(route('asesor.carrito'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('codigo');
    }

    public function test_el_carrito_necesita_sesion_del_sitio(): void
    {
        // Sin login del sitio, la ruta no está disponible (redirige al ingreso).
        $this->post(route('asesor.carrito'), ['codigo' => '4321.0050'])
            ->assertStatus(302);
    }
}
