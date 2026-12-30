<?php
// Médico › Quirúrgicas › Hoja anestésica: valoración preanestésica (NOM-004 8.6),
// registro transanestésico y nota postanestésica (NOM-006-SSA3-2011).
$parte = $_GET['parte'] ?? 'preanestesica';
if (!isset(HOJA_ANESTESICA[$parte])) $parte = 'preanestesica';
$ruta_parte = fn(array $extra = []) => medico_url($a, $s, $n, ['parte' => $parte] + $extra);
[$titulo, $clave] = HOJA_ANESTESICA[$parte];
medico_pantalla_nota($p, $s, $n, $clave, $ruta_parte, [
    'titulo' => 'Hoja anestésica · ' . $titulo,
    'norma' => $parte === 'preanestesica' ? 'NOM-004-SSA3-2012 · numeral 8.6 y NOM-006-SSA3-2011' : 'NOM-006-SSA3-2011 · práctica de la anestesiología',
    'antes' => function () use ($a, $s, $n, $parte) {
        echo '<nav class="md-segmento" aria-label="Partes de la hoja anestésica">';
        foreach (HOJA_ANESTESICA as $k => [$t]) {
            echo '<a class="' . ($k === $parte ? 'activo' : '') . '" href="' . e(medico_url($a, $s, $n, ['parte' => $k])) . '">' . e($t) . '</a>';
        }
        echo '</nav>';
    },
]);
