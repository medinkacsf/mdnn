<?php
// Enfermería › Registro clínico › Transfusiones sanguíneas (tabla dat_trasfucion de SIMA, NOM-253-SSA1-2012).
medico_pantalla_nota($p, 'registro', 'transfusion', 'nota_transfusion', $ruta, [
    'titulo' => 'Registro de transfusión', 'norma' => 'NOM-253-SSA1-2012 · disposición de sangre humana y sus componentes',
    'inicial' => ['fec_tras' => date('Y-m-d'), 'inicio_tras' => date('H:i')],
    'inicio' => fn($titulo) => enfermeria_inicio($p, 'registro', 'transfusion', $titulo), 'fin' => fn() => enfermeria_fin(),
    'despues' => function () {
        echo '<section class="tarjeta enf-recomendaciones"><h3>Recomendaciones</h3><ol>'
            . '<li>Antes de cada transfusión verifica la identidad del receptor y de la unidad designada para él.</li>'
            . '<li>Toma signos vitales antes, a los 15 minutos y al terminar.</li>'
            . '<li>Ante cualquier reacción, suspende la transfusión y avisa al médico.</li></ol></section>';
    },
]);
