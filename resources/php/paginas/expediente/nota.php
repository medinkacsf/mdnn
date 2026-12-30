<?php
// Expediente › nota: las notas se escriben y se leen dentro de Médico o Enfermería.
// Esta dirección se conserva para los enlaces del expediente y lleva a la pantalla correcta.
requiere_login();
requiere_permiso('expediente');

if (!empty($_REQUEST['id'])) {
    $nota = fila('SELECT n.id, n.atencion_id, n.clave FROM ' . T_NOTAS . ' n WHERE n.id = ?', [(int) $_REQUEST['id']]);
    if (!$nota) abort(404, 'Nota no encontrada.');
    [$a, $clave, $id] = [(int) $nota['atencion_id'], $nota['clave'], (int) $nota['id']];
} else {
    $tipo = tipo_nota((int) ($_REQUEST['t'] ?? 0));
    if (!$tipo) abort(404, 'Tipo de nota no encontrado.');
    [$a, $clave, $id] = [(int) ($_REQUEST['a'] ?? 0), $tipo['clave'], 0];
}
if ($clave === 'nota_enfermeria') ir(enfermeria_url($a, 'notas', null, $id ? ['nota' => $id] : ['nueva' => 1]));
$destino = medico_url_nota($a, $clave, $id);
if (!$id) $destino = str_replace('nota=0', 'nueva=1', $destino);
ir(str_contains($destino, 'expediente/nota') ? url('expediente?a=' . $a) : $destino);
