@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'administrativo'])

@section('contenido')
@php
admin_encabezado('nuevo', 'Nuevo paciente o nuevo ingreso. Primero busca si el paciente ya tiene expediente.');
admin_segmentos('pacientes', 'nuevo');
@endphp
<?php if (!$pid && !$nuevo): ?>
<!-- ======================= Paso 1: buscar ======================= -->
<section class="tarjeta pila">
  <div class="pasos"><span class="paso activo">1 · Buscar paciente</span><span class="paso">2 · Ficha y hoja frontal</span><span class="paso">3 · Listo</span></div>
  <form class="busqueda-grande" method="get" role="search">
    <?= icono('buscar') ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Expediente, id de atención anterior, nombre, CURP o teléfono…" aria-label="Buscar paciente" autofocus>
    <button class="btn btn--primario">Buscar</button>
  </form>
  <p class="texto-tenue">Si el paciente ya vino antes, úsalo: conserva su número de expediente y todo su historial. Así se evitan expedientes duplicados.</p>
  <?php if ($q !== ''): ?>
    <div class="lista">
      <?php foreach ($res as $r): ?>
        <div class="lista__fila">
          <span class="chip chip--primario chip--grande">Exp. <?= e($r['expediente']) ?></span>
          <span class="lista__texto"><span class="lista__titulo"><?= e(nombre_paciente($r)) ?></span>
            <span class="lista__detalle"><?= e(fecha_corta($r['fecha_nacimiento'])) ?> (<?= (int) $r['edad'] ?> a) · <?= (int) $r['visitas'] ?> atenciones<?= $r['ultimo_ingreso'] ? ' · última ' . e(fecha_corta($r['ultimo_ingreso'])) : '' ?><?= $r['curp'] ? ' · ' . e($r['curp']) : '' ?></span></span>
          <?php if ($r['ultimo_estado'] === 'activa' && $r['ultimo_tipo'] !== 'externo'): ?>
            <a class="btn btn--chico" href="<?= e(url('administrativo/pacientes/ficha?p=' . (int) $r['id'])) ?>">Ya está activo · ver ficha</a>
          <?php else: ?>
            <a class="btn btn--primario btn--chico" href="?p=<?= (int) $r['id'] ?>">Usar este expediente</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$res): ?><p class="vacio">No se encontró. Revisa la escritura o registra al paciente como nuevo.</p><?php endif; ?>
    </div>
  <?php endif; ?>
  <div><a class="btn" href="?nuevo=1"><?= icono('usuario-mas') ?>Es un paciente nuevo</a></div>
</section>

<?php elseif ($activa): ?>
<section class="tarjeta pila">
  <div class="alerta alerta--aviso">Este paciente ya tiene una atención activa (#<?= (int) $activa['id'] ?>, <?= e(TIPOS_ATENCION[$activa['tipo']] ?? '') ?>, desde <?= e(fecha_hora($activa['ingreso_en'])) ?>). Para abrir otra, primero se da de alta en el Censo.</div>
  <div class="en-linea"><a class="btn btn--primario" href="<?= e(url('administrativo/pacientes/ficha?p=' . $pid)) ?>">Ver su ficha</a><a class="btn" href="<?= e(url('administrativo/pacientes/nuevo')) ?>">Buscar otro paciente</a></div>
</section>

<?php else: ?>
<!-- ======================= Paso 2: ficha + hoja frontal ======================= -->
<form method="post" class="pila" autocomplete="off">
  <?= csrf_campo() ?>
  <?php if ($pid): ?><input type="hidden" name="p" value="<?= $pid ?>"><?php else: ?><input type="hidden" name="nuevo" value="1"><?php endif; ?>
  <section class="tarjeta pila">
    <div class="pasos"><a class="paso" href="<?= e(url('administrativo/pacientes/nuevo')) ?>">1 · Buscar paciente</a><span class="paso activo">2 · Ficha y hoja frontal</span><span class="paso">3 · Listo</span></div>
    <?php if ($pid): ?>
      <div class="alerta alerta--info">Expediente <b><?= e($paciente['expediente'] ?? '') ?></b> ya existente<?= $ultima ? ' · última atención #' . (int) $ultima['id'] . ' del ' . e(fecha_corta($ultima['ingreso_en'])) : '' ?>. Revisa y actualiza sus datos si cambiaron; los cambios quedan en Auditoría.</div>
    <?php else: ?>
      <div class="alerta alerta--info">Paciente nuevo: al guardar se le asigna su número de expediente, que conservará en todas sus visitas.</div>
    <?php endif; ?>
    <?php if ($duplicados): ?>
      <div class="alerta alerta--aviso pila pila--apretada">
        <b>¿Es alguna de estas personas?</b>
        <?php foreach ($duplicados as $dp): ?><div class="en-linea">Exp. <b><?= e($dp['expediente']) ?></b> · <?= e(nombre_paciente($dp)) ?> · <?= e(fecha_corta($dp['fecha_nacimiento'])) ?> <a class="btn btn--chico btn--primario" href="?p=<?= (int) $dp['id'] ?>">Sí, usar su expediente</a></div><?php endforeach; ?>
        <label class="en-linea"><input type="checkbox" name="ignorar_duplicado" value="1"> No, es otra persona: crear expediente nuevo</label>
      </div>
    <?php endif; ?>
    <div class="formulario formulario--3 formulario--libre">
      @include('administrativo.campos_paciente', ['paciente' => $paciente])
    </div>
  </section>

  <section class="tarjeta pila">
    <h2>Hoja frontal · datos del ingreso</h2>
    <div class="formulario formulario--3 formulario--libre">
      <div class="campo"><label class="campo__etiqueta" for="ad_tipo">Tipo de atención <span class="req">*</span></label>
        <select class="entrada" id="ad_tipo" name="tipo" required>
          <option value="">Seleccionar…</option>
          <?php foreach (TIPOS_ATENCION as $k => $t): if ($k === 'externo') continue; ?><option value="<?= $k ?>"<?= $elegido('tipo', $k) ?>><?= e($t) ?></option><?php endforeach; ?>
        </select></div>
      <div class="campo campo--doble"><label class="campo__etiqueta" for="ad_motivo">Motivo de atención</label>
        <input class="entrada" id="ad_motivo" name="motivo" value="<?= e($f['motivo'] ?? '') ?>" maxlength="255" placeholder="Ejemplo: dolor abdominal, cirugía programada, parto…"></div>
      <div class="campo"><label class="campo__etiqueta" for="ad_m1">Médico tratante <span class="req">*</span></label>
        <select class="entrada" id="ad_m1" name="medicos[]" required><option value="">Seleccionar…</option>
          <?php foreach ($medicos as $m): ?><option value="<?= (int) $m['id'] ?>"<?= (string) (($f['medicos'] ?? [])[0] ?? '') === (string) $m['id'] ? ' selected' : '' ?>><?= e($m['nombre']) ?></option><?php endforeach; ?></select></div>
      <?php for ($i = 2; $i <= 5; $i++): ?>
        <div class="campo"><label class="campo__etiqueta" for="ad_m<?= $i ?>">Médico <?= $i ?> <span class="texto-tenue">(opcional)</span></label>
          <select class="entrada" id="ad_m<?= $i ?>" name="medicos[]"><option value="">—</option>
            <?php foreach ($medicos as $m): ?><option value="<?= (int) $m['id'] ?>"<?= (string) (($f['medicos'] ?? [])[$i - 1] ?? '') === (string) $m['id'] ? ' selected' : '' ?>><?= e($m['nombre']) ?></option><?php endforeach; ?></select></div>
      <?php endfor; ?>
      <div class="campo"><label class="campo__etiqueta" for="ad_esp">Especialidad</label>
        <select class="entrada" id="ad_esp" name="especialidad_id"><option value="">—</option>
          <?php foreach ($especialidades as $es): ?><option value="<?= (int) $es['id'] ?>"<?= $elegido('especialidad_id', $es['id']) ?>><?= e($es['nombre']) ?></option><?php endforeach; ?></select></div>
      <div class="campo campo--doble"><label class="campo__etiqueta" for="ad_cama">Habitación / cubículo</label>
        <select class="entrada" id="ad_cama" name="cama_id"><option value="">Sin cama por ahora</option>
          <?php foreach ($camas as $area => $lista): ?><optgroup label="<?= e($area) ?>"><?php foreach ($lista as $cid => $txt): ?><option value="<?= (int) $cid ?>"<?= $elegido('cama_id', $cid) ?>><?= e($txt) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select>
        <span class="campo__ayuda">Solo aparecen las camas libres o listas. Se puede asignar después en Censo.</span></div>
    </div>
  </section>

  <section class="tarjeta pila">
    <h2>Datos financieros</h2>
    <div class="formulario formulario--3 formulario--libre">
      <div class="campo"><label class="campo__etiqueta" for="ad_ase">Aseguradora / tipo de paciente <span class="req">*</span></label>
        <select class="entrada" id="ad_ase" name="aseguradora_id" required>
          <?php foreach ($aseguradoras as $a): ?><option value="<?= (int) $a['id'] ?>"<?= $elegido('aseguradora_id', $a['id']) ?>><?= e($a['nombre']) ?> · precio <?= (int) $a['tipo_precio'] ?></option><?php endforeach; ?></select></div>
      <div class="campo"><label class="campo__etiqueta" for="ad_anticipo">Anticipo $</label>
        <input class="entrada" type="number" step="0.01" min="0" id="ad_anticipo" name="anticipo" value="<?= e($f['anticipo'] ?? '') ?>" inputmode="decimal" placeholder="0.00"></div>
      <div class="campo"><label class="campo__etiqueta" for="ad_forma">Forma de pago del anticipo</label>
        <select class="entrada" id="ad_forma" name="forma_pago"><option value="">—</option>
          <?php foreach (FORMAS_PAGO as $k => $t): if ($k === 'tarjeta') continue; ?><option value="<?= $k ?>"<?= $elegido('forma_pago', $k) ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
      <div class="campo campo--doble"><label class="campo__etiqueta" for="ad_det">Detalle</label>
        <input class="entrada" id="ad_det" name="detalle_pago" value="<?= e($f['detalle_pago'] ?? '') ?>" maxlength="150" placeholder="Banco, últimos 4 dígitos de la tarjeta, folio…"></div>
      <div class="campo"><label class="campo__etiqueta">Fecha y hora de ingreso</label><input class="entrada" value="<?= e(date('d/m/Y H:i')) ?>" disabled></div>
    </div>
  </section>

  <div class="barra-guardar">
    <span class="texto-tenue">Registra: <?= e(nombre_usuario($u)) ?></span>
    <a class="btn" href="<?= e(url('administrativo/pacientes/nuevo')) ?>">Cancelar</a>
    <button class="btn btn--primario"><?= icono('mas') ?>Registrar ingreso</button>
  </div>
</form>
<?php endif; ?>
@endsection
