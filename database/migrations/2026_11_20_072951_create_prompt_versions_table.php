<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial del prompt del asistente: cada publicación (edición manual, mejora con
 * lo aprendido o restauración) queda guardada como una versión, para poder volver atrás.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prompt_versions', function (Blueprint $table) {
            $table->id();
            $table->longText('contenido');
            $table->string('nota')->nullable(); // de dónde salió esta versión
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_versions');
    }
};
