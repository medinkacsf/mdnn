<?php
// Salidas de Hospitalaria o Quirófano (historial_salidas) y ajustes de inventario.
$desde = $_GET['desde'] ?? date('Y-m-d', strtotime('-7 days'));
$hasta = $_GET['hasta'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) $desde = date('Y-m-d', strtotime('-7 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) $hasta = date('Y-m-d');
$tipo = $_GET['tipo'] ?? '';
$q = trim($_GET['q'] ?? '');
$tipos = ['PACIENTE' => 'A pacientes', 'VENTA' => 'Ventas', 'DEVOLUCION A CENTRAL' => 'Devoluciones a la Central', 'MERMA' => 'Merma', 'CADUCADO' => 'Caducado', 'AJUSTE' => 'Ajustes', 'DEVOLUCION' => 'Regresos al inventario'];
if ($alm === 2) unset($tipos['VENTA']);
$lista = farmacia_salidas($alm, $desde, $hasta, isset($tipos[$tipo]) ? $tipo : '', $q);
$lista_p = farmacia_lista_productos($alm);
$suma = array_sum(array_map(fn($x) => max(0, (int) $x['cantidad']), $lista));
?>
<div class="fila">
  <section class="tarjeta ancho pila">
    <form class="en-linea en-linea--envuelve" method="get"><input type="hidden" name="f" value="<?= e($A['clave']) ?>"><input type="hidden" name="v" value="salidas">
      <label class="campo"><span class="campo__etiqueta">Desde</span><input class="entrada" type="date" name="desde" value="<?= e($desde) ?>"></label>
      <label class="campo"><span class="campo__etiqueta">Hasta</span><input class="entrada" type="date" name="hasta" value="<?= e($hasta) ?>"></label>
      <label class="campo"><span class="campo__etiqueta">Tipo</span><select class="entrada" name="tipo"><option value="">Todas</option><?php foreach ($tipos as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === $tipo ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
      <label class="campo campo--ancho"><span class="campo__etiqueta">Buscar</span><input class="entrada" type="search" name="q" value="<?= e($q) ?>" placeholder="Producto, atención, cargo…"></label>
      <button class="btn">Buscar</button></form>
    <div class="separado"><h3>Movimientos de salida</h3><span class="chip"><?= count($lista) ?> · <?= $suma ?> piezas</span></div>
    <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Producto</th><th scope="col" class="num">Cantidad</th><th scope="col">Tipo</th><th scope="col">Referencia</th><th scope="col">Registró</th></tr></thead><tbody>
    <?php foreach ($lista as $x): ?><tr><td class="nowrap"><?= e(fecha_hora($x['fecha'])) ?></td><td><?= e($x['producto']) ?></td><td class="num<?= $x['cantidad'] < 0 ? ' texto-ok' : '' ?>"><?= $x['cantidad'] < 0 ? '+' . -$x['cantidad'] : (int) $x['cantidad'] ?></td>
      <td><?= e($x['tipo']) ?></td><td><small><?= e($x['referencia']) ?></small></td><td><?= e($x['quien']) ?></td></tr><?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="6" class="vacio">Sin movimientos en esas fechas.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
  <?php if (puede('farmacia.inventario')): ?>
  <aside class="lateral pila">
    <form method="post" class="tarjeta pila">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="salida">
      <h3><?= icono('bajar') ?>Salida o ajuste</h3>
      <label class="campo"><span class="campo__etiqueta">Producto</span><?= $selector('item', $lista_p, true, true) ?></label>
      <label class="campo"><span class="campo__etiqueta">Tipo</span><select class="entrada" name="tipo"><?php foreach (MOTIVOS_AJUSTE as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t) ?></option><?php endforeach; ?></select></label>
      <label class="campo"><span class="campo__etiqueta">Cantidad</span><input class="entrada" type="number" name="cantidad" min="1" step="1" required></label>
      <label class="campo"><span class="campo__etiqueta">Detalle</span><input class="entrada" name="nota" required minlength="3" maxlength="200" placeholder="Lote, motivo, conteo…"></label>
      <button class="btn btn--primario"><?= icono('check') ?>Registrar salida</button>
    </form>
    <form method="post" class="tarjeta pila">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="entrada_ajuste">
      <h3><?= icono('subir') ?>Entrada por ajuste</h3>
      <p class="texto-tenue">Para el inventario inicial o un sobrante del conteo. Lo comprado entra por la Farmacia Central.</p>
      <label class="campo"><span class="campo__etiqueta">Producto</span><?= $selector('item', $lista_p, false, true) ?></label>
      <label class="campo"><span class="campo__etiqueta">Motivo</span><select class="entrada" name="motivo"><?php foreach (MOTIVOS_ENTRADA_AJUSTE as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t) ?></option><?php endforeach; ?></select></label>
      <div class="md-dos"><label class="campo"><span class="campo__etiqueta">Cantidad</span><input class="entrada" type="number" name="cantidad" min="1" step="1" required></label>
        <label class="campo"><span class="campo__etiqueta">Lote</span><input class="entrada" name="lote" maxlength="60" required></label></div>
      <div class="md-dos"><label class="campo"><span class="campo__etiqueta">Caducidad</span><input class="entrada" type="date" name="caducidad" min="<?= date('Y-m-d') ?>"></label>
        <label class="campo"><span class="campo__etiqueta">Costo unitario</span><input class="entrada" type="number" name="costo" min="0" step="0.01"></label></div>
      <button class="btn"><?= icono('subir') ?>Registrar entrada</button>
    </form>
  </aside>
  <?php endif; ?>
</div>
