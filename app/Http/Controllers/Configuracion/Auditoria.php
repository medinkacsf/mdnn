<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de ../../../tmp/port/x/auditoria.php */
class Auditoria extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Configuración › Auditoría y seguridad
        // Quién hizo qué, cuándo, en qué módulo, sobre qué registro, desde qué IP y dispositivo.
        $u = usuario_actual();
        requiere_permiso('auditoria');
        
        // ------------------------------------------------------------- Filtros
        $hoy = date('Y-m-d');
        $rapidos = [
            'Hoy'             => [$hoy, $hoy],
            'Ayer'            => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
            'Últimos 7 días'  => [date('Y-m-d', strtotime('-6 days')), $hoy],
            'Este mes'        => [date('Y-m-01'), $hoy],
        ];
        $f = [
            'usuario' => (int) ($get['usuario'] ?? 0),
            'rol'     => (int) ($get['rol'] ?? 0),
            'modulo'  => trim($get['modulo'] ?? ''),
            'tipo'    => trim($get['tipo'] ?? ''),
            'accion'  => trim($get['accion'] ?? ''),
            'desde'   => $get['desde'] ?? $rapidos['Últimos 7 días'][0],
            'hasta'   => $get['hasta'] ?? $hoy,
            'q'       => trim($get['q'] ?? ''),
        ];
        foreach (['desde', 'hasta'] as $k) if (!DateTime::createFromFormat('Y-m-d', $f[$k])) $f[$k] = $hoy;
        if ($f['desde'] > $f['hasta']) [$f['desde'], $f['hasta']] = [$f['hasta'], $f['desde']];
        
        $periodo = ['a.creado_en >= ?', 'a.creado_en < ? + INTERVAL 1 DAY'];
        $where = $periodo;
        $params = [$f['desde'], $f['hasta']];
        if ($f['usuario']) { $where[] = 'a.usuario_id = ?'; $params[] = $f['usuario']; }
        if ($f['rol'])     { $where[] = 'us.rol_id = ?';    $params[] = $f['rol']; }
        if (isset(modulos_auditoria()[$f['modulo']])) $where[] = modulos_auditoria()[$f['modulo']];
        if (isset(TIPOS_ACCION[$f['tipo']])) {
            $ks = array_keys(array_filter(ACCIONES, fn($x) => $x[1] === $f['tipo']));
            $where[] = 'a.accion IN (' . implode(',', array_fill(0, count($ks), '?')) . ')';
            $params = array_merge($params, $ks);
        }
        if ($f['accion'] !== '') { $where[] = 'a.accion = ?'; $params[] = $f['accion']; }
        if ($f['q'] !== '') {
            $where[] = '(a.ip LIKE ? OR CONCAT_WS(\' \', a.detalle, a.despues, a.antes) LIKE ? OR a.dispositivo LIKE ?)';
            array_push($params, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%");
        }
        $desde_sql = "FROM " . SQL_AUDITORIA . " a LEFT JOIN " . SQL_USUARIOS . " us ON us.id = a.usuario_id LEFT JOIN " . SQL_ROLES . " r ON r.id = us.rol_id";
        $sql_base = "$desde_sql WHERE " . implode(' AND ', $where);
        $campos = "a.*, us.usuario, us.foto, us.nombre, us.apellidos, r.nombre AS rol_nombre, r.color AS rol_color,
                   TRIM(CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos)) AS quien";
        
        // ------------------------------------------------------------ Exportar
        if (isset($get['exportar'])) {
            requiere_permiso('exportar');
            $todas = filas("SELECT $campos $sql_base ORDER BY a.id DESC LIMIT 50000", $params);
            auditar('exportar', 'auditoria', null, ['seccion' => 'Auditoría', 'registros' => count($todas), 'periodo' => $f['desde'] . ' a ' . $f['hasta']]);
            descargar(csv_descarga('auditoria_' . $f['desde'] . '_a_' . $f['hasta'] . '.csv',
                ['Fecha y hora', 'Usuario', 'Nombre', 'Rol', 'Módulo', 'Acción', 'Registro', 'Estado', 'IP', 'Navegador', 'Sistema', 'Detalle'],
                array_map(function ($r) {
                    $det = auditoria_detalle($r);
                    $disp = describir_dispositivo($r['dispositivo']);
                    return [$r['creado_en'], $r['usuario'], $r['quien'], $r['rol_nombre'], modulo_de($r, $det), accion_texto($r['accion']),
                            $det['registro'] ?? $r['registro_id'], estado_de($r['accion'])[0], $r['ip'], $disp['navegador'], $disp['so'],
                            json_encode($det, JSON_UNESCAPED_UNICODE)];
                }, $todas)));
        }
        
        // --------------------------------------------------------------- Datos
        $por_pagina = 50;
        $pagina = max(1, (int) ($get['p'] ?? 1));
        $total = (int) valor("SELECT COUNT(*) $sql_base", $params);
        $filas = filas("SELECT $campos $sql_base ORDER BY a.id DESC LIMIT $por_pagina OFFSET " . (($pagina - 1) * $por_pagina), $params);
        $paginas = max(1, (int) ceil($total / $por_pagina));
        
        // Indicadores del periodo elegido
        $pp = [$f['desde'], $f['hasta']];
        $per = 'creado_en >= ? AND creado_en < ? + INTERVAL 1 DAY';
        $ph = implode(',', array_fill(0, count(CAMBIOS_IMPORTANTES), '?'));
        $ind = [
            'acciones'    => (int) valor("SELECT COUNT(*) FROM " . SQL_AUDITORIA . " t_AUDITORIA WHERE $per", $pp),
            'usuarios'    => (int) valor("SELECT COUNT(DISTINCT usuario_id) FROM " . SQL_AUDITORIA . " t_AUDITORIA WHERE $per AND usuario_id IS NOT NULL", $pp),
            'sospechosos' => (int) valor("SELECT COUNT(*) FROM (SELECT ip FROM " . SQL_AUDITORIA . " t_AUDITORIA WHERE $per AND accion = 'login.fallido' GROUP BY ip HAVING COUNT(*) >= 3) t", $pp),
            'denegados'   => (int) valor("SELECT COUNT(*) FROM " . SQL_AUDITORIA . " t_AUDITORIA WHERE $per AND accion IN ('acceso.denegado', 'login.fallido')", $pp),
            'cambios'     => (int) valor("SELECT COUNT(*) FROM " . SQL_AUDITORIA . " t_AUDITORIA WHERE $per AND accion IN ($ph)", array_merge($pp, CAMBIOS_IMPORTANTES)),
            'exportes'    => (int) valor("SELECT COUNT(*) FROM " . SQL_AUDITORIA . " t_AUDITORIA WHERE $per AND accion IN ('exportar', 'imprimir')", $pp),
        ];
        // Alertas de las últimas 24 horas: 3 o más intentos fallidos desde la misma IP
        $alertas = filas("SELECT ip, COUNT(*) AS intentos, MAX(creado_en) AS ultimo,
                                 GROUP_CONCAT(DISTINCT JSON_UNQUOTE(JSON_EXTRACT(despues, '$.usuario')) SEPARATOR ', ') AS usuarios
                            FROM " . SQL_AUDITORIA . " t_AUDITORIA WHERE accion = 'login.fallido' AND creado_en >= NOW() - INTERVAL 1 DAY
                           GROUP BY ip HAVING COUNT(*) >= 3 ORDER BY intentos DESC LIMIT 5");
        $ultima = fila("SELECT a.creado_en, a.accion, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . SQL_AUDITORIA . " a LEFT JOIN " . SQL_USUARIOS . " us ON us.id = a.usuario_id ORDER BY a.id DESC LIMIT 1");
        
        $usuarios = filas("SELECT id, TRIM(CONCAT(nombre, ' ', apellidos)) AS nombre, usuario FROM " . SQL_USUARIOS . " t_USUARIOS ORDER BY nombre");
        $roles = filas('SELECT id, nombre FROM ' . SQL_ROLES . ' t_ROLES ORDER BY nombre');
        $chip = ['acceso' => '', 'ver' => 'chip--primario', 'crear' => 'chip--ok', 'editar' => 'chip--primario', 'firmar' => 'chip--ok',
                 'quitar' => 'chip--peligro', 'imprimir' => 'chip--aviso', 'alerta' => 'chip--rosa'];
        $enlace = function (array $extra) use ($f): string {
            return url('configuracion/auditoria') . '?' . http_build_query(array_filter($extra + $f, fn($v) => $v !== '' && $v !== 0 && $v !== null));
        };
        $hay_filtros = $f['usuario'] || $f['rol'] || $f['modulo'] !== '' || $f['tipo'] !== '' || $f['accion'] !== '' || $f['q'] !== '';

        $titulo_pagina = 'Auditoría y seguridad';
        return view('configuracion.auditoria', get_defined_vars());
    }
}
