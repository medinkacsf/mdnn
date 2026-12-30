@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'administrativo'])

@section('contenido')
@php
admin_encabezado('externos', 'Cobro de servicios a pacientes que no se internan.');
admin_segmentos('externos', $vista);
@endphp
<?php if ($vista === 'pendientes'): ?>
<section class="tarjeta pila">
  <h2>Registrar nuevo pago</h2>
  <?php if (!$paciente): ?>
    <form class="en-linea" method="get" role="search">
      <label class="buscador buscador--tabla buscador--crece"><?= icono('buscar') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="¿Ya tiene expediente? Busca por número, id de atención o nombre" aria-label="Buscar paciente"></label>
      <button class="btn btn--suave btn--chico">Buscar</button>
    </form>
    <?php if ($q !== ''): ?>
      <div class="lista">
        <?php foreach ($res as $r): ?>
          <a class="lista__fila" href="?p=<?= (int) $r['id'] ?>"><span class="chip chip--primario">Exp. <?= e($r['expediente']) ?></span>
            <span class="lista__texto"><span class="lista__titulo"><?= e(nombre_paciente($r)) ?></span><span class="lista__detalle"><?= e(fecha_corta($r['fecha_nacimiento'])) ?> · <?= (int) $r['visitas'] ?> atenciones</span></span><?= icono('flecha') ?></a>
        <?php endforeach; ?>
        <?php if (!$res): ?><p class="vacio">No se encontró. Captura sus datos abajo.</p><?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <form method="post" class="pila" autocomplete="off">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="nuevo">
    <?php if ($paciente): ?>
      <input type="hidden" name="p" value="<?= (int) $paciente['id'] ?>">
      <div class="alerta alerta--info separado"><span>Expediente <b><?= e($paciente['expediente']) ?></b> · <?= e(nombre_paciente($paciente)) ?></span><a class="btn btn--chico" href="<?= e(url('administrativo/externos')) ?>">Cambiar</a></div>
    <?php else: ?>
      <p class="texto-tenue">Paciente nuevo: solo lo mínimo. Se le crea expediente para que su historial quede junto si regresa.</p>
      <div class="formulario formulario--3 formulario--libre">
        <div class="campo"><label class="campo__etiqueta" for="ex_ap1">Primer apellido <span class="req">*</span></label><input class="entrada entrada--mayus" id="ex_ap1" name="primer_apellido" maxlength="60" required></div>
        <div class="campo"><label class="campo__etiqueta" for="ex_ap2">Segundo apellido</label><input class="entrada entrada--mayus" id="ex_ap2" name="segundo_apellido" maxlength="60"></div>
        <div class="campo"><label class="campo__etiqueta" for="ex_nom">Nombre(s) <span class="req">*</span></label><input class="entrada entrada--mayus" id="ex_nom" name="nombre" maxlength="80" required></div>
        <div class="campo"><label class="campo__etiqueta" for="ex_fn">Fecha de nacimiento <span class="req">*</span></label><input class="entrada" type="date" id="ex_fn" name="fecha_nacimiento" max="<?= date('Y-m-d') ?>" required></div>
        <div class="campo"><label class="campo__etiqueta" for="ex_sexo">Sexo <span class="req">*</span></label><select class="entrada" id="ex_sexo" name="sexo" required><option value="">—</option><?php foreach (SEXOS as $k => $t): ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
        <div class="campo"><label class="campo__etiqueta" for="ex_tel">Teléfono</label><input class="entrada" type="tel" id="ex_tel" name="telefono" maxlength="20"></div>
      </div>
      <label class="en-linea texto-tenue"><input type="checkbox" name="ignorar_duplicado" value="1"> Si el sistema avisa de un parecido: es otra persona</label>
    <?php endif; ?>
    <div class="formulario formulario--3 formulario--libre">
      <div class="campo"><label class="campo__etiqueta" for="ex_ase">Aseguradora <span class="req">*</span></label>
        <select class="entrada" id="ex_ase" name="aseguradora_id" required><?php foreach ($aseguradoras as $a): ?><option value="<?= (int) $a['id'] ?>"<?= (int) $a['id'] === (int) $externo_id ? ' selected' : '' ?>><?= e($a['nombre']) ?></option><?php endforeach; ?></select></div>
      <div class="campo"><label class="campo__etiqueta" for="ex_med">Médico que solicita</label>
        <select class="entrada" id="ex_med" name="medico_id"><option value="">—</option><?php foreach ($medicos as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['nombre']) ?></option><?php endforeach; ?></select></div>
      <div class="campo"><label class="campo__etiqueta" for="ex_mot">Motivo</label><input class="entrada" id="ex_mot" name="motivo" maxlength="255" placeholder="Laboratorio, rayos X, curación…"></div>
    </div>
    <div class="en-linea en-linea--derecha"><button class="btn btn--primario"><?= icono('mas') ?>Registrar nuevo pago</button></div>
  </form>
</section>
<?php endif; ?>

<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <h2><?= $vista === 'pendientes' ? 'Pago de servicios pendientes' : 'Servicios pagados' ?> <span class="chip"><?= count($lista) ?></span></h2>
    <?php if ($vista === 'pagados'): ?>
      <form class="en-linea" method="get"><input type="hidden" name="vista" value="pagados">
        <input class="entrada entrada--chica" type="date" name="desde" value="<?= e($desde) ?>" aria-label="Desde">
        <input class="entrada entrada--chica" type="date" name="hasta" value="<?= e($hasta) ?>" aria-label="Hasta">
        <button class="btn btn--chico btn--suave">Ver</button>
      </form>
    <?php endif; ?>
  </div>
  <div class="tabla-caja"><table class="tabla tabla--compacta">
    <thead><tr><th scope="col">#</th><th scope="col">Fecha</th><th scope="col">Nombre</th><th scope="col">Aseguradora</th><th scope="col">Personal</th>
      <?php if ($vista === 'pagados'): ?><th scope="col">Servicios</th><th scope="col">Pago</th><?php endif; ?>
      <th scope="col" class="num">Total</th><?php if ($vista === 'pendientes'): ?><th scope="col" class="num">Diferencia</th><th scope="col"><span class="sr-only">Acciones</span></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($lista as $r): ?>
      <tr>
        <td><b><?= (int) $r['id'] ?></b></td>
        <td class="nowrap"><?= e(fecha_hora_completa($vista === 'pagados' ? $r['cuenta_cerrada_en'] : $r['ingreso_en'])) ?></td>
        <td><b><?= e(nombre_paciente($r)) ?></b><br><small class="texto-tenue">Exp. <?= e($r['expediente']) ?></small></td>
        <td><?= e($r['aseguradora'] ?? '—') ?></td>
        <td><?= e($r['personal'] ?? '') ?></td>
        <?php if ($vista === 'pagados'): ?>
          <td><small><?= e($r['servicios'] ?: '—') ?></small></td>
          <td><?= e(implode(', ', array_map(fn($f) => FORMAS_PAGO[$f] ?? $f, array_filter(explode(',', (string) $r['formas']))))) ?></td>
        <?php endif; ?>
        <td class="num negritas"><?= dinero($r['cargos']) ?></td>
        <?php if ($vista === 'pendientes'): ?>
          <td class="num"><span class="chip <?= abs((float) $r['saldo']) < 0.01 ? 'chip--ok' : 'chip--peligro' ?>"><?= dinero($r['saldo']) ?></span></td>
          <td class="num"><span class="acciones-fila">
            <a class="btn btn--chico btn--primario" href="<?= e(url('administrativo/externos/pago?a=' . (int) $r['id'])) ?>"><?= icono('recibo') ?>Registrar servicios / pagos</a>
            <?php if ((float) $r['cargos'] == 0 && (float) $r['pagos'] == 0): ?>
              <form method="post" onsubmit="return confirm('¿Eliminar este pago pendiente?')"><?= csrf_campo() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="a" value="<?= (int) $r['id'] ?>">
                <button class="btn btn--chico btn--peligro" title="Eliminar"><?= icono('basura') ?></button></form>
            <?php endif; ?>
          </span></td>
        <?php else: ?>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="9" class="vacio"><?= $vista === 'pendientes' ? 'No hay pagos pendientes.' : 'Sin servicios pagados en esas fechas.' ?></td></tr><?php endif; ?>
    </tbody>
    <?php if ($lista && $vista === 'pagados'): ?><tfoot><tr><td colspan="7" class="num"><?= count($lista) ?> pagos</td><td class="num negritas"><?= dinero(array_sum(array_column($lista, 'cargos'))) ?></td></tr></tfoot><?php endif; ?>
  </table></div>
</section>
@endsection
