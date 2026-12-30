@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'configuracion'])

@section('contenido')
@php
echo config_encabezado('auditoria');
@endphp
<section class="tarjeta seguridad">
  <div class="seguridad__titulo">
    <span class="icono-grande"><?= icono('escudo') ?></span>
    <div>
      <h2>Auditoría y seguridad del sistema</h2>
      <p class="descripcion">Cada acción queda registrada con su usuario, fecha, IP y dispositivo.</p>
      <div class="en-linea">
        <span class="estado-vivo"><span class="estado-vivo__punto" aria-hidden="true"></span>Registro activo · no se puede modificar ni borrar</span>
        <?php if ($ultima): ?><span class="texto-tenue">Última actividad: <?= e(fecha_hora($ultima['creado_en'])) ?><?= $ultima['quien'] ? ' · ' . e($ultima['quien']) : '' ?> · <?= e(accion_texto($ultima['accion'])) ?></span><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="en-linea">
    <a class="btn" href="<?= e($enlace([])) ?>"><?= icono('reloj') ?>Actualizar</a>
    <?php if (puede('exportar')): ?><a class="btn btn--primario" href="<?= e($enlace(['exportar' => 1])) ?>"><?= icono('descargar') ?>Exportar</a><?php endif; ?>
  </div>
</section>

<?php foreach ($alertas as $al): ?>
  <div class="alerta alerta--peligro alerta--icono"><?= icono('alerta') ?><span><?= (int) $al['intentos'] ?> intentos fallidos de entrar desde la IP <b><?= e(ip_legible($al['ip'])) ?></b> en las últimas 24 horas<?= $al['usuarios'] ? ' (usuarios: ' . e($al['usuarios']) . ')' : '' ?>. Último: <?= e(fecha_hora($al['ultimo'])) ?>.
    <a href="<?= e($enlace(['q' => $al['ip'], 'accion' => 'login.fallido', 'desde' => date('Y-m-d', strtotime('-1 day')), 'hasta' => $hoy, 'p' => null])) ?>">Ver intentos</a></span></div>
<?php endforeach; ?>

<section class="indicadores" aria-label="Indicadores del periodo">
  <a class="indicador" href="<?= e($enlace(['tipo' => '', 'modulo' => '', 'accion' => '', 'p' => null])) ?>"><span class="indicador__valor"><?= number_format($ind['acciones']) ?></span><span>Acciones registradas</span></a>
  <div class="indicador"><span class="indicador__valor"><?= $ind['usuarios'] ?></span><span>Usuarios activos</span></div>
  <a class="indicador<?= $ind['sospechosos'] ? ' indicador--alerta' : '' ?>" href="<?= e($enlace(['accion' => 'login.fallido', 'p' => null])) ?>"><span class="indicador__valor"><?= $ind['sospechosos'] ?></span><span>Accesos sospechosos</span><small>IPs con 3 o más intentos fallidos</small></a>
  <a class="indicador<?= $ind['denegados'] ? ' indicador--aviso' : '' ?>" href="<?= e($enlace(['tipo' => 'alerta', 'modulo' => 'Seguridad', 'p' => null])) ?>"><span class="indicador__valor"><?= $ind['denegados'] ?></span><span>Accesos denegados</span><small>Sin permiso o contraseña incorrecta</small></a>
  <div class="indicador"><span class="indicador__valor"><?= $ind['cambios'] ?></span><span>Cambios importantes</span><small>Permisos, anulaciones, bajas, contraseñas</small></div>
  <a class="indicador" href="<?= e($enlace(['tipo' => 'imprimir', 'p' => null])) ?>"><span class="indicador__valor"><?= $ind['exportes'] ?></span><span>Exportaciones e impresiones</span></a>
</section>

<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <nav class="segmentos segmentos--chicos" aria-label="Periodo">
      <?php foreach ($rapidos as $txt => [$d1, $d2]): $act = $f['desde'] === $d1 && $f['hasta'] === $d2; ?>
        <a class="segmento<?= $act ? ' activo' : '' ?>" href="<?= e($enlace(['desde' => $d1, 'hasta' => $d2, 'p' => null])) ?>"><?= e($txt) ?></a>
      <?php endforeach; ?>
    </nav>
    <span class="texto-tenue"><?= number_format($total) ?> eventos del <?= e(fecha_corta($f['desde'])) ?> al <?= e(fecha_corta($f['hasta'])) ?></span>
  </div>

  <form class="filtros" method="get">
    <select class="entrada entrada--chica" name="usuario" aria-label="Usuario">
      <option value="">Usuario: todos</option>
      <?php foreach ($usuarios as $us): ?><option value="<?= (int) $us['id'] ?>"<?= $f['usuario'] === (int) $us['id'] ? ' selected' : '' ?>><?= e($us['nombre']) ?></option><?php endforeach; ?>
    </select>
    <select class="entrada entrada--chica" name="rol" aria-label="Rol">
      <option value="">Rol: todos</option>
      <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"<?= $f['rol'] === (int) $r['id'] ? ' selected' : '' ?>><?= e($r['nombre']) ?></option><?php endforeach; ?>
    </select>
    <select class="entrada entrada--chica" name="modulo" aria-label="Módulo">
      <option value="">Módulo: todos</option>
      <?php foreach (array_keys(modulos_auditoria()) as $m): ?><option<?= $f['modulo'] === $m ? ' selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
    </select>
    <select class="entrada entrada--chica" name="tipo" aria-label="Tipo de acción">
      <option value="">Acción: todas</option>
      <?php foreach (TIPOS_ACCION as $k => $txt): ?><option value="<?= e($k) ?>"<?= $f['tipo'] === $k ? ' selected' : '' ?>><?= e($txt) ?></option><?php endforeach; ?>
    </select>
    <input class="entrada entrada--chica" type="date" name="desde" value="<?= e($f['desde']) ?>" aria-label="Desde">
    <input class="entrada entrada--chica" type="date" name="hasta" value="<?= e($f['hasta']) ?>" aria-label="Hasta">
    <label class="buscador buscador--tabla"><?= icono('buscar') ?><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="IP, paciente o descripción…" aria-label="Buscar"></label>
    <?php if ($f['accion'] !== ''): ?><input type="hidden" name="accion" value="<?= e($f['accion']) ?>"><?php endif; ?>
    <button class="btn btn--primario btn--chico">Filtrar</button>
    <?php if ($hay_filtros): ?><a class="btn btn--chico" href="<?= e(url('configuracion/auditoria?desde=' . $f['desde'] . '&hasta=' . $f['hasta'])) ?>">Quitar filtros</a><?php endif; ?>
  </form>
  <?php if ($f['accion'] !== ''): ?><p class="texto-tenue">Mostrando solo: <span class="chip"><?= e(accion_texto($f['accion'])) ?></span></p><?php endif; ?>

  <div class="tabla-caja">
    <table class="tabla tabla--auditoria">
      <thead><tr>
        <th scope="col">Fecha y hora</th><th scope="col">Usuario</th><th scope="col">Módulo</th><th scope="col">Acción</th>
        <th scope="col">Registro</th><th scope="col">IP</th><th scope="col">Dispositivo</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Detalle</span></th>
      </tr></thead>
      <tbody>
      <?php foreach ($filas as $r):
        $det = auditoria_detalle($r);
        $disp = describir_dispositivo($r['dispositivo']);
        $modulo = modulo_de($r, $det);
        [$estado, $chip_estado] = estado_de($r['accion']);
        $etiqueta = NOMBRES_TABLA[$r['tabla']] ?? ($r['tabla'] ?: '');
        $nombre_reg = (string) ($det['registro'] ?? ($r['registro_id'] ? '#' . $r['registro_id'] : ''));
        $sobre = $etiqueta !== '' && mb_stripos($nombre_reg, $etiqueta) === 0 ? $nombre_reg : trim($etiqueta . ' ' . $nombre_reg);
        $liga = enlace_registro($r['tabla'], $r['registro_id'] ? (int) $r['registro_id'] : null);
        $persona = $r['usuario_id']
            ? ($r['foto'] ? '<img class="avatar avatar--foto" src="' . e(url('usuarios/' . (int) $r['usuario_id'] . '/foto')) . '" alt="">' : '<span class="avatar">' . e(iniciales((string) $r['nombre'], (string) $r['apellidos'])) . '</span>')
              . '<span><b>' . e($r['quien']) . '</b><small>' . e($r['rol_nombre'] ?? '') . '</small></span>'
            : '<span class="avatar avatar--gris">?</span><span><b>Sin sesión</b><small>' . (isset($det['usuario']) ? 'intentó: ' . e($det['usuario']) : '') . '</small></span>'; ?>
        <tr>
          <td class="nowrap"><b><?= e(date('d/m/Y', strtotime($r['creado_en']))) ?></b><br><span class="texto-tenue"><?= e(date('H:i:s', strtotime($r['creado_en']))) ?></span></td>
          <td><span class="persona"><?= $persona ?></span></td>
          <td><span class="texto-suave"><?= e($modulo) ?></span></td>
          <td><span class="chip <?= $chip[accion_tipo($r['accion'])] ?? '' ?>"><?= e(accion_texto($r['accion'])) ?></span></td>
          <td class="celda-registro"><?= $liga ? '<a href="' . e($liga) . '">' . e($sobre) . '</a>' : e($sobre ?: '—') ?></td>
          <td class="nowrap"><?= e(ip_legible($r['ip'])) ?></td>
          <td><span class="en-linea dispositivo"><?= icono($disp['tipo']) ?><span><?= e($disp['navegador']) ?><br><small class="texto-tenue"><?= e($disp['so']) ?></small></span></span></td>
          <td><span class="chip <?= $chip_estado ?>"><?= e($estado) ?></span></td>
          <td><button class="btn btn--chico btn--suave" type="button" data-evento="ev<?= (int) $r['id'] ?>"><?= icono('ojo') ?>Detalle</button>
            <template id="ev<?= (int) $r['id'] ?>">
              <div class="evento">
                <div class="evento__cabeza">
                  <span class="chip <?= $chip[accion_tipo($r['accion'])] ?? '' ?> chip--grande"><?= e(accion_texto($r['accion'])) ?></span>
                  <span class="chip <?= $chip_estado ?>"><?= e($estado) ?></span>
                </div>
                <dl class="datos">
                  <dt>Usuario</dt><dd><?= $r['usuario_id'] ? e($r['quien']) . ' (' . e($r['usuario']) . ')' : 'Sin sesión' . (isset($det['usuario']) ? ' · intentó con: ' . e($det['usuario']) : '') ?></dd>
                  <dt>Rol</dt><dd><?= e($r['rol_nombre'] ?? '—') ?></dd>
                  <dt>Fecha y hora</dt><dd><?= e(date('d/m/Y H:i:s', strtotime($r['creado_en']))) ?></dd>
                  <dt>Módulo</dt><dd><?= e($modulo) ?></dd>
                  <dt>Registro</dt><dd><?= $liga ? '<a href="' . e($liga) . '">' . e($sobre) . '</a>' : e($sobre ?: '—') ?></dd>
                  <dt>Dirección IP</dt><dd><?= e(ip_legible($r['ip'])) ?></dd>
                  <dt>Equipo</dt><dd><?= e(ucfirst($disp['tipo'])) ?> · <?= e($disp['so']) ?></dd>
                  <dt>Navegador</dt><dd><?= e($disp['navegador']) ?></dd>
                  <dt>Folio</dt><dd>#<?= (int) $r['id'] ?></dd>
                </dl>
                <?php $extra = detalle_html($det); if ($extra): ?><h3>Qué cambió</h3><?= $extra ?><?php endif; ?>
                <details class="detalle"><summary>Datos técnicos del navegador</summary><code class="ua"><?= e($r['dispositivo'] ?: 'No registrado') ?></code></details>
                <p class="texto-tenue">El nombre del equipo no se puede obtener: los navegadores no lo comparten por seguridad. Se identifica por IP, sistema y navegador.</p>
              </div>
            </template>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$filas): ?><tr><td colspan="9" class="vacio">No hay eventos con estos filtros.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($paginas > 1): ?>
    <nav class="paginas" aria-label="Páginas">
      <?php if ($pagina > 1): ?><a class="btn btn--chico" href="<?= e($enlace(['p' => $pagina - 1])) ?>">‹ Más recientes</a><?php endif; ?>
      <span class="texto-tenue">Página <?= $pagina ?> de <?= $paginas ?></span>
      <?php if ($pagina < $paginas): ?><a class="btn btn--chico" href="<?= e($enlace(['p' => $pagina + 1])) ?>">Más antiguos ›</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</section>

<!-- Panel lateral con el detalle del evento -->
<dialog class="panel-lateral" id="panel-evento" aria-labelledby="panel-evento-titulo">
  <div class="panel-lateral__cabeza"><h2 id="panel-evento-titulo">Detalle del evento</h2><button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button></div>
  <div class="panel-lateral__cuerpo" data-contenido></div>
</dialog>
@endsection
