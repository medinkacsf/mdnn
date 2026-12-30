<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

/** Ejecuta un archivo .sql de database/seeders/datos_sima sentencia por sentencia. */
trait CargaSql
{
    protected function cargarSql(string $archivo, string $carpeta = 'datos_sima'): void
    {
        $ruta = database_path('seeders/' . $carpeta . '/' . $archivo);
        $sql = file_get_contents($ruta);
        $n = 0;
        foreach (preg_split('/;\R/', $sql) as $sentencia) {
            $sentencia = trim(preg_replace('/^--.*$/m', '', $sentencia));
            if ($sentencia === '') continue;
            DB::unprepared($sentencia);
            $n++;
        }
        $this->command?->getOutput()->writeln("  <info>$archivo</info> · $n bloques");
    }
}
