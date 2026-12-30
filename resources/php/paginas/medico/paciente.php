<?php
// Médico › paciente: todas las opciones del médico sobre una atención (id de atención).
$u = requiere_login();
requiere_permiso('medico');

$a = (int) ($_GET['a'] ?? 0);
$p = medico_contexto($a);
if (!$p) { avisar('peligro', 'No existe la atención #' . $a . '.'); ir(url('medico/')); }

$secs = medico_secciones();
$sn = panel_resolver($secs, 'medico', (string) ($_GET['s'] ?? 'paciente'), isset($_GET['n']) ? (string) $_GET['n'] : null);
if (!$sn) {
    avisar('peligro', 'No tienes permiso para ver esa opción. Pide que te lo activen en Configuración › Permisos.');
    ir(medico_url($a, 'paciente'));
}
[$s, $n] = $sn;
$subs = $secs[$s][2];
$ruta = fn(array $extra = []) => medico_url($a, $s, $n, $extra);

if ($s === 'paciente' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    auditar('expediente.ver', 'atenciones', $a, ['registro' => $p['paciente'] . ' · Exp. ' . $p['expediente'], 'modulo' => 'Médico']);
}

// Lo que aún se adapta a la base anterior (siguiente entrega)
if (in_array($s, MEDICO_PENDIENTES, true) || in_array("$s|$n", MEDICO_PENDIENTES, true)) {
    medico_inicio($p, $s, $n);
    echo pendiente_html();
    medico_fin();
    return null;
}
// Subpestañas que son un tipo de nota de la NOM
if ($n && $subs[$n][1]) {
    medico_pantalla_nota($p, $s, $n, $subs[$n][1], $ruta);
    return null;
}
require resource_path('php/medico/') . $s . ($n ? '_' . $n : '') . '.php';
