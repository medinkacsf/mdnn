@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'administrativo'])

@section('contenido')
<span data-registro="atenciones:<?= $aid ?>" hidden></span>
<div class="encabezado no-imprimir">
  <a class="enlace-atras" href="javascript:history.back()"><?= icono('atras') ?>Volver</a>
  <div class="en-linea">
    <?php if (puede('caja')): ?><a class="btn" href="<?= e(url('administrativo/cuentas/cuenta?a=' . $aid)) ?>"><?= icono('caja') ?>Cuenta</a><?php endif; ?>
    <button class="btn btn--primario" type="button" onclick="window.print()"><?= icono('imprimir') ?>Imprimir</button>
  </div>
</div>

<article class="hoja">
  <?= encabezado_hoja() ?>

  <div class="hoja__titulo">
    <h1>Hoja frontal</h1>
    <div class="hoja__folios"><span>Expediente <b><?= e($at['expediente']) ?></b></span><span>Id de atención <b><?= $aid ?></b></span></div>
  </div>

  <?php if ($at['alergias']): ?><div class="hoja__alergia">ALERGIAS: <?= e($at['alergias']) ?></div><?php endif; ?>

  <h2>Datos del paciente</h2>
  <div class="hoja__rejilla">
    <div class="hoja__dato hoja__dato--3"><small>Nombre completo</small><?= e(mb_strtoupper(nombre_paciente($at))) ?></div>
    <div class="hoja__dato"><small>Fecha de nacimiento</small><?= e(date('d/m/Y', strtotime($at['fecha_nacimiento']))) ?></div>
    <div class="hoja__dato"><small>Edad</small><?= e(edad($at['fecha_nacimiento'])) ?> años</div>
    <div class="hoja__dato"><small>Sexo</small><?= e(sexo_texto($at['sexo'])) ?></div>
    <div class="hoja__dato"><small>CURP</small><?= $v($at['curp']) ?></div>
    <div class="hoja__dato"><small>Estado civil</small><?= $v($at['estado_civil']) ?></div>
    <div class="hoja__dato"><small>Lugar de nacimiento</small><?= $v($at['estado_nacimiento']) ?></div>
    <div class="hoja__dato"><small>Ocupación</small><?= $v($at['ocupacion']) ?></div>
    <div class="hoja__dato"><small>Religión</small><?= $v($at['religion']) ?></div>
    <div class="hoja__dato"><small>Teléfono</small><?= $v($at['telefono']) ?></div>
    <div class="hoja__dato hoja__dato--3"><small>Domicilio</small><?= $v(trim(implode(', ', array_filter([$at['domicilio'], $at['municipio'], $at['estado_residencia'] ?? null, $at['codigo_postal'] ? 'C.P. ' . $at['codigo_postal'] : null])))) ?></div>
    <div class="hoja__dato"><small>Correo</small><?= $v($at['correo']) ?></div>
  </div>

  <h2>Responsable / familiar</h2>
  <div class="hoja__rejilla">
    <div class="hoja__dato hoja__dato--2"><small>Nombre</small><?= $v($at['responsable_nombre']) ?></div>
    <div class="hoja__dato"><small>Parentesco</small><?= $v($at['responsable_parentesco']) ?></div>
    <div class="hoja__dato"><small>Teléfono</small><?= $v($at['responsable_telefono']) ?></div>
  </div>

  <h2>Datos del ingreso</h2>
  <div class="hoja__rejilla">
    <div class="hoja__dato"><small>Tipo de atención</small><?= e(TIPOS_ATENCION[$at['tipo']] ?? $at['tipo']) ?></div>
    <div class="hoja__dato"><small>Fecha y hora de ingreso</small><?= e(fecha_hora_completa($at['ingreso_en'])) ?></div>
    <div class="hoja__dato"><small>Habitación / cubículo</small><?= $at['cama'] ? e($at['cama'] . ' · ' . $at['area']) : '—' ?></div>
    <div class="hoja__dato"><small>Especialidad</small><?= $v($at['especialidad']) ?></div>
    <div class="hoja__dato hoja__dato--2"><small>Motivo de atención</small><?= $v($at['motivo']) ?></div>
    <div class="hoja__dato hoja__dato--2"><small>Aseguradora / cliente</small><?= $v($at['aseguradora']) ?></div>
    <?php foreach ($medicos as $i => $m): ?>
      <div class="hoja__dato hoja__dato--2"><small><?= $i === 0 ? 'Médico tratante' : 'Médico ' . ($i + 1) ?></small><?= e($m['nombre']) ?><?= $m['cedula'] ? ' · Céd. ' . e($m['cedula']) : '' ?></div>
    <?php endforeach; ?>
    <?php if ($at['alta_en']): ?>
      <div class="hoja__dato hoja__dato--2"><small>Egreso</small><?= e(fecha_hora_completa($at['alta_en'])) ?> · <?= e(MOTIVOS_ALTA[$at['motivo_alta']] ?? '') ?></div>
    <?php endif; ?>
  </div>

  <h2>Diagnóstico de ingreso</h2>
  <div class="hoja__lineas"><span></span><span></span></div>

  <div class="hoja__firmas">
    <div>Médico tratante<br><b><?= e($medicos[0]['nombre'] ?? '') ?></b></div>
    <div>Paciente o responsable<br><b>Nombre y firma</b></div>
    <div>Admisión<br><b><?= e($at['admitio'] ?? '') ?></b></div>
  </div>
  <footer class="hoja__pie">Documento del expediente clínico conforme a la NOM-004-SSA3-2012 · Impreso <?= e(date('d/m/Y H:i')) ?> por <?= e(nombre_usuario($u)) ?></footer>
</article>
@endsection
