<?php
$u = requiere_login();
requiere_permiso('expediente');

$a = (int) ($_GET['a'] ?? 0);
$pac = atencion_contexto($a);
if (!$pac) abort(404, 'Atención no encontrada.');
auditar('expediente.ver', 'atenciones', $a, ['registro' => $pac['paciente'] . ' · Exp. ' . $pac['expediente']]);

$pestanas = ['resumen' => 'Resumen', 'notas' => 'Notas', 'signos' => 'Signos vitales', 'indicaciones' => 'Indicaciones', 'estudios' => 'Estudios', 'cuenta' => 'Cuenta'];
if (!puede('caja') && $u['rol'] !== 'admin') unset($pestanas['cuenta']);
$t = $_GET['t'] ?? 'resumen';
if (!isset($pestanas[$t])) $t = 'resumen';

$sv = ultimos_signos($a);
$notas = filas(
    "SELECT n.id, n.estado, n.creado_en, n.firmada_en, n.rectifica_a, t.nombre,
            CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos) AS autor,
            0 AS rectificaciones
       FROM " . T_NOTAS . " n JOIN " . T_TIPOS_NOTA . " t ON t.id = n.tipo_nota_id JOIN " . SQL_USUARIOS . " us ON us.id = n.autor_id
      WHERE n.atencion_id = ? AND (n.estado <> 'borrador' OR n.autor_id = ?)
      ORDER BY (n.estado = 'borrador') DESC, n.creado_en DESC",
    [$a, $u['id']]
);
$dx = filas('SELECT d.cie10_clave, d.tipo, c.descripcion FROM ' . T_DIAGNOSTICOS . ' d JOIN ' . T_CIE10 . ' c ON c.clave = d.cie10_clave WHERE d.atencion_id = ? ORDER BY d.tipo, d.id', [$a]);
$ind = filas("SELECT * FROM indicaciones WHERE atencion_id = ? ORDER BY estado = 'activa' DESC, inicio_en DESC", [$a]);
$est = filas('SELECT * FROM ' . est_vista('estudios') . ' WHERE atencion_id = ? ORDER BY solicitado_en DESC', [$a]);
$saldo = fila('SELECT * FROM v_saldo_cuentas WHERE atencion_id = ?', [$a]);
$tipos = tipos_nota_para($u['rol']);

$chip_nota = ['borrador' => 'chip--aviso', 'firmada' => 'chip--ok', 'anulada' => 'chip--peligro'];
$chip_est  = ['solicitado' => 'chip', 'en_proceso' => 'chip--aviso', 'resultado' => 'chip--ok', 'cancelado' => 'chip--peligro'];
$txt_est   = ['solicitado' => 'Solicitado', 'en_proceso' => 'En proceso', 'resultado' => 'Resultado listo', 'cancelado' => 'Cancelado'];

layout_inicio('Expediente · ' . $pac['paciente'], 'camas', $pac);
?>
<section class="tarjeta pila" data-registro="atenciones:<?= (int) $a ?>">
  <div class="encabezado">
    <div class="encabezado__titulo">
      <a class="btn-icono" href="<?= url('camas/') ?>" aria-label="Volver a camas"><?= icono('atras') ?></a>
      <span class="icono-grande icono-cama"><small>CAMA</small><b><?= e($pac['cama'] ?? '—') ?></b></span>
      <div>
        <h1><?= e($pac['paciente']) ?></h1>
        <div class="en-linea subtitulo">
          <span><?= e(edad($pac['fecha_nacimiento'])) ?> años · <?= e(sexo_texto($pac['sexo'])) ?></span>
          <span>Exp. <?= e($pac['expediente']) ?></span>
          <span>Ingreso <?= e(fecha_corta($pac['ingreso_en'])) ?> · día <?= (int) $pac['dia_estancia'] ?></span>
          <?php if ($pac['medico']): ?><span><?= e($pac['medico']) ?></span><?php endif; ?>
          <?php if ($pac['aseguradora']): ?><span><?= e($pac['aseguradora']) ?></span><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="en-linea">
      <?php if ($pac['alergias']): ?><span class="chip chip--peligro chip--grande"><?= icono('alerta') ?>Alergia: <?= e($pac['alergias']) ?></span><?php endif; ?>
      <?php if ($tipos): ?>
        <form class="en-linea" action="<?= url('expediente/nota') ?>" method="get">
          <input type="hidden" name="a" value="<?= $a ?>">
          <label class="sr-only" for="tipo">Tipo de nota</label>
          <select class="entrada" id="tipo" name="t" style="width:auto;border-radius:999px">
            <?php foreach ($tipos as $tp): ?><option value="<?= (int) $tp['id'] ?>"><?= e($tp['nombre']) ?></option><?php endforeach; ?>
          </select>
          <button class="btn btn--primario"><?= icono('mas') ?>Nueva nota</button>
        </form>
      <?php endif; ?>
      <?php if (puede('signos')): ?><a class="btn btn--suave" href="<?= url('expediente/signos') ?>?a=<?= $a ?>"><?= icono('signos') ?>Signos</a><?php endif; ?>
    </div>
  </div>
  <nav class="pestanas" aria-label="Secciones del expediente">
    <?php foreach ($pestanas as $k => $txt): ?>
      <a class="pestana<?= $k === $t ? ' activa' : '' ?>" href="?a=<?= $a ?>&t=<?= $k ?>"<?= $k === $t ? ' aria-current="page"' : '' ?>><?= e($txt) ?></a>
    <?php endforeach; ?>
  </nav>
</section>

<?php if ($t === 'resumen'): ?>
  <section class="rejilla rejilla--5" aria-label="Últimos signos vitales">
    <?php if (!$sv): ?>
      <div class="tarjeta dato"><div class="dato__etiqueta">Signos vitales</div><div class="dato__nota">Sin registros</div></div>
    <?php else:
      $fiebre = $sv['temperatura'] !== null && $sv['temperatura'] >= 37.5;
      $baja   = $sv['spo2'] !== null && $sv['spo2'] < 92; ?>
      <div class="tarjeta dato"><div class="dato__etiqueta">T/A</div><div class="dato__valor"><?= e($sv['ta_sistolica'] . '/' . $sv['ta_diastolica']) ?></div><div class="dato__nota">mmHg · <?= e(fecha_hora($sv['tomado_en'])) ?></div></div>
      <div class="tarjeta dato"><div class="dato__etiqueta">Frec. cardiaca</div><div class="dato__valor"><?= e($sv['fc']) ?></div><div class="dato__nota">lpm</div></div>
      <div class="tarjeta dato"><div class="dato__etiqueta">Frec. respiratoria</div><div class="dato__valor"><?= e($sv['fr']) ?></div><div class="dato__nota">rpm</div></div>
      <div class="tarjeta dato<?= $fiebre ? ' dato--aviso' : '' ?>"><div class="dato__etiqueta">Temperatura</div><div class="dato__valor"><?= e($sv['temperatura']) ?> °C</div><div class="dato__nota"><?= $fiebre ? 'Fiebre / febrícula' : 'Normal' ?></div></div>
      <div class="tarjeta dato<?= $baja ? ' dato--aviso' : '' ?>"><div class="dato__etiqueta">Saturación</div><div class="dato__valor"><?= e($sv['spo2']) ?> %</div><div class="dato__nota">SpO₂</div></div>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php if ($t === 'resumen' || $t === 'notas'): ?>
<div class="fila">
  <section class="tarjeta ancho">
    <div class="tarjeta__cabeza"><h2>Notas del expediente</h2><span class="chip"><?= count($notas) ?> notas</span></div>
    <?php if (!$notas): ?><p class="vacio">Aún no hay notas.</p><?php endif; ?>
    <div class="lista">
      <?php foreach (($t === 'resumen' ? array_slice($notas, 0, 8) : $notas) as $n):
        $borrador = $n['estado'] === 'borrador'; ?>
        <a class="lista__fila<?= $borrador ? ' lista__fila--aviso' : '' ?>" href="<?= url('expediente/nota') ?>?id=<?= (int) $n['id'] ?>">
          <span class="lista__icono lista__icono--<?= $borrador ? 'aviso' : ($n['estado'] === 'anulada' ? 'rosa' : 'ok') ?>"><?= $borrador ? '…' : ($n['estado'] === 'anulada' ? '×' : '✓') ?></span>
          <span class="lista__texto">
            <span class="lista__titulo"><?= e($n['nombre']) ?><?= $n['rectifica_a'] ? ' (rectificación)' : '' ?></span>
            <span class="lista__detalle"><?= e(fecha_hora($n['firmada_en'] ?? $n['creado_en'])) ?> · <?= e($n['autor']) ?><?= $n['rectificaciones'] ? ' · ' . (int) $n['rectificaciones'] . ' rectificación' : '' ?></span>
          </span>
          <span class="chip <?= $chip_nota[$n['estado']] ?>"><?= $borrador ? 'Borrador · continuar' : ucfirst($n['estado']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($t === 'resumen'): ?>
  <aside class="lateral">
    <section class="tarjeta pila">
      <h2>Diagnósticos</h2>
      <?php if (!$dx): ?><p class="texto-tenue">Sin diagnósticos registrados.</p><?php endif; ?>
      <?php foreach ($dx as $d): ?>
        <div><span class="chip chip--primario"><?= e($d['cie10_clave']) ?></span> <?= e($d['descripcion']) ?><?= $d['tipo'] === 'principal' ? ' <span class="texto-tenue">· principal</span>' : '' ?></div>
      <?php endforeach; ?>
    </section>
    <section class="tarjeta pila">
      <h2>Indicaciones vigentes</h2>
      <?php $vig = array_filter($ind, fn($i) => $i['estado'] === 'activa'); if (!$vig): ?><p class="texto-tenue">Sin indicaciones vigentes.</p><?php endif; ?>
      <?php foreach ($vig as $i): ?><div class="separado"><span><?= e($i['descripcion']) ?></span><?php if ($i['frecuencia_horas']): ?><span class="chip chip--rosa">c/<?= (int) $i['frecuencia_horas'] ?> h</span><?php endif; ?></div><?php endforeach; ?>
    </section>
    <section class="tarjeta pila" id="estudios">
      <h2>Estudios</h2>
      <?php if (!$est): ?><p class="texto-tenue">Sin estudios solicitados.</p><?php endif; ?>
      <?php foreach (array_slice($est, 0, 5) as $s): ?><div class="separado"><span><?= e($s['descripcion']) ?></span><span class="chip <?= $chip_est[$s['estado']] ?>"><?= e($txt_est[$s['estado']]) ?></span></div><?php endforeach; ?>
    </section>
    <?php if (isset($pestanas['cuenta'])): ?>
    <section class="tarjeta kpi">
      <span class="kpi__icono"><?= icono('pesos') ?></span>
      <div style="flex:1"><div class="kpi__valor"><?= dinero($saldo['saldo'] ?? 0) ?></div><div class="kpi__etiqueta">Saldo de la cuenta</div></div>
      <a href="?a=<?= $a ?>&t=cuenta" class="negritas">Ver cuenta</a>
    </section>
    <?php endif; ?>
  </aside>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($t === 'signos'):
  $todos = filas("SELECT " . sql_signos('s') . ", CONCAT(us.nombre, ' ', us.apellidos) AS quien FROM " . T_SIGNOS . " s JOIN " . SQL_USUARIOS . " us ON us.id = s.usuario_id WHERE s.atencion_id = ? ORDER BY s.tomado_en DESC", [$a]); ?>
  <section class="tarjeta">
    <div class="tarjeta__cabeza"><h2>Signos vitales</h2><?php if (puede('signos')): ?><a class="btn btn--primario btn--chico" href="<?= url('expediente/signos') ?>?a=<?= $a ?>"><?= icono('mas') ?>Registrar</a><?php endif; ?></div>
    <div class="tabla-caja"><table class="tabla">
      <thead><tr><th scope="col">Fecha</th><th scope="col">T/A</th><th scope="col" class="num">FC</th><th scope="col" class="num">FR</th><th scope="col" class="num">Temp</th><th scope="col" class="num">SpO₂</th><th scope="col" class="num">Glucosa</th><th scope="col" class="num">EVA</th><th scope="col">Registró</th></tr></thead>
      <tbody>
      <?php foreach ($todos as $s): ?>
        <tr><td><?= e(fecha_hora($s['tomado_en'])) ?></td><td><?= e($s['ta_sistolica'] ? $s['ta_sistolica'] . '/' . $s['ta_diastolica'] : '') ?></td><td class="num"><?= e($s['fc']) ?></td><td class="num"><?= e($s['fr']) ?></td><td class="num"><?= e($s['temperatura']) ?></td><td class="num"><?= e($s['spo2']) ?></td><td class="num"><?= e($s['glucosa']) ?></td><td class="num"><?= e($s['dolor_eva']) ?></td><td><?= e($s['quien']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$todos): ?><tr><td colspan="9" class="vacio">Sin registros.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
<?php endif; ?>

<?php if ($t === 'indicaciones'): ?>
  <section class="tarjeta">
    <div class="tarjeta__cabeza"><h2>Indicaciones médicas</h2></div>
    <div class="tabla-caja"><table class="tabla">
      <thead><tr><th scope="col">Indicación</th><th scope="col">Frecuencia</th><th scope="col">Desde</th><th scope="col">Estado</th></tr></thead>
      <tbody>
      <?php foreach ($ind as $i): ?>
        <tr><td><?= e($i['descripcion']) ?></td><td><?= $i['frecuencia_horas'] ? 'cada ' . (int) $i['frecuencia_horas'] . ' h' : '—' ?></td><td><?= e(fecha_hora($i['inicio_en'])) ?></td><td><span class="chip <?= $i['estado'] === 'activa' ? 'chip--ok' : '' ?>"><?= e(ucfirst($i['estado'])) ?></span></td></tr>
      <?php endforeach; ?>
      <?php if (!$ind): ?><tr><td colspan="4" class="vacio">Sin indicaciones.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
<?php endif; ?>

<?php if ($t === 'estudios'): ?>
  <section class="tarjeta">
    <div class="tarjeta__cabeza"><h2>Estudios</h2></div>
    <div class="lista">
      <?php foreach ($est as $s): ?>
        <div class="lista__fila">
          <span class="lista__icono<?= $s['estado'] === 'resultado' ? ' lista__icono--ok' : '' ?>"><?= icono('estudios') ?></span>
          <span class="lista__texto"><span class="lista__titulo"><?= e($s['descripcion']) ?></span><span class="lista__detalle"><?= e(ucfirst(str_replace('_', ' ', $s['tipo']))) ?> · solicitado <?= e(fecha_hora($s['solicitado_en'])) ?><?= $s['resultado_texto'] ? ' · ' . e($s['resultado_texto']) : '' ?></span></span>
          <span class="chip <?= $chip_est[$s['estado']] ?>"><?= e($txt_est[$s['estado']]) ?></span>
        </div>
      <?php endforeach; ?>
      <?php if (!$est): ?><p class="vacio">Sin estudios.</p><?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($t === 'cuenta'):
  $cargos = filas('SELECT * FROM cargos WHERE atencion_id = ? AND cancelado = 0 ORDER BY creado_en', [$a]); ?>
  <section class="tarjeta">
    <div class="tarjeta__cabeza"><h2>Cuenta del paciente</h2><span class="chip chip--primario chip--grande">Saldo <?= dinero($saldo['saldo'] ?? 0) ?></span></div>
    <div class="tabla-caja"><table class="tabla">
      <thead><tr><th scope="col">Fecha</th><th scope="col">Concepto</th><th scope="col" class="num">Cantidad</th><th scope="col" class="num">Precio</th><th scope="col" class="num">Importe</th></tr></thead>
      <tbody>
      <?php foreach ($cargos as $c): ?>
        <tr><td><?= e(fecha_corta($c['creado_en'])) ?></td><td><?= e($c['descripcion']) ?></td><td class="num"><?= e(rtrim(rtrim($c['cantidad'], '0'), '.')) ?></td><td class="num"><?= dinero($c['precio_unitario']) ?></td><td class="num"><?= dinero($c['total']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="4" class="num negritas">Cargos</td><td class="num negritas"><?= dinero($saldo['cargos'] ?? 0) ?></td></tr>
             <tr><td colspan="4" class="num">Pagos</td><td class="num"><?= dinero($saldo['pagos'] ?? 0) ?></td></tr></tfoot>
    </table></div>
  </section>
<?php endif; ?>
<?php layout_fin();
