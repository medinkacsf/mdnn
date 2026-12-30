@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'administrativo'])

@section('contenido')
@php
admin_encabezado('pacientes');
admin_segmentos('pacientes', $vista === 'historico' ? 'registrados' : 'activos');
@endphp
<section class="tarjeta pila">
  <form class="busqueda-grande" method="get" role="search">
    <?= icono('buscar') ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Expediente, id de atención, nombre, CURP o teléfono…" aria-label="Buscar paciente" autofocus>
    <button class="btn btn--primario">Buscar</button>
  </form>
  <p class="texto-tenue">El número de <b>expediente</b> es del paciente para siempre. Cada vez que llega se abre una <b>atención</b> nueva con su propio id. Busca por cualquiera de los dos y verás toda su información.</p>
</section>

<?php if ($q !== ''): ?>
<section class="tarjeta pila">
  <div class="separado"><h2>Resultados para “<?= e($q) ?>” <span class="chip"><?= count($res) ?></span></h2>
    <?php if (puede('admision.registrar')): ?><a class="btn btn--suave btn--chico" href="<?= e(url('administrativo/pacientes/nuevo?nuevo=1')) ?>"><?= icono('usuario-mas') ?>Es un paciente nuevo</a><?php endif; ?></div>
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Expediente</th><th scope="col">Paciente</th><th scope="col">Nacimiento</th><th scope="col">CURP</th><th scope="col">Visitas</th><th scope="col">Última atención</th><th scope="col"></th></tr></thead>
    <tbody>
    <?php foreach ($res as $r): ?>
      <tr>
        <td><span class="chip chip--primario chip--grande"><?= e($r['expediente']) ?></span></td>
        <td><b><?= e(nombre_paciente($r)) ?></b><br><small class="texto-tenue"><?= e($r['telefono'] ?? '') ?></small></td>
        <td><?= e(fecha_corta($r['fecha_nacimiento'])) ?> <span class="texto-tenue">(<?= (int) $r['edad'] ?> a)</span></td>
        <td><?= e($r['curp'] ?? '—') ?></td>
        <td><?= (int) $r['visitas'] ?></td>
        <td><?php if ($r['ultima_atencion']): ?>#<?= (int) $r['ultima_atencion'] ?> · <?= e(fecha_corta($r['ultimo_ingreso'])) ?>
          <?= $r['ultimo_estado'] === 'activa' ? '<span class="chip chip--ok">Activa</span>' : '' ?><?php else: ?><span class="texto-tenue">Sin atenciones</span><?php endif; ?></td>
        <td class="num"><a class="btn btn--chico btn--suave" href="<?= e(url('administrativo/pacientes/ficha?p=' . (int) $r['id'])) ?>"><?= icono('ojo') ?>Ver ficha</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$res): ?><tr><td colspan="7" class="vacio">No se encontró ningún paciente. <?php if (puede('admision.registrar')): ?><a href="<?= e(url('administrativo/pacientes/nuevo?nuevo=1')) ?>">Registrar paciente nuevo</a><?php endif; ?></td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>

<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <h2><?= $vista === 'historico' ? 'Expedientes registrados' : 'Pacientes activos' ?> <span class="chip"><?= count($lista) ?></span></h2>
    <?php if ($vista === 'historico'): ?>
      <form class="en-linea" method="get"><input type="hidden" name="vista" value="historico">
        <label class="en-linea texto-tenue">Ingreso del <input class="entrada entrada--chica" type="date" name="desde" value="<?= e($desde) ?>"></label>
        <label class="en-linea texto-tenue">al <input class="entrada entrada--chica" type="date" name="hasta" value="<?= e($hasta) ?>"></label>
        <button class="btn btn--chico btn--suave">Ver</button>
        <?php if (puede('exportar')): ?><a class="btn btn--chico" href="?vista=historico&desde=<?= e($desde) ?>&hasta=<?= e($hasta) ?>&exportar=1"><?= icono('descargar') ?>Exportar</a><?php endif; ?>
      </form>
    <?php endif; ?>
  </div>

  <?php if ($vista === 'activos'): ?>
    <nav class="segmentos segmentos--chicos" aria-label="Tipo de atención">
      <?php foreach ($grupos as $k => $txt):
        $n = $k === '' ? array_sum($conteos) : ($k === 'urgencias' ? ($conteos['urgencias'] ?? 0) + ($conteos['observacion'] ?? 0) : ($conteos[$k] ?? 0)); ?>
        <a class="segmento<?= $tipo === $k ? ' activo' : '' ?>" href="?vista=activos&tipo=<?= e($k) ?>"><?= e($txt) ?> <span class="chip"><?= $n ?></span></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <div class="tabla-caja"><table class="tabla">
    <thead><tr>
      <th scope="col">Exp.</th><th scope="col">Id atención</th><th scope="col">Paciente</th><th scope="col">Edad</th><th scope="col">Tipo</th>
      <th scope="col">Área / cama</th><th scope="col">Médico tratante</th><th scope="col">Ingreso</th><?php if ($vista === 'historico'): ?><th scope="col">Egreso</th><?php endif; ?>
      <?php if (puede('caja')): ?><th scope="col" class="num">Saldo</th><?php endif; ?><th scope="col"><span class="sr-only">Acciones</span></th>
    </tr></thead>
    <tbody>
    <?php foreach ($lista as $r): ?>
      <tr>
        <td><b><?= e($r['expediente']) ?></b></td>
        <td><span class="chip">#<?= (int) $r['atencion_id'] ?></span></td>
        <td><a class="negritas" href="<?= e(url('administrativo/pacientes/ficha?p=' . (int) $r['paciente_id'])) ?>"><?= e(nombre_paciente($r)) ?></a>
          <?php if ($r['alergias']): ?><br><span class="chip chip--peligro">Alergia: <?= e($r['alergias']) ?></span><?php endif; ?></td>
        <td><?= (int) $r['edad'] ?> a</td>
        <td><span class="chip chip--primario"><?= e(TIPOS_ATENCION[$r['tipo']] ?? $r['tipo']) ?></span><?= $r['estado'] !== 'activa' ? ' <span class="chip">' . e(ucfirst($r['estado'])) . '</span>' : '' ?></td>
        <td><?= $r['cama'] ? e($r['area'] . ' · ' . $r['cama']) : '<span class="texto-tenue">Sin cama</span>' ?></td>
        <td><?= e($r['medico'] ?: '—') ?></td>
        <td class="nowrap"><?= e(fecha_hora($r['ingreso_en'])) ?></td>
        <?php if ($vista === 'historico'): ?><td class="nowrap"><?= $r['alta_en'] ? e(fecha_hora($r['alta_en'])) : '—' ?></td><?php endif; ?>
        <?php if (puede('caja')): ?><td class="num <?= (float) $r['saldo'] > 0 ? 'texto-peligro' : '' ?>"><?= dinero($r['saldo']) ?></td><?php endif; ?>
        <td class="num"><span class="acciones-fila">
          <?php if (puede('caja')): ?><a class="btn btn--chico" href="<?= e(url('administrativo/cuentas/cuenta?a=' . (int) $r['atencion_id'])) ?>"><?= icono('caja') ?>Cuenta</a><?php endif; ?>
          <a class="btn btn--chico btn--suave" title="Hoja frontal" href="<?= e(url('administrativo/documentos/hoja_frontal?a=' . (int) $r['atencion_id'])) ?>"><?= icono('imprimir') ?>Hoja</a>
        </span></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="11" class="vacio"><?= $vista === 'activos' ? 'No hay pacientes activos en este grupo.' : 'No hay atenciones en esas fechas.' ?></td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
@endsection
