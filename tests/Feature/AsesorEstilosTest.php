<?php

namespace Tests\Feature;

use App\Models\AiProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsesorEstilosTest extends TestCase
{
    use RefreshDatabase;

    public function test_activar_deja_un_solo_estilo_activo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $a = AiProfile::create(['nombre' => 'A', 'instruccion' => 'tono A']);
        $b = AiProfile::create(['nombre' => 'B', 'instruccion' => 'tono B']);

        $this->actingAs($admin)->post(route('admin.asesor.estilos.activar', $a))->assertRedirect();
        $this->assertTrue($a->fresh()->activo);

        $this->actingAs($admin)->post(route('admin.asesor.estilos.activar', $b))->assertRedirect();
        $this->assertFalse($a->fresh()->activo);
        $this->assertSame($b->id, AiProfile::activo()?->id);

        $this->actingAs($admin)->post(route('admin.asesor.estilos.desactivar'))->assertRedirect();
        $this->assertNull(AiProfile::activo());
    }

    public function test_el_admin_ve_y_crea_estilos(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.asesor.estilos'))
            ->assertOk()->assertSee('Agregar un estilo');

        $this->actingAs($admin)->post(route('admin.asesor.estilos.crear'), [
            'nombre' => 'Breve',
            'instruccion' => 'Respuestas cortísimas, una o dos líneas.',
        ])->assertRedirect();

        $this->assertDatabaseHas('ai_profiles', ['nombre' => 'Breve']);
    }
}
