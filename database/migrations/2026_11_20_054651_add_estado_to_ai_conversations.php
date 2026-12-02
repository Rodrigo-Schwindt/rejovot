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
        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->string('modo', 16)->default('ia')->index();   // ia | pendiente | humano
            $table->unsignedBigInteger('operador_id')->nullable();
            $table->string('nombre_cliente')->nullable();
            $table->timestamp('ultimo_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->dropColumn(['modo', 'operador_id', 'nombre_cliente', 'ultimo_at']);
        });
    }
};
