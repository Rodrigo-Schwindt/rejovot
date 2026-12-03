<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsesorBusquedaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_admin_ve_revisar_busqueda(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.asesor.busqueda'))
            ->assertOk()
            ->assertSee('Consulta a revisar');
    }

    public function test_sin_resultados_devuelve_los_terminos_usados(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Sin catálogo sembrado no hay coincidencias, pero sí los términos limpios
        // (se sacan cortesías, conectores y el año 2015).
        $this->actingAs($admin)
            ->postJson(route('admin.asesor.busqueda.buscar'), ['mensaje' => 'necesito un filtro para gol 2015'])
            ->assertOk()
            ->assertJson(['terminos' => 'filtro gol', 'productos' => []]);
    }

    public function test_busqueda_exige_un_mensaje(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->postJson(route('admin.asesor.busqueda.buscar'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('mensaje');
    }
}
