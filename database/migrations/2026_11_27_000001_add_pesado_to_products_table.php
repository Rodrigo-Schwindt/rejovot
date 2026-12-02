<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Productos «pesados»: los marca el admin a mano (no viene de Odoo y el sync
 * no lo pisa). En el sitio se ven desde «Pesados» del header, que es el
 * listado de Productos con ese filtro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('pesado')->default(false)->after('destacado')->index();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('pesado');
        });
    }
};
