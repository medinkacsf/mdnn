<?php
// Farmacia Central: surtir pedidos, registrar entradas, existencias por lote, caducidades, devoluciones, compras, salidas y kárdex.
$ccat = ($_GET['cat'] ?? 'F') === 'C' ? 'C' : 'F';
$pestanas_cat = function (string $vista) use ($ccat, $aqui) {
    echo '<nav class="pestanas-chicas" aria-label="Catálogo">';
    foreach (CATALOGOS_FARMACIA as $k => $t) echo '<a class="' . ($k === $ccat ? 'activo' : '') . '" href="' . e($aqui(['v' => $vista, 'cat' => $k])) . '">' . icono($k === 'C' ? 'maletin' : 'farmacia') . e($t) . '</a>';
    echo '</nav>';
};

/* ======================================================= Surtir pedidos */
if ($v === 'pedidos'):
    $por_surtir = almacen_pedidos("pa.estatus = 'SOLICITADO'", [], 100);
    $enviados = almacen_pedidos("pa.estatus IN ('ENVIADO', 'RECIBIDO', 'CANCELADO')", [], 15);
?>
<section class="tarjeta pila">
  <div class="separado"><h2>Pedidos por surtir</h2><span class="chip"><?= count($por_surtir) ?></span></div>
  <?php if (!$por_surtir) echo $vacio('Sin pedidos pendientes', 'Cuando Hospitalaria o Quirófano pidan producto aparecerán aquí.'); ?>
  <?php foreach ($por_surtir as $p): $de = ALMACENES[$p['almacen']]; ?>
    <form method="post" class="f-pedido" style="--farmacia:<?= e($de['color']) ?>"><?= csrf_campo() ?><input type="hidden" name="accion" value="central_surtir"><input type="hidden" name="folio" value="<?= (int) $p['id_pedido'] ?>">
      <div class="separado separado--envuelve">
        <div><b>#<?= (int) $p['id_pedido'] ?> · <?= e($de['nombre']) ?></b><?= $p['urgente'] === 'SI' ? ' <span class="chip chip--peligro">Urgente</span>' : '' ?>
          <span class="texto-tenue">· <?= e(fecha_hora($p['fecha_pide'])) ?> · <?= e($p['pidio']) ?></span><?= $p['nota'] ? '<br><small>' . e($p['nota']) . '</small>' : '' ?></div>
        <div class="en-linea"><button type="button" class="btn btn--chico btn--suave" data-abrir-ventana="v-cancelar-alm" data-valores="<?= e(json_encode(['folio' => $p['id_pedido'], '_txt' => 'Pedido #' . $p['id_pedido'] . ' de ' . $de['nombre']])) ?>">Cancelar</button>
          <button class="btn btn--primario btn--chico"><?= icono('enviar') ?>Surtir y enviar</button></div>
      </div>
      <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Producto</th><th scope="col" class="num">Pide</th><th scope="col" class="num">En la Central</th><th scope="col">Sale del lote</th><th scope="col" class="num">Enviar</th></tr></thead><tbody>
        <?php foreach ($p['lineas'] as $l): $lotes = central_lotes(farmacia_catalogo((int) $p['almacen']), (int) $l['item_id']); $env = min((int) $l['cant_pedida'], (int) $l['en_central']); ?>
          <tr><td><?= e($l['producto']) ?></td><td class="num"><b><?= (int) $l['cant_pedida'] ?></b></td><td class="num<?= $l['en_central'] < $l['cant_pedida'] ? ' texto-peligro negritas' : '' ?>"><?= (int) $l['en_central'] ?></td>
            <td><small><?= $lotes ? e(implode(' · ', array_map(fn($x) => $x['stock_lote'] . ($x['stock_expiry'] ? ' (' . date('d/m/Y', strtotime($x['stock_expiry'])) . ')' : '') . ': ' . $x['stock_qty'], array_slice($lotes, 0, 3)))) : '<span class="texto-peligro">Sin existencia</span>' ?></small></td>
            <td class="num"><input class="entrada entrada--chica" type="number" name="enviar[<?= (int) $l['id_det'] ?>]" min="0" max="<?= (int) $l['en_central'] ?>" step="1" value="<?= $env ?>" aria-label="Enviar"></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
    </form>
  <?php endforeach; ?>
  <p class="texto-tenue">Sale primero el lote que caduca antes. Lo enviado queda "en camino" hasta que la farmacia confirma de recibido.</p>
</section>
<section class="tarjeta pila"><h3>Últimos movimientos</h3>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Folio</th><th scope="col">Farmacia</th><th scope="col">Productos</th><th scope="col">Envió</th><th scope="col">Estado</th></tr></thead><tbody>
  <?php foreach ($enviados as $p): ?><tr><td>#<?= (int) $p['id_pedido'] ?></td><td><?= e(ALMACENES[$p['almacen']]['nombre']) ?></td><td><small><?= e(implode(' · ', array_map(fn($l) => $l['producto'] . ' ×' . ($p['estatus'] === 'CANCELADO' ? $l['cant_pedida'] : $l['cant_enviada']), $p['lineas']))) ?></small><?= $p['motivo_cancelado'] ? '<br><small class="texto-peligro">' . e($p['motivo_cancelado']) . '</small>' : '' ?></td>
    <td><?= e($p['envio'] ?: '—') ?><?= $p['fecha_envio'] ? '<br><small class="texto-tenue">' . e(fecha_hora($p['fecha_envio'])) . '</small>' : '' ?></td><td><?= $chip_pedido($p['estatus']) ?></td></tr><?php endforeach; ?>
  <?php if (!$enviados): ?><tr><td colspan="5" class="vacio">Sin movimientos.</td></tr><?php endif; ?>
  </tbody></table></div></section>
<dialog class="ventana" id="v-cancelar-alm"><form method="post" class="ventana__cuerpo"><?= csrf_campo() ?><input type="hidden" name="accion" value="cancelar_pedido_almacen"><input type="hidden" name="folio">
  <h2>Cancelar pedido</h2><p class="texto-tenue" data-mostrar="_txt"></p>
  <label class="campo"><span class="campo__etiqueta">Motivo</span><input class="entrada" name="motivo" required minlength="5" placeholder="Sin existencia, duplicado…"></label>
  <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Regresar</button><button class="btn btn--peligro">Cancelar pedido</button></div></form></dialog>

<?php /* ======================================================= Registrar entradas */
elseif ($v === 'entradas'):
    $pestanas_cat('entradas');
    $lista_p = farmacia_lista_productos(3, $ccat);
    $ultimas = filas("SELECT e.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM entradas_central e LEFT JOIN " . SQL_USUARIOS . " us ON us.id = e.id_usua WHERE e.catalogo = ? ORDER BY e.entrada_id DESC LIMIT 40", [$ccat]);
?>
<form method="post" class="tarjeta pila">
  <?= csrf_campo() ?><input type="hidden" name="accion" value="central_entrada"><input type="hidden" name="cat" value="<?= $ccat ?>">
  <h2><?= icono('subir') ?>Entrada de <?= e(mb_strtolower(CATALOGOS_FARMACIA[$ccat])) ?></h2>
  <div class="md-cuatro">
    <label class="campo"><span class="campo__etiqueta">Proveedor</span><input class="entrada" name="proveedor" maxlength="150" required></label>
    <label class="campo"><span class="campo__etiqueta">Factura o remisión</span><input class="entrada" name="factura" maxlength="60"></label>
    <label class="campo"><span class="campo__etiqueta">Fecha de factura</span><input class="entrada" type="date" name="fecha_factura" max="<?= date('Y-m-d') ?>"></label>
    <label class="campo"><span class="campo__etiqueta">Motivo</span><select class="entrada" name="motivo"><option>COMPRA</option><option>DONACIÓN</option><option>INVENTARIO INICIAL</option><option>AJUSTE INVENTARIO</option></select></label>
  </div>
  <div class="tabla-caja"><table class="tabla f-tabla-captura"><thead><tr><th scope="col">Producto</th><th scope="col" class="num">Cantidad</th><th scope="col">Lote</th><th scope="col">Caducidad</th><th scope="col" class="num">Costo unitario</th></tr></thead><tbody>
    <?php for ($i = 0; $i < 6; $i++): ?><tr><td><?= $selector("item[$i]", $lista_p, false) ?></td><td><input class="entrada" type="number" name="cantidad[<?= $i ?>]" min="1" step="1" aria-label="Cantidad"></td>
      <td><input class="entrada" name="lote[<?= $i ?>]" maxlength="60" aria-label="Lote"></td><td><input class="entrada" type="date" name="caducidad[<?= $i ?>]" min="<?= date('Y-m-d') ?>" aria-label="Caducidad"></td>
      <td><input class="entrada" type="number" name="costo[<?= $i ?>]" min="0" step="0.01" aria-label="Costo"></td></tr><?php endfor; ?>
  </tbody></table></div>
  <div class="en-linea en-linea--derecha"><button class="btn btn--primario"><?= icono('check') ?>Registrar entrada</button></div>
</form>
<section class="tarjeta pila"><h3>Últimas entradas</h3>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Producto</th><th scope="col" class="num">Cant.</th><th scope="col">Lote</th><th scope="col">Caducidad</th><th scope="col" class="num">Costo</th><th scope="col">Factura</th><th scope="col">Proveedor</th><th scope="col">Registró</th></tr></thead><tbody>
  <?php foreach ($ultimas as $x): ?><tr><td class="nowrap"><?= e(fecha_hora($x['entrada_added'])) ?></td><td><?= e(producto_txt($ccat, (int) $x['item_id'])) ?></td><td class="num"><?= (int) $x['entrada_qty'] ?></td><td><?= e($x['entrada_lote']) ?></td><td class="nowrap"><?= $caduca($x['entrada_expiry']) ?></td>
    <td class="num"><?= dinero($x['item_cost']) ?></td><td><?= e($x['factura']) ?><?= $x['fecha_factura'] ? '<br><small class="texto-tenue">' . e(date('d/m/Y', strtotime($x['fecha_factura']))) . '</small>' : '' ?></td><td><?= e($x['proveedor']) ?></td><td><?= e($x['quien']) ?></td></tr><?php endforeach; ?>
  <?php if (!$ultimas): ?><tr><td colspan="9" class="vacio">Sin entradas.</td></tr><?php endif; ?>
  </tbody></table></div></section>

<?php /* ======================================================= Existencias */
elseif ($v === 'existencias'):
    $pestanas_cat('existencias');
    $q = trim($_GET['q'] ?? '');
    $fil = $_GET['fil'] ?? '';
    $lista = central_existencias($ccat, $q, $fil);
?>
<section class="tarjeta pila">
  <form class="en-linea" method="get"><input type="hidden" name="f" value="central"><input type="hidden" name="v" value="existencias"><input type="hidden" name="cat" value="<?= $ccat ?>">
    <input class="entrada" type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre, código o marca…" aria-label="Buscar">
    <select class="entrada entrada--auto" name="fil" aria-label="Mostrar"><option value="">Todos</option><option value="con"<?= $fil === 'con' ? ' selected' : '' ?>>Con existencia</option><option value="bajos"<?= $fil === 'bajos' ? ' selected' : '' ?>>Agotados</option><option value="caducar"<?= $fil === 'caducar' ? ' selected' : '' ?>>Por caducar</option></select>
    <button class="btn">Buscar</button></form>
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Código</th><th scope="col">Producto</th><th scope="col" class="num">Existencia</th><th scope="col" class="num">Lotes</th><th scope="col">Caducidad próxima</th><th scope="col" class="num">Costo</th><th scope="col"></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $x): ?>
      <tr><td class="nowrap"><?= e($x['clave']) ?></td><td><b><?= e($x['nombre']) ?></b> <span class="texto-tenue"><?= e($x['presentacion']) ?></span><?= $x['controlado'] === 'SI' ? ' <span class="chip chip--peligro">Controlado</span>' : '' ?></td>
        <td class="num"><b><?= (int) $x['existencia'] ?></b><?= $x['existencia'] <= 0 ? ' <span class="chip chip--peligro">Agotado</span>' : '' ?></td><td class="num"><?= (int) $x['lotes'] ?></td>
        <td class="nowrap"><?= $caduca($x['caducidad']) ?></td><td class="num"><?= dinero($x['costo']) ?></td>
        <td class="nowrap"><?php if ($x['lotes']): ?><a class="btn btn--chico btn--suave" href="<?= e($aqui(['v' => 'lotes', 'cat' => $ccat, 'item' => $x['id']])) ?>">Lotes</a><?php endif; ?> <a class="btn btn--chico btn--suave" href="<?= e($aqui(['v' => 'kardex', 'cat' => $ccat, 'item' => $x['id']])) ?>">Kárdex</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="7" class="vacio">Sin productos.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>

<?php /* ======================================================= Lotes y kárdex de un producto */
elseif ($v === 'lotes' || $v === 'kardex'):
    $item = (int) ($_GET['item'] ?? 0);
    $p = farmacia_producto($ccat, $item);
    if (!$p) { echo '<div class="alerta alerta--peligro">Producto no encontrado.</div>'; return; }
?>
<section class="tarjeta pila">
  <div class="separado separado--envuelve"><div><h2><?= e($p['texto']) ?></h2><p class="texto-tenue"><?= e($p['clave']) ?> · <?= e(CATALOGOS_FARMACIA[$ccat]) ?> · Farmacia Central</p></div>
    <div class="en-linea"><span class="chip chip--grande">Existencia <?= farmacia_existencia($item, 3, $ccat) ?></span>
      <a class="btn btn--chico" href="<?= e($aqui(['v' => $v === 'lotes' ? 'kardex' : 'lotes', 'cat' => $ccat, 'item' => $item])) ?>"><?= $v === 'lotes' ? 'Kárdex' : 'Lotes' ?></a>
      <a class="btn btn--chico" href="<?= e($aqui(['v' => 'existencias', 'cat' => $ccat])) ?>"><?= icono('regresar') ?>Existencias</a></div></div>
  <?php if ($v === 'lotes'): $lotes = central_lotes($ccat, $item); ?>
    <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Lote</th><th scope="col">Caducidad</th><th scope="col" class="num">Existencia</th><th scope="col" class="num">Entradas</th><th scope="col" class="num">Salidas</th><th scope="col" class="num">Devoluciones</th></tr></thead><tbody>
    <?php foreach ($lotes as $l): ?><tr><td><b><?= e($l['stock_lote']) ?></b></td><td class="nowrap"><?= $caduca($l['stock_expiry']) ?></td><td class="num"><b><?= (int) $l['stock_qty'] ?></b></td><td class="num"><?= (int) $l['stock_entradas'] ?></td><td class="num"><?= (int) $l['stock_salidas'] ?></td><td class="num"><?= (int) $l['stock_devoluciones'] ?></td></tr><?php endforeach; ?>
    <?php if (!$lotes): ?><tr><td colspan="6" class="vacio">Sin lotes con existencia.</td></tr><?php endif; ?>
    </tbody></table></div>
  <?php else: $mov = central_kardex($ccat, $item); ?>
    <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Movimiento</th><th scope="col" class="num">Cantidad</th><th scope="col">Referencia</th><th scope="col">Registró</th></tr></thead><tbody>
    <?php foreach ($mov as $m): ?><tr><td class="nowrap"><?= e(fecha_hora($m['fecha'])) ?></td><td><?= e($m['tipo']) ?></td><td class="num <?= $m['cantidad'] > 0 ? 'texto-ok' : 'texto-peligro' ?>"><?= $m['cantidad'] > 0 ? '+' : '' ?><?= (int) $m['cantidad'] ?></td><td><small><?= e($m['referencia']) ?></small></td><td><?= e($m['quien']) ?></td></tr><?php endforeach; ?>
    <?php if (!$mov): ?><tr><td colspan="5" class="vacio">Sin movimientos.</td></tr><?php endif; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>

<?php /* ======================================================= Caducidades (las 3 farmacias) */
elseif ($v === 'caducidades'):
    $dias = in_array((int) ($_GET['dias'] ?? 90), [30, 60, 90, 180], true) ? (int) ($_GET['dias'] ?? 90) : 90;
    $grupos = ['Farmacia Central' => array_map(fn($l) => ['producto' => $l['producto'], 'lote' => $l['stock_lote'], 'caducidad' => $l['stock_expiry'], 'dias' => $l['dias'], 'cantidad' => $l['stock_qty'], 'nota' => 'Existencia del lote'], central_caducidades($dias))];
    foreach ([1, 2] as $k) $grupos[ALMACENES[$k]['nombre']] = array_map(fn($l) => ['producto' => $l['producto'], 'lote' => $l['lote'], 'caducidad' => $l['caducidad'], 'dias' => $l['dias'], 'cantidad' => $l['existencia'], 'nota' => 'Existencia del producto (entraron ' . $l['entro'] . ')'], farmacia_caducidades($k, $dias));
?>
<section class="tarjeta pila">
  <nav class="pestanas-chicas" aria-label="Plazo"><?php foreach ([30, 60, 90, 180] as $d): ?><a class="<?= $d === $dias ? 'activo' : '' ?>" href="<?= e($aqui(['dias' => $d])) ?>">Próximos <?= $d ?> días</a><?php endforeach; ?></nav>
  <?php foreach ($grupos as $nombre => $lista): ?>
    <h3><?= e($nombre) ?> <span class="chip"><?= count($lista) ?></span></h3>
    <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Producto</th><th scope="col">Lote</th><th scope="col">Caducidad</th><th scope="col" class="num">Cantidad</th><th scope="col"></th></tr></thead><tbody>
    <?php foreach ($lista as $l): ?><tr class="<?= $l['dias'] < 0 ? 'fila--peligro' : '' ?>"><td><?= e($l['producto']) ?></td><td><?= e($l['lote']) ?></td><td class="nowrap"><?= $caduca($l['caducidad']) ?></td><td class="num"><b><?= (int) $l['cantidad'] ?></b></td><td><small class="texto-tenue"><?= e($l['nota']) ?></small></td></tr><?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="5" class="vacio">Nada caduca en ese plazo.</td></tr><?php endif; ?>
    </tbody></table></div>
  <?php endforeach; ?>
  <p class="texto-tenue">Hospitalaria y Quirófano no guardan el lote en la existencia (tablas de SIMA): se muestran las entradas que caducan y la existencia actual del producto.</p>
</section>

<?php /* ======================================================= Devoluciones */
elseif ($v === 'devoluciones'):
    $pend = devoluciones_central("d.estatus = 'PENDIENTE'");
    $hechas = devoluciones_central("d.estatus <> 'PENDIENTE'", [], 30);
?>
<section class="tarjeta pila">
  <div class="separado"><h2>Por confirmar</h2><span class="chip"><?= count($pend) ?></span></div>
  <?php if (!$pend) echo $vacio('Sin devoluciones pendientes', 'Lo que devuelvan Hospitalaria o Quirófano aparecerá aquí para aceptarlo o rechazarlo.'); ?>
  <?php if ($pend): ?>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">De</th><th scope="col">Producto</th><th scope="col" class="num">Cant.</th><th scope="col">Lote · caducidad</th><th scope="col">Motivo</th><th scope="col"></th></tr></thead><tbody>
  <?php foreach ($pend as $d): ?><tr><td class="nowrap"><?= e(fecha_hora($d['fecha'])) ?></td><td><?= e(ALMACENES[$d['almacen']]['nombre']) ?><br><small class="texto-tenue"><?= e($d['quien']) ?></small></td><td><?= e($d['producto']) ?></td><td class="num"><b><?= (int) $d['cantidad'] ?></b></td>
    <td><?= e($d['lote'] ?: '—') ?><br><?= $caduca($d['caducidad']) ?></td><td><small><?= e($d['motivo']) ?></small></td>
    <td class="nowrap"><form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="accion" value="resolver_devolucion"><input type="hidden" name="id" value="<?= (int) $d['id_dev'] ?>"><input type="hidden" name="resultado" value="aceptar"><button class="btn btn--chico btn--primario"><?= icono('check') ?>Aceptar</button></form>
      <button type="button" class="btn btn--chico btn--suave" data-abrir-ventana="v-rechazar" data-valores="<?= e(json_encode(['id' => $d['id_dev'], '_txt' => $d['producto'] . ' · ' . $d['cantidad']])) ?>">Rechazar</button></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>
<section class="tarjeta pila"><h3>Resueltas</h3>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">De</th><th scope="col">Producto</th><th scope="col" class="num">Cant.</th><th scope="col">Resultado</th><th scope="col">Resolvió</th></tr></thead><tbody>
  <?php foreach ($hechas as $d): ?><tr><td class="nowrap"><?= e(fecha_hora($d['fecha'])) ?></td><td><?= e(ALMACENES[$d['almacen']]['nombre']) ?></td><td><?= e($d['producto']) ?></td><td class="num"><?= (int) $d['cantidad'] ?></td>
    <td><span class="chip <?= $d['estatus'] === 'ACEPTADA' ? 'chip--ok' : 'chip--peligro' ?>"><?= e(ucfirst(mb_strtolower($d['estatus']))) ?></span><?= $d['nota'] ? '<br><small>' . e($d['nota']) . '</small>' : '' ?></td><td><?= e($d['resolvio']) ?></td></tr><?php endforeach; ?>
  <?php if (!$hechas): ?><tr><td colspan="6" class="vacio">Sin devoluciones resueltas.</td></tr><?php endif; ?>
  </tbody></table></div></section>
<dialog class="ventana" id="v-rechazar"><form method="post" class="ventana__cuerpo"><?= csrf_campo() ?><input type="hidden" name="accion" value="resolver_devolucion"><input type="hidden" name="id"><input type="hidden" name="resultado" value="rechazar">
  <h2>Rechazar devolución</h2><p class="texto-tenue" data-mostrar="_txt"></p>
  <label class="campo"><span class="campo__etiqueta">Por qué se rechaza</span><input class="entrada" name="nota" required minlength="5" placeholder="Empaque abierto, no corresponde el lote…"></label>
  <p class="texto-tenue">El producto regresa al inventario de la farmacia que lo devolvió.</p>
  <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Regresar</button><button class="btn btn--peligro">Rechazar</button></div></form></dialog>

<?php /* ======================================================= Compras */
elseif ($v === 'compras'):
    $lista = central_compras();
    $total = array_sum(array_map(fn($x) => $x['comprar'] * (float) $x['costo'], $lista));
?>
<section class="tarjeta pila">
  <div class="separado separado--envuelve"><h2>Qué reabastecer</h2><div class="en-linea"><span class="chip"><?= count($lista) ?> productos · <?= dinero($total) ?> aprox. a costo</span><button class="btn btn--chico no-imprimir" onclick="window.print()"><?= icono('imprimir') ?>Imprimir</button></div></div>
  <p class="texto-tenue">Se calcula con lo que piden las farmacias y lo que les falta para llegar a su máximo (cuando están en mínimo o reorden), menos lo que ya hay en la Central.</p>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Producto</th><th scope="col">Para</th><th scope="col" class="num">En farmacia</th><th scope="col" class="num">Mín. / Máx.</th><th scope="col" class="num">Pedido</th><th scope="col" class="num">En la Central</th><th scope="col" class="num">Comprar</th><th scope="col" class="num">Costo aprox.</th><th scope="col">Motivo</th></tr></thead><tbody>
  <?php foreach ($lista as $x): ?><tr><td><b><?= e($x['producto']) ?></b><br><small class="texto-tenue"><?= e($x['clave']) ?></small></td><td><?= e(str_replace('Farmacia ', '', ALMACENES[$x['almacen']]['nombre'])) ?></td>
    <td class="num"><?= (int) $x['en_farmacia'] ?></td><td class="num"><?= (int) $x['minimo'] ?> / <?= (int) $x['maximo'] ?></td><td class="num"><?= (int) $x['pedido'] ?></td><td class="num"><?= (int) $x['en_central'] ?></td>
    <td class="num"><b><?= (int) $x['comprar'] ?></b></td><td class="num"><?= dinero($x['comprar'] * (float) $x['costo']) ?></td><td><small><?= e($x['motivo']) ?></small></td></tr><?php endforeach; ?>
  <?php if (!$lista): ?><tr><td colspan="9" class="vacio">Todo está abastecido.</td></tr><?php endif; ?>
  </tbody></table></div>
  <p class="texto-tenue no-imprimir">Para que un producto entre en el cálculo necesita mínimo y máximo en el catálogo. Lo comprado se registra en "Registrar entradas".</p>
</section>

<?php /* ======================================================= Salidas y ajustes */
elseif ($v === 'salidas'):
    $pestanas_cat('salidas');
    $lista_p = farmacia_lista_productos(3, $ccat);
    $ultimas = filas("SELECT h.*, s.stock_lote, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM salidas_central h LEFT JOIN stock_central s ON s.stock_id = h.stock_id
                       LEFT JOIN " . SQL_USUARIOS . " us ON us.id = h.id_usua WHERE h.catalogo = ? ORDER BY h.id_salida DESC LIMIT 60", [$ccat]);
?>
<div class="fila">
  <section class="tarjeta ancho pila">
    <h2>Movimientos de salida</h2>
    <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Producto</th><th scope="col">Lote</th><th scope="col" class="num">Cantidad</th><th scope="col">Tipo</th><th scope="col">Referencia</th><th scope="col">Registró</th></tr></thead><tbody>
    <?php foreach ($ultimas as $x): ?><tr><td class="nowrap"><?= e(fecha_hora($x['fecha'])) ?></td><td><?= e(producto_txt($ccat, (int) $x['item_id'])) ?></td><td><?= e($x['stock_lote']) ?></td><td class="num<?= $x['cantidad'] < 0 ? ' texto-ok' : '' ?>"><?= $x['cantidad'] < 0 ? '+' . -$x['cantidad'] : (int) $x['cantidad'] ?></td>
      <td><?= e($x['cantidad'] < 0 ? 'DEVOLUCIÓN' : $x['tipo_salida']) ?></td><td><small><?= e($x['referencia']) ?></small></td><td><?= e($x['quien']) ?></td></tr><?php endforeach; ?>
    <?php if (!$ultimas): ?><tr><td colspan="7" class="vacio">Sin movimientos.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
  <aside class="lateral"><form method="post" class="tarjeta pila">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="salida"><input type="hidden" name="cat" value="<?= $ccat ?>">
    <h3><?= icono('bajar') ?>Salida o ajuste</h3>
    <label class="campo"><span class="campo__etiqueta">Producto</span><?= $selector('item', $lista_p, true, true) ?></label>
    <label class="campo"><span class="campo__etiqueta">Tipo</span><select class="entrada" name="tipo"><?php foreach (MOTIVOS_AJUSTE as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label class="campo"><span class="campo__etiqueta">Cantidad</span><input class="entrada" type="number" name="cantidad" min="1" step="1" required></label>
    <label class="campo"><span class="campo__etiqueta">Detalle</span><input class="entrada" name="nota" required minlength="3" maxlength="200" placeholder="Lote, motivo, conteo…"></label>
    <p class="texto-tenue">Sale primero del lote que caduca antes.</p>
    <button class="btn btn--primario"><?= icono('check') ?>Registrar salida</button>
  </form></aside>
</div>
<?php endif;
