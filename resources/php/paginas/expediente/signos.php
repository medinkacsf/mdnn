<?php
$u = requiere_login();
requiere_permiso('signos');

$a = (int) ($_REQUEST['a'] ?? 0);
$pac = atencion_contexto($a);
if (!$pac) abort(404, 'Atención no encontrada.');

// [campo, etiqueta, unidad, mínimo, máximo, paso]
$campos = [
    ['ta_sistolica', 'T/A sistólica', 'mmHg', 40, 300, 1],
    ['ta_diastolica', 'T/A diastólica', 'mmHg', 20, 200, 1],
    ['fc', 'Frec. cardiaca', 'lpm', 20, 250, 1],
    ['fr', 'Frec. respiratoria', 'rpm', 4, 80, 1],
    ['temperatura', 'Temperatura', '°C', 30, 45, 0.1],
    ['spo2', 'Saturación', '%', 40, 100, 1],
    ['glucosa', 'Glucosa', 'mg/dL', 10, 900, 1],
    ['dolor_eva', 'Dolor (EVA)', '0-10', 0, 10, 1],
    ['peso', 'Peso', 'kg', 0.3, 400, 0.01],
    ['talla', 'Talla', 'm', 0.2, 2.5, 0.01],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $valores = [];
    foreach ($campos as [$c, , , $min, $max]) {
        $v = trim($_POST[$c] ?? '');
        if ($v === '') { $valores[$c] = null; continue; }
        if (!is_numeric($v) || $v < $min || $v > $max) {
            avisar('peligro', 'Revisa el valor de ' . $c . ' (fuera de rango).');
            ir(url('expediente/signos?a=') . $a);
        }
        $valores[$c] = $v;
    }
    if (count(array_filter($valores, fn($v) => $v !== null)) === 0) {
        avisar('aviso', 'Captura al menos un signo vital.');
        ir(url('expediente/signos?a=') . $a);
    }
    q('INSERT INTO signos_vitales (atencion_id, ' . implode(', ', array_map(fn($c) => SIGNOS_COLUMNAS[$c] ?? $c, array_keys($valores))) . ', usuario_id) VALUES (?' . str_repeat(', ?', count($valores)) . ', ?)',
      array_merge([$a], array_values($valores), [$u['id']]));
    auditar('signos.registrar', 'signos_vitales', (int) ultimo_id());
    avisar('ok', 'Signos vitales registrados.');
    ir(url('expediente/?a=') . $a . '&t=signos');
}

layout_inicio('Signos vitales', 'camas', $pac);
?>
<section class="tarjeta encabezado">
  <div class="encabezado__titulo">
    <a class="btn-icono" href="<?= url('expediente/') ?>?a=<?= $a ?>" aria-label="Volver al expediente"><?= icono('atras') ?></a>
    <span class="icono-grande"><?= icono('signos') ?></span>
    <div><h1>Registrar signos vitales</h1><div class="subtitulo">Se guardan con tu nombre y la hora actual (<?= date('H:i') ?>)</div></div>
  </div>
</section>

<form class="tarjeta pila" method="post">
  <?= csrf_campo() ?>
  <input type="hidden" name="a" value="<?= $a ?>">
  <div class="rejilla-campos">
    <?php foreach ($campos as [$c, $etq, $uni, $min, $max, $paso]): ?>
      <label class="campo"><span class="campo__etiqueta"><?= e($etq) ?> <span class="texto-tenue"><?= e($uni) ?></span></span>
        <input class="entrada" type="number" inputmode="decimal" name="<?= $c ?>" min="<?= $min ?>" max="<?= $max ?>" step="<?= $paso ?>"></label>
    <?php endforeach; ?>
  </div>
  <div class="en-linea"><button class="btn btn--primario">Guardar signos</button><a class="btn" href="<?= url('expediente/') ?>?a=<?= $a ?>">Cancelar</a></div>
</form>
<?php layout_fin();
