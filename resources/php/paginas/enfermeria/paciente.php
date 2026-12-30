<?php
// Enfermería › paciente: todas las opciones de enfermería sobre una atención (id de atención).
$u = requiere_login();
requiere_permiso('enfermeria');

$a = (int) ($_GET['a'] ?? 0);
$p = medico_contexto($a);
if (!$p) { avisar('peligro', 'Primero elige a un paciente.'); ir(url('enfermeria/')); }

$secs = enfermeria_secciones();
$sn = panel_resolver($secs, 'enf', (string) ($_GET['s'] ?? 'paciente'), isset($_GET['n']) ? (string) $_GET['n'] : null);
if (!$sn) {
    avisar('peligro', 'No tienes permiso para ver esa opción. Pide que te lo activen en Configuración › Permisos.');
    ir(enfermeria_url($a, 'paciente'));
}
[$s, $n] = $sn;
$subs = $secs[$s][2];
$ruta = fn(array $extra = []) => enfermeria_url($a, $s, $n, $extra);

if ($s === 'paciente' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    auditar('expediente.ver', 'atenciones', $a, ['registro' => $p['paciente'] . ' · Exp. ' . $p['expediente'], 'modulo' => 'Enfermería']);
}
if (in_array($s, ENF_PENDIENTES, true) || in_array("$s|$n", ENF_PENDIENTES, true)) {
    enfermeria_inicio($p, $s, $n);
    echo str_replace('(quirófano, partograma, laboratorio e imagen)', '(registro clínico de quirófano, terapia y neonatal, soluciones, camas, farmacia y estudios)', pendiente_html());
    enfermeria_fin();
    return null;
}
$dir = resource_path('php/enfermeria/');
require is_file($dir . $s . '_' . $n . '.php') ? $dir . $s . '_' . $n . '.php' : $dir . $s . '.php';
