<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de ../../../tmp/port/x/permisos_persona.php */
class PermisosPersona extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Configuración › Personal y accesos › Permisos por persona
        // Cada persona tiene los permisos de su rol. Aquí se le pueden DAR permisos extra
        // o QUITAR algunos del rol solo a ella (ejemplo: una enfermera que también ve
        // Médico, o que escribe notas pero no mueve pacientes).
        $u = usuario_actual();
        requiere_permiso('config.roles');
        
        $validas = claves_permisos();
        $soy_admin = $u['rol'] === 'admin';
        $sin_tabla = false;
        $persona_id = (int) ($get['u'] ?? $post['usuario_id'] ?? 0);
        
        /** Datos de la persona con su rol, o null. */
        $cargar = fn(int $id) => $id ? fila("SELECT u.id, u.usuario, u.foto, u.nombre, u.apellidos, u.activo, u.rol_id, r.clave AS rol_clave, r.nombre AS rol_nombre, r.color AS rol_color,
                                                    TRIM(CONCAT(IFNULL(CONCAT(u.titulo, ' '), ''), u.nombre, ' ', u.apellidos)) AS completo
                                               FROM " . SQL_USUARIOS . " u JOIN " . SQL_ROLES . " r ON r.id = u.rol_id WHERE u.id = ?", [$id]) : null;
        
        /* ------------------------------------------------------------ Guardar */
        if (request()->isMethod('post')) {
            csrf_verificar();
            try {
                if ($sin_tabla) throw new RuntimeException('Primero ejecuta database/15_permisos.sql en Workbench.');
                $p = $cargar($persona_id);
                if (!$p) throw new RuntimeException('Elige a una persona.');
                if ($p['rol_clave'] === 'admin') throw new RuntimeException('El Administrador ya tiene acceso total.');
                if ((int) $p['id'] === (int) $u['id'] && !$soy_admin) throw new RuntimeException('No puedes cambiar tus propios permisos. Pídeselo a otra persona con este acceso.');
        
                $del_rol = array_column(filas('SELECT permiso FROM ' . SQL_PERMISOS . ' t_PERMISOS WHERE usuario_id IS NULL AND rol_id = ?', [$p['rol_id']]), 'permiso');
                $antes = [];
                foreach (filas('SELECT permiso, efecto FROM ' . SQL_PERMISOS . ' t_PERMISOS WHERE usuario_id = ?', [$p['id']]) as $x) $antes[$x['permiso']] = $x['efecto'];
        
                $nuevos = [];
                if (($post['accion'] ?? '') !== 'limpiar') {
                    foreach ((array) ($post['p'] ?? []) as $clave => $efecto) {
                        if (!in_array($clave, $validas, true)) continue;
                        $tiene_rol = in_array($clave, $del_rol, true);
                        // Solo se guarda lo que de verdad cambia algo
                        if ($efecto === 'dar' && !$tiene_rol) $nuevos[$clave] = 'dar';
                        if ($efecto === 'quitar' && $tiene_rol) $nuevos[$clave] = 'quitar';
                    }
                }
                // Nadie puede dar un permiso que él mismo no tiene (salvo el Administrador)
                foreach ($nuevos as $clave => $efecto) {
                    if ($efecto === 'dar' && !puede($clave) && ($antes[$clave] ?? '') !== 'dar') {
                        throw new RuntimeException('No puedes dar "' . texto_permiso($clave) . '" porque tú no lo tienes.');
                    }
                }
        
                $cambios = [];
                foreach ($nuevos + $antes as $clave => $_) {
                    $a1 = $antes[$clave] ?? null; $a2 = $nuevos[$clave] ?? null;
                    if ($a1 !== $a2) $cambios[$clave] = [$a1, $a2];
                }
                if ($cambios) {
                    \DB::beginTransaction();
                    q('DELETE FROM seg_usuario_permiso WHERE id_usua = ?', [$p['id']]);
                    foreach ($nuevos as $clave => $efecto) {
                        q('INSERT IGNORE INTO seg_usuario_permiso (id_usua, id_permiso, tipo) VALUES (?, ?, ?)', [$p['id'], \App\Support\Permisos::idDe($clave), $efecto === 'dar' ? 'permitir' : 'denegar']);
                    }
                    \DB::commit();
                    $dados = array_keys(array_filter($cambios, fn($c) => $c[1] === 'dar'));
                    $quitados = array_keys(array_filter($cambios, fn($c) => $c[1] === 'quitar'));
                    $regresan = array_keys(array_filter($cambios, fn($c) => $c[1] === null));
                    auditar('rol.persona', 'reg_usuarios', (int) $p['id'], ['registro' => $p['completo'], 'persona' => $p['usuario'],
                        'agregados' => $dados, 'quitados' => $quitados, 'como_su_rol' => $regresan]);
                    avisar('ok', 'Permisos de ' . $p['completo'] . ' guardados. Los verá al cambiar de pantalla.');
                } else {
                    avisar('info', 'No hubo cambios.');
                }
            } catch (RuntimeException | PDOException $e) {
                if ((\DB::transactionLevel() > 0)) \DB::rollBack();
                avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
            }
            ir(url('configuracion/permisos_persona?u=' . $persona_id));
        }
        
        /* ------------------------------------------------------------- Datos */
        $personas = filas("SELECT u.id, u.foto, u.nombre, u.apellidos, TRIM(CONCAT(u.nombre, ' ', u.apellidos)) AS completo, u.usuario, r.nombre AS rol, r.clave AS rol_clave, r.color,
                                  " . ($sin_tabla ? '0' : '(SELECT COUNT(*) FROM ' . SQL_PERMISOS . ' x WHERE x.usuario_id = u.id)') . " AS ajustes
                             FROM " . SQL_USUARIOS . " u JOIN " . SQL_ROLES . " r ON r.id = u.rol_id WHERE u.activo = 1 ORDER BY u.nombre, u.apellidos");
        if (!$persona_id) {
            foreach ($personas as $x) if ($x['ajustes']) { $persona_id = (int) $x['id']; break; }
            if (!$persona_id) foreach ($personas as $x) if ($x['rol_clave'] !== 'admin') { $persona_id = (int) $x['id']; break; }
        }
        $p = $cargar($persona_id);
        $es_admin = $p && $p['rol_clave'] === 'admin';
        $del_rol = $p ? ($es_admin ? $validas : array_column(filas('SELECT permiso FROM ' . SQL_PERMISOS . ' t_PERMISOS WHERE usuario_id IS NULL AND rol_id = ?', [$p['rol_id']]), 'permiso')) : [];
        $ajustes = [];
        if ($p && !$sin_tabla) foreach (filas('SELECT permiso, efecto FROM ' . SQL_PERMISOS . ' t_PERMISOS WHERE usuario_id = ?', [$p['id']]) as $x) $ajustes[$x['permiso']] = $x['efecto'];
        $efectivos = array_values(array_diff(array_unique(array_merge($del_rol, array_keys(array_filter($ajustes, fn($e) => $e === 'dar')))), array_keys(array_filter($ajustes, fn($e) => $e === 'quitar'))));
        $bloqueado = !$p || $es_admin || $sin_tabla || ((int) $p['id'] === (int) $u['id'] && !$soy_admin);
        $historial = $p ? filas("SELECT a.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . SQL_AUDITORIA . " a LEFT JOIN " . SQL_USUARIOS . " us ON us.id = a.usuario_id
                                  WHERE a.accion = 'rol.persona' AND a.registro_id = ? ORDER BY a.id DESC LIMIT 10", [$p['id']]) : [];

        $titulo_pagina = 'Permisos por persona';
        return view('configuracion.permisos_persona', get_defined_vars());
    }
}
