<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/administrativo/cuentas/index.php */
class CuentasLista extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Administrativo › Cuentas
        // Cuentas abiertas y cerradas de cada atención: subtotal, IVA, total, pagos y saldo.
        $u = usuario_actual();
        if (!puede('caja') && puede('caja.corte')) ir(url('administrativo/cuentas/corte'));
        requiere_permiso('caja');
        
        $vista = ($get['vista'] ?? '') === 'cerradas' ? 'cerradas' : 'abiertas';
        $q = trim($get['q'] ?? '');
        $desde = $get['desde'] ?? date('Y-m-d', strtotime('-30 days'));
        $hasta = $get['hasta'] ?? date('Y-m-d');
        foreach (['desde', 'hasta'] as $k) if (!DateTime::createFromFormat('Y-m-d', $$k)) $$k = date('Y-m-d');
        
        $where = $vista === 'abiertas' ? "at.cuenta_estado = 'abierta'" : "at.cuenta_estado = 'cerrada' AND at.cuenta_cerrada_en >= ? AND at.cuenta_cerrada_en < ? + INTERVAL 1 DAY";
        $params = $vista === 'abiertas' ? [] : [$desde, $hasta];
        if ($q !== '') {
            $where .= " AND (p.expediente = ? OR at.id = ? OR CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) LIKE ?)";
            array_push($params, $q, ctype_digit($q) ? (int) $q : 0, '%' . $q . '%');
        }
        $cuentas = filas(
            "SELECT at.id AS atencion_id, at.tipo, at.estado, at.ingreso_en, at.alta_en, at.cuenta_cerrada_en,
                    p.id AS paciente_id, p.expediente, p.nombre, p.primer_apellido, p.segundo_apellido,
                    c.numero AS cama, ase.nombre AS aseguradora, at.especialidad,
                    TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)) AS medico,
                    s.subtotal, s.iva, s.cargos, s.pagos, s.saldo
               FROM " . T_ATENCIONES . " at JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
               LEFT JOIN " . T_CAMAS . " c ON c.atencion_id = at.id LEFT JOIN " . T_ASEGURADORAS . " ase ON ase.id = at.aseguradora_id
               LEFT JOIN " . SQL_USUARIOS . " m ON m.id = at.medico_tratante_id
               JOIN " . T_SALDOS . " s ON s.atencion_id = at.id
              WHERE $where ORDER BY " . ($vista === 'abiertas' ? '(at.estado = \'activa\') ASC, s.saldo DESC' : 'at.cuenta_cerrada_en DESC') . " LIMIT 500",
            $params
        );
        $tot = ['cargos' => 0, 'pagos' => 0, 'saldo' => 0];
        foreach ($cuentas as $c) foreach ($tot as $k => $_) $tot[$k] += (float) $c[$k];
        $por_cerrar = count(array_filter($cuentas, fn($c) => $c['estado'] !== 'activa' && abs((float) $c['saldo']) < 0.01));
        
        if (isset($get['exportar'])) {
            requiere_permiso('exportar');
            auditar('exportar', 'atenciones', null, ['seccion' => 'Cuentas ' . $vista, 'registros' => count($cuentas)]);
            return csv_descarga('cuentas_' . $vista . '_' . date('Y-m-d') . '.csv', ['Expediente', 'Id atención', 'Paciente', 'Tipo', 'Estado', 'Cama', 'Médico', 'Aseguradora', 'Subtotal', 'IVA', 'Total', 'Pagado', 'Saldo', 'Ingreso', 'Alta'], array_map(fn($c) => [$c['expediente'], $c['atencion_id'], nombre_paciente($c), TIPOS_ATENCION[$c['tipo']] ?? '', $c['estado'], $c['cama'], $c['medico'], $c['aseguradora'],
                $c['subtotal'], $c['iva'], $c['cargos'], $c['pagos'], $c['saldo'], $c['ingreso_en'], $c['alta_en']], $cuentas));
        }

        $titulo_pagina = 'Gestión de cuentas';
        return view('administrativo.cuentas.lista', get_defined_vars());
    }
}
