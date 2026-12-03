<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsesorHandoffTest extends TestCase
{
    use RefreshDatabase;

    public function test_deriva_a_vendedor_responde_y_vuelve_a_la_ia(): void
    {
        $cliente = User::factory()->create(['role' => User::CLIENTE, 'name' => 'Pablo Cliente']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Juan Vendedor']);

        // 1) El cliente pide hablar con una persona → sale de la IA, queda pendiente.
        $this->actingAs($cliente, 'sitio')
            ->postJson(route('asesor.enviar'), ['cuerpo' => 'Quiero hablar con un vendedor'])
            ->assertOk()
            ->assertJson(['rol' => 'sistema', 'modo' => 'pendiente']);

        $conversacion = AiConversation::query()->firstOrFail();
        $this->assertSame('pendiente', $conversacion->modo);

        // 2) Aparece en la bandeja del admin.
        $this->actingAs($admin)
            ->get(route('admin.asesor.bandeja'))
            ->assertOk()
            ->assertSee('Pablo Cliente');

        // 3) El operador responde → modo humano + mensaje del operador asignado.
        $this->actingAs($admin)
            ->post(route('admin.asesor.bandeja.responder', $conversacion), ['cuerpo' => 'Hola, soy Juan de Rejovot'])
            ->assertRedirect();

        $conversacion->refresh();
        $this->assertSame('humano', $conversacion->modo);
        $this->assertSame($admin->id, $conversacion->operador_id);

        // 4) El cliente, por polling, ve la respuesta del operador y el modo humano.
        $this->actingAs($cliente, 'sitio')
            ->getJson(route('asesor.mensajes').'?after=0')
            ->assertOk()
            ->assertJson(['modo' => 'humano'])
            ->assertJsonFragment(['rol' => 'operador', 'texto' => 'Hola, soy Juan de Rejovot']);

        // 5) En modo humano, un mensaje nuevo del cliente NO dispara la IA.
        $this->actingAs($cliente, 'sitio')
            ->postJson(route('asesor.enviar'), ['cuerpo' => 'Necesito el precio'])
            ->assertOk()
            ->assertJson(['modo' => 'humano'])
            ->assertJsonMissing(['rol' => 'asistente']);

        // 6) El operador devuelve la conversación al asistente.
        $this->actingAs($admin)
            ->post(route('admin.asesor.bandeja.devolver', $conversacion))
            ->assertRedirect(route('admin.asesor.bandeja'));

        $conversacion->refresh();
        $this->assertSame('ia', $conversacion->modo);
        $this->assertNull($conversacion->operador_id);
    }

    public function test_en_pendiente_la_ia_sigue_atendiendo_y_da_el_whatsapp(): void
    {
        $cliente = User::factory()->create(['role' => User::CLIENTE]);

        // Deriva: queda en la bandeja (pendiente) y recibe el WhatsApp, pero NO se bloquea.
        $resp = $this->actingAs($cliente, 'sitio')
            ->postJson(route('asesor.enviar'), ['cuerpo' => 'Quiero hablar con un vendedor'])
            ->assertOk()
            ->assertJson(['rol' => 'sistema', 'modo' => 'pendiente']);
        $this->assertStringContainsString('wa.me/', $resp->json('texto'));
        $this->assertSame('pendiente', AiConversation::query()->firstOrFail()->modo);

        // Mientras espera al vendedor, la IA sigue atendiendo los próximos mensajes.
        $this->actingAs($cliente, 'sitio')
            ->postJson(route('asesor.enviar'), ['cuerpo' => '4321.0050'])
            ->assertOk()
            ->assertJson(['rol' => 'asistente', 'modo' => 'pendiente']);

        // Y sigue en la bandeja para que un vendedor la tome cuando entre al panel.
        $this->assertSame('pendiente', AiConversation::query()->firstOrFail()->modo);
    }
}
