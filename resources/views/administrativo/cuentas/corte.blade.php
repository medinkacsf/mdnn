@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'administrativo'])

@section('contenido')
@php
admin_encabezado('cuentas');
admin_segmentos('cuentas', 'corte');
@endphp
<span data-registro="pagos:0" hidden></span>
<header class="encabezado-impreso solo-imprimir">
  <img src="<?= e(imagen_sistema('pdf_izquierda', 'assets/img/pdf-izquierda.png')) ?>" alt="">
  <div><b>Corte de caja</b><br><?= e(fecha_corta($desde)) ?><?= $hasta !== $desde ? ' al ' . e(fecha_corta($hasta)) : '' ?> · impreso <?= e(date('d/m/Y H:i')) ?> por <?= e(nombre_usuario($u)) ?></div>
</header>

<section class="tarjeta no-imprimir">
  <form class="en-linea en-linea--envuelve" method="get">
    <div class="campo"><label class="campo__etiqueta" for="ct_desde">Desde</label><input class="entrada" type="date" id="ct_desde" name="desde" value="<?= e($desde) ?>"></div>
    <div class="campo"><label class="campo__etiqueta" for="ct_hasta">Hasta</label><input class="entrada" type="date" id="ct_hasta" name="hasta" value="<?= e($hasta) ?>"></div>
    <div class="campo"><label class="campo__etiqueta" for="ct_cajero">Cajero</label>
      <select class="entrada" id="ct_cajero" name="cajero"><option value="">Todos</option><?php foreach ($cajeros as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $cajero === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn--suave">Ver corte</button>
    <span class="separador-flex"></span>
    <button class="btn" type="button" onclick="window.print()"><?= icono('imprimir') ?>Imprimir</button>
    <?php if (puede('exportar')): ?><a class="btn" href="?<?= e(http_build_query(['desde' => $desde, 'hasta' => $hasta, 'cajero' => $cajero ?: '', 'exportar' => 1])) ?>"><?= icono('descargar') ?>Exportar</a><?php endif; ?>
  </form>
</section>

<section class="indicadores indicadores--4">
  <div class="indicador"><span class="indicador__valor indicador__valor--texto"><?= dinero($total) ?></span><span>Total cobrado</span><small><?= count($validos) ?> pagos<?= $ventas ? ' + ' . count(array_filter($ventas, fn($v) => !$v['cancelada'])) . ' ventas de farmacia' : '' ?></small></div>
  <div class="indicador"><span class="indicador__valor indicador__valor--texto"><?= dinero($efectivo) ?></span><span>Efectivo en caja</span></div>
  <div class="indicador"><span class="indicador__valor indicador__valor--texto"><?= dinero($total - $efectivo) ?></span><span>Tarjetas, transferencias y otros</span></div>
  <div class="indicador<?= $cancelados ? ' indicador--aviso' : '' ?>"><span class="indicador__valor"><?= count($cancelados) ?></span><span>Pagos cancelados</span><small><?= dinero(array_sum(array_column($cancelados, 'monto'))) ?></small></div>
</section>

<div class="rejilla-externos">
  <section class="tarjeta pila">
    <h2>Por forma de pago</h2>
    <table class="tabla tabla--compacta"><tbody>
      <?php foreach ($por_forma as $f => $m): ?><tr><td><?= e($f) ?></td><td class="num negritas"><?= dinero($m) ?></td></tr><?php endforeach; ?>
      <?php if (!$por_forma): ?><tr><td class="vacio">Sin cobros.</td></tr><?php endif; ?>
    </tbody><?php if ($por_forma): ?><tfoot><tr><td>Total</td><td class="num negritas"><?= dinero($total) ?></td></tr></tfoot><?php endif; ?></table>
  </section>
  <section class="tarjeta pila">
    <h2>Por cajero</h2>
    <table class="tabla tabla--compacta"><tbody>
      <?php foreach ($por_cajero as $c => $m): ?><tr><td><?= e($c) ?></td><td class="num negritas"><?= dinero($m) ?></td></tr><?php endforeach; ?>
      <?php if (!$por_cajero): ?><tr><td class="vacio">Sin cobros.</td></tr><?php endif; ?>
    </tbody></table>
  </section>
</div>

<?php if ($ventas): ?>
<section class="tarjeta pila">
  <div class="separado"><h2>Ventas al público (farmacia)</h2><b><?= dinero($total_ventas) ?></b></div>
  <div class="tabla-caja"><table class="tabla tabla--compacta">
    <thead><tr><th scope="col">Venta</th><th scope="col">Hora</th><th scope="col">Farmacia</th><th scope="col">Cliente</th><th scope="col">Forma</th><th scope="col">Cajero</th><th scope="col" class="num">Total</th></tr></thead>
    <tbody>
    <?php foreach ($ventas as $v): ?>
      <tr class="<?= $v['cancelada'] ? 'fila-cancelada' : '' ?>"><td>#<?= (int) $v['id'] ?></td><td class="nowrap"><?= e(fecha_hora_completa($v['creado_en'])) ?></td><td><?= e(str_replace('Farmacia ', '', $v['farmacia'])) ?></td>
        <td><?= e($v['cliente'] ?: 'Público en general') ?><?= $v['cancelada'] ? '<br><small class="texto-peligro">Cancelada: ' . e($v['motivo_cancelada']) . '</small>' : '' ?></td>
        <td><?= e(FORMAS_PAGO[$v['forma_pago']] ?? $v['forma_pago']) ?></td><td><?= e($v['cajero'] ?? '—') ?></td><td class="num negritas"><?= dinero($v['total']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>

<section class="tarjeta pila">
  <h2>Movimientos</h2>
  <div class="tabla-caja"><table class="tabla tabla--compacta">
    <thead><tr><th scope="col">Folio</th><th scope="col">Hora</th><th scope="col">Paciente</th><th scope="col">Tipo</th><th scope="col">Forma</th><th scope="col">Cajero</th><th scope="col" class="num">Monto</th></tr></thead>
    <tbody>
    <?php foreach ($pagos as $p): ?>
      <tr class="<?= $p['cancelado'] ? 'fila-cancelada' : '' ?>">
        <td><?= (int) $p['id'] ?></td>
        <td class="nowrap"><?= e(fecha_hora_completa($p['creado_en'])) ?></td>
        <td><a href="<?= e(url('administrativo/cuentas/cuenta?a=' . (int) $p['atencion_id'])) ?>"><?= e(nombre_paciente($p)) ?></a><br><small class="texto-tenue">Exp. <?= e($p['expediente']) ?> · atención #<?= (int) $p['atencion_id'] ?><?= $p['tipo_atencion'] === 'externo' ? ' · externo' : '' ?></small></td>
        <td><?= e(TIPOS_PAGO[$p['tipo']] ?? $p['tipo']) ?></td>
        <td><?= e(FORMAS_PAGO[$p['forma_pago']] ?? $p['forma_pago']) ?><?= $p['detalle'] ? '<br><small class="texto-tenue">' . e($p['detalle']) . '</small>' : '' ?>
          <?php if ($p['cancelado']): ?><br><small class="texto-peligro">Cancelado por <?= e($p['quien_cancelo'] ?? '—') ?>: <?= e($p['motivo_cancelado'] ?? '') ?></small><?php endif; ?></td>
        <td><?= e($p['cajero'] ?? '—') ?></td>
        <td class="num negritas"><?= dinero($signo($p)) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pagos): ?><tr><td colspan="7" class="vacio">No hay pagos en ese periodo.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>

<div class="firmas solo-imprimir">
  <div>Entrega<br><?= e(nombre_usuario($u)) ?></div>
  <div>Recibe<br>Nombre y firma</div>
</div>
@endsection
