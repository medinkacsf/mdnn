<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de ../../../tmp/port/x/roles.php */
class Roles extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Configuración › Personal y accesos › Roles y permisos
        // Izquierda: roles del hospital. Derecha: permisos, personas asignadas e historial del rol elegido.
        $u = usuario_actual();
        requiere_permiso('config.roles');
        
        $validas = claves_permisos();
        $rol_id = (int) ($get['rol'] ?? 0);
        $vista = in_array($get['vista'] ?? '', ['permisos', 'usuarios', 'historial'], true) ? $get['vista'] : 'permisos';
        $soy_admin = $u['rol'] === 'admin';
        $id_admin = (int) valor("SELECT id FROM " . SQL_ROLES . " t_ROLES WHERE clave = 'admin'");
        
        /* ------------------------------------------------------------ Acciones */
        if (request()->isMethod('post')) {
            csrf_verificar();
            $accion = $post['accion'] ?? '';
            $id = (int) ($post['rol_id'] ?? 0);
            $volver_a = $post['vista'] ?? 'permisos';
            try {
                if ($accion === 'guardar_rol') {
                    $nombre = trim($post['nombre'] ?? '');
                    $desc = trim($post['descripcion'] ?? '');
                    $color = strtoupper($post['color'] ?? '#1F63E0');
                    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 60) throw new RuntimeException('El nombre del rol debe tener entre 3 y 60 letras.');
                    if (!preg_match('/^#[0-9A-F]{6}$/', $color)) $color = '#1F63E0';
                    if ($id) {
                        $r = fila('SELECT * FROM ' . SQL_ROLES . ' t_ROLES WHERE id = ?', [$id]);
                        if (!$r || $r['es_sistema']) throw new RuntimeException('Este rol no se puede modificar.');
                        q('UPDATE rol SET rol = ?, descripcion = ?, color = ? WHERE id_rol = ?', [$nombre, $desc ?: null, $color, $id]);
                        auditar('rol.editar', 'rol', $id, ['registro' => $nombre, 'cambios' => array_filter([
                            'nombre' => $r['nombre'] !== $nombre ? [$r['nombre'], $nombre] : null,
                            'descripcion' => (string) $r['descripcion'] !== $desc ? [$r['descripcion'], $desc] : null,
                            'color' => $r['color'] !== $color ? [$r['color'], $color] : null,
                        ])]);
                        avisar('ok', 'Rol actualizado.');
                    } else {
                        $clave = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $nombre))), '_') ?: 'rol';
                        if (valor('SELECT 1 FROM ' . SQL_ROLES . ' t_ROLES WHERE clave = ?', [$clave])) $clave .= '_' . substr(bin2hex(random_bytes(2)), 0, 4);
                        \DB::beginTransaction();
                        q('INSERT INTO rol (rol, clave, descripcion, color) VALUES (?, ?, ?, ?)', [$nombre, $clave, $desc ?: null, $color]);
                        $id = (int) db()->lastInsertId();
                        q("INSERT INTO seg_rol_config (id_rol, descripcion, menu_inicio, acceso_total, activo) VALUES (?, ?, 'inicio', 0, 1)", [$id, $desc ?: $nombre]);
                        $copia = (int) ($post['copiar_de'] ?? 0);
                        $copiados = [];
                        if ($copia) {
                            $copiados = $copia === $id_admin ? $validas : array_column(filas('SELECT permiso FROM ' . SQL_PERMISOS . ' t_PERMISOS WHERE usuario_id IS NULL AND rol_id = ?', [$copia]), 'permiso');
                            foreach ($copiados as $p) q('INSERT IGNORE INTO seg_rol_permiso (id_rol, id_permiso) VALUES (?, ?)', [$id, \App\Support\Permisos::idDe($p)]);
                        }
                        \DB::commit();
                        auditar('rol.crear', 'rol', $id, ['registro' => $nombre, 'copiado_de' => $copia ? valor('SELECT nombre FROM ' . SQL_ROLES . ' t_ROLES WHERE id = ?', [$copia]) : null, 'agregados' => $copiados]);
                        avisar('ok', $copia ? 'Rol creado con los permisos copiados. Ajusta lo que necesites.' : 'Rol creado. Ahora elige qué puede ver y hacer.');
                    }
                    ir(url('configuracion/roles?rol=' . $id));
                }
        
                if ($accion === 'permisos') {
                    $r = fila('SELECT * FROM ' . SQL_ROLES . ' t_ROLES WHERE id = ?', [$id]);
                    if (!$r || $r['es_sistema']) throw new RuntimeException('El Administrador siempre tiene acceso total; sus permisos no se cambian.');
                    $nuevos = array_values(array_intersect($validas, (array) ($post['permisos'] ?? [])));
                    if (!$soy_admin && (int) $u['rol_id'] === $id && !in_array('config.roles', $nuevos, true)) {
                        throw new RuntimeException('No puedes quitarle "Roles y permisos" a tu propio rol: perderías el acceso a esta pantalla.');
                    }
                    $antes = array_column(filas('SELECT permiso FROM ' . SQL_PERMISOS . ' t_PERMISOS WHERE usuario_id IS NULL AND rol_id = ?', [$id]), 'permiso');
                    \DB::beginTransaction();
                    q('DELETE FROM seg_rol_permiso WHERE id_rol = ?', [$id]);
                    foreach ($nuevos as $p) q('INSERT IGNORE INTO seg_rol_permiso (id_rol, id_permiso) VALUES (?, ?)', [$id, \App\Support\Permisos::idDe($p)]);
                    \DB::commit();
                    $agregados = array_values(array_diff($nuevos, $antes));
                    $quitados  = array_values(array_diff($antes, $nuevos));
                    if ($agregados || $quitados) auditar('rol.permisos', 'rol', $id, ['registro' => $r['nombre'], 'agregados' => $agregados, 'quitados' => $quitados]);
                    avisar('ok', $agregados || $quitados
                        ? 'Permisos guardados (' . count($agregados) . ' agregados, ' . count($quitados) . ' quitados). Las personas con este rol los verán al cambiar de pantalla.'
                        : 'No hubo cambios.');
                }
        
                if ($accion === 'asignar') {
                    // Cambiar el rol de una persona
                    $persona = fila('SELECT id, usuario, rol_id FROM ' . SQL_USUARIOS . ' t_USUARIOS WHERE id = ?', [(int) ($post['usuario_id'] ?? 0)]);
                    $nuevo = (int) ($post['nuevo_rol'] ?? 0);
                    $destino = fila('SELECT id, nombre, activo FROM ' . SQL_ROLES . ' t_ROLES WHERE id = ?', [$nuevo]);
                    if (!$persona || !$destino) throw new RuntimeException('Elige una persona y un rol.');
                    if (!$destino['activo']) throw new RuntimeException('Ese rol está desactivado.');
                    if (!puede('config.personal')) throw new RuntimeException('Para cambiar el rol de una persona necesitas también el permiso "Personal y usuarios".');
                    if (!$soy_admin && ($nuevo === $id_admin || (int) $persona['rol_id'] === $id_admin)) throw new RuntimeException('Solo un administrador puede asignar o quitar el rol de Administrador.');
                    if ((int) $persona['id'] === (int) $u['id']) throw new RuntimeException('No puedes cambiar tu propio rol.');
                    if ((int) $persona['rol_id'] !== $nuevo) {
                        $anterior = valor('SELECT nombre FROM ' . SQL_ROLES . ' t_ROLES WHERE id = ?', [$persona['rol_id']]);
                        q('UPDATE reg_usuarios SET id_rol = ? WHERE id_usua = ?', [$nuevo, $persona['id']]);
                        auditar('rol.asignar', 'rol', $nuevo, ['registro' => $destino['nombre'], 'persona' => $persona['usuario'], 'de_rol_id' => (int) $persona['rol_id'], 'cambios' => ['rol' => [$anterior, $destino['nombre']]]]);
                        avisar('ok', $persona['usuario'] . ' ahora tiene el rol ' . $destino['nombre'] . '.');
                    }
                }
        
                if ($accion === 'estado') {
                    $r = fila('SELECT * FROM ' . SQL_ROLES . ' t_ROLES WHERE id = ?', [$id]);
                    if (!$r || $r['es_sistema']) throw new RuntimeException('Este rol no se puede desactivar.');
                    if ($r['activo'] && valor('SELECT COUNT(*) FROM ' . SQL_USUARIOS . ' t_USUARIOS WHERE rol_id = ? AND activo = 1', [$id]) > 0) {
                        throw new RuntimeException('Hay personas activas con este rol. Cámbialas a otro rol antes de desactivarlo.');
                    }
                    q('INSERT INTO seg_rol_config (id_rol, descripcion, menu_inicio, acceso_total, activo) VALUES (?, ?, \'inicio\', 0, ?) ON DUPLICATE KEY UPDATE activo = VALUES(activo)', [$id, $r['nombre'], $r['activo'] ? 0 : 1]);
                    auditar($r['activo'] ? 'config.desactivar' : 'config.activar', 'rol', $id, ['seccion' => 'Roles', 'registro' => $r['nombre']]);
                    avisar('ok', $r['activo'] ? 'Rol desactivado.' : 'Rol activado.');
                }
            } catch (RuntimeException | PDOException $e) {
                if ((\DB::transactionLevel() > 0)) \DB::rollBack();
                avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
            }
            ir(url('configuracion/roles' . ($id ? '?rol=' . $id . '&vista=' . urlencode($volver_a) : '')));
        }
        
        /* ------------------------------------------------------------- Datos */
        $roles = filas(
            'SELECT r.*, (SELECT COUNT(*) FROM ' . SQL_USUARIOS . ' t_USUARIOS WHERE rol_id = r.id AND activo = 1) AS usuarios,
                    (SELECT COUNT(*) FROM ' . SQL_PERMISOS . ' t_PERMISOS WHERE usuario_id IS NULL AND rol_id = r.id) AS permisos
               FROM ' . SQL_ROLES . ' r ORDER BY r.es_sistema DESC, r.activo DESC, r.nombre'
        );
        if (!$rol_id) $rol_id = (int) ($roles[0]['id'] ?? 0);
        $rol = null;
        foreach ($roles as $r) if ((int) $r['id'] === $rol_id) $rol = $r;
        if (!$rol) { $rol = $roles[0] ?? null; $rol_id = (int) ($rol['id'] ?? 0); }
        $bloqueado = $rol && $rol['es_sistema'];
        $tiene = $rol ? ($bloqueado ? $validas : array_column(filas('SELECT permiso FROM ' . SQL_PERMISOS . ' t_PERMISOS WHERE usuario_id IS NULL AND rol_id = ?', [$rol_id]), 'permiso')) : [];
        $con_ajustes = true;
        $personas = $rol ? filas("SELECT id, usuario, foto, nombre, apellidos, TRIM(CONCAT(IFNULL(CONCAT(titulo, ' '), ''), nombre, ' ', apellidos)) AS completo, ultimo_acceso_en AS ultimo_acceso, activo,
                                         " . ($con_ajustes ? '(SELECT COUNT(*) FROM ' . SQL_PERMISOS . ' x WHERE x.usuario_id = usuarios.id)' : '0') . " AS ajustes
                                    FROM " . SQL_USUARIOS . " usuarios WHERE rol_id = ? ORDER BY activo DESC, nombre", [$rol_id]) : [];
        $otros = $rol ? filas("SELECT u.id, TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS nombre, r.nombre AS rol FROM " . SQL_USUARIOS . " u JOIN " . SQL_ROLES . " r ON r.id = u.rol_id
                                 WHERE u.rol_id <> ? AND u.activo = 1 AND u.id <> ? AND (? = 1 OR u.rol_id <> ?) ORDER BY u.nombre", [$rol_id, $u['id'], $soy_admin ? 1 : 0, $id_admin]) : [];
        $historial = $rol ? filas("SELECT a.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . SQL_AUDITORIA . " a LEFT JOIN " . SQL_USUARIOS . " us ON us.id = a.usuario_id
                                    WHERE (a.tabla IN ('roles', 'rol') AND a.registro_id = ?) OR (a.accion = 'rol.asignar' AND JSON_EXTRACT(a.despues, '$.de_rol_id') = ?)
                                    ORDER BY a.id DESC LIMIT 50", [$rol_id, $rol_id]) : [];
        
        $ultimo_cambio = fila("SELECT a.creado_en, JSON_UNQUOTE(JSON_EXTRACT(a.despues, '$.registro')) AS rol, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien
                                 FROM " . SQL_AUDITORIA . " a LEFT JOIN " . SQL_USUARIOS . " us ON us.id = a.usuario_id WHERE a.accion = 'rol.permisos' ORDER BY a.id DESC LIMIT 1");
        $total_personas = (int) valor('SELECT COUNT(*) FROM ' . SQL_USUARIOS . ' t_USUARIOS WHERE activo = 1');
        $roles_activos = count(array_filter($roles, fn($r) => $r['activo']));
        $todos_roles = array_filter($roles, fn($r) => $r['activo'] && ($soy_admin || (int) $r['id'] !== $id_admin));
        
        $tab = fn(string $v) => url('configuracion/roles?rol=' . $rol_id . '&vista=' . $v);

        $titulo_pagina = 'Roles y permisos';
        return view('configuracion.roles', get_defined_vars());
    }
}
