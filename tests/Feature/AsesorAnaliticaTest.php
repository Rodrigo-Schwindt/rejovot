<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\AiFeedback;
use App\Models\AiMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsesorAnaliticaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_analitica_muestra_las_metricas_y_los_huecos(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $conv = AiConversation::create(['sesion_token' => 'tok-1', 'modo' => 'humano', 'nombre_cliente' => 'Pablo']);
        AiMessage::create(['ai_conversation_id' => $conv->id, 'rol' => 'cliente', 'cuerpo' => 'tengo un gol trend 2015']);
        $asistente = AiMessage::create(['ai_conversation_id' => $conv->id, 'rol' => 'asistente', 'cuerpo' => 'No lo encontre', 'confianza' => 0.45]);
        AiMessage::create(['ai_conversation_id' => $conv->id, 'rol' => 'operador', 'cuerpo' => 'Hola, soy un vendedor']);
        AiFeedback::create(['ai_message_id' => $asistente->id, 'rating' => 'down', 'esperada' => 'El filtro que buscaba']);

        $this->actingAs($admin)
            ->get(route('admin.asesor.analitica'))
            ->assertOk()
            ->assertSee('Huecos de conocimiento')
            ->assertSee('Conversaciones por día')
            ->assertSee('tengo un gol trend 2015')   // la pregunta del hueco
            ->assertSee('El filtro que buscaba');     // la respuesta esperada
    }

    public function test_la_analitica_abre_sin_datos(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.asesor.analitica'))
            ->assertOk()
            ->assertSee('Sin huecos marcados');
    }
}
