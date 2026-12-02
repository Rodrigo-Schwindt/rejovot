<?php

namespace App\Asesor;

use App\Models\AiConfig;
use App\Models\AiModelRoute;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente mínimo de la API de Anthropic (Messages), vía HTTP para no sumar
 * dependencias. Sin temperature: la API la rechaza. Si no hay API key, no llama
 * y lo dice (nunca simula una respuesta real).
 */
class Anthropic
{
    public function configurado(): bool
    {
        return filled(AiConfig::actual()->apiKeyEfectiva());
    }

    /**
     * @param  string  $system  instrucciones fijas (prompt del sistema)
     * @param  string  $datos  DATOS del catálogo para esta consulta (va al final del system)
     * @param  string  $mensaje  el mensaje del cliente (rol user)
     * @param  string  $tarea  qué modelo usar según el direccionamiento (texto|mejora)
     * @param  list<array{role:string, content:string}>  $historial  turnos previos de la charla (memoria)
     */
    public function responder(string $system, string $datos, string $mensaje, string $tarea = 'texto', array $historial = []): string
    {
        if (! $this->configurado()) {
            throw new RuntimeException('El Asesor IA no está configurado: falta REJOVOT_ANTHROPIC_API_KEY.');
        }

        $config = AiConfig::actual();

        $response = Http::timeout((int) config('asesor.timeout', 60))
            ->withHeaders([
                'x-api-key' => (string) $config->apiKeyEfectiva(),
                'anthropic-version' => '2023-06-01',
            ])
            ->acceptJson()
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => AiModelRoute::modeloPara($tarea),
                'max_tokens' => (int) config('asesor.max_tokens', 1200),
                'system' => trim($system."\n\n".$datos),
                'messages' => $this->mensajesApi($historial, $mensaje),
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Anthropic respondió HTTP '.$response->status().': '.$response->body());
        }

        // El modelo puede devolver bloques "thinking" antes del texto: tomamos el bloque de texto.
        foreach ((array) $response->json('content', []) as $bloque) {
            if (($bloque['type'] ?? '') === 'text') {
                return trim((string) ($bloque['text'] ?? ''));
            }
        }

        return '';
    }

    /**
     * Arma los `messages` para la API: el historial reciente + el mensaje actual
     * (rol user). Respeta la alternancia que exige Anthropic: junta turnos
     * consecutivos del mismo rol y descarta un assistant inicial (el primer turno
     * tiene que ser del usuario).
     *
     * @param  list<array{role:string, content:string}>  $historial
     * @return list<array{role:string, content:string}>
     */
    private function mensajesApi(array $historial, string $mensaje): array
    {
        $turnos = [];

        foreach ([...$historial, ['role' => 'user', 'content' => $mensaje]] as $t) {
            $rol = (($t['role'] ?? '') === 'assistant') ? 'assistant' : 'user';
            $contenido = trim((string) ($t['content'] ?? ''));
            if ($contenido === '') {
                continue;
            }

            $ultimo = array_key_last($turnos);
            if ($ultimo !== null && $turnos[$ultimo]['role'] === $rol) {
                $turnos[$ultimo]['content'] .= "\n".$contenido;
            } else {
                $turnos[] = ['role' => $rol, 'content' => $contenido];
            }
        }

        while ($turnos !== [] && $turnos[0]['role'] === 'assistant') {
            array_shift($turnos);
        }

        return array_values($turnos);
    }

    /**
     * Visión: le pasa una foto al modelo y una instrucción, devuelve el texto.
     *
     * @param  string  $base64  imagen en base64 (ya achicada)
     * @param  string  $mediaType  image/jpeg, image/png, image/webp
     */
    public function leerFoto(string $base64, string $mediaType, string $instruccion): string
    {
        if (! $this->configurado()) {
            throw new RuntimeException('El Asesor IA no está configurado: falta REJOVOT_ANTHROPIC_API_KEY.');
        }

        $config = AiConfig::actual();

        $response = Http::timeout((int) config('asesor.timeout', 60))
            ->withHeaders([
                'x-api-key' => (string) $config->apiKeyEfectiva(),
                'anthropic-version' => '2023-06-01',
            ])
            ->acceptJson()
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => AiModelRoute::modeloPara('foto'),
                'max_tokens' => (int) config('asesor.max_tokens', 2500),
                'messages' => [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $mediaType, 'data' => $base64]],
                        ['type' => 'text', 'text' => $instruccion],
                    ],
                ]],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Anthropic (visión) respondió HTTP '.$response->status().': '.$response->body());
        }

        foreach ((array) $response->json('content', []) as $bloque) {
            if (($bloque['type'] ?? '') === 'text') {
                return trim((string) ($bloque['text'] ?? ''));
            }
        }

        return '';
    }
}
