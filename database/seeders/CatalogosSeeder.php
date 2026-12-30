<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos en las tablas de la base anterior. Solo se cargan si la tabla está vacía:
 *   oficiales NOM-024 (estados, municipios, localidades, códigos postales, CIE-10, procedimientos, nacionalidad, religión, lenguas, formación)
 *   y del hospital como ejemplo (especialidades, dietas, unidades de surtido, aseguradoras, camas, servicios y medicamentos).
 */
class CatalogosSeeder extends Seeder
{
    use CargaSql;

    public function run(): void
    {
        DB::statement("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION,NO_AUTO_VALUE_ON_ZERO'");
        foreach (glob(database_path('seeders/datos_sima/*.sql')) as $f) {
            $tabla = preg_replace('/^\d+_/', '', basename($f, '.sql'));
            if (DB::table($tabla)->exists()) {
                $this->command?->getOutput()->writeln("  $tabla · ya tiene datos, no se toca");
                continue;
            }
            $this->cargarSql(basename($f));
        }
    }
}
