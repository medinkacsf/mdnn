<?php
// Enfermería › Indicaciones del médico: la hoja vigente (dat_ordenes_med), marcarla como revisada,
// y registrar una orden verbal (nueva hoja con el médico que ordena y la enfermera testigo).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'visto') {
            requiere_permiso('enfermeria');
            $id = (int) ($_POST['id'] ?? 0);
            q("UPDATE dat_ordenes_med SET visto = 'SI' WHERE id_ord_med = ? AND id_atencion = ?", [$id, $a]);
            auditar('indicacion.vista', 'dat_ordenes_med', $id, ['registro' => $p['paciente']]);
            avisar('ok', 'Hoja marcada como revisada.');
        } elseif ($accion === 'verbal') {
            requiere_permiso('indicaciones.verbales');
            if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
            $medico = fila('SELECT * FROM ' . SQL_USUARIOS . ' m WHERE m.id = ? AND m.activo = 1', [(int) ($_POST['medico_id'] ?? 0)]);
            if (!$medico || !in_array((int) $medico['id'], array_map('intval', array_column(medicos_activos(), 'id')), true)) throw new RuntimeException('Elige al médico que da la orden verbal.');
            $testigo = trim($_POST['testigo'] ?? '');
            if (mb_strlen($testigo) < 5) throw new RuntimeException('Escribe el nombre completo de la enfermera testigo.');
            // La orden verbal se agrega a lo vigente: se copia la hoja anterior y se suma lo nuevo
            $base = ordenes_de($a, 1)[0] ?? [];
            $post = ['dieta' => $base['dieta'] ?? '', 'det_dieta' => $base['det_dieta'] ?? ''];
            foreach (ORDEN_CUIDADOS as [$si, $det]) if (strtoupper((string) ($base[$si] ?? '')) === 'SI') { $post['cuidado'][$si] = 1; $post['det'][$si] = $base[$det]; }
            foreach (ORDEN_TEXTOS as $col => $x) $post[$col] = (string) ($base[$col] ?? '');
            $nuevo = trim($_POST['orden'] ?? '');
            if (mb_strlen($nuevo) < 3) throw new RuntimeException('Escribe la orden verbal.');
            $col = ($_POST['tipo'] ?? '') === 'medicamento' ? 'med_med' : 'observ_be';
            $post[$col] = trim($post[$col] . "\n" . $nuevo . ' (ORDEN VERBAL ' . date('d/m H:i') . ')');
            orden_guardar($p, $post, (int) $medico['id'], ['medico' => trim(($medico['titulo'] ? $medico['titulo'] . ' ' : '') . $medico['nombre'] . ' ' . $medico['apellidos']), 'testigo' => $testigo]);
            avisar('ok', 'Orden verbal registrada como hoja nueva. El médico debe firmarla en su siguiente nota (NOM-004).');
        }
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta());
}

$hojas = ordenes_de($a, 20);
$vigente = $hojas[0] ?? null;
$ver = isset($_GET['hoja']) ? (current(array_filter($hojas, fn($h) => (int) $h['id_ord_med'] === (int) $_GET['hoja'])) ?: $vigente) : $vigente;
$puede_verbal = puede('indicaciones.verbales') && $p['estado'] === 'activa';

enfermeria_inicio($p, $s);
enf_cabeza('Indicaciones del médico', 'Hoja de indicaciones vigente. Los medicamentos se registran al aplicarlos en Registro de medicamentos.',
    $vigente ? '<a class="btn btn--primario" href="' . e(enfermeria_url($a, 'medicamentos')) . '">' . icono('farmacia') . 'Registrar medicamentos</a>' : '');
?>
<?php if ($hojas): ?>
  <div class="md-linea" role="list" aria-label="Hojas de indicaciones">
    <?php foreach (array_slice($hojas, 0, 10) as $i => $h): $act = $ver && (int) $ver['id_ord_med'] === (int) $h['id_ord_med']; ?>
      <a role="listitem" class="md-linea__nota <?= $i === 0 ? 'md-estado--firmada' : 'md-estado--anulada' ?><?= $act ? ' activo' : '' ?>" href="<?= e($ruta(['hoja' => $h['id_ord_med']])) ?>">
        <b><?= e(date('d/m/Y H:i', strtotime($h['momento']))) ?></b><span><?= e($h['autor']) ?></span><i><?= $i === 0 ? 'Vigente' : 'Anterior' ?><?= $h['visto'] === 'SI' ? ' · revisada' : '' ?></i>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php if ($p['alergias']): ?><div class="md-alergia md-alergia--chica"><?= icono('alerta') ?>Alergias: <b><?= e($p['alergias']) ?></b></div><?php endif; ?>
<div class="fila">
  <section class="tarjeta ancho pila">
    <?php if (!$ver): ?><p class="vacio">El médico aún no indica.</p>
    <?php else: ?>
      <div class="md-form__firma">
        <span><?= icono('agenda') ?><b><?= e(date('d/m/Y H:i', strtotime($ver['momento']))) ?></b></span>
        <span><?= icono('usuario') ?><b><?= e($ver['autor']) ?></b></span>
        <?php if (trim((string) $ver['enfermera_tes']) !== ''): ?><span class="md-verbal">Orden verbal · testigo <?= e($ver['enfermera_tes']) ?></span><?php endif; ?>
        <?php if ($ver['visto'] === 'SI'): ?><span class="chip chip--ok">Revisada</span>
        <?php elseif ((int) $ver['id_ord_med'] === (int) $vigente['id_ord_med']): ?>
          <form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="visto"><input type="hidden" name="id" value="<?= (int) $ver['id_ord_med'] ?>"><button class="btn btn--chico btn--primario"><?= icono('check') ?>Marcar como revisada</button></form>
        <?php endif; ?>
      </div>
      <?= orden_html($ver) ?>
    <?php endif; ?>
  </section>

  <?php if ($puede_verbal): ?>
  <aside class="lateral">
    <form class="tarjeta pila enf-form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="verbal">
      <h3 class="enf-form__titulo"><?= icono('estetoscopio') ?>Orden verbal</h3>
      <p class="texto-tenue">Solo en urgencias. Se agrega a la hoja vigente con el nombre del médico y de la enfermera testigo.</p>
      <label class="campo"><span class="campo__etiqueta">Médico que ordena</span>
        <select class="entrada" name="medico_id" required><option value="">Elige…</option><?php foreach (medicos_activos() as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['nombre']) ?></option><?php endforeach; ?></select></label>
      <label class="campo"><span class="campo__etiqueta">Tipo</span>
        <select class="entrada" name="tipo"><option value="medicamento">Medicamento (dosis, vía y periodicidad)</option><option value="otro">Otra indicación</option></select></label>
      <label class="campo"><span class="campo__etiqueta">Orden</span><textarea class="entrada" name="orden" rows="3" required></textarea></label>
      <label class="campo"><span class="campo__etiqueta">Enfermera testigo</span><input class="entrada" name="testigo" required minlength="5" placeholder="Nombre completo"></label>
      <button class="btn btn--primario"><?= icono('check') ?>Registrar orden verbal</button>
    </form>
  </aside>
  <?php endif; ?>
</div>
<?php enfermeria_fin();
