<?php
// Catálogo de estudios de Laboratorio (laboratorio, banco de sangre, patología) o de Imagenología.
// Variables: $areas_cat, $area
$tipo_cat = isset($areas_cat[$_GET['t'] ?? '']) ? $_GET['t'] : (isset($areas_cat[$area]) ? $area : array_key_first($areas_cat));
$lista = filas('SELECT c.*, s.nombre AS servicio, s.precio_1 AS precio_hospitalizado FROM ' . est_catalogo_vista('c') . ' LEFT JOIN ' . T_SERVICIOS . ' s ON s.id = c.servicio_id
                 WHERE c.tipo = ? ORDER BY c.activo DESC, c.grupo, c.nombre', [$tipo_cat]);
$servicios = filas('SELECT id, clave, nombre FROM ' . T_SERVICIOS . ' x_T_SERVICIOS WHERE activo = 1 ORDER BY nombre');
$usos = [];
foreach (filas('SELECT catalogo_id, COUNT(*) n FROM ' . est_vista('estudios') . ' WHERE catalogo_id IS NOT NULL GROUP BY catalogo_id') as $r) $usos[$r['catalogo_id']] = (int) $r['n'];
?>
<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <?php if (count($areas_cat) > 1): ?>
      <nav class="segmentos segmentos--chicos" aria-label="Área">
        <?php foreach ($areas_cat as $k => $x): ?><a class="segmento<?= $k === $tipo_cat ? ' activo' : '' ?>" href="?a=<?= e($area) ?>&v=catalogo&t=<?= e($k) ?>"><?= icono($x[1]) ?><?= e($x[0]) ?></a><?php endforeach; ?>
      </nav>
    <?php else: ?><h2><?= e($areas_cat[$tipo_cat][0]) ?></h2><?php endif; ?>
    <div class="en-linea">
      <input class="entrada entrada--chica" type="search" placeholder="Buscar en el catálogo…" aria-label="Buscar en el catálogo" data-filtrar-lista="cat-lista">
      <?php if (puede('exportar')): ?><a class="btn btn--chico" href="?a=<?= e($area) ?>&v=catalogo&t=<?= e($tipo_cat) ?>&exportar=1"><?= icono('descargar') ?>Excel</a><?php endif; ?>
      <button type="button" class="btn btn--primario btn--chico" data-abrir-ventana="v-catalogo" data-valores="<?= e(json_encode(['id' => '', 'tipo' => $tipo_cat, 'grupo' => '', 'nombre' => '', 'muestra' => '', 'preparacion' => '', 'servicio_id' => '', '_titulo' => 'Nuevo estudio'], JSON_UNESCAPED_UNICODE)) ?>"><?= icono('mas') ?>Nuevo estudio</button>
    </div>
  </div>
  <div class="tabla-caja">
    <table class="tabla">
      <thead><tr><th scope="col">Grupo</th><th scope="col">Estudio</th><th scope="col">Se carga a la cuenta como</th><th scope="col" class="num">Solicitados</th><th scope="col">Estado</th><th scope="col"></th></tr></thead>
      <tbody id="cat-lista">
        <?php foreach ($lista as $c): ?>
          <tr data-texto="<?= e(mb_strtolower($c['grupo'] . ' ' . $c['nombre'])) ?>"<?= $c['activo'] ? '' : ' class="fila--inactiva"' ?>>
            <td><?= e($c['grupo']) ?></td>
            <td><b><?= e($c['nombre']) ?></b></td>
            <td><?= (float) $c['precio_hospitalizado'] > 0 ? dinero($c['precio_hospitalizado']) : '<span class="texto-tenue">Sin precio en el catálogo</span>' ?></td>
            <td class="num"><?= $usos[$c['id']] ?? 0 ?></td>
            <td><span class="chip <?= $c['activo'] ? 'chip--ok' : 'chip--peligro' ?>"><?= $c['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
            <td class="en-linea">
              <button type="button" class="btn-icono" title="Editar" aria-label="Editar <?= e($c['nombre']) ?>" data-abrir-ventana="v-catalogo"
                data-valores="<?= e(json_encode(['id' => $c['id'], 'tipo' => $tipo_cat, 'grupo' => $c['grupo'], 'nombre' => $c['nombre'], 'muestra' => $c['muestra'], 'preparacion' => $c['preparacion'], 'servicio_id' => $c['servicio_id'], '_titulo' => 'Editar estudio'], JSON_UNESCAPED_UNICODE)) ?>"><?= icono('lapiz') ?></button>
              <form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="tipo" value="<?= e($tipo_cat) ?>"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button class="btn btn--chico btn--suave"><?= $c['activo'] ? 'Desactivar' : 'Activar' ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$lista): ?><tr><td colspan="7" class="vacio">Sin estudios en el catálogo.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<dialog class="ventana" id="v-catalogo" aria-labelledby="v-catalogo-t">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="id"><input type="hidden" name="tipo">
    <h2 id="v-catalogo-t" data-mostrar="_titulo">Estudio</h2>
    <div class="md-dos">
      <label class="campo"><span class="campo__etiqueta">Nombre <span class="req">*</span></span><input class="entrada" name="nombre" required maxlength="150"></label>
      <label class="campo"><span class="campo__etiqueta">Grupo</span><input class="entrada" name="grupo" maxlength="60" placeholder="Hematología, Química, Rayos X…" list="grupos-cat"></label>
    </div>
    <datalist id="grupos-cat"><?php foreach (array_unique(array_column($lista, 'grupo')) as $g): ?><option value="<?= e($g) ?>"><?php endforeach; ?></datalist>
    <p class="texto-tenue">El estudio es un servicio del catálogo (cat_servicios): su precio se pone en Configuración › Servicios y es lo que se carga a la cuenta.</p>
    <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Cancelar</button><button class="btn btn--primario"><?= icono('check') ?>Guardar</button></div>
  </form>
</dialog>

<?php // ------------------------------------------------------------ Paquetes de estudios (paquetes_labo)
$paquetes = est_paquetes($tipo_cat);
$activos_area = array_values(array_filter($lista, fn($c) => $c['activo']));
$edit = isset($_GET['paquete']) ? ($paquetes[$_GET['paquete']] ?? null) : null;
$marcados = $edit ? array_column($edit['estudios'], 'id') : [];
?>
<div class="fila">
  <section class="tarjeta ancho pila">
    <div class="separado"><h2>Paquetes de <?= e(mb_strtolower($areas_cat[$tipo_cat][0])) ?></h2><span class="chip"><?= count($paquetes) ?></span></div>
    <p class="texto-tenue">Un paquete junta varios estudios (por ejemplo, perfil preoperatorio). El médico lo marca y se piden todos sus estudios.</p>
    <?php if (!$paquetes): ?><p class="vacio">Todavía no hay paquetes.</p><?php endif; ?>
    <div class="f-paquetes">
    <?php foreach ($paquetes as $pq): ?>
      <article class="f-paquete">
        <div class="separado"><div><b><?= e($pq['nombre']) ?></b><br><small class="texto-tenue"><?= e($pq['clave']) ?> · <?= count($pq['estudios']) ?> estudios · <?= dinero($pq['precio']) ?></small></div></div>
        <ul><?php foreach ($pq['estudios'] as $x): ?><li class="<?= $x['activo'] ? '' : 'texto-tenue' ?>"><?= e($x['nombre']) ?><?= $x['activo'] ? '' : ' (inactivo)' ?></li><?php endforeach; ?></ul>
        <div class="en-linea"><a class="btn btn--chico" href="?a=<?= e($area) ?>&v=catalogo&t=<?= e($tipo_cat) ?>&paquete=<?= e(urlencode($pq['nombre'])) ?>#paquete"><?= icono('lapiz') ?>Editar</a>
          <form method="post" onsubmit="return confirm('¿Eliminar el paquete?')"><?= csrf_campo() ?><input type="hidden" name="accion" value="paquete_borrar"><input type="hidden" name="tipo" value="<?= e($tipo_cat) ?>"><input type="hidden" name="nombre" value="<?= e($pq['nombre']) ?>"><button class="btn btn--chico btn--suave">Eliminar</button></form></div>
      </article>
    <?php endforeach; ?>
    </div>
  </section>
  <aside class="lateral"><form method="post" class="tarjeta pila" id="paquete">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="paquete_guardar"><input type="hidden" name="tipo" value="<?= e($tipo_cat) ?>"><input type="hidden" name="anterior" value="<?= e($edit['nombre'] ?? '') ?>">
    <h3><?= icono('maletin') ?><?= $edit ? 'Editar paquete' : 'Nuevo paquete' ?></h3>
    <div class="md-dos"><label class="campo"><span class="campo__etiqueta">Nombre</span><input class="entrada" name="nombre" value="<?= e($edit['nombre'] ?? '') ?>" maxlength="50" required></label>
      <label class="campo"><span class="campo__etiqueta">Clave</span><input class="entrada" name="clave" value="<?= e($edit['clave'] ?? '') ?>" maxlength="30"></label></div>
    <input class="entrada entrada--chica" type="search" placeholder="Buscar estudio…" aria-label="Buscar estudio" data-filtrar-lista="paq-lista">
    <div class="md-sol-catalogo" id="paq-lista">
      <?php foreach ($activos_area as $c): ?><label data-texto="<?= e(mb_strtolower($c['grupo'] . ' ' . $c['nombre'])) ?>"><input type="checkbox" name="estudios[]" value="<?= (int) $c['id'] ?>"<?= in_array((int) $c['id'], $marcados, true) ? ' checked' : '' ?>><span><?= e($c['nombre']) ?><small><?= e($c['grupo']) ?></small></span></label><?php endforeach; ?>
    </div>
    <div class="en-linea en-linea--derecha"><?php if ($edit): ?><a class="btn" href="?a=<?= e($area) ?>&v=catalogo&t=<?= e($tipo_cat) ?>">Cancelar</a><?php endif; ?><button class="btn btn--primario"><?= icono('check') ?>Guardar paquete</button></div>
  </form></aside>
</div>
