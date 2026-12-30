@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'administrativo'])

@section('contenido')
@php
admin_encabezado('cuentas');
@endphp
<span data-registro="atenciones:<?= $aid ?>" hidden></span>
<!-- Encabezado solo para impresión -->
<header class="encabezado-impreso solo-imprimir">
  <img src="<?= e(imagen_sistema('pdf_izquierda', 'assets/img/pdf-izquierda.png')) ?>" alt="">
  <div><b>Estado de cuenta</b><br>Atención #<?= $aid ?> · impreso <?= e(date('d/m/Y H:i')) ?></div>
</header>

<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <div class="pila pila--apretada">
      <a class="enlace-atras no-imprimir" href="<?= e(url('administrativo/cuentas' . ($abierta ? '' : '?vista=cerradas'))) ?>"><?= icono('atras') ?>Cuentas</a>
      <h2 class="titulo-paciente"><?= e(nombre_paciente($at)) ?></h2>
      <div class="en-linea">
        <span class="chip chip--primario">Exp. <?= e($at['expediente']) ?></span>
        <span class="chip">Atención #<?= $aid ?></span>
        <span class="chip"><?= e(TIPOS_ATENCION[$at['tipo']] ?? $at['tipo']) ?></span>
        <?php if ($at['cama']): ?><span class="chip chip--primario">Cama <?= e($at['cama']) ?></span><?php endif; ?>
        <span class="chip <?= $at['estado'] === 'activa' ? 'chip--ok' : '' ?>"><?= $at['estado'] === 'activa' ? 'Internado / activo' : 'Alta ' . e(fecha_hora_completa($at['alta_en'])) ?></span>
        <span class="chip <?= $abierta ? 'chip--aviso' : 'chip--ok' ?>"><?= $abierta ? 'Cuenta abierta' : 'Cuenta cerrada' ?></span>
      </div>
    </div>
    <div class="en-linea no-imprimir">
      <button class="btn" type="button" onclick="window.print()"><?= icono('imprimir') ?>Imprimir estado de cuenta</button>
      <a class="btn" href="<?= e(url('administrativo/documentos/hoja_frontal?a=' . $aid)) ?>"><?= icono('nota') ?>Hoja frontal</a>
      <?php if (puede('pacientes')): ?><a class="btn" href="<?= e(url('administrativo/pacientes/ficha?p=' . (int) $at['pid'])) ?>"><?= icono('usuario') ?>Ficha</a><?php endif; ?>
    </div>
  </div>
  <dl class="datos datos--4">
    <div><dt>Ingreso</dt><dd><?= e(fecha_hora_completa($at['ingreso_en'])) ?></dd></div>
    <div><dt>Médico(s)</dt><dd><?= e(implode(', ', array_column($medicos, 'nombre')) ?: ($at['medico'] ?: '—')) ?></dd></div>
    <div><dt>Especialidad</dt><dd><?= e($at['especialidad'] ?: '—') ?></dd></div>
    <div><dt>Cliente / aseguradora</dt><dd><?= e($at['aseguradora'] ?: '—') ?><?= $at['tipo_precio'] ? ' <small class="texto-tenue">(precio ' . (int) $at['tipo_precio'] . ')</small>' : '' ?></dd></div>
    <?php if (!$abierta): ?><div><dt>Cerrada</dt><dd><?= e(fecha_hora_completa($at['cuenta_cerrada_en'])) ?> · <?= e($at['cerro'] ?? '') ?></dd></div><?php endif; ?>
  </dl>
</section>

<section class="indicadores indicadores--4">
  <div class="indicador"><span class="indicador__valor indicador__valor--texto"><?= dinero($s['subtotal']) ?></span><span>Subtotal</span><small>IVA <?= dinero($s['iva']) ?></small></div>
  <div class="indicador"><span class="indicador__valor indicador__valor--texto"><?= dinero($s['cargos']) ?></span><span>Total de la cuenta</span></div>
  <div class="indicador"><span class="indicador__valor indicador__valor--texto"><?= dinero($s['pagos']) ?></span><span>Pagado</span></div>
  <div class="indicador<?= $saldo > 0.009 ? ' indicador--peligro' : '' ?>"><span class="indicador__valor indicador__valor--texto"><?= dinero($saldo) ?></span><span><?= $saldo < -0.009 ? 'Saldo a favor del paciente' : 'Saldo por pagar' ?></span></div>
</section>

<?php if ($abierta && $at['estado'] !== 'activa' && abs($saldo) < 0.01 && puede('caja.cobrar')): ?>
  <div class="alerta alerta--ok separado no-imprimir"><span>El paciente ya fue dado de alta y la cuenta está en $0.00. Ya se puede cerrar.</span>
    <form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="cerrar"><input type="hidden" name="a" value="<?= $aid ?>"><button class="btn btn--primario btn--chico"><?= icono('candado') ?>Cerrar cuenta</button></form></div>
<?php elseif ($abierta && $saldo < -0.009): ?>
  <div class="alerta alerta--aviso no-imprimir">Hay <?= dinero(-$saldo) ?> a favor del paciente. Para cerrar, registra una devolución por esa cantidad.</div>
<?php endif; ?>

<div class="rejilla-cuenta">
  <!-- ======================= Cargos ======================= -->
  <section class="tarjeta pila">
    <div class="separado"><h2>Cargos</h2>
      <?php if ($puede_cobrar): ?><button class="btn btn--primario btn--chico no-imprimir" type="button" data-abrir-ventana="ventana-cargo"><?= icono('mas') ?>Agregar cargo</button><?php endif; ?></div>
    <div class="tabla-caja"><table class="tabla tabla--compacta">
      <thead><tr><th scope="col">Fecha</th><th scope="col">Concepto</th><th scope="col" class="num">Cant.</th><th scope="col" class="num">P. unitario</th><th scope="col" class="num">IVA</th><th scope="col" class="num">Importe</th><th scope="col" class="no-imprimir"><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($cargos as $c): ?>
        <tr class="<?= $c['cancelado'] ? 'fila-cancelada' : '' ?>">
          <td class="nowrap"><?= e(fecha_hora_completa($c['creado_en'])) ?></td>
          <td><?= e($c['descripcion']) ?><br><small class="texto-tenue"><?= e($c['quien'] ?? '') ?><?= $c['origen'] !== 'manual' ? ' · ' . e($c['origen']) : '' ?></small>
            <?php if ($c['cancelado']): ?><br><small class="texto-peligro">Cancelado por <?= e($c['quien_cancelo'] ?? '—') ?>: <?= e($c['motivo_cancelado'] ?? '') ?></small><?php endif; ?></td>
          <td class="num"><?= e(rtrim(rtrim(number_format((float) $c['cantidad'], 2), '0'), '.')) ?></td>
          <td class="num"><?= dinero($c['precio_unitario']) ?></td>
          <td class="num"><?= dinero($c['iva']) ?></td>
          <td class="num negritas"><?= dinero((float) $c['total']) ?></td>
          <td class="num no-imprimir"><?php if ($puede_cancelar && !$c['cancelado']): ?>
            <button class="btn btn--chico btn--suave" type="button" data-abrir-ventana="ventana-cancelar" data-valores="<?= e(json_encode(['accion' => 'cancelar_cargo', 'id' => $c['id'], '_que' => 'el cargo “' . $c['descripcion'] . '” por ' . dinero((float) $c['total'])])) ?>">Cancelar</button><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$cargos): ?><tr><td colspan="7" class="vacio">Sin cargos todavía.</td></tr><?php endif; ?>
      </tbody>
      <?php if ($cargos): ?><tfoot><tr><td colspan="4" class="num">Subtotal <?= dinero($s['subtotal']) ?> · IVA <?= dinero($s['iva']) ?></td><td></td><td class="num negritas"><?= dinero($s['cargos']) ?></td><td class="no-imprimir"></td></tr></tfoot><?php endif; ?>
    </table></div>
  </section>

  <!-- ======================= Pagos ======================= -->
  <section class="tarjeta pila">
    <div class="separado"><h2>Pagos</h2>
      <?php if ($puede_cobrar): ?><button class="btn btn--primario btn--chico no-imprimir" type="button" data-abrir-ventana="ventana-pago" data-valores="<?= e(json_encode(['monto' => $saldo > 0 ? number_format($saldo, 2, '.', '') : '', 'tipo' => $saldo < 0 ? 'devolucion' : 'abono'])) ?>"><?= icono('pesos') ?>Registrar pago</button><?php endif; ?></div>
    <div class="tabla-caja"><table class="tabla tabla--compacta">
      <thead><tr><th scope="col">Fecha</th><th scope="col">Tipo</th><th scope="col">Forma</th><th scope="col" class="num">Monto</th><th scope="col" class="no-imprimir"><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($pagos as $p): ?>
        <tr class="<?= $p['cancelado'] ? 'fila-cancelada' : '' ?>">
          <td class="nowrap"><?= e(fecha_hora_completa($p['creado_en'])) ?><br><small class="texto-tenue">Folio <?= (int) $p['id'] ?> · <?= e($p['quien'] ?? '') ?></small></td>
          <td><?= e(TIPOS_PAGO[$p['tipo']] ?? $p['tipo']) ?></td>
          <td><?= e(FORMAS_PAGO[$p['forma_pago']] ?? $p['forma_pago']) ?><?= $p['detalle'] ? '<br><small class="texto-tenue">' . e($p['detalle']) . '</small>' : '' ?>
            <?php if ($p['cancelado']): ?><br><small class="texto-peligro">Cancelado por <?= e($p['quien_cancelo'] ?? '—') ?>: <?= e($p['motivo_cancelado'] ?? '') ?></small><?php endif; ?></td>
          <td class="num negritas"><?= $p['tipo'] === 'devolucion' ? '−' : '' ?><?= dinero($p['monto']) ?></td>
          <td class="num no-imprimir"><?php if ($puede_cancelar && !$p['cancelado']): ?>
            <button class="btn btn--chico btn--suave" type="button" data-abrir-ventana="ventana-cancelar" data-valores="<?= e(json_encode(['accion' => 'cancelar_pago', 'id' => $p['id'], '_que' => 'el pago folio ' . $p['id'] . ' por ' . dinero($p['monto'])])) ?>">Cancelar</button><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pagos): ?><tr><td colspan="5" class="vacio">Sin pagos todavía.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?php if (!$abierta && puede('caja.descuentos')): ?>
      <button class="btn btn--chico no-imprimir" type="button" data-abrir-ventana="ventana-reabrir"><?= icono('llave') ?>Reabrir cuenta</button>
    <?php endif; ?>
  </section>
</div>

<div class="firmas solo-imprimir">
  <div>Elaboró<br><?= e(nombre_usuario($u)) ?></div>
  <div>Paciente o responsable<br>Nombre y firma</div>
</div>

<?php if ($puede_cobrar): ?>
<dialog class="ventana ventana--ancha" id="ventana-cargo">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="cargo"><input type="hidden" name="a" value="<?= $aid ?>">
    <div class="separado"><h2>Agregar cargos</h2><button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button></div>
    <p class="texto-tenue">El precio sale del catálogo de Servicios según el tipo de precio de <?= e($at['aseguradora'] ?: 'la aseguradora') ?>. Puedes agregar varias líneas a la vez.</p>
    <div class="pila pila--apretada" data-lineas>
      <?php for ($i = 0; $i < 3; $i++): ?>
      <div class="linea-cargo">
        <select class="entrada" name="servicio_id[]" aria-label="Servicio <?= $i + 1 ?>" <?= $i === 0 ? 'required' : '' ?>>
          <option value="">Seleccionar servicio…</option>
          <?php foreach ($catalogo as $tipo => $lista): ?><optgroup label="<?= e($tipo) ?>">
            <?php foreach ($lista as $sv): ?><option value="<?= (int) $sv['id'] ?>"><?= e($sv['nombre']) ?> · <?= dinero($sv['precio_aplicado']) ?><?= (float) $sv['iva_tasa'] > 0 ? ' + IVA' : '' ?></option><?php endforeach; ?>
          </optgroup><?php endforeach; ?>
        </select>
        <input class="entrada" type="number" name="cantidad[]" value="1" min="0.01" step="0.01" aria-label="Cantidad <?= $i + 1 ?>">
      </div>
      <?php endfor; ?>
    </div>
    <div class="campo"><label class="campo__etiqueta" for="cg_nota">Nota (opcional)</label><input class="entrada" id="cg_nota" name="nota" maxlength="80" placeholder="Ejemplo: 2 días, turno nocturno…"></div>
    <div class="en-linea en-linea--derecha"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn btn--primario">Agregar</button></div>
  </form>
  <form method="post" class="ventana__cuerpo ventana__cuerpo--extra">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="otro"><input type="hidden" name="a" value="<?= $aid ?>">
    <h3 class="formulario__titulo">Otro servicio (escrito a mano)</h3>
    <div class="linea-vale linea-vale--5">
      <div class="campo"><label class="campo__etiqueta" for="ot_desc">Descripción</label><input class="entrada" id="ot_desc" name="descripcion" maxlength="200" required></div>
      <div class="campo"><label class="campo__etiqueta" for="ot_cant">Cantidad</label><input class="entrada" type="number" id="ot_cant" name="cantidad" value="1" min="1" step="1" required></div>
      <div class="campo"><label class="campo__etiqueta" for="ot_precio">Precio $ (sin IVA)</label><input class="entrada" type="number" id="ot_precio" name="precio" min="0.01" step="0.01" required></div>
      <div class="campo"><label class="campo__etiqueta" for="ot_iva">IVA</label><select class="entrada" id="ot_iva" name="iva_tasa"><option value="0.16">16 %</option><option value="0.00">Sin IVA</option><option value="0.08">8 %</option></select></div>
      <button class="btn btn--suave">Agregar</button>
    </div>
  </form>
</dialog>

<dialog class="ventana" id="ventana-pago">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="pago"><input type="hidden" name="a" value="<?= $aid ?>">
    <div class="separado"><h2>Registrar pago</h2><button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button></div>
    <p>Saldo actual: <b><?= dinero($saldo) ?></b></p>
    <div class="formulario formulario--libre">
      <div class="campo"><label class="campo__etiqueta" for="pg_tipo">Tipo</label>
        <select class="entrada" id="pg_tipo" name="tipo"><?php foreach (TIPOS_PAGO as $k => $t): ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
      <div class="campo"><label class="campo__etiqueta" for="pg_monto">Monto $</label>
        <input class="entrada" type="number" step="0.01" min="0.01" id="pg_monto" name="monto" required inputmode="decimal"></div>
      <div class="campo"><label class="campo__etiqueta" for="pg_forma">Forma de pago</label>
        <select class="entrada" id="pg_forma" name="forma_pago" required><option value="">Seleccionar…</option>
          <?php foreach (FORMAS_PAGO as $k => $t): if ($k === 'tarjeta') continue; ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
      <div class="campo"><label class="campo__etiqueta" for="pg_det">Detalle</label>
        <input class="entrada" id="pg_det" name="detalle" maxlength="150" placeholder="Banco, últimos 4 dígitos, folio…"></div>
    </div>
    <div class="en-linea en-linea--derecha"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn btn--primario">Registrar</button></div>
  </form>
</dialog>
<?php endif; ?>

<?php if ($puede_cancelar): ?>
<dialog class="ventana" id="ventana-cancelar">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value=""><input type="hidden" name="id" value=""><input type="hidden" name="a" value="<?= $aid ?>">
    <div class="separado"><h2>Cancelar movimiento</h2><button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button></div>
    <p>Vas a cancelar <b data-mostrar="_que"></b>. No se borra: queda tachado con tu nombre y el motivo.</p>
    <div class="campo"><label class="campo__etiqueta" for="cn_motivo">Motivo <span class="req">*</span></label><input class="entrada" id="cn_motivo" name="motivo" minlength="5" maxlength="200" required></div>
    <div class="en-linea en-linea--derecha"><button class="btn" type="button" data-cerrar>Volver</button><button class="btn btn--peligro">Cancelar movimiento</button></div>
  </form>
</dialog>
<?php endif; ?>

<?php if (!$abierta && puede('caja.descuentos')): ?>
<dialog class="ventana" id="ventana-reabrir">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="reabrir"><input type="hidden" name="a" value="<?= $aid ?>">
    <div class="separado"><h2>Reabrir cuenta</h2><button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button></div>
    <div class="campo"><label class="campo__etiqueta" for="ra_motivo">¿Por qué se reabre? <span class="req">*</span></label><input class="entrada" id="ra_motivo" name="motivo" minlength="10" maxlength="200" required></div>
    <div class="en-linea en-linea--derecha"><button class="btn" type="button" data-cerrar>Volver</button><button class="btn btn--primario">Reabrir</button></div>
  </form>
</dialog>
<?php endif; ?>
@endsection
