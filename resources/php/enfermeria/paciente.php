<?php
// Enfermería › Paciente: ficha y resumen del turno (signos, indicaciones vigentes, medicamentos y notas de hoy).
$sv = ultimos_signos($a);
$hoy = date('Y-m-d');
$hoja = ordenes_de($a, 1)[0] ?? null;
$meds_hoja = orden_medicamentos($hoja);
$aplicados = filas("SELECT m.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM medica_enf m LEFT JOIN " . SQL_USUARIOS . " us ON us.id = m.id_usua
                     WHERE m.id_atencion = ? AND m.fecha_mat = ? ORDER BY m.hora_mat DESC, m.id_med_reg DESC", [$a, $hoy]);
$notas = filas("SELECT n.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM nota_enf_hosp n LEFT JOIN " . SQL_USUARIOS . " us ON us.id = n.id_usua
                 WHERE n.id_atencion = ? AND IFNULL(n.estado_nota, 'firmada') <> 'anulada' ORDER BY n.fecha_registro DESC LIMIT 4", [$a]);

enfermeria_inicio($p, $s);
medico_ficha($p);
?>
<div class="md-resumen">
  <section class="tarjeta md-caja md-caja--signos">
    <div class="tarjeta__cabeza"><h2><?= icono('signos') ?>Últimos signos vitales</h2><a class="negritas" href="<?= e(enfermeria_url($a, 'signos')) ?>">Registrar</a></div>
    <?php if (!$sv): ?><p class="texto-tenue">Aún no hay signos vitales.</p>
    <?php else: $fiebre = $sv['temperatura'] !== null && $sv['temperatura'] >= 37.5; $baja = $sv['spo2'] !== null && $sv['spo2'] < 92; ?>
      <div class="md-signos">
        <div><small>T/A</small><b><?= e($sv['ta_sistolica'] ? $sv['ta_sistolica'] . '/' . $sv['ta_diastolica'] : '—') ?></b><i>mmHg</i></div>
        <div><small>FC</small><b><?= e($sv['fc'] ?? '—') ?></b><i>lpm</i></div>
        <div><small>FR</small><b><?= e($sv['fr'] ?? '—') ?></b><i>rpm</i></div>
        <div class="<?= $fiebre ? 'alerta-dato' : '' ?>"><small>Temp.</small><b><?= e($sv['temperatura'] ?? '—') ?></b><i>°C</i></div>
        <div class="<?= $baja ? 'alerta-dato' : '' ?>"><small>SpO₂</small><b><?= e($sv['spo2'] ?? '—') ?></b><i>%</i></div>
      </div>
      <p class="texto-tenue">Tomados <?= e(fecha_hora($sv['tomado_en'])) ?><?= strtotime($sv['tomado_en']) < time() - 8 * 3600 ? ' · <b class="texto-peligro">más de 8 horas sin registro</b>' : '' ?></p>
    <?php endif; ?>
  </section>

  <section class="tarjeta md-caja">
    <div class="tarjeta__cabeza"><h2><?= icono('estetoscopio') ?>Indicaciones vigentes</h2><a class="negritas" href="<?= e(enfermeria_url($a, 'indicaciones')) ?>">Ver</a></div>
    <?php if (!$hoja): ?><p class="texto-tenue">El médico aún no indica.</p>
    <?php else: ?>
      <p class="texto-tenue"><?= e(date('d/m H:i', strtotime($hoja['momento']))) ?> · <?= e($hoja['autor']) ?><?= $hoja['visto'] !== 'SI' ? ' · <span class="chip chip--aviso">Sin revisar</span>' : '' ?></p>
      <ul class="md-lista-simple">
        <?php if (trim((string) $hoja['dieta']) !== ''): ?><li><span class="md-tipo md-tipo--dieta">Dieta</span> <?= e($hoja['dieta']) ?></li><?php endif; ?>
        <?php foreach (array_slice($meds_hoja, 0, 6) as $m): ?><li><span class="md-tipo md-tipo--medicamento">Medicamento</span> <?= e($m) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="tarjeta md-caja">
    <div class="tarjeta__cabeza"><h2><?= icono('farmacia') ?>Medicamentos aplicados hoy</h2><a class="negritas" href="<?= e(enfermeria_url($a, 'medicamentos')) ?>">Registrar</a></div>
    <?php if (!$aplicados): ?><p class="texto-tenue">Sin registros hoy.</p><?php endif; ?>
    <ul class="md-lista-simple">
      <?php foreach (array_slice($aplicados, 0, 6) as $m): ?><li><b><?= e($m['hora_mat']) ?></b> <?= e($m['medicam_mat']) ?> <span class="texto-tenue">· <?= e(trim($m['dosis_mat'] . ' ' . $m['unimed'])) ?> · <?= e($m['via_mat']) ?></span></li><?php endforeach; ?>
    </ul>
  </section>

  <section class="tarjeta md-caja md-caja--ancha">
    <div class="tarjeta__cabeza"><h2><?= icono('nota') ?>Notas de enfermería</h2><a class="negritas" href="<?= e(enfermeria_url($a, 'registro', 'hospitalizacion')) ?>">Escribir</a></div>
    <?php if (!$notas): ?><p class="texto-tenue">Aún no hay notas de enfermería.</p><?php endif; ?>
    <div class="lista">
      <?php foreach ($notas as $n): ?>
        <a class="lista__fila" href="<?= e(enfermeria_url($a, 'registro', 'hospitalizacion', ['nota' => nota_gid(tipo_nota_clave('nota_enfermeria'), (int) $n['id_nota_enf'])])) ?>">
          <span class="lista__icono lista__icono--<?= $n['estado_nota'] === 'borrador' ? 'aviso' : 'ok' ?>"><?= $n['estado_nota'] === 'borrador' ? '…' : '✓' ?></span>
          <span class="lista__texto"><span class="lista__titulo"><?= e(mb_strimwidth((string) $n['notaenf'], 0, 120, '…')) ?></span>
            <span class="lista__detalle"><?= e(fecha_corta($n['fecha'])) ?> <?= e($n['hora']) ?> · <?= e(ucfirst(mb_strtolower((string) $n['turno']))) ?> · <?= e($n['quien']) ?></span></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
</div>
<?php enfermeria_fin();
