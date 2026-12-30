<?php
// Enfermería › Registro clínico › Hospitalización: notas de enfermería por turno (tabla nota_enf_hosp de SIMA).
// La hoja de registro clínico completa (enf_reg_clin: balance, escalas, dispositivos) llega en la siguiente entrega.
$h = (int) date('G');
medico_pantalla_nota($p, 'registro', 'hospitalizacion', 'nota_enfermeria', $ruta, [
    'titulo' => 'Nota de enfermería', 'norma' => 'NOM-004-SSA3-2012 · 9.1 · hoja de enfermería',
    'inicial' => ['turno' => $h >= 7 && $h < 14 ? 'MATUTINO' : ($h >= 14 && $h < 21 ? 'VESPERTINO' : 'NOCTURNO'), 'hora' => date('H:i')],
    'inicio' => fn($titulo) => enfermeria_inicio($p, 'registro', 'hospitalizacion', $titulo), 'fin' => fn() => enfermeria_fin(),
]);
