<?php
// Hospitalaria y Quirófano › Solicitar al almacén (pedido a la Central y devoluciones) y Confirmar recibido.
if ($v === 'pedidos'):
    $lista_p = farmacia_lista_productos($alm);
    $sug = sugerencia_pedido($alm);
    $usar_sug = isset($_GET['sugerido']);
    $mis = almacen_pedidos('pa.almacen = ?', [$alm], 40);
    $devs = devoluciones_central('d.almacen = ?', [$alm], 20);
    $renglones = $usar_sug && $sug ? array_map(fn($s) => [$s['id'], $s['sugerido']], $sug) : array_fill(0, 6, [0, 1]);
    while (count($renglones) < 4) $renglones[] = [0, 1];
?>
<div class="fila">
  <section class="tarjeta ancho pila">
    <div class="separado separado--envuelve"><h2>Pedido a la Farmacia Central</h2>
      <?php if ($sug): ?><a class="btn btn--chico btn--suave" href="<?= e($aqui(['sugerido' => 1])) ?>"><?= icono('carrito') ?>Llenar con lo sugerido (<?= count($sug) ?>)</a><?php endif; ?></div>
    <form method="post" class="pila">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="pedir">
      <?php foreach ($renglones as $i => [$id, $n]): ?>
        <div class="f-renglon"><select class="entrada" name="item[<?= $i ?>]"><option value="">Elige…</option>
          <?php foreach ($lista_p as $p): ?><option value="<?= (int) $p['id'] ?>"<?= (int) $p['id'] === (int) $id ? ' selected' : '' ?>><?= e($p['nombre']) ?> · tienes <?= (int) $p['existencia'] ?></option><?php endforeach; ?></select>
          <input class="entrada" type="number" name="cantidad[<?= $i ?>]" min="1" step="1" value="<?= (int) $n ?>" aria-label="Cantidad"></div>
      <?php endforeach; ?>
      <div class="md-dos"><label class="campo"><span class="campo__etiqueta">Nota para la Central</span><input class="entrada" name="nota" maxlength="255" placeholder="Opcional"></label>
        <label class="campo campo--check"><input type="checkbox" name="urgente" value="1"> <span>Urgente</span></label></div>
      <div class="en-linea en-linea--derecha"><button class="btn btn--primario"><?= icono('enviar') ?>Enviar pedido</button></div>
    </form>
  </section>
  <aside class="lateral"><form method="post" class="tarjeta pila">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="devolver_central">
    <h3><?= icono('regresar') ?>Devolver al almacén</h3>
    <p class="texto-tenue">Regresa a la Central lo que no se usará o está por caducar. Sale de tu inventario al enviarlo.</p>
    <label class="campo"><span class="campo__etiqueta">Producto</span><?= $selector('item', $lista_p, true, true) ?></label>
    <div class="md-dos"><label class="campo"><span class="campo__etiqueta">Cantidad</span><input class="entrada" type="number" name="cantidad" min="1" step="1" required></label>
      <label class="campo"><span class="campo__etiqueta">Lote</span><input class="entrada" name="lote" maxlength="60"></label></div>
    <label class="campo"><span class="campo__etiqueta">Caducidad</span><input class="entrada" type="date" name="caducidad"></label>
    <label class="campo"><span class="campo__etiqueta">Motivo</span><input class="entrada" name="motivo" required minlength="5" placeholder="Por caducar, sobrante, error de surtido…"></label>
    <button class="btn"><?= icono('regresar') ?>Enviar devolución</button>
  </form></aside>
</div>

<?php if ($sug): ?>
<section class="tarjeta pila"><h3>Sugerido: en mínimo o reorden</h3>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Producto</th><th scope="col" class="num">Tienes</th><th scope="col" class="num">Mínimo</th><th scope="col" class="num">Máximo</th><th scope="col" class="num">En camino</th><th scope="col" class="num">En la Central</th><th scope="col" class="num">Sugerido</th></tr></thead><tbody>
  <?php foreach ($sug as $s): ?><tr><td><?= e($s['producto']) ?></td><td class="num"><?= (int) $s['existencia'] ?></td><td class="num"><?= (int) $s['minimo'] ?></td><td class="num"><?= (int) $s['maximo'] ?></td><td class="num"><?= (int) $s['en_camino'] ?></td><td class="num<?= $s['en_central'] < $s['sugerido'] ? ' texto-peligro' : '' ?>"><?= (int) $s['en_central'] ?></td><td class="num"><b><?= (int) $s['sugerido'] ?></b></td></tr><?php endforeach; ?>
  </tbody></table></div></section>
<?php endif; ?>

<section class="tarjeta pila"><h3>Mis pedidos</h3>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Folio</th><th scope="col">Fecha</th><th scope="col">Productos</th><th scope="col">Pidió</th><th scope="col">Estado</th><th scope="col"></th></tr></thead><tbody>
  <?php foreach ($mis as $p): ?><tr><td><b>#<?= (int) $p['id_pedido'] ?></b><?= $p['urgente'] === 'SI' ? ' <span class="chip chip--peligro">Urgente</span>' : '' ?></td><td class="nowrap"><?= e(fecha_hora($p['fecha_pide'])) ?></td>
    <td><small><?= e(implode(' · ', array_map(fn($l) => $l['producto'] . ' ×' . $l['cant_pedida'] . ($p['estatus'] !== 'SOLICITADO' && $p['estatus'] !== 'CANCELADO' ? ' (llegan ' . $l['cant_enviada'] . ')' : ''), $p['lineas']))) ?></small><?= $p['motivo_cancelado'] ? '<br><small class="texto-peligro">' . e($p['motivo_cancelado']) . '</small>' : '' ?></td>
    <td><?= e($p['pidio']) ?></td><td><?= $chip_pedido($p['estatus']) ?></td>
    <td><?php if ($p['estatus'] === 'SOLICITADO'): ?><button type="button" class="btn btn--chico btn--suave" data-abrir-ventana="v-cancelar-alm" data-valores="<?= e(json_encode(['folio' => $p['id_pedido'], '_txt' => 'Pedido #' . $p['id_pedido']])) ?>">Cancelar</button>
      <?php elseif ($p['estatus'] === 'ENVIADO'): ?><a class="btn btn--chico btn--primario" href="<?= e($aqui(['v' => 'recibir'])) ?>">Recibir</a><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$mis): ?><tr><td colspan="6" class="vacio">Todavía no hay pedidos.</td></tr><?php endif; ?>
  </tbody></table></div></section>

<?php if ($devs): ?>
<section class="tarjeta pila"><h3>Devoluciones a la Central</h3>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Producto</th><th scope="col" class="num">Cant.</th><th scope="col">Lote</th><th scope="col">Motivo</th><th scope="col">Estado</th></tr></thead><tbody>
  <?php foreach ($devs as $d): ?><tr><td class="nowrap"><?= e(fecha_hora($d['fecha'])) ?></td><td><?= e($d['producto']) ?></td><td class="num"><?= (int) $d['cantidad'] ?></td><td><?= e($d['lote']) ?></td><td><small><?= e($d['motivo']) ?></small><?= $d['nota'] ? '<br><small class="texto-tenue">Central: ' . e($d['nota']) . '</small>' : '' ?></td>
    <td><span class="chip <?= ['PENDIENTE' => 'chip--aviso', 'ACEPTADA' => 'chip--ok', 'RECHAZADA' => 'chip--peligro'][$d['estatus']] ?? '' ?>"><?= e(ucfirst(mb_strtolower($d['estatus']))) ?></span></td></tr><?php endforeach; ?>
  </tbody></table></div></section>
<?php endif; ?>
<dialog class="ventana" id="v-cancelar-alm"><form method="post" class="ventana__cuerpo"><?= csrf_campo() ?><input type="hidden" name="accion" value="cancelar_pedido_almacen"><input type="hidden" name="folio">
  <h2>Cancelar pedido</h2><p class="texto-tenue" data-mostrar="_txt"></p>
  <label class="campo"><span class="campo__etiqueta">Motivo</span><input class="entrada" name="motivo" required minlength="5"></label>
  <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Regresar</button><button class="btn btn--peligro">Cancelar pedido</button></div></form></dialog>

<?php else: // Confirmar recibido
    $camino = almacen_pedidos("pa.almacen = ? AND pa.estatus = 'ENVIADO'", [$alm]);
    $recibidos = almacen_pedidos("pa.almacen = ? AND pa.estatus = 'RECIBIDO'", [$alm], 10);
?>
<section class="tarjeta pila">
  <h2>En camino desde la Central</h2>
  <?php if (!$camino) echo $vacio('Nada en camino', 'Cuando la Central surta tus pedidos aparecerán aquí para confirmar que llegaron.'); ?>
  <?php foreach ($camino as $p): ?>
    <form method="post" class="f-pedido"><?= csrf_campo() ?><input type="hidden" name="accion" value="recibir"><input type="hidden" name="folio" value="<?= (int) $p['id_pedido'] ?>">
      <div class="separado separado--envuelve"><div><b>Pedido #<?= (int) $p['id_pedido'] ?></b> <span class="texto-tenue">· enviado <?= e(fecha_hora($p['fecha_envio'])) ?> por <?= e($p['envio']) ?></span></div>
        <button class="btn btn--primario btn--chico"><?= icono('check') ?>Confirmar recibido</button></div>
      <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Producto</th><th scope="col" class="num">Pediste</th><th scope="col" class="num">Llega</th><th scope="col">Lote · caducidad</th></tr></thead><tbody>
        <?php foreach ($p['lineas'] as $l): ?><tr><td><?= e($l['producto']) ?></td><td class="num"><?= (int) $l['cant_pedida'] ?></td><td class="num<?= $l['cant_enviada'] < $l['cant_pedida'] ? ' texto-peligro' : '' ?>"><b><?= (int) $l['cant_enviada'] ?></b></td>
          <td><small><?= $l['lotes'] ? implode('<br>', array_map(fn($x) => e($x['lote']) . ' · ' . ($x['caducidad'] ? e(date('d/m/Y', strtotime($x['caducidad']))) : 'sin caducidad') . ' · ' . (int) $x['cantidad'], $l['lotes'])) : '—' ?></small></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </form>
  <?php endforeach; ?>
</section>
<?php if ($recibidos): ?>
<section class="tarjeta pila"><h3>Recibidos recientemente</h3>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Folio</th><th scope="col">Recibido</th><th scope="col">Productos</th><th scope="col">Recibió</th></tr></thead><tbody>
  <?php foreach ($recibidos as $p): ?><tr><td>#<?= (int) $p['id_pedido'] ?></td><td class="nowrap"><?= e(fecha_hora($p['fecha_recibe'])) ?></td><td><small><?= e(implode(' · ', array_map(fn($l) => $l['producto'] . ' ×' . $l['cant_enviada'], $p['lineas']))) ?></small></td><td><?= e($p['recibio']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></section>
<?php endif; ?>
<?php endif;
