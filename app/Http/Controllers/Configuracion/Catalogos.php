<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de ../../../tmp/port/configuracion/index.php */
class Catalogos extends Controller
{
    public function __invoke()
    {
        return $this->pagina(null);
    }

    /** $embebido: mostrar UNA sección dentro de otro módulo (Administrativo › Servicios). */
    public function pagina(?array $embebido)
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Configuración del sistema: todas las secciones en una sola pantalla con
        // pestañas. Las secciones están descritas en app/catalogos.php.
        // Otra página puede mostrar UNA sección dentro de su módulo definiendo $embebido
        // (por ejemplo Administrativo › Servicios): ['s' => sección, 'dir' => su dirección, 'encabezado' => función, 'menu' => clave del menú].
        $u = usuario_actual();
        $cats = catalogos();
        if ($embebido) {
            requiere_permiso($cats[$embebido['s']]['permiso']);
            $secciones = [$embebido['s'] => true];
            $s = $embebido['s'];
        } else {
            requiere_permiso(permisos_config());
            $secciones = config_secciones();       // solo las pestañas que este usuario puede ver
            $s = $get['s'] ?? array_key_first($secciones);
            if (!isset($secciones[$s])) $s = array_key_first($secciones);
        }
        $dir_pagina = $embebido['dir'] ?? 'configuracion';
        if ($s === 'auditoria') ir(url('configuracion/auditoria'));
        if ($s === 'nom024') ir(url('configuracion/catalogos_nom'));
        $d = $cats[$s] ?? null;
        // Cada sección valida su propio permiso en el servidor
        if ($d && !puede($d['permiso'])) ir(url($s === 'personal' ? 'configuracion/roles' : 'configuracion'));
        if ($s === 'imagenes') requiere_permiso('config.imagenes');
        
        // Filtros extra de la sección (por ejemplo, Personal por rol)
        $filtros = [];
        foreach ($d['filtros'] ?? [] as [, $nombre]) $filtros[$nombre] = trim($get[$nombre] ?? '');
        
        $q = trim($get['q'] ?? '');
        $estado = $get['estado'] ?? '';
        $pagina = max(1, (int) ($get['p'] ?? 1));
        $volver = url($dir_pagina) . '?' . http_build_query(array_filter(['s' => $s, 'q' => $q, 'estado' => $estado, 'p' => $pagina > 1 ? $pagina : null] + $filtros));
        
        /* ------------------------------------------------------------ Acciones */
        if (request()->isMethod('post')) {
            csrf_verificar();
            $accion = $post['accion'] ?? '';
            try {
                if ($d && $accion === 'guardar') {
                    $nuevo = ($post['_id'] ?? '') === '';
                    cat_guardar($d, $post, $archivos);
                    if (!empty($GLOBALS['mdn_credenciales'])) session()->flash('mdn_credenciales', $GLOBALS['mdn_credenciales']);
                    $o = $d['genero'] === 'f' ? 'a' : 'o';
                    avisar('ok', ucfirst($d['singular']) . ($nuevo ? " agregad$o." : " actualizad$o."));
                } elseif ($s === 'personal' && $accion === 'restablecer_clave') {
                    // Nueva contraseña temporal para alguien que la olvidó
                    requiere_permiso('config.personal');
                    $per = fila("SELECT u.id_usua, u.usuario, u.nombre, u.papell, u.id_rol, IFNULL(c.acceso_total, 0) AS total
                                   FROM reg_usuarios u LEFT JOIN seg_rol_config c ON c.id_rol = u.id_rol WHERE u.id_usua = ?", [(int) ($post['_id'] ?? 0)]);
                    if (!$per) throw new RuntimeException('La persona no existe.');
                    if ((int) $per['id_usua'] === (int) usuario_actual()['id']) throw new RuntimeException('Tu propia contraseña se cambia en Mi perfil.');
                    if ($per['total'] && usuario_actual()['rol'] !== 'admin') throw new RuntimeException('Solo un administrador puede restablecer la contraseña de otro administrador.');
                    $clave = clave_temporal();
                    q('UPDATE reg_usuarios SET password = ?, debe_cambiar_password = 1 WHERE id_usua = ?', [\Illuminate\Support\Facades\Hash::make($clave), $per['id_usua']]);
                    auditar('password.restablecer', 'reg_usuarios', (int) $per['id_usua'], ['registro' => $per['usuario']]);
                    session()->flash('mdn_credenciales', ['usuario' => $per['usuario'], 'password' => $clave, 'nombre' => trim($per['nombre'] . ' ' . $per['papell']), 'nuevo' => false]);
                    avisar('ok', 'Contraseña restablecida.');
                } elseif ($d && $accion === 'estado') {
                    $activo = cat_cambiar_estado($d, $post['_id'] ?? '');
                    $o = $d['genero'] === 'f' ? 'a' : 'o';
                    avisar('ok', ucfirst($d['singular']) . ($activo ? " activad$o." : " desactivad$o."));
                } elseif ($s === 'imagenes' && $accion === 'imagen') {
                    $clave = $post['clave'] ?? '';
                    if (!isset(IMAGENES_SISTEMA[$clave])) throw new RuntimeException('Imagen no válida.');
                    $col = IMAGENES_SISTEMA[$clave][2];
                    if (!\Illuminate\Support\Facades\DB::table('img_sistema')->exists()) {
                        \Illuminate\Support\Facades\DB::table('img_sistema')->insert(['img_base' => '', 'img_ipdf' => '', 'img_cpdf' => '', 'img_dpdf' => '', 'img_cuerpo' => '', 'nombre' => 'MÉDICA DULCE NOMBRE', 'codigo_qa' => '']);
                    }
                    $bytes = isset($post['restaurar']) ? '' : imagen_binaria($archivos['archivo'] ?? throw new RuntimeException('Elige una imagen.'));
                    \Illuminate\Support\Facades\DB::table('img_sistema')->orderBy('id_simg')->limit(1)->update([$col => $bytes]);
                    avisar('ok', isset($post['restaurar']) ? 'Se restauró la imagen original.' : 'Imagen actualizada.');
                    auditar('config.imagen', 'img_sistema', $clave, ['restaurada' => isset($post['restaurar'])]);
                }
            } catch (RuntimeException | PDOException $e) {
                avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
            }
            ir($volver);
        }
        
        if ($d && isset($get['exportar']) && !empty($d['exportar'])) {
            cat_exportar($d, $s, $q, $estado, $filtros);
        }
        
        /* ------------------------------------------------------------- Datos */
        $por_pagina = 25;
        if ($d) [$filas, $total] = cat_lista($d, $q, $estado, $pagina, $por_pagina, false, $filtros);
        $paginas = $d ? max(1, (int) ceil($total / $por_pagina)) : 1;

        $titulo_pagina = $embebido ? $cats[$s]['corto'] : 'Configuración';
        return view('configuracion.catalogos', get_defined_vars());
    }
}
