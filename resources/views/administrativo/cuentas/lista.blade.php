@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'administrativo'])

@section('contenido')
@php
admin_encabezado('cuentas');
admin_segmentos('cuentas', $vista);
@endphp
<section class="indicadores indicadores--4">
  <div class="indicador"><span class="indicador__valor"><?= count($cuentas) ?></span><span>Cuentas <?= $vista ?></span></div>
  <div class="indicador"><span class="indicador__valor indicador__valor--texto"><?= dinero($tot['cargos']) ?></span><span>Total cargado (con IVA)</span></div>
  <div class="indicador"><span class="indicador__valor indicador__valor--texto"><?= dinero($tot['pagos']) ?></span><span>Pagado</span></div>
  <div class="indicador<?= $tot['saldo'] > 0 && $vista === 'abiertas' ? ' indicador--aviso' : '' ?>"><span class="indicador__valor indicador__valor--texto"><?= dinero($tot['saldo']) ?></span><span>Saldo por cobrar</span><?php if ($vista === 'abiertas' && $por_cerrar): ?><small><?= $por_cerrar ?> lista(s) para cerrar</small><?php endif; ?></div>
</section>

<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <h2><?= $vista === 'abiertas' ? 'Cuenta de pacientes activos' : 'Cuentas cerradas' ?></h2>
    <form class="en-linea" method="get"><input type="hidden" name="vista" value="<?= e($vista) ?>">
      <label class="buscador buscador--tabla"><?= icono('buscar') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Expediente, id de atención o nombre" aria-label="Buscar cuenta"></label>
      <?php if ($vista === 'cerradas'): ?>
        <input class="entrada entrada--chica" type="date" name="desde" value="<?= e($desde) ?>" aria-label="Cerradas desde">
        <input class="entrada entrada--chica" type="date" name="hasta" value="<?= e($hasta) ?>" aria-label="Cerradas hasta">
      <?php endif; ?>
      <button class="btn btn--chico btn--suave">Buscar</button>
      <?php if (puede('exportar')): ?><a class="btn btn--chico" href="?<?= e(http_build_query(['vista' => $vista, 'q' => $q, 'desde' => $desde, 'hasta' => $hasta, 'exportar' => 1])) ?>"><?= icono('descargar') ?>Exportar</a><?php endif; ?>
    </form>
  </div>

  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Exp.</th><th scope="col">Id atención</th><th scope="col">Hab.</th><th scope="col">Paciente</th><th scope="col">Médico</th><th scope="col">Cliente</th>
      <th scope="col" class="num">Subtotal</th><th scope="col" class="num">IVA</th><th scope="col" class="num">Total</th><th scope="col" class="num">Pagado</th><th scope="col" class="num">Saldo</th>
      <th scope="col"><?= $vista === 'abiertas' ? 'Ingreso' : 'Cerrada' ?></th><th scope="col"><span class="sr-only">Abrir</span></th></tr></thead>
    <tbody>
    <?php foreach ($cuentas as $c): ?>
      <tr>
        <td><b><?= e($c['expediente']) ?></b></td>
        <td><span class="chip">#<?= (int) $c['atencion_id'] ?></span></td>
        <td><?= $c['cama'] ? '<span class="chip chip--primario">' . e($c['cama']) . '</span>' : '—' ?></td>
        <td><b><?= e(nombre_paciente($c)) ?></b><br><small class="texto-tenue"><?= e(TIPOS_ATENCION[$c['tipo']] ?? '') ?> · <?= $c['estado'] === 'activa' ? 'internado/activo' : 'dado de alta' ?></small></td>
        <td><?= e($c['medico'] ?: '—') ?><?= $c['especialidad'] ? '<br><small class="texto-tenue">' . e($c['especialidad']) . '</small>' : '' ?></td>
        <td><?= e($c['aseguradora'] ?: '—') ?></td>
        <td class="num"><?= dinero($c['subtotal']) ?></td>
        <td class="num"><?= dinero($c['iva']) ?></td>
        <td class="num negritas"><?= dinero($c['cargos']) ?></td>
        <td class="num"><?= dinero($c['pagos']) ?></td>
        <td class="num"><span class="chip <?= (float) $c['saldo'] > 0.009 ? 'chip--peligro' : ((float) $c['saldo'] < -0.009 ? 'chip--aviso' : 'chip--ok') ?>"><?= dinero($c['saldo']) ?></span></td>
        <td class="nowrap"><?= e(fecha_hora($vista === 'abiertas' ? $c['ingreso_en'] : $c['cuenta_cerrada_en'])) ?></td>
        <td class="num"><a class="btn btn--chico btn--suave" href="<?= e(url('administrativo/cuentas/cuenta?a=' . (int) $c['atencion_id'])) ?>">Abrir cuenta</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$cuentas): ?><tr><td colspan="13" class="vacio">No hay cuentas <?= $vista ?><?= $q !== '' ? ' con “' . e($q) . '”' : '' ?>.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
@endsection
