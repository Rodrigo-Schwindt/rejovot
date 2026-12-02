<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Direccionamiento de modelos: qué modelo usa cada tarea del asistente.
 * Si una tarea no tiene modelo elegido, cae al modelo por defecto de Configuración.
 */
class AiModelRoute extends Model
{
    protected $guarded = [];

    /** Las tareas que se pueden direccionar (clave => etiqueta). */
    public const TAREAS = [
        'texto' => 'Respuestas de texto',
        'foto' => 'Lectura de fotos (visión)',
        'mejora' => 'Auto-mejora del prompt',
    ];

    /** El modelo elegido para una tarea, o el modelo por defecto si no hay. */
    public static function modeloPara(string $tarea): string
    {
        $modelo = self::query()->where('tarea', $tarea)->value('modelo');

        return $modelo ?: AiConfig::actual()->modeloEfectivo();
    }
}
