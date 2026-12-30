<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/administrativo/documentos/hoja_frontal.php */
class HojaFrontal extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Administrativo › Documentos › Hoja frontal (NOM-004-SSA3-2012, numerales 5.2 y 5.9)
        // Identificación del establecimiento y del paciente, datos del ingreso y del responsable. Lista para imprimir.
        $u = usuario_actual();
        requiere_permiso(['pacientes', 'caja', 'expediente']);
        
        $aid = (int) ($get['a'] ?? 0);
        $at = fila(
            "SELECT at.*, p.*, at.id AS atencion_id, at.creado_por AS admitio_id, ase.nombre AS aseguradora, at.especialidad,
                    c.numero AS cama, ar.nombre AS area, CONCAT(ad.nombre, ' ', ad.apellidos) AS admitio
               FROM " . T_ATENCIONES . " at JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
               LEFT JOIN " . T_ASEGURADORAS . " ase ON ase.id = at.aseguradora_id
               LEFT JOIN " . T_CAMAS . " c ON c.atencion_id = at.id LEFT JOIN " . T_AREAS . " ar ON ar.id = c.area_id
               LEFT JOIN " . SQL_USUARIOS . " ad ON ad.id = at.creado_por
              WHERE at.id = ?", [$aid]);
        if (!$at) { avisar('peligro', 'No existe la atención #' . $aid . '.'); ir(url('administrativo')); }
        $at = array_merge(paciente_detalle((int) $at['paciente_id']) ?? [], $at);
        if (!$at['cama']) {
            // Ya dado de alta: la última cama que ocupó
            // Ya dado de alta: la cama con la que salió (dat_ingreso.cama_alta)
            $ultima = fila("SELECT c.numero, ar.nombre AS area FROM dat_ingreso i JOIN " . T_CAMAS . " c ON c.numero = CAST(i.cama_alta AS CHAR) JOIN " . T_AREAS . " ar ON ar.id = c.area_id WHERE i.id_atencion = ? AND i.cama_alta > 0 LIMIT 1", [$aid]);
            if ($ultima) { $at['cama'] = $ultima['numero']; $at['area'] = $ultima['area']; }
        }
        $medicos = filas("SELECT TRIM(CONCAT(IFNULL(CONCAT(u.titulo, ' '), ''), u.nombre, ' ', u.apellidos)) AS nombre, u.cedula, am.orden
                            FROM " . T_ATENCION_MEDICOS . " am JOIN " . SQL_USUARIOS . " u ON u.id = am.usuario_id WHERE am.atencion_id = ? ORDER BY am.orden", [$aid]);
        if (!$medicos && $at['medico_tratante_id']) {
            $medicos = filas("SELECT TRIM(CONCAT(IFNULL(CONCAT(titulo, ' '), ''), nombre, ' ', apellidos)) AS nombre, cedula, 1 AS orden FROM " . SQL_USUARIOS . " x_SQL_USUARIOS WHERE id = ?", [$at['medico_tratante_id']]);
        }
        $v = fn($x) => ($x === null || $x === '') ? '—' : e((string) $x);

        $titulo_pagina = 'Hoja frontal · atención ' . $aid;
        return view('administrativo.hoja_frontal', get_defined_vars());
    }
}
