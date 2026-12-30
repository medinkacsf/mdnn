<?php
// Hospitalaria y Quirófano: registrar lo surtido a un paciente (o un paquete), confirmar devoluciones y estado de cuenta.
$activos = farmacia_pacientes_activos();
$a = (int) ($_GET['a'] ?? 0);
$pac = $a ? (current(array_filter($activos, fn($x) => (int) $x['id'] === $a)) ?: null) : null;
if (!$pac && $a && $v === 'estado') {   // el estado de cuenta también se consulta de cuentas ya cerradas
    $pac = fila("SELECT at.id, CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')) AS paciente, p.expediente, p.alergias, NULL AS cama, at.tipo
                   FROM " . T_ATENCIONES . " at JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id WHERE at.id = ?", [$a]) ?: null;
}
$es_quirofano = $alm === 2;
?>
<section class="tarjeta pila no-imprimir">
  <form method="get" class="en-linea"><input type="hidden" name="f" value="<?= e($A['clave']) ?>"><input type="hidden" name="v" value="<?= e($v) ?>">
    <label class="campo campo--ancho"><span class="campo__etiqueta">Paciente con cuenta abierta</span>
      <select class="entrada" name="a" onchange="this.form.submit()"><option value="">Elige…</option>
        <?php foreach ($activos as $x): ?><option value="<?= (int) $x['id'] ?>"<?= (int) $x['id'] === $a ? ' selected' : '' ?>><?= e(mb_strtoupper($x['paciente'])) ?> · Exp. <?= e($x['expediente']) ?><?= $x['cama'] ? ' · Cama ' . e($x['cama']) : '' ?></option><?php endforeach; ?>
      </select></label></form>
  <?php if (!$activos) echo $vacio('Sin pacientes con cuenta abierta', 'Los pacientes aparecen aquí cuando Administrativo abre su cuenta.', 'cama'); ?>
</section>

<?php if ($pac && in_array($v, ['registrar', 'materiales'], true)):
    $lista_p = farmacia_lista_productos($alm);
    $hoja = $es_quirofano ? null : (ordenes_de($a, 1)[0] ?? null);
    $paquetes = paquetes_lista($alm);
    $cargos = cargos_farmacia_paciente($a, $alm);
?>
<div class="fila">
  <section class="tarjeta ancho pila">
    <div class="separado separado--envuelve"><h2><?= e(mb_strtoupper($pac['paciente'])) ?></h2><span class="texto-tenue">Exp. <?= e($pac['expediente']) ?><?= $pac['cama'] ? ' · Cama ' . e($pac['cama']) : '' ?></span></div>
    <?php if ($pac['alergias']): ?><div class="alerta alerta--peligro"><b>Alergias:</b> <?= e($pac['alergias']) ?></div><?php endif; ?>
    <?php if ($hoja && orden_medicamentos($hoja)): ?><div class="alerta alerta--info"><b>Indicado por el médico (<?= e(date('d/m H:i', strtotime($hoja['momento']))) ?>):</b> <?= e(implode(' · ', orden_medicamentos($hoja))) ?></div><?php endif; ?>
    <form method="post" class="pila">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="surtir"><input type="hidden" name="atencion_id" value="<?= $a ?>">
      <?php for ($i = 0; $i < 6; $i++): ?>
        <div class="f-renglon"><?= $selector("item[$i]", $lista_p) ?><input class="entrada" type="number" name="cantidad[<?= $i ?>]" min="1" step="1" value="1" aria-label="Cantidad"></div>
      <?php endfor; ?>
      <p class="texto-tenue">Se descuenta de <?= e($A['nombre']) ?> y se carga a la cuenta con el precio de su aseguradora<?= $es_quirofano ? ' (material de CEYE)' : '' ?>.</p>
      <div class="en-linea en-linea--derecha"><button class="btn btn--primario"><?= icono('check') ?>Cargar a la cuenta</button></div>
    </form>
    <h3>Lo cargado por <?= e($A['nombre']) ?></h3>
    <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Producto</th><th scope="col" class="num">Cant.</th><th scope="col" class="num">Importe</th></tr></thead><tbody>
      <?php foreach ($cargos as $c): ?><tr><td class="nowrap"><?= e(fecha_hora($c['creado_en'])) ?></td><td><?= e($c['descripcion']) ?></td><td class="num"><?= (int) $c['cantidad'] ?></td><td class="num"><?= dinero($c['total']) ?></td></tr><?php endforeach; ?>
      <?php if (!$cargos): ?><tr><td colspan="4" class="vacio">Todavía no tiene cargos de esta farmacia.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
  <aside class="lateral"><section class="tarjeta pila">
    <h3><?= icono('maletin') ?>Agregar un paquete</h3>
    <?php if (!$paquetes): ?><p class="vacio">No hay paquetes. Créalos en "<?= e($secciones['paquetes'][0] ?? 'Paquetes') ?>".</p><?php else: ?>
    <form method="post" class="pila"><?= csrf_campo() ?><input type="hidden" name="accion" value="paquete_cargar"><input type="hidden" name="atencion_id" value="<?= $a ?>">
      <label class="campo"><span class="campo__etiqueta">Paquete</span><select class="entrada" name="paquete" required><option value="">Elige…</option>
        <?php foreach ($paquetes as $k): ?><option value="<?= e($k['nombre']) ?>"<?= $k['alcanza'] < 1 ? ' disabled' : '' ?>><?= e($k['nombre']) ?> · <?= count($k['lineas']) ?> productos · alcanza para <?= (int) $k['alcanza'] ?></option><?php endforeach; ?></select></label>
      <label class="campo"><span class="campo__etiqueta">Cuántos</span><input class="entrada" type="number" name="veces" min="1" max="20" value="1"></label>
      <button class="btn btn--primario"><?= icono('check') ?>Cargar paquete</button></form>
    <?php endif; ?>
  </section></aside>
</div>

<?php elseif ($pac && $v === 'devpacientes'): $cargos = cargos_farmacia_paciente($a, $alm); ?>
<section class="tarjeta pila">
  <h2>Lo cargado a <?= e(mb_strtoupper($pac['paciente'])) ?></h2>
  <p class="texto-tenue">Lo que regresa de <?= $es_quirofano ? 'sala' : 'piso' ?>: se cancela el cargo, lo que sirve vuelve al inventario y lo que no, queda como merma.</p>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Producto</th><th scope="col" class="num">Cant.</th><th scope="col" class="num">Importe</th><th scope="col"></th></tr></thead><tbody>
    <?php foreach ($cargos as $c): ?><tr><td class="nowrap"><?= e(fecha_hora($c['creado_en'])) ?></td><td><?= e($c['descripcion']) ?></td><td class="num"><?= (int) $c['cantidad'] ?></td><td class="num"><?= dinero($c['total']) ?></td>
      <td><button type="button" class="btn btn--chico" data-abrir-ventana="v-devolver" data-valores="<?= e(json_encode(['cargo_id' => $c['id'], 'a_inventario' => (int) $c['cantidad'], 'merma' => 0, '_txt' => $c['descripcion'] . ' · ' . (int) $c['cantidad']])) ?>"><?= icono('regresar') ?>Devolver</button></td></tr><?php endforeach; ?>
    <?php if (!$cargos): ?><tr><td colspan="5" class="vacio">No tiene medicamentos ni materiales cargados de esta farmacia.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<dialog class="ventana" id="v-devolver"><form method="post" class="ventana__cuerpo"><?= csrf_campo() ?><input type="hidden" name="accion" value="devolver"><input type="hidden" name="cargo_id"><input type="hidden" name="atencion_id" value="<?= $a ?>">
  <h2>Confirmar devolución</h2><p class="texto-tenue" data-mostrar="_txt"></p>
  <div class="md-dos"><label class="campo"><span class="campo__etiqueta">Regresa al inventario</span><input class="entrada" type="number" name="a_inventario" min="0" step="1"></label>
    <label class="campo"><span class="campo__etiqueta">Merma (no se puede usar)</span><input class="entrada" type="number" name="merma" min="0" step="1"></label></div>
  <label class="campo"><span class="campo__etiqueta">Motivo</span><input class="entrada" name="motivo" required minlength="5" placeholder="Se suspendió, cambio de indicación, no se abrió…"></label>
  <p class="texto-tenue">Se cancela el cargo en la cuenta del paciente.</p>
  <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Regresar</button><button class="btn btn--primario">Confirmar devolución</button></div></form></dialog>

<?php elseif ($pac && $v === 'estado'): $cargos = cargos_farmacia_paciente($a, $alm, false); $vig = array_filter($cargos, fn($c) => $c['estado'] === 'cargado'); ?>
<section class="tarjeta pila f-estado">
  <div class="separado separado--envuelve">
    <div><h2>Estado de cuenta · <?= e($A['nombre']) ?></h2><p class="texto-tenue"><?= e(mb_strtoupper($pac['paciente'])) ?> · Exp. <?= e($pac['expediente']) ?> · Atención <?= $a ?> · <?= e(date('d/m/Y H:i')) ?></p></div>
    <button class="btn no-imprimir" onclick="window.print()"><?= icono('imprimir') ?>Imprimir</button>
  </div>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Producto</th><th scope="col" class="num">Cant.</th><th scope="col" class="num">Precio</th><th scope="col" class="num">IVA</th><th scope="col" class="num">Importe</th><th scope="col">Estado</th></tr></thead><tbody>
    <?php foreach ($cargos as $c): $canc = $c['estado'] !== 'cargado'; ?><tr class="<?= $canc ? 'texto-tenue' : '' ?>"><td class="nowrap"><?= e(fecha_hora($c['creado_en'])) ?></td><td><?= $canc ? '<s>' . e($c['descripcion']) . '</s>' : e($c['descripcion']) ?></td>
      <td class="num"><?= (int) $c['cantidad'] ?></td><td class="num"><?= dinero($c['precio_unitario']) ?></td><td class="num"><?= dinero($c['iva']) ?></td><td class="num"><?= dinero($c['total']) ?></td><td><?= $canc ? 'Devuelto / cancelado' : 'Cargado' ?></td></tr><?php endforeach; ?>
    <?php if (!$cargos): ?><tr><td colspan="7" class="vacio">Sin cargos de esta farmacia.</td></tr><?php endif; ?>
  </tbody>
  <tfoot><tr><td colspan="4"></td><td class="num">Subtotal <?= dinero(array_sum(array_column($vig, 'subtotal'))) ?><br>IVA <?= dinero(array_sum(array_column($vig, 'iva'))) ?></td><td class="num"><b><?= dinero(array_sum(array_column($vig, 'total'))) ?></b></td><td><b>Total</b></td></tr></tfoot></table></div>
</section>
<?php endif;
