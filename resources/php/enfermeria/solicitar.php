<?php
// Enfermería › Solicitar a farmacia: pedido de medicamentos y materiales para el paciente (cart_almacen de SIMA).
// Farmacia lo surte en Farmacia › Pedidos de enfermería y se carga a la cuenta.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    requiere_permiso('enfermeria.solicitar');
    try {
        if (($_POST['accion'] ?? '') === 'pedir') {
            $n = 0;
            foreach ((array) ($_POST['item'] ?? []) as $i => $item) {
                if (!(int) $item) continue;
                farmacia_pedir($p, (int) $item, (int) ($_POST['cantidad'][$i] ?? 0), trim($_POST['nota'] ?? ''));
                $n++;
            }
            if (!$n) throw new RuntimeException('Elige al menos un medicamento o material.');
            avisar('ok', "Pedido enviado a farmacia ($n renglón" . ($n > 1 ? 'es' : '') . ').');
        } elseif (($_POST['accion'] ?? '') === 'cancelar') {
            $c = fila('SELECT * FROM cart_almacen WHERE id = ? AND paciente = ? AND cart_surtido = 0', [(int) $_POST['id'], $a]);
            if (!$c) throw new RuntimeException('Ese pedido ya se surtió o no existe.');
            q("UPDATE cart_almacen SET tipo = 'CANCELADO', otro = 'CANCELADO POR ENFERMERÍA' WHERE id = ?", [$c['id']]);
            auditar('farmacia.pedido_cancelar', 'cart_almacen', (int) $c['id'], ['registro' => $c['medicam_mat']]);
            avisar('ok', 'Pedido cancelado.');
        }
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta());
}

$hoja = ordenes_de($a, 1)[0] ?? null;
$productos = filas("SELECT i.item_id AS id, TRIM(CONCAT(i.item_name, ' ', i.item_grams)) AS nombre, i.grupo, IFNULL((SELECT SUM(s.stock_qty) FROM stock s WHERE s.item_id = i.item_id), 0) AS existencia
                      FROM item i WHERE i.activo = 'SI' ORDER BY i.grupo, i.item_name");
$pedidos = filas("SELECT c.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM cart_almacen c LEFT JOIN " . SQL_USUARIOS . " us ON us.id = c.id_usua
                   WHERE c.paciente = ? ORDER BY c.cart_fecha DESC, c.id DESC LIMIT 40", [$a]);
$puede = puede('enfermeria.solicitar') && $p['estado'] === 'activa';

enfermeria_inicio($p, $s);
enf_cabeza('Solicitar a farmacia', 'Medicamentos y materiales para el paciente. Farmacia los surte y se cargan a su cuenta.');
?>
<div class="fila">
  <section class="tarjeta ancho">
    <h2>Pedidos del paciente</h2>
    <div class="tabla-caja"><table class="tabla">
      <thead><tr><th scope="col">Fecha</th><th scope="col">Medicamento / material</th><th scope="col" class="num">Pedido</th><th scope="col" class="num">Surtido</th><th scope="col">Estado</th><th scope="col">Pidió</th><th scope="col"></th></tr></thead>
      <tbody>
      <?php foreach ($pedidos as $c): $cancel = $c['tipo'] === 'CANCELADO'; $listo = $c['cart_surtido'] >= $c['cart_qty']; ?>
        <tr<?= $cancel ? ' class="fila--inactiva"' : '' ?>><td class="nowrap"><?= e(date('d/m H:i', strtotime($c['cart_fecha']))) ?></td><td><?= e($c['medicam_mat']) ?><?= $cancel && $c['otro'] ? '<br><small class="texto-tenue">' . e($c['otro']) . '</small>' : '' ?></td>
          <td class="num"><?= (int) $c['cart_qty'] ?></td><td class="num"><?= (int) $c['cart_surtido'] ?></td>
          <td><span class="chip <?= $cancel ? 'chip--peligro' : ($listo ? 'chip--ok' : 'chip--aviso') ?>"><?= $cancel ? 'Cancelado' : ($listo ? 'Surtido' : ($c['cart_surtido'] ? 'Parcial' : 'Pendiente')) ?></span></td>
          <td><?= e($c['quien']) ?></td>
          <td><?php if ($puede && !$cancel && !$c['cart_surtido']): ?><form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="cancelar"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn--chico btn--suave" onclick="return confirm('¿Cancelar el pedido?')">Cancelar</button></form><?php endif; ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$pedidos): ?><tr><td colspan="7" class="vacio">Aún no hay pedidos.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
  <?php if ($puede): ?>
  <aside class="lateral"><form method="post" class="tarjeta pila enf-form">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="pedir">
    <h3 class="enf-form__titulo"><?= icono('farmacia') ?>Nuevo pedido</h3>
    <?php if ($hoja && orden_medicamentos($hoja)): ?><p class="texto-tenue"><b>Indicado:</b> <?= e(implode(' · ', orden_medicamentos($hoja))) ?></p><?php endif; ?>
    <?php for ($i = 0; $i < 4; $i++): ?>
      <div class="f-renglon">
        <select class="entrada" name="item[<?= $i ?>]" aria-label="Medicamento o material"><option value="">Elige…</option>
          <?php foreach ($productos as $x): ?><option value="<?= (int) $x['id'] ?>"><?= e($x['nombre']) ?> · hay <?= (int) $x['existencia'] ?></option><?php endforeach; ?></select>
        <input class="entrada" type="number" name="cantidad[<?= $i ?>]" min="1" step="1" value="1" aria-label="Cantidad">
      </div>
    <?php endfor; ?>
    <label class="campo"><span class="campo__etiqueta">Nota para farmacia</span><input class="entrada" name="nota" maxlength="200"></label>
    <button class="btn btn--primario"><?= icono('check') ?>Enviar pedido</button>
  </form></aside>
  <?php endif; ?>
</div>
<?php enfermeria_fin();
