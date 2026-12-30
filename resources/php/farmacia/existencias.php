<?php
// Existencias (Hospitalaria / Quirófano) y kárdex de un producto.
if ($v === 'kardex'):
    $item = (int) ($_GET['item'] ?? 0);
    $p = farmacia_producto($cat, $item);
    if (!$p) { echo '<div class="alerta alerta--peligro">Producto no encontrado.</div>'; return; }
    $mov = farmacia_kardex($item, $alm);
?>
<section class="tarjeta pila">
  <div class="separado separado--envuelve"><div><h2><?= e($p['texto']) ?></h2><p class="texto-tenue"><?= e($p['clave']) ?> · <?= e($A['nombre']) ?></p></div>
    <div class="en-linea"><span class="chip chip--grande">Existencia <?= farmacia_existencia($item, $alm) ?></span><a class="btn btn--chico" href="<?= e($aqui(['v' => 'existencias'])) ?>"><?= icono('regresar') ?>Existencias</a></div></div>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Movimiento</th><th scope="col" class="num">Cantidad</th><th scope="col">Referencia</th><th scope="col">Registró</th></tr></thead><tbody>
  <?php foreach ($mov as $m): ?><tr><td class="nowrap"><?= e(fecha_hora($m['fecha'])) ?></td><td><?= e($m['tipo']) ?></td><td class="num <?= $m['cantidad'] > 0 ? 'texto-ok' : 'texto-peligro' ?>"><?= $m['cantidad'] > 0 ? '+' : '' ?><?= (int) $m['cantidad'] ?></td><td><small><?= e($m['referencia']) ?></small></td><td><?= e($m['quien']) ?></td></tr><?php endforeach; ?>
  <?php if (!$mov): ?><tr><td colspan="5" class="vacio">Sin movimientos.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<?php return; endif;

$q = trim($_GET['q'] ?? '');
$fil = $_GET['fil'] ?? '';
$lista = farmacia_existencias($alm, $q, $fil);
?>
<section class="tarjeta pila">
  <form class="en-linea" method="get"><input type="hidden" name="f" value="<?= e($A['clave']) ?>"><input type="hidden" name="v" value="existencias">
    <input class="entrada" type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre, código o marca…" aria-label="Buscar">
    <select class="entrada entrada--auto" name="fil" aria-label="Mostrar"><option value="">Todos</option><option value="bajos"<?= $fil === 'bajos' ? ' selected' : '' ?>>En mínimo, reorden o agotados</option><option value="caducar"<?= $fil === 'caducar' ? ' selected' : '' ?>>Por caducar</option></select>
    <button class="btn">Buscar</button></form>
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Código</th><th scope="col">Producto</th><th scope="col">Surte</th><th scope="col" class="num">Existencia</th><th scope="col" class="num">Mín.</th><?php if ($alm === 1): ?><th scope="col" class="num">Reorden</th><?php endif; ?><th scope="col" class="num">Máx.</th><th scope="col">Caducidad próxima</th><th scope="col" class="num">Precio</th><th scope="col"></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $x): $chip = ['agotado' => ['Agotado', 'chip--peligro'], 'minimo' => ['En mínimo', 'chip--peligro'], 'reorden' => ['Reordenar', 'chip--aviso']][$x['alerta']] ?? null; ?>
      <tr><td class="nowrap"><?= e($x['clave']) ?></td><td><b><?= e($x['nombre']) ?></b> <span class="texto-tenue"><?= e($x['presentacion']) ?></span><?= $x['controlado'] === 'SI' ? ' <span class="chip chip--peligro">Controlado</span>' : '' ?></td>
        <td><?= e($x['surte']) ?></td><td class="num"><b><?= (int) $x['existencia'] ?></b> <?= $chip ? '<span class="chip ' . $chip[1] . '">' . $chip[0] . '</span>' : '' ?></td>
        <td class="num"><?= (int) $x['minimo'] ?></td><?php if ($alm === 1): ?><td class="num"><?= (int) $x['reorden'] ?></td><?php endif; ?><td class="num"><?= (int) $x['maximo'] ?></td>
        <td class="nowrap"><?= $caduca($x['caducidad']) ?></td>
        <td class="num"><?= dinero($x['precio']) ?></td>
        <td><a class="btn btn--chico btn--suave" href="<?= e($aqui(['v' => 'kardex', 'item' => $x['id']])) ?>">Kárdex</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="10" class="vacio">Sin productos.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <p class="texto-tenue">La caducidad próxima sale de las entradas registradas (SIMA no guarda el lote en la existencia). Los mínimos y máximos se cambian en el catálogo.</p>
</section>
