<?php
// Solicitudes pendientes de un área (laboratorio, banco de sangre, patología o imagen).
// Variables: $area, $info, $cuentas, $aqui
$filas = filas(estudios_sql() . " WHERE e.tipo = ? AND e.estado IN ('solicitado','en_proceso')
                                  ORDER BY e.prioridad = 'urgente' DESC, e.solicitado_en, e.id", [$area]);
$grupos = estudios_por_solicitud($filas);
$cap = puede("estudios.$area.capturar");
$banco = $area === 'banco_sangre';
$verbo_recibir = $area === 'imagen' ? 'Paciente en estudio' : ($banco ? 'En preparación' : 'Recibir muestra');
?>
<?php $urg_sol = count(array_filter($grupos, fn($g) => $g['cab']['prioridad'] === 'urgente'));
if ($grupos): ?>
  <div class="alerta alerta--aviso est-aviso"><?= icono('campana') ?><b>Hay <?= count($grupos) ?> solicitud<?= count($grupos) > 1 ? 'es' : '' ?> de <?= e(mb_strtolower($info[0])) ?> pendiente<?= count($grupos) > 1 ? 's' : '' ?><?= $urg_sol ? ', ' . $urg_sol . ' urgente' . ($urg_sol > 1 ? 's' : '') : '' ?>.</b></div>
<?php endif; ?>

<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <h2><?= e($info[3]) ?></h2>
    <input class="entrada entrada--chica est-buscar" type="search" placeholder="Buscar paciente, cama, estudio o médico…" aria-label="Buscar" data-filtrar-lista="est-lista">
  </div>
  <?php if (!$grupos): ?>
    <div class="md-vacio"><span class="md-vacio__icono"><?= icono('check') ?></span><h3>Sin pendientes</h3><p class="texto-tenue">Cuando el médico solicite <?= e(mb_strtolower($info[0])) ?>, aparecerá aquí.</p></div>
  <?php else: ?>
  <div class="tabla-caja">
    <table class="tabla est-tabla">
      <thead><tr><th scope="col">Habitación</th><th scope="col">Paciente</th><th scope="col">Médico tratante</th><th scope="col">Fecha solicitud</th><th scope="col">Solicitante</th><th scope="col"><?= $banco ? 'Hemocomponente' : 'Estudio(s)' ?></th><th scope="col" class="centro">Solicitud</th></tr></thead>
      <tbody id="est-lista">
      <?php foreach ($grupos as $g): $c = $g['cab']; $urg = $c['prioridad'] === 'urgente';
        $texto = mb_strtolower($c['cama'] . ' ' . $c['paciente'] . ' ' . $c['expediente'] . ' ' . $c['medico_tratante'] . ' ' . $c['solicito'] . ' ' . implode(' ', array_column($g['estudios'], 'descripcion'))); ?>
        <tr class="est-fila<?= $urg ? ' est-fila--urgente' : '' ?>" data-texto="<?= e($texto) ?>">
          <td><b class="est-cama"><?= e($c['cama'] ?: '—') ?></b><?php if ($c['area_cama']): ?><small class="texto-tenue"><?= e($c['area_cama']) ?></small><?php endif; ?></td>
          <td><b><?= e(mb_strtoupper($c['paciente'])) ?></b><small class="texto-tenue">Exp. <?= e($c['expediente']) ?> · <?= $c['fecha_nacimiento'] ? e(edad($c['fecha_nacimiento'])) . ' años' : '' ?> · <?= e(sexo_texto($c['sexo'])) ?></small></td>
          <td><?= e($c['medico_tratante'] ?: '—') ?></td>
          <td><?= e(fecha_hora($c['solicitado_en'])) ?><?php if ($urg): ?><span class="chip chip--peligro">Urgente</span><?php endif; ?></td>
          <td><?= e($c['solicito']) ?><?php if (!empty($c['indico'])): ?><small class="texto-tenue">Indicó: <?= e($c['indico']) ?></small><?php endif; ?></td>
          <td class="est-estudios">
            <?php foreach ($g['estudios'] as $x): $st = ESTADOS_ESTUDIO[$x['estado']]; ?>
              <div class="est-item">
                <div class="est-item__txt"><b><?= e($x['descripcion']) ?></b>
                  <span class="chip <?= $st[1] ?>"><?= e($st[0]) ?></span>
                  <?php if ($x['muestra'] || $x['preparacion']): ?><small class="texto-tenue"><?= e(implode(' · ', array_filter([$x['muestra'], $x['preparacion']]))) ?></small><?php endif; ?>
                </div>
                <?php if ($cap): ?>
                  <div class="est-item__acciones">
                    <button type="button" class="btn btn--chico btn--primario" data-abrir-ventana="v-resultado"
                      data-valores="<?= e(json_encode(['id' => $x['id'], '_estudio' => $x['descripcion'] . ' · ' . $c['paciente'], 'unidades_entregadas' => $c['unidades'], 'resultado_texto' => ''], JSON_UNESCAPED_UNICODE)) ?>"><?= icono('subir') ?><?= $banco ? 'Confirmar atención' : 'Subir resultado' ?></button>
                    <button type="button" class="btn btn--chico btn--suave" data-abrir-ventana="v-cancelar" data-valores="<?= e(json_encode(['id' => $x['id'], '_estudio' => $x['descripcion'] . ' · ' . $c['paciente']], JSON_UNESCAPED_UNICODE)) ?>" title="Cancelar este estudio" aria-label="Cancelar este estudio">✕</button>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
            <p class="est-problema"><b>Problema clínico:</b> <?= e($c['sol_problema'] ?: $c['problema_clinico'] ?: '—') ?><?= $banco && $c['unidades'] ? ' · <b>' . (int) $c['unidades'] . ' unidad' . ($c['unidades'] > 1 ? 'es' : '') . '</b>' : '' ?><?= $c['sol_observaciones'] ? '<br><b>Indicación:</b> ' . e($c['sol_observaciones']) : '' ?></p>
          </td>
          <td class="centro">
            <?php if ($c['solicitud_id']): ?><a class="btn-icono" href="<?= e(url('estudios/solicitud?s=' . (int) $c['solicitud_id'])) ?>" target="_blank" rel="noopener" title="Imprimir solicitud" aria-label="Imprimir solicitud"><?= icono('imprimir') ?></a><?php endif; ?>
          </td>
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
    <div><h2 id="v-resultado-t"><?= $banco ? 'Confirmar atención' : 'Resultado del estudio' ?></h2><p class="texto-tenue" data-mostrar="_estudio"></p></div>
    <?php if ($banco): ?>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">Unidades entregadas <span class="req">*</span></span><input class="entrada" type="number" name="unidades_entregadas" min="1" max="20" required></label>
        <label class="campo"><span class="campo__etiqueta">Folios / sello de calidad</span><input class="entrada" name="folios" maxlength="150"></label>
      </div>
      <label class="campo"><span class="campo__etiqueta">Observaciones</span><textarea class="entrada" name="resultado_texto" rows="3"></textarea></label>
    <?php else: ?>
      <label class="campo"><span class="campo__etiqueta">Resultado / interpretación</span><textarea class="entrada" name="resultado_texto" rows="7" placeholder="Valores, unidades y rangos de referencia, o la interpretación del estudio."></textarea></label>
    <?php endif; ?>
    <label class="campo"><span class="campo__etiqueta">Archivo (PDF o imagen, hasta 15 MB)</span><input class="entrada" type="file" name="archivo" accept="application/pdf,image/png,image/jpeg,image/webp"></label>
    <?php if ($area === 'imagen'): ?><label class="campo"><span class="campo__etiqueta">Enlace al visor de imágenes (PACS)</span><input class="entrada" type="url" name="enlace" maxlength="255" placeholder="https://…"></label><?php endif; ?>
    <label class="md-casilla"><input type="checkbox" name="cargar" value="1" checked><span>Cargar el estudio a la cuenta del paciente (precio del catálogo)</span></label>
    <p class="texto-tenue">Escribe el resultado, sube el archivo o ambos.</p>
    <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Cancelar</button><button class="btn btn--primario"><?= icono('check') ?>Guardar</button></div>
  </form>
</dialog>
<dialog class="ventana" id="v-cancelar" aria-labelledby="v-cancelar-t">
  <form method="post" class="ventana__cuerpo">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="cancelar"><input type="hidden" name="id">
    <div><h2 id="v-cancelar-t">Cancelar estudio</h2><p class="texto-tenue" data-mostrar="_estudio"></p></div>
    <label class="campo"><span class="campo__etiqueta">Motivo <span class="req">*</span></span><input class="entrada" name="motivo" required minlength="5" maxlength="255" placeholder="Muestra insuficiente, paciente egresó, duplicado…"></label>
    <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Regresar</button><button class="btn btn--peligro">Cancelar estudio</button></div>
  </form>
</dialog>
<?php endif; ?>
<?php // Aviso con sonido cuando llega una solicitud nueva (como el aviso de SIMA). Revisa cada 45 segundos. ?>
<div class="est-aviso" id="est-aviso" role="status" aria-live="polite" hidden><?= icono('campana') ?><span>Llegó una solicitud nueva.</span><a class="btn btn--chico btn--primario" href="">Ver</a></div>
<script>
(function () {
  var base = <?= json_encode($aqui(['contar' => 1])) ?>, actual = null;
  function sonar() {
    try {
      var c = new (window.AudioContext || window.webkitAudioContext)();
      [0, 0.18, 0.36].forEach(function (t, i) {
        var o = c.createOscillator(), g = c.createGain();
        o.frequency.value = [660, 880, 990][i]; o.connect(g); g.connect(c.destination);
        g.gain.setValueAtTime(0.18, c.currentTime + t); g.gain.exponentialRampToValueAtTime(0.001, c.currentTime + t + 0.16);
        o.start(c.currentTime + t); o.stop(c.currentTime + t + 0.17);
      });
    } catch (e) {}
  }
  function revisar() {
    fetch(base, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
      if (!d) return;
      if (actual !== null && d.pendientes > actual) { sonar(); document.getElementById('est-aviso').hidden = false; }
      actual = d.pendientes;
    }).catch(function () {});
  }
  revisar();
  setInterval(revisar, 45000);
})();
</script>
