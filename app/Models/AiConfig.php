<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configuración del Asesor IA (una sola fila), editable desde el admin.
 * La API key se guarda cifrada. Cualquier valor vacío cae a config/asesor.php
 * (que lee del .env), así el motor funciona aunque el admin no haya tocado nada.
 */
class AiConfig extends Model
{
    protected $guarded = [];

    protected $casts = [
        'api_key' => 'encrypted',
        'horarios' => 'array',
        'activa' => 'boolean',
    ];

    private static ?self $memo = null;

    public static function actual(): self
    {
        return self::$memo ??= static::query()->firstOrCreate([], [
            'modelo' => config('asesor.modelo'),
            'prompt_sistema' => config('asesor.prompt_sistema'),
            'activa' => true,
        ]);
    }

    /** Olvida la instancia memoizada (para los tests y procesos de larga vida). */
    public static function olvidar(): void
    {
        self::$memo = null;
    }

    public function modeloEfectivo(): string
    {
        return $this->modelo ?: (string) config('asesor.modelo');
    }

    public function apiKeyEfectiva(): ?string
    {
        return $this->api_key ?: config('asesor.api_key');
    }

    public function promptEfectivo(): string
    {
        return $this->prompt_sistema ?: (string) config('asesor.prompt_sistema');
    }

    public function confianzaMinima(): float
    {
        return (float) ($this->confianza_minima ?? 0.85);
    }

    public const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    public function usaHorarios(): bool
    {
        return (bool) (($this->horarios['usar'] ?? false));
    }

    /** @return array<int, array{activo:bool, desde:string, hasta:string}> */
    public function horariosDias(): array
    {
        $dias = (array) ($this->horarios['dias'] ?? []);
        $out = [];

        foreach (self::DIAS as $n => $label) {
            $d = (array) ($dias[$n] ?? $dias[(string) $n] ?? []);
            $out[$n] = [
                'activo' => (bool) ($d['activo'] ?? ($n <= 6)),
                'desde' => (string) ($d['desde'] ?? '08:00'),
                'hasta' => (string) ($d['hasta'] ?? '18:00'),
            ];
        }

        return $out;
    }

    /** ¿Puede responder sola ahora? Apagada = no. Con horarios = solo en el día/hora. */
    public function disponibleAhora(): bool
    {
        if (! $this->activa) {
            return false;
        }

        if (! $this->usaHorarios()) {
            return true;
        }

        $ahora = now('America/Argentina/Buenos_Aires');
        $dia = $this->horariosDias()[$ahora->dayOfWeekIso] ?? null;

        if ($dia === null || ! $dia['activo']) {
            return false;
        }

        $hm = $ahora->format('H:i');

        return $dia['desde'] <= $hm && $hm <= $dia['hasta'];
    }
}
