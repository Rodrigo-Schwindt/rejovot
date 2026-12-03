<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\AiRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsesorReglasTest extends TestCase
{
    use RefreshDatabase;

    public function test_una_palabra_de_regla_deriva_con_su_mensaje(): void
    {
        $cliente = User::factory()->create(['role' => User::CLIENTE]);

        // "precio" dispara la regla seembrada "Pregunta por precio" → deriva con su mensaje.
        $resp = $this->actingAs($cliente, 'sitio')
            ->postJson(route('asesor.enviar'), ['cuerpo' => 'quería saber el precio de un filtro'])
            ->assertOk()
            ->assertJson(['rol' => 'sistema', 'modo' => 'pendiente']);
        // Mantiene el texto de la regla y ahora suma el WhatsApp de ventas.
        $this->assertStringContainsString('El precio te lo confirma un vendedor', $resp->json('texto'));
        $this->assertStringContainsString('wa.me/', $resp->json('texto'));

        $this->assertSame('pendiente', AiConversation::query()->firstOrFail()->modo);
    }

    public function test_una_regla_inactiva_no_dispara(): void
    {
        // Sin acento, respeta mayúsculas: "garantia" dispara "Reclamo o garantía".
        $this->assertNotNull(AiRule::derivaPor('tengo un reclamo por la garantia'));

        AiRule::query()->where('nombre', 'Reclamo o garantía')->update(['activa' => false]);

        $this->assertNull(AiRule::derivaPor('tengo un reclamo por la garantia'));
    }

    public function test_el_admin_administra_las_reglas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.asesor.reglas'))
            ->assertOk()->assertSee('Pregunta por precio');

        $this->actingAs($admin)->post(route('admin.asesor.reglas.crear'), [
            'nombre' => 'Pregunta por envío',
            'palabras' => 'envío, hacen envíos, llega a mi casa',
            'activa' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('ai_rules', ['nombre' => 'Pregunta por envío', 'activa' => true]);

        $regla = AiRule::query()->where('nombre', 'Pregunta por envío')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.asesor.reglas.eliminar', $regla))->assertRedirect();
        $this->assertDatabaseMissing('ai_rules', ['id' => $regla->id]);
    }
}
