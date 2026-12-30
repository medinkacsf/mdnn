<?php
// Médico › Resultados de estudios: solicitar a Laboratorio e Imagen y ver los resultados.
// La pantalla es la misma que en Enfermería (app/modulos/estudios/vistas/paciente.php).
$inicio = fn() => medico_inicio($p, $s);
$fin = fn() => medico_fin();
$titulo_estudios = 'Resultados de estudios';
$es_enfermeria = false;
require resource_path('php/estudios/paciente.php');
