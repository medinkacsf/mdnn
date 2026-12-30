<?php
// Enfermería › Registro clínico (Hospitalización, Quirófano, Observación, Neonatal, Transfusiones sanguíneas,
// Terapia intensiva). Hoja de enfermería de la NOM-004-SSA3-2012 numeral 9.1: signos vitales, ingresos y egresos,
// medicamentos, procedimientos, valoración del dolor, riesgo de caídas y observaciones.
$area = $n;
$nombre_area = $secs['registro'][2][$area][0];
$fecha = enf_fecha();
$tabs = match ($area) {
    'quirofano' => ['segura' => 'Cirugía segura', 'pre' => 'Nota preoperatoria', 'trans' => 'Nota transoperatoria', 'textiles' => 'Control textiles',
                    'signos' => 'Signos vitales', 'liquidos' => 'Ingresos / egresos', 'cateteres' => 'Catéteres', 'post' => 'Nota postoperatoria',
                    'cuidados' => 'Cuidados', 'farmacia' => 'Farmacia', 'paciente_a' => 'Paciente a:'],
    'neonatal' => ['signos' => 'Signos vitales', 'ingresos' => 'Ingresos', 'egresos' => 'Egresos', 'medicamentos' => 'Medicamentos', 'escalas' => 'Valoraciones y escalas', 'notas' => 'Notas de enfermería'],
    'transfusion' => ['transfusion' => 'Nota de transfusión'],
    default => ['signos' => 'Signos vitales', 'ingresos' => 'Ingresos', 'egresos' => 'Egresos', 'cateteres' => 'Control catéteres',
                'seguridad' => 'Valoración para cuidados específicos de seguridad y protección', 'escalas' => 'Valoraciones y escalas', 'notas' => 'Notas de enfermería'],
};
$t = $_GET['t'] ?? array_key_first($tabs);
if (!isset($tabs[$t])) $t = array_key_first($tabs);
$ruta = fn(array $extra = []) => enfermeria_url($a, 'registro', $area, ['t' => $t] + $extra);
$puede = $p['estado'] === 'activa';

// Notas quirúrgicas de enfermería firmadas (progreso)
$qx = [];
if ($area === 'quirofano') {
    foreach (filas("SELECT t.clave, COUNT(*) n FROM " . T_NOTAS . " n JOIN " . T_TIPOS_NOTA . " t ON t.id = n.tipo_nota_id
                     WHERE n.atencion_id = ? AND n.estado = 'firmada' AND t.clave IN ('enf_preoperatoria','enf_transoperatoria','enf_postoperatoria') GROUP BY t.clave", [$a]) as $r) $qx[$r['clave']] = (int) $r['n'];
}
$cirugia = fila("SELECT c.*, (SELECT numero FROM " . T_CAMAS . " x_T_CAMAS WHERE id = c.sala_id) AS sala, (SELECT nombre FROM catalogo_opciones WHERE id = c.tipo_anestesia_id) AS tipo_anestesia, IF(c.prioridad = 'programada', 'electiva', c.prioridad) AS prioridad, TRIM(CONCAT(IFNULL(CONCAT(ci.titulo, ' '), ''), ci.nombre, ' ', ci.apellidos)) AS cirujano, TRIM(CONCAT(IFNULL(CONCAT(an.titulo, ' '), ''), an.nombre, ' ', an.apellidos)) AS anestesiologo
                   FROM cirugias c LEFT JOIN " . SQL_USUARIOS . " ci ON ci.id = c.cirujano_id LEFT JOIN " . SQL_USUARIOS . " an ON an.id = c.anestesiologo_id
                  WHERE c.atencion_id = ? AND c.estado <> 'cancelada' ORDER BY c.estado IN ('programada','en_curso') DESC, c.programada_en DESC LIMIT 1", [$a]);
$dieta = valor("SELECT descripcion FROM indicaciones WHERE atencion_id = ? AND estado = 'activa' AND tipo = 'dieta' ORDER BY inicio_en DESC LIMIT 1", [$a]);

/** Encabezado del área con su turno y sus pestañas. */
$inicio = function (string $titulo = '') use ($p, $area, $nombre_area, $tabs, $t, $a, $qx, $fecha) {
    enfermeria_inicio($p, 'registro', $area, $titulo ?: $tabs[$t]);
    $turno = TURNOS[enf_turno((int) date('G'))][0];
    echo '<div class="enf-area"><div><span class="enf-area__etiqueta">Registro clínico</span><h2>' . e($area === 'neonatal' ? 'Pediátrico/Neonatal' : $nombre_area) . '</h2></div>'
        . '<span class="enf-turno enf-turno--' . enf_turno((int) date('G')) . ' enf-turno--grande">Turno ' . e($turno) . '</span></div>';
    if ($area === 'quirofano') {
        $hechas = count($qx);
        $faltan = array_keys(array_diff_key(['enf_preoperatoria' => 'preoperatoria', 'enf_transoperatoria' => 'transoperatoria', 'enf_postoperatoria' => 'postoperatoria'], $qx));
        echo '<div class="enf-progreso"><div class="enf-progreso__barra"><i style="width:' . round($hechas * 100 / 3) . '%"></i></div><span>Notas quirúrgicas <b>' . $hechas . '/3</b>'
            . ($faltan ? ' · falta nota ' . e(implode(', ', array_map(fn($k) => ['enf_preoperatoria' => 'preoperatoria', 'enf_transoperatoria' => 'transoperatoria', 'enf_postoperatoria' => 'postoperatoria'][$k], $faltan))) : ' · completas') . '</span></div>';
    }
    if (count($tabs) > 1) {
        echo '<nav class="enf-tabs" aria-label="' . e($nombre_area) . '">';
        foreach ($tabs as $k => $tt) echo '<a class="' . ($k === $t ? 'activo' : '') . '" href="' . e(enfermeria_url($a, 'registro', $area, ['t' => $k, 'f' => $fecha])) . '"' . ($k === $t ? ' aria-current="page"' : '') . '>' . e($tt) . '</a>';
        echo '</nav>';
    }
};
$fin = fn() => enfermeria_fin();

/* ------------------------------------------------------------ Pestañas que son notas firmadas */
$notas = [
    'notas'       => ['nota_enfermeria', 'Notas de enfermería', 'NOM-004-SSA3-2012 · 9.1 · procedimientos realizados y observaciones', ['hora_reporte' => date('H:i')]],
    'transfusion' => ['nota_transfusion', 'Nota de transfusión', 'NOM-253-SSA1-2012 · disposición de sangre humana y sus componentes con fines terapéuticos',
                      ['fecha_transfusion' => date('Y-m-d'), 'realiza' => nombre_usuario($u), 'grupo' => (string) $p['tipo_sangre'], 'medico_indica' => (string) $p['medico']]],
    'segura'      => ['cirugia_segura', 'Cirugía segura', 'Lista de verificación de la seguridad de la cirugía (OMS)', []],
    'pre'         => ['enf_preoperatoria', 'Nota preoperatoria', 'Enfermería quirúrgica · NOM-004-SSA3-2012 · 9.1',
                      ['cirugia_programada' => (string) ($cirugia['procedimiento'] ?? ''), 'tipo_anestesia' => (string) ($cirugia['tipo_anestesia'] ?? ''), 'hora' => date('H:i')]],
    'trans'       => ['enf_transoperatoria', 'Nota transoperatoria', 'Enfermería quirúrgica · NOM-004-SSA3-2012 · 9.1',
                      ['sala' => (string) ($cirugia['sala'] ?? ''), 'cirujano' => (string) ($cirugia['cirujano'] ?? ''), 'anestesiologo' => (string) ($cirugia['anestesiologo'] ?? ''), 'circulante' => nombre_usuario($u)]],
    'post'        => ['enf_postoperatoria', 'Nota postoperatoria', 'Enfermería quirúrgica · NOM-004-SSA3-2012 · 9.1', ['cirugia_realizada' => (string) ($cirugia['procedimiento'] ?? '')]],
    'cuidados'    => ['enf_cuidados', 'Cuidados', 'Prescripción y órdenes: preparación de casos quirúrgicos, dietas, etc.', ['dieta' => (string) $dieta]],
];
if (isset($notas[$t])) {
    [$clave, $titulo, $norma, $inicial] = $notas[$t];
    medico_pantalla_nota($p, 'registro', $area, $clave, $ruta, [
        'titulo' => $titulo, 'norma' => $norma, 'inicial' => array_filter($inicial, fn($v) => $v !== ''),
        'inicio' => $inicio, 'fin' => $fin,
        'despues' => $t === 'transfusion' ? function () {
            echo '<section class="tarjeta enf-recomendaciones"><h3>Recomendaciones</h3><ol>'
                . '<li>El servicio clínico debe mantener la unidad en temperatura y condiciones adecuadas que aseguren su viabilidad.</li>'
                . '<li>Antes de cada transfusión debe verificarse la identidad del receptor y de la unidad designada para él.</li>'
                . '<li>No se debe agregar a la unidad ningún medicamento o solución, incluso las de uso intravenoso, con excepción de solución salina al 0.9 % cuando así sea necesario.</li>'
                . '<li>La transfusión de cada unidad no debe exceder de 4 horas.</li>'
                . '<li>Los filtros deben cambiarse cada 6 horas o cuando se hubiesen transfundido 4 unidades.</li>'
                . '<li>Si se presenta una reacción transfusional: suspender de inmediato la transfusión, notificar al médico encargado y reportar al banco de sangre con el formato que acompaña a la unidad.</li>'
                . '<li>Si no se transfunde la unidad, regresarla al banco de sangre o servicio de transfusión, de preferencia antes de 2 horas desde que salió.</li></ol></section>';
        } : null,
    ]);
    return;
}

/* ------------------------------------------------------------ Acciones de las demás pestañas */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';
    try {
        if (!$puede) throw new RuntimeException('La atención ya no está activa.');
        switch ($accion) {
            case 'signos': enf_signos_guardar($p, (int) $u['id']); avisar('ok', 'Signos vitales registrados.'); break;
            case 'ingreso': case 'egreso': enf_liquido_guardar($p, $accion, (int) $u['id']); avisar('ok', ucfirst($accion) . ' registrado.'); break;
            case 'anular_liquido': enf_liquido_anular($p, (int) $u['id']); avisar('ok', 'Registro anulado.'); break;
            case 'dispositivo':
                requiere_permiso('signos');
                $disp = $_POST['dispositivo'] ?? '';
                if (!in_array($disp, DISPOSITIVOS, true)) throw new RuntimeException('Elige el dispositivo.');
                $inst = $_POST['instalado_en'] ?? '';
                if (!strtotime($inst) || $inst > date('Y-m-d')) throw new RuntimeException('Escribe la fecha de instalación (no futura).');
                $quien = trim($_POST['instalo'] ?? '');
                if (mb_strlen($quien) < 3) throw new RuntimeException('Escribe quién lo instaló.');
                $cambio = trim($_POST['cambio_programado'] ?? '') ?: null;
                if ($cambio && $cambio < $inst) throw new RuntimeException('La fecha de cambio debe ser después de la instalación.');
                $nuevo = rc_insertar($a, 'enf_dispositivos', ['dispositivo' => $disp, 'calibre' => mb_substr(trim($_POST['calibre'] ?? ''), 0, 40) ?: null,
                    'sitio' => mb_substr(trim($_POST['sitio'] ?? ''), 0, 80) ?: null, 'instalado_en' => $inst, 'instalo' => mb_substr($quien, 0, 120),
                    'cambio_programado' => $cambio, 'observaciones' => mb_substr(trim($_POST['observaciones'] ?? ''), 0, 255) ?: null], $inst . ' ' . date('H:i:s'), $area, (int) $u['id']);
                auditar('dispositivo.instalar', 'registros_clinicos', $nuevo, ['registro' => $disp, 'paciente' => $p['paciente']]);
                avisar('ok', $disp . ' registrado.');
                break;
            case 'retirar':
                $d = fila('SELECT * FROM ' . rc_vista('enf_dispositivos', 'enf_dispositivos') . ' WHERE id = ? AND atencion_id = ? AND retirado_en IS NULL', [(int) $_POST['id'], $a]);
                if (!$d) throw new RuntimeException('El dispositivo ya está retirado.');
                rc_actualizar((int) $d['id'], ['retirado_en' => date('Y-m-d')]);
                auditar('dispositivo.retirar', 'registros_clinicos', (int) $d['id'], ['registro' => $d['dispositivo']]);
                avisar('ok', $d['dispositivo'] . ' retirado.');
                break;
            case 'monitoreo':
                requiere_permiso('signos');
                $cuando = enf_momento_post();
                $tipo = $_POST['tipo'] ?? '';
                if (!in_array($tipo, TIPOS_MONITOREO, true)) throw new RuntimeException('Elige el tipo.');
                $valor = trim($_POST['valor'] ?? '');
                $obs = trim($_POST['observaciones'] ?? '');
                if ($valor === '' && $obs === '') throw new RuntimeException('Escribe la cantidad o una observación.');
                rc_insertar($a, 'enf_monitoreo', ['tipo' => $tipo, 'valor' => mb_substr($valor, 0, 40) ?: null, 'observaciones' => mb_substr($obs, 0, 255) ?: null], $cuando, $area, (int) $u['id']);
                avisar('ok', 'Valoración registrada.');
                break;
            case 'valoracion':
                requiere_permiso('signos');
                $cuando = enf_momento_post();
                $esc = escalas_enfermeria();
                $usar = $area === 'neonatal' ? ['glasgow', 'humpty'] : ['glasgow', 'downton', 'norton'];
                $datos = ['area' => $area];
                $tot = [];
                foreach ($usar as $k) {
                    $r = $_POST['esc'][$k] ?? [];
                    $llenas = 0; $suma = 0; $resp = [];
                    foreach ($esc[$k][1] as $var => $def) {
                        [$et, $ops] = $def; $varias = $def[2] ?? false;
                        if (!empty($varias)) {
                            $marc = array_values(array_intersect($ops, (array) ($r[$var] ?? [])));
                            $suma += count($marc); $resp[$var] = $marc; $llenas++;
                        } elseif (isset($r[$var]) && $r[$var] !== '' && array_key_exists($r[$var], $ops)) {
                            $suma += escala_puntos($k, $var, $r[$var]); $resp[$var] = $ops[$r[$var]]; $llenas++;
                        }
                    }
                    $simples = count(array_filter($esc[$k][1], fn($v) => empty($v[2])));
                    $respondidas = count(array_filter(array_keys($resp), fn($var) => empty($esc[$k][1][$var][2])));
                    if ($respondidas === 0) continue;
                    if ($respondidas < $simples) throw new RuntimeException('Completa todas las variables de: ' . $esc[$k][0] . '.');
                    $datos[$k] = $resp; $tot[$k] = $suma;
                }
                $piel = array_values(array_intersect(zonas_piel_lista(), (array) ($_POST['piel'] ?? [])));
                if ($piel) $datos['piel'] = $piel;
                foreach (['piel_obs', 'intervenciones', 'dieta', 'alojamiento_conjunto', 'sondas_cateteres', 'glucosa_capilar', 'glucocetonuria', 'insulina', 'canalizaciones', 'soluciones_parenterales'] as $k) {
                    $v = trim((string) ($_POST[$k] ?? ''));
                    if ($v !== '') $datos[$k] = mb_substr($v, 0, 1000);
                }
                if (count($datos) <= 1) throw new RuntimeException('Llena al menos una valoración.');
                $nuevo = rc_insertar($a, 'enf_valoraciones', ['datos' => $datos, 'glasgow' => $tot['glasgow'] ?? null, 'riesgo_caidas' => $tot['downton'] ?? $tot['humpty'] ?? null,
                    'escala_caidas' => isset($tot['downton']) ? 'Downton' : (isset($tot['humpty']) ? 'Humpty Dumpty' : null), 'norton' => $tot['norton'] ?? null], $cuando, $area, (int) $u['id']);
                auditar('valoracion.registrar', 'registros_clinicos', $nuevo, ['registro' => $p['paciente']] + $tot);
                avisar('ok', 'Valoraciones y escalas registradas.');
                break;
            case 'textil':
                $mat = $_POST['material'] ?? '';
                if (!in_array($mat, MATERIALES_TEXTILES, true)) throw new RuntimeException('Elige el material.');
                $ini = max(0, (int) ($_POST['inicio'] ?? 0)); $den = max(0, (int) ($_POST['dentro'] ?? 0)); $fue = max(0, (int) ($_POST['fuera'] ?? 0));
                if ($ini + $den === 0) throw new RuntimeException('Escribe cuántos hay al inicio.');
                $nuevo = rc_insertar($a, 'enf_textiles', ['material' => $mat, 'inicio' => $ini, 'dentro' => $den, 'fuera' => $fue], null, $area, (int) $u['id']);
                auditar('textiles.registrar', 'registros_clinicos', $nuevo, ['registro' => $mat, 'inicio' => $ini]);
                avisar('ok', 'Textil agregado al conteo.');
                break;
            case 'textil_conteo':
                $x = fila('SELECT * FROM ' . rc_vista('enf_textiles', 'enf_textiles') . ' WHERE id = ? AND atencion_id = ?', [(int) $_POST['id'], $a]);
                if (!$x) throw new RuntimeException('El registro ya no existe.');
                $den = max(0, (int) ($_POST['dentro'] ?? 0)); $fue = max(0, (int) ($_POST['fuera'] ?? 0));
                rc_actualizar((int) $x['id'], ['dentro' => $den, 'fuera' => $fue]);
                auditar('textiles.conteo', 'registros_clinicos', (int) $x['id'], ['registro' => $x['material'], 'cambios' => ['dentro' => [$x['dentro'], $den], 'fuera' => [$x['fuera'], $fue]]]);
                avisar('ok', 'Conteo actualizado.');
                break;
            case 'mover':
                enf_mover_paciente($p, $_POST['destino'] ?? '');
                avisar('ok', 'Paciente ' . mb_strtolower(UBICACIONES[$_POST['destino']]) . '.');
                break;
            default: throw new RuntimeException('Acción no válida.');
        }
    } catch (RuntimeException | PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta(['f' => substr((string) ($_POST['fecha'] ?? $fecha), 0, 10)]));
}

$inicio();
$nav = enf_navegar_fecha($fecha, $ruta);

/* ------------------------------------------------------------ Signos vitales */
if ($t === 'signos'):
    echo '<div class="enf-barra-fecha">' . $nav . '</div>';
    if ($puede && puede('signos')) enf_signos_form($fecha, $area !== 'quirofano');
    enf_signos_tabla($a, $fecha);

/* ------------------------------------------------------------ Ingresos / egresos */
elseif (in_array($t, ['ingresos', 'egresos', 'liquidos'], true)):
    echo '<div class="enf-barra-fecha">' . $nav . '</div>';
    if ($puede && puede('signos')) {
        echo '<div class="enf-dos">';
        if ($t !== 'egresos') enf_liquido_form('ingreso', $fecha);
        if ($t !== 'ingresos') enf_liquido_form('egreso', $fecha);
        echo '</div>';
    }
    enf_balance($a, $fecha, $t === 'liquidos' ? null : rtrim($t, 's'));

/* ------------------------------------------------------------ Catéteres */
elseif ($t === 'cateteres'):
    $disp = filas("SELECT d.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . rc_vista('enf_dispositivos') . " d JOIN " . SQL_USUARIOS . " us ON us.id = d.usuario_id WHERE d.atencion_id = ? ORDER BY d.retirado_en IS NULL DESC, d.instalado_en DESC", [$a]); ?>
    <?php if ($puede && puede('signos')): ?>
    <form class="tarjeta pila enf-form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="dispositivo">
      <h3 class="enf-form__titulo"><?= icono('bisturi') ?>Control de catéteres</h3>
      <div class="enf-rejilla enf-rejilla--4">
        <label class="campo"><span class="campo__etiqueta">Dispositivo</span><select class="entrada" name="dispositivo" required><option value="">Selecciona…</option><?php foreach (DISPOSITIVOS as $d): ?><option><?= e($d) ?></option><?php endforeach; ?></select></label>
        <label class="campo"><span class="campo__etiqueta">Tipo / calibre</span><input class="entrada" name="calibre" maxlength="40" placeholder="20G, 16 Fr…"></label>
        <label class="campo"><span class="campo__etiqueta">Sitio</span><input class="entrada" name="sitio" maxlength="80" placeholder="Antebrazo izquierdo…"></label>
        <label class="campo"><span class="campo__etiqueta">Fecha de instalación</span><input class="entrada" type="date" name="instalado_en" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></label>
        <label class="campo"><span class="campo__etiqueta">Instaló</span><input class="entrada" name="instalo" required maxlength="120" value="<?= e(nombre_usuario($u)) ?>"></label>
        <label class="campo"><span class="campo__etiqueta">Fecha de cambio</span><input class="entrada" type="date" name="cambio_programado" min="<?= date('Y-m-d') ?>"></label>
        <label class="campo enf-rejilla__ancho"><span class="campo__etiqueta">Observaciones</span><input class="entrada" name="observaciones" maxlength="255"></label>
      </div>
      <div><button class="btn btn--primario"><?= icono('mas') ?>Agregar</button></div>
    </form>
    <?php endif; ?>
    <section class="tarjeta">
      <div class="tarjeta__cabeza"><h2>Control de catéteres</h2></div>
      <div class="tabla-caja"><table class="tabla">
        <thead><tr><th scope="col">Dispositivo</th><th scope="col">Tipo</th><th scope="col">Sitio</th><th scope="col">Instalación</th><th scope="col">Instaló</th><th scope="col" class="num">Días instalado</th><th scope="col">Fecha de cambio</th><th scope="col">Observaciones</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
        <tbody>
        <?php foreach ($disp as $d): $hasta = $d['retirado_en'] ?: date('Y-m-d'); $dias = (int) ((strtotime($hasta) - strtotime($d['instalado_en'])) / 86400); $vence = !$d['retirado_en'] && $d['cambio_programado'] && $d['cambio_programado'] <= date('Y-m-d'); ?>
          <tr class="<?= $d['retirado_en'] ? 'fila--anulada' : '' ?>"><td><b><?= e($d['dispositivo']) ?></b></td><td><?= e($d['calibre']) ?></td><td><?= e($d['sitio']) ?></td><td class="nowrap"><?= e(date('d/m/Y', strtotime($d['instalado_en']))) ?></td><td><?= e($d['instalo']) ?></td>
            <td class="num"><b><?= $dias ?></b></td><td class="nowrap<?= $vence ? ' texto-peligro' : '' ?>"><?= $d['cambio_programado'] ? e(date('d/m/Y', strtotime($d['cambio_programado']))) . ($vence ? ' · toca cambio' : '') : '—' ?></td>
            <td><?= e($d['retirado_en'] ? 'Retirado el ' . date('d/m/Y', strtotime($d['retirado_en'])) . ($d['observaciones'] ? ' · ' . $d['observaciones'] : '') : $d['observaciones']) ?></td>
            <td class="num"><?php if (!$d['retirado_en'] && $puede): ?><form method="post" onsubmit="return confirm('¿Registrar el retiro de <?= e($d['dispositivo']) ?>?')"><?= csrf_campo() ?><input type="hidden" name="accion" value="retirar"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn btn--chico btn--suave">Retirar</button></form><?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$disp): ?><tr><td colspan="9" class="vacio">Sin dispositivos registrados.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>

<?php /* ------------------------------------------------------------ Seguridad y protección */
elseif ($t === 'seguridad'):
    $mon = filas("SELECT m.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . rc_vista('enf_monitoreo') . " m JOIN " . SQL_USUARIOS . " us ON us.id = m.usuario_id WHERE m.atencion_id = ? AND DATE(m.registrado_para) = ? ORDER BY m.registrado_para", [$a, $fecha]);
    echo '<div class="enf-barra-fecha">' . $nav . '</div>'; ?>
    <?php if ($puede && puede('signos')): ?>
    <form class="tarjeta pila enf-form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="monitoreo">
      <h3 class="enf-form__titulo"><?= icono('escudo') ?>Valoración para cuidados específicos de seguridad y protección</h3>
      <div class="enf-rejilla enf-rejilla--4">
        <?= enf_campos_momento($fecha) ?>
        <label class="campo"><span class="campo__etiqueta">Tipo</span><select class="entrada" name="tipo" required><option value="">Selecciona…</option><?php foreach (TIPOS_MONITOREO as $tm): ?><option><?= e($tm) ?></option><?php endforeach; ?></select></label>
        <label class="campo"><span class="campo__etiqueta">Cantidad / puntos</span><input class="entrada" name="valor" maxlength="40" placeholder="13 pts, cada 2 h…"></label>
        <label class="campo enf-rejilla__ancho"><span class="campo__etiqueta">Observaciones</span><input class="entrada" name="observaciones" maxlength="255"></label>
      </div>
      <div><button class="btn btn--primario"><?= icono('mas') ?>Agregar</button></div>
    </form>
    <?php endif; ?>
    <section class="tarjeta">
      <div class="tarjeta__cabeza"><h2>Monitoreo del <?= e(date('d/m/Y', strtotime($fecha))) ?></h2></div>
      <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Hora</th><th scope="col">Tipo</th><th scope="col">Cantidad</th><th scope="col">Observaciones</th><th scope="col">Registró</th></tr></thead><tbody>
        <?php foreach ($mon as $m): ?><tr><td class="nowrap"><b><?= e(date('H:i', strtotime($m['registrado_para']))) ?></b></td><td><?= e($m['tipo']) ?></td><td><?= e($m['valor']) ?></td><td><?= e($m['observaciones']) ?></td><td><?= e($m['quien']) ?></td></tr><?php endforeach; ?>
        <?php if (!$mon): ?><tr><td colspan="5" class="vacio">Sin registros este día.</td></tr><?php endif; ?>
      </tbody></table></div>
    </section>

<?php /* ------------------------------------------------------------ Valoraciones y escalas */
elseif ($t === 'escalas'):
    $esc = escalas_enfermeria();
    $usar = $area === 'neonatal' ? ['glasgow', 'humpty'] : ['glasgow', 'downton', 'norton'];
    $hist = filas("SELECT v.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . rc_vista('enf_valoraciones') . " v JOIN " . SQL_USUARIOS . " us ON us.id = v.usuario_id WHERE v.atencion_id = ? ORDER BY v.registrado_para DESC LIMIT 30", [$a]); ?>
    <?php if ($puede && puede('signos')): ?>
    <form class="pila enf-escalas" method="post">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="valoracion">
      <section class="tarjeta pila">
        <div class="enf-rejilla enf-rejilla--4"><?= enf_campos_momento($fecha) ?>
          <div class="campo enf-rejilla__ancho"><span class="campo__etiqueta">Dieta (indicada por el médico)</span><div class="enf-dato"><?= e($dieta ?: 'Sin dieta indicada') ?></div><input type="hidden" name="dieta" value="<?= e($dieta) ?>"></div>
        </div>
        <?php if ($area === 'neonatal'): ?>
          <div class="enf-rejilla enf-rejilla--3">
            <label class="campo"><span class="campo__etiqueta">Alojamiento conjunto</span><select class="entrada" name="alojamiento_conjunto"><option value="">—</option><option>Sí</option><option>No</option></select></label>
            <label class="campo"><span class="campo__etiqueta">Sondas / catéteres</span><input class="entrada" name="sondas_cateteres" maxlength="200"></label>
            <label class="campo"><span class="campo__etiqueta">Glucosa capilar</span><input class="entrada" name="glucosa_capilar" maxlength="60" placeholder="mg/dl"></label>
            <label class="campo"><span class="campo__etiqueta">Glucocetonuria</span><input class="entrada" name="glucocetonuria" maxlength="60"></label>
            <label class="campo"><span class="campo__etiqueta">Insulina</span><input class="entrada" name="insulina" maxlength="100"></label>
            <label class="campo"><span class="campo__etiqueta">Canalizaciones</span><input class="entrada" name="canalizaciones" maxlength="200"></label>
            <label class="campo enf-rejilla__ancho"><span class="campo__etiqueta">Soluciones parenterales</span><textarea class="entrada" name="soluciones_parenterales" rows="2" maxlength="1000"></textarea></label>
          </div>
        <?php endif; ?>
      </section>
      <section class="tarjeta pila">
        <h3 class="md-form__seccion">Valoración de la piel</h3>
        <?= zonas_piel_html('piel', []) ?>
        <label class="campo"><span class="campo__etiqueta">Descripción de las lesiones</span><input class="entrada" name="piel_obs" maxlength="500" placeholder="Tipo de lesión, tamaño, estadio…"></label>
      </section>
      <?php foreach ($usar as $k): [$titulo, $vars] = $esc[$k]; ?>
        <section class="tarjeta enf-escala" data-escala="<?= $k ?>">
          <div class="enf-escala__cabeza"><h3><?= e($titulo) ?></h3><div class="enf-escala__total"><b data-escala-total>—</b><span data-escala-texto>Sin calcular</span></div></div>
          <?php foreach ($vars as $var => $def): [$et, $ops] = $def; $varias = $def[2] ?? false; ?>
            <fieldset class="enf-escala__var"><legend><?= e($et) ?><?= !empty($varias) ? ' <small>(marca las que apliquen)</small>' : '' ?></legend>
              <div class="enf-escala__ops">
                <?php foreach ($ops as $pt => $txt): ?>
                  <?php if (!empty($varias)): ?>
                    <label class="enf-op"><input type="checkbox" name="esc[<?= $k ?>][<?= $var ?>][]" value="<?= e($txt) ?>" data-puntos="1"><span><?= e($txt) ?><i>1</i></span></label>
                  <?php else: ?>
                    <label class="enf-op"><input type="radio" name="esc[<?= $k ?>][<?= $var ?>]" value="<?= e((string) $pt) ?>" data-puntos="<?= escala_puntos($k, $var, (string) $pt) ?>"><span><?= e($txt) ?><i><?= escala_puntos($k, $var, (string) $pt) ?></i></span></label>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            </fieldset>
          <?php endforeach; ?>
          <?php if ($k === 'downton' || $k === 'humpty'): ?>
            <label class="campo"><span class="campo__etiqueta">Intervenciones / recomendaciones para prevención de riesgo de caída</span><textarea class="entrada" name="intervenciones" rows="2" maxlength="1000"></textarea></label>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
      <div><button class="btn btn--primario"><?= icono('check') ?>Guardar valoraciones</button></div>
    </form>
    <?php endif; ?>
    <section class="tarjeta">
      <div class="tarjeta__cabeza"><h2>Valoraciones anteriores</h2></div>
      <?php if (!$hist): ?><p class="vacio">Sin valoraciones.</p><?php endif; ?>
      <div class="enf-historial">
        <?php foreach ($hist as $h): $d = json_decode($h['datos'], true) ?: []; ?>
          <details class="enf-historial__fila"><summary><b><?= e(fecha_hora($h['registrado_para'])) ?></b>
            <?php if ($h['glasgow'] !== null): [$tx, $nv] = escala_interpretar('glasgow', (int) $h['glasgow']); ?><span class="enf-nivel enf-nivel--<?= $nv ?>">Glasgow <?= (int) $h['glasgow'] ?></span><?php endif; ?>
            <?php if ($h['riesgo_caidas'] !== null): [$tx, $nv] = escala_interpretar($h['escala_caidas'] === 'Humpty Dumpty' ? 'humpty' : 'downton', (int) $h['riesgo_caidas']); ?><span class="enf-nivel enf-nivel--<?= $nv ?>">Caídas <?= (int) $h['riesgo_caidas'] ?></span><?php endif; ?>
            <?php if ($h['norton'] !== null): [$tx, $nv] = escala_interpretar('norton', (int) $h['norton']); ?><span class="enf-nivel enf-nivel--<?= $nv ?>">Norton <?= (int) $h['norton'] ?></span><?php endif; ?>
            <?php if (!empty($d['piel'])): ?><span class="enf-nivel enf-nivel--medio">Piel: <?= count($d['piel']) ?> zona<?= count($d['piel']) === 1 ? '' : 's' ?></span><?php endif; ?>
            <small><?= e($h['quien']) ?></small></summary>
            <dl class="enf-historial__datos">
              <?php foreach ($d as $k => $v): if ($k === 'area') continue; ?>
                <dt><?= e($esc[$k][0] ?? ucfirst(str_replace('_', ' ', $k))) ?></dt>
                <dd><?php if (is_array($v)): foreach ($v as $kk => $vv): ?><?= is_string($kk) ? e(($esc[$k][1][$kk][0] ?? $kk) . ': ') : '' ?><?= e(is_array($vv) ? (implode(', ', $vv) ?: 'Ninguno') : $vv) ?><br><?php endforeach; else: ?><?= e($v) ?><?php endif; ?></dd>
              <?php endforeach; ?>
            </dl>
          </details>
        <?php endforeach; ?>
      </div>
    </section>

<?php /* ------------------------------------------------------------ Medicamentos (neonatal) */
elseif ($t === 'medicamentos'):
    $hechas = filas("SELECT m.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM ministraciones m JOIN " . SQL_USUARIOS . " us ON us.id = m.usuario_id WHERE m.atencion_id = ? AND DATE(m.aplicada_en) = ? AND m.anulada = 0 ORDER BY m.aplicada_en", [$a, $fecha]); ?>
    <div class="enf-barra-fecha"><?= $nav ?><a class="btn btn--primario" href="<?= e(enfermeria_url($a, 'medicamentos', null, ['f' => $fecha])) ?>"><?= icono('mas') ?>Registrar medicamento</a></div>
    <section class="tarjeta"><div class="tarjeta__cabeza"><h2>Medicamentos aplicados el <?= e(date('d/m/Y', strtotime($fecha))) ?></h2></div>
      <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Hora</th><th scope="col">Medicamento</th><th scope="col">Dosis</th><th scope="col">Vía</th><th scope="col">Registró</th></tr></thead><tbody>
        <?php foreach ($hechas as $h): ?><tr><td><b><?= e(date('H:i', strtotime($h['aplicada_en']))) ?></b></td><td><?= e($h['descripcion']) ?></td><td><?= e(trim($h['dosis'] . ' ' . $h['unidad'])) ?></td><td><?= e($h['via']) ?></td><td><?= e($h['quien']) ?></td></tr><?php endforeach; ?>
        <?php if (!$hechas): ?><tr><td colspan="5" class="vacio">Sin medicamentos aplicados este día.</td></tr><?php endif; ?>
      </tbody></table></div></section>

<?php /* ------------------------------------------------------------ Control de textiles */
elseif ($t === 'textiles'):
    $tex = filas("SELECT x.*, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM " . rc_vista('enf_textiles') . " x JOIN " . SQL_USUARIOS . " us ON us.id = x.usuario_id WHERE x.atencion_id = ? ORDER BY x.id", [$a]); ?>
    <?php if ($puede): ?>
    <form class="tarjeta pila enf-form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="textil">
      <h3 class="enf-form__titulo"><?= icono('lista') ?>Agregar textiles al conteo</h3>
      <div class="enf-rejilla enf-rejilla--4">
        <label class="campo"><span class="campo__etiqueta">Material</span><select class="entrada" name="material" required><option value="">Selecciona…</option><?php foreach (MATERIALES_TEXTILES as $mt): ?><option><?= e($mt) ?></option><?php endforeach; ?></select></label>
        <label class="campo"><span class="campo__etiqueta">Inicio</span><input class="entrada" type="number" name="inicio" min="0" max="999" required></label>
        <label class="campo"><span class="campo__etiqueta">Agregados (dentro)</span><input class="entrada" type="number" name="dentro" min="0" max="999" value="0"></label>
        <label class="campo"><span class="campo__etiqueta">Contados al final (fuera)</span><input class="entrada" type="number" name="fuera" min="0" max="999" value="0"></label>
      </div>
      <div><button class="btn btn--primario"><?= icono('mas') ?>Agregar</button></div>
    </form>
    <?php endif; ?>
    <section class="tarjeta">
      <div class="tarjeta__cabeza"><h2>Conteo de textiles</h2></div>
      <div class="tabla-caja"><table class="tabla">
        <thead><tr><th scope="col">Material</th><th scope="col" class="num">Inicio</th><th scope="col" class="num">Dentro</th><th scope="col" class="num">Total</th><th scope="col" class="num">Fuera</th><th scope="col">Estado</th><th scope="col">Registró</th><th scope="col"><span class="sr-only">Actualizar</span></th></tr></thead>
        <tbody>
        <?php foreach ($tex as $x): $total = $x['inicio'] + $x['dentro']; $dif = $total - $x['fuera']; ?>
          <tr><td><b><?= e($x['material']) ?></b></td><td class="num"><?= (int) $x['inicio'] ?></td><td class="num"><?= (int) $x['dentro'] ?></td><td class="num"><b><?= $total ?></b></td><td class="num"><?= (int) $x['fuera'] ?></td>
            <td><?= $x['fuera'] == 0 ? '<span class="chip">Sin contar</span>' : ($dif === 0 ? '<span class="chip chip--ok">Completo</span>' : '<span class="chip chip--peligro">' . ($dif > 0 ? 'Faltan ' . $dif : 'Sobran ' . -$dif) . '</span>') ?></td><td><?= e($x['quien']) ?></td>
            <td class="num"><?php if ($puede): ?><details class="md-suspender"><summary class="btn btn--chico">Actualizar</summary><form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="accion" value="textil_conteo"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
              <input class="entrada entrada--chica" type="number" name="dentro" min="0" value="<?= (int) $x['dentro'] ?>" aria-label="Dentro" title="Dentro"><input class="entrada entrada--chica" type="number" name="fuera" min="0" value="<?= (int) $x['fuera'] ?>" aria-label="Fuera" title="Fuera"><button class="btn btn--chico btn--primario">Guardar</button></form></details><?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$tex): ?><tr><td colspan="8" class="vacio">Sin textiles registrados.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>

<?php /* ------------------------------------------------------------ Farmacia (quirófano) */
elseif ($t === 'farmacia'):
    $cargado = cargos_farmacia_paciente($a, 2); ?>
    <section class="tarjeta">
      <div class="tarjeta__cabeza"><h2>Medicamentos y materiales de Farmacia Quirófano</h2><span class="chip"><?= count($cargado) ?></span></div>
      <p class="texto-tenue">Los carga Farmacia Quirófano a la cuenta del paciente (sueltos o en paquete). Si algo no se usó, se regresa desde Farmacia.</p>
      <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Fecha</th><th scope="col">Producto</th><th scope="col" class="num">Cantidad</th></tr></thead><tbody>
        <?php foreach ($cargado as $m): ?><tr><td class="nowrap"><?= e(fecha_hora($m['creado_en'])) ?></td><td><?= e($m['descripcion']) ?></td><td class="num"><?= e(cantidad_txt($m['cantidad'])) ?></td></tr><?php endforeach; ?>
        <?php if (!$cargado): ?><tr><td colspan="3" class="vacio">Nada cargado desde Farmacia Quirófano.</td></tr><?php endif; ?>
      </tbody></table></div>
    </section>

<?php /* ------------------------------------------------------------ Paciente a: */
elseif ($t === 'paciente_a'):
    $ubic = $p['ubicacion'] ?? ''; ?>
    <section class="tarjeta enf-ubicacion">
      <div class="enf-ubicacion__estado enf-ubicacion__estado--<?= $ubic ?: 'cama' ?>"><span><?= icono($ubic ? 'bisturi' : 'cama') ?></span>
        <div><small>Ubicación actual</small><b><?= e(UBICACIONES[$ubic] ?? $ubic) ?></b><?php if ($ubic && $p['ubicacion_desde']): ?><small>Desde <?= e(fecha_hora($p['ubicacion_desde'])) ?></small><?php endif; ?></div></div>
      <?php if ($puede): ?>
        <form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="accion" value="mover">
          <?php if ($ubic !== ''): ?><button class="btn btn--primario" name="destino" value=""><?= icono('cama') ?>Hospitalización (su cama<?= $p['cama'] ? ' ' . e($p['cama']) : '' ?>)</button><?php endif; ?>
          <?php if ($ubic !== 'recuperacion'): ?><button class="btn" name="destino" value="recuperacion"><?= icono('reloj') ?>Recuperación</button><?php endif; ?>
          <?php if ($ubic !== 'quirofano'): ?><button class="btn" name="destino" value="quirofano"><?= icono('bisturi') ?>Quirófano</button><?php endif; ?>
          <a class="btn btn--suave" href="<?= e(enfermeria_url($a, 'camas', 'cambio')) ?>"><?= icono('cama') ?>Otra cama (terapia intensiva, otra área)</a>
        </form>
      <?php endif; ?>
    </section>
<?php endif;
$fin();
