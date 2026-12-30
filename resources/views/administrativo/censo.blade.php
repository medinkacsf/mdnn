@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'administrativo'])

@section('contenido')
@php
admin_encabezado('censo');
@endphp
<section class="indicadores indicadores--4">
  <div class="indicador"><span class="indicador__valor"><?= $ocupadas ?> <small>/ <?= count($camas) ?></small></span><span>Camas ocupadas</span></div>
  <div class="indicador"><span class="indicador__valor"><?= $disponibles ?></span><span>Disponibles</span><small>Libres o listas</small></div>
  <div class="indicador<?= count(array_filter($camas, fn($c) => $c['estado'] === 'limpieza')) ? ' indicador--aviso' : '' ?>"><span class="indicador__valor"><?= count(array_filter($camas, fn($c) => $c['estado'] === 'limpieza')) ?></span><span>En limpieza</span></div>
  <div class="indicador"><span class="indicador__valor"><?= count($sin_cama) ?></span><span>Activos sin cama</span><small>Consulta, urgencias en espera…</small></div>
</section>

<div class="en-linea en-linea--derecha no-imprimir"><button class="btn" type="button" onclick="window.print()"><?= icono('imprimir') ?>Imprimir censo</button></div>

<?php foreach ($por_area as $area => $lista): ?>
<section class="tarjeta pila">
  <div class="separado"><h2><?= e($area) ?></h2><span class="texto-tenue"><?= count(array_filter($lista, fn($c) => $c['estado'] === 'ocupada')) ?> de <?= count($lista) ?> ocupadas</span></div>
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Cama</th><th scope="col">Estado</th><th scope="col">Paciente</th><th scope="col">Exp. / atención</th><th scope="col">Ingreso</th><th scope="col">Días</th><th scope="col">Médico tratante</th><th scope="col">Aseguradora</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $c): ?>
      <tr>
        <td><b class="cama-numero"><?= e($c['numero']) ?></b><?= $c['seccion'] ? '<br><small class="texto-tenue">Sección ' . e($c['seccion']) . '</small>' : '' ?></td>
        <td>
          <?php if ($c['estado'] !== 'ocupada' && $puede_mover): ?>
            <form method="post" class="no-imprimir"><?= csrf_campo() ?><input type="hidden" name="accion" value="estado_cama"><input type="hidden" name="cama_id" value="<?= (int) $c['cama_id'] ?>">
              <select class="entrada entrada--chica" name="estado" aria-label="Estado de la cama <?= e($c['numero']) ?>" onchange="this.form.submit()">
                <?php foreach (MAPA_ESTADOS_CAMBIO as $k => $t): ?><option value="<?= $k ?>"<?= $c['estado'] === $k ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
              </select></form>
            <span class="solo-imprimir"><?= e($txt_estado[$c['estado']]) ?></span>
          <?php else: ?><span class="chip <?= $chip_estado[$c['estado']] ?? '' ?>"><?= e($txt_estado[$c['estado']] ?? $c['estado']) ?></span><?php endif; ?>
        </td>
        <?php if ($c['atencion_id']): ?>
          <td><a class="negritas" href="<?= e(url('administrativo/pacientes/ficha?p=' . (int) $c['paciente_id'])) ?>"><?= e(nombre_paciente($c)) ?></a><br><small class="texto-tenue"><?= (int) $c['edad'] ?> a · <?= e(TIPOS_ATENCION[$c['tipo']] ?? '') ?></small>
            <?= $c['alergias'] ? '<br><span class="chip chip--peligro">Alergia</span>' : '' ?><?= $c['con_egreso'] ? ' <span class="chip chip--ok">Nota de egreso</span>' : '' ?><?= $c['aviso_alta'] ? ' <span class="chip chip--rosa">Aviso de alta · ' . e($c['aviso_alta']) . '</span>' : '' ?></td>
          <td><?= e($c['expediente']) ?> / #<?= (int) $c['atencion_id'] ?></td>
          <td class="nowrap"><?= e(fecha_hora($c['ingreso_en'])) ?></td>
          <td><?= (int) $c['dias'] ?></td>
          <td><?= e($c['medico'] ?: '—') ?></td>
          <td><?= e($c['aseguradora'] ?: '—') ?></td>
          <td class="num"><?= $acciones($c) ?></td>
        <?php else: ?>
          <td colspan="7" class="texto-tenue">—</td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endforeach; ?>

<?php if ($sin_cama): ?>
<section class="tarjeta pila">
  <h2>Pacientes activos sin cama</h2>
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Paciente</th><th scope="col">Exp. / atención</th><th scope="col">Tipo</th><th scope="col">Ingreso</th><th scope="col">Médico</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
    <tbody>
    <?php foreach ($sin_cama as $r): ?>
      <tr><td><a class="negritas" href="<?= e(url('administrativo/pacientes/ficha?p=' . (int) $r['paciente_id'])) ?>"><?= e(nombre_paciente($r)) ?></a></td>
        <td><?= e($r['expediente']) ?> / #<?= (int) $r['atencion_id'] ?></td><td><?= e(TIPOS_ATENCION[$r['tipo']] ?? '') ?></td>
        <td class="nowrap"><?= e(fecha_hora($r['ingreso_en'])) ?></td><td><?= e($r['medico'] ?: '—') ?></td><td class="num"><?= $acciones($r) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>

<?php if ($puede_mover): ?>
<dialog class="ventana" id="ventana-cama">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="cambiar"><input type="hidden" name="atencion_id" value="">
    <div class="separado"><h2>Cambiar de cama</h2><button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button></div>
    <p>Paciente: <b data-mostrar="_paciente"></b></p>
    <div class="campo"><label class="campo__etiqueta" for="cc_cama">Nueva cama</label>
      <select class="entrada" id="cc_cama" name="cama_id" required><option value="">Seleccionar…</option>
        <?php foreach ($opciones_cama as $area => $lista): ?><optgroup label="<?= e($area) ?>"><?php foreach ($lista as $cid => $txt): ?><option value="<?= (int) $cid ?>"><?= e($txt) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></div>
    <p class="texto-tenue">La cama anterior queda "en limpieza". El cambio se guarda en el historial de estancias y en Auditoría.</p>
    <div class="en-linea en-linea--derecha"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn btn--primario">Cambiar</button></div>
  </form>
</dialog>

<dialog class="ventana" id="ventana-alta">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="alta"><input type="hidden" name="atencion_id" value="">
    <div class="separado"><h2>Alta administrativa</h2><button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button></div>
    <p>Paciente: <b data-mostrar="_paciente"></b></p>
    <div class="alerta alerta--ok" data-si="_egreso">El médico ya firmó la nota de egreso.</div>
    <div class="alerta alerta--aviso" data-no="_egreso">Todavía no hay nota de egreso firmada (NOM-004, 8.8). Lo normal es esperar a que el médico la firme.</div>
    <div class="campo"><label class="campo__etiqueta" for="al_motivo">Motivo del alta <span class="req">*</span></label>
      <select class="entrada" id="al_motivo" name="motivo_alta" required><option value="">Seleccionar…</option>
        <?php foreach (MOTIVOS_ALTA as $k => $t): ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="pila pila--apretada" data-no="_egreso">
      <label class="en-linea"><input type="checkbox" name="sin_nota" value="1"> Dar de alta sin nota de egreso (queda registrado)</label>
      <input class="entrada" name="justificacion" maxlength="250" placeholder="¿Por qué? Ejemplo: alta voluntaria firmada, consulta externa…">
    </div>
    <p class="texto-tenue">La cama queda "en limpieza". La cuenta sigue abierta en Cuentas hasta que se liquide.</p>
    <div class="en-linea en-linea--derecha"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn btn--peligro">Dar de alta</button></div>
  </form>
</dialog>
<?php endif; ?>
@endsection
