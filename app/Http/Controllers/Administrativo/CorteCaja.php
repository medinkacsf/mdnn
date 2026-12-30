<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/administrativo/cuentas/corte.php */
class CorteCaja extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Administrativo › Corte de caja
        // Lo cobrado en un periodo, por forma de pago y por cajero. Los pagos cancelados se muestran aparte.
        $u = usuario_actual();
        requiere_permiso('caja.corte');
        
        $desde = $get['desde'] ?? date('Y-m-d');
        $hasta = $get['hasta'] ?? $desde;
        foreach (['desde', 'hasta'] as $k) if (!DateTime::createFromFormat('Y-m-d', $$k)) $$k = date('Y-m-d');
        if ($hasta < $desde) [$desde, $hasta] = [$hasta, $desde];
        $cajero = (int) ($get['cajero'] ?? 0);
        
        $where = 'pg.creado_en >= ? AND pg.creado_en < ? + INTERVAL 1 DAY';
        $params = [$desde, $hasta];
        if ($cajero) { $where .= ' AND pg.usuario_id = ?'; $params[] = $cajero; }
        
        $pagos = filas(
            "SELECT pg.*, at.tipo AS tipo_atencion, p.expediente, p.nombre, p.primer_apellido, p.segundo_apellido,
                    CONCAT(us.nombre, ' ', us.apellidos) AS cajero, CONCAT(ux.nombre, ' ', ux.apellidos) AS quien_cancelo
               FROM " . T_PAGOS . " pg JOIN " . T_ATENCIONES . " at ON at.id = pg.atencion_id JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
               LEFT JOIN " . SQL_USUARIOS . " us ON us.id = pg.usuario_id LEFT JOIN " . SQL_USUARIOS . " ux ON ux.id = pg.cancelado_por
              WHERE $where ORDER BY pg.creado_en", $params);
        
        $validos = array_filter($pagos, fn($p) => !$p['cancelado']);
        $cancelados = array_filter($pagos, fn($p) => $p['cancelado']);
        $signo = fn(array $p) => ($p['tipo'] === 'devolucion' ? -1 : 1) * (float) $p['monto'];
        
        $por_forma = [];
        $por_cajero = [];
        foreach ($validos as $p) {
            $f = FORMAS_PAGO[$p['forma_pago']] ?? $p['forma_pago'];
            $por_forma[$f] = ($por_forma[$f] ?? 0) + $signo($p);
            $por_cajero[$p['cajero'] ?? '—'] = ($por_cajero[$p['cajero'] ?? '—'] ?? 0) + $signo($p);
        }
        // Ventas al público de la Farmacia Hospitalaria (ventas_publico de SIMA; metodo_pago guarda el nombre de la forma de pago)
        $formas_txt = array_flip(array_map('mb_strtoupper', FORMAS_PAGO));
        $ventas = array_map(function ($v) use ($formas_txt) {
            $v['forma_pago'] = $formas_txt[mb_strtoupper((string) $v['metodo_pago'])] ?? $v['metodo_pago'];
            return $v;
        }, filas("SELECT v.id_venta AS id, v.fecha_venta AS creado_en, 'Farmacia Hospitalaria' AS farmacia, v.cliente, v.metodo_pago, v.total, (v.status = 0) AS cancelada, '' AS motivo_cancelada,
                         TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS cajero
                    FROM ventas_publico v LEFT JOIN " . SQL_USUARIOS . " us ON us.id = v.id_usuario
                   WHERE v.fecha_venta >= ? AND v.fecha_venta < ? + INTERVAL 1 DAY" . ($cajero ? ' AND v.id_usuario = ?' : '') . " ORDER BY v.fecha_venta",
                 $cajero ? [$desde, $hasta, $cajero] : [$desde, $hasta]));
        foreach ($ventas as $v) {
            if ($v['cancelada']) continue;
            $f = FORMAS_PAGO[$v['forma_pago']] ?? $v['forma_pago'];
            $por_forma[$f] = ($por_forma[$f] ?? 0) + (float) $v['total'];
            $por_cajero[$v['cajero'] ?? '—'] = ($por_cajero[$v['cajero'] ?? '—'] ?? 0) + (float) $v['total'];
        }
        $total_ventas = array_sum(array_map(fn($v) => $v['cancelada'] ? 0 : (float) $v['total'], $ventas));
        arsort($por_forma);
        arsort($por_cajero);
        $total = array_sum($por_forma);
        $efectivo = $por_forma[FORMAS_PAGO['efectivo']] ?? 0;
        $cajeros = filas("SELECT DISTINCT us.id, CONCAT(us.nombre, ' ', us.apellidos) AS nombre FROM " . T_PAGOS . " pg JOIN " . SQL_USUARIOS . " us ON us.id = pg.usuario_id
                           WHERE pg.creado_en >= ? - INTERVAL 60 DAY ORDER BY nombre", [$desde]);
        
        if (isset($get['exportar'])) {
            requiere_permiso('exportar');
            auditar('exportar', 'pagos', null, ['seccion' => 'Corte de caja', 'desde' => $desde, 'hasta' => $hasta, 'registros' => count($pagos)]);
            return csv_descarga('corte_' . $desde . ($hasta !== $desde ? '_' . $hasta : '') . '.csv', ['Folio', 'Fecha', 'Expediente', 'Atención', 'Paciente', 'Tipo', 'Forma de pago', 'Detalle', 'Monto', 'Cajero', 'Cancelado', 'Motivo cancelación'], array_map(fn($p) => [$p['id'], $p['creado_en'], $p['expediente'], $p['atencion_id'], nombre_paciente($p), TIPOS_PAGO[$p['tipo']] ?? $p['tipo'],
                FORMAS_PAGO[$p['forma_pago']] ?? $p['forma_pago'], $p['detalle'], $signo($p), $p['cajero'], $p['cancelado'] ? 'Sí' : '', $p['motivo_cancelado']], $pagos));
        }

        $titulo_pagina = 'Corte de caja';
        return view('administrativo.cuentas.corte', get_defined_vars());
    }
}
