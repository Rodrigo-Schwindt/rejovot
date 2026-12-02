<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ai_configs', function (Blueprint $table) {
            // Umbral: por debajo de esta confianza, el asistente no afirma compatibilidad.
            $table->decimal('confianza_minima', 3, 2)->default(0.85)->after('activa');
        });

        Schema::table('ai_messages', function (Blueprint $table) {
            // Confianza de la respuesta (0 a 1). Para el aprendizaje y la analítica.
            $table->decimal('confianza', 3, 2)->nullable()->after('productos');
        });
    }

    public function down(): void
    {
        Schema::table('ai_configs', function (Blueprint $table) {
            $table->dropColumn('confianza_minima');
        });
        Schema::table('ai_messages', function (Blueprint $table) {
            $table->dropColumn('confianza');
        });
    }
};
