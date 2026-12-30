@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'configuracion'])

@section('contenido')
@php
echo config_encabezado('personal');
echo personal_vistas('personas');
@endphp
<?php if ($sin_tabla): ?><div class="alerta alerta--peligro">Para dar o quitar permisos a una persona, ejecuta primero <b>database/15_permisos.sql</b> en Workbench.</div><?php endif; ?>

<div class="fila">
  <!-- ======================= Personas ======================= -->
  <aside class="lateral lateral--roles">
    <section class="tarjeta pila">
      <div><h2>Personal</h2><span class="texto-tenue">Elige a quién ajustar</span></div>
      <input class="entrada entrada--chica" type="search" placeholder="Buscar por nombre, usuario o rol…" aria-label="Buscar persona" data-filtrar-lista="lista-personas">
      <nav class="roles" id="lista-personas" aria-label="Personas">
        <?php foreach ($personas as $x): ?>
          <a class="rol<?= (int) $x['id'] === $persona_id ? ' activo' : '' ?>" href="?u=<?= (int) $x['id'] ?>" style="--rol:<?= e($x['color']) ?>"
             data-texto="<?= e(mb_strtolower($x['completo'] . ' ' . $x['usuario'] . ' ' . $x['rol'])) ?>">
            <span class="rol__icono" aria-hidden="true"><?= e(iniciales($x['nombre'], $x['apellidos'])) ?></span>
            <span class="rol__texto"><b><?= e($x['completo']) ?></b><small><?= e($x['rol']) ?> · <?= e($x['usuario']) ?></small></span>
            <?php if ($x['ajustes']): ?><span class="chip chip--primario" title="Tiene permisos distintos a su rol"><?= (int) $x['ajustes'] ?> ajuste<?= $x['ajustes'] > 1 ? 's' : '' ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
    </section>
  </aside>

  <?php if ($p): ?>
  <section class="ancho pila">
    <div class="tarjeta pila">
      <div class="separado separado--envuelve">
        <div class="en-linea">
          <span class="rol__icono rol__icono--grande" style="--rol:<?= e($p['rol_color']) ?>" aria-hidden="true"><?= e(iniciales($p['nombre'], $p['apellidos'])) ?></span>
          <div><h2><?= e($p['completo']) ?></h2>
            <p class="descripcion">Rol <b><?= e($p['rol_nombre']) ?></b> · <?= count($del_rol) ?> permisos del rol
              <?php $nd = count(array_filter($ajustes, fn($e) => $e === 'dar')); $nq = count($ajustes) - $nd; ?>
              <?= $nd ? ' · <span class="chip chip--ok">+' . $nd . ' dados</span>' : '' ?><?= $nq ? ' <span class="chip chip--peligro">−' . $nq . ' quitados</span>' : '' ?></p></div>
        </div>
        <div class="en-linea">
          <?php if (puede('config.personal')): ?><a class="btn btn--chico" href="<?= e(url('configuracion?s=personal&ver=' . (int) $p['id'])) ?>#ficha"><?= icono('usuario') ?>Ficha</a><?php endif; ?>
          <a class="btn btn--chico" href="<?= e(url('configuracion/roles?rol=' . (int) $p['rol_id'])) ?>"><?= icono('llave') ?>Permisos del rol</a>
          <?php if ($ajustes && !$bloqueado): ?>
            <form method="post"><?= csrf_campo() ?><input type="hidden" name="usuario_id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="accion" value="limpiar">
              <button class="btn btn--chico btn--suave" onclick="return confirm('¿Dejar a esta persona exactamente con los permisos de su rol?')">Quitar ajustes</button></form>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($es_admin): ?><div class="alerta alerta--info">El Administrador siempre tiene acceso total; no lleva ajustes por persona.</div>
      <?php elseif ((int) $p['id'] === (int) $u['id'] && !$soy_admin): ?><div class="alerta alerta--aviso">Son tus propios permisos: puedes verlos, pero otra persona debe cambiarlos.</div>
      <?php else: ?><p class="texto-tenue">Haz clic en una celda para <b>dar</b> un permiso que su rol no trae o <b>quitar</b> uno que sí trae; otro clic la regresa a como su rol. Si después cambias su rol, los ajustes se conservan.</p><?php endif; ?>
    </div>

    <form method="post" class="pila" data-permisos-matriz>
      <?= csrf_campo() ?><input type="hidden" name="usuario_id" value="<?= (int) $p['id'] ?>">
      <div class="pila">
        <?php permisos_vista_previa($efectivos, 'Así lo verá ' . $p['nombre'], $es_admin); ?>
        <?php permisos_editor(['modo' => 'persona', 'tiene' => $del_rol, 'ajustes' => $ajustes, 'bloqueado' => $bloqueado]); ?>
        <?php if (!$bloqueado): ?>
          <div class="barra-guardar">
            <span class="texto-tenue" data-contador></span>
            <a class="btn btn--chico" href="?u=<?= (int) $p['id'] ?>">Descartar cambios</a>
            <button class="btn btn--primario">Guardar permisos de <?= e($p['nombre']) ?></button>
          </div>
        <?php endif; ?>
        <?php if ($historial): ?>
          <details class="tarjeta pp-historial">
            <summary><b>Últimos cambios de permisos de <?= e($p['nombre']) ?></b></summary>
            <ul>
              <?php foreach ($historial as $h): $d = auditoria_detalle($h); ?>
                <li><b><?= e(fecha_hora($h['creado_en'])) ?> · <?= e($h['quien'] ?: '—') ?></b>
                  <?php foreach (['agregados' => '+', 'quitados' => '−', 'como_su_rol' => '='] as $k => $sig): foreach ($d[$k] ?? [] as $x): ?><small><?= $sig ?> <?= e(texto_permiso($x)) ?></small><?php endforeach; endforeach; ?></li>
              <?php endforeach; ?>
            </ul>
          </details>
        <?php endif; ?>
      </div>
    </form>
  </section>
  <?php else: ?>
    <section class="ancho tarjeta vacio"><h2>No hay personal activo</h2></section>
  <?php endif; ?>
</div>
@endsection
