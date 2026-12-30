<?php
// Médico › Indicaciones médicas: hoja de indicaciones de SIMA (dat_ordenes_med).
// La vigente es la última; cada cambio es una hoja nueva que parte de la anterior (NOM-004 6.2.6).

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    requiere_permiso('indicaciones');
    try {
        if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
        orden_guardar($p, $_POST, (int) $u['id']);
        avisar('ok', 'Hoja de indicaciones guardada. Enfermería ya la ve como vigente.');
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta());
}

$hojas = ordenes_de($a);
$vigente = $hojas[0] ?? null;
$ver = isset($_GET['hoja']) ? (current(array_filter($hojas, fn($h) => (int) $h['id_ord_med'] === (int) $_GET['hoja'])) ?: $vigente) : $vigente;
$nueva = isset($_GET['nueva']) || !$vigente;
$base = $vigente ?? [];
$dietas = array_column(filas("SELECT dieta FROM cat_dietas WHERE dieta_activo = 'SI' ORDER BY dieta"), 'dieta');
$productos = filas("SELECT item_name AS nombre, item_grams AS presentacion FROM item WHERE activo = 'SI' AND grupo = 'MEDICAMENTOS' ORDER BY item_name");
$puede = puede('indicaciones') && $p['estado'] === 'activa';

medico_inicio($p, $s);
?>
<div class="md-nota-cabeza">
  <div><h2>Indicaciones médicas</h2><p class="texto-tenue">NOM-004-SSA3-2012 · 6.2.6: en medicamentos, dosis, vía de administración y periodicidad</p></div>
  <?php if ($puede && !$nueva): ?><a class="btn btn--primario" href="<?= e($ruta(['nueva' => 1])) ?>"><?= icono('mas') ?>Nueva hoja</a><?php endif; ?>
</div>

<?php if ($hojas): ?>
  <div class="md-linea" role="list" aria-label="Hojas de indicaciones">
    <?php foreach (array_slice($hojas, 0, 12) as $i => $h): $act = !$nueva && $ver && (int) $ver['id_ord_med'] === (int) $h['id_ord_med']; ?>
      <a role="listitem" class="md-linea__nota <?= $i === 0 ? 'md-estado--firmada' : 'md-estado--anulada' ?><?= $act ? ' activo' : '' ?>" href="<?= e($ruta(['hoja' => $h['id_ord_med']])) ?>">
        <b><?= e(date('d/m/Y H:i', strtotime($h['momento']))) ?></b><span><?= e($h['autor']) ?></span>
        <i><?= $i === 0 ? 'Vigente' : 'Anterior' ?><?= trim((string) $h['enfermera_tes']) !== '' ? ' · verbal' : '' ?><?= $h['visto'] === 'SI' ? ' · vista por enfermería' : '' ?></i>
      </a>
    <?php endforeach; ?>
    <?php if ($nueva && $puede): ?><span class="md-linea__nota md-estado--nueva activo"><b>Nueva</b><span><?= e(nombre_usuario($u)) ?></span><i>Sin guardar</i></span><?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($p['alergias']): ?><div class="md-alergia md-alergia--chica"><?= icono('alerta') ?>Revisa alergias antes de indicar: <b><?= e($p['alergias']) ?></b></div><?php endif; ?>

<?php if ($nueva && $puede): ?>
  <form method="post" class="tarjeta pila ord-form" data-hoja-indicaciones>
    <?= csrf_campo() ?>
    <?php if ($vigente): ?><div class="alerta alerta--info">La hoja nueva parte de la vigente (<?= e(date('d/m/Y H:i', strtotime($vigente['momento']))) ?>). Cambia lo necesario; la anterior queda en el historial.</div><?php endif; ?>
    <h3 class="md-form__seccion">1. Dieta</h3>
    <div class="md-dos">
      <label class="campo"><span class="campo__etiqueta">Dieta</span>
        <input class="entrada" name="dieta" list="dl-dietas" value="<?= e($base['dieta'] ?? '') ?>" maxlength="1200" placeholder="Ayuno, blanda, normal…">
        <datalist id="dl-dietas"><?php foreach ($dietas as $d): ?><option value="<?= e($d) ?>"><?php endforeach; ?></datalist></label>
      <label class="campo"><span class="campo__etiqueta">Detalle de la dieta</span><input class="entrada" name="det_dieta" value="<?= e($base['det_dieta'] ?? '') ?>" maxlength="1200"></label>
    </div>

    <h3 class="md-form__seccion">2. Cuidados de enfermería</h3>
    <div class="ord-cuidados">
      <?php foreach (ORDEN_CUIDADOS as [$si, $det, $txt]): $on = strtoupper((string) ($base[$si] ?? '')) === 'SI'; ?>
        <div class="ord-cuidado">
          <label class="md-casilla"><input type="checkbox" name="cuidado[<?= e($si) ?>]" value="1"<?= $on ? ' checked' : '' ?>><span><?= e($txt) ?></span></label>
          <input class="entrada entrada--chica" name="det[<?= e($si) ?>]" value="<?= e($on ? (string) ($base[$det] ?? '') : '') ?>" maxlength="255" placeholder="Detalle" aria-label="Detalle: <?= e($txt) ?>">
        </div>
      <?php endforeach; ?>
    </div>

    <h3 class="md-form__seccion">3. Medicamentos</h3>
    <div class="ord-agregar">
      <input class="entrada" list="dl-med" data-med="nombre" placeholder="Medicamento del catálogo…" aria-label="Medicamento">
      <datalist id="dl-med"><?php foreach ($productos as $m): ?><option value="<?= e(trim($m['nombre'] . ' ' . $m['presentacion'])) ?>"><?php endforeach; ?></datalist>
      <input class="entrada" data-med="dosis" placeholder="Dosis (ej. 1 g)" aria-label="Dosis">
      <select class="entrada" data-med="via" aria-label="Vía"><option value="">Vía…</option><?php foreach (VIAS_ADMINISTRACION as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select>
      <select class="entrada" data-med="frec" aria-label="Periodicidad"><option value="">Periodicidad…</option><?php foreach (FRECUENCIAS_INDICACION as $f): ?><option><?= e($f) ?></option><?php endforeach; ?></select>
      <button type="button" class="btn btn--suave" data-med-agregar><?= icono('mas') ?>Agregar</button>
    </div>
    <label class="campo"><span class="campo__etiqueta"><?= e(ORDEN_TEXTOS['med_med'][1]) ?></span>
      <textarea class="entrada" name="med_med" rows="6" maxlength="1200"><?= e($base['med_med'] ?? '') ?></textarea></label>

    <?php foreach (array_slice(ORDEN_TEXTOS, 1, null, true) as $col => [$tit, $ayuda]): $n = ['soluciones' => 4, 'detalle_lab' => 5, 'det_imagen' => 6, 'det_pato' => 7, 'det_sang' => 8][$col] ?? null; ?>
      <label class="campo"><span class="campo__etiqueta"><?= $n ? $n . '. ' : '' ?><?= e($tit) ?><?= $ayuda ? ' <span class="texto-tenue">· ' . e($ayuda) . '</span>' : '' ?></span>
        <textarea class="entrada" name="<?= e($col) ?>" rows="<?= in_array($col, ['soluciones', 'observ_be'], true) ? 3 : 2 ?>" maxlength="1200"><?= e($base[$col] ?? '') ?></textarea></label>
    <?php endforeach; ?>
    <div class="en-linea en-linea--derecha">
      <?php if ($vigente): ?><a class="btn" href="<?= e($ruta()) ?>">Cancelar</a><?php endif; ?>
      <button class="btn btn--primario"><?= icono('check') ?>Guardar hoja de indicaciones</button>
    </div>
  </form>
  <script>
    document.querySelector('[data-med-agregar]').addEventListener('click', function () {
      var f = this.closest('form'), v = function (k) { return f.querySelector('[data-med="' + k + '"]').value.trim(); };
      if (!v('nombre')) { f.querySelector('[data-med="nombre"]').focus(); return; }
      if (!v('dosis') || !v('via') || !v('frec')) { alert('Escribe dosis, vía y periodicidad (NOM-004 6.2.6).'); return; }
      var t = f.querySelector('[name="med_med"]');
      t.value = (t.value.trim() ? t.value.trim() + '\n' : '') + [v('nombre'), v('dosis'), v('via'), v('frec')].join(' · ');
      f.querySelectorAll('[data-med]').forEach(function (i) { i.value = ''; });
      f.querySelector('[data-med="nombre"]').focus();
    });
  </script>
<?php elseif ($ver): ?>
  <section class="tarjeta pila">
    <div class="md-form__firma">
      <span><?= icono('agenda') ?><b><?= e(date('d/m/Y H:i', strtotime($ver['momento']))) ?></b></span>
      <span><?= icono('usuario') ?><b><?= e($ver['autor']) ?></b><?= $ver['cedula'] ? ' · Céd. ' . e($ver['cedula']) : '' ?></span>
      <?php if (trim((string) $ver['enfermera_tes']) !== ''): ?><span class="md-verbal">Orden verbal · testigo <?= e($ver['enfermera_tes']) ?></span><?php endif; ?>
      <span class="md-estado <?= (int) $ver['id_ord_med'] === (int) $vigente['id_ord_med'] ? 'md-estado--firmada' : 'md-estado--anulada' ?>"><?= (int) $ver['id_ord_med'] === (int) $vigente['id_ord_med'] ? 'Vigente' : 'Anterior' ?></span>
      <?php if ($ver['visto'] === 'SI'): ?><span class="chip chip--ok">Vista por enfermería</span><?php endif; ?>
    </div>
    <?= orden_html($ver) ?>
  </section>
<?php else: ?>
  <section class="tarjeta md-vacio"><span class="md-vacio__icono"><?= icono('check') ?></span><h3>Sin indicaciones</h3><p class="texto-tenue">Tu rol no puede indicar o la atención ya no está activa.</p></section>
<?php endif;
medico_fin();
