<?php
// Enfermería › Gestión de camas › Paciente a quirófano. Su cama se conserva mientras está en quirófano.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    try {
        enf_mover_paciente($p, $_POST['destino'] ?? '');
        avisar('ok', 'Paciente ' . mb_strtolower(UBICACIONES[$_POST['destino']]) . '.');
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta());
}
$cir = null;   // Programación quirúrgica (hprog_quir): siguiente entrega
$ubic = $p['ubicacion'] ?? '';

enfermeria_inicio($p, $s, $n);
enf_cabeza('Paciente a quirófano', 'Marca que el paciente salió de su cama hacia quirófano; su cama se conserva hasta que regrese.');
?>
<section class="tarjeta enf-ubicacion">
  <div class="enf-ubicacion__estado enf-ubicacion__estado--<?= $ubic ?: 'cama' ?>">
    <span><?= icono($ubic ? 'bisturi' : 'cama') ?></span>
    <div><small>Ubicación actual</small><b><?= e(UBICACIONES[$ubic] ?? $ubic) ?><?= !$ubic && $p['cama'] ? ' · cama ' . e($p['cama']) : '' ?></b>
      <?php if ($ubic && $p['ubicacion_desde']): ?><small>Desde <?= e(fecha_hora($p['ubicacion_desde'])) ?></small><?php endif; ?></div>
  </div>
  <?php if ($cir): ?><p class="texto-suave">Cirugía programada: <b><?= e($cir['procedimiento']) ?></b> · <?= e(date('d/m/Y H:i', strtotime($cir['programada_en']))) ?><?= $cir['sala'] ? ' · Sala ' . e($cir['sala']) : '' ?><?= $cir['cirujano'] ? ' · ' . e($cir['cirujano']) : '' ?></p>
  <?php else: ?><p class="texto-tenue">No hay cirugía programada para este paciente (Médico › Quirúrgicas › Programación quirúrgica).</p><?php endif; ?>
  <?php if ($p['estado'] === 'activa'): ?>
    <form method="post" class="en-linea"><?= csrf_campo() ?>
      <?php if ($ubic !== 'quirofano'): ?><button class="btn btn--primario" name="destino" value="quirofano"><?= icono('enviar') ?>Enviar a quirófano</button><?php endif; ?>
      <?php if ($ubic === 'quirofano'): ?><button class="btn" name="destino" value="recuperacion"><?= icono('reloj') ?>Pasar a recuperación</button><?php endif; ?>
      <?php if ($ubic !== ''): ?><button class="btn" name="destino" value=""><?= icono('cama') ?>Regresar a su cama</button><?php endif; ?>
    </form>
  <?php endif; ?>
</section>
<?php enfermeria_fin();
