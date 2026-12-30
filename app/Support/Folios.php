<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Consecutivos del sistema guardados en la tabla configuracion. */
class Folios
{
    /** Siguiente número de expediente: 2026-00001 (se reinicia cada año). */
    public static function expediente(): string
    {
        return DB::transaction(function () {
            $anio = now()->format('Y');
            $fila = DB::table('configuracion')->where('clave', 'consecutivo_expediente')->lockForUpdate()->first();
            [$a, $n] = array_pad(explode('-', (string) ($fila->valor ?? '')), 2, '0');
            $n = $a === $anio ? (int) $n + 1 : 1;
            DB::table('configuracion')->updateOrInsert(['clave' => 'consecutivo_expediente'], ['valor' => "$anio-$n", 'nombre' => 'Último número de expediente']);
            return sprintf('%s-%05d', $anio, $n);
        });
    }
}
