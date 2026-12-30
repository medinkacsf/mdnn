<?php
// Médico › Notas médicas › Partograma (NOM-007-SSA2-2016): registro gráfico del trabajo de parto.
// Línea de alerta: 1 cm/h desde el primer registro con 4 cm o más; línea de acción: 4 h después.
const LIQUIDOS = ['Claro', 'Meconial', 'Hemático', 'No visible'];
const PLANOS_HODGE = ['I', 'II', 'III', 'IV'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    requiere_permiso('medico.partograma');
    try {
        if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
        $t = strtotime($_POST['registrado_en'] ?? '');
        if (!$t || $t > time() + 300) throw new RuntimeException('Escribe una fecha y hora válidas (no futuras).');
        $num = function (string $k, float $min, float $max, string $txt, bool $req = false) {
            $v = trim($_POST[$k] ?? '');
            if ($v === '') { if ($req) throw new RuntimeException('Falta: ' . $txt . '.'); return null; }
            $v = (float) str_replace(',', '.', $v);
            if ($v < $min || $v > $max) throw new RuntimeException($txt . ' debe estar entre ' . $min . ' y ' . $max . '.');
            return $v;
        };
        $dil = $num('dilatacion_cm', 0, 10, 'Dilatación (cm)', true);
        $fcf = $num('fcf', 50, 220, 'Frecuencia cardiaca fetal', true);
        $id = rc_insertar($a, 'partograma', [
            'dilatacion_cm' => $dil, 'borramiento_pct' => $num('borramiento_pct', 0, 100, 'Borramiento'),
            'altura_presentacion' => in_array($_POST['altura_presentacion'] ?? '', PLANOS_HODGE, true) ? $_POST['altura_presentacion'] : null,
            'contracciones_10min' => $num('contracciones_10min', 0, 10, 'Contracciones en 10 min'), 'duracion_contraccion' => $num('duracion_contraccion', 0, 180, 'Duración de la contracción'), 'fcf' => $fcf,
            'ta_sistolica' => $num('ta_sistolica', 50, 260, 'T/A sistólica'), 'ta_diastolica' => $num('ta_diastolica', 30, 160, 'T/A diastólica'),
            'pulso' => $num('pulso', 30, 220, 'Pulso materno'), 'temperatura' => $num('temperatura', 33, 43, 'Temperatura'),
            'membranas' => in_array($_POST['membranas'] ?? '', ['integras', 'rotas'], true) ? $_POST['membranas'] : null,
            'liquido_amniotico' => in_array($_POST['liquido_amniotico'] ?? '', LIQUIDOS, true) ? $_POST['liquido_amniotico'] : null,
            'oxitocina' => mb_substr(trim($_POST['oxitocina'] ?? ''), 0, 60) ?: null, 'observaciones' => mb_substr(trim($_POST['observaciones'] ?? ''), 0, 255) ?: null,
        ], date('Y-m-d H:i:s', $t), 'obstetricia', (int) $u['id']);
        auditar('partograma.registrar', 'registros_clinicos', $id, ['registro' => $p['paciente'], 'dilatacion' => $dil, 'fcf' => $fcf]);
        avisar('ok', 'Registro agregado al partograma.');
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta());
}

$reg = filas("SELECT pg.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . rc_vista('partograma') . " pg JOIN " . SQL_USUARIOS . " us ON us.id = pg.usuario_id WHERE pg.atencion_id = ? ORDER BY pg.registrado_en", [$a]);
$puede = puede('medico.partograma') && $p['estado'] === 'activa';

/** Gráfica de dilatación con líneas de alerta y de acción. */
function svg_partograma(array $reg): string
{
    $W = 720; $H = 300; $l = 44; $r = 16; $t = 14; $b = 34;
    $t0 = strtotime($reg[0]['registrado_en']);
    $horas = max(12, ceil((strtotime(end($reg)['registrado_en']) - $t0) / 3600) + 1);
    $x = fn($h) => round($l + $h / $horas * ($W - $l - $r), 1);
    $y = fn($cm) => round($t + (10 - $cm) / 10 * ($H - $t - $b), 1);
    $s = '<svg class="md-partograma" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Partograma: dilatación cervical por hora">';
    for ($cm = 0; $cm <= 10; $cm++) $s .= '<line class="md-pg__rejilla" x1="' . $l . '" x2="' . ($W - $r) . '" y1="' . $y($cm) . '" y2="' . $y($cm) . '"/><text class="md-pg__eje" x="' . ($l - 8) . '" y="' . ($y($cm) + 4) . '" text-anchor="end">' . $cm . '</text>';
    for ($h = 0; $h <= $horas; $h++) $s .= '<line class="md-pg__rejilla md-pg__rejilla--v" x1="' . $x($h) . '" x2="' . $x($h) . '" y1="' . $t . '" y2="' . ($H - $b) . '"/><text class="md-pg__eje" x="' . $x($h) . '" y="' . ($H - $b + 16) . '" text-anchor="middle">' . $h . '</text>';
    $s .= '<text class="md-pg__titulo" x="' . $l . '" y="' . ($H - 2) . '">Horas desde el primer registro</text><text class="md-pg__titulo" transform="rotate(-90)" x="' . -($H / 2) . '" y="12" text-anchor="middle">cm</text>';
    // Alerta y acción desde el primer registro con ≥ 4 cm
    foreach ($reg as $rg) {
        if ((float) $rg['dilatacion_cm'] >= 4) {
            $h0 = (strtotime($rg['registrado_en']) - $t0) / 3600; $d0 = (float) $rg['dilatacion_cm'];
            $h1 = $h0 + (10 - $d0);
            $s .= '<line class="md-pg__alerta" x1="' . $x($h0) . '" y1="' . $y($d0) . '" x2="' . $x(min($h1, $horas)) . '" y2="' . $y($h1 <= $horas ? 10 : $d0 + ($horas - $h0)) . '"/>';
            if ($h0 + 4 <= $horas) $s .= '<line class="md-pg__accion" x1="' . $x($h0 + 4) . '" y1="' . $y($d0) . '" x2="' . $x(min($h1 + 4, $horas)) . '" y2="' . $y($h1 + 4 <= $horas ? 10 : $d0 + ($horas - $h0 - 4)) . '"/>';
            $s .= '<text class="md-pg__nota md-pg__nota--alerta" x="' . ($x($h0) + 6) . '" y="' . ($y($d0) - 6) . '">Alerta</text>';
            if ($h0 + 4 <= $horas) $s .= '<text class="md-pg__nota md-pg__nota--accion" x="' . ($x($h0 + 4) + 6) . '" y="' . ($y($d0) - 6) . '">Acción</text>';
            break;
        }
    }
    $pts = array_map(fn($rg) => $x((strtotime($rg['registrado_en']) - $t0) / 3600) . ',' . $y((float) $rg['dilatacion_cm']), $reg);
    $s .= '<polyline class="md-pg__linea" points="' . implode(' ', $pts) . '"/>';
    foreach ($reg as $i => $rg) {
        [$px, $py] = explode(',', $pts[$i]);
        $s .= '<g class="md-pg__x"><path d="M' . ($px - 5) . ' ' . ($py - 5) . 'l10 10M' . ($px + 5) . ' ' . ($py - 5) . 'l-10 10"/><title>' . e(date('d/m H:i', strtotime($rg['registrado_en'])) . ' · ' . $rg['dilatacion_cm'] . ' cm · FCF ' . $rg['fcf']) . '</title></g>';
    }
    return $s . '</svg>';
}

medico_inicio($p, $s, $n);
?>
<div class="md-nota-cabeza">
  <div><h2>Partograma</h2><p class="texto-tenue">NOM-007-SSA2-2016 · vigilancia del trabajo de parto. La línea de alerta avanza 1 cm/h desde los 4 cm; la de acción, 4 horas después.</p></div>
  <span class="chip chip--grande"><?= count($reg) ?> registro<?= count($reg) === 1 ? '' : 's' ?></span>
</div>
<?php if ($p['sexo'] !== 'M'): ?><div class="alerta alerta--info">El partograma se usa en pacientes en trabajo de parto.</div><?php endif; ?>

<?php if ($reg): $ult = end($reg); ?>
  <section class="tarjeta md-pg-caja">
    <div class="md-pg-ultimo">
      <div><small>Dilatación</small><b><?= e(rtrim(rtrim($ult['dilatacion_cm'], '0'), '.')) ?> <i>cm</i></b></div>
      <div class="<?= $ult['fcf'] < 110 || $ult['fcf'] > 160 ? 'alerta-dato' : '' ?>"><small>FCF</small><b><?= (int) $ult['fcf'] ?> <i>lpm</i></b></div>
      <div><small>Contracciones</small><b><?= e($ult['contracciones_10min'] ?? '—') ?> <i>/10 min</i></b></div>
      <div><small>Altura (Hodge)</small><b><?= e($ult['altura_presentacion'] ?? '—') ?></b></div>
      <div><small>Membranas</small><b><?= e($ult['membranas'] ? ucfirst($ult['membranas']) : '—') ?></b></div>
      <div><small>Último registro</small><b class="md-pg-ultimo__hora"><?= e(fecha_hora($ult['registrado_en'])) ?></b></div>
    </div>
    <?= svg_partograma($reg) ?>
    <div class="md-grafica__leyenda"><span><i style="background:#D6336C"></i>Dilatación (×)</span><span><i style="background:#E0861F"></i>Línea de alerta</span><span><i style="background:#B4234F"></i>Línea de acción</span></div>
  </section>
<?php endif; ?>

<div class="fila">
  <section class="tarjeta ancho">
    <div class="tarjeta__cabeza"><h2>Registros</h2></div>
    <div class="tabla-caja"><table class="tabla">
      <thead><tr><th scope="col">Hora</th><th scope="col" class="num">Dilat.</th><th scope="col" class="num">Borr.</th><th scope="col">Hodge</th><th scope="col" class="num">Contr./10'</th><th scope="col" class="num">Dur.</th><th scope="col" class="num">FCF</th><th scope="col">T/A</th><th scope="col" class="num">Pulso</th><th scope="col" class="num">Temp</th><th scope="col">Membranas / líquido</th><th scope="col">Oxitocina</th><th scope="col">Registró</th></tr></thead>
      <tbody>
      <?php foreach (array_reverse($reg) as $rg): ?>
        <tr><td class="nowrap"><?= e(fecha_hora($rg['registrado_en'])) ?></td><td class="num"><b><?= e(rtrim(rtrim($rg['dilatacion_cm'], '0'), '.')) ?></b></td><td class="num"><?= e($rg['borramiento_pct'] !== null ? $rg['borramiento_pct'] . '%' : '') ?></td><td><?= e($rg['altura_presentacion']) ?></td>
          <td class="num"><?= e($rg['contracciones_10min']) ?></td><td class="num"><?= e($rg['duracion_contraccion'] ? $rg['duracion_contraccion'] . '"' : '') ?></td>
          <td class="num<?= $rg['fcf'] < 110 || $rg['fcf'] > 160 ? ' texto-peligro' : '' ?>"><?= (int) $rg['fcf'] ?></td><td><?= e($rg['ta_sistolica'] ? $rg['ta_sistolica'] . '/' . $rg['ta_diastolica'] : '') ?></td><td class="num"><?= e($rg['pulso']) ?></td><td class="num"><?= e($rg['temperatura']) ?></td>
          <td><?= e(trim(($rg['membranas'] ? ucfirst($rg['membranas']) : '') . ($rg['liquido_amniotico'] ? ' · ' . $rg['liquido_amniotico'] : ''), ' ·')) ?></td><td><?= e($rg['oxitocina']) ?></td><td><?= e($rg['quien']) ?><?= $rg['observaciones'] ? '<br><small class="texto-tenue">' . e($rg['observaciones']) . '</small>' : '' ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$reg): ?><tr><td colspan="13" class="vacio">Sin registros.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
  <?php if ($puede): ?>
  <aside class="lateral">
    <form class="tarjeta pila" method="post">
      <?= csrf_campo() ?>
      <h2>Nuevo registro</h2>
      <label class="campo"><span class="campo__etiqueta">Fecha y hora <span class="req">*</span></span><input class="entrada" type="datetime-local" name="registrado_en" required value="<?= date('Y-m-d\TH:i') ?>"></label>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">Dilatación (cm) <span class="req">*</span></span><input class="entrada" type="number" name="dilatacion_cm" min="0" max="10" step="0.5" required></label>
        <label class="campo"><span class="campo__etiqueta">FCF (lpm) <span class="req">*</span></span><input class="entrada" type="number" name="fcf" min="50" max="220" required></label>
      </div>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">Borramiento (%)</span><input class="entrada" type="number" name="borramiento_pct" min="0" max="100" step="10"></label>
        <label class="campo"><span class="campo__etiqueta">Altura (Hodge)</span><select class="entrada" name="altura_presentacion"><option value="">—</option><?php foreach (PLANOS_HODGE as $h): ?><option><?= $h ?></option><?php endforeach; ?></select></label>
      </div>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">Contracciones /10 min</span><input class="entrada" type="number" name="contracciones_10min" min="0" max="10"></label>
        <label class="campo"><span class="campo__etiqueta">Duración (seg)</span><input class="entrada" type="number" name="duracion_contraccion" min="0" max="180"></label>
      </div>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">T/A sistólica</span><input class="entrada" type="number" name="ta_sistolica" min="50" max="260"></label>
        <label class="campo"><span class="campo__etiqueta">T/A diastólica</span><input class="entrada" type="number" name="ta_diastolica" min="30" max="160"></label>
      </div>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">Pulso materno</span><input class="entrada" type="number" name="pulso" min="30" max="220"></label>
        <label class="campo"><span class="campo__etiqueta">Temperatura</span><input class="entrada" type="number" name="temperatura" min="33" max="43" step="0.1"></label>
      </div>
      <div class="md-dos">
        <label class="campo"><span class="campo__etiqueta">Membranas</span><select class="entrada" name="membranas"><option value="">—</option><option value="integras">Íntegras</option><option value="rotas">Rotas</option></select></label>
        <label class="campo"><span class="campo__etiqueta">Líquido amniótico</span><select class="entrada" name="liquido_amniotico"><option value="">—</option><?php foreach (LIQUIDOS as $lq): ?><option><?= $lq ?></option><?php endforeach; ?></select></label>
      </div>
      <label class="campo"><span class="campo__etiqueta">Oxitocina (dosis / goteo)</span><input class="entrada" name="oxitocina" maxlength="60"></label>
      <label class="campo"><span class="campo__etiqueta">Observaciones</span><input class="entrada" name="observaciones" maxlength="255"></label>
      <button class="btn btn--primario btn--bloque"><?= icono('mas') ?>Agregar al partograma</button>
    </form>
  </aside>
  <?php endif; ?>
</div>
<?php medico_fin();
