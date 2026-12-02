<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Direccionamiento de modelos: qué modelo de IA usa cada tarea del asistente
 * (respuestas de texto, lectura de fotos, auto-mejora del prompt). Si una tarea
 * no tiene modelo elegido, usa el modelo por defecto de Configuración.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_model_routes', function (Blueprint $table) {
            $table->id();
            $table->string('tarea')->unique(); // texto | foto | mejora
            $table->string('modelo')->nullable();
            $table->timestamps();
        });

        $now = now();
        $modelo = (string) config('asesor.modelo');
        DB::table('ai_model_routes')->insert([
            ['tarea' => 'texto', 'modelo' => $modelo, 'created_at' => $now, 'updated_at' => $now],
            ['tarea' => 'foto', 'modelo' => $modelo, 'created_at' => $now, 'updated_at' => $now],
            ['tarea' => 'mejora', 'modelo' => $modelo, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_model_routes');
    }
};
