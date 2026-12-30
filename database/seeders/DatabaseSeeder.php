<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan db:seed
     * Catálogos (NOM-024 y del hospital), roles y permisos, y usuarios de prueba, en las tablas de la base anterior.
     * Lo que ya tiene datos no se toca.
     */
    public function run(): void
    {
        $this->call([
            CatalogosSeeder::class,
            AccesoSeeder::class,
            EjemplosSeeder::class,   // pacientes ficticios para probar (solo si no hay pacientes)
        ]);
    }
}
