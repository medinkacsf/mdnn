<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Farmacia Central y traspasos entre farmacias.
 * SIMA tenía dos inventarios: stock (Farmacia hospitalaria, catálogo item) y stock_ceye
 * (Farmacia de quirófano, catálogo material_ceye). Aquí se agregan las tablas del almacén
 * central que compra y surte a las dos, los pedidos entre farmacias, las devoluciones al
 * central y los paquetes de la farmacia hospitalaria (igual que paquetes_ceye).
 * Mismo SQL que database/sql/04_farmacia_central.sql. Se puede correr las veces que sea.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
        $sql = file_get_contents(database_path('sql/04_farmacia_central.sql'));
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $st) DB::statement($st);
    }

    public function down(): void {}
};
