<?php
// Farmacia Hospitalaria › Surtir medicamentos: lo que pidió enfermería para cada paciente (cart_almacen).
$pedidos = farmacia_pedidos();
$por_paciente = [];
foreach ($pedidos as $p) $por_paciente[$p['atencion_id']][] = $p;
?>
<section class="tarjeta pila">
  <div class="separado"><h2>Vales por surtir</h2><span class="chip"><?= count($por_paciente) ?> paciente<?= count($por_paciente) === 1 ? '' : 's' ?></span></div>
  <?php if (!$pedidos) echo $vacio('Sin vales pendientes', 'Cuando enfermería pida medicamentos o materiales para un paciente aparecerán aquí.'); ?>
  <?php foreach ($por_paciente as $aid => $lista): $c = $lista[0]; ?>
    <form method="post" class="f-pedido">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="surtir_pedido">
      <div class="separado separado--envuelve">
        <div><b><?= e(mb_strtoupper($c['paciente'])) ?></b> <span class="texto-tenue">· Exp. <?= e($c['expediente']) ?> · Cama <?= e($c['cama'] ?: '—') ?></span>
          <?php if ($c['alergias']): ?> <span class="chip chip--peligro">Alergias: <?= e($c['alergias']) ?></span><?php endif; ?></div>
        <button class="btn btn--primario btn--chico"><?= icono('check') ?>Surtir lo marcado</button>
      </div>
      <div class="tabla-caja"><table class="tabla">
        <thead><tr><th scope="col"></th><th scope="col">Medicamento / material</th><th scope="col" class="num">Pide</th><th scope="col" class="num">Existencia</th><th scope="col">Pidió</th><th scope="col">Hora</th><th scope="col"></th></tr></thead>
        <tbody>
        <?php foreach ($lista as $p): $hay = farmacia_existencia((int) $p['item_id'], 1); ?>
          <tr>
            <td><input type="checkbox" name="pedidos[]" value="<?= (int) $p['id'] ?>"<?= $hay >= $p['falta'] ? ' checked' : ' disabled' ?> aria-label="Surtir <?= e($p['medicam_mat']) ?>"></td>
            <td><b><?= e($p['medicam_mat']) ?></b><?= $p['controlado'] === 'SI' ? ' <span class="chip chip--peligro">Controlado · pide receta</span>' : '' ?><?= trim((string) $p['otro']) !== '' ? '<br><small class="texto-tenue">' . e($p['otro']) . '</small>' : '' ?></td>
            <td class="num"><b><?= (int) $p['falta'] ?></b></td>
            <td class="num<?= $hay < $p['falta'] ? ' texto-peligro negritas' : '' ?>"><?= $hay ?><?= $hay < $p['falta'] ? ' <small>· pídelo a la Central</small>' : '' ?></td>
            <td><?= e($p['pidio']) ?></td><td class="nowrap"><?= e(date('d/m H:i', strtotime($p['cart_fecha']))) ?></td>
            <td><button type="button" class="btn btn--chico btn--suave" data-abrir-ventana="v-cancelar-pedido" data-valores="<?= e(json_encode(['id' => $p['id'], '_txt' => $p['medicam_mat']])) ?>" aria-label="Quitar del vale">✕</button></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </form>
  <?php endforeach; ?>
</section>
<dialog class="ventana" id="v-cancelar-pedido"><form method="post" class="ventana__cuerpo"><?= csrf_campo() ?><input type="hidden" name="accion" value="cancelar_pedido"><input type="hidden" name="id">
  <h2>Quitar del vale</h2><p class="texto-tenue" data-mostrar="_txt"></p>
  <label class="campo"><span class="campo__etiqueta">Motivo</span><input class="entrada" name="motivo" required minlength="5" placeholder="Sin existencia, duplicado, se suspendió…"></label>
  <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Regresar</button><button class="btn btn--peligro">Quitar</button></div></form></dialog>
