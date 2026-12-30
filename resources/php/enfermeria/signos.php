<?php
// Enfermería › Signos vitales (NOM-004 9.1.2: gráfica de signos vitales). Los ve Médico al momento.
$fecha = enf_fecha();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    try {
        enf_signos_guardar($p, (int) $u['id']);
        avisar('ok', 'Signos vitales registrados.');
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta(['f' => substr($_POST['fecha'] ?? $fecha, 0, 10)]));
}
$rec = filas('SELECT ' . SQL_SIGNOS . ' FROM ' . T_SIGNOS . ' x_T_SIGNOS WHERE atencion_id = ? AND tomado_en >= ? - INTERVAL 2 DAY AND tomado_en < ? + INTERVAL 1 DAY ORDER BY tomado_en', [$a, $fecha, $fecha]);
$serie = function (string $col) use ($rec): array {
    $o = [];
    foreach ($rec as $r) if ($r[$col] !== null) $o[] = [strtotime($r['tomado_en']), (float) $r[$col]];
    return $o;
};
$graficas = [
    ['Tensión arterial', [['Sistólica', '#1F63E0', $serie('ta_sistolica')], ['Diastólica', '#7B3FE4', $serie('ta_diastolica')]], [90, 140]],
    ['Frecuencia cardiaca', [['FC', '#D6336C', $serie('fc')]], [60, 100]],
    ['Temperatura', [['Temp.', '#E0861F', $serie('temperatura')]], [36, 37.5]],
    ['Saturación', [['SpO₂', '#0EA5C6', $serie('spo2')]], [92, 100]],
];

enfermeria_inicio($p, $s);
enf_cabeza('Signos vitales', 'NOM-004-SSA3-2012 · 9.1.2 · se registran por hora y turno', enf_navegar_fecha($fecha, $ruta));
?>
<?php if ($p['estado'] === 'activa' && puede('signos')) enf_signos_form($fecha); ?>
<?php if ($rec): ?>
  <div class="md-graficas md-graficas--4">
    <?php foreach ($graficas as [$t, $series, $normal]): if (!array_filter($series, fn($x) => $x[2])) continue; $ult = end($series[0][2]); ?>
      <section class="tarjeta md-grafica"><div class="md-grafica__cabeza"><span><?= e($t) ?></span><b><?= e(count($series) > 1 && $series[1][2] ? $ult[1] . '/' . end($series[1][2])[1] : $ult[1]) ?></b></div>
        <?= svg_tendencia($series, null, $normal) ?><small class="texto-tenue">Últimos 3 días</small></section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php enf_signos_tabla($a, $fecha); ?>
<?php enfermeria_fin();
