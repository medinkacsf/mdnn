<?php
// Farmacia Hospitalaria › Venta al público (ventas_publico + detalle_venta_publico).
if ($v === 'ticket' && ($t = fila('SELECT * FROM ventas_publico WHERE id_venta = ?', [(int) ($_GET['folio'] ?? $_GET['f_'] ?? 0)]))):
    $det = filas('SELECT * FROM detalle_venta_publico WHERE id_venta = ?', [$t['id_venta']]); ?>
<section class="tarjeta pila f-ticket">
  <div class="separado"><h2>Venta <?= (int) $t['id_venta'] ?></h2><span class="chip <?= $t['status'] ? 'chip--ok' : 'chip--peligro' ?>"><?= $t['status'] ? 'Pagada' : 'Cancelada' ?></span></div>
  <p class="texto-tenue"><?= e(fecha_hora($t['fecha_venta'])) ?> · <?= e($t['cliente']) ?> · <?= e($t['metodo_pago']) ?></p>
  <table class="tabla"><tbody><?php foreach ($det as $d): ?><tr><td><?= e($d['item_name']) ?></td><td class="num"><?= (int) $d['cantidad'] ?> × <?= dinero($d['precio_unitario']) ?></td><td class="num"><?= dinero($d['subtotal']) ?></td></tr><?php endforeach; ?>
    <tr><td colspan="2" class="num"><b>Total (IVA incluido)</b></td><td class="num"><b><?= dinero($t['total']) ?></b></td></tr></tbody></table>
  <div class="en-linea no-imprimir"><button class="btn" onclick="window.print()"><?= icono('imprimir') ?>Imprimir</button><a class="btn btn--primario" href="<?= e($aqui(['v' => 'venta'])) ?>">Nueva venta</a></div>
</section>
<?php return; endif;
$lista_p = farmacia_lista_productos(1, 'F', false);
$ventas = filas("SELECT v.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS cajero FROM ventas_publico v LEFT JOIN " . SQL_USUARIOS . " us ON us.id = v.id_usuario WHERE DATE(v.fecha_venta) = CURDATE() ORDER BY v.id_venta DESC");
?>
<div class="fila">
  <section class="tarjeta ancho pila">
    <h2>Nueva venta</h2>
    <form method="post" class="pila">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="vender">
      <?php for ($i = 0; $i < 6; $i++): ?><div class="f-renglon"><?= $selector("item[$i]", $lista_p) ?><input class="entrada" type="number" name="cantidad[<?= $i ?>]" min="1" step="1" value="1" aria-label="Cantidad"></div><?php endfor; ?>
      <div class="md-dos"><label class="campo"><span class="campo__etiqueta">Cliente</span><input class="entrada" name="cliente" placeholder="Público en general"></label>
        <label class="campo"><span class="campo__etiqueta">Forma de pago</span><select class="entrada" name="forma_pago"><?php foreach (FORMAS_PAGO as $k => $t): if ($k === 'aseguradora') continue; ?><option value="<?= e($k) ?>"><?= e($t) ?></option><?php endforeach; ?></select></label></div>
      <p class="texto-tenue">Precio al público: precio 1 del catálogo más IVA. Sale de la Farmacia Hospitalaria. Los medicamentos controlados no se venden al público.</p>
      <div class="en-linea en-linea--derecha"><button class="btn btn--primario"><?= icono('dinero') ?>Cobrar</button></div>
    </form>
  </section>
  <aside class="lateral"><section class="tarjeta pila"><h3>Ventas de hoy</h3>
    <?php foreach ($ventas as $x): ?><div class="separado"><a href="<?= e($aqui(['v' => 'ticket', 'folio' => $x['id_venta']])) ?>"><b>#<?= (int) $x['id_venta'] ?></b> · <?= e($x['cliente']) ?></a><span class="<?= $x['status'] ? '' : 'texto-tenue' ?>"><?= $x['status'] ? dinero($x['total']) : 'Cancelada' ?></span></div>
      <?php if ($x['status']): ?><details><summary class="texto-tenue">Cancelar</summary><form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="accion" value="cancelar_venta"><input type="hidden" name="folio" value="<?= (int) $x['id_venta'] ?>"><input class="entrada entrada--chica" name="motivo" placeholder="Motivo" required minlength="5"><button class="btn btn--chico btn--peligro">Cancelar</button></form></details><?php endif; ?>
    <?php endforeach; ?>
    <?php if (!$ventas): ?><p class="vacio">Sin ventas hoy.</p><?php endif; ?>
    <p><b>Total del día: <?= dinero(array_sum(array_map(fn($x) => $x['status'] ? (float) $x['total'] : 0, $ventas))) ?></b></p>
  </section></aside>
</div>
