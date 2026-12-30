<?php
// Médico › impresión de notas firmadas y recetas, con el encabezado del hospital.
// ?a=atención&n[]=nota&r[]=receta
$u = requiere_login();
requiere_permiso(['medico', 'enfermeria', 'expediente']);

$a = (int) ($_GET['a'] ?? 0);
$p = medico_contexto($a);
if (!$p) abort(404, 'Atención no encontrada.');
$ids_n = array_values(array_filter(array_map('intval', (array) ($_GET['n'] ?? []))));
$ids_r = array_values(array_filter(array_map('intval', (array) ($_GET['r'] ?? []))));

$notas = $ids_n ? filas(
    "SELECT n.*, t.nombre AS tipo_nombre, t.numeral_nom, TRIM(CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos)) AS autor,
            us.cedula, us.firma, us.id AS autor_id, esp.espec AS especialidad
       FROM " . T_NOTAS_DATOS . " n JOIN " . T_TIPOS_NOTA . " t ON t.id = n.tipo_nota_id JOIN " . SQL_USUARIOS . " us ON us.id = n.autor_id LEFT JOIN cat_espec esp ON esp.id_espec = us.especialidad_id
      WHERE n.atencion_id = ? AND n.estado IN ('firmada','anulada') AND n.id IN (" . implode(',', $ids_n) . ") ORDER BY t.orden, n.firmada_en", [$a]) : [];
$recetas = [];
foreach ($ids_r ? recetas_de($a) : [] as $r) {
    if (!in_array((int) $r['id'], $ids_r, true)) continue;
    $m = fila("SELECT u.id AS autor_id, u.firma, e.espec AS especialidad FROM " . SQL_USUARIOS . " u LEFT JOIN cat_espec e ON e.id_espec = u.especialidad_id WHERE u.id = ?", [(int) $r['medico_id']]) ?? ['autor_id' => 0, 'firma' => 0, 'especialidad' => null];
    $recetas[] = $r + $m + ['autor' => $r['medico']];
}
$ids_o = array_map('intval', (array) ($_GET['o'] ?? []));
$hojas = $ids_o ? array_values(array_filter(ordenes_de($a, 500), fn($h) => in_array((int) $h['id_ord_med'], $ids_o, true))) : [];
if (!$notas && !$recetas && !$hojas) abort(404, 'No hay documentos firmados para imprimir.');
auditar('documento.imprimir', 'atenciones', $a, ['registro' => $p['paciente'], 'notas' => array_column($notas, 'id'), 'recetas' => array_column($recetas, 'id')]);

$encabezado = fn() => print(encabezado_hoja());
$datos_paciente = function () use ($p, $a) { ?>
  <div class="hoja__rejilla">
    <div class="hoja__dato hoja__dato--2"><small>Paciente</small><?= e(mb_strtoupper($p['paciente'])) ?></div>
    <div class="hoja__dato"><small>Expediente / atención</small><?= e($p['expediente']) ?> / <?= $a ?></div>
    <div class="hoja__dato"><small>Cama</small><?= e($p['cama'] ?: '—') ?><?= $p['area'] ? ' · ' . e($p['area']) : '' ?></div>
    <div class="hoja__dato"><small>Edad / sexo</small><?= $p['fecha_nacimiento'] ? e(edad($p['fecha_nacimiento'])) . ' años' : '—' ?> · <?= e(sexo_texto($p['sexo'])) ?></div>
    <div class="hoja__dato"><small>Fecha de nacimiento</small><?= $p['fecha_nacimiento'] ? e(date('d/m/Y', strtotime($p['fecha_nacimiento']))) : '—' ?></div>
    <div class="hoja__dato"><small>Ingreso</small><?= e(date('d/m/Y H:i', strtotime($p['ingreso_en']))) ?></div>
    <div class="hoja__dato"><small>Tipo de sangre</small><?= e($p['tipo_sangre'] ?: '—') ?></div>
  </div>
  <?php if ($p['alergias']): ?><div class="hoja__alergia">ALERGIAS: <?= e($p['alergias']) ?></div><?php endif;
};
$firma = function (array $d, ?string $fecha, ?string $huella = null) use ($u) { ?>
  <div class="hoja__firma-medico">
    <?php if ($d['firma'] && (int) $d['autor_id'] === (int) $u['id']): ?><img src="<?= e(url('usuarios/' . (int) $d['autor_id'] . '/firma')) ?>" alt="Firma"><?php else: ?><span class="hoja__firma-linea"></span><?php endif; ?>
    <b><?= e($d['autor']) ?></b>
    <span><?= $d['especialidad'] ? e($d['especialidad']) . ' · ' : '' ?>Cédula profesional <?= e($d['cedula'] ?: '—') ?></span>
    <?php if ($fecha): ?><span>Firmado electrónicamente el <?= e(date('d/m/Y \a \l\a\s H:i', strtotime($fecha))) ?></span><?php endif; ?>
    <?php if ($huella): ?><small>Huella: <?= e($huella) ?></small><?php endif; ?>
  </div>
<?php };
?><!doctype html>
<?= etiqueta_html($u) ?>
<?= cabeza_html('Documentos · ' . $p['paciente']) ?>
<body class="cuerpo-impresion">
<div class="impresion-barra no-imprimir">
  <span><?= count($notas) + count($recetas) + count($hojas) ?> documento(s) · <?= e($p['paciente']) ?></span>
  <button class="btn btn--primario" type="button" onclick="window.print()"><?= icono('imprimir') ?>Imprimir</button>
</div>

<?php foreach ($notas as $nt): $campos = (tipo_nota((int) $nt['tipo_nota_id'])['campos'] ?? []); $c = nota_contenido($nt); $conocidos = []; ?>
<article class="hoja hoja--documento">
  <?php $encabezado(); ?>
  <div class="hoja__titulo">
    <h1><?= e($nt['tipo_nombre']) ?><?= $nt['rectifica_a'] ? ' (rectificación)' : '' ?></h1>
    <div class="hoja__folios"><span>NOM <?= e($nt['numeral_nom']) ?></span><span>Fecha <b><?= e(date('d/m/Y H:i', strtotime($nt['firmada_en'] ?? $nt['creado_en']))) ?></b></span></div>
  </div>
  <?php if ($nt['estado'] === 'anulada'): ?><div class="hoja__alergia">NOTA ANULADA · <?= e($nt['motivo_anulacion']) ?></div><?php endif; ?>
  <?php $datos_paciente(); ?>
  <dl class="hoja__nota">
    <?php foreach ($campos as $cp): $conocidos[$cp['campo']] = true;
      if (($cp['tipo'] ?? '') === 'seccion') { echo '<h2>' . e($cp['etiqueta']) . '</h2>'; continue; }
      if (!isset($c[$cp['campo']])) continue; ?>
      <dt><?= e($cp['etiqueta']) ?></dt><dd><?= nl2br(e(medico_valor_campo($cp, (string) $c[$cp['campo']]))) ?></dd>
    <?php endforeach; ?>
    <?php foreach ($c as $k => $v): if (isset($conocidos[$k])) continue; ?><dt><?= e(ucfirst(str_replace('_', ' ', $k))) ?></dt><dd><?= nl2br(e((string) $v)) ?></dd><?php endforeach; ?>
  </dl>
  <?php $firma($nt, $nt['firmada_en'], $nt['hash_firma']); ?>
</article>
<?php endforeach; ?>

<?php foreach ($recetas as $r): ?>
<article class="hoja hoja--documento hoja--receta">
  <?php $encabezado(); ?>
  <div class="hoja__titulo">
    <h1>Receta médica<?= $r['tipo'] === 'egreso' ? ' de egreso' : '' ?></h1>
    <div class="hoja__folios"><span>Folio <b><?= (int) $r['id'] ?></b></span><span>Fecha <b><?= e(date('d/m/Y H:i', strtotime($r['creado_en']))) ?></b></span></div>
  </div>
  <div class="hoja__medico"><b><?= e($r['autor']) ?></b> · <?= $r['especialidad'] ? e($r['especialidad']) . ' · ' : '' ?>Cédula profesional <?= e($r['cedula'] ?: '—') ?></div>
  <?php $datos_paciente(); ?>
  <h2>Rp.</h2>
  <ol class="hoja__receta">
    <?php foreach ($r['renglones'] as $l): $x = array_map('trim', explode('·', $l)); ?>
      <li><b><?= e(array_shift($x)) ?></b><?= $x ? '<span>' . e(implode(' · ', $x)) . '</span>' : '' ?></li>
    <?php endforeach; ?>
  </ol>
  <?php if ($r['fec_pcita'] && $r['fec_pcita'] !== '0000-00-00'): ?><p>Próxima cita: <?= e(fecha_corta($r['fec_pcita'])) ?></p><?php endif; ?>
  <?php $firma($r, null); ?>
</article>
<?php endforeach; ?>

<?php foreach ($hojas as $h): ?>
<article class="hoja hoja--documento">
  <?php $encabezado(); ?>
  <div class="hoja__titulo">
    <h1>Hoja de indicaciones médicas</h1>
    <div class="hoja__folios"><span>Folio <b><?= (int) $h['id_ord_med'] ?></b></span><span>Fecha <b><?= e(date('d/m/Y H:i', strtotime($h['momento']))) ?></b></span></div>
  </div>
  <?php $datos_paciente(); ?>
  <?php if (trim((string) $h['enfermera_tes']) !== ''): ?><p><b>Orden verbal</b> · testigo: <?= e($h['enfermera_tes']) ?></p><?php endif; ?>
  <?= orden_html($h) ?>
  <?php $firma(['autor' => $h['autor'], 'cedula' => $h['cedula'], 'autor_id' => (int) $h['id_usua'], 'firma' => (bool) valor('SELECT LENGTH(firma) > 100 FROM reg_usuarios WHERE id_usua = ?', [(int) $h['id_usua']]), 'especialidad' => null], null); ?>
</article>
<?php endforeach; ?>
</body>
</html>
