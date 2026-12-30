<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Base anterior (SIMA, u915450877_mdn): 169 tablas con sus nombres y campos, sin datos.
 * Si ya se cargó desde Workbench (database/sql/01_estructura_sima.sql), no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('paciente') && Schema::hasTable('reg_usuarios')) return;
        try { DB::statement('SET SESSION innodb_strict_mode = 0'); } catch (\Throwable) {}
        $sql = preg_replace('/^SET SESSION innodb_strict_mode.*$/mi', '', file_get_contents(database_path('sql/01_estructura_sima.sql')));
        DB::unprepared($sql);
    }

    public function down(): void
    {
        // La base anterior no se borra desde aquí.
    }
};
