<?php

namespace App\Http\Controllers\Pacientes;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/pacientes/index.php */
class Busqueda extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        $u = usuario_actual();
        requiere_permiso('pacientes');
        
        $texto = trim($get['q'] ?? '');
        $params = [];
        $where = '1 = 1';
        if ($texto !== '') {
            // Busca por nombre, expediente, CURP o número de cama
            $where = "(CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) LIKE ? OR p.expediente LIKE ? OR p.curp LIKE ? OR c.numero = ?)";
            $like = '%' . $texto . '%';
            $params = [$like, $like, $like, $texto];
        }
        $lista = filas(
            "SELECT p.id, p.expediente, p.fecha_nacimiento, p.sexo,
                    CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS paciente,
                    at.id AS atencion_id, at.estado, at.ingreso_en, c.numero AS cama
               FROM " . T_PACIENTES . " p
               LEFT JOIN " . T_ATENCIONES . " at ON at.id = (SELECT MAX(id) FROM " . T_ATENCIONES . " x_T_ATENCIONES WHERE paciente_id = p.id)
               LEFT JOIN " . T_CAMAS . " c ON c.atencion_id = at.id
              WHERE $where
              ORDER BY (at.estado = 'activa') DESC, p.primer_apellido, p.nombre
              LIMIT 100",
            $params
        );
        
        // Si la búsqueda encontró un solo paciente con atención, abrir directo su expediente
        if ($texto !== '' && count($lista) === 1) {
            $x = $lista[0];
            if ($x['atencion_id'] && $x['estado'] === 'activa' && puede('medico')) ir(url('medico/paciente?a=' . $x['atencion_id']));
            if ($x['atencion_id'] && $x['estado'] === 'activa' && puede('enfermeria')) ir(url('enfermeria/paciente?a=' . $x['atencion_id']));
            if (puede('pacientes')) ir(url('administrativo/pacientes/ficha?p=' . $x['id']));
        }

        $titulo_pagina = 'Pacientes';
        return view('pacientes.busqueda', get_defined_vars());
    }
}
