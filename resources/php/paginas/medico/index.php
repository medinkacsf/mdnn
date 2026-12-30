<?php
// Médico › portada: mapa de camas para elegir al paciente.
requiere_login();
requiere_permiso('medico');
if ($_SERVER['REQUEST_METHOD'] === 'POST') mapa_camas_post(url('medico/'));

return mapa_camas_pagina([
    'menu' => 'medico', 'pestanas' => agenda_pestanas('medico', 'pacientes'), 'migas' => 'Médico', 'migas_icono' => 'estetoscopio', 'sin_cama' => true,
    'titulo_texto' => 'Médico',
    'subtitulo' => 'Elige al paciente: toca su cama para entrar a sus notas, indicaciones, recetas y estudios.',
    'abrir' => fn($c) => [url('medico/paciente?a=' . (int) $c['atencion_id']), 'Entrar al paciente', 'estetoscopio'],
    'acciones' => fn($c) => '<a class="btn" href="' . e(url('medico/paciente?a=' . (int) $c['atencion_id'] . '&s=notas&n=evolucion&nueva=1')) . '">' . icono('nota') . 'Nota de evolución</a>',
]);
