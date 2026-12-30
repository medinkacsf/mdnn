@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'administrativo'])

@section('contenido')
@php
admin_encabezado('pacientes');
@endphp
<section class="tarjeta ficha">
  <div class="ficha__cabeza">
    <span class="ficha__foto ficha__foto--iniciales"><?= e(iniciales($p['nombre'], $p['primer_apellido'])) ?></span>
    <div class="ficha__titulo">
      <h2><?= e(nombre_paciente($p)) ?></h2>
      <div class="en-linea">
        <span class="chip chip--primario chip--grande">Expediente <?= e($p['expediente']) ?></span>
        <span class="texto-suave"><?= e(edad($p['fecha_nacimiento'])) ?> años · <?= e(sexo_texto($p['sexo'])) ?> · <?= count($atenciones) ?> atencion<?= count($atenciones) === 1 ? '' : 'es' ?></span>
        <?php if ($p['alergias']): ?><span class="chip chip--peligro chip--grande"><?= icono('alerta') ?>Alergia: <?= e($p['alergias']) ?></span><?php endif; ?>
        <?php if ($activa): ?><span class="chip chip--ok chip--grande">Activo · atención #<?= (int) $activa['id'] ?> · <?= e(TIPOS_ATENCION[$activa['tipo']]) ?><?= $activa['cama'] ? ' · cama ' . e($activa['cama']) : '' ?></span><?php endif; ?>
      </div>
    </div>
    <div class="en-linea">
      <?php if (puede('admision.registrar')): ?>
        <button class="btn" type="button" data-abrir-ventana="ventana-paciente"><?= icono('lapiz') ?>Editar ficha</button>
        <?php if (!$activa): ?><a class="btn btn--primario" href="<?= e(url('administrativo/pacientes/nuevo?p=' . $pid)) ?>"><?= icono('mas') ?>Nuevo ingreso con este expediente</a><?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="ficha__cuerpo">
    <div class="pila">
      <h3>Ficha de identificación</h3>
      <dl class="datos">
        <dt>Nacimiento</dt><dd><?= e(fecha_corta($p['fecha_nacimiento'])) ?><?= $p['estado_nacimiento'] ? ' · ' . e($p['estado_nacimiento']) : '' ?></dd>
        <dt>CURP</dt><dd><?= e($p['curp'] ?: '—') ?></dd>
        <dt>Estado civil</dt><dd><?= e($p['estado_civil'] ?: '—') ?></dd>
        <dt>Religión</dt><dd><?= e($p['religion'] ?: '—') ?></dd>
        <dt>Ocupación</dt><dd><?= e($p['ocupacion'] ?: '—') ?></dd>
        <?php if (array_key_exists('formacion', $p)): ?>
        <dt>Escolaridad</dt><dd><?= e(($p['escolaridad'] !== null ? (escolaridades_catalogo()[(int) $p['escolaridad']][0] ?? '') : '') . ($p['formacion'] && ($p['escolaridad'] === null || (escolaridades_catalogo()[(int) $p['escolaridad']][1] ?? 1) > 1) ? ' · ' . $p['formacion'] : '') ?: '—') ?></dd>
        <?php if ($p['indigena']): ?><dt>Indígena</dt><dd><?= e(['SI' => 'Se considera indígena', 'NO' => 'No', 'NE' => 'No respondió'][$p['indigena']] ?? '') ?><?php
          if ($p['indigena'] === 'SI' && $p['habla_lengua_indigena']): $len = $p['lengua_indigena'] ?? null;
            echo ' · ' . e($p['habla_lengua_indigena'] === 'SI' ? 'Habla ' . mb_convert_case((string) $len, MB_CASE_TITLE) : 'No habla lengua indígena'); endif; ?></dd><?php endif; ?>
        <?php endif; ?>
        <dt>Domicilio</dt><dd><?= e(implode(', ', array_filter([$p['domicilio'] ?? null, $p['colonia'] ?? null, $p['localidad'] ?? null, $p['municipio'] ?? null, $p['estado_residencia'] ?? null, !empty($p['codigo_postal']) ? 'C.P. ' . $p['codigo_postal'] : null])) ?: '—') ?></dd>
        <dt>Teléfono</dt><dd><?= e($p['telefono'] ?: '—') ?></dd>
        <dt>Correo</dt><dd><?= e($p['correo'] ?: '—') ?></dd>
      </dl>
    </div>
    <div class="pila">
      <h3>Responsable</h3>
      <dl class="datos">
        <dt>Nombre</dt><dd><?= e($p['responsable_nombre'] ?: '—') ?></dd>
        <dt>Parentesco</dt><dd><?= e($p['responsable_parentesco'] ?: '—') ?></dd>
        <dt>Teléfono</dt><dd><?= e($p['responsable_telefono'] ?: '—') ?></dd>
      </dl>
      <h3>Registro</h3>
      <dl class="datos">
        <dt>Alta del expediente</dt><dd><?= e(fecha_corta($p['creado_en'])) ?></dd>
        <dt>Registrado</dt><dd><?= $p['creado_en'] ? e(fecha_hora($p['creado_en'])) : '—' ?></dd>
        <?php if (puede('caja')): ?><dt>Saldo pendiente</dt><dd class="<?= $saldo_total > 0 ? 'texto-peligro negritas' : '' ?>"><?= dinero($saldo_total) ?></dd><?php endif; ?>
      </dl>
    </div>
  </div>
</section>

<section class="tarjeta pila">
  <h2>Historial de atenciones</h2>
  <p class="descripcion">Cada vez que el paciente llega al hospital se abre una atención con su propio id. Las notas, signos, cargos y pagos van ligados a ella.</p>
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Id atención</th><th scope="col">Tipo</th><th scope="col">Ingreso</th><th scope="col">Egreso</th><th scope="col">Motivo</th><th scope="col">Médico</th>
      <th scope="col">Notas</th><?php if (puede('caja')): ?><th scope="col" class="num">Saldo</th><?php endif; ?><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
    <tbody>
    <?php foreach ($atenciones as $a): ?>
      <tr>
        <td><span class="chip chip--grande">#<?= (int) $a['id'] ?></span></td>
        <td><?= e(TIPOS_ATENCION[$a['tipo']] ?? $a['tipo']) ?><br>
          <?= $a['estado'] === 'activa' ? '<span class="chip chip--ok">Activa' . ($a['cama'] ? ' · ' . e($a['cama']) : '') . '</span>' : '<span class="chip">' . e(MOTIVOS_ALTA[$a['motivo_alta']] ?? ucfirst($a['estado'])) . '</span>' ?>
          <?= $a['cuenta_estado'] === 'cerrada' ? '<span class="chip">Cuenta cerrada</span>' : '' ?></td>
        <td class="nowrap"><?= e(fecha_hora($a['ingreso_en'])) ?></td>
        <td class="nowrap"><?= $a['alta_en'] ? e(fecha_hora($a['alta_en'])) : '—' ?></td>
        <td><?= e($a['motivo'] ?: '—') ?></td>
        <td><?= e($a['medico'] ?: '—') ?><?= $a['especialidad'] ? '<br><small class="texto-tenue">' . e($a['especialidad']) . '</small>' : '' ?></td>
        <td><?= (int) $a['notas'] ?></td>
        <?php if (puede('caja')): ?><td class="num <?= (float) $a['saldo'] > 0 ? 'texto-peligro' : '' ?>"><?= dinero($a['saldo']) ?></td><?php endif; ?>
        <td class="num"><span class="en-linea en-linea--derecha">
          <?php if (puede('expediente') && $a['tipo'] !== 'externo'): ?><a class="btn btn--chico" href="<?= e(url('expediente?a=' . (int) $a['id'])) ?>"><?= icono('nota') ?>Expediente</a><?php endif; ?>
          <?php if (puede('caja')): ?><a class="btn btn--chico" href="<?= e(url('administrativo/cuentas/cuenta?a=' . (int) $a['id'])) ?>"><?= icono('caja') ?>Cuenta</a><?php endif; ?>
          <a class="btn btn--chico btn--suave" href="<?= e(url('administrativo/documentos/hoja_frontal?a=' . (int) $a['id'])) ?>"><?= icono('imprimir') ?>Hoja frontal</a>
        </span></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$atenciones): ?><tr><td colspan="9" class="vacio">Este paciente todavía no tiene atenciones.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>

<?php if (puede('admision.registrar')): ?>
<dialog class="ventana ventana--ancha" id="ventana-paciente">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="editar"><input type="hidden" name="p" value="<?= $pid ?>">
    <div class="separado"><h2>Editar ficha · Exp. <?= e($p['expediente']) ?></h2><button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button></div>
    <div class="formulario formulario--3">
      @include('administrativo.campos_paciente', ['paciente' => $p])
    </div>
    <p class="texto-tenue">Los cambios quedan registrados en Auditoría con el valor anterior y el nuevo.</p>
    <div class="en-linea en-linea--derecha"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn btn--primario">Guardar cambios</button></div>
  </form>
</dialog>
<?php endif; ?>
@endsection
