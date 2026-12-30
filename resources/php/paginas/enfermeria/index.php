<?php
// Enfermería › portada: mapa de camas para elegir al paciente. Las opciones se usan ya con el paciente elegido.
requiere_login();
requiere_permiso('enfermeria');
if ($_SERVER['REQUEST_METHOD'] === 'POST') mapa_camas_post(url('enfermeria/'));

return mapa_camas_pagina([
    'menu' => 'enfermeria', 'pestanas' => agenda_pestanas('enfermeria', 'pacientes'), 'migas' => 'Enfermería', 'migas_icono' => 'corazon', 'sin_cama' => true,
    'titulo_texto' => 'Enfermería',
    'subtitulo' => 'Elige al paciente: toca su cama para entrar a su registro clínico, signos vitales y medicamentos.',
    'abrir' => fn($c) => [url('enfermeria/paciente?a=' . (int) $c['atencion_id']), 'Entrar al paciente', 'corazon'],
    'acciones' => fn($c) => '<a class="btn" href="' . e(url('enfermeria/paciente?a=' . (int) $c['atencion_id'] . '&s=signos')) . '">' . icono('signos') . 'Signos vitales</a>',
]);
