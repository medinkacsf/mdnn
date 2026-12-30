<?php
// Médico › Paciente: resumen de la atención.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    requiere_permiso('medico.datos');
    $ts = $_POST['tipo_sangre'] ?? '';
    if (!in_array($ts, TIPOS_SANGRE, true)) { avisar('peligro', 'Elige un grupo y Rh válidos.'); ir($ruta()); }
    $antes = valor('SELECT tipo_sangre FROM ' . T_PACIENTES . ' x_T_PACIENTES WHERE id = ?', [$p['paciente_id']]);
    q('UPDATE pacientes SET tipo_sangre = ? WHERE id = ?', [$ts, $p['paciente_id']]);
    auditar('paciente.editar', 'pacientes', (int) $p['paciente_id'], ['registro' => $p['paciente'], 'cambios' => ['tipo_sangre' => [$antes, $ts]]]);
    avisar('ok', 'Tipo de sangre guardado: ' . $ts . '.');
    ir($ruta());
}

$sv = ultimos_signos($a);
$dx = filas('SELECT d.cie10_clave, d.tipo, c.descripcion FROM ' . T_DIAGNOSTICOS . ' d JOIN ' . T_CIE10 . ' c ON c.clave = d.cie10_clave WHERE d.atencion_id = ? ORDER BY d.tipo, d.id', [$a]);
$hoja = ordenes_de($a, 1)[0] ?? null;
$ind = orden_medicamentos($hoja);
$notas = filas(
    "SELECT n.id, n.estado, n.creado_en, n.firmada_en, t.nombre, t.clave, TRIM(CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos)) AS autor
       FROM " . T_NOTAS . " n JOIN " . T_TIPOS_NOTA . " t ON t.id = n.tipo_nota_id JOIN " . SQL_USUARIOS . " us ON us.id = n.autor_id
      WHERE n.atencion_id = ? AND (n.estado <> 'borrador' OR n.autor_id = ?) ORDER BY COALESCE(n.firmada_en, n.creado_en) DESC LIMIT 8",
    [$a, $u['id']]
);
$est = filas('SELECT e.descripcion, e.estado FROM ' . est_vista('e') . ' WHERE e.atencion_id = ? ORDER BY e.solicitado_en DESC LIMIT 8', [$a]);
$cir = [];   // Programación quirúrgica (hprog_quir): siguiente entrega
$txt_est = ['solicitado' => 'Solicitado', 'en_proceso' => 'En proceso', 'resultado' => 'Resultado listo', 'cancelado' => 'Cancelado'];

medico_inicio($p, $s);
medico_ficha($p);
?>
<div class="md-resumen">
  <section class="tarjeta md-caja md-caja--signos">
    <div class="tarjeta__cabeza"><h2><?= icono('signos') ?>Últimos signos vitales</h2><a class="negritas" href="<?= e(medico_url($a, 'signos')) ?>">Ver todos</a></div>
    <?php if (!$sv): ?><p class="texto-tenue">Enfermería aún no registra signos vitales.</p>
    <?php else: $fiebre = $sv['temperatura'] !== null && $sv['temperatura'] >= 37.5; $baja = $sv['spo2'] !== null && $sv['spo2'] < 92; ?>
      <div class="md-signos">
        <div><small>T/A</small><b><?= e($sv['ta_sistolica'] ? $sv['ta_sistolica'] . '/' . $sv['ta_diastolica'] : '—') ?></b><i>mmHg</i></div>
        <div><small>FC</small><b><?= e($sv['fc'] ?? '—') ?></b><i>lpm</i></div>
        <div><small>FR</small><b><?= e($sv['fr'] ?? '—') ?></b><i>rpm</i></div>
        <div class="<?= $fiebre ? 'alerta-dato' : '' ?>"><small>Temp.</small><b><?= e($sv['temperatura'] ?? '—') ?></b><i>°C</i></div>
        <div class="<?= $baja ? 'alerta-dato' : '' ?>"><small>SpO₂</small><b><?= e($sv['spo2'] ?? '—') ?></b><i>%</i></div>
      </div>
      <p class="texto-tenue">Tomados <?= e(fecha_hora($sv['tomado_en'])) ?></p>
    <?php endif; ?>
  </section>

  <section class="tarjeta md-caja">
    <div class="tarjeta__cabeza"><h2><?= icono('lista') ?>Diagnósticos</h2></div>
    <?php if (!$dx): ?><p class="texto-tenue">Se registran al firmar una nota con claves CIE-10.</p><?php endif; ?>
    <ul class="md-lista-simple">
      <?php foreach ($dx as $d): ?><li><span class="chip chip--primario"><?= e($d['cie10_clave']) ?></span> <?= e($d['descripcion']) ?><?= $d['tipo'] === 'principal' ? ' <small class="texto-tenue">· principal</small>' : '' ?></li><?php endforeach; ?>
    </ul>
  </section>

  <section class="tarjeta md-caja">
    <div class="tarjeta__cabeza"><h2><?= icono('check') ?>Indicaciones vigentes</h2><a class="negritas" href="<?= e(medico_url($a, 'indicaciones')) ?>"><?= $hoja ? e(date('d/m H:i', strtotime($hoja['momento']))) . ' · Ver' : 'Ver' ?></a></div>
    <?php if (!$hoja): ?><p class="texto-tenue">Sin indicaciones.</p><?php endif; ?>
    <ul class="md-lista-simple">
      <?php if ($hoja && trim((string) $hoja['dieta']) !== ''): ?><li><span class="md-tipo md-tipo--dieta">Dieta</span> <?= e($hoja['dieta']) ?></li><?php endif; ?>
      <?php foreach (array_slice($ind, 0, 6) as $i): ?><li><span class="md-tipo md-tipo--medicamento">Medicamento</span> <?= e($i) ?></li><?php endforeach; ?>
    </ul>
  </section>

  <section class="tarjeta md-caja md-caja--ancha">
    <div class="tarjeta__cabeza"><h2><?= icono('nota') ?>Notas recientes</h2></div>
    <?php if (!$notas): ?><p class="texto-tenue">Aún no hay notas en esta atención.</p><?php endif; ?>
    <div class="lista">
      <?php foreach ($notas as $nt): $b = $nt['estado'] === 'borrador'; ?>
        <a class="lista__fila<?= $b ? ' lista__fila--aviso' : '' ?>" href="<?= e(medico_url_nota($a, $nt['clave'], (int) $nt['id'])) ?>">
          <span class="lista__icono lista__icono--<?= $b ? 'aviso' : ($nt['estado'] === 'anulada' ? 'rosa' : 'ok') ?>"><?= $b ? '…' : ($nt['estado'] === 'anulada' ? '×' : '✓') ?></span>
          <span class="lista__texto"><span class="lista__titulo"><?= e($nt['nombre']) ?></span><span class="lista__detalle"><?= e(fecha_hora($nt['firmada_en'] ?? $nt['creado_en'])) ?> · <?= e($nt['autor']) ?></span></span>
          <span class="md-estado md-estado--<?= e($nt['estado']) ?>"><?= $b ? 'Borrador' : e(ucfirst($nt['estado'])) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="tarjeta md-caja">
    <div class="tarjeta__cabeza"><h2><?= icono('estudios') ?>Estudios</h2><a class="negritas" href="<?= e(medico_url($a, 'estudios')) ?>">Ver</a></div>
    <?php if (!$est): ?><p class="texto-tenue">Sin estudios solicitados.</p><?php endif; ?>
    <ul class="md-lista-simple">
      <?php foreach ($est as $e): ?><li><?= e($e['descripcion']) ?> <span class="chip<?= $e['estado'] === 'resultado' ? ' chip--ok' : '' ?>"><?= e($txt_est[$e['estado']]) ?></span></li><?php endforeach; ?>
    </ul>
  </section>

  <section class="tarjeta md-caja">
    <div class="tarjeta__cabeza"><h2><?= icono('bisturi') ?>Cirugías</h2><a class="negritas" href="<?= e(medico_url($a, 'quirurgicas', 'programacion')) ?>">Programar</a></div>
    <?php if (!$cir): ?><p class="texto-tenue">Sin cirugías programadas.</p><?php endif; ?>
    <ul class="md-lista-simple">
      <?php foreach ($cir as $c): ?><li><b><?= e(date('d/m H:i', strtotime($c['programada_en']))) ?></b> · <?= e($c['procedimiento']) ?></li><?php endforeach; ?>
    </ul>
  </section>

  <section class="tarjeta md-caja">
    <div class="tarjeta__cabeza"><h2><?= icono('corazon') ?>Tipo de sangre</h2></div>
    <p class="md-sangre"><?= $p['tipo_sangre'] ? e($p['tipo_sangre']) : '<span class="texto-tenue">Sin registrar</span>' ?></p>
    <?php if (puede('medico.datos')): ?>
      <form method="post" class="en-linea"><?= csrf_campo() ?>
        <select class="entrada entrada--chica" name="tipo_sangre" aria-label="Grupo y Rh"><?php foreach (TIPOS_SANGRE as $t): ?><option<?= $p['tipo_sangre'] === $t ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select>
        <button class="btn btn--chico">Guardar</button>
      </form>
    <?php endif; ?>
  </section>
</div>
<?php medico_fin();
