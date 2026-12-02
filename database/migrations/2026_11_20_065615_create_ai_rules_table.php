<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reglas de derivación configurables: cuando el mensaje del cliente contiene alguna
 * de las palabras/frases de una regla activa, la conversación se deriva a un vendedor
 * (bandeja). Se administran desde Centro IA → Reglas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_rules', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->text('palabras'); // palabras o frases disparadoras, separadas por coma
            $table->string('mensaje', 500)->nullable(); // mensaje al cliente al derivar (si está vacío, uno estándar)
            $table->boolean('activa')->default(true);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('ai_rules')->insert([
            ['nombre' => 'Pide hablar con una persona', 'palabras' => 'hablar con, vendedor, humano, una persona, asesor, operador, atención humana', 'mensaje' => null, 'activa' => true, 'orden' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['nombre' => 'Pregunta por precio', 'palabras' => 'precio, cuánto sale, cuánto cuesta, cuánto vale, cotización, presupuesto, lista de precios', 'mensaje' => 'El precio te lo confirma un vendedor. Te derivo con el equipo de Rejovot.', 'activa' => true, 'orden' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['nombre' => 'Pregunta por stock', 'palabras' => 'stock, disponible, disponibilidad, les queda, tienen disponible', 'mensaje' => 'La disponibilidad te la confirma un vendedor. Te derivo con el equipo.', 'activa' => true, 'orden' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['nombre' => 'Reclamo o garantía', 'palabras' => 'reclamo, garantía, devolución, devolver, falla, fallado, roto, rota, queja, factura', 'mensaje' => 'Esto lo maneja una persona del equipo. Te derivo con un vendedor de Rejovot.', 'activa' => true, 'orden' => 4, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_rules');
    }
};
