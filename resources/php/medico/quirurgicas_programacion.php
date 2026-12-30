<?php
// Médico › Quirúrgicas › Programación quirúrgica: agendar la cirugía del paciente,
// su nota preoperatoria (NOM-004 8.5) y la agenda de quirófano.
$ver = $_GET['ver'] ?? 'cirugias';
if ($ver === 'agenda') ir(url('medico/quirofano'));   // la agenda de quirófano ahora es la Agenda quirúrgica
if (!in_array($ver, ['cirugias', 'preoperatoria'], true)) $ver = 'cirugias';
$segmentos = function () use ($a, $s, $n, $ver) {
    echo '<nav class="md-segmento" aria-label="Programación quirúrgica">';
    foreach (['cirugias' => 'Cirugías del paciente', 'preoperatoria' => 'Nota preoperatoria'] as $k => $t) {
        echo '<a class="' . ($k === $ver ? 'activo' : '') . '" href="' . e(medico_url($a, $s, $n, ['ver' => $k])) . '">' . e($t) . '</a>';
    }
    if (puede('agenda')) echo '<a href="' . e(url('medico/quirofano')) . '">' . icono('agenda') . 'Agenda quirúrgica</a>';
    echo '</nav>';
};
if ($ver === 'preoperatoria') {
    medico_pantalla_nota($p, $s, $n, 'nota_preoperatoria', fn(array $x = []) => medico_url($a, $s, $n, ['ver' => 'preoperatoria'] + $x),
        ['titulo' => 'Nota preoperatoria', 'antes' => $segmentos]);
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'programar') {
            $id = cirugia_guardar($a, $_POST);
            $c = fila('SELECT programada_en FROM cirugias WHERE id = ? AND atencion_id = ?', [$id, $a]);
            avisar('ok', 'Cirugía programada para el ' . date('d/m/Y \\a \\l\\a\\s H:i', strtotime($c['programada_en'])) . '. Recuerda la nota preoperatoria.');
        } elseif ($accion === 'estado') {
            if (!valor('SELECT 1 FROM cirugias WHERE id = ? AND atencion_id = ?', [(int) $_POST['id'], $a])) throw new RuntimeException('La cirugía no es de este paciente.');
            avisar('ok', cirugia_estado((int) $_POST['id'], $_POST['estado'] ?? '', $_POST['motivo'] ?? ''));
        }
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir(medico_url($a, $s, $n, ['ver' => $ver]));
}

$sql_cir = "SELECT c.*, (SELECT numero FROM " . T_CAMAS . " x_T_CAMAS WHERE id = c.sala_id) AS sala, (SELECT nombre FROM catalogo_opciones WHERE id = c.tipo_anestesia_id) AS tipo_anestesia, IF(c.prioridad = 'programada', 'electiva', c.prioridad) AS prioridad, TRIM(CONCAT(IFNULL(CONCAT(ci.titulo, ' '), ''), ci.nombre, ' ', ci.apellidos)) AS cirujano,
                   TRIM(CONCAT(IFNULL(CONCAT(an.titulo, ' '), ''), an.nombre, ' ', an.apellidos)) AS anestesiologo,
                   CONCAT(p.nombre, ' ', p.primer_apellido) AS paciente, p.expediente, cm.numero AS cama
              FROM cirugias c JOIN " . T_ATENCIONES . " at ON at.id = c.atencion_id JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
              LEFT JOIN " . T_CAMAS . " cm ON cm.atencion_id = at.id
              LEFT JOIN " . SQL_USUARIOS . " ci ON ci.id = c.cirujano_id LEFT JOIN " . SQL_USUARIOS . " an ON an.id = c.anestesiologo_id";
$cirugias = filas("$sql_cir WHERE c.atencion_id = ? ORDER BY c.programada_en DESC", [$a]);
$medicos = filas("SELECT u.id, TRIM(CONCAT(IFNULL(CONCAT(u.titulo, ' '), ''), u.nombre, ' ', u.apellidos)) AS nombre FROM " . SQL_USUARIOS . " u JOIN " . SQL_ROLES . " r ON r.id = u.rol_id WHERE u.activo = 1 AND r.clave IN ('medico', 'medico_guardia') ORDER BY u.nombre");
$salas = array_map(fn($x) => ['numero' => $x], agenda_salas());
$puede = puede('agenda.programar') && $p['estado'] === 'activa';
$txt = ['programada' => 'Programada', 'en_curso' => 'En curso', 'realizada' => 'Realizada', 'cancelada' => 'Cancelada'];

medico_inicio($p, $s, $n);
echo '<div class="md-nota-cabeza"><div><h2>Programación quirúrgica</h2><p class="texto-tenue">Cirugías del paciente, nota preoperatoria (NOM-004 8.5) y agenda de quirófano</p></div></div>';
$segmentos();
?>
<?php if (true): ?>
<div class="fila">
  <section class="ancho pila">
    <?php if (!$cirugias): ?><section class="tarjeta md-vacio"><span class="md-vacio__icono"><?= icono('bisturi') ?></span><h3>Sin cirugías para este paciente</h3><p class="texto-tenue">Prográmala con el formulario.</p></section><?php endif; ?>
    <?php foreach ($cirugias as $c): ?>
      <article class="tarjeta md-cirugia md-cirugia--<?= e($c['estado']) ?>">
        <div class="md-cirugia__fecha"><b><?= e(date('d', strtotime($c['programada_en']))) ?></b><span><?= e(MESES[(int) date('n', strtotime($c['programada_en'])) - 1]) ?></span><i><?= e(date('H:i', strtotime($c['programada_en']))) ?></i></div>
        <div class="md-cirugia__datos">
          <div class="separado"><h3><?= e($c['procedimiento']) ?></h3><span class="md-estado md-estado--cir-<?= e($c['estado']) ?>"><?= e($txt[$c['estado']]) ?></span></div>
          <p class="texto-tenue">Diagnóstico preoperatorio: <?= e($c['diagnostico'] ?: '—') ?></p>
          <div class="md-cirugia__chips">
            <span class="chip<?= $c['prioridad'] === 'urgencia' ? ' chip--peligro' : '' ?>"><?= e(ucfirst($c['prioridad'])) ?></span>
            <span class="chip"><?= e($c['sala'] ? 'Sala ' . $c['sala'] : 'Sin sala') ?></span>
            <span class="chip"><?= (int) $c['duracion_min'] ?> min</span>
            <?php if ($c['tipo_anestesia']): ?><span class="chip"><?= e($c['tipo_anestesia']) ?></span><?php endif; ?>
            <?php if ($c['requiere_sangre']): ?><span class="chip chip--rosa">Reserva de sangre</span><?php endif; ?>
          </div>
          <small class="texto-tenue">Cirujano: <?= e($c['cirujano'] ?: '—') ?> · Anestesiólogo: <?= e($c['anestesiologo'] ?: '—') ?><?= $c['ayudante'] ? ' · Ayudante: ' . e($c['ayudante']) : '' ?></small>
          <?php if ($c['observaciones']): ?><small class="texto-tenue"><?= e($c['observaciones']) ?></small><?php endif; ?>
          <?php if ($c['estado'] === 'cancelada' && $c['motivo_cancelacion']): ?><small class="texto-peligro">Cancelada: <?= e($c['motivo_cancelacion']) ?></small><?php endif; ?>
          <?php if (in_array($c['estado'], ['programada', 'en_curso'], true) && $p['estado'] === 'activa' && (puede('agenda.estado') || $puede)): ?>
            <form method="post" class="en-linea md-cirugia__acciones"><?= csrf_campo() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <?php if (puede('agenda.estado')): ?>
                <?php if ($c['estado'] === 'programada'): ?><button class="btn btn--chico" name="estado" value="en_curso">Entra a sala</button><?php endif; ?>
                <?php if ($c['estado'] === 'en_curso'): ?><button class="btn btn--chico" name="estado" value="realizada">Terminar</button><?php endif; ?>
              <?php endif; ?>
              <?php if ($puede && $c['estado'] === 'programada'): ?>
                <input class="entrada entrada--chica" name="motivo" placeholder="Motivo si se cancela" aria-label="Motivo de cancelación">
                <button class="btn btn--chico btn--suave" name="estado" value="cancelada">Cancelar</button>
              <?php endif; ?>
            </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
  <?php if ($puede): ?>
  <aside class="lateral">
    <form class="tarjeta pila" method="post">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="programar">
      <h2>Programar cirugía</h2>
      <label class="campo"><span class="campo__etiqueta">Procedimiento <span class="req">*</span></span><input class="entrada" name="procedimiento" required maxlength="200" list="lista-procedimientos" autocomplete="off" data-buscar-catalogo="<?= e(url('catalogos/buscar?c=procedimientos')) ?>" placeholder="Busca en CIE-9-MC: apendicectomía, 4701…"></label>
    <datalist id="lista-procedimientos"></datalist><span class="campo__ayuda texto-tenue" style="margin-top:-8px">Elige del catálogo CIE-9-MC para guardar la clave oficial; también puedes escribirlo libre.</span>
      <label class="campo"><span class="campo__etiqueta">Diagnóstico preoperatorio <span class="req">*</span></span><input class="entrada" name="diagnostico" required maxlength="255" value="<?= e($p['diagnostico'] ?? '') ?>"></label>
      <label class="campo"><span class="campo__etiqueta">Fecha y hora <span class="req">*</span></span><input class="entrada" type="datetime-local" name="programada_en" required value="<?= date('Y-m-d\T', strtotime('+1 day')) ?>08:00"></label>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">Duración (min)</span><input class="entrada" type="number" name="duracion_min" min="15" max="1440" step="15" value="60"></label>
        <label class="campo"><span class="campo__etiqueta">Prioridad</span><select class="entrada" name="prioridad"><option value="electiva">Electiva</option><option value="urgencia">Urgencia</option></select></label>
      </div>
      <label class="campo"><span class="campo__etiqueta">Sala</span><input class="entrada" name="sala" maxlength="20" list="md-salas" placeholder="Q1"><datalist id="md-salas"><?php foreach ($salas as $sl): ?><option value="<?= e($sl['numero']) ?>"><?php endforeach; ?></datalist></label>
      <label class="campo"><span class="campo__etiqueta">Cirujano</span><select class="entrada" name="cirujano_id"><option value="">—</option><?php foreach ($medicos as $m): ?><option value="<?= (int) $m['id'] ?>"<?= (int) $m['id'] === (int) $u['id'] ? ' selected' : '' ?>><?= e($m['nombre']) ?></option><?php endforeach; ?></select></label>
      <label class="campo"><span class="campo__etiqueta">Anestesiólogo</span><select class="entrada" name="anestesiologo_id"><option value="">—</option><?php foreach ($medicos as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['nombre']) ?></option><?php endforeach; ?></select></label>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">Anestesia propuesta</span><select class="entrada" name="tipo_anestesia"><option value="">—</option><?php foreach (anestesias() as $t): ?><option><?= e($t) ?></option><?php endforeach; ?></select></label>
        <label class="campo"><span class="campo__etiqueta">Ayudante</span><input class="entrada" name="ayudante" maxlength="120"></label>
      </div>
      <label class="en-linea"><input type="checkbox" name="requiere_sangre" value="1"> Requiere reserva de sangre</label>
      <label class="campo"><span class="campo__etiqueta">Observaciones</span><input class="entrada" name="observaciones" maxlength="255" placeholder="Material especial, posición, ayuno…"></label>
      <button class="btn btn--primario btn--bloque"><?= icono('agenda') ?>Programar</button>
    </form>
  </aside>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php medico_fin();
