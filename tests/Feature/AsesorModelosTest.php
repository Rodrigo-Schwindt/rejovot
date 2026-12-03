<?php

namespace Tests\Feature;

use App\Models\AiConfig;
use App\Models\AiModelRoute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsesorModelosTest extends TestCase
{
    use RefreshDatabase;

    public function test_modelo_para_usa_la_ruta_o_cae_al_defecto(): void
    {
        // Sembrado: cada tarea arranca con el modelo por defecto.
        $this->assertSame((string) config('asesor.modelo'), AiModelRoute::modeloPara('texto'));

        AiModelRoute::query()->where('tarea', 'foto')->update(['modelo' => null]);
        $this->assertSame(AiConfig::actual()->modeloEfectivo(), AiModelRoute::modeloPara('foto'));

        AiModelRoute::query()->where('tarea', 'foto')->update(['modelo' => 'claude-haiku-5-5']);
        $this->assertSame('claude-haiku-5-5', AiModelRoute::modeloPara('foto'));
    }

    public function test_el_admin_guarda_el_direccionamiento(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.asesor.modelos'))
            ->assertOk()->assertSee('Modelo por tarea');

        $this->actingAs($admin)->post(route('admin.asesor.modelos.guardar'), [
            'modelo' => ['texto' => 'claude-sonnet-5-5', 'foto' => '', 'mejora' => 'claude-haiku-5-5'],
        ])->assertRedirect();

        $this->assertSame('claude-sonnet-5-5', AiModelRoute::query()->where('tarea', 'texto')->value('modelo'));
        $this->assertNull(AiModelRoute::query()->where('tarea', 'foto')->value('modelo'));
        $this->assertSame('claude-haiku-5-5', AiModelRoute::query()->where('tarea', 'mejora')->value('modelo'));
    }
}
