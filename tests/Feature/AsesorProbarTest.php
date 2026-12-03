<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsesorProbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_admin_ve_el_playground(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.asesor.probar'))
            ->assertOk()
            ->assertSee('Consulta de prueba');
    }

    public function test_probar_exige_un_mensaje(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Sin mensaje valida antes de tocar el motor (no llama al proveedor).
        $this->actingAs($admin)
            ->postJson(route('admin.asesor.probar.responder'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('mensaje');
    }
}
