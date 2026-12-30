<?php
// =====================================================================
//  AUDITORÍA: nombres legibles de cada acción que se registra.
//  Cuando un módulo nuevo registre acciones con auditar('x.y'), agrega
//  aquí su texto, su tipo (color) y su grupo.
//  [clave => [texto, tipo, grupo]]
//  tipos: acceso, ver, crear, editar, firmar, quitar, imprimir, alerta
// =====================================================================

const ACCIONES = [
    'login'              => ['Inició sesión',                     'acceso',   'Seguridad'],
    'logout'             => ['Cerró sesión',                      'acceso',   'Seguridad'],
    'login.fallido'      => ['Intento de acceso fallido',         'alerta',   'Seguridad'],
    'acceso.denegado'    => ['Intentó entrar a una sección sin permiso', 'alerta', 'Seguridad'],
    'password.cambiar'   => ['Cambió su contraseña',              'editar',   'Seguridad'],
    'password.restablecer' => ['Restableció la contraseña de una persona', 'alerta', 'Seguridad'],
    'perfil.editar'      => ['Actualizó sus datos de contacto',  'editar',   'Seguridad'],
    'preferencias'       => ['Cambió su tema o color',            'editar',   'Seguridad'],
    'expediente.ver'     => ['Abrió un expediente',               'ver',      'Expediente clínico'],
    'nota.ver'           => ['Consultó una nota',                 'ver',      'Expediente clínico'],
    'nota.crear'         => ['Creó una nota (borrador)',          'crear',    'Expediente clínico'],
    'nota.editar'        => ['Editó un borrador de nota',         'editar',   'Expediente clínico'],
    'nota.firmar'        => ['Firmó una nota',                    'firmar',   'Expediente clínico'],
    'nota.anular'        => ['Anuló una nota',                    'quitar',   'Expediente clínico'],
    'nota.descartar'     => ['Descartó un borrador',              'quitar',   'Expediente clínico'],
    'signos.registrar'   => ['Registró signos vitales',           'crear',    'Expediente clínico'],
    'config.crear'       => ['Agregó un registro',                'crear',    'Configuración'],
    'config.editar'      => ['Editó un registro',                 'editar',   'Configuración'],
    'config.activar'     => ['Activó un registro',                'editar',   'Configuración'],
    'config.desactivar'  => ['Desactivó un registro',             'quitar',   'Configuración'],
    'config.imagen'      => ['Cambió una imagen del sistema',     'editar',   'Configuración'],
    'personal.ver'       => ['Consultó la ficha de una persona',  'ver',      'Configuración'],
    'rol.crear'          => ['Creó un rol',                       'crear',    'Roles y permisos'],
    'rol.editar'         => ['Editó un rol',                      'editar',   'Roles y permisos'],
    'rol.permisos'       => ['Cambió los permisos de un rol',     'alerta',   'Roles y permisos'],
    'rol.asignar'        => ['Cambió el rol de una persona',      'alerta',   'Roles y permisos'],
    'rol.persona'        => ['Cambió los permisos de una persona', 'alerta',  'Roles y permisos'],
    'paciente.crear'     => ['Registró un paciente nuevo',        'crear',    'Administrativo'],
    'paciente.editar'    => ['Editó la ficha de un paciente',     'editar',   'Administrativo'],
    'paciente.ver'       => ['Consultó la ficha de un paciente',  'ver',      'Administrativo'],
    'atencion.abrir'     => ['Abrió una atención (ingreso)',      'crear',    'Administrativo'],
    'atencion.alta'      => ['Dio de alta a un paciente',         'editar',   'Administrativo'],
    'cama.cambiar'       => ['Cambió de cama a un paciente',      'editar',   'Administrativo'],
    'cama.estado'        => ['Cambió el estado de una cama',      'editar',   'Administrativo'],
    'cargo.agregar'      => ['Agregó un cargo a la cuenta',       'crear',    'Administrativo'],
    'cargo.cancelar'     => ['Canceló un cargo',                  'quitar',   'Administrativo'],
    'pago.registrar'     => ['Registró un pago',                  'crear',    'Administrativo'],
    'pago.cancelar'      => ['Canceló un pago',                   'quitar',   'Administrativo'],
    'cuenta.cerrar'      => ['Cerró una cuenta',                  'firmar',   'Administrativo'],
    'cuenta.reabrir'     => ['Reabrió una cuenta cerrada',        'alerta',   'Administrativo'],
    'externo.cobrar'     => ['Cobró un servicio externo',         'crear',    'Administrativo'],
    'externo.cancelar'   => ['Eliminó un pago externo pendiente', 'quitar',   'Administrativo'],
    'vale.confirmar'     => ['Confirmó insumos del vale de medicamentos', 'firmar', 'Administrativo'],
    'inventario.entrada' => ['Registró una entrada de inventario', 'crear',   'Administrativo'],
    'farmacia.entrada'   => ['Registró una entrada al almacén',   'crear',    'Farmacia'],
    'farmacia.pedido'    => ['Hizo un pedido al almacén',         'crear',    'Farmacia'],
    'farmacia.surtir'    => ['Surtió un pedido',                  'firmar',   'Farmacia'],
    'farmacia.recibir'   => ['Confirmó recibido de un pedido',    'firmar',   'Farmacia'],
    'farmacia.cancelar'  => ['Canceló un pedido',                 'quitar',   'Farmacia'],
    'farmacia.devolucion'=> ['Devolvió al almacén',               'editar',   'Farmacia'],
    'farmacia.devolucion_ok' => ['Confirmó una devolución',       'firmar',   'Farmacia'],
    'farmacia.devolucion_no' => ['Rechazó una devolución',        'alerta',   'Farmacia'],
    'farmacia.paquete'   => ['Cargó un paquete a un paciente',    'crear',    'Farmacia'],
    'farmacia.minimos'   => ['Cambió mínimo y máximo',            'editar',   'Farmacia'],
    'farmacia.venta'     => ['Vendió al público',                 'crear',    'Farmacia'],
    'farmacia.venta_cancelar' => ['Canceló una venta',            'quitar',   'Farmacia'],
    'farmacia.devpaciente' => ['Confirmó devolución de un paciente', 'editar', 'Farmacia'],
    'imprimir'           => ['Imprimió',                          'imprimir', 'Impresiones y exportaciones'],
    'exportar'           => ['Exportó a Excel',                   'imprimir', 'Impresiones y exportaciones'],
];

const NOMBRES_TABLA = [
    'notas' => 'Nota', 'atenciones' => 'Atención', 'pacientes' => 'Paciente', 'signos_vitales' => 'Signos vitales', 'usuarios' => 'Usuario',
    'camas' => 'Cama', 'cie10' => 'Diagnóstico', 'servicios' => 'Servicio', 'aseguradoras' => 'Aseguradora',
    'catalogo_opciones' => '', 'dietas' => 'Dieta', 'especialidades' => 'Especialidad', 'configuracion' => 'Configuración', 'roles' => 'Rol', 'auditoria' => 'Auditoría',
    'productos' => 'Medicamento o material', 'pedidos' => 'Pedido', 'ventas' => 'Venta', 'movimientos_inventario' => 'Movimiento de inventario', 'paquetes' => 'Paquete',
];

function accion_texto(string $a): string { return ACCIONES[$a][0] ?? $a; }
function accion_tipo(string $a): string  { return ACCIONES[$a][1] ?? 'ver'; }

/** Acciones agrupadas para el filtro. */
function grupos_acciones(): array
{
    $g = [];
    foreach (ACCIONES as $k => [$txt, , $grupo]) $g[$grupo][$k] = $txt;
    return $g;
}

/** Enlace al registro afectado, cuando tiene sentido abrirlo. */
function enlace_registro(?string $tabla, $id): ?string
{
    if (!$tabla || !$id || !is_numeric($id)) return null;
    $id = (int) $id;
    return match ($tabla) {
        'notas'      => url('expediente/nota?id=' . $id),
        'atenciones' => puede('caja') ? url('administrativo/cuentas/cuenta?a=' . $id) : url('expediente?a=' . $id),
        'pacientes'  => puede('pacientes') ? url('administrativo/pacientes/ficha?p=' . $id) : null,
        'usuarios'   => puede('config.personal') ? url('configuracion?s=personal&ver=' . $id) . '#ficha' : null,
        'auditoria'  => null,
        'roles'      => puede('config.roles') ? url('configuracion/roles?rol=' . $id) : null,
        default      => null,
    };
}

/** Tipos de acción para el filtro (columna "tipo" de ACCIONES). */
const TIPOS_ACCION = [
    'ver'      => 'Consultó',
    'crear'    => 'Creó o registró',
    'editar'   => 'Modificó',
    'quitar'   => 'Eliminó, anuló o desactivó',
    'firmar'   => 'Firmó',
    'imprimir' => 'Imprimió o exportó',
    'acceso'   => 'Entró o salió',
    'alerta'   => 'Alertas de seguridad',
];

/** Acciones que se consideran cambios importantes. */
const CAMBIOS_IMPORTANTES = ['rol.permisos', 'rol.asignar', 'nota.anular', 'config.desactivar', 'password.cambiar', 'config.imagen', 'cargo.cancelar', 'pago.cancelar', 'cuenta.reabrir', 'paciente.editar'];

/** Módulos para el filtro: [nombre => condición SQL sobre la tabla auditoria "a"] */
function modulos_auditoria(): array
{
    return [
        'Seguridad'          => "(a.accion IN ('login','logout','login.fallido','acceso.denegado','password.cambiar','password.restablecer','perfil.editar','preferencias'))",
        'Expediente clínico' => "(a.accion LIKE 'expediente.%' OR a.accion LIKE 'nota.%' OR a.accion LIKE 'signos.%' OR (a.accion IN ('imprimir','exportar') AND a.tabla IN ('notas','atenciones')))",
        'Administrativo'     => "(a.accion LIKE 'paciente.%' OR a.accion LIKE 'atencion.%' OR a.accion LIKE 'cama.%' OR a.accion LIKE 'cargo.%' OR a.accion LIKE 'pago.%' OR a.accion LIKE 'cuenta.%' OR a.accion LIKE 'externo.%' OR a.accion LIKE 'vale.%')",
        'Farmacia'           => "(a.accion LIKE 'farmacia.%' OR a.accion = 'inventario.entrada' OR a.tabla IN ('pedidos','paquetes','productos','ventas','movimientos_inventario'))",
        'Configuración'      => "(a.accion LIKE 'config.%' OR a.accion = 'personal.ver' OR (a.accion IN ('imprimir','exportar') AND (a.tabla IS NULL OR a.tabla NOT IN ('notas','atenciones','auditoria','roles'))))",
        'Roles y permisos'   => "(a.accion LIKE 'rol.%' OR (a.tabla = 'roles' AND a.accion LIKE 'config.%'))",
        'Auditoría'          => "(a.tabla = 'auditoria')",
    ];
}

/** Módulo donde ocurrió una acción. */
function modulo_de(array $r, array $det): string
{
    $a = $r['accion'];
    if (str_starts_with($a, 'rol.') || $r['tabla'] === 'roles') return 'Roles y permisos';
    if ($r['tabla'] === 'auditoria') return 'Auditoría';
    if (str_starts_with($a, 'farmacia.') || $a === 'inventario.entrada' || in_array($r['tabla'], ['pedidos', 'paquetes', 'productos', 'ventas', 'movimientos_inventario'], true)) return 'Farmacia';
    if (preg_match('/^(paciente|atencion|cama|cargo|pago|cuenta|externo|vale)\./', $a)) return 'Administrativo';
    if (in_array($a, ['login', 'logout', 'login.fallido', 'acceso.denegado', 'password.cambiar', 'password.restablecer', 'perfil.editar', 'preferencias'], true)) return 'Seguridad';
    if (in_array($r['tabla'], ['notas', 'atenciones', 'signos_vitales'], true) || str_starts_with($a, 'nota.') || str_starts_with($a, 'expediente.')) return 'Expediente clínico';
    return 'Configuración' . (!empty($det['seccion']) ? ' · ' . $det['seccion'] : '');
}

/** Exitoso / Denegado / Fallido */
function estado_de(string $accion): array
{
    return match ($accion) {
        'login.fallido'   => ['Fallido', 'chip--peligro'],
        'acceso.denegado' => ['Denegado', 'chip--peligro'],
        default           => ['Exitoso', 'chip--ok'],
    };
}


/**
 * Detalle de un evento como lo usaban las pantallas: lo que quedó (despues), los cambios
 * campo por campo (antes → después) y la sección / registro (columna detalle: "Sección · registro").
 */
function auditoria_detalle(array $r): array
{
    $antes = json_decode((string) ($r['antes'] ?? ''), true);
    $despues = json_decode((string) ($r['despues'] ?? ''), true);
    $despues = is_array($despues) ? $despues : [];
    $d = [];
    if (is_array($antes) && $antes) {
        foreach ($despues as $k => $v) {
            if (array_key_exists($k, $antes)) $d['cambios'][$k] = [$antes[$k], $v]; else $d[$k] = $v;
        }
        foreach (array_diff_key($antes, $despues) as $k => $v) $d['cambios'][$k] = [$v, null];
    } else {
        $d = $despues;
    }
    if (!empty($r['detalle'])) {
        $partes = explode(' · ', (string) $r['detalle'], 2);
        if (count($partes) === 2) { $d['seccion'] ??= $partes[0]; $d['registro'] ??= $partes[1]; }
        else $d['registro'] ??= $r['detalle'];
    }
    return $d;
}
/** Cambios campo por campo y demás datos del evento, en HTML. */
function detalle_html(array $d): string
{
    $h = '';
    if (!empty($d['cambios']) && is_array($d['cambios'])) {
        $h .= '<table class="comparacion"><thead><tr><th scope="col">Dato</th><th scope="col">Antes</th><th scope="col">Después</th></tr></thead><tbody>';
        foreach ($d['cambios'] as $campo => [$antes, $despues]) {
            $h .= '<tr><td>' . e(str_replace('_', ' ', $campo)) . '</td><td><del>' . e((string) ($antes ?? '—')) . '</del></td><td><ins>' . e((string) ($despues ?? '—')) . '</ins></td></tr>';
        }
        $h .= '</tbody></table>';
    }
    foreach (['agregados' => 'Permisos agregados', 'quitados' => 'Permisos quitados'] as $k => $t) {
        if (!empty($d[$k])) $h .= '<div class="pila pila--apretada"><b>' . $t . '</b><div class="en-linea">' . implode('', array_map(fn($p) => '<span class="chip ' . ($k === 'quitados' ? 'chip--peligro' : 'chip--ok') . '">' . e(texto_permiso($p)) . '</span>', $d[$k])) . '</div></div>';
    }
    $otros = array_diff_key($d, array_flip(['cambios', 'agregados', 'quitados', 'registro', 'seccion']));
    if ($otros) {
        $h .= '<dl class="datos">';
        foreach ($otros as $k => $v) {
            if ($v === null || $v === '' || $v === []) continue;
            if (is_array($v)) $v = implode(', ', array_map(fn($x) => is_scalar($x) ? (string) $x : json_encode($x, JSON_UNESCAPED_UNICODE), $v));
            $h .= '<dt>' . e(ucfirst(str_replace('_', ' ', $k))) . '</dt><dd>' . e(is_bool($v) ? ($v ? 'sí' : 'no') : (string) $v) . '</dd>';
        }
        $h .= '</dl>';
    }
    return $h;
}

