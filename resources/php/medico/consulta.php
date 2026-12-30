<?php
// Médico › Consulta externa: nota de consulta (NOM-004 6.2) e historial de consultas del paciente.
$consultas = filas(
    "SELECT at.id, at.tipo, at.ingreso_en, at.estado, at.motivo,
            (SELECT COUNT(*) FROM " . T_NOTAS . " n WHERE n.atencion_id = at.id AND n.estado = 'firmada') AS notas
       FROM " . T_ATENCIONES . " at WHERE at.paciente_id = ? AND at.id <> ? ORDER BY at.ingreso_en DESC LIMIT 20",
    [$p['paciente_id'], $a]
);
medico_pantalla_nota($p, $s, $n, 'nota_consulta', $ruta, [
    'titulo' => 'Consulta externa',
    'norma' => 'NOM-004-SSA3-2012 · numerales 6.1 y 6.2 (consulta general y de especialidad)',
    'antes' => function () use ($p, $a) {
        $hc = valor("SELECT COUNT(*) FROM " . T_NOTAS . " n JOIN " . T_TIPOS_NOTA . " t ON t.id = n.tipo_nota_id JOIN " . T_ATENCIONES . " at ON at.id = n.atencion_id
                      WHERE at.paciente_id = ? AND t.clave = 'historia_clinica' AND n.estado = 'firmada'", [$p['paciente_id']]);
        if (!$hc) echo '<div class="alerta alerta--aviso">El paciente aún no tiene historia clínica firmada. La NOM-004 (6.1) la pide en la primera consulta: <a class="negritas" href="' . e(medico_url($a, 'historia')) . '">elaborar historia clínica</a>.</div>';
    },
    'despues' => function () use ($consultas) {
        if (!$consultas) return;
        echo '<section class="tarjeta pila"><h2>Atenciones anteriores del paciente</h2><div class="lista">';
        foreach ($consultas as $c) {
            echo '<a class="lista__fila" href="' . e(medico_url((int) $c['id'], 'paciente')) . '"><span class="lista__icono">' . icono('nota') . '</span>'
               . '<span class="lista__texto"><span class="lista__titulo">' . e(TIPOS_ATENCION[$c['tipo']] ?? $c['tipo']) . ' · ' . e(date('d/m/Y', strtotime($c['ingreso_en']))) . '</span>'
               . '<span class="lista__detalle">Atención #' . (int) $c['id'] . ' · ' . (int) $c['notas'] . ' nota(s) firmada(s)' . ($c['motivo'] ? ' · ' . e($c['motivo']) : '') . '</span></span>'
               . '<span class="chip">' . e(ucfirst($c['estado'])) . '</span></a>';
        }
        echo '</div></section>';
    },
]);
