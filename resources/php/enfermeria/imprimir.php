<?php
// Enfermería › Imprimir documentos: hoja de enfermería del día y notas firmadas, con el encabezado del hospital.
$claves = ['nota_enfermeria', 'nota_transfusion', 'cirugia_segura', 'enf_preoperatoria', 'enf_transoperatoria', 'enf_postoperatoria', 'enf_cuidados'];
$notas = filas(
    "SELECT n.id, n.firmada_en, n.estado, t.nombre, t.numeral_nom, TRIM(CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos)) AS autor
       FROM " . T_NOTAS_DATOS . " n JOIN " . T_TIPOS_NOTA . " t ON t.id = n.tipo_nota_id JOIN " . SQL_USUARIOS . " us ON us.id = n.autor_id
      WHERE n.atencion_id = ? AND n.estado IN ('firmada','anulada') AND t.clave IN ('" . implode("','", $claves) . "') ORDER BY t.orden, n.firmada_en", [$a]);
$grupos = [];
foreach ($notas as $nt) $grupos[$nt['nombre']][] = $nt;
$dias = array_column(filas("SELECT DISTINCT d FROM (SELECT DATE(tomado_en) d FROM " . T_SIGNOS . " x_T_SIGNOS WHERE atencion_id = ? UNION SELECT fecha_mat FROM medica_enf WHERE id_atencion = ? UNION SELECT fecha FROM nota_enf_hosp WHERE id_atencion = ?) x ORDER BY d DESC LIMIT 60", [$a, $a, $a]), 'd');

enfermeria_inicio($p, $s);
enf_cabeza('Imprimir documentos', 'Hoja de enfermería por día (NOM-004 9.1) y notas firmadas, cada una en su hoja.');
?>
<div class="fila">
  <section class="tarjeta ancho pila">
    <h2>Hoja de enfermería</h2>
    <p class="texto-tenue">Signos vitales, balance de líquidos, medicamentos y soluciones, catéteres, valoraciones y notas de enfermería del día.</p>
    <form class="en-linea" method="get" action="<?= e(url('enfermeria/hoja')) ?>" target="_blank">
      <input type="hidden" name="a" value="<?= $a ?>">
      <input class="entrada entrada--chica" type="date" name="f" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" aria-label="Día" list="enf-dias">
      <datalist id="enf-dias"><?php foreach ($dias as $d): ?><option value="<?= e($d) ?>"><?php endforeach; ?></datalist>
      <button class="btn btn--primario"><?= icono('imprimir') ?>Abrir hoja</button>
    </form>
    <?php if ($dias): ?><div class="en-linea"><?php foreach (array_slice($dias, 0, 8) as $d): ?><a class="chip" href="<?= e(url('enfermeria/hoja?a=' . $a . '&f=' . $d)) ?>" target="_blank"><?= e(date('d/m/Y', strtotime($d))) ?></a><?php endforeach; ?></div><?php endif; ?>
  </section>
  <form class="tarjeta ancho pila md-imprimir" method="get" action="<?= e(url('medico/imprimir')) ?>" target="_blank">
    <input type="hidden" name="a" value="<?= $a ?>">
    <h2>Notas firmadas</h2>
    <?php if (!$notas): ?><p class="vacio">Aún no hay notas de enfermería firmadas.</p><?php else: ?>
      <label class="en-linea md-imprimir__todos"><input type="checkbox" data-marcar-todo> <b>Seleccionar todo</b></label>
      <?php foreach ($grupos as $nombre => $lista): ?>
        <fieldset class="md-imprimir__grupo"><legend><?= e($nombre) ?></legend>
          <?php foreach ($lista as $nt): ?><label class="md-imprimir__doc"><input type="checkbox" name="n[]" value="<?= (int) $nt['id'] ?>"><span><b><?= e(date('d/m/Y H:i', strtotime($nt['firmada_en']))) ?></b> · <?= e($nt['autor']) ?><?= $nt['estado'] === 'anulada' ? ' <span class="chip chip--peligro">Anulada</span>' : '' ?></span></label><?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>
      <div><button class="btn btn--primario"><?= icono('imprimir') ?>Abrir para imprimir</button></div>
    <?php endif; ?>
  </form>
</div>
<?php enfermeria_fin();
