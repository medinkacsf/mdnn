<?php
// Médico › Receta hospitalización. Reglamento de Insumos para la Salud, arts. 29 y 30:
// nombre, domicilio y cédula de quien prescribe, fecha y firma; por medicamento: presentación,
// dosis, vía de administración, frecuencia y duración del tratamiento.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    requiere_permiso('recetas');
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'crear') {
            if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
            $tipo = ($_POST['tipo'] ?? '') === 'egreso' ? 'egreso' : 'hospitalizacion';
            $lineas = [];
            foreach ($_POST['l'] ?? [] as $l) {
                $l = array_map(fn($v) => trim((string) $v), $l);
                if (($l['medicamento'] ?? '') === '' && empty($l['producto_id'])) continue;
                $prod = !empty($l['producto_id']) ? fila('SELECT item_id AS id, item_name AS nombre, item_grams AS presentacion FROM item WHERE item_id = ?', [(int) $l['producto_id']]) : null;
                $med = $l['medicamento'] !== '' ? $l['medicamento'] : ($prod['nombre'] ?? '');
                foreach (['dosis' => 'la dosis', 'via' => 'la vía de administración', 'frecuencia' => 'la frecuencia', 'duracion' => 'la duración del tratamiento'] as $k => $t) {
                    if (($l[$k] ?? '') === '') throw new RuntimeException('Falta ' . $t . ' de ' . $med . ' (art. 30 del Reglamento de Insumos para la Salud).');
                }
                $lineas[] = ['medicamento' => mb_substr($med, 0, 200), 'presentacion' => mb_substr($l['presentacion'] ?: ($prod['presentacion'] ?? ''), 0, 100),
                             'dosis' => mb_substr($l['dosis'], 0, 60), 'via' => mb_substr($l['via'], 0, 40), 'frecuencia' => mb_substr($l['frecuencia'], 0, 60),
                             'duracion' => mb_substr($l['duracion'], 0, 60), 'cantidad' => mb_substr($l['cantidad'] ?? '', 0, 40), 'indicaciones' => mb_substr($l['indicaciones'] ?? '', 0, 255)];
            }
            if (!$lineas) throw new RuntimeException('Agrega al menos un medicamento.');
            $texto = receta_texto($lineas, $tipo === 'egreso');
            if (trim($_POST['observaciones'] ?? '') !== '') $texto .= "\n" . 'OBSERVACIONES: ' . mb_substr(trim($_POST['observaciones']), 0, 255);
            q('INSERT INTO receta (id_atencion, id_usua, alerg, receta, medi, reg_ssa, fecha_r_hosp) VALUES (?, ?, ?, ?, ?, ?, NOW())',
              [$a, $u['id'], mb_substr((string) $p['alergias'], 0, 50), $texto, mb_substr(nombre_usuario($u), 0, 100), mb_substr((string) $u['cedula'], 0, 50)]);
            $rid = (int) ultimo_id();
            auditar('receta.crear', 'receta', $rid, ['registro' => 'Receta ' . $rid . ' · ' . $p['paciente'], 'medicamentos' => count($lineas)]);
            avisar('ok', 'Receta #' . $rid . ' guardada. Ya la puedes imprimir.');
            ir($ruta(['r' => $rid]));
        }
    } catch (RuntimeException | PDOException $e) {
        if ((\DB::transactionLevel() > 0)) \DB::rollBack();
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta());
}

$recetas = recetas_de($a);
$productos = filas("SELECT item_id AS id, item_name AS nombre, item_grams AS presentacion FROM item WHERE activo = 'SI' AND grupo = 'MEDICAMENTOS' ORDER BY item_name");
$puede = puede('recetas') && $p['estado'] === 'activa';

// Llenar con las indicaciones vigentes de medicamentos
$pre = [];
if (!empty($_GET['desde_indicaciones'])) {
    foreach (orden_medicamentos(ordenes_de($a, 1)[0] ?? null) as $renglon) {
        $x = array_map('trim', explode('·', $renglon));
        $pre[] = ['medicamento' => $x[0] ?? $renglon, 'presentacion' => '', 'dosis' => $x[1] ?? '', 'via' => $x[2] ?? '', 'frecuencia' => $x[3] ?? '', 'duracion' => ''];
    }
}
if (!$pre) $pre = [[]];

medico_inicio($p, $s);
?>
<div class="md-nota-cabeza">
  <div><h2>Receta hospitalización</h2><p class="texto-tenue">Reglamento de Insumos para la Salud, arts. 29 y 30 · presentación, dosis, vía, frecuencia y duración</p></div>
  <?php if ($puede): ?><a class="btn" href="<?= e($ruta(['desde_indicaciones' => 1])) ?>#nueva-receta"><?= icono('check') ?>Llenar con las indicaciones vigentes</a><?php endif; ?>
</div>

<?php if ($puede): ?>
<form class="tarjeta pila md-receta-form" method="post" id="nueva-receta">
  <?= csrf_campo() ?><input type="hidden" name="accion" value="crear">
  <div class="separado"><h2>Nueva receta</h2>
    <div class="md-segmento md-segmento--chico" role="radiogroup" aria-label="Tipo de receta">
      <label><input type="radio" name="tipo" value="hospitalizacion" checked><span>Hospitalización</span></label>
      <label><input type="radio" name="tipo" value="egreso"><span>De egreso (para casa)</span></label>
    </div>
  </div>
  <div class="md-receta-lineas" data-lineas-pedido>
    <?php foreach ($pre as $i => $l): ?>
    <div class="md-receta-linea" data-linea>
      <select class="entrada" name="l[<?= $i ?>][producto_id]" aria-label="Medicamento del catálogo" data-receta-producto>
        <option value="">Del catálogo…</option>
        <?php foreach ($productos as $pr): ?><option value="<?= (int) $pr['id'] ?>" data-nombre="<?= e($pr['nombre']) ?>" data-presentacion="<?= e($pr['presentacion']) ?>"<?= (int) ($l['producto_id'] ?? 0) === (int) $pr['id'] ? ' selected' : '' ?>><?= e($pr['nombre']) ?></option><?php endforeach; ?>
      </select>
      <input class="entrada" name="l[<?= $i ?>][medicamento]" placeholder="Medicamento (genérico)" aria-label="Medicamento" value="<?= e($l['medicamento'] ?? '') ?>" data-receta-nombre>
      <input class="entrada" name="l[<?= $i ?>][presentacion]" placeholder="Presentación" aria-label="Presentación" value="<?= e($l['presentacion'] ?? '') ?>" data-receta-presentacion>
      <input class="entrada" name="l[<?= $i ?>][dosis]" placeholder="Dosis *" aria-label="Dosis" value="<?= e($l['dosis'] ?? '') ?>">
      <select class="entrada" name="l[<?= $i ?>][via]" aria-label="Vía"><option value="">Vía *</option><?php foreach (VIAS_ADMINISTRACION as $v): ?><option<?= ($l['via'] ?? '') === $v ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
      <input class="entrada" name="l[<?= $i ?>][frecuencia]" placeholder="Frecuencia *" aria-label="Frecuencia" value="<?= e($l['frecuencia'] ?? '') ?>">
      <input class="entrada" name="l[<?= $i ?>][duracion]" placeholder="Duración *" aria-label="Duración del tratamiento" value="<?= e($l['duracion'] ?? '') ?>">
      <input class="entrada" name="l[<?= $i ?>][cantidad]" placeholder="Cantidad" aria-label="Cantidad a surtir" value="">
      <input class="entrada md-receta-linea__ind" name="l[<?= $i ?>][indicaciones]" placeholder="Indicaciones adicionales" aria-label="Indicaciones adicionales" value="">
      <button class="btn-icono" type="button" data-quitar-linea aria-label="Quitar"><?= icono('basura') ?></button>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="en-linea"><button class="btn btn--suave" type="button" data-agregar-linea data-renumerar><?= icono('mas') ?>Otro medicamento</button></div>
  <label class="campo"><span class="campo__etiqueta">Observaciones</span><input class="entrada" name="observaciones" maxlength="255"></label>
  <div><button class="btn btn--primario"><?= icono('check') ?>Guardar receta</button></div>
</form>
<?php endif; ?>

<?php if (!$recetas): ?><section class="tarjeta md-vacio"><span class="md-vacio__icono"><?= icono('recibo') ?></span><h3>Sin recetas en esta atención</h3></section><?php endif; ?>
<div class="md-recetas">
  <?php foreach ($recetas as $r): ?>
    <article class="tarjeta md-receta<?= $r['estado'] === 'cancelada' ? ' md-receta--cancelada' : '' ?><?= (int) ($_GET['r'] ?? 0) === (int) $r['id'] ? ' md-receta--nueva' : '' ?>">
      <div class="md-receta__cabeza">
        <div><b>Receta #<?= (int) $r['id'] ?></b> <span class="chip"><?= $r['tipo'] === 'egreso' ? 'De egreso' : 'Hospitalización' ?></span><?= $r['estado'] === 'cancelada' ? ' <span class="chip chip--peligro">Cancelada</span>' : '' ?>
          <small><?= e(fecha_hora($r['creado_en'])) ?> · <?= e($r['medico']) ?><?= $r['cedula'] ? ' · Céd. ' . e($r['cedula']) : '' ?></small></div>
        <div class="en-linea">
          <?php if ($r['estado'] === 'activa'): ?><a class="btn btn--chico" href="<?= e(url('medico/imprimir?a=' . $a . '&r[]=' . (int) $r['id'])) ?>" target="_blank"><?= icono('imprimir') ?>Imprimir</a><?php endif; ?>
        </div>
      </div>
      <ol class="md-receta__lista">
        <?php foreach ($r['renglones'] as $l): $x = array_map('trim', explode('·', $l)); ?>
          <li><b><?= e(array_shift($x)) ?></b><?= $x ? ' <span>' . e(implode(' · ', $x)) . '</span>' : '' ?></li>
        <?php endforeach; ?>
      </ol>
    </article>
  <?php endforeach; ?>
</div>
<?php medico_fin();
