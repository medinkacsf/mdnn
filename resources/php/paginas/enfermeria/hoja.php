<?php
// Enfermería › Hoja de enfermería de un día (NOM-004-SSA3-2012 numeral 9.1), lista para imprimir.
$u = requiere_login();
requiere_permiso(['enfermeria', 'expediente']);
$a = (int) ($_GET['a'] ?? 0);
$p = medico_contexto($a);
if (!$p) abort(404, 'Atención no encontrada.');
$f = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['f'] ?? '') ? $_GET['f'] : date('Y-m-d');
auditar('documento.imprimir', 'atenciones', $a, ['registro' => $p['paciente'], 'documento' => 'Hoja de enfermería ' . $f]);

$sv = filas("SELECT " . sql_signos('s') . ", TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . T_SIGNOS . " s JOIN " . SQL_USUARIOS . " us ON us.id = s.usuario_id WHERE s.atencion_id = ? AND DATE(s.tomado_en) = ? ORDER BY s.tomado_en", [$a, $f]);
// Balance, soluciones, dispositivos y escalas (enf_reg_clin): siguiente entrega
$liq = $sol = $dis = $val = $mon = [];
$med = filas("SELECT TIMESTAMP(m.fecha_mat, IF(m.hora_mat REGEXP '^[0-9]{1,2}:[0-9]{2}', m.hora_mat, '00:00')) AS aplicada_en, m.medicam_mat AS descripcion, m.dosis_mat AS dosis,
                     m.unimed AS unidad, m.via_mat AS via, NULLIF(m.frec_mat, '') AS frecuencia, NULLIF(m.otro, '') AS observaciones, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien
                FROM medica_enf m LEFT JOIN " . SQL_USUARIOS . " us ON us.id = m.id_usua WHERE m.id_atencion = ? AND m.fecha_mat = ? ORDER BY m.hora_mat", [$a, $f]);
$notas = filas("SELECT n.*, TRIM(CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos)) AS autor, us.cedula FROM " . T_NOTAS_DATOS . " n JOIN " . T_TIPOS_NOTA . " t ON t.id = n.tipo_nota_id JOIN " . SQL_USUARIOS . " us ON us.id = n.autor_id
                 WHERE n.atencion_id = ? AND t.clave = 'nota_enfermeria' AND n.estado = 'firmada' AND DATE(n.firmada_en) = ? ORDER BY n.firmada_en", [$a, $f]);
$tot = [];
foreach ($liq as $l) { $tu = enf_turno((int) date('G', strtotime($l['registrado_para']))); $tot[$tu][$l['tipo']] = ($tot[$tu][$l['tipo']] ?? 0) + (float) $l['cantidad_ml']; }
$ml = fn($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
$serie = function (string $c) use ($sv) { $o = []; foreach ($sv as $r) if ($r[$c] !== null) $o[] = [strtotime($r['tomado_en']), (float) $r[$c]]; return $o; };
?><!doctype html>
<?= etiqueta_html($u) ?>
<?= cabeza_html('Hoja de enfermería · ' . $p['paciente']) ?>
<body class="cuerpo-impresion">
<div class="impresion-barra no-imprimir"><span>Hoja de enfermería · <?= e($p['paciente']) ?> · <?= e(date('d/m/Y', strtotime($f))) ?></span>
  <button class="btn btn--primario" type="button" onclick="window.print()"><?= icono('imprimir') ?>Imprimir</button></div>
<article class="hoja hoja--documento hoja--enfermeria">
  <?= encabezado_hoja() ?>
  <div class="hoja__titulo"><h1>Hoja de enfermería</h1><div class="hoja__folios"><span>NOM 9.1</span><span>Fecha <b><?= e(date('d/m/Y', strtotime($f))) ?></b></span></div></div>
  <div class="hoja__rejilla">
    <div class="hoja__dato hoja__dato--2"><small>Paciente</small><?= e(mb_strtoupper($p['paciente'])) ?></div>
    <div class="hoja__dato"><small>Expediente / atención</small><?= e($p['expediente']) ?> / <?= $a ?></div>
    <div class="hoja__dato"><small>Cama</small><?= e($p['cama'] ?: '—') ?><?= $p['area'] ? ' · ' . e($p['area']) : '' ?></div>
    <div class="hoja__dato"><small>Edad / sexo</small><?= $p['fecha_nacimiento'] ? e(edad($p['fecha_nacimiento'])) . ' años' : '—' ?> · <?= e(sexo_texto($p['sexo'])) ?></div>
    <div class="hoja__dato"><small>Tipo de sangre</small><?= e($p['tipo_sangre'] ?: '—') ?></div>
    <div class="hoja__dato hoja__dato--2"><small>Diagnóstico</small><?= e($p['diagnostico'] ?: '—') ?></div>
  </div>
  <?php if ($p['alergias']): ?><div class="hoja__alergia">ALERGIAS: <?= e($p['alergias']) ?></div><?php endif; ?>

  <h2>Signos vitales y valoración del dolor</h2>
  <?php if (count($sv) > 1): ?><div class="hoja__graficas">
    <div><small>T/A</small><?= svg_tendencia([['Sistólica', '#1F63E0', $serie('ta_sistolica')], ['Diastólica', '#7B3FE4', $serie('ta_diastolica')]], null, [90, 140], 300, 90) ?></div>
    <div><small>FC</small><?= svg_tendencia([['FC', '#D6336C', $serie('fc')]], null, [60, 100], 300, 90) ?></div>
    <div><small>Temperatura</small><?= svg_tendencia([['Temp', '#E0861F', $serie('temperatura')]], null, [36, 37.5], 300, 90) ?></div>
  </div><?php endif; ?>
  <table class="hoja__tabla"><thead><tr><th>Hora</th><th>T/A</th><th>FC</th><th>FR</th><th>Temp</th><th>SpO₂</th><th>Glucosa</th><th>Dolor</th><th>Registró</th></tr></thead><tbody>
    <?php foreach ($sv as $r): ?><tr><td><?= e(date('H:i', strtotime($r['tomado_en']))) ?></td><td><?= e($r['ta_sistolica'] ? $r['ta_sistolica'] . '/' . $r['ta_diastolica'] : '') ?></td><td><?= e($r['fc']) ?></td><td><?= e($r['fr']) ?></td><td><?= e($r['temperatura']) ?></td><td><?= e($r['spo2']) ?></td><td><?= e($r['glucosa']) ?></td><td><?= e($r['dolor_eva']) ?></td><td><?= e($r['quien']) ?></td></tr><?php endforeach; ?>
    <?php if (!$sv): ?><tr><td colspan="9">Sin registros.</td></tr><?php endif; ?></tbody></table>

  <h2>Balance de líquidos</h2>
  <table class="hoja__tabla"><thead><tr><th>Turno</th><th>Ingresos (ml)</th><th>Egresos (ml)</th><th>Balance (ml)</th></tr></thead><tbody>
    <?php $ti = 0; $te = 0; foreach (TURNOS as $k => [$tn]): $i = $tot[$k]['ingreso'] ?? 0; $eg = $tot[$k]['egreso'] ?? 0; $ti += $i; $te += $eg; ?><tr><td><?= $tn ?></td><td><?= $ml($i) ?></td><td><?= $ml($eg) ?></td><td><?= $ml($i - $eg) ?></td></tr><?php endforeach; ?>
    <tr class="hoja__total"><td>24 horas</td><td><?= $ml($ti) ?></td><td><?= $ml($te) ?></td><td><?= $ml($ti - $te) ?></td></tr></tbody></table>
  <?php if ($liq): ?><p class="hoja__detalle"><?php foreach ($liq as $l): ?><?= e(date('H:i', strtotime($l['registrado_para'])) . ' ' . ($l['tipo'] === 'ingreso' ? '↑' : '↓') . ' ' . $l['concepto'] . ' ' . $ml($l['cantidad_ml']) . ' ml') ?> · <?php endforeach; ?></p><?php endif; ?>

  <h2>Ministración de medicamentos</h2>
  <table class="hoja__tabla"><thead><tr><th>Hora</th><th>Medicamento</th><th>Dosis</th><th>Vía</th><th>Frecuencia</th><th>Aplicó</th></tr></thead><tbody>
    <?php foreach ($med as $m): ?><tr><td><?= e(date('H:i', strtotime($m['aplicada_en']))) ?></td><td><?= e($m['descripcion']) ?></td><td><?= e(trim($m['dosis'] . ' ' . $m['unidad'])) ?></td><td><?= e($m['via']) ?></td><td><?= e($m['frecuencia']) ?></td><td><?= e($m['quien']) ?></td></tr><?php endforeach; ?>
    <?php if (!$med): ?><tr><td colspan="6">Sin registros.</td></tr><?php endif; ?></tbody></table>

  <?php if ($sol): ?><h2>Soluciones y aminas</h2>
  <table class="hoja__tabla"><thead><tr><th>Solución</th><th>Inicio</th><th>ml/h</th><th>Término</th><th>Catéter</th><th>Vol. total</th></tr></thead><tbody>
    <?php foreach ($sol as $x): ?><tr><td><?= e($x['solucion']) ?></td><td><?= e(date('d/m H:i', strtotime($x['inicio_en']))) ?></td><td><?= e($x['ml_hora'] ? $ml($x['ml_hora']) : '') ?></td><td><?= e($x['termino_en'] ? date('d/m H:i', strtotime($x['termino_en'])) : 'En curso') ?></td><td><?= e($x['tipo_cateter']) ?></td><td><?= e($x['volumen_total'] ? $ml($x['volumen_total']) : '') ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>

  <?php if ($dis): ?><h2>Catéteres y sondas</h2>
  <table class="hoja__tabla"><thead><tr><th>Dispositivo</th><th>Tipo</th><th>Sitio</th><th>Instalación</th><th>Días</th><th>Cambio</th></tr></thead><tbody>
    <?php foreach ($dis as $d): ?><tr><td><?= e($d['dispositivo']) ?></td><td><?= e($d['calibre']) ?></td><td><?= e($d['sitio']) ?></td><td><?= e(date('d/m/Y', strtotime($d['instalado_en']))) ?></td><td><?= (int) ((strtotime($f) - strtotime($d['instalado_en'])) / 86400) ?></td><td><?= e($d['cambio_programado'] ? date('d/m/Y', strtotime($d['cambio_programado'])) : '') ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>

  <?php if ($val || $mon): ?><h2>Valoraciones, riesgo de caídas y seguridad</h2>
  <table class="hoja__tabla"><thead><tr><th>Hora</th><th>Valoración</th></tr></thead><tbody>
    <?php foreach ($val as $v): $d = nota_contenido($v); ?><tr><td><?= e(date('H:i', strtotime($v['registrado_para']))) ?></td><td>
      <?= $v['glasgow'] !== null ? 'Glasgow ' . (int) $v['glasgow'] . ' · ' : '' ?><?= $v['riesgo_caidas'] !== null ? 'Riesgo de caídas (' . e($v['escala_caidas']) . ') ' . (int) $v['riesgo_caidas'] . ' · ' . e(escala_interpretar($v['escala_caidas'] === 'Humpty Dumpty' ? 'humpty' : 'downton', (int) $v['riesgo_caidas'])[0]) . ' · ' : '' ?>
      <?= $v['norton'] !== null ? 'Norton ' . (int) $v['norton'] . ' · ' . e(escala_interpretar('norton', (int) $v['norton'])[0]) : '' ?>
      <?= !empty($d['piel']) ? '<br>Piel: ' . e(implode(', ', $d['piel'])) . (!empty($d['piel_obs']) ? ' (' . e($d['piel_obs']) . ')' : '') : '' ?><?= !empty($d['intervenciones']) ? '<br>Intervenciones: ' . e($d['intervenciones']) : '' ?></td></tr><?php endforeach; ?>
    <?php foreach ($mon as $m): ?><tr><td><?= e(date('H:i', strtotime($m['registrado_para']))) ?></td><td><?= e($m['tipo'] . ($m['valor'] ? ': ' . $m['valor'] : '') . ($m['observaciones'] ? ' · ' . $m['observaciones'] : '')) ?></td></tr><?php endforeach; ?>
  </tbody></table><?php endif; ?>

  <h2>Notas de enfermería (procedimientos y observaciones)</h2>
  <?php foreach ($notas as $nt): $c = nota_contenido($nt); ?>
    <div class="hoja__nota-enf"><b><?= e($c['hora'] ?? date('H:i', strtotime($nt['firmada_en']))) ?> · <?= e(ucfirst(mb_strtolower($c['turno'] ?? TURNOS[enf_turno((int) date('G', strtotime($nt['firmada_en'])))][0]))) ?></b>
      <p><?= nl2br(e($c['notaenf'] ?? '')) ?></p><small><?= e($nt['autor']) ?><?= $nt['cedula'] ? ' · Céd. ' . e($nt['cedula']) : '' ?> · firmada <?= e(date('H:i', strtotime($nt['firmada_en']))) ?></small></div>
  <?php endforeach; ?>
  <?php if (!$notas): ?><p class="hoja__detalle">Sin notas firmadas este día.</p><?php endif; ?>

  <div class="hoja__firmas"><?php foreach (TURNOS as [$tn]): ?><div>Enfermera(o) turno <?= $tn ?><br>Nombre, cédula y firma</div><?php endforeach; ?></div>
</article>
</body>
</html>
