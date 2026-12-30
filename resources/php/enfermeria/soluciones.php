<?php
// Enfermería › Registro de soluciones/aminas: inicio, ml/h, término, tipo de catéter y volumen total.
$fecha = enf_fecha();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    requiere_permiso('soluciones');
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'agregar') {
            if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
            $iid = (int) ($_POST['indicacion_id'] ?? 0);
            $ind = $iid ? fila("SELECT * FROM indicaciones WHERE id = ? AND atencion_id = ? AND estado = 'activa'", [$iid, $a]) : null;
            $sol = trim($_POST['solucion'] ?? '') ?: ($ind['descripcion'] ?? '');
            if (mb_strlen($sol) < 3) throw new RuntimeException('Escribe la solución o amina.');
            $ini = strtotime($_POST['inicio_en'] ?? '');
            if (!$ini || $ini > time() + 600) throw new RuntimeException('Escribe la hora de inicio (no futura).');
            $fin = trim($_POST['termino_en'] ?? '') !== '' ? strtotime($_POST['termino_en']) : null;
            if ($fin !== null && (!$fin || $fin < $ini)) throw new RuntimeException('El término debe ser después del inicio.');
            $mlh = trim($_POST['ml_hora'] ?? '') !== '' ? (float) $_POST['ml_hora'] : null;
            $vol = trim($_POST['volumen_total'] ?? '') !== '' ? (float) $_POST['volumen_total'] : null;
            if (($mlh !== null && ($mlh <= 0 || $mlh > 2000)) || ($vol !== null && ($vol <= 0 || $vol > 20000))) throw new RuntimeException('Revisa ml/h y volumen total.');
            $nuevo = rc_insertar($a, 'enf_soluciones', ['indicacion_id' => $ind['id'] ?? null, 'solucion' => mb_substr($sol, 0, 200), 'inicio_en' => date('Y-m-d H:i:s', $ini),
                'ml_hora' => $mlh, 'termino_en' => $fin ? date('Y-m-d H:i:s', $fin) : null, 'tipo_cateter' => mb_substr(trim($_POST['tipo_cateter'] ?? ''), 0, 60) ?: null,
                'volumen_total' => $vol, 'pvc' => mb_substr(trim($_POST['pvc'] ?? ''), 0, 20) ?: null], date('Y-m-d H:i:s', $ini), null, (int) $u['id']);
            auditar('solucion.registrar', 'registros_clinicos', $nuevo, ['registro' => $sol, 'paciente' => $p['paciente']]);
            avisar('ok', 'Solución registrada.');
        } elseif ($accion === 'terminar') {
            $x = fila('SELECT * FROM ' . rc_vista('enf_soluciones', 'enf_soluciones') . ' WHERE id = ? AND atencion_id = ? AND anulado = 0 AND termino_en IS NULL', [(int) $_POST['id'], $a]);
            if (!$x) throw new RuntimeException('La solución ya está terminada.');
            $vol = trim($_POST['volumen_total'] ?? '') !== '' ? (float) $_POST['volumen_total'] : $x['volumen_total'];
            rc_actualizar((int) $x['id'], ['termino_en' => date('Y-m-d H:i:s'), 'volumen_total' => $vol]);
            auditar('solucion.terminar', 'registros_clinicos', (int) $x['id'], ['registro' => $x['solucion']]);
            avisar('ok', 'Solución terminada.');
        } elseif ($accion === 'anular_solucion') {
            $x = fila('SELECT * FROM ' . rc_vista('enf_soluciones', 'enf_soluciones') . ' WHERE id = ? AND atencion_id = ? AND anulado = 0', [(int) $_POST['id'], $a]);
            if (!$x) throw new RuntimeException('El registro ya no existe.');
            if ((int) $x['usuario_id'] !== (int) $u['id'] && $u['rol'] !== 'admin') throw new RuntimeException('Solo quien lo registró puede anularlo.');
            $mot = trim($_POST['motivo'] ?? '');
            if (mb_strlen($mot) < 3) throw new RuntimeException('Escribe el motivo.');
            q('UPDATE registros_clinicos SET anulado = 1, anulado_por = ?, motivo_anulado = ? WHERE id = ?', [$u['id'], mb_substr($mot, 0, 200), $x['id']]);
            auditar('solucion.anular', 'registros_clinicos', (int) $x['id'], ['motivo' => $mot]);
            avisar('ok', 'Registro anulado.');
        }
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta(['f' => $fecha]));
}

$indicadas = filas("SELECT * FROM indicaciones WHERE atencion_id = ? AND estado = 'activa' AND tipo IN ('solucion','medicamento') ORDER BY tipo = 'solucion' DESC, inicio_en", [$a]);
$lista = filas("SELECT x.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . rc_vista('enf_soluciones') . " x JOIN " . SQL_USUARIOS . " us ON us.id = x.usuario_id
                 WHERE x.atencion_id = ? AND (x.termino_en IS NULL OR DATE(x.inicio_en) = ? OR DATE(x.termino_en) = ?) ORDER BY x.termino_en IS NULL DESC, x.inicio_en DESC", [$a, $fecha, $fecha]);
$puede = puede('soluciones') && $p['estado'] === 'activa';
$ml = fn($n) => $n === null ? '' : rtrim(rtrim(number_format((float) $n, 2), '0'), '.');

enfermeria_inicio($p, $s);
enf_cabeza('Registro de soluciones/aminas', 'Soluciones y aminas administradas al paciente: velocidad, catéter y volumen total', enf_navegar_fecha($fecha, $ruta));
?>
<?php if ($puede): ?>
<form class="tarjeta pila enf-form" method="post">
  <?= csrf_campo() ?><input type="hidden" name="accion" value="agregar">
  <h3 class="enf-form__titulo"><?= icono('cubo') ?>Registrar solución/amina administrada</h3>
  <div class="enf-rejilla enf-rejilla--2">
    <label class="campo"><span class="campo__etiqueta">Indicada por el médico</span><select class="entrada" name="indicacion_id"><option value="">— Escribirla —</option><?php foreach ($indicadas as $i): ?><option value="<?= (int) $i['id'] ?>"><?= e($i['descripcion']) ?></option><?php endforeach; ?></select></label>
    <label class="campo"><span class="campo__etiqueta">Soluciones/aminas</span><input class="entrada" name="solucion" maxlength="200" placeholder="Si no está indicada: Sol. Hartmann 1000 ml, Norepinefrina…"></label>
  </div>
  <div class="enf-rejilla enf-rejilla--4">
    <label class="campo"><span class="campo__etiqueta">Inicio <span class="req">*</span></span><input class="entrada" type="datetime-local" name="inicio_en" required value="<?= date('Y-m-d\TH:i') ?>"></label>
    <label class="campo"><span class="campo__etiqueta">ml/h</span><input class="entrada" type="number" name="ml_hora" min="0.1" max="2000" step="0.1"></label>
    <label class="campo"><span class="campo__etiqueta">Término</span><input class="entrada" type="datetime-local" name="termino_en"></label>
    <label class="campo"><span class="campo__etiqueta">Tipo de catéter</span><input class="entrada" name="tipo_cateter" maxlength="60" placeholder="Periférico 20G, CVC…"></label>
    <label class="campo"><span class="campo__etiqueta">Volumen total (ml)</span><input class="entrada" type="number" name="volumen_total" min="1" max="20000" step="0.1"></label>
    <label class="campo"><span class="campo__etiqueta">PVC</span><input class="entrada" name="pvc" maxlength="20" placeholder="cmH₂O"></label>
  </div>
  <div><button class="btn btn--primario"><?= icono('mas') ?>Agregar</button></div>
</form>
<?php endif; ?>
<section class="tarjeta">
  <div class="tarjeta__cabeza"><h2>En curso y del <?= e(date('d/m/Y', strtotime($fecha))) ?></h2></div>
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Soluciones/aminas</th><th scope="col">Inicio</th><th scope="col" class="num">ml/h</th><th scope="col">Término</th><th scope="col">Catéter</th><th scope="col" class="num">Vol. total</th><th scope="col">PVC</th><th scope="col">Registró</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $x): ?>
      <tr class="<?= $x['anulado'] ? 'fila--anulada' : '' ?>"><td><b><?= e($x['solucion']) ?></b><?= $x['anulado'] ? '<br><small>Anulado: ' . e($x['motivo_anulado']) . '</small>' : '' ?></td><td class="nowrap"><?= e(fecha_hora($x['inicio_en'])) ?></td><td class="num"><?= e($ml($x['ml_hora'])) ?></td>
        <td class="nowrap"><?= $x['termino_en'] ? e(fecha_hora($x['termino_en'])) : '<span class="chip chip--ok">En curso</span>' ?></td><td><?= e($x['tipo_cateter']) ?></td><td class="num"><?= e($ml($x['volumen_total'])) ?></td><td><?= e($x['pvc']) ?></td><td><?= e($x['quien']) ?></td>
        <td class="num"><?php if (!$x['anulado'] && $puede): ?>
          <?php if (!$x['termino_en']): ?><details class="md-suspender"><summary class="btn btn--chico">Terminar</summary><form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="accion" value="terminar"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><input class="entrada entrada--chica" type="number" name="volumen_total" step="0.1" placeholder="Vol. total ml" aria-label="Volumen total"><button class="btn btn--chico btn--primario">Terminar</button></form></details><?php endif; ?>
          <?= enf_anular_html((int) $x['id'], 'anular_solucion') ?>
        <?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="9" class="vacio">Sin soluciones en este día.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php enfermeria_fin();
