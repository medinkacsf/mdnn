<?php
// Enfermería › Registro de medicamentos (NOM-004 9.1.3: fecha, hora, cantidad y vía de los medicamentos prescritos).
// Se guarda en medica_enf, como en SIMA. Los medicamentos indicados salen de la hoja de indicaciones vigente.
const UNIDADES_DOSIS = ['mg', 'g', 'mcg', 'ml', 'UI', 'mEq', 'gotas', 'tableta(s)', 'cápsula(s)', 'ampolleta(s)', 'disparo(s)', 'aplicación'];
$fecha = enf_fecha();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    requiere_permiso('ministraciones');
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'aplicar') {
            if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
            $cuando = enf_momento_post();
            $desc = trim($_POST['medicamento'] ?? '');
            $dosis = trim($_POST['dosis'] ?? '');
            $unidad = $_POST['unidad'] ?? '';
            $via = $_POST['via'] ?? '';
            if ($desc === '') throw new RuntimeException('Escribe o elige el medicamento.');
            if ($dosis === '') throw new RuntimeException('Escribe la dosis (cantidad) aplicada.');
            if (!in_array($unidad, UNIDADES_DOSIS, true)) throw new RuntimeException('Elige la unidad de medida.');
            if (!in_array($via, VIAS_ADMINISTRACION, true)) throw new RuntimeException('Elige la vía.');
            $h = (int) date('G', strtotime($cuando));
            $f = sin_nulos('medica_enf', [
                'id_atencion' => $a, 'fecha_mat' => date('Y-m-d', strtotime($cuando)), 'hora_mat' => date('H:i', strtotime($cuando)),
                'turno' => mb_strtoupper(TURNOS[enf_turno($h)][0]), 'medicam_mat' => mb_substr($desc, 0, 150), 'dosis_mat' => mb_substr($dosis, 0, 150), 'unimed' => $unidad,
                'via_mat' => mb_substr($via, 0, 150), 'frec_mat' => mb_substr(trim($_POST['frecuencia'] ?? ''), 0, 150), 'horario_mat' => mb_substr(trim($_POST['horario'] ?? ''), 0, 150),
                'id_usua' => $u['id'], 'enf_fecha' => date('Y-m-d H:i:s'), 'tipo' => 'MEDICAMENTO', 'otro' => mb_substr(trim($_POST['observaciones'] ?? ''), 0, 255),
                'neonato' => 'NO', 'cantidad' => '', 'surtido' => 'NO', 'cart_id' => 0, 'material_id' => 0, 'material' => 'NO',
            ]);
            q('INSERT INTO medica_enf (' . implode(', ', array_keys($f)) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')', array_values($f));
            auditar('medicamento.aplicar', 'medica_enf', (int) ultimo_id(), ['registro' => $desc . ' ' . $dosis . ' ' . $unidad, 'paciente' => $p['paciente'], 'hora' => date('d/m H:i', strtotime($cuando))]);
            avisar('ok', 'Aplicación registrada: ' . $desc . '.');
        } elseif ($accion === 'quitar') {
            // medica_enf no tiene estado: el registro equivocado se quita y queda en la auditoría
            $m = fila('SELECT * FROM medica_enf WHERE id_med_reg = ? AND id_atencion = ?', [(int) $_POST['id'], $a]);
            if (!$m) throw new RuntimeException('El registro ya no existe.');
            if ((int) $m['id_usua'] !== (int) $u['id'] && $u['rol'] !== 'admin') throw new RuntimeException('Solo quien lo registró puede quitarlo.');
            if ($m['fecha_mat'] !== date('Y-m-d') && $u['rol'] !== 'admin') throw new RuntimeException('Solo se puede quitar un registro del mismo día.');
            $mot = trim($_POST['motivo'] ?? '');
            if (mb_strlen($mot) < 3) throw new RuntimeException('Escribe el motivo.');
            q('DELETE FROM medica_enf WHERE id_med_reg = ?', [$m['id_med_reg']]);
            auditar('medicamento.anular', 'medica_enf', (int) $m['id_med_reg'], ['motivo' => $mot, 'registro' => $m['medicam_mat'] . ' ' . $m['dosis_mat'] . ' ' . $m['unimed'] . ' · ' . $m['fecha_mat'] . ' ' . $m['hora_mat']]);
            avisar('ok', 'Registro quitado. Queda constancia en la auditoría.');
        }
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta(['f' => substr($_POST['fecha'] ?? $fecha, 0, 10)]));
}

$hoja = ordenes_de($a, 1)[0] ?? null;
$indicados = orden_medicamentos($hoja);
$sel = isset($_GET['i']) ? ($indicados[(int) $_GET['i']] ?? null) : null;
$pre = $sel ? array_map('trim', explode('·', $sel)) : [];
$pre_dosis = ['', ''];
if (!empty($pre[1]) && preg_match('/^\s*([\d.,\/]+)\s*(.*)$/u', $pre[1], $m)) {
    $pre_dosis = [$m[1], ''];
    foreach (UNIDADES_DOSIS as $un) if (mb_strtolower($un) === mb_strtolower(trim($m[2]))) $pre_dosis[1] = $un;
}
$productos = filas("SELECT item_name AS nombre, item_grams AS presentacion FROM item WHERE activo = 'SI' AND grupo = 'MEDICAMENTOS' ORDER BY item_name");
$hechas = filas("SELECT m.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM medica_enf m LEFT JOIN " . SQL_USUARIOS . " us ON us.id = m.id_usua
                  WHERE m.id_atencion = ? AND m.fecha_mat = ? ORDER BY m.hora_mat, m.id_med_reg", [$a, $fecha]);
$ultima = [];
foreach (filas('SELECT medicam_mat, MAX(TIMESTAMP(fecha_mat, hora_mat)) AS u FROM medica_enf WHERE id_atencion = ? GROUP BY medicam_mat', [$a]) as $x) $ultima[mb_strtoupper($x['medicam_mat'])] = $x['u'];
$puede = puede('ministraciones') && $p['estado'] === 'activa';

enfermeria_inicio($p, $s);
enf_cabeza('Registro de medicamentos', 'NOM-004-SSA3-2012 · 9.1.3 · fecha, hora, cantidad y vía', enf_navegar_fecha($fecha, $ruta));
?>
<?php if ($p['alergias']): ?><div class="md-alergia md-alergia--chica"><?= icono('alerta') ?>Alergias: <b><?= e($p['alergias']) ?></b></div><?php endif; ?>
<div class="fila">
  <section class="tarjeta ancho pila">
    <div class="tarjeta__cabeza"><h2>Indicados por el médico</h2>
      <?php if ($hoja): ?><span class="texto-tenue">Hoja del <?= e(date('d/m H:i', strtotime($hoja['momento']))) ?> · <?= e($hoja['autor']) ?></span><?php endif; ?></div>
    <?php if (!$indicados): ?><p class="vacio">La hoja de indicaciones vigente no tiene medicamentos.</p><?php endif; ?>
    <div class="lista">
      <?php foreach ($indicados as $i => $m): $nombre = mb_strtoupper(trim(explode('·', $m)[0])); $ult = null;
        foreach ($ultima as $k => $t) if (str_starts_with($nombre, $k) || str_starts_with($k, $nombre)) $ult = $t; ?>
        <div class="lista__fila<?= $sel === $m ? ' lista__fila--activa' : '' ?>">
          <span class="lista__icono"><?= icono('farmacia') ?></span>
          <span class="lista__texto"><span class="lista__titulo"><?= e($m) ?></span><span class="lista__detalle"><?= $ult ? 'Última aplicación ' . e(fecha_hora($ult)) : 'Sin aplicaciones registradas' ?></span></span>
          <?php if ($puede): ?><a class="btn btn--chico btn--primario" href="<?= e($ruta(['i' => $i, 'f' => $fecha])) ?>#aplicar">Aplicar</a><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($puede): ?>
  <aside class="lateral">
    <form class="tarjeta pila enf-form" method="post" id="aplicar">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="aplicar">
      <h3 class="enf-form__titulo"><?= icono('farmacia') ?>Registrar aplicación</h3>
      <label class="campo"><span class="campo__etiqueta">Medicamento</span>
        <input class="entrada" name="medicamento" list="dl-med-enf" required value="<?= e($pre[0] ?? '') ?>">
        <datalist id="dl-med-enf"><?php foreach ($productos as $m): ?><option value="<?= e(trim($m['nombre'] . ' ' . $m['presentacion'])) ?>"><?php endforeach; ?></datalist></label>
      <div class="enf-rejilla enf-rejilla--2">
        <label class="campo"><span class="campo__etiqueta">Dosis</span><input class="entrada" name="dosis" required value="<?= e($pre_dosis[0]) ?>"></label>
        <label class="campo"><span class="campo__etiqueta">Unidad</span><select class="entrada" name="unidad" required><option value="">…</option><?php foreach (UNIDADES_DOSIS as $un): ?><option<?= $un === $pre_dosis[1] ? ' selected' : '' ?>><?= e($un) ?></option><?php endforeach; ?></select></label>
        <label class="campo"><span class="campo__etiqueta">Vía</span><select class="entrada" name="via" required><option value="">…</option><?php foreach (VIAS_ADMINISTRACION as $v): ?><option<?= $v === ($pre[2] ?? '') ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
        <label class="campo"><span class="campo__etiqueta">Frecuencia</span><input class="entrada" name="frecuencia" value="<?= e($pre[3] ?? '') ?>"></label>
      </div>
      <div class="enf-rejilla enf-rejilla--2"><?= enf_campos_momento($fecha) ?></div>
      <label class="campo"><span class="campo__etiqueta">Observaciones</span><input class="entrada" name="observaciones" maxlength="255"></label>
      <button class="btn btn--primario"><?= icono('check') ?>Registrar</button>
    </form>
  </aside>
  <?php endif; ?>
</div>

<section class="tarjeta">
  <div class="tarjeta__cabeza"><h2>Aplicados el <?= e(date('d/m/Y', strtotime($fecha))) ?></h2><span class="chip"><?= count($hechas) ?></span></div>
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Hora</th><th scope="col">Turno</th><th scope="col">Medicamento</th><th scope="col">Dosis</th><th scope="col">Vía</th><th scope="col">Frecuencia</th><th scope="col">Registró</th><th scope="col"></th></tr></thead>
    <tbody>
    <?php foreach ($hechas as $m): ?>
      <tr><td class="nowrap"><b><?= e($m['hora_mat']) ?></b></td><td><?= e(ucfirst(mb_strtolower((string) $m['turno']))) ?></td><td><?= e($m['medicam_mat']) ?><?= trim((string) $m['otro']) !== '' ? '<br><small class="texto-tenue">' . e($m['otro']) . '</small>' : '' ?></td>
        <td><?= e(trim($m['dosis_mat'] . ' ' . $m['unimed'])) ?></td><td><?= e($m['via_mat']) ?></td><td><?= e($m['frec_mat']) ?></td><td><?= e($m['quien']) ?></td>
        <td><?php if ($puede && ((int) $m['id_usua'] === (int) $u['id'] || $u['rol'] === 'admin')): ?>
          <details class="md-suspender"><summary class="btn btn--chico btn--suave">Quitar</summary>
            <form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="accion" value="quitar"><input type="hidden" name="id" value="<?= (int) $m['id_med_reg'] ?>"><input type="hidden" name="fecha" value="<?= e($fecha) ?>">
              <input class="entrada entrada--chica" name="motivo" placeholder="Motivo" required minlength="3" aria-label="Motivo"><button class="btn btn--chico btn--peligro">Quitar</button></form></details>
        <?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$hechas): ?><tr><td colspan="8" class="vacio">Sin aplicaciones este día.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php enfermeria_fin();
