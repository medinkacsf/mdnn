<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Campos nuevos para Laboratorio, Banco de sangre, Patología e Imagen sobre las tablas de SIMA
 * (notificaciones_labo, notificaciones_imagen, notificaciones_sangre, notificaciones_pato).
 * Solo agrega lo que falta; se puede correr las veces que sea.
 */
return new class extends Migration
{
    private const CAMPOS = [
        'notificaciones_labo'   => ['resultado_texto' => 'TEXT NULL', 'prioridad' => "VARCHAR(10) NOT NULL DEFAULT 'normal'", 'motivo_cancelado' => 'VARCHAR(255) NULL'],
        'notificaciones_imagen' => ['prioridad' => "VARCHAR(10) NOT NULL DEFAULT 'normal'", 'motivo_cancelado' => 'VARCHAR(255) NULL'],
        'notificaciones_sangre' => ['resultado_texto' => 'TEXT NULL', 'prioridad' => "VARCHAR(10) NOT NULL DEFAULT 'normal'", 'motivo_cancelado' => 'VARCHAR(255) NULL', 'activo' => "VARCHAR(2) NOT NULL DEFAULT 'SI'"],
        'notificaciones_pato'   => ['resultado_texto' => 'TEXT NULL', 'prioridad' => "VARCHAR(10) NOT NULL DEFAULT 'normal'", 'motivo_cancelado' => 'VARCHAR(255) NULL', 'activo' => "VARCHAR(2) NOT NULL DEFAULT 'SI'"],
    ];

    public function up(): void
    {
        DB::statement("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
        try { DB::statement('SET SESSION innodb_strict_mode = 0'); } catch (\Throwable) {}
        foreach (self::CAMPOS as $tabla => $campos) {
            if (!Schema::hasTable($tabla)) continue;
            foreach ($campos as $campo => $tipo) {
                if (!Schema::hasColumn($tabla, $campo)) DB::statement("ALTER TABLE `$tabla` ADD COLUMN `$campo` $tipo");
            }
        }
    }

    public function down(): void {}
};
