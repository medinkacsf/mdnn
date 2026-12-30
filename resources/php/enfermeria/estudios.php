<?php
// Enfermería › Solicitud de estudios: pedir a Laboratorio e Imagen por indicación del médico y ver resultados.
// La pantalla es la misma que en Médico (app/modulos/estudios/vistas/paciente.php).
$inicio = fn() => enfermeria_inicio($p, $s);
$fin = fn() => enfermeria_fin();
$titulo_estudios = 'Solicitud de estudios';
$es_enfermeria = true;
require resource_path('php/estudios/paciente.php');
