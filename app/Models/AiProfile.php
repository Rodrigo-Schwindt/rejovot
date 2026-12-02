<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Estilo de atención del asistente: un tono con nombre. El estilo activo se suma
 * al prompt (sin reemplazarlo). Solo uno puede estar activo a la vez.
 */
class AiProfile extends Model
{
    protected $guarded = [];

    protected $casts = [
        'activo' => 'boolean',
    ];

    /** El estilo activo, o null si el asistente usa solo el prompt. */
    public static function activo(): ?self
    {
        return self::query()->where('activo', true)->first();
    }
}
