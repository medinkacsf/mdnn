<?php
// Médico › Visualizar signos vitales: tendencias y tabla (los registra Enfermería).
$dias = max(1, min(30, (int) ($_GET['dias'] ?? 3)));
$todos = filas("SELECT " . sql_signos('s') . ", TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . T_SIGNOS . " s JOIN " . SQL_USUARIOS . " us ON us.id = s.usuario_id
                 WHERE s.atencion_id = ? ORDER BY s.tomado_en DESC", [$a]);
$desde = strtotime("-$dias days");
$rec = array_values(array_filter($todos, fn($r) => strtotime($r['tomado_en']) >= $desde));
$serie = function (string $col) use ($rec): array {
    $o = [];
    foreach ($rec as $r) if ($r[$col] !== null && $r[$col] !== '') $o[] = [strtotime($r['tomado_en']), (float) $r[$col]];
    return $o;
};
$ultimo = fn(string $col) => ($r = array_values(array_filter($rec, fn($x) => $x[$col] !== null))[0] ?? null) ? $r[$col] : null;
$graficas = [
    ['Tensión arterial', 'mmHg', [['Sistólica', '#1F63E0', $serie('ta_sistolica')], ['Diastólica', '#7B3FE4', $serie('ta_diastolica')]], [90, 140], ($ultimo('ta_sistolica') ? $ultimo('ta_sistolica') . '/' . $ultimo('ta_diastolica') : null)],
    ['Frecuencia cardiaca', 'lpm', [['FC', '#D6336C', $serie('fc')]], [60, 100], $ultimo('fc')],
    ['Frecuencia respiratoria', 'rpm', [['FR', '#0E8F7E', $serie('fr')]], [12, 20], $ultimo('fr')],
    ['Temperatura', '°C', [['Temp.', '#E0861F', $serie('temperatura')]], [36, 37.5], $ultimo('temperatura')],
    ['Saturación', '% SpO₂', [['SpO₂', '#0EA5C6', $serie('spo2')]], [92, 100], $ultimo('spo2')],
    ['Glucosa capilar', 'mg/dl', [['Glucosa', '#64748B', $serie('glucosa')]], [70, 140], $ultimo('glucosa')],
];

medico_inicio($p, $s);
?>
<div class="md-nota-cabeza">
  <div><h2>Signos vitales</h2><p class="texto-tenue"><?= count($rec) ?> registro<?= count($rec) === 1 ? '' : 's' ?> en <?= $dias === 1 ? 'las últimas 24 h' : "los últimos $dias días" ?> · la franja clara marca el rango normal del adulto</p></div>
  <nav class="md-segmento md-segmento--chico" aria-label="Periodo">
    <?php foreach ([1 => '24 h', 3 => '3 días', 7 => '7 días', 30 => '30 días'] as $d => $t): ?><a class="<?= $d === $dias ? 'activo' : '' ?>" href="<?= e($ruta(['dias' => $d])) ?>"><?= $t ?></a><?php endforeach; ?>
  </nav>
</div>

<?php if (!$rec): ?>
  <section class="tarjeta md-vacio"><span class="md-vacio__icono"><?= icono('signos') ?></span><h3>Sin signos vitales en este periodo</h3><p class="texto-tenue">Los registra Enfermería; aparecen aquí al momento.</p></section>
<?php else: ?>
  <div class="md-graficas">
    <?php foreach ($graficas as [$t, $unidad, $series, $normal, $ult]): if (!array_filter($series, fn($x) => $x[2])) continue;
      $fuera = $ult !== null && is_numeric($ult) && ($ult < $normal[0] || $ult > $normal[1]); ?>
      <section class="tarjeta md-grafica<?= $fuera ? ' md-grafica--fuera' : '' ?>">
        <div class="md-grafica__cabeza"><span><?= e($t) ?></span><b><?= e((string) $ult) ?> <small><?= e($unidad) ?></small></b></div>
        <?= svg_tendencia($series, null, $normal) ?>
        <?php if (count($series) > 1): ?><div class="md-grafica__leyenda"><?php foreach ($series as [$nm, $col]): ?><span><i style="background:<?= $col ?>"></i><?= e($nm) ?></span><?php endforeach; ?></div><?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<section class="tarjeta">
  <div class="tarjeta__cabeza"><h2>Todos los registros</h2><span class="chip"><?= count($todos) ?></span></div>
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Fecha</th><th scope="col">T/A</th><th scope="col" class="num">FC</th><th scope="col" class="num">FR</th><th scope="col" class="num">Temp</th><th scope="col" class="num">SpO₂</th><th scope="col" class="num">Peso</th><th scope="col" class="num">Talla</th><th scope="col" class="num">Glucosa</th><th scope="col" class="num">EVA</th><th scope="col">Registró</th></tr></thead>
    <tbody>
    <?php foreach ($todos as $r): ?>
      <tr><td class="nowrap"><?= e(fecha_hora($r['tomado_en'])) ?></td><td><?= e($r['ta_sistolica'] ? $r['ta_sistolica'] . '/' . $r['ta_diastolica'] : '') ?></td><td class="num"><?= e($r['fc']) ?></td><td class="num"><?= e($r['fr']) ?></td>
        <td class="num<?= $r['temperatura'] !== null && $r['temperatura'] >= 37.5 ? ' texto-peligro' : '' ?>"><?= e($r['temperatura']) ?></td><td class="num<?= $r['spo2'] !== null && $r['spo2'] < 92 ? ' texto-peligro' : '' ?>"><?= e($r['spo2']) ?></td>
        <td class="num"><?= e($r['peso']) ?></td><td class="num"><?= e($r['talla']) ?></td><td class="num"><?= e($r['glucosa']) ?></td><td class="num"><?= e($r['dolor_eva']) ?></td><td><?= e($r['quien']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$todos): ?><tr><td colspan="11" class="vacio">Sin registros.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php medico_fin();
