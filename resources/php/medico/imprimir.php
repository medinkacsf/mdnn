<?php
// Médico › Imprimir documentos: notas firmadas y recetas de la atención, con el encabezado del hospital.
$notas = filas(
    "SELECT n.id, n.firmada_en, n.estado, t.nombre, t.clave, t.numeral_nom, TRIM(CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos)) AS autor
       FROM " . T_NOTAS_DATOS . " n JOIN " . T_TIPOS_NOTA . " t ON t.id = n.tipo_nota_id JOIN " . SQL_USUARIOS . " us ON us.id = n.autor_id
      WHERE n.atencion_id = ? AND n.estado IN ('firmada','anulada') ORDER BY t.orden, n.firmada_en",
    [$a]
);
$recetas = array_map(fn($r) => $r + ['lineas' => count($r['renglones'])], array_reverse(recetas_de($a)));
$hojas = ordenes_de($a);
$grupos = [];
foreach ($notas as $nt) $grupos[$nt['nombre']][] = $nt;

medico_inicio($p, $s);
?>
<div class="md-nota-cabeza">
  <div><h2>Imprimir documentos</h2><p class="texto-tenue">Marca lo que necesitas; se abre en otra pestaña con el encabezado del hospital, cada documento en su hoja.</p></div>
  <a class="btn" href="<?= e(url('administrativo/documentos/hoja_frontal?a=' . $a)) ?>" target="_blank"><?= icono('lista') ?>Hoja frontal</a>
</div>
<form class="tarjeta pila md-imprimir" method="get" action="<?= e(url('medico/imprimir')) ?>" target="_blank">
  <input type="hidden" name="a" value="<?= $a ?>">
  <?php if (!$notas && !$recetas): ?><p class="vacio">Aún no hay notas firmadas ni recetas en esta atención.</p><?php endif; ?>
  <?php if ($notas || $recetas): ?><label class="en-linea md-imprimir__todos"><input type="checkbox" data-marcar-todo> <b>Seleccionar todo</b></label><?php endif; ?>
  <?php foreach ($grupos as $nombre => $lista): ?>
    <fieldset class="md-imprimir__grupo"><legend><?= e($nombre) ?> <small class="texto-tenue">· NOM <?= e($lista[0]['numeral_nom']) ?></small></legend>
      <?php foreach ($lista as $nt): ?>
        <label class="md-imprimir__doc"><input type="checkbox" name="n[]" value="<?= (int) $nt['id'] ?>"><span><b><?= e(date('d/m/Y H:i', strtotime($nt['firmada_en']))) ?></b> · <?= e($nt['autor']) ?><?= $nt['estado'] === 'anulada' ? ' <span class="chip chip--peligro">Anulada</span>' : '' ?></span></label>
      <?php endforeach; ?>
    </fieldset>
  <?php endforeach; ?>
  <?php if ($recetas): ?>
    <fieldset class="md-imprimir__grupo"><legend>Recetas</legend>
      <?php foreach ($recetas as $r): ?>
        <label class="md-imprimir__doc"><input type="checkbox" name="r[]" value="<?= (int) $r['id'] ?>"><span><b>Receta #<?= (int) $r['id'] ?></b> · <?= e(date('d/m/Y H:i', strtotime($r['creado_en']))) ?> · <?= (int) $r['lineas'] ?> medicamento(s) · <?= $r['tipo'] === 'egreso' ? 'de egreso' : 'hospitalización' ?></span></label>
      <?php endforeach; ?>
    </fieldset>
  <?php endif; ?>
  <?php if ($hojas): ?>
    <fieldset class="md-imprimir__grupo"><legend>Hojas de indicaciones médicas</legend>
      <?php foreach ($hojas as $h): ?>
        <label class="md-imprimir__doc"><input type="checkbox" name="o[]" value="<?= (int) $h['id_ord_med'] ?>"><span><b><?= e(date('d/m/Y H:i', strtotime($h['momento']))) ?></b> · <?= e($h['autor']) ?></span></label>
      <?php endforeach; ?>
    </fieldset>
  <?php endif; ?>
  <?php if ($notas || $recetas || $hojas): ?><div><button class="btn btn--primario"><?= icono('imprimir') ?>Abrir para imprimir</button></div><?php endif; ?>
</form>
<?php medico_fin();
