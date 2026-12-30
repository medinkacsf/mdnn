<?php
// Resultados de un área: consultar, ver, corregir o quitar un resultado.
// Variables: $area, $info, $aqui
$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-d', strtotime('-30 days'));
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
$q = trim($_GET['q'] ?? '');
$estado = in_array($_GET['estado'] ?? '', ['resultado', 'cancelado'], true) ? $_GET['estado'] : 'resultado';
$params = [$area, $estado, $desde, $hasta];
$sql = estudios_sql() . " WHERE e.tipo = ? AND e.estado = ? AND DATE(IFNULL(e.resultado_en, e.solicitado_en)) BETWEEN ? AND ?";
if ($q !== '') {
    $sql .= " AND (CONCAT(p.nombre, ' ', p.primer_apellido, ' ', IFNULL(p.segundo_apellido, '')) LIKE ? OR p.expediente LIKE ? OR e.descripcion LIKE ? OR c.numero LIKE ?)";
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
$filas = filas($sql . ' ORDER BY IFNULL(e.resultado_en, e.solicitado_en) DESC, e.id DESC LIMIT 300', $params);
$cap = puede("estudios.$area.capturar");
$anula = puede("estudios.$area.anular");
$banco = $area === 'banco_sangre';
?>
<section class="tarjeta pila">
  <form class="filtros est-filtros" method="get">
    <input type="hidden" name="a" value="<?= e($area) ?>"><input type="hidden" name="v" value="resultados">
    <label class="campo"><span class="campo__etiqueta">Buscar</span><input class="entrada" type="search" name="q" value="<?= e($q) ?>" placeholder="Paciente, expediente, cama o estudio"></label>
    <label class="campo"><span class="campo__etiqueta">Desde</span><input class="entrada" type="date" name="desde" value="<?= e($desde) ?>"></label>
    <label class="campo"><span class="campo__etiqueta">Hasta</span><input class="entrada" type="date" name="hasta" value="<?= e($hasta) ?>"></label>
    <label class="campo"><span class="campo__etiqueta">Mostrar</span><select class="entrada" name="estado"><option value="resultado"<?= $estado === 'resultado' ? ' selected' : '' ?>><?= $banco ? 'Atendidas' : 'Con resultado' ?></option><option value="cancelado"<?= $estado === 'cancelado' ? ' selected' : '' ?>>Canceladas</option></select></label>
    <button class="btn btn--primario"><?= icono('buscar') ?>Buscar</button>
  </form>
  <div class="separado"><h2><?= e($info[4]) ?></h2><span class="chip"><?= count($filas) ?><?= count($filas) === 300 ? '+' : '' ?></span></div>
  <?php if (!$filas): ?>
    <div class="md-vacio"><span class="md-vacio__icono"><?= icono($info[1]) ?></span><h3>Sin registros</h3><p class="texto-tenue">No hay estudios con esos filtros.</p></div>
  <?php else: ?>
  <div class="tabla-caja">
    <table class="tabla est-tabla">
      <thead><tr><th scope="col">Hab</th><th scope="col">Paciente</th><th scope="col">Fecha solicitud</th><th scope="col">Solicitante</th><th scope="col">Estudio</th>
        <th scope="col" class="centro">Solicitud</th><th scope="col" class="centro">Ver</th><?php if ($cap && $estado === 'resultado'): ?><th scope="col" class="centro">Editar</th><?php endif; ?><?php if ($anula && $estado === 'resultado'): ?><th scope="col" class="centro">Quitar</th><?php endif; ?>
        <th scope="col"><?= $estado === 'cancelado' ? 'Motivo' : 'Fecha de resultados' ?></th><th scope="col"><?= $estado === 'cancelado' ? '' : 'Atendió solicitud' ?></th></tr></thead>
      <tbody>
      <?php foreach ($filas as $x): $etq = $x['descripcion'] . ' · ' . $x['paciente']; ?>
        <tr>
          <td><b><?= e($x['cama'] ?: '—') ?></b></td>
          <td><b><?= e(mb_strtoupper($x['paciente'])) ?></b><small class="texto-tenue">Exp. <?= e($x['expediente']) ?></small></td>
          <td><?= e(fecha_hora($x['solicitado_en'])) ?></td>
          <td><?= e($x['solicito']) ?></td>
          <td class="est-col-estudio"><b><?= e($x['descripcion']) ?></b><?php if ($x['resultado_texto']): ?><small class="texto-tenue est-corto"><?= e(mb_strimwidth($x['resultado_texto'], 0, 120, '…')) ?></small><?php endif; ?></td>
          <td class="centro"><?php if ($x['solicitud_id']): ?><a class="btn-icono" href="<?= e(url('estudios/solicitud?s=' . (int) $x['solicitud_id'])) ?>" target="_blank" rel="noopener" title="Imprimir solicitud" aria-label="Imprimir solicitud"><?= icono('recibo') ?></a><?php endif; ?></td>
          <td class="centro"><?php if ($estado === 'resultado'): ?><a class="btn-icono btn-icono--primario" href="<?= e(url('estudios/solicitud?e=' . (int) $x['id'])) ?>" target="_blank" rel="noopener" title="Ver e imprimir resultado" aria-label="Ver resultado"><?= icono('ojo') ?></a><?php endif; ?></td>
          <?php if ($cap && $estado === 'resultado'): ?>
            <td class="centro"><button type="button" class="btn-icono" title="Corregir resultado" aria-label="Corregir resultado" data-abrir-ventana="v-resultado"
              data-valores="<?= e(json_encode(['id' => $x['id'], '_estudio' => $etq, 'resultado_texto' => $banco ? '' : $x['resultado_texto'], '_archivo' => (bool) $x['resultado_archivo']], JSON_UNESCAPED_UNICODE)) ?>"><?= icono('lapiz') ?></button></td>
          <?php endif; ?>
          <?php if ($anula && $estado === 'resultado'): ?>
            <td class="centro"><button type="button" class="btn-icono btn-icono--peligro" title="Quitar resultado" aria-label="Quitar resultado" data-abrir-ventana="v-quitar" data-valores="<?= e(json_encode(['id' => $x['id'], '_estudio' => $etq], JSON_UNESCAPED_UNICODE)) ?>"><?= icono('basura') ?></button></td>
          <?php endif; ?>
          <td><?= $estado === 'cancelado' ? e($x['motivo_cancelado'] ?: '—') : e($x['resultado_en'] ? fecha_hora($x['resultado_en']) : '—') ?></td>
          <td><?= $estado === 'cancelado' ? '' : e($x['informo'] ?: '—') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<?php if ($cap): ?>
<dialog class="ventana" id="v-resultado" aria-labelledby="v-resultado-t">
  <form method="post" enctype="multipart/form-data" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="resultado"><input type="hidden" name="id">
    <div><h2 id="v-resultado-t">Corregir resultado</h2><p class="texto-tenue" data-mostrar="_estudio"></p></div>
    <?php if ($banco): ?>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">Unidades entregadas <span class="req">*</span></span><input class="entrada" type="number" name="unidades_entregadas" min="1" max="20" required></label>
        <label class="campo"><span class="campo__etiqueta">Folios / sello de calidad</span><input class="entrada" name="folios" maxlength="150"></label>
      </div>
      <label class="campo"><span class="campo__etiqueta">Observaciones</span><textarea class="entrada" name="resultado_texto" rows="3"></textarea></label>
    <?php else: ?>
      <label class="campo"><span class="campo__etiqueta">Resultado / interpretación</span><textarea class="entrada" name="resultado_texto" rows="8"></textarea></label>
    <?php endif; ?>
    <label class="campo"><span class="campo__etiqueta">Reemplazar archivo (opcional)</span><input class="entrada" type="file" name="archivo" accept="application/pdf,image/png,image/jpeg,image/webp"></label>
    <p class="texto-tenue" data-si="_archivo">Ya tiene un archivo; si no eliges otro, se conserva.</p>
    <p class="texto-tenue">El texto anterior queda guardado en Auditoría.</p>
    <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Cancelar</button><button class="btn btn--primario"><?= icono('check') ?>Guardar corrección</button></div>
  </form>
</dialog>
<?php endif; ?>
<?php if ($anula): ?>
<dialog class="ventana" id="v-quitar" aria-labelledby="v-quitar-t">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="quitar"><input type="hidden" name="id">
    <div><h2 id="v-quitar-t">Quitar resultado</h2><p class="texto-tenue" data-mostrar="_estudio"></p></div>
    <div class="alerta alerta--aviso">El estudio regresa a pendiente para volver a capturarlo. El resultado anterior queda guardado en Auditoría.</div>
    <label class="campo"><span class="campo__etiqueta">Motivo <span class="req">*</span></span><input class="entrada" name="motivo" required minlength="5" maxlength="255" placeholder="Se capturó en el paciente equivocado, valores erróneos…"></label>
    <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Regresar</button><button class="btn btn--peligro">Quitar resultado</button></div>
  </form>
</dialog>
<?php endif;
