<?php
// Médico › Aviso de alta: el médico avisa que el paciente se va (con su nota de egreso, NOM-004 8.8)
// y Administrativo › Censo da el alta y cierra la cuenta.
$egreso = fila("SELECT n.id, n.firmada_en, n.datos FROM " . T_NOTAS_DATOS . " n
                 WHERE n.atencion_id = ? AND n.clave = 'nota_egreso' AND n.estado = 'firmada' ORDER BY n.firmada_en DESC LIMIT 1", [$a]);
$motivo_nota = $egreso ? (nota_contenido($egreso)['cond'] ?? '') : '';
$sugerido = ['MEJORÍA' => 'mejoria', 'CURACIÓN' => 'mejoria', 'ALTA VOLUNTARIA' => 'voluntaria', 'TRASLADO' => 'traslado', 'MÁXIMO BENEFICIO' => 'maximo_beneficio', 'DEFUNCIÓN' => 'defuncion'][$motivo_nota] ?? '';
$requiere_egreso = in_array($p['tipo'], ['hospitalizacion', 'urgencias', 'observacion', 'ambulatorio'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    requiere_permiso('alta.aviso');
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'avisar') {
            if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
            if ($p['aviso_alta']) throw new RuntimeException('Ya hay un aviso de alta activo.');
            if ($requiere_egreso && !$egreso) throw new RuntimeException('Primero firma la nota de egreso (NOM-004, numeral 8.8).');
            $motivo = $_POST['motivo'] ?? '';
            if (!isset(MOTIVOS_ALTA[$motivo])) throw new RuntimeException('Elige el motivo del alta.');
            $fecha = strtotime($_POST['fecha_prevista'] ?? '');
            if (!$fecha) throw new RuntimeException('Escribe la fecha y hora prevista del alta.');
            // Como SIMA: renglón en alta y dat_ingreso.alta_med = 'SI'; Censo y el mapa ven alta_programada
            $texto = mb_strtoupper(MOTIVOS_ALTA[$motivo]);
            q('INSERT INTO alta (id_atencion, id_usua, alta_por, fech_alta, hor_alta, nom_med, obs_med, fecha_altamed) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
              [$a, $u['id'], $texto, date('Y-m-d', $fecha), date('H:i:s', $fecha), mb_substr(nombre_usuario($u), 0, 100), mb_substr(trim($_POST['observaciones'] ?? ''), 0, 1200)]);
            q("UPDATE dat_ingreso SET alta_med = 'SI', fecha_alt_med = ?, hora_alt_med = ?, motivo_alta = ?, edo_salud = ?, alta_programada = ?, alta_programada_por = ? WHERE id_atencion = ?",
              [date('Y-m-d', $fecha), date('H:i:s', $fecha), $texto, mb_substr($texto, 0, 50), date('Y-m-d H:i:s', $fecha), $u['id'], $a]);
            auditar('alta.aviso', 'dat_ingreso', $a, ['registro' => $p['paciente'] . ' · Exp. ' . $p['expediente'], 'motivo' => MOTIVOS_ALTA[$motivo], 'prevista' => date('d/m/Y H:i', $fecha)]);
            avisar('ok', 'Aviso de alta enviado. Administrativo ya lo ve en Censo para cerrar la cuenta y dar el alta.');
        } elseif ($accion === 'cancelar' && $p['aviso_alta']) {
            q("UPDATE dat_ingreso SET alta_med = 'NO', alta_programada = NULL, alta_programada_por = NULL WHERE id_atencion = ?", [$a]);
            auditar('alta.aviso_cancelar', 'dat_ingreso', $a, ['registro' => $p['paciente']]);
            avisar('ok', 'Aviso de alta cancelado.');
        }
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta());
}

$av = $p['aviso_alta'];
$historial = filas("SELECT al.id_alta AS id, al.alta_por AS motivo, TIMESTAMP(al.fech_alta, al.hor_alta) AS fecha_prevista, COALESCE(al.fecha_altamed, TIMESTAMP(al.fech_alta, al.hor_alta)) AS creado_en,
                           IFNULL(TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)), al.nom_med) AS medico,
                           IF(al.id_alta = ?, 'activo', 'cancelado') AS estado
                      FROM alta al LEFT JOIN " . SQL_USUARIOS . " m ON m.id = al.id_usua WHERE al.id_atencion = ? ORDER BY al.id_alta DESC", [(int) ($av['id'] ?? 0), $a]);
$puede = puede('alta.aviso') && $p['estado'] === 'activa';

medico_inicio($p, $s);
?>
<div class="md-nota-cabeza">
  <div><h2>Aviso de alta</h2><p class="texto-tenue">El médico avisa; Administrativo › Censo da el alta y cierra la cuenta. Requiere la nota de egreso firmada (NOM-004, 8.8).</p></div>
</div>

<div class="md-alta">
  <ol class="md-pasos" aria-label="Pasos del alta">
    <li class="<?= $egreso || !$requiere_egreso ? 'hecho' : 'actual' ?>"><span><?= icono('nota') ?></span><b>Nota de egreso</b><small><?= $egreso ? 'Firmada ' . e(fecha_hora($egreso['firmada_en'])) : ($requiere_egreso ? 'Pendiente' : 'No se requiere en consulta') ?></small>
      <?php if (!$egreso && $requiere_egreso): ?><a class="btn btn--chico btn--primario" href="<?= e(medico_url($a, 'notas', 'egreso')) ?>">Elaborar</a><?php endif; ?></li>
    <li class="<?= $av ? 'hecho' : (($egreso || !$requiere_egreso) && $p['estado'] === 'activa' ? 'actual' : '') ?>"><span><?= icono('flecha') ?></span><b>Aviso de alta</b><small><?= $av ? 'Enviado ' . e(fecha_hora($av['creado_en'])) : 'Lo da el médico' ?></small></li>
    <li class="<?= $p['estado'] === 'alta' ? 'hecho' : ($av ? 'actual' : '') ?>"><span><?= icono('caja') ?></span><b>Alta administrativa</b><small><?= $p['estado'] === 'alta' ? 'Dada ' . e(fecha_hora($p['alta_en'])) : 'Administrativo › Censo' ?></small></li>
  </ol>

  <?php if ($av): ?>
    <section class="tarjeta md-aviso">
      <span class="md-aviso__icono"><?= icono('check') ?></span>
      <div>
        <h3>Aviso de alta activo</h3>
        <p><b><?= e($av['motivo']) ?></b> · prevista para el <b><?= e(date('d/m/Y H:i', strtotime($av['fecha_prevista']))) ?></b></p>
        <?php if ($av['observaciones']): ?><p class="texto-tenue"><?= e($av['observaciones']) ?></p><?php endif; ?>
      </div>
      <?php if ($puede): ?><form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="cancelar"><button class="btn btn--suave" onclick="return confirm('¿Cancelar el aviso de alta?')">Cancelar aviso</button></form><?php endif; ?>
    </section>
  <?php elseif ($p['estado'] !== 'activa'): ?>
    <section class="tarjeta md-vacio"><h3>La atención ya fue dada de alta</h3></section>
  <?php elseif ($puede): ?>
    <form class="tarjeta pila md-aviso-form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="avisar">
      <?php if ($requiere_egreso && !$egreso): ?><div class="alerta alerta--aviso">Falta la nota de egreso firmada. <a class="negritas" href="<?= e(medico_url($a, 'notas', 'egreso')) ?>">Elaborarla</a>.</div><?php endif; ?>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">Motivo del alta <span class="req">*</span></span>
          <select class="entrada" name="motivo" required><option value="">Selecciona…</option><?php foreach (MOTIVOS_ALTA as $k => $t): ?><option value="<?= $k ?>"<?= $k === $sugerido ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
        <label class="campo"><span class="campo__etiqueta">Fecha y hora prevista <span class="req">*</span></span><input class="entrada" type="datetime-local" name="fecha_prevista" required value="<?= date('Y-m-d\TH:i') ?>"></label>
      </div>
      <label class="campo"><span class="campo__etiqueta">Observaciones para Administrativo</span><input class="entrada" name="observaciones" maxlength="255" placeholder="Por ejemplo: se va con receta, esperar al familiar…"></label>
      <button class="btn btn--primario"<?= $requiere_egreso && !$egreso ? ' disabled' : '' ?>><?= icono('enviar') ?>Dar aviso de alta</button>
    </form>
  <?php endif; ?>

  <?php if ($historial): ?>
    <section class="tarjeta"><div class="tarjeta__cabeza"><h2>Historial de avisos</h2></div>
      <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Motivo</th><th scope="col">Prevista</th><th scope="col">Médico</th><th scope="col">Estado</th></tr></thead><tbody>
        <?php foreach ($historial as $h): ?><tr><td class="nowrap"><?= e(fecha_hora($h['creado_en'])) ?></td><td><?= e($h['motivo']) ?></td><td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($h['fecha_prevista']))) ?></td><td><?= e($h['medico']) ?></td><td><span class="chip<?= $h['estado'] === 'activo' ? ' chip--ok' : '' ?>"><?= e(ucfirst($h['estado'])) ?></span></td></tr><?php endforeach; ?>
      </tbody></table></div></section>
  <?php endif; ?>
</div>
<?php medico_fin();
