<?php
// Solicitud de estudios desde el panel del paciente (lo usan Médico y Enfermería):
// pedir laboratorio, imagen, patología o banco de sangre y ver sus resultados
// (NOM-004 numeral 9.2: fecha, estudio, problema clínico en estudio y quién solicita).
// Lo recibe el área en Laboratorio e Imagen.
// Variables: $p, $a, $u, $ruta, $s y las funciones $inicio() / $fin() del módulo; $es_enfermeria.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    requiere_permiso('estudios.solicitar');
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'solicitar') {
            $ind = null;
            if (!empty($es_enfermeria)) {
                // Enfermería solicita por indicación de un médico (queda registrado quién lo indicó)
                $ind = (int) ($_POST['indicado_por'] ?? 0);
                if (!$ind || !in_array($ind, array_map('intval', array_column(medicos_activos(), 'id')), true)) throw new RuntimeException('Elige qué médico indicó el estudio.');
            }
            $sid = estudios_solicitar($p, $_POST, (int) $u['id'], $ind);
            avisar('ok', 'Solicitud enviada a ' . AREAS_ESTUDIO[$_POST['tipo']][0] . '.');
        } elseif ($accion === 'cancelar') {
            $e = fila("SELECT * FROM " . est_vista('estudios') . " WHERE id = ? AND atencion_id = ? AND estado = 'solicitado'", [(int) $_POST['id'], $a]);
            if (!$e) throw new RuntimeException('Solo se cancela un estudio que el área aún no recibe.');
            est_actualizar((int) $e['id'], ['activo' => 'NO', 'motivo_cancelado' => 'Cancelado por el médico']);
            auditar('estudio.cancelar', EST_TABLAS[$e['tipo']][1], (int) $e['id'] % EST_BASE, ['registro' => $e['descripcion'], 'paciente' => $p['paciente']]);
            avisar('ok', 'Estudio cancelado.');
        }
    } catch (RuntimeException | PDOException $e) {
        if ((\DB::transactionLevel() > 0)) \DB::rollBack();
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta());
}

$con_catalogo = true;
$filas_e = filas(estudios_sql() . ' WHERE e.atencion_id = ? ORDER BY e.solicitado_en DESC, e.id', [$a]);
$grupos = estudios_por_solicitud($filas_e);
$catalogo = [];
if ($con_catalogo) foreach (filas('SELECT * FROM ' . est_catalogo_vista() . ' WHERE activo = 1 ORDER BY tipo, grupo, nombre') as $c) $catalogo[$c['tipo']][$c['grupo']][] = $c;
$paquetes = [];
foreach (array_keys(AREAS_ESTUDIO) as $k) $paquetes[$k] = est_paquetes($k);
$puede = puede('estudios.solicitar') && $p['estado'] === 'activa' && $con_catalogo;
$listos = count(array_filter($filas_e, fn($e) => $e['estado'] === 'resultado'));
$espera = count(array_filter($filas_e, fn($e) => in_array($e['estado'], ['solicitado', 'en_proceso'], true)));

$inicio();
?>
<div class="md-nota-cabeza">
  <div><h2><?= e($titulo_estudios) ?></h2><p class="texto-tenue">Laboratorio, imagen, patología y banco de sangre · NOM-004-SSA3-2012 numeral 9.2</p></div>
  <div class="en-linea"><?php if ($espera): ?><span class="chip chip--aviso chip--grande"><?= $espera ?> en espera</span><?php endif; ?><span class="chip chip--ok chip--grande"><?= $listos ?> con resultado</span></div>
</div>
<?php if (!$con_catalogo): ?><div class="alerta alerta--peligro">Para solicitar estudios ejecuta <b>database/16_estudios_permisos.sql</b> en Workbench.</div><?php endif; ?>
<div class="fila">
  <section class="ancho pila">
    <?php if (!$grupos): ?><section class="tarjeta md-vacio"><span class="md-vacio__icono"><?= icono('estudios') ?></span><h3>Sin estudios</h3><p class="texto-tenue">Solicítalos con el formulario; el resultado aparece aquí cuando el área lo capture.</p></section><?php endif; ?>
    <?php foreach ($grupos as $g): $c = $g['cab']; $ar = AREAS_ESTUDIO[$c['tipo']]; ?>
      <article class="tarjeta md-estudio">
        <div class="md-estudio__cabeza">
          <span class="md-estudio__icono" style="color:<?= e($ar[2]) ?>"><?= icono($ar[1]) ?></span>
          <div><b><?= e($ar[0]) ?><?= $c['solicitud_id'] ? ' · solicitud #' . (int) $c['solicitud_id'] : '' ?></b>
            <small><?= e(fecha_hora($c['solicitado_en'])) ?> · <?= e($c['solicito']) ?><?= !empty($c['indico']) ? ' por indicación de ' . e($c['indico']) : '' ?><?= $c['unidades'] ? ' · ' . (int) $c['unidades'] . ' unidad(es)' : '' ?></small></div>
          <?php if ($c['prioridad'] === 'urgente'): ?><span class="chip chip--peligro">Urgente</span><?php endif; ?>
          <?php if ($c['solicitud_id']): ?><a class="btn-icono" href="<?= e(url('estudios/solicitud?s=' . (int) $c['solicitud_id'])) ?>" target="_blank" rel="noopener" title="Imprimir solicitud" aria-label="Imprimir solicitud"><?= icono('imprimir') ?></a><?php endif; ?>
        </div>
        <p class="texto-tenue">Problema clínico: <?= e($c['sol_problema'] ?: '—') ?><?= $c['sol_observaciones'] ? ' · ' . e($c['sol_observaciones']) : '' ?></p>
        <div class="md-solicitud__items">
          <?php foreach ($g['estudios'] as $x): $st = ESTADOS_ESTUDIO[$x['estado']]; ?>
            <div class="md-solicitud__item">
              <b><?= e($x['descripcion']) ?></b>
              <span class="en-linea"><span class="chip <?= $st[1] ?>"><?= e($st[0]) ?></span>
                <?php if ($x['estado'] === 'solicitado' && $puede): ?>
                  <form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="cancelar"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><button class="btn btn--chico btn--suave" onclick="return confirm('¿Cancelar este estudio?')">Cancelar</button></form>
                <?php endif; ?></span>
              <?php if ($x['estado'] === 'resultado'): ?>
                <div class="md-estudio__resultado">
                  <?php if ($x['resultado_texto']): ?><p><?= nl2br(e($x['resultado_texto'])) ?></p><?php endif; ?>
                  <div class="en-linea">
                    <?php if ($x['resultado_archivo']): ?><a class="btn btn--chico" href="<?= e(estudios_url_archivo($x)) ?>" target="_blank" rel="noopener"><?= icono('descargar') ?>Ver archivo</a><?php endif; ?>
                    <?php if ($con_catalogo): ?><a class="btn btn--chico btn--suave" href="<?= e(url('estudios/solicitud?e=' . (int) $x['id'])) ?>" target="_blank" rel="noopener"><?= icono('imprimir') ?>Imprimir</a><?php endif; ?>
                    <small class="texto-tenue">Resultado <?= e($x['resultado_en'] ? fecha_hora($x['resultado_en']) : '') ?><?= $x['informo'] ? ' · ' . e($x['informo']) : '' ?></small>
                  </div>
                </div>
              <?php elseif ($x['estado'] === 'cancelado' && !empty($x['motivo_cancelado'])): ?>
                <small class="texto-tenue">Motivo: <?= e($x['motivo_cancelado']) ?></small>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
  <?php if ($puede): ?>
  <aside class="lateral">
    <form class="tarjeta pila" method="post" data-segun-form>
      <?= csrf_campo() ?><input type="hidden" name="accion" value="solicitar">
      <h2>Solicitar estudio</h2>
      <div class="md-sol-tipos" role="radiogroup" aria-label="Tipo de estudio">
        <?php $i = 0; foreach (AREAS_ESTUDIO as $k => $x): ?>
          <label><input type="radio" name="tipo" value="<?= $k ?>"<?= $i++ ? '' : ' checked' ?>><?= icono($x[1]) ?><?= e($x[0]) ?></label>
        <?php endforeach; ?>
      </div>
      <?php foreach (AREAS_ESTUDIO as $k => $x): ?>
        <div class="pila" data-mostrar-si="tipo" data-valores="<?= $k ?>">
          <?php if (!empty($paquetes[$k])): ?>
            <div class="md-sol-paquetes"><b>Paquetes</b>
              <?php foreach ($paquetes[$k] as $pq): ?><label title="<?= e(implode(', ', array_column($pq['estudios'], 'nombre'))) ?>"><input type="checkbox" name="paquete[<?= $k ?>][]" value="<?= e($pq['nombre']) ?>"><span><?= e($pq['nombre']) ?><small><?= count($pq['estudios']) ?> estudios</small></span></label><?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if (!empty($catalogo[$k])): ?>
            <input class="entrada entrada--chica" type="search" placeholder="Buscar en <?= e(mb_strtolower($x[0])) ?>…" aria-label="Buscar estudio" data-filtrar-lista="cat-<?= $k ?>">
            <div class="md-sol-catalogo" id="cat-<?= $k ?>">
              <?php foreach ($catalogo[$k] as $grupo => $items): ?>
                <b><?= e($grupo) ?></b>
                <?php foreach ($items as $c): ?>
                  <label data-texto="<?= e(mb_strtolower($grupo . ' ' . $c['nombre'])) ?>"><input type="checkbox" name="catalogo[<?= $k ?>][]" value="<?= (int) $c['id'] ?>"><span><?= e($c['nombre']) ?><?php if ($c['preparacion']): ?><small><?= e($c['preparacion']) ?></small><?php endif; ?></span></label>
                <?php endforeach; ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if ($k === 'banco_sangre'): ?>
            <label class="campo"><span class="campo__etiqueta">Unidades <span class="req">*</span></span><input class="entrada" type="number" name="unidades" min="1" max="20" value="1" required></label>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!empty($es_enfermeria)): ?>
        <label class="campo"><span class="campo__etiqueta">Por indicación de <span class="req">*</span></span>
          <select class="entrada" name="indicado_por" required><option value="">Elige al médico…</option>
            <?php foreach (array_map(fn($x) => ['id' => $x['id'], 'n' => $x['nombre']], medicos_activos()) as $m): ?>
              <option value="<?= (int) $m['id'] ?>"<?= (int) $m['id'] === (int) $p['medico_tratante_id'] ? ' selected' : '' ?>><?= e($m['n']) ?></option>
            <?php endforeach; ?></select></label>
      <?php endif; ?>
      <label class="campo"><span class="campo__etiqueta">Otro estudio (uno por renglón)</span><textarea class="entrada" name="otro" rows="2" maxlength="500"></textarea></label>
      <label class="campo"><span class="campo__etiqueta">Problema clínico en estudio <span class="req">*</span></span><textarea class="entrada" name="problema_clinico" rows="2" required maxlength="255"></textarea></label>
      <label class="campo"><span class="campo__etiqueta">Indicaciones para el área</span><input class="entrada" name="observaciones" maxlength="500" placeholder="Toma en ayuno, transfundir en 3 h…"></label>
      <div class="md-sol-tipos" role="radiogroup" aria-label="Prioridad">
        <label><input type="radio" name="prioridad" value="ordinaria" checked>Ordinaria</label>
        <label><input type="radio" name="prioridad" value="urgente">Urgente</label>
      </div>
      <button class="btn btn--primario btn--bloque"><?= icono('enviar') ?>Solicitar</button>
    </form>
  </aside>
  <?php endif; ?>
</div>
<?php $fin();
