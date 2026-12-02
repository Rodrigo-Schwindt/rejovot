<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Una versión del prompt del asistente guardada en el historial.
 * El prompt activo vive en ai_configs.prompt_sistema; acá queda el registro
 * de cada publicación para poder restaurar una anterior.
 */
class PromptVersion extends Model
{
    protected $guarded = [];
}
