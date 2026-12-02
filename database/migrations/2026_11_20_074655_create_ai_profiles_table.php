<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Estilos de atención: tonos con nombre para el asistente. El estilo activo se
 * suma al prompt (sin reemplazarlo). Solo uno puede estar activo a la vez.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->text('instruccion'); // cómo debe sonar (se agrega al prompt)
            $table->boolean('activo')->default(false);
            $table->timestamps();
        });

        // Un par de estilos de ejemplo; ninguno activo por defecto (manda el prompt).
        $now = now();
        DB::table('ai_profiles')->insert([
            ['nombre' => 'Mostrador (canchero y directo)', 'instruccion' => 'Hablá como un vendedor de mostrador argentino: cercano, canchero y al grano. Tuteá, sin formalidades ni vueltas. Igual de preciso: nunca inventes ni afirmes compatibilidad sin el dato.', 'activo' => false, 'created_at' => $now, 'updated_at' => $now],
            ['nombre' => 'Formal y claro', 'instruccion' => 'Mantené un tono formal, cordial y claro. Respuestas prolijas y bien explicadas, sin perder precisión ni brevedad. Nunca inventes ni afirmes compatibilidad sin el dato.', 'activo' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_profiles');
    }
};
