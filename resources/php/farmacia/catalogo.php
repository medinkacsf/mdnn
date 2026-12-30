<?php
// Hospitalaria y Quirófano › Catálogo: precios y existencia en las 3 farmacias (solo consulta).
$q = trim($_GET['q'] ?? '');
$lista = farmacia_catalogo_consulta($cat, $q);
$pr = TIPOS_PRECIO;
?>
<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <form class="en-linea" method="get"><input type="hidden" name="f" value="<?= e($A['clave']) ?>"><input type="hidden" name="v" value="catalogo">
      <input class="entrada" type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre, código o marca…" aria-label="Buscar"><button class="btn">Buscar</button></form>
    <?php if (puede('farmacia.inventario')): ?><a class="btn btn--chico" href="<?= e(url('farmacia/catalogo' . ($cat === 'C' ? '/materiales' : ''))) ?>"><?= icono('lapiz') ?>Editar catálogo</a><?php endif; ?>
  </div>
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Código</th><th scope="col">Producto</th><?php foreach ($pr as $t): ?><th scope="col" class="num"><?= e($t) ?></th><?php endforeach; ?><th scope="col" class="num">Central</th><th scope="col" class="num"><?= $cat === 'C' ? 'Quirófano' : 'Hospitalaria' ?></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $x): ?><tr><td class="nowrap"><?= e($x['clave']) ?></td><td><b><?= e($x['nombre']) ?></b> <span class="texto-tenue"><?= e($x['concentracion']) ?></span><?= $x['controlado'] ? ' <span class="chip chip--peligro">Controlado</span>' : '' ?></td>
      <?php foreach (array_keys($pr) as $i): ?><td class="num"><?= dinero($x['precio_' . $i]) ?></td><?php endforeach; ?>
      <td class="num"><?= (int) $x['en_central'] ?></td><td class="num"><b><?= (int) $x['en_farmacia'] ?></b></td></tr><?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="8" class="vacio">Sin productos.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <p class="texto-tenue">Precios antes de IVA. Cada aseguradora usa uno de los 4 precios.</p>
</section>
