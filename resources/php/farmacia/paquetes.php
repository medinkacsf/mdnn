<?php
// Paquetes (Hospitalaria: paquetes_farmacia · Quirófano: paquetes_ceye, como SIMA).
$paquetes = paquetes_lista($alm);
$lista_p = farmacia_lista_productos($alm);
$editar = isset($_GET['editar']) ? ($paquetes[$_GET['editar']] ?? null) : null;
$nuevo = isset($_GET['nuevo']) || $editar;
?>
<div class="fila">
  <section class="tarjeta ancho pila">
    <div class="separado"><h2><?= $alm === 2 ? 'Paquetes de cirugía' : 'Paquetes' ?></h2><a class="btn btn--chico btn--primario" href="<?= e($aqui(['nuevo' => 1])) ?>"><?= icono('mas') ?>Nuevo paquete</a></div>
    <?php if (!$paquetes) echo $vacio('Sin paquetes', 'Un paquete junta varios productos para cargarlos de una vez (por ejemplo, un kit de parto o de cesárea).', 'maletin'); ?>
    <div class="f-paquetes">
    <?php foreach ($paquetes as $k): ?>
      <article class="f-paquete">
        <div class="separado"><div><b><?= e($k['nombre']) ?></b><br><small class="texto-tenue"><?= count($k['lineas']) ?> productos · <?= dinero($k['precio']) ?> antes de IVA</small></div>
          <span class="chip <?= $k['alcanza'] < 1 ? 'chip--peligro' : ($k['alcanza'] < 3 ? 'chip--aviso' : 'chip--ok') ?>">Alcanza para <?= (int) $k['alcanza'] ?></span></div>
        <ul><?php foreach ($k['lineas'] as $l): ?><li><?= (int) $l['cantidad'] ?> × <?= e($l['producto']) ?> <small class="<?= $l['existencia'] < $l['cantidad'] ? 'texto-peligro' : 'texto-tenue' ?>">(hay <?= (int) $l['existencia'] ?>)</small></li><?php endforeach; ?></ul>
        <div class="en-linea"><a class="btn btn--chico" href="<?= e($aqui(['editar' => $k['nombre']])) ?>"><?= icono('lapiz') ?>Editar</a>
          <form method="post" onsubmit="return confirm('¿Eliminar el paquete <?= e($k['nombre']) ?>?')"><?= csrf_campo() ?><input type="hidden" name="accion" value="paquete_borrar"><input type="hidden" name="nombre" value="<?= e($k['nombre']) ?>"><button class="btn btn--chico btn--suave">Eliminar</button></form></div>
      </article>
    <?php endforeach; ?>
    </div>
  </section>
  <?php if ($nuevo): $ren = $editar ? array_map(fn($l) => [$l['item_id'], $l['cantidad']], $editar['lineas']) : []; while (count($ren) < max(6, count($ren) + 2)) $ren[] = [0, 1]; ?>
  <aside class="lateral"><form method="post" class="tarjeta pila">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="paquete_guardar"><input type="hidden" name="anterior" value="<?= e($editar['nombre'] ?? '') ?>">
    <h3><?= icono('maletin') ?><?= $editar ? 'Editar paquete' : 'Nuevo paquete' ?></h3>
    <label class="campo"><span class="campo__etiqueta">Nombre</span><input class="entrada" name="nombre" value="<?= e($editar['nombre'] ?? '') ?>" maxlength="50" required></label>
    <?php foreach ($ren as $i => [$id, $n]): ?>
      <div class="f-renglon"><select class="entrada" name="item[<?= $i ?>]"><option value="">Producto…</option><?php foreach ($lista_p as $p): ?><option value="<?= (int) $p['id'] ?>"<?= (int) $p['id'] === (int) $id ? ' selected' : '' ?>><?= e($p['nombre']) ?></option><?php endforeach; ?></select>
        <input class="entrada" type="number" name="cantidad[<?= $i ?>]" min="1" step="1" value="<?= (int) $n ?>" aria-label="Cantidad"></div>
    <?php endforeach; ?>
    <div class="en-linea en-linea--derecha"><a class="btn" href="<?= e($aqui()) ?>">Cancelar</a><button class="btn btn--primario"><?= icono('check') ?>Guardar</button></div>
  </form></aside>
  <?php endif; ?>
</div>
