<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Regla de derivación: si el mensaje del cliente contiene alguna de sus palabras
 * o frases y la regla está activa, la conversación se deriva a un vendedor.
 */
class AiRule extends Model
{
    protected $guarded = [];

    protected $casts = [
        'activa' => 'boolean',
        'orden' => 'integer',
    ];

    /**
     * Las palabras/frases disparadoras de la regla.
     *
     * @return list<string>
     */
    public function palabrasLista(): array
    {
        return collect(explode(',', (string) $this->palabras))
            ->map(fn (string $p): string => trim($p))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * La primera regla activa cuyo disparador aparece en el texto, o null.
     * Ignora acentos y mayúsculas (garantía == garantia).
     */
    public static function derivaPor(string $texto): ?self
    {
        $t = ' '.Str::lower(Str::ascii($texto)).' ';

        foreach (self::query()->where('activa', true)->orderBy('orden')->orderBy('id')->get() as $regla) {
            foreach ($regla->palabrasLista() as $palabra) {
                $p = Str::lower(Str::ascii($palabra));
                if ($p !== '' && str_contains($t, $p)) {
                    return $regla;
                }
            }
        }

        return null;
    }
}
