<?php
// Hoja impresa de una solicitud de estudios (?s=solicitud) o del resultado de un estudio (?e=estudio),
// con el encabezado del hospital. NOM-004 9.2: fecha, estudio, problema clínico y quién solicita.
$u = requiere_login();

$sid = (int) ($_GET['s'] ?? 0);
$eid = (int) ($_GET['e'] ?? 0);
if ($eid) {
    $estudios = filas(estudios_sql() . " WHERE e.id = ? AND e.estado = 'resultado'", [$eid]);
    if (!$estudios) abort(404, 'El estudio no tiene resultado.');
    $sid = (int) $estudios[0]['solicitud_id'];
} else {
    $estudios = filas(estudios_sql() . ' WHERE e.solicitud_id = ? ORDER BY e.id', [$sid]);
}
if (!$estudios) abort(404, 'Solicitud no encontrada.');
$x = $estudios[0];
if (!estudios_puede_ver($x['tipo'])) abort(403, 'No tienes permiso para ver este estudio.');
$p = medico_contexto((int) $x['atencion_id']);
$sol = fila("SELECT ? AS prioridad, ? AS problema_clinico, NULL AS observaciones, ? AS solicitado_en, TRIM(CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos)) AS medico, us.cedula,
                     NULL AS indico, NULL AS cedula_indico FROM " . SQL_USUARIOS . " us WHERE us.id = ?", [$x['prioridad'] === 'ordinaria' ? 'normal' : $x['prioridad'], $x['problema_clinico'], $x['solicitado_en'], $x['solicitado_por']]);
$sv = fila('SELECT ' . SQL_SIGNOS . ' FROM ' . T_SIGNOS . ' x WHERE atencion_id = ? AND tomado_en <= ? ORDER BY tomado_en DESC LIMIT 1', [$x['atencion_id'], $x['solicitado_en']])
   ?: fila('SELECT ' . SQL_SIGNOS . ' FROM ' . T_SIGNOS . ' x WHERE atencion_id = ? ORDER BY tomado_en DESC LIMIT 1', [$x['atencion_id']]);
$area = AREAS_ESTUDIO[$x['tipo']];
$titulo = $eid ? 'Resultado de ' . mb_strtolower($x['tipo'] === 'banco_sangre' ? 'atención de banco de sangre' : 'estudio de ' . $area[0]) : 'Solicitud de ' . ($x['tipo'] === 'banco_sangre' ? 'banco de sangre' : 'estudios de ' . mb_strtolower($area[0]));
auditar('documento.imprimir', 'dat_ingreso', (int) $x['atencion_id'], ['registro' => $p['paciente'], 'documento' => $titulo, 'estudios' => array_column($estudios, 'id')]);
$es_imagen = fn($ruta) => $ruta && preg_match('/\.(png|jpe?g|webp)$/i', $ruta);
?><!doctype html>
<?= etiqueta_html($u) ?>
<?= cabeza_html($titulo . ' · ' . $p['paciente']) ?>
<body class="cuerpo-impresion">
<div class="impresion-barra no-imprimir">
  <span><?= e($titulo) ?> · <?= e($p['paciente']) ?></span>
  <button class="btn btn--primario" type="button" onclick="window.print()"><?= icono('imprimir') ?>Imprimir</button>
</div>
<article class="hoja hoja--documento">
  <?= encabezado_hoja() ?>
  <div class="hoja__titulo">
    <h1><?= e(mb_strtoupper($titulo)) ?></h1>
    <div class="hoja__folios"><?php if ($sid): ?><span>Folio <b><?= $sid ?></b></span><?php endif; ?><span>Solicitud <b><?= e(date('d/m/Y H:i', strtotime($x['solicitado_en']))) ?></b></span>
      <?php if (($sol['prioridad'] ?? '') === 'urgente'): ?><span><b>URGENTE</b></span><?php endif; ?></div>
  </div>
  <div class="hoja__rejilla">
    <div class="hoja__dato hoja__dato--2"><small>Paciente</small><?= e($p['expediente']) ?> · <?= e(mb_strtoupper($p['paciente'])) ?></div>
    <div class="hoja__dato"><small>Habitación</small><?= e($p['cama'] ?: '—') ?><?= $p['area'] ? ' · ' . e($p['area']) : '' ?></div>
    <div class="hoja__dato"><small>Atención</small><?= (int) $x['atencion_id'] ?></div>
    <div class="hoja__dato"><small>Edad / sexo</small><?= $p['fecha_nacimiento'] ? e(edad($p['fecha_nacimiento'])) . ' años' : '—' ?> · <?= e(sexo_texto($p['sexo'])) ?></div>
    <div class="hoja__dato"><small>Fecha de nacimiento</small><?= $p['fecha_nacimiento'] ? e(date('d/m/Y', strtotime($p['fecha_nacimiento']))) : '—' ?></div>
    <div class="hoja__dato"><small>Fecha de ingreso</small><?= e(date('d/m/Y H:i', strtotime($p['ingreso_en']))) ?></div>
    <div class="hoja__dato"><small>Tipo de sangre</small><?= e($p['tipo_sangre'] ?: '—') ?></div>
    <div class="hoja__dato hoja__dato--2"><small>Médico tratante</small><?= e($p['medico'] ?: '—') ?></div>
    <div class="hoja__dato hoja__dato--2"><small>Solicitó</small><?= e($sol['medico'] ?? $x['solicito']) ?><?= !empty($sol['cedula']) ? ' · Céd. ' . e($sol['cedula']) : '' ?>
      <?php if (!empty($sol['indico'])): ?><br><small>Por indicación de</small><?= e($sol['indico']) ?><?= $sol['cedula_indico'] ? ' · Céd. ' . e($sol['cedula_indico']) : '' ?><?php endif; ?></div>
  </div>
  <?php if ($sv): ?>
    <p class="hoja__signos"><b>Signos vitales (<?= e(date('d/m H:i', strtotime($sv['tomado_en']))) ?>):</b>
      TA <?= e($sv['ta_sistolica'] . '/' . $sv['ta_diastolica']) ?> mmHg · FC <?= e($sv['fc']) ?> lpm · FR <?= e($sv['fr']) ?> rpm · Temp <?= e($sv['temperatura']) ?> °C · SpO₂ <?= e($sv['spo2']) ?> %</p>
  <?php endif; ?>
  <?php if ($p['alergias']): ?><div class="hoja__alergia">ALERGIAS: <?= e($p['alergias']) ?></div><?php endif; ?>

  <h2><?= $x['tipo'] === 'banco_sangre' ? 'Hemocomponente solicitado' : 'Estudio(s) solicitado(s)' ?></h2>
  <ol class="hoja__receta">
    <?php foreach ($estudios as $s): ?>
      <li><b><?= e($s['descripcion']) ?></b><?= $s['estado'] === 'cancelado' ? ' <small>(cancelado: ' . e($s['motivo_cancelado']) . ')</small>' : '' ?>
        <?php if ($s['muestra'] || $s['preparacion']): ?><small><?= e(implode(' · ', array_filter([$s['muestra'], $s['preparacion']]))) ?></small><?php endif; ?></li>
    <?php endforeach; ?>
  </ol>
  <dl class="hoja__nota">
    <dt>Problema clínico en estudio / diagnóstico probable</dt><dd><?= e($sol['problema_clinico'] ?? $x['problema_clinico'] ?? '—') ?><?= $p['diagnostico'] ? ' · Dx: ' . e($p['diagnostico']) : '' ?></dd>
    <?php if (!empty($sol['unidades'])): ?><dt>Unidades solicitadas</dt><dd><?= (int) $sol['unidades'] ?></dd><?php endif; ?>
    <?php if (!empty($sol['observaciones'])): ?><dt>Indicaciones / detalle</dt><dd><?= nl2br(e($sol['observaciones'])) ?></dd><?php endif; ?>
  </dl>

  <?php if ($eid): ?>
    <h2>Resultado</h2>
    <dl class="hoja__nota">
      <dt>Fecha del resultado</dt><dd><?= e(date('d/m/Y H:i', strtotime($x['resultado_en']))) ?> · <?= e($x['informo'] ?: '—') ?></dd>
      <?php if ($x['resultado_texto']): ?><dt><?= $x['tipo'] === 'imagen' ? 'Interpretación' : 'Resultado' ?></dt><dd><?= nl2br(e($x['resultado_texto'])) ?></dd><?php endif; ?>
    </dl>
    <?php if ($x['resultado_archivo']): ?>
      <?php if ($es_imagen($x['resultado_archivo'])): ?><img class="hoja__imagen" src="<?= e(estudios_url_archivo($x)) ?>" alt="Imagen del resultado">
      <?php else: ?><p class="no-imprimir"><a class="btn btn--primario" href="<?= e(estudios_url_archivo($x)) ?>" target="_blank" rel="noopener"><?= icono('descargar') ?>Abrir el PDF del resultado</a></p>
        <p class="solo-imprimir">Resultado completo en archivo PDF adjunto al expediente electrónico.</p><?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <div class="hoja__firma-medico">
    <span class="hoja__firma-linea"></span>
    <b><?= e($eid ? ($x['informo'] ?: '') : (!empty($sol['indico']) ? $sol['indico'] : ($sol['medico'] ?? $x['solicito']))) ?></b>
    <span><?= $eid ? 'Responsable del resultado' : (!empty($sol['indico']) ? 'Médico que indica' . ($sol['cedula_indico'] ? ' · Cédula profesional ' . e($sol['cedula_indico']) : '') : 'Quien solicita' . (!empty($sol['cedula']) ? ' · Cédula profesional ' . e($sol['cedula']) : '')) ?></span>
  </div>
</article>
</body>
</html>
