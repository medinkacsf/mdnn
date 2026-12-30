<?php
// =====================================================================
//  ENFERMERÍA
//  La enfermera elige al paciente en el mapa de camas y trabaja sobre su
//  atención. El registro clínico sigue la NOM-004-SSA3-2012 (numeral 9.1);
//  las notas se firman y ya no cambian. Lo que se registra aquí lo ven
//  Médico (signos, medicamentos aplicados) y Farmacia (solicitudes).
// =====================================================================

/** Opciones con los títulos del sistema anterior: clave => [título, ícono, subopciones]. */
function enfermeria_secciones(): array
{
    return [
        'paciente'     => ['Paciente', 'usuario', []],
        'camas'        => ['Gestión de camas', 'cama', [
            'cambio'    => ['Cambio de habitación'],
            'quirofano' => ['Paciente a quirófano'],
        ]],
        'indicaciones' => ['Indicaciones del médico', 'estetoscopio', []],
        'registro'     => ['Registro clínico', 'lista', [
            'hospitalizacion' => ['Hospitalización'],
            'quirofano'       => ['Quirófano'],
            'observacion'     => ['Observación'],
            'neonatal'        => ['Neonatal'],
            'transfusion'     => ['Transfusiones sanguíneas'],
            'terapia'         => ['Terapia intensiva'],
        ]],
        'signos'       => ['Signos vitales', 'signos', []],
        'medicamentos' => ['Registro de medicamentos', 'farmacia', []],
        'soluciones'   => ['Registro de soluciones/aminas', 'cubo', []],
        'estudios'     => ['Solicitud de estudios', 'estudios', []],
        'solicitar'    => ['Solicitar medicamentos a farmacia', 'carrito', []],
        'salidas'      => ['Salidas de medicamentos', 'bandeja', []],
        'imprimir'     => ['Imprimir documentos', 'imprimir', []],
    ];
}

function enfermeria_panel(): array
{
    $secs = enfermeria_secciones();
    return [
        ''                  => [['paciente', null]],
        'Gestión de camas'  => array_map(fn($k) => ['camas', $k], array_keys($secs['camas'][2])),
        'Indicaciones'      => [['indicaciones', null]],
        'Registro clínico'  => array_map(fn($k) => ['registro', $k], array_keys($secs['registro'][2])),
        'Registros'         => [['signos', null], ['medicamentos', null], ['soluciones', null]],
        'Laboratorio e Imagen' => [['estudios', null]],
        'Farmacia'          => [['solicitar', null], ['salidas', null]],
        'Documentos'        => [['imprimir', null]],
    ];
}

function enfermeria_url(int $a, string $s = 'paciente', ?string $n = null, array $extra = []): string
{
    return url('enfermeria/paciente') . '?' . http_build_query(['a' => $a, 's' => $s] + ($n ? ['n' => $n] : []) + $extra);
}

function enfermeria_contadores(int $a): array
{
    $hoy = date('Y-m-d');
    $c = [];
    $c['indicaciones|'] = [(int) valor('SELECT COUNT(*) FROM dat_ordenes_med WHERE id_atencion = ? AND fecha_ord = ?', [$a, $hoy]),
                           (bool) valor("SELECT visto <> 'SI' FROM dat_ordenes_med WHERE id_atencion = ? ORDER BY fecha_ord DESC, hora_ord DESC, id_ord_med DESC LIMIT 1", [$a])];
    $c['signos|'] = [(int) valor('SELECT COUNT(*) FROM ' . T_SIGNOS . ' x WHERE atencion_id = ? AND DATE(tomado_en) = ?', [$a, $hoy]),
                     !valor('SELECT 1 FROM ' . T_SIGNOS . ' x WHERE atencion_id = ? AND tomado_en > NOW() - INTERVAL 8 HOUR', [$a])];
    $c['medicamentos|'] = [(int) valor('SELECT COUNT(*) FROM medica_enf WHERE id_atencion = ? AND fecha_mat = ?', [$a, $hoy]), false];
    $c['registro|hospitalizacion'] = [(int) valor("SELECT COUNT(*) FROM nota_enf_hosp WHERE id_atencion = ? AND fecha = ? AND IFNULL(estado_nota, 'firmada') = 'firmada'", [$a, $hoy]), false];
    $c['registro|transfusion'] = [(int) valor("SELECT COUNT(*) FROM dat_trasfucion WHERE id_atencion = ? AND IFNULL(estado_nota, 'firmada') = 'firmada'", [$a]), false];
    return $c;
}

/** Opciones de Enfermería que aún se adaptan a la base anterior. */
const ENF_PENDIENTES = ['soluciones', 'registro|quirofano', 'registro|observacion', 'registro|neonatal', 'registro|terapia'];

/** Empieza la página del paciente en Enfermería. */
function enfermeria_inicio(array $p, string $s, ?string $n = null, string $titulo = ''): void
{
    $a = (int) $p['atencion_id'];
    panel_paciente_inicio($p, [
        'menu' => 'enfermeria', 'modulo' => 'Enfermería', 'icono' => 'corazon', 'inicio' => url('enfermeria/'),
        'url' => fn($is, $in) => enfermeria_url($a, $is, $in), 'secciones' => enfermeria_secciones(), 'panel' => enfermeria_panel(),
        'contadores' => enfermeria_contadores($a), 's' => $s, 'n' => $n, 'titulo' => $titulo, 'prefijo' => 'enf',
    ]);
}

function enfermeria_fin(): void
{
    medico_fin();
}

/** Cabecera de una pantalla: título, norma y algo a la derecha. */
function enf_cabeza(string $titulo, string $detalle = '', string $derecha = ''): void
{
    echo '<div class="md-nota-cabeza"><div><h2>' . e($titulo) . '</h2>' . ($detalle !== '' ? '<p class="texto-tenue">' . e($detalle) . '</p>' : '') . '</div>' . $derecha . '</div>';
}

/* ================================================================ Turnos, fecha y hora */

const TURNOS = ['matutino' => ['Matutino', 7, 14], 'vespertino' => ['Vespertino', 14, 21], 'nocturno' => ['Nocturno', 21, 7]];

function enf_turno(int $hora): string
{
    return $hora >= 7 && $hora < 14 ? 'matutino' : ($hora >= 14 && $hora < 21 ? 'vespertino' : 'nocturno');
}

/** Fecha del reporte (?f=), hoy por omisión. */
function enf_fecha(): string
{
    $f = $_GET['f'] ?? $_POST['f'] ?? '';
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) && strtotime($f) ? $f : date('Y-m-d');
}

/** Fecha y hora del registro a partir de los campos fecha + hora del formulario (no se aceptan horas futuras). */
function enf_momento_post(string $campo_fecha = 'fecha', string $campo_hora = 'hora'): string
{
    $f = $_POST[$campo_fecha] ?? '';
    $h = $_POST[$campo_hora] ?? '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) throw new RuntimeException('Escribe la fecha del reporte.');
    if (!preg_match('/^\d{1,2}(:\d{2})?$/', $h)) throw new RuntimeException('Elige la hora.');
    if (!str_contains($h, ':')) $h .= ':00';
    $t = strtotime("$f $h");
    if (!$t) throw new RuntimeException('La fecha o la hora no son válidas.');
    if ($t > time() + 600) throw new RuntimeException('No se registran horas futuras.');
    return date('Y-m-d H:i:s', $t);
}

/** Campos de fecha del reporte y hora (00 a 23). */
function enf_campos_momento(string $fecha, ?int $hora = null, string $prefijo = ''): string
{
    $hora ??= (int) date('G');
    $h = '<label class="campo"><span class="campo__etiqueta">Fecha de reporte</span><input class="entrada" type="date" name="' . $prefijo . 'fecha" value="' . e($fecha) . '" max="' . date('Y-m-d') . '" required></label>';
    $h .= '<label class="campo"><span class="campo__etiqueta">Hora</span><select class="entrada" name="' . $prefijo . 'hora" required>';
    for ($i = 0; $i < 24; $i++) $h .= '<option value="' . $i . '"' . ($i === $hora ? ' selected' : '') . '>' . sprintf('%02d:00', $i) . ' · ' . TURNOS[enf_turno($i)][0] . '</option>';
    return $h . '</select></label>';
}

/** Selector de día del reporte (anterior / hoy / siguiente). */
function enf_navegar_fecha(string $fecha, callable $ruta): string
{
    $ant = date('Y-m-d', strtotime("$fecha -1 day"));
    $sig = date('Y-m-d', strtotime("$fecha +1 day"));
    $h = '<nav class="enf-fecha" aria-label="Día del reporte"><a class="btn-icono" href="' . e($ruta(['f' => $ant])) . '" aria-label="Día anterior">‹</a>';
    $h .= '<form method="get" class="enf-fecha__form">';
    foreach ($_GET as $k => $v) if ($k !== 'f' && is_string($v)) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    $h .= '<input class="entrada entrada--chica" type="date" name="f" value="' . e($fecha) . '" max="' . date('Y-m-d') . '" onchange="this.form.submit()" aria-label="Fecha del reporte"></form>';
    if ($fecha < date('Y-m-d')) $h .= '<a class="btn-icono" href="' . e($ruta(['f' => $sig])) . '" aria-label="Día siguiente">›</a>';
    if ($fecha !== date('Y-m-d')) $h .= '<a class="btn btn--chico" href="' . e($ruta(['f' => date('Y-m-d')])) . '">Hoy</a>';
    return $h . '</nav>';
}

/* ================================================================ Signos vitales */

const ESCALA_DOLOR = [0 => 'Sin dolor', 2 => 'Duele un poco', 4 => 'Duele un poco más', 6 => 'Duele mucho', 8 => 'Duele muchísimo', 10 => 'El peor dolor'];

function enf_signos_guardar(array $p, int $usuario_id): void
{
    requiere_permiso('signos');
    if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
    $cuando = enf_momento_post();
    $num = function (string $k, float $min, float $max, string $txt) {
        $v = trim($_POST[$k] ?? '');
        if ($v === '') return null;
        $v = (float) str_replace(',', '.', $v);
        if ($v < $min || $v > $max) throw new RuntimeException("$txt debe estar entre $min y $max.");
        return $v;
    };
    $d = [
        'ta_sistolica' => $num('ta_sistolica', 40, 280, 'La presión sistólica'), 'ta_diastolica' => $num('ta_diastolica', 20, 180, 'La presión diastólica'),
        'fc' => $num('fc', 20, 260, 'La frecuencia cardiaca'), 'fr' => $num('fr', 4, 90, 'La frecuencia respiratoria'),
        'temperatura' => $num('temperatura', 30, 44, 'La temperatura'), 'spo2' => $num('spo2', 40, 100, 'La saturación'),
        'peso' => $num('peso', 0.3, 350, 'El peso'), 'talla' => $num('talla', 0.2, 2.5, 'La talla'),
        'dolor_eva' => isset($_POST['dolor_eva']) && $_POST['dolor_eva'] !== '' ? max(0, min(10, (int) $_POST['dolor_eva'])) : null,
    ];
    if (($d['ta_sistolica'] === null) !== ($d['ta_diastolica'] === null)) throw new RuntimeException('Escribe la presión sistólica y la diastólica.');
    if (count(array_filter($d, fn($x) => $x !== null)) === 0) throw new RuntimeException('Escribe al menos un signo vital.');
    // signos_vitales de SIMA: los valores se guardan como texto; peso y talla como número
    $t = fn($k) => $d[$k] === null ? '' : rtrim(rtrim(number_format((float) $d[$k], 1, '.', ''), '0'), '.');
    $area = valor('SELECT area FROM dat_ingreso WHERE id_atencion = ?', [(int) $p['atencion_id']]) ?: 'HOSPITALIZACIÓN';
    q("INSERT INTO signos_vitales (id_atencion, id_usua, fecha, hora, fecha_registro, p_sistol, p_diastol, fcard, fresp, temper, satoxi, peso, talla, niv_dolor, tam, tipo, neonato, fcardf)
       VALUES (?, ?, DATE(?), DATE_FORMAT(?, '%H'), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'NO', '')",
      [(int) $p['atencion_id'], $usuario_id, $cuando, $cuando, $cuando, $t('ta_sistolica'), $t('ta_diastolica'), $t('fc'), $t('fr'), $t('temperatura'), $t('spo2'),
       (float) ($d['peso'] ?? 0), (float) ($d['talla'] ?? 0), $d['dolor_eva'] === null ? '' : (string) $d['dolor_eva'],
       $d['ta_sistolica'] !== null ? (string) round(($d['ta_sistolica'] + 2 * $d['ta_diastolica']) / 3) : '', $area]);
    auditar('signos.registrar', 'signos_vitales', (int) ultimo_id(), ['registro' => $p['paciente'], 'hora' => date('d/m H:i', strtotime($cuando))]);
}

function enf_signos_form(string $fecha, bool $completo = true): void
{
    ?>
    <form class="tarjeta pila enf-form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="signos">
      <h3 class="enf-form__titulo"><?= icono('signos') ?>Registrar signos vitales</h3>
      <div class="enf-rejilla enf-rejilla--2"><?= enf_campos_momento($fecha) ?></div>
      <div class="enf-rejilla">
        <div class="campo"><span class="campo__etiqueta">Presión arterial</span><span class="enf-ta"><input class="entrada" type="number" name="ta_sistolica" min="40" max="280" aria-label="Sistólica" placeholder="120"><b>/</b><input class="entrada" type="number" name="ta_diastolica" min="20" max="180" aria-label="Diastólica" placeholder="80"></span></div>
        <label class="campo"><span class="campo__etiqueta">Frec. cardiaca</span><input class="entrada" type="number" name="fc" min="20" max="260" placeholder="lpm"></label>
        <label class="campo"><span class="campo__etiqueta">Frec. respiratoria</span><input class="entrada" type="number" name="fr" min="4" max="90" placeholder="rpm"></label>
        <label class="campo"><span class="campo__etiqueta">Temperatura</span><input class="entrada" type="number" name="temperatura" min="30" max="44" step="0.1" placeholder="°C"></label>
        <label class="campo"><span class="campo__etiqueta">Saturación O₂</span><input class="entrada" type="number" name="spo2" min="40" max="100" placeholder="%"></label>
        <?php if ($completo): ?>
          <label class="campo"><span class="campo__etiqueta">Peso</span><input class="entrada" type="number" name="peso" min="0.3" max="350" step="0.01" placeholder="kg"></label>
          <label class="campo"><span class="campo__etiqueta">Talla</span><input class="entrada" type="number" name="talla" min="0.2" max="2.5" step="0.01" placeholder="m"></label>
        <?php endif; ?>
      </div>
      <fieldset class="enf-dolor"><legend>Nivel de dolor (EVA)</legend>
        <?php foreach (range(0, 10) as $v): $cara = $v <= 1 ? 0 : ($v <= 3 ? 2 : ($v <= 5 ? 4 : ($v <= 7 ? 6 : ($v <= 9 ? 8 : 10)))); ?>
          <label class="enf-dolor__op enf-dolor__op--<?= $cara ?>" title="<?= e(ESCALA_DOLOR[$cara]) ?>"><input type="radio" name="dolor_eva" value="<?= $v ?>"><span><?= $v ?></span></label>
        <?php endforeach; ?>
        <small class="texto-tenue">0 sin dolor · 10 el peor dolor</small>
      </fieldset>
      <div><button class="btn btn--primario"><?= icono('mas') ?>Agregar</button></div>
    </form>
    <?php
}

/** Tabla de los signos de un día, con el turno. */
function enf_signos_tabla(int $a, string $fecha): void
{
    $rs = filas("SELECT " . sql_signos('s') . ", TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . T_SIGNOS . " s JOIN " . SQL_USUARIOS . " us ON us.id = s.usuario_id
                  WHERE s.atencion_id = ? AND DATE(s.tomado_en) = ? ORDER BY s.tomado_en", [$a, $fecha]);
    ?>
    <section class="tarjeta">
      <div class="tarjeta__cabeza"><h2>Signos vitales del <?= e(date('d/m/Y', strtotime($fecha))) ?></h2><span class="chip"><?= count($rs) ?></span></div>
      <div class="tabla-caja"><table class="tabla">
        <thead><tr><th scope="col">Hora</th><th scope="col">Turno</th><th scope="col">T/A</th><th scope="col" class="num">FC</th><th scope="col" class="num">FR</th><th scope="col" class="num">Temp</th><th scope="col" class="num">SpO₂</th><th scope="col" class="num">Glucosa</th><th scope="col" class="num">Dolor</th><th scope="col">Registró</th></tr></thead>
        <tbody>
        <?php foreach ($rs as $r): $h = (int) date('G', strtotime($r['tomado_en'])); ?>
          <tr><td class="nowrap"><b><?= e(date('H:i', strtotime($r['tomado_en']))) ?></b></td><td><span class="enf-turno enf-turno--<?= enf_turno($h) ?>"><?= TURNOS[enf_turno($h)][0] ?></span></td>
            <td><?= e($r['ta_sistolica'] ? $r['ta_sistolica'] . '/' . $r['ta_diastolica'] : '') ?></td><td class="num"><?= e($r['fc']) ?></td><td class="num"><?= e($r['fr']) ?></td>
            <td class="num<?= $r['temperatura'] !== null && $r['temperatura'] >= 37.5 ? ' texto-peligro' : '' ?>"><?= e($r['temperatura']) ?></td>
            <td class="num<?= $r['spo2'] !== null && $r['spo2'] < 92 ? ' texto-peligro' : '' ?>"><?= e($r['spo2']) ?></td><td class="num"><?= e($r['glucosa']) ?></td>
            <td class="num<?= $r['dolor_eva'] !== null && $r['dolor_eva'] >= 7 ? ' texto-peligro' : '' ?>"><?= e($r['dolor_eva']) ?></td><td><?= e($r['quien']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$rs): ?><tr><td colspan="10" class="vacio">Sin registros este día.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>
    <?php
}

/* ================================================================ Ingresos y egresos */

const CONCEPTOS_LIQUIDOS = [
    'ingreso' => ['Vía oral', 'Soluciones parenterales', 'Medicamentos intravenosos', 'Alimentación enteral (sonda)', 'Nutrición parenteral', 'Hemoderivados', 'Leche materna / fórmula', 'Otro'],
    'egreso'  => ['Diuresis', 'Evacuaciones', 'Vómito', 'Sonda nasogástrica', 'Drenajes', 'Sangrado', 'Pérdidas insensibles', 'Otro'],
];

function enf_liquido_guardar(array $p, string $tipo, int $usuario_id): void
{
    requiere_permiso('signos');
    if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
    if (!isset(CONCEPTOS_LIQUIDOS[$tipo])) throw new RuntimeException('Tipo no válido.');
    $cuando = enf_momento_post();
    $concepto = $_POST['concepto'] ?? '';
    if (!in_array($concepto, CONCEPTOS_LIQUIDOS[$tipo], true)) throw new RuntimeException('Elige la descripción.');
    $ml = (float) str_replace(',', '.', $_POST['cantidad_ml'] ?? '0');
    if ($ml <= 0 || $ml > 20000) throw new RuntimeException('Escribe la cantidad en ml.');
    q('INSERT INTO balance_liquidos (atencion_id, tipo, registrado_para, concepto, cantidad_ml, usuario_id) VALUES (?, ?, ?, ?, ?, ?)', [(int) $p['atencion_id'], $tipo, $cuando, $concepto, $ml, $usuario_id]);
    auditar('liquidos.' . $tipo, 'balance_liquidos', (int) ultimo_id(), ['registro' => $p['paciente'], 'concepto' => $concepto, 'ml' => $ml]);
}

function enf_liquido_anular(array $p, int $usuario_id): void
{
    $l = fila('SELECT * FROM balance_liquidos WHERE id = ? AND atencion_id = ? AND anulado = 0', [(int) ($_POST['id'] ?? 0), (int) $p['atencion_id']]);
    if (!$l) throw new RuntimeException('El registro ya no existe.');
    if ((int) $l['usuario_id'] !== $usuario_id && usuario_actual()['rol'] !== 'admin') throw new RuntimeException('Solo quien lo registró puede anularlo.');
    $m = trim($_POST['motivo'] ?? '');
    if (mb_strlen($m) < 3) throw new RuntimeException('Escribe el motivo.');
    q('UPDATE balance_liquidos SET anulado = 1, anulado_por = ?, motivo_anulado = ? WHERE id = ?', [$usuario_id, mb_substr($m, 0, 200), $l['id']]);
    auditar('liquidos.anular', 'balance_liquidos', (int) $l['id'], ['motivo' => $m]);
}

function enf_liquido_form(string $tipo, string $fecha): void
{
    ?>
    <form class="tarjeta pila enf-form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="<?= $tipo ?>">
      <h3 class="enf-form__titulo"><?= icono($tipo === 'ingreso' ? 'subir' : 'descargar') ?><?= $tipo === 'ingreso' ? 'Ingresos' : 'Egresos' ?></h3>
      <div class="enf-rejilla enf-rejilla--4">
        <?= enf_campos_momento($fecha) ?>
        <label class="campo"><span class="campo__etiqueta">Descripción</span><select class="entrada" name="concepto" required><option value="">Selecciona…</option><?php foreach (CONCEPTOS_LIQUIDOS[$tipo] as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></label>
        <label class="campo"><span class="campo__etiqueta">Cantidad (ml)</span><input class="entrada" type="number" name="cantidad_ml" min="1" max="20000" step="0.1" required></label>
      </div>
      <div><button class="btn btn--primario"><?= icono('mas') ?>Agregar</button></div>
    </form>
    <?php
}

/** Balance del día por turno; $tipo limita la lista a ingresos o egresos. */
function enf_balance(int $a, string $fecha, ?string $tipo = null): void
{
    $rs = filas("SELECT l.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM balance_liquidos l JOIN " . SQL_USUARIOS . " us ON us.id = l.usuario_id
                  WHERE l.atencion_id = ? AND DATE(l.registrado_para) = ? AND l.anulado = 0 ORDER BY l.registrado_para", [$a, $fecha]);
    $tot = ['matutino' => ['ingreso' => 0, 'egreso' => 0], 'vespertino' => ['ingreso' => 0, 'egreso' => 0], 'nocturno' => ['ingreso' => 0, 'egreso' => 0]];
    foreach ($rs as $r) $tot[enf_turno((int) date('G', strtotime($r['registrado_para'])))][$r['tipo']] += (float) $r['cantidad_ml'];
    $in = array_sum(array_column($tot, 'ingreso')); $eg = array_sum(array_column($tot, 'egreso'));
    $ml = fn($n) => rtrim(rtrim(number_format($n, 1), '0'), '.');
    ?>
    <section class="tarjeta pila">
      <div class="tarjeta__cabeza"><h2>Balance de líquidos · <?= e(date('d/m/Y', strtotime($fecha))) ?></h2>
        <span class="enf-balance__total<?= $in - $eg < 0 ? ' negativo' : '' ?>">Balance <?= $in - $eg >= 0 ? '+' : '' ?><?= $ml($in - $eg) ?> ml</span></div>
      <div class="enf-balance">
        <?php foreach (TURNOS as $k => [$t]): ?>
          <div class="enf-balance__turno enf-turno--<?= $k ?>"><b><?= $t ?></b><span>Ingresos <i><?= $ml($tot[$k]['ingreso']) ?></i></span><span>Egresos <i><?= $ml($tot[$k]['egreso']) ?></i></span>
            <span class="enf-balance__neto">Balance <i><?= $ml($tot[$k]['ingreso'] - $tot[$k]['egreso']) ?></i></span></div>
        <?php endforeach; ?>
        <div class="enf-balance__turno enf-balance__turno--dia"><b>24 horas</b><span>Ingresos <i><?= $ml($in) ?></i></span><span>Egresos <i><?= $ml($eg) ?></i></span><span class="enf-balance__neto">Balance <i><?= $ml($in - $eg) ?></i></span></div>
      </div>
      <?php $lista = $tipo ? array_filter($rs, fn($r) => $r['tipo'] === $tipo) : $rs; ?>
      <div class="tabla-caja"><table class="tabla">
        <thead><tr><th scope="col">Hora</th><th scope="col">Tipo</th><th scope="col">Descripción</th><th scope="col" class="num">ml</th><th scope="col">Registró</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
        <tbody>
        <?php foreach ($lista as $r): ?>
          <tr><td class="nowrap"><?= e(date('H:i', strtotime($r['registrado_para']))) ?></td><td><span class="chip<?= $r['tipo'] === 'ingreso' ? ' chip--primario' : ' chip--aviso' ?>"><?= $r['tipo'] === 'ingreso' ? 'Ingreso' : 'Egreso' ?></span></td>
            <td><?= e($r['concepto']) ?></td><td class="num"><b><?= $ml((float) $r['cantidad_ml']) ?></b></td><td><?= e($r['quien']) ?></td>
            <td class="num"><?= enf_anular_html((int) $r['id'], 'anular_liquido') ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$lista): ?><tr><td colspan="6" class="vacio">Sin registros este día.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>
    <?php
}

/** Botón compacto para anular un registro con motivo. */
function enf_anular_html(int $id, string $accion): string
{
    return '<details class="md-suspender"><summary class="btn btn--chico btn--suave">Anular</summary><form method="post" class="en-linea">' . csrf_campo()
        . '<input type="hidden" name="accion" value="' . e($accion) . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<input class="entrada entrada--chica" name="motivo" placeholder="Motivo" required minlength="3" aria-label="Motivo"><button class="btn btn--chico btn--peligro">Anular</button></form></details>';
}

/* ================================================================ Ubicación (piso / quirófano) */

const UBICACIONES = ['' => 'En su cama', 'quirofano' => 'En quirófano', 'recuperacion' => 'En recuperación'];

function enf_mover_paciente(array $p, string $destino): void
{
    requiere_permiso('camas.asignar');
    if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
    if (!array_key_exists($destino, UBICACIONES)) throw new RuntimeException('Destino no válido.');
    $antes = $p['ubicacion'] ?? '';
    if ($antes === $destino) throw new RuntimeException('El paciente ya está ' . mb_strtolower(UBICACIONES[$destino]) . '.');
    q('UPDATE dat_ingreso SET ubicacion = ?, ubicacion_desde = NOW() WHERE id_atencion = ?', [$destino ?: 'cama', $p['atencion_id']]);
    auditar('paciente.ubicacion', 'dat_ingreso', (int) $p['atencion_id'], ['registro' => $p['paciente'], 'cambios' => ['ubicacion' => [UBICACIONES[$antes] ?? $antes, UBICACIONES[$destino]]]]);
}

/* ================================================================ Medicamentos */

/** Medicamentos vigentes indicados por el médico, con su última aplicación y si ya toca la siguiente. */
function enf_medicamentos_por_aplicar(int $a): array
{
    $rs = filas("SELECT i.*, (SELECT MAX(m.aplicada_en) FROM ministraciones m WHERE m.indicacion_id = i.id AND m.anulada = 0) AS ultima
                   FROM indicaciones i WHERE i.atencion_id = ? AND i.estado = 'activa' AND i.tipo = 'medicamento' ORDER BY i.inicio_en", [$a]);
    foreach ($rs as &$r) {
        $r['siguiente'] = $r['ultima'] && $r['frecuencia_horas'] ? date('Y-m-d H:i:s', strtotime($r['ultima']) + (int) $r['frecuencia_horas'] * 3600) : null;
        $r['toca'] = $r['frecuencia_horas'] && (!$r['ultima'] || strtotime($r['siguiente']) <= time());
    }
    return $rs;
}

/* ================================================================ Catálogos del registro clínico */

const DISPOSITIVOS = ['Catéter periférico', 'Catéter venoso central', 'Catéter PICC', 'Sonda Foley', 'Sonda nasogástrica', 'Sonda orogástrica', 'Drenaje', 'Tubo endotraqueal', 'Traqueostomía', 'Gastrostomía', 'Otro'];
const TIPOS_MONITOREO = ['Neurológico (Glasgow)', 'Riesgo de caídas', 'Riesgo de úlceras por presión', 'Dolor', 'Sujeción terapéutica', 'Aislamiento', 'Barandales elevados', 'Cambios de posición', 'Otro'];
const MATERIALES_TEXTILES = ['Gasas', 'Compresas', 'Torundas', 'Cotonoides', 'Agujas', 'Hojas de bisturí', 'Otro'];

/** Escalas: clave => [título, variables]. Variable: [etiqueta, opciones puntos => texto, ¿varias?]. */
function escalas_enfermeria(): array
{
    return [
        'glasgow' => ['Valoración neurológica (Glasgow)', [
            'ocular' => ['Apertura ocular', [4 => 'Espontánea', 3 => 'A la voz', 2 => 'Al dolor', 1 => 'Ninguna']],
            'verbal' => ['Mejor respuesta verbal', [5 => 'Orientado y conversando', 4 => 'Desorientado y hablando', 3 => 'Palabras inapropiadas', 2 => 'Sonidos incomprensibles', 1 => 'Ninguna respuesta']],
            'motora' => ['Mejor respuesta motora', [6 => 'Obedece órdenes', 5 => 'Localiza el dolor', 4 => 'Retira ante el dolor', 3 => 'Flexión anormal (decorticación)', 2 => 'Extensión anormal (descerebración)', 1 => 'Ninguna respuesta']],
        ]],
        'downton' => ['Escala de riesgo de caídas (J.H. Downton)', [
            'caidas_previas' => ['Caídas previas', [0 => 'No', 1 => 'Sí']],
            'medicamentos'   => ['Medicamentos', ['Tranquilizantes-sedantes', 'Diuréticos', 'Hipotensores (no diuréticos)', 'Antiparkinsonianos', 'Antidepresivos', 'Otros medicamentos'], true],
            'deficits'       => ['Déficits sensoriales', ['Alteraciones visuales', 'Alteraciones auditivas', 'Extremidades (ictus…)'], true],
            'estado_mental'  => ['Estado mental', [0 => 'Orientado', 1 => 'Confuso']],
            'deambulacion'   => ['Deambulación', ['n0' => 'Normal', 'n1' => 'Segura con ayuda', 'n2' => 'Insegura con ayuda / sin ayuda', 'n3' => 'Imposible']],
        ]],
        'humpty' => ['Riesgo de caídas (escala Humpty Dumpty, paciente pediátrico)', [
            'edad'        => ['Edad', [4 => 'Menos de 3 años', 3 => 'De 3 a 7 años', 2 => 'De 7 a 13 años', 1 => 'Más de 13 años']],
            'genero'      => ['Género', [2 => 'Hombre', 1 => 'Mujer']],
            'diagnostico' => ['Diagnóstico', [4 => 'Problemas neurológicos', 3 => 'Alteraciones de oxigenación (respiratorios, anemia), deshidratación, anorexia, vértigo', 2 => 'Trastornos psíquicos o de conducta', 1 => 'Otro diagnóstico']],
            'cognitivo'   => ['Deterioro cognitivo', [3 => 'No conoce sus limitaciones', 2 => 'Se le olvidan sus limitaciones', 1 => 'Orientado en sus propias capacidades']],
            'ambientales' => ['Factores ambientales', [4 => 'Historia de caída de bebés o niños pequeños desde la cama', 3 => 'Utiliza dispositivos de ayuda en la cuna, iluminación, muebles', 2 => 'Paciente en la cama', 1 => 'Paciente que deambula']],
            'cirugia'     => ['Cirugía o sedación anestésica', [3 => 'Dentro de las 24 horas', 2 => 'Dentro de las 48 horas', 1 => 'Más de 48 horas / ninguna']],
            'medicacion'  => ['Medicación', [3 => 'Uso de múltiples medicamentos sedantes, hipnóticos, barbitúricos, fenotiazinas, antidepresivos, laxantes/diuréticos, narcóticos', 2 => 'Uno de los medicamentos antes mencionados', 1 => 'Otros medicamentos / ninguno']],
        ]],
        'norton' => ['Escala de riesgo de úlceras por presión (Norton)', [
            'fisico'        => ['Estado físico general', [4 => 'Bueno', 3 => 'Regular', 2 => 'Malo', 1 => 'Muy malo']],
            'mental'        => ['Estado mental', [4 => 'Alerta', 3 => 'Apático', 2 => 'Confuso', 1 => 'Estuporoso y comatoso']],
            'actividad'     => ['Actividad', [4 => 'Ambulante', 3 => 'Camina con ayuda', 2 => 'Sentado', 1 => 'Encamado']],
            'movilidad'     => ['Movilidad', [4 => 'Total', 3 => 'Disminuida', 2 => 'Muy limitada', 1 => 'Inmóvil']],
            'incontinencia' => ['Incontinencia', [4 => 'Ninguna', 3 => 'Ocasional', 2 => 'Urinaria o fecal', 1 => 'Urinaria y fecal']],
        ]],
    ];
}

/** Puntos de una opción (en Downton, "Normal" vale 0 y las demás 1; en las de varias, cada marcada vale 1). */
function escala_puntos(string $escala, string $var, $opcion): int
{
    if ($escala === 'downton' && $var === 'deambulacion') return $opcion === 'n0' ? 0 : 1;
    return (int) $opcion;
}

function escala_interpretar(string $escala, int $total): array
{
    return match ($escala) {
        'glasgow' => $total <= 8 ? ['Grave (≤ 8)', 'alto'] : ($total <= 12 ? ['Moderado (9 a 12)', 'medio'] : ['Leve (13 a 15)', 'bajo']),
        'downton' => $total >= 3 ? ['Alto riesgo de caída (3 o más)', 'alto'] : ['Bajo riesgo de caída', 'bajo'],
        'humpty'  => $total >= 12 ? ['Alto riesgo de caída (12 o más)', 'alto'] : ['Bajo riesgo de caída (7 a 11)', 'bajo'],
        'norton'  => $total <= 9 ? ['Riesgo muy alto (5 a 9)', 'alto'] : ($total <= 12 ? ['Riesgo alto (10 a 12)', 'alto'] : ($total <= 14 ? ['Riesgo medio (13 a 14)', 'medio'] : ['Riesgo mínimo (más de 14)', 'bajo'])),
        default => ['', 'bajo'],
    };
}
