<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/administrativo/pacientes/index.php */
class PacientesLista extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Administrativo › Pacientes
        // Pacientes activos (internados o en consulta) y búsqueda en todos los expedientes.
        $u = usuario_actual();
        requiere_permiso('pacientes');
        
        $q = trim($get['q'] ?? '');
        $vista = in_array($get['vista'] ?? '', ['activos', 'historico'], true) ? $get['vista'] : 'activos';
        $tipo = $get['tipo'] ?? '';
        
        // Un número exacto de expediente o de id de atención abre la ficha directamente
        if ($q !== '') {
            $res = buscar_pacientes($q);
            if ($res && (count($res) === 1 || (int) $res[0]['prioridad'] < 2)) {
                ir(url('administrativo/pacientes/ficha?p=' . (int) $res[0]['id']));
            }
        }
        
        $grupos = [
            ''                => 'Todos',
            'hospitalizacion' => 'Hospitalizados',
            'urgencias'       => 'Urgencias y observación',
            'consulta'        => 'Consulta externa',
            'ambulatorio'     => 'Ambulatorios',
        ];
        $where = "at.estado = 'activa' AND at.tipo <> 'externo'";
        $params = [];
        if ($tipo === 'urgencias') $where .= " AND at.tipo IN ('urgencias','observacion')";
        elseif (isset($grupos[$tipo]) && $tipo !== '') { $where .= ' AND at.tipo = ?'; $params[] = $tipo; }
        
        $desde = $get['desde'] ?? date('Y-m-d', strtotime('-30 days'));
        $hasta = $get['hasta'] ?? date('Y-m-d');
        foreach (['desde', 'hasta'] as $k) if (!DateTime::createFromFormat('Y-m-d', $$k)) $$k = date('Y-m-d');
        
        $sql_lista = "SELECT at.id AS atencion_id, at.tipo, at.ingreso_en, at.alta_en, at.estado, at.motivo, at.cuenta_estado,
                             p.id AS paciente_id, p.expediente, p.nombre, p.primer_apellido, p.segundo_apellido, p.fecha_nacimiento, p.telefono, p.alergias,
                             TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) AS edad,
                             c.numero AS cama, ar.nombre AS area, ase.nombre AS aseguradora,
                             TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)) AS medico, s.saldo
                        FROM " . T_ATENCIONES . " at JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
                        LEFT JOIN " . T_CAMAS . " c ON c.atencion_id = at.id LEFT JOIN " . T_AREAS . " ar ON ar.id = c.area_id
                        LEFT JOIN " . T_ASEGURADORAS . " ase ON ase.id = at.aseguradora_id LEFT JOIN " . SQL_USUARIOS . " m ON m.id = at.medico_tratante_id
                        LEFT JOIN " . T_SALDOS . " s ON s.atencion_id = at.id";
        
        if ($vista === 'activos') {
            $lista = filas("$sql_lista WHERE $where ORDER BY FIELD(at.tipo, 'hospitalizacion', 'urgencias', 'observacion', 'ambulatorio', 'consulta'), at.ingreso_en", $params);
            $conteos = [];
            foreach (filas("SELECT tipo, COUNT(*) n FROM " . T_ATENCIONES . " x_T_ATENCIONES WHERE estado = 'activa' AND tipo <> 'externo' GROUP BY tipo") as $r) $conteos[$r['tipo']] = (int) $r['n'];
        } else {
            $lista = filas("$sql_lista WHERE at.ingreso_en >= ? AND at.ingreso_en < ? + INTERVAL 1 DAY ORDER BY at.id DESC LIMIT 500", [$desde, $hasta]);
        }
        
        if (isset($get['exportar']) && $vista === 'historico') {
            requiere_permiso('exportar');
            auditar('exportar', 'atenciones', null, ['seccion' => 'Expedientes registrados', 'registros' => count($lista)]);
            return csv_descarga('atenciones_' . $desde . '_a_' . $hasta . '.csv', ['Expediente', 'Id atención', 'Paciente', 'Edad', 'Tipo', 'Ingreso', 'Egreso', 'Área', 'Cama', 'Médico', 'Aseguradora', 'Saldo'], array_map(fn($r) => [$r['expediente'], $r['atencion_id'], nombre_paciente($r), $r['edad'], TIPOS_ATENCION[$r['tipo']] ?? $r['tipo'], $r['ingreso_en'], $r['alta_en'], $r['area'], $r['cama'], $r['medico'], $r['aseguradora'], $r['saldo']], $lista));
        }

        $titulo_pagina = 'Gestión de pacientes';
        return view('administrativo.pacientes.lista', get_defined_vars());
    }
}
