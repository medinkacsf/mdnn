@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'administrativo'])

@section('contenido')
@php
admin_encabezado('externos', 'Cobro de servicios a pacientes que no se internan.');
admin_segmentos('externos', $abierta ? 'pendientes' : 'pagados');
@endphp
<span data-registro="atenciones:<?= $aid ?>" hidden></span>
<section class="tarjeta separado separado--envuelve">
  <div class="pila pila--apretada">
    <a class="enlace-atras no-imprimir" href="<?= e(url('administrativo/externos' . ($abierta ? '' : '?vista=pagados'))) ?>"><?= icono('atras') ?>Regresar</a>
    <h2 class="titulo-paciente">Nombre del paciente: <?= e(mb_strtoupper(nombre_paciente($at))) ?></h2>
    <div class="en-linea"><span class="chip chip--primario">Exp. <?= e($at['expediente']) ?></span><span class="chip">Pago #<?= $aid ?></span><span class="chip"><?= e($at['aseguradora'] ?: 'Particular') ?></span>
      <span class="chip <?= $abierta ? 'chip--aviso' : 'chip--ok' ?>"><?= $abierta ? 'Pendiente' : ($at['estado'] === 'cancelada' ? 'Eliminado' : 'Pagado') ?></span></div>
  </div>
  <button class="btn no-imprimir" type="button" onclick="window.print()"><?= icono('imprimir') ?>Imprimir recibo</button>
</section>

<?php if ($abierta): ?>
<section class="tarjeta pila no-imprimir">
  <h3 class="formulario__titulo">Servicios</h3>
  <form method="post" class="linea-vale" autocomplete="off">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="servicio"><input type="hidden" name="a" value="<?= $aid ?>">
    <div class="campo"><div class="campo__etiqueta"><label for="pg_srv">Servicio</label>
      <input class="entrada filtro-lista" type="search" placeholder="Buscar en la lista…" data-filtrar-select="pg_srv" aria-label="Filtrar servicios"></div>
      <select class="entrada" id="pg_srv" name="servicio_id" required><option value="">Seleccionar servicio…</option>
        <?php foreach ($servicios as $sv): ?><option value="<?= (int) $sv['id'] ?>"><?= e($sv['nombre']) ?> · <?= dinero(precio_servicio($sv, $ase)) ?><?= (float) $sv['iva_tasa'] > 0 ? ' + IVA' : '' ?></option><?php endforeach; ?></select></div>
    <div class="campo"><label class="campo__etiqueta" for="pg_srv_c">Cantidad</label><input class="entrada" type="number" id="pg_srv_c" name="cantidad" value="1" min="1" step="1" required></div>
    <button class="btn btn--primario"><?= icono('mas') ?>Agregar</button>
  </form>

  <h3 class="formulario__titulo">Medicamentos y materiales</h3>
  <form method="post" class="linea-vale linea-vale--4" autocomplete="off">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="medicamento"><input type="hidden" name="a" value="<?= $aid ?>">
    <div class="campo"><div class="campo__etiqueta"><label for="pg_med">Medicamento y materiales</label>
      <input class="entrada filtro-lista" type="search" placeholder="Buscar en la lista…" data-filtrar-select="pg_med" aria-label="Filtrar medicamentos"></div>
      <select class="entrada" id="pg_med" name="producto_id" required><option value="">Seleccionar medicamento…</option>
        <?php foreach ($productos as $p): ?><option value="<?= (int) $p['id'] ?>" data-existencia="<?= e($cant($p['existencia'])) ?>"><?= e($p['nombre'] . ($p['concentracion'] ? ' ' . $p['concentracion'] : '') . ($p['contenido'] ? ', ' . $p['contenido'] : '')) ?> (Stock: <?= e($cant($p['existencia'])) ?>) · <?= dinero(precio_producto($p, $ase)) ?></option><?php endforeach; ?></select></div>
    <div class="campo"><label class="campo__etiqueta" for="pg_med_e">Existencias</label><input class="entrada" id="pg_med_e" value="0" disabled data-existencia-de="pg_med"></div>
    <div class="campo"><label class="campo__etiqueta" for="pg_med_c">Cantidad</label><input class="entrada" type="number" id="pg_med_c" name="cantidad" min="1" step="1" required placeholder="0"></div>
    <button class="btn btn--primario"><?= icono('mas') ?>Agregar</button>
  </form>

  <h3 class="formulario__titulo">Otros servicios</h3>
  <form method="post" class="linea-vale linea-vale--5" autocomplete="off">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="otro"><input type="hidden" name="a" value="<?= $aid ?>">
    <div class="campo"><label class="campo__etiqueta" for="pg_otro">Descripción</label><input class="entrada" id="pg_otro" name="descripcion" maxlength="200" required placeholder="Describir otros servicios"></div>
    <div class="campo"><label class="campo__etiqueta" for="pg_otro_c">Cantidad</label><input class="entrada" type="number" id="pg_otro_c" name="cantidad" value="1" min="1" step="1" required></div>
    <div class="campo"><label class="campo__etiqueta" for="pg_otro_p">Precio $ (sin IVA)</label><input class="entrada" type="number" id="pg_otro_p" name="precio" min="0.01" step="0.01" required placeholder="0.00"></div>
    <div class="campo"><label class="campo__etiqueta" for="pg_otro_iva">IVA</label><select class="entrada" id="pg_otro_iva" name="iva_tasa"><option value="0.16">16 %</option><option value="0.00">Sin IVA</option><option value="0.08">8 %</option></select></div>
    <button class="btn btn--primario"><?= icono('mas') ?>Agregar</button>
  </form>
</section>
<?php endif; ?>

<section class="tarjeta pila">
  <h2>Servicios agregados</h2>
  <div class="tabla-caja"><table class="tabla tabla--compacta">
    <thead><tr><th scope="col">#</th><th scope="col">Fecha</th><th scope="col">Descripción</th><th scope="col" class="num">Cantidad</th><th scope="col" class="num">Precio</th><th scope="col" class="num">IVA</th><th scope="col" class="num">Subtotal</th><th scope="col" class="no-imprimir"><span class="sr-only">Cancelar</span></th></tr></thead>
    <tbody>
    <?php $n = 0; foreach ($cargos as $c): ?>
      <tr class="<?= $c['cancelado'] ? 'fila-cancelada' : '' ?>">
        <td><?= ++$n ?></td><td class="nowrap"><?= e(fecha_hora_completa($c['creado_en'])) ?></td>
        <td><?= e($c['descripcion']) ?><?= $c['origen'] === 'farmacia' ? ' <span class="chip">Farmacia</span>' : '' ?><?= $c['cancelado'] ? '<br><small class="texto-peligro">Cancelado: ' . e($c['motivo_cancelado'] ?? '') . '</small>' : '' ?></td>
        <td class="num"><?= e($cant($c['cantidad'])) ?></td><td class="num"><?= dinero($c['precio_unitario']) ?></td><td class="num"><?= dinero($c['iva']) ?></td>
        <td class="num negritas"><?= dinero((float) $c['total']) ?></td>
        <td class="num no-imprimir"><?php if ($abierta && !$c['cancelado']): ?><button class="btn btn--chico btn--suave" type="button" data-abrir-ventana="ventana-cancelar"
            data-valores="<?= e(json_encode(['accion' => 'cancelar_cargo', 'id' => $c['id'], '_que' => $c['descripcion']])) ?>"><?= icono('basura') ?></button><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$cargos): ?><tr><td colspan="8" class="vacio">Todavía no hay servicios.</td></tr><?php endif; ?>
    </tbody>
    <tfoot><tr><td colspan="6" class="num">Total servicios</td><td class="num negritas"><?= dinero($s['cargos']) ?></td><td class="no-imprimir"></td></tr></tfoot>
  </table></div>
</section>

<div class="diferencia <?= abs($saldo) < 0.01 ? ($s['cargos'] > 0 ? 'diferencia--ok' : '') : 'diferencia--peligro' ?>">
  <?= icono(abs($saldo) < 0.01 && $s['cargos'] > 0 ? 'check' : 'alerta') ?>
  <?php if (abs($saldo) < 0.01 && $s['cargos'] > 0): ?>Sin diferencia: total <?= dinero($s['cargos']) ?> pagado
  <?php else: ?>Hay una diferencia de: <?= dinero($saldo) ?><?php endif; ?>
</div>

<?php if ($abierta): ?>
<section class="tarjeta pila no-imprimir">
  <h3 class="formulario__titulo">Agregar pagos</h3>
  <form method="post" class="linea-vale linea-vale--4" autocomplete="off">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="pago"><input type="hidden" name="a" value="<?= $aid ?>">
    <div class="campo"><label class="campo__etiqueta" for="pg_forma">Forma de pago</label>
      <select class="entrada" id="pg_forma" name="forma_pago" required><option value="">Seleccionar forma de pago…</option>
        <?php foreach (FORMAS_PAGO as $k => $t): if ($k === 'tarjeta') continue; ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="campo"><label class="campo__etiqueta" for="pg_det">Detalle / nombre completo</label><input class="entrada entrada--mayus" id="pg_det" name="detalle" maxlength="150" placeholder="Quién paga, banco, últimos 4 dígitos…"></div>
    <div class="campo"><label class="campo__etiqueta" for="pg_monto">Cantidad $</label><input class="entrada" type="number" id="pg_monto" name="monto" min="0.01" step="0.01" required value="<?= $saldo > 0 ? number_format($saldo, 2, '.', '') : '' ?>"></div>
    <button class="btn btn--primario"><?= icono('pesos') ?>Guardar pago</button>
  </form>
</section>
<?php endif; ?>

<section class="tarjeta pila">
  <h2>Pagos registrados</h2>
  <div class="tabla-caja"><table class="tabla tabla--compacta">
    <thead><tr><th scope="col">#</th><th scope="col">Fecha de pago</th><th scope="col">Nombre</th><th scope="col">Forma de pago</th><th scope="col" class="num">Cantidad</th><th scope="col" class="no-imprimir"><span class="sr-only">Cancelar</span></th></tr></thead>
    <tbody>
    <?php foreach ($pagos as $p): ?>
      <tr class="<?= $p['cancelado'] ? 'fila-cancelada' : '' ?>">
        <td><?= (int) $p['id'] ?></td><td class="nowrap"><?= e(fecha_hora_completa($p['creado_en'])) ?></td>
        <td><?= e($p['detalle'] ?? '') ?><br><small class="texto-tenue">Cobró <?= e($p['quien'] ?? '') ?></small><?= $p['cancelado'] ? '<br><small class="texto-peligro">Cancelado: ' . e($p['motivo_cancelado'] ?? '') . '</small>' : '' ?></td>
        <td><?= e(FORMAS_PAGO[$p['forma_pago']] ?? $p['forma_pago']) ?></td>
        <td class="num negritas"><?= $p['tipo'] === 'devolucion' ? '−' : '' ?><?= dinero($p['monto']) ?></td>
        <td class="num no-imprimir"><?php if ($abierta && !$p['cancelado'] && puede('caja.descuentos')): ?><button class="btn btn--chico btn--suave" type="button" data-abrir-ventana="ventana-cancelar"
            data-valores="<?= e(json_encode(['accion' => 'cancelar_pago', 'id' => $p['id'], '_que' => 'el pago de ' . dinero($p['monto'])])) ?>"><?= icono('basura') ?></button><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pagos): ?><tr><td colspan="6" class="vacio">Sin pagos.</td></tr><?php endif; ?>
    </tbody>
    <tfoot><tr><td colspan="4" class="num">Total pagos</td><td class="num negritas"><?= dinero($s['pagos']) ?></td><td class="no-imprimir"></td></tr></tfoot>
  </table></div>
</section>

<?php if ($abierta): ?>
<form method="post" class="barra-guardar no-imprimir">
  <?= csrf_campo() ?><input type="hidden" name="accion" value="terminar"><input type="hidden" name="a" value="<?= $aid ?>">
  <span class="texto-tenue"><?= abs($saldo) < 0.01 && $s['cargos'] > 0 ? 'Todo cuadra. Al terminar pasa a Servicios pagados.' : 'Para terminar, la diferencia debe quedar en $0.00.' ?></span>
  <button class="btn btn--primario"<?= abs($saldo) < 0.01 && $s['cargos'] > 0 ? '' : ' disabled' ?>><?= icono('check') ?>Terminar y marcar como pagado</button>
</form>

<dialog class="ventana" id="ventana-cancelar">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value=""><input type="hidden" name="id" value=""><input type="hidden" name="a" value="<?= $aid ?>">
    <div class="separado"><h2>Cancelar</h2><button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button></div>
    <p>Vas a cancelar <b data-mostrar="_que"></b>. No se borra: queda tachado con tu nombre y el motivo. Si era medicamento, regresa al inventario.</p>
    <div class="campo"><label class="campo__etiqueta" for="cn_motivo">Motivo <span class="req">*</span></label><input class="entrada" id="cn_motivo" name="motivo" minlength="5" maxlength="200" required></div>
    <div class="en-linea en-linea--derecha"><button class="btn" type="button" data-cerrar>Volver</button><button class="btn btn--peligro">Cancelar</button></div>
  </form>
</dialog>
<?php endif; ?>
@endsection
