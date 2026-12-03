<?php

namespace Tests\Feature;

use App\Models\AiConfig;
use App\Models\PromptVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsesorVersionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guardar_un_prompt_distinto_crea_una_version(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.asesor.save'), [
            'modelo' => 'claude-opus-5-5',
            'prompt_sistema' => 'Prompt nuevo de prueba.',
            'confianza_minima' => '0.85',
        ])->assertRedirect();

        $this->assertDatabaseHas('prompt_versions', [
            'contenido' => 'Prompt nuevo de prueba.',
            'nota' => 'Edición manual',
        ]);
    }

    public function test_restaurar_vuelve_el_prompt_a_una_version_anterior(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $vieja = PromptVersion::create(['contenido' => 'Prompt viejo.', 'nota' => 'v1']);
        PromptVersion::create(['contenido' => 'Prompt actual.', 'nota' => 'v2']);
        AiConfig::actual()->update(['prompt_sistema' => 'Prompt actual.']);

        $this->actingAs($admin)
            ->post(route('admin.asesor.versiones.restaurar', $vieja))
            ->assertRedirect(route('admin.asesor.versiones'));

        $this->assertSame('Prompt viejo.', AiConfig::query()->value('prompt_sistema'));
        $this->assertDatabaseHas('prompt_versions', [
            'contenido' => 'Prompt viejo.',
            'nota' => 'Restauración de una versión anterior',
        ]);
    }

    public function test_la_pagina_siembra_la_version_en_uso(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.asesor.versiones'))
            ->assertOk()
            ->assertSee('Prompt en uso');

        $this->assertGreaterThan(0, PromptVersion::count());
    }
}
