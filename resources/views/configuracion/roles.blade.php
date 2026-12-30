@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'configuracion'])

@section('contenido')
@php
echo config_encabezado('personal');
echo personal_vistas('roles');
@endphp
<section class="indicadores indicadores--4" aria-label="Resumen de accesos">
  <div class="indicador"><span class="indicador__valor"><?= $roles_activos ?></span><span>Roles activos</span><small><?= count($roles) - $roles_activos ?> inactivos</small></div>
  <div class="indicador"><span class="indicador__valor"><?= $total_personas ?></span><span>Personas con acceso</span></div>
  <div class="indicador"><span class="indicador__valor"><?= count($validas) ?></span><span>Permisos disponibles</span><small>en <?= count(matriz_permisos()) ?> módulos del hospital</small></div>
  <div class="indicador"><span class="indicador__valor indicador__valor--texto"><?= $ultimo_cambio ? e(fecha_hora($ultimo_cambio['creado_en'])) : '—' ?></span><span>Último cambio de permisos</span><small><?= $ultimo_cambio ? e($ultimo_cambio['rol'] . ' · por ' . ($ultimo_cambio['quien'] ?: '—')) : 'Sin cambios registrados' ?></small></div>
</section>

<div class="fila">
  <!-- ======================= Roles del hospital ======================= -->
  <aside class="lateral lateral--roles">
    <section class="tarjeta pila">
      <div class="separado"><div><h2>Roles del hospital</h2><span class="texto-tenue"><?= count($roles) ?> roles</span></div>
        <button class="btn btn--primario btn--chico" type="button" data-abrir="ventana-rol" data-rol='{}'><?= icono('mas') ?>Nuevo rol</button></div>
      <nav class="roles" aria-label="Roles">
        <?php foreach ($roles as $r): ?>
          <a class="rol<?= (int) $r['id'] === $rol_id ? ' activo' : '' ?><?= $r['activo'] ? '' : ' rol--inactivo' ?>" href="?rol=<?= (int) $r['id'] ?>&vista=<?= e($vista) ?>" style="--rol:<?= e($r['color']) ?>">
            <span class="rol__icono" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['nombre'], 0, 1))) ?></span>
            <span class="rol__texto"><b><?= e($r['nombre']) ?></b>
              <small><?= (int) $r['usuarios'] ?> usuario<?= $r['usuarios'] == 1 ? '' : 's' ?> · <?= $r['es_sistema'] ? count($validas) : (int) $r['permisos'] ?> permisos</small></span>
            <?php if ($r['es_sistema']): ?><span class="chip" title="Rol del sistema"><?= icono('candado') ?></span>
            <?php elseif (!$r['activo']): ?><span class="chip chip--peligro">Inactivo</span>
            <?php else: ?><span class="chip chip--ok">Activo</span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
    </section>
  </aside>

  <?php if ($rol): ?>
  <section class="ancho pila">
    <!-- ======================= Encabezado del rol ======================= -->
    <div class="tarjeta pila">
      <div class="separado separado--envuelve">
        <div class="en-linea">
          <span class="rol__icono rol__icono--grande" style="--rol:<?= e($rol['color']) ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($rol['nombre'], 0, 1))) ?></span>
          <div><h2><?= e($rol['nombre']) ?></h2><p class="descripcion"><?= e($rol['descripcion'] ?: 'Sin descripción.') ?></p></div>
        </div>
        <div class="en-linea">
          <?php if (!$bloqueado): ?>
            <button class="btn btn--chico" type="button" data-abrir="ventana-rol" data-rol="<?= e(json_encode(['rol_id' => $rol['id'], 'nombre' => $rol['nombre'], 'descripcion' => $rol['descripcion'], 'color' => $rol['color']], JSON_UNESCAPED_UNICODE)) ?>"><?= icono('lapiz') ?>Editar</button>
          <?php endif; ?>
          <button class="btn btn--chico" type="button" data-abrir="ventana-rol" data-rol="<?= e(json_encode(['nombre' => 'Copia de ' . $rol['nombre'], 'descripcion' => $rol['descripcion'], 'color' => $rol['color'], 'copiar_de' => $rol['id']], JSON_UNESCAPED_UNICODE)) ?>"><?= icono('mas') ?>Duplicar</button>
          <?php if (!$bloqueado): ?>
            <form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="rol_id" value="<?= (int) $rol['id'] ?>"><input type="hidden" name="vista" value="<?= e($vista) ?>">
              <button class="btn btn--chico<?= $rol['activo'] ? ' btn--peligro' : '' ?>"><?= $rol['activo'] ? 'Desactivar' : 'Activar' ?></button></form>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($bloqueado): ?><div class="alerta alerta--info">El Administrador siempre tiene acceso total y no se puede modificar. Así nunca se pierde el control del sistema.</div><?php endif; ?>
      <nav class="segmentos segmentos--chicos" aria-label="Vistas del rol">
        <a class="segmento<?= $vista === 'permisos' ? ' activo' : '' ?>" href="<?= e($tab('permisos')) ?>"><?= icono('llave') ?>Permisos <span class="chip"><?= count($tiene) ?>/<?= count($validas) ?></span></a>
        <a class="segmento<?= $vista === 'usuarios' ? ' activo' : '' ?>" href="<?= e($tab('usuarios')) ?>"><?= icono('pacientes') ?>Usuarios asignados <span class="chip"><?= count($personas) ?></span></a>
        <a class="segmento<?= $vista === 'historial' ? ' activo' : '' ?>" href="<?= e($tab('historial')) ?>"><?= icono('reloj') ?>Historial de cambios</a>
      </nav>
    </div>

    <?php if ($vista === 'permisos'): ?>
    <!-- ======================= Permisos ======================= -->
    <form method="post" class="pila" data-permisos-matriz>
      <?= csrf_campo() ?><input type="hidden" name="accion" value="permisos"><input type="hidden" name="rol_id" value="<?= (int) $rol['id'] ?>">
      <div class="pila">
        <?php if (!$bloqueado): ?><p class="texto-tenue">Aplica a todas las personas con este rol. Para dar o quitar algo solo a una persona usa <a href="<?= e(url('configuracion/permisos_persona')) ?>">Permisos por persona</a>.</p><?php endif; ?>
        <?php permisos_vista_previa($tiene, 'Así lo verá este rol', $bloqueado); ?>
        <?php permisos_editor(['modo' => 'rol', 'tiene' => $tiene, 'bloqueado' => $bloqueado]); ?>
        <?php if (!$bloqueado): ?>
          <div class="barra-guardar">
            <span class="texto-tenue" data-contador></span>
            <a class="btn btn--chico" href="<?= e($tab('permisos')) ?>">Descartar cambios</a>
            <button class="btn btn--primario">Guardar permisos</button>
          </div>
        <?php endif; ?>
      </div>
    </form>

    <?php elseif ($vista === 'usuarios'): ?>
    <!-- ======================= Usuarios asignados ======================= -->
    <section class="tarjeta pila">
      <div class="separado separado--envuelve">
        <div><h2>Usuarios con el rol <?= e($rol['nombre']) ?></h2><p class="descripcion">Cambia aquí el rol de una persona. Queda registrado en Auditoría.</p></div>
        <?php if ($otros && puede('config.personal') && ($soy_admin || !$bloqueado)): ?>
          <form method="post" class="en-linea">
            <?= csrf_campo() ?><input type="hidden" name="accion" value="asignar"><input type="hidden" name="rol_id" value="<?= (int) $rol['id'] ?>"><input type="hidden" name="nuevo_rol" value="<?= (int) $rol['id'] ?>"><input type="hidden" name="vista" value="usuarios">
            <select class="entrada entrada--chica" name="usuario_id" aria-label="Persona" required>
              <option value="">Agregar a una persona…</option>
              <?php foreach ($otros as $o): ?><option value="<?= (int) $o['id'] ?>"><?= e($o['nombre']) ?> (hoy: <?= e($o['rol']) ?>)</option><?php endforeach; ?>
            </select>
            <button class="btn btn--primario btn--chico"><?= icono('mas') ?>Asignar</button>
          </form>
        <?php endif; ?>
      </div>
      <div class="tabla-caja"><table class="tabla">
        <thead><tr><th scope="col">Persona</th><th scope="col">Usuario</th><th scope="col">Último acceso</th><th scope="col">Estado</th><th scope="col">Permisos propios</th><th scope="col">Cambiar a otro rol</th></tr></thead>
        <tbody>
        <?php foreach ($personas as $p): ?>
          <tr>
            <td><span class="persona"><?= $p['foto'] ? '<img class="avatar avatar--foto" src="' . e(url('usuarios/' . (int) $p['id'] . '/foto')) . '" alt="">' : '<span class="avatar">' . e(iniciales($p['nombre'], $p['apellidos'])) . '</span>' ?><b><?= e($p['completo']) ?></b></span></td>
            <td><?= e($p['usuario']) ?></td>
            <td><?= $p['ultimo_acceso'] ? e(fecha_hora($p['ultimo_acceso'])) : '<span class="texto-tenue">Nunca</span>' ?></td>
            <td><span class="chip <?= $p['activo'] ? 'chip--ok' : 'chip--peligro' ?>"><?= $p['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
            <td><?php if ($bloqueado): ?><span class="texto-tenue">Acceso total</span><?php else: ?><a class="btn btn--chico btn--suave" href="<?= e(url('configuracion/permisos_persona?u=' . (int) $p['id'])) ?>"><?= icono('llave') ?><?= $p['ajustes'] ? (int) $p['ajustes'] . ' ajuste' . ($p['ajustes'] > 1 ? 's' : '') : 'Como su rol' ?></a><?php endif; ?></td>
            <td>
              <?php if ((int) $p['id'] === (int) $u['id']): ?><span class="texto-tenue">Eres tú</span>
              <?php elseif (!puede('config.personal') || ($bloqueado && !$soy_admin)): ?><span class="texto-tenue">Sin permiso</span>
              <?php else: ?>
                <form method="post" class="en-linea en-linea--sin-salto">
                  <?= csrf_campo() ?><input type="hidden" name="accion" value="asignar"><input type="hidden" name="rol_id" value="<?= (int) $rol['id'] ?>"><input type="hidden" name="usuario_id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="vista" value="usuarios">
                  <select class="entrada entrada--chica" name="nuevo_rol" aria-label="Nuevo rol de <?= e($p['completo']) ?>">
                    <?php foreach ($todos_roles as $r): ?><option value="<?= (int) $r['id'] ?>"<?= (int) $r['id'] === $rol_id ? ' selected' : '' ?>><?= e($r['nombre']) ?></option><?php endforeach; ?>
                  </select>
                  <button class="btn btn--chico btn--suave">Cambiar</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$personas): ?><tr><td colspan="6" class="vacio">Nadie tiene este rol todavía.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>

    <?php else: ?>
    <!-- ======================= Historial de cambios ======================= -->
    <section class="tarjeta pila">
      <div class="separado"><div><h2>Historial de cambios del rol</h2><p class="descripcion">Quién cambió este rol, cuándo y qué cambió.</p></div>
        <?php if (puede('auditoria')): ?><a class="btn btn--chico" href="<?= e(url('configuracion/auditoria?modulo=' . urlencode('Roles y permisos') . '&desde=' . date('Y-m-d', strtotime('-1 year')))) ?>"><?= icono('huella') ?>Ver en Auditoría</a><?php endif; ?></div>
      <ol class="linea-tiempo">
        <?php foreach ($historial as $h): $d = auditoria_detalle($h); ?>
          <li>
            <div class="linea-tiempo__cabeza"><span class="chip <?= accion_tipo($h['accion']) === 'alerta' ? 'chip--rosa' : 'chip--primario' ?>"><?= e(accion_texto($h['accion'])) ?></span>
              <span class="texto-tenue"><?= e(fecha_hora($h['creado_en'])) ?> · <?= e($h['quien'] ?: '—') ?></span></div>
            <?php if (!empty($d['persona'])): ?><div>Persona: <b><?= e($d['persona']) ?></b></div><?php endif; ?>
            <?php if (!empty($d['copiado_de'])): ?><div>Copiado de: <b><?= e($d['copiado_de']) ?></b></div><?php endif; ?>
            <?php if (!empty($d['cambios'])): foreach ($d['cambios'] as $campo => [$a1, $a2]): ?><div><?= e(ucfirst($campo)) ?>: <del><?= e((string) ($a1 ?? '—')) ?></del> → <ins><?= e((string) ($a2 ?? '—')) ?></ins></div><?php endforeach; endif; ?>
            <?php foreach (['agregados' => 'chip--ok', 'quitados' => 'chip--peligro'] as $k => $c): if (!empty($d[$k])): ?>
              <div class="en-linea"><span class="texto-tenue"><?= $k === 'agregados' ? 'Agregó:' : 'Quitó:' ?></span><?php foreach ($d[$k] as $p): ?><span class="chip <?= $c ?>"><?= e(texto_permiso($p)) ?></span><?php endforeach; ?></div>
            <?php endif; endforeach; ?>
          </li>
        <?php endforeach; ?>
        <?php if (!$historial): ?><li class="texto-tenue">Sin cambios registrados para este rol.</li><?php endif; ?>
      </ol>
    </section>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>

<!-- Ventana: nuevo / editar / duplicar rol -->
<dialog class="ventana" id="ventana-rol">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="guardar_rol"><input type="hidden" name="rol_id" value="">
    <div class="separado"><h2 data-titulo-rol>Nuevo rol</h2><button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button></div>
    <div class="formulario">
      <div class="campo campo--completo"><label class="campo__etiqueta" for="r_nombre">Nombre del rol <span class="req">*</span></label>
        <input class="entrada" id="r_nombre" name="nombre" required maxlength="60" placeholder="Ejemplo: Jefa de enfermería"></div>
      <div class="campo campo--completo"><label class="campo__etiqueta" for="r_desc">Descripción</label>
        <input class="entrada" id="r_desc" name="descripcion" maxlength="200" placeholder="Para qué sirve este rol"></div>
      <div class="campo"><label class="campo__etiqueta" for="r_color">Color</label>
        <input class="entrada entrada--color" type="color" id="r_color" name="color" value="#1F63E0"></div>
      <div class="campo" data-solo-nuevo><label class="campo__etiqueta" for="r_copia">Copiar permisos de</label>
        <select class="entrada" id="r_copia" name="copiar_de"><option value="">Empezar sin permisos</option>
          <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"><?= e($r['nombre']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="en-linea en-linea--derecha"><button class="btn" type="button" data-cerrar>Cancelar</button><button class="btn btn--primario">Guardar</button></div>
  </form>
</dialog>
@endsection
