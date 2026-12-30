<?php
// =====================================================================
//  AGENDAS (en Médico y Enfermería)
//  · Agenda de consulta: citas de consulta externa por médico; llegada
//    del paciente y "Atender", que abre su atención de consulta y lleva a
//    la nota de consulta externa.
//  · Agenda quirúrgica: calendario de quirófano por sala (día, semana o
//    lista), choques de sala / cirujano / anestesiólogo / paciente,
//    lista de verificación (nota preoperatoria, preanestésica, cirugía
//    segura, reserva de sangre) y control de sala (entrada y término).
// =====================================================================

const AG_PX_HORA = 64;   // alto de una hora en las vistas de calendario

const ESTADOS_CITA = [
    'programada' => ['Programada', 'ag-c--programada'],
    'confirmada' => ['Confirmada', 'ag-c--confirmada'],
    'en_espera'  => ['En sala de espera', 'ag-c--espera'],
    'atendida'   => ['Atendida', 'ag-c--atendida'],
    'no_asistio' => ['No asistió', 'ag-c--falta'],
    'cancelada'  => ['Cancelada', 'ag-c--cancelada'],
];
const ESTADOS_CIRUGIA = [
    'programada' => ['Programada', 'ag-c--programada'],
    'en_curso'   => ['En sala', 'ag-c--curso'],
    'realizada'  => ['Realizada', 'ag-c--atendida'],
    'cancelada'  => ['Cancelada', 'ag-c--cancelada'],
];
/** Tipos de anestesia (Configuración › catálogo de opciones "anestesia"). */
function anestesias(): array
{
    static $l = null;
    return $l ??= array_column(filas("SELECT nombre FROM catalogo_opciones WHERE tipo = 'anestesia' AND activo = 1 ORDER BY orden, nombre"), 'nombre');
}
const DURACIONES_CITA = [15, 20, 30, 45, 60, 90];

/** Pestañas de la portada de Médico / Enfermería: Pacientes · Agenda · Agenda quirúrgica. */
function agenda_pestanas(string $modulo, string $activa): string
{
    $op = ['pacientes' => ['Pacientes', 'cama', url($modulo . '/'), true],
           'citas'     => ['Agenda', 'agenda', url($modulo . '/agenda.php'), puede('citas')],
           'quirofano' => ['Agenda quirúrgica', 'bisturi', url($modulo . '/quirofano.php'), puede('agenda')]];
    if (count(array_filter($op, fn($x) => $x[3])) < 2) return '';
    $h = '<nav class="ag-pestanas" aria-label="' . e($modulo === 'medico' ? 'Médico' : 'Enfermería') . '">';
    foreach ($op as $k => [$t, $ic, $u, $ok]) {
        if (!$ok) continue;
        $h .= '<a class="' . ($k === $activa ? 'activo' : '') . '" href="' . e($u) . '"' . ($k === $activa ? ' aria-current="page"' : '') . '>' . icono($ic) . '<span>' . e($t) . '</span></a>';
    }
    return $h . '</nav>';
}

/** Médicos activos (para selects). */
function agenda_medicos(): array
{
    return filas("SELECT u.id, TRIM(CONCAT(IFNULL(CONCAT(u.titulo, ' '), ''), u.nombre, ' ', u.apellidos)) AS nombre, es.nombre AS especialidad
                    FROM usuarios u JOIN roles r ON r.id = u.rol_id LEFT JOIN catalogo_opciones es ON es.id = u.especialidad_id
                   WHERE u.activo = 1 AND r.clave IN ('medico', 'medico_guardia') ORDER BY u.nombre, u.apellidos");
}

/** Salas de quirófano: las camas de las áreas de Quirófano (Configuración › Camas). */
function agenda_salas(): array
{
    return array_column(filas("SELECT c.numero FROM camas c JOIN areas a ON a.id = c.area_id WHERE c.activo = 1 AND a.nombre LIKE 'Quir%' ORDER BY LENGTH(c.numero), c.numero"), 'numero');
}

/** Fecha pedida (Y-m-d) o hoy. */
function agenda_fecha(): string
{
    $f = $_GET['fecha'] ?? '';
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) && strtotime($f) ? $f : date('Y-m-d');
}

function agenda_fecha_larga(string $f): string
{
    $t = strtotime($f);
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    return ucfirst($dias[(int) date('w', $t)]) . ' ' . date('j', $t) . ' de ' . $meses[(int) date('n', $t) - 1] . (date('Y', $t) !== date('Y') ? ' de ' . date('Y', $t) : '');
}

/** Lunes de la semana de una fecha. */
function agenda_lunes(string $f): string
{
    $t = strtotime($f);
    return date('Y-m-d', strtotime('-' . (((int) date('N', $t)) - 1) . ' days', $t));
}

/** Navegación de fechas + vista. $base: url sin fecha/vista; $paso: 'day' o 'week'. */
function agenda_navegacion(string $base, string $fecha, string $vista, array $vistas, string $extra = ''): string
{
    $paso = $vista === 'semana' ? 7 : 1;
    $sep = str_contains($base, '?') ? '&' : '?';
    $ir = fn(string $f) => e($base . $sep . http_build_query(['fecha' => $f, 'vista' => $vista]));
    $titulo = $vista === 'semana'
        ? 'Semana del ' . date('j', strtotime(agenda_lunes($fecha))) . ' al ' . agenda_fecha_larga(date('Y-m-d', strtotime(agenda_lunes($fecha) . ' +6 days')))
        : ($vista === 'lista' ? 'Próximos 30 días desde ' . mb_strtolower(agenda_fecha_larga($fecha)) : agenda_fecha_larga($fecha));
    $h = '<div class="ag-nav">';
    $h .= '<div class="ag-nav__fechas">';
    $h .= '<a class="btn-icono" href="' . $ir(date('Y-m-d', strtotime("$fecha -$paso days"))) . '" aria-label="Anterior" title="Anterior">' . icono('atras') . '</a>';
    $h .= '<a class="btn btn--chico' . ($fecha === date('Y-m-d') ? ' btn--suave' : '') . '" href="' . $ir(date('Y-m-d')) . '">Hoy</a>';
    $h .= '<a class="btn-icono" href="' . $ir(date('Y-m-d', strtotime("$fecha +$paso days"))) . '" aria-label="Siguiente" title="Siguiente">' . icono('flecha') . '</a>';
    $h .= '<h2>' . e($titulo) . '</h2>';
    $h .= '<form method="get" class="ag-nav__ir">' . $extra . '<input type="hidden" name="vista" value="' . e($vista) . '"><input class="entrada entrada--chica" type="date" name="fecha" value="' . e($fecha) . '" aria-label="Ir a la fecha" onchange="this.form.submit()"></form>';
    $h .= '</div><nav class="segmentos segmentos--chicos" aria-label="Vista">';
    foreach ($vistas as $k => $t) $h .= '<a class="segmento' . ($k === $vista ? ' activo' : '') . '" href="' . e($base . $sep . http_build_query(['fecha' => $fecha, 'vista' => $k])) . '">' . e($t) . '</a>';
    return $h . '</nav></div>';
}

/** Posición vertical (px) de una hora dentro del calendario. */
function agenda_y(string $fecha_hora, int $hora_ini): int
{
    $t = strtotime($fecha_hora);
    return (int) round(((int) date('G', $t) - $hora_ini + (int) date('i', $t) / 60) * AG_PX_HORA);
}

/** Rango de horas a mostrar: el normal, ampliado si hay eventos fuera. */
function agenda_rango(array $eventos, string $campo_inicio, string $campo_dur, int $ini, int $fin): array
{
    foreach ($eventos as $e) {
        $t = strtotime($e[$campo_inicio]);
        $ini = min($ini, (int) date('G', $t));
        $fin = max($fin, (int) ceil(((int) date('G', $t) * 60 + (int) date('i', $t) + (int) $e[$campo_dur]) / 60));
    }
    return [$ini, min(24, $fin)];
}

/** Columna de horas (eje izquierdo). */
function agenda_eje(int $ini, int $fin): string
{
    $h = '<div class="ag-eje" style="height:' . (($fin - $ini) * AG_PX_HORA) . 'px">';
    for ($i = $ini; $i < $fin; $i++) $h .= '<span style="top:' . (($i - $ini) * AG_PX_HORA) . 'px">' . sprintf('%02d:00', $i) . '</span>';
    return $h . '</div>';
}

/** Línea de "ahora" si la fecha es hoy. */
function agenda_ahora(string $fecha, int $ini, int $fin): string
{
    if ($fecha !== date('Y-m-d') || (int) date('G') < $ini || (int) date('G') >= $fin) return '';
    return '<span class="ag-ahora" style="top:' . agenda_y(date('Y-m-d H:i:s'), $ini) . 'px" aria-hidden="true"></span>';
}

/* =================================================================== CIRUGÍAS */

function cirugias_sql(): string
{
    return "SELECT c.*, TRIM(CONCAT(IFNULL(CONCAT(ci.titulo, ' '), ''), ci.nombre, ' ', ci.apellidos)) AS cirujano,
                   TRIM(CONCAT(IFNULL(CONCAT(an.titulo, ' '), ''), an.nombre, ' ', an.apellidos)) AS anestesiologo,
                   CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')) AS paciente, p.expediente, p.alergias,
                   TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) AS edad, p.sexo, at.estado AS atencion_estado, at.ubicacion,
                   cm.numero AS cama, DATE_ADD(c.programada_en, INTERVAL COALESCE(c.duracion_min, 60) MINUTE) AS termina_en,
                   sl.numero AS sala, ta.nombre AS tipo_anestesia, IF(c.prioridad = 'programada', 'electiva', c.prioridad) AS prioridad, pr.clave AS procedimiento_cve
              FROM cirugias c JOIN atenciones at ON at.id = c.atencion_id JOIN pacientes p ON p.id = at.paciente_id
              LEFT JOIN camas sl ON sl.id = c.sala_id LEFT JOIN catalogo_opciones ta ON ta.id = c.tipo_anestesia_id
              LEFT JOIN catalogos_oficiales pr ON pr.id = c.procedimiento_id
              LEFT JOIN camas cm ON cm.atencion_id = at.id
              LEFT JOIN usuarios ci ON ci.id = c.cirujano_id LEFT JOIN usuarios an ON an.id = c.anestesiologo_id";
}

/**
 * Lista de verificación de cada atención con cirugía: nota preoperatoria, valoración preanestésica,
 * cirugía segura y (si se pidió) reserva de sangre. [atencion_id => [clave => firmada|borrador|null]]
 */
function cirugias_verificacion(array $cirugias): array
{
    $ids = array_values(array_unique(array_map(fn($c) => (int) $c['atencion_id'], $cirugias)));
    if (!$ids) return [];
    $in = implode(',', $ids);
    $r = array_fill_keys($ids, []);
    foreach (filas("SELECT n.atencion_id, t.clave, MAX(n.estado = 'firmada') AS firmada FROM notas n JOIN tipos_nota t ON t.id = n.tipo_nota_id
                     WHERE n.atencion_id IN ($in) AND n.estado IN ('borrador','firmada') AND t.clave IN ('nota_preoperatoria','nota_preanestesica','cirugia_segura')
                     GROUP BY n.atencion_id, t.clave") as $x) {
        $r[(int) $x['atencion_id']][$x['clave']] = $x['firmada'] ? 'firmada' : 'borrador';
    }
    try {
        foreach (filas("SELECT s.atencion_id, MAX(e.estado = 'resultado') AS lista FROM estudio_solicitudes s JOIN estudios e ON e.solicitud_id = s.id
                         WHERE s.atencion_id IN ($in) AND s.tipo = 'banco_sangre' AND e.estado <> 'cancelado' GROUP BY s.atencion_id") as $x) {
            $r[(int) $x['atencion_id']]['sangre'] = $x['lista'] ? 'firmada' : 'borrador';
        }
    } catch (PDOException) {}
    return $r;
}

/** Puntos de la lista de verificación de una cirugía: [[texto, estado]] con estado ok|pendiente|falta. */
function cirugia_puntos(array $c, array $v): array
{
    $est = fn($x) => $x === 'firmada' ? 'ok' : ($x === 'borrador' ? 'pendiente' : 'falta');
    $p = [['Nota preoperatoria', $est($v['nota_preoperatoria'] ?? null)],
          ['Valoración preanestésica', $est($v['nota_preanestesica'] ?? null)],
          ['Cirugía segura (OMS)', $est($v['cirugia_segura'] ?? null)]];
    if ($c['requiere_sangre']) $p[] = ['Reserva de sangre', $est($v['sangre'] ?? null)];
    return $p;
}

/**
 * Programa (o reprograma) una cirugía, revisando choques de sala, cirujano, anestesiólogo y paciente.
 * @return int id de la cirugía
 */
function cirugia_guardar(int $atencion_id, array $post, ?array $actual = null): int
{
    requiere_permiso('agenda.programar');
    $u = usuario_actual();
    $at = fila("SELECT at.id, at.estado, CONCAT(p.nombre, ' ', p.primer_apellido) AS paciente FROM atenciones at JOIN pacientes p ON p.id = at.paciente_id WHERE at.id = ?", [$atencion_id]);
    if (!$at) throw new RuntimeException('Elige al paciente.');
    if ($at['estado'] !== 'activa') throw new RuntimeException('La atención del paciente ya no está activa.');
    $proc = trim($post['procedimiento'] ?? ($actual['procedimiento'] ?? ''));
    // "4701 · APENDICECTOMÍA LAPAROSCÓPICA" → clave CIE-9-MC (CAT_PROCEDIMIENTOS, NOM-024)
    $proc_cve = null;
    if (preg_match('/^([0-9]{2}[0-9A-Z]{0,2})\s*·\s*(.+)$/u', $proc, $m) && !in_array('19_catalogos_nom024.sql', scripts_pendientes(), true)
        && ($desc = valor("SELECT nombre FROM catalogos_oficiales WHERE catalogo = 'procedimiento' AND clave = ?", [$m[1]]))) {
        $proc_cve = $m[1];
        $proc = $desc;
    }
    $dx = trim($post['diagnostico'] ?? ($actual['diagnostico'] ?? ''));
    $cuando = strtotime(str_replace('T', ' ', $post['programada_en'] ?? ''));
    $dur = max(15, min(1440, (int) ($post['duracion_min'] ?? 60)));
    $sala = mb_substr(trim($post['sala'] ?? ''), 0, 20);
    // La sala es una cama del área de Quirófano (Configuración › Camas)
    $sala_id = $sala !== '' ? valor("SELECT c.id FROM camas c JOIN areas a ON a.id = c.area_id WHERE c.numero = ? AND a.nombre LIKE 'Quir%' AND c.activo = 1", [$sala]) : null;
    if ($sala !== '' && !$sala_id) throw new RuntimeException('La sala ' . $sala . ' no existe. Las salas son las camas del área de Quirófano.');
    if (mb_strlen($proc) < 3) throw new RuntimeException('Escribe el procedimiento.');
    if (mb_strlen($dx) < 3) throw new RuntimeException('Escribe el diagnóstico preoperatorio.');
    if (!$cuando) throw new RuntimeException('Escribe la fecha y la hora.');
    if (!$actual && $cuando < strtotime('-1 hour') && ($post['prioridad'] ?? '') !== 'urgencia') throw new RuntimeException('La fecha ya pasó. Para registrar una urgencia elige prioridad "Urgencia".');
    $cir = (int) ($post['cirujano_id'] ?? 0) ?: null;
    $ane = (int) ($post['anestesiologo_id'] ?? 0) ?: null;
    if ($cir && $ane && $cir === $ane) throw new RuntimeException('El cirujano y el anestesiólogo no pueden ser la misma persona.');
    $inicio = date('Y-m-d H:i:s', $cuando);
    $excluir = (int) ($actual['id'] ?? 0);
    $choque = function (string $campo, $valor, string $quien) use ($inicio, $dur, $excluir) {
        if ($valor === null || $valor === '') return;
        $c = fila("SELECT c.procedimiento, c.programada_en, sl.numero AS sala FROM cirugias c LEFT JOIN camas sl ON sl.id = c.sala_id
                    WHERE $campo = ? AND c.id <> ? AND c.estado IN ('programada','en_curso')
                      AND c.programada_en < DATE_ADD(?, INTERVAL ? MINUTE)
                      AND DATE_ADD(c.programada_en, INTERVAL COALESCE(c.duracion_min, 60) MINUTE) > ? LIMIT 1", [$valor, $excluir, $inicio, $dur, $inicio]);
        if ($c) throw new RuntimeException($quien . ' ya tiene otra cirugía a esa hora: ' . $c['procedimiento'] . ', ' . date('d/m H:i', strtotime($c['programada_en'])) . ($c['sala'] ? ' en ' . $c['sala'] : '') . '.');
    };
    $choque('c.sala_id', $sala_id ?: null, 'La sala ' . $sala);
    $choque('c.cirujano_id', $cir, 'El cirujano');
    $choque('c.anestesiologo_id', $ane, 'El anestesiólogo');
    $choque('c.atencion_id', $atencion_id, 'El paciente');

    $anest = in_array($post['tipo_anestesia'] ?? '', anestesias(), true)
        ? valor("SELECT id FROM catalogo_opciones WHERE tipo = 'anestesia' AND nombre = ?", [$post['tipo_anestesia']]) : null;
    $datos = [mb_substr($proc, 0, 200), mb_substr($dx, 0, 255), ($post['prioridad'] ?? '') === 'urgencia' ? 'urgencia' : 'programada', $inicio, $dur, $sala_id ?: null, $cir, $ane,
              $anest, mb_substr(trim($post['ayudante'] ?? ''), 0, 120) ?: null,
              !empty($post['requiere_sangre']) ? 1 : 0, mb_substr(trim($post['observaciones'] ?? ''), 0, 255) ?: null];
    $con_cve = true;
    if ($actual && $con_cve && $proc_cve === null && $proc === $actual['procedimiento']) $proc_cve = $actual['procedimiento_cve'] ?? null;
    if ($actual) {
        if (!in_array($actual['estado'], ['programada'], true)) throw new RuntimeException('Solo se reprograma una cirugía que aún no entra a sala.');
        q('UPDATE cirugias SET procedimiento = ?, diagnostico = ?, prioridad = ?, programada_en = ?, duracion_min = ?, sala_id = ?, cirujano_id = ?, anestesiologo_id = ?,
                  tipo_anestesia_id = ?, ayudante = ?, requiere_sangre = ?, observaciones = ? WHERE id = ?', [...$datos, $actual['id']]);
        $cambios = [];
        if ($actual['programada_en'] !== $inicio) $cambios['fecha'] = [date('d/m/Y H:i', strtotime($actual['programada_en'])), date('d/m/Y H:i', $cuando)];
        if ((string) $actual['sala'] !== $sala) $cambios['sala'] = [$actual['sala'], $sala];
        if ((int) $actual['duracion_min'] !== $dur) $cambios['duración'] = [$actual['duracion_min'], $dur];
        if ($con_cve) q("UPDATE cirugias SET procedimiento_id = (SELECT id FROM catalogos_oficiales WHERE catalogo = 'procedimiento' AND clave = ?) WHERE id = ?", [$proc_cve, $actual['id']]);
        auditar('cirugia.reprogramar', 'cirugias', (int) $actual['id'], ['registro' => $proc . ' · ' . $at['paciente'], 'cambios' => $cambios, 'motivo' => trim($post['motivo'] ?? '') ?: null]);
        return (int) $actual['id'];
    }
    q('INSERT INTO cirugias (procedimiento, diagnostico, prioridad, programada_en, duracion_min, sala_id, cirujano_id, anestesiologo_id, tipo_anestesia_id, ayudante, requiere_sangre, observaciones, atencion_id, creado_por)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$datos, $atencion_id, $u['id']]);
    $id = (int) ultimo_id();
    if ($con_cve && $proc_cve) q("UPDATE cirugias SET procedimiento_id = (SELECT id FROM catalogos_oficiales WHERE catalogo = 'procedimiento' AND clave = ?) WHERE id = ?", [$proc_cve, $id]);
    auditar('cirugia.programar', 'cirugias', $id, ['registro' => $proc . ' · ' . $at['paciente'], 'fecha' => date('d/m/Y H:i', $cuando), 'sala' => $sala]);
    return $id;
}

/**
 * Cambia el estado de una cirugía.
 *   en_curso  (control de sala): entra a sala; el paciente queda "en quirófano".
 *   realizada (control de sala): termina; el paciente pasa a recuperación.
 *   cancelada (programar): con motivo.
 */
function cirugia_estado(int $id, string $nuevo, string $motivo = ''): string
{
    $c = fila(cirugias_sql() . " WHERE c.id = ? AND c.estado IN ('programada','en_curso')", [$id]);
    if (!$c) throw new RuntimeException('La cirugía ya no está pendiente.');
    if ($nuevo === 'cancelada') {
        requiere_permiso('agenda.programar');
        if (mb_strlen(trim($motivo)) < 3) throw new RuntimeException('Escribe el motivo de la cancelación.');
        q("UPDATE cirugias SET estado = 'cancelada', motivo_cancelacion = ? WHERE id = ?", [mb_substr(trim($motivo), 0, 255), $id]);
        auditar('cirugia.estado', 'cirugias', $id, ['registro' => $c['procedimiento'] . ' · ' . $c['paciente'], 'cambios' => ['estado' => [$c['estado'], 'cancelada']], 'motivo' => $motivo]);
        return 'Cirugía cancelada.';
    }
    requiere_permiso('agenda.estado');
    if ($c['atencion_estado'] !== 'activa') throw new RuntimeException('La atención del paciente ya no está activa.');
    if ($nuevo === 'en_curso' && $c['estado'] === 'programada') {
        $otra = $c['sala_id'] ? fila("SELECT procedimiento FROM cirugias WHERE sala_id = ? AND estado = 'en_curso' AND id <> ?", [$c['sala_id'], $id]) : null;
        if ($otra) throw new RuntimeException('La sala ' . $c['sala'] . ' todavía está ocupada con: ' . $otra['procedimiento'] . '. Termínala primero.');
        q("UPDATE cirugias SET estado = 'en_curso', iniciada_en = NOW() WHERE id = ?", [$id]);
        q("UPDATE atenciones SET ubicacion = 'quirofano', ubicacion_desde = NOW() WHERE id = ?", [$c['atencion_id']]);
        auditar('cirugia.estado', 'cirugias', $id, ['registro' => $c['procedimiento'] . ' · ' . $c['paciente'], 'cambios' => ['estado' => ['programada', 'en sala']], 'sala' => $c['sala']]);
        return 'Paciente en sala. Ubicación: en quirófano.';
    }
    if ($nuevo === 'realizada' && $c['estado'] === 'en_curso') {
        q("UPDATE cirugias SET estado = 'realizada', terminada_en = NOW() WHERE id = ?", [$id]);
        q("UPDATE atenciones SET ubicacion = 'recuperacion', ubicacion_desde = NOW() WHERE id = ?", [$c['atencion_id']]);
        auditar('cirugia.estado', 'cirugias', $id, ['registro' => $c['procedimiento'] . ' · ' . $c['paciente'], 'cambios' => ['estado' => ['en sala', 'realizada']]]);
        return 'Cirugía terminada. Ubicación: en recuperación. Falta la descripción de la intervención (nota postoperatoria).';
    }
    throw new RuntimeException('Cambio de estado no válido.');
}

/* =================================================================== CITAS */

function citas_sql(): string
{
    return "SELECT ci.*, COALESCE(CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')), ci.nombre) AS paciente,
                   p.expediente, COALESCE(p.telefono, ci.telefono) AS tel, TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) AS edad, p.sexo, p.alergias,
                   TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)) AS medico, es.nombre AS especialidad,
                   DATE_ADD(ci.inicio, INTERVAL ci.duracion_min MINUTE) AS termina_en
              FROM citas ci JOIN usuarios m ON m.id = ci.medico_id LEFT JOIN catalogo_opciones es ON es.id = m.especialidad_id
              LEFT JOIN pacientes p ON p.id = ci.paciente_id";
}

/** Paciente escrito en el buscador: "Exp. 2026-00418 · NOMBRE" → id; texto libre → nombre de primera vez. */
function cita_paciente(string $texto): array
{
    $texto = trim($texto);
    if (preg_match('/^Exp\.\s*([^\s·]+)/u', $texto, $m)) {
        $id = valor('SELECT id FROM pacientes WHERE expediente = ?', [$m[1]]);
        if (!$id) throw new RuntimeException('No encontré el expediente ' . $m[1] . '.');
        return [(int) $id, null];
    }
    if (mb_strlen($texto) < 5) throw new RuntimeException('Busca al paciente o escribe su nombre completo si es de primera vez.');
    return [null, mb_substr(mb_strtoupper($texto), 0, 150)];
}

/** Agenda o reprograma una cita, sin empalmar al médico ni al paciente. */
function cita_guardar(array $post, ?array $actual = null): int
{
    requiere_permiso('citas.programar');
    $u = usuario_actual();
    [$pid, $nombre] = isset($post['paciente']) ? cita_paciente((string) $post['paciente']) : [$actual['paciente_id'] ?? null, $actual['nombre'] ?? null];
    $med = (int) ($post['medico_id'] ?? 0);
    if (!$med || !valor("SELECT 1 FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = ? AND u.activo = 1 AND r.clave IN ('medico','medico_guardia')", [$med])) throw new RuntimeException('Elige al médico.');
    $cuando = strtotime(($post['fecha'] ?? '') . ' ' . ($post['hora'] ?? ''));
    if (!$cuando) throw new RuntimeException('Escribe la fecha y la hora.');
    if (!$actual && $cuando < strtotime('-15 minutes')) throw new RuntimeException('Esa hora ya pasó.');
    $dur = in_array((int) ($post['duracion_min'] ?? 30), DURACIONES_CITA, true) ? (int) $post['duracion_min'] : 30;
    $inicio = date('Y-m-d H:i:s', $cuando);
    $excluir = (int) ($actual['id'] ?? 0);
    $vivas = "estado IN ('programada','confirmada','en_espera') AND id <> ? AND inicio < DATE_ADD(?, INTERVAL ? MINUTE) AND DATE_ADD(inicio, INTERVAL duracion_min MINUTE) > ?";
    if ($x = fila("SELECT inicio FROM citas WHERE medico_id = ? AND $vivas LIMIT 1", [$med, $excluir, $inicio, $dur, $inicio])) throw new RuntimeException('El médico ya tiene una cita a las ' . date('H:i', strtotime($x['inicio'])) . '. Elige otra hora.');
    if ($pid && ($x = fila("SELECT inicio FROM citas WHERE paciente_id = ? AND $vivas LIMIT 1", [$pid, $excluir, $inicio, $dur, $inicio]))) throw new RuntimeException('El paciente ya tiene una cita a las ' . date('H:i', strtotime($x['inicio'])) . '.');
    $tel = mb_substr(preg_replace('/[^0-9+ ]/', '', $post['telefono'] ?? ''), 0, 20) ?: null;
    $tipo = ($post['tipo'] ?? '') === 'primera_vez' || (!$pid) ? 'primera_vez' : 'subsecuente';
    $datos = [$pid, $nombre, $tel, $med, $inicio, $dur, $tipo, mb_substr(trim($post['motivo'] ?? ''), 0, 255) ?: null, mb_substr(trim($post['notas'] ?? ''), 0, 255) ?: null];
    $quien = $nombre ?: valor("SELECT CONCAT(nombre, ' ', primer_apellido) FROM pacientes WHERE id = ?", [$pid]);
    if ($actual) {
        if (!in_array($actual['estado'], ['programada', 'confirmada'], true)) throw new RuntimeException('Esta cita ya no se puede cambiar.');
        q('UPDATE citas SET paciente_id = ?, nombre = ?, telefono = ?, medico_id = ?, inicio = ?, duracion_min = ?, tipo = ?, motivo = ?, notas = ? WHERE id = ?', [...$datos, $actual['id']]);
        auditar('cita.reprogramar', 'citas', (int) $actual['id'], ['registro' => $quien, 'cambios' => $actual['inicio'] !== $inicio ? ['fecha' => [date('d/m/Y H:i', strtotime($actual['inicio'])), date('d/m/Y H:i', $cuando)]] : []]);
        return (int) $actual['id'];
    }
    q('INSERT INTO citas (paciente_id, nombre, telefono, medico_id, inicio, duracion_min, tipo, motivo, notas, creado_por) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$datos, $u['id']]);
    $id = (int) ultimo_id();
    auditar('cita.agendar', 'citas', $id, ['registro' => $quien, 'fecha' => date('d/m/Y H:i', $cuando)]);
    return $id;
}

/** Cambia el estado de una cita. "atender" abre (o usa) la atención de consulta y regresa su id. */
function cita_estado(int $id, string $accion, string $motivo = ''): array
{
    $c = fila(citas_sql() . ' WHERE ci.id = ?', [$id]);
    if (!$c) throw new RuntimeException('La cita no existe.');
    $vivas = ['programada', 'confirmada', 'en_espera'];
    if (!in_array($c['estado'], $vivas, true)) throw new RuntimeException('La cita ya está ' . mb_strtolower(ESTADOS_CITA[$c['estado']][0]) . '.');
    if ($accion === 'atender') {
        if (!puede('nota.nota_consulta.crear')) requiere_permiso('nota.nota_consulta.crear');
        if (!$c['paciente_id']) throw new RuntimeException('Es un paciente de primera vez sin expediente: regístralo en Administrativo › Pacientes y luego edita la cita para elegirlo.');
        $at = atencion_activa((int) $c['paciente_id']);
        $aid = $at ? (int) $at['id'] : abrir_atencion((int) $c['paciente_id'], ['tipo' => 'consulta', 'medicos' => [(int) $c['medico_id']], 'motivo' => $c['motivo'] ?: 'Consulta externa']);
        q("UPDATE citas SET estado = 'atendida', atencion_id = ?, llegada_en = IFNULL(llegada_en, NOW()) WHERE id = ?", [$aid, $id]);
        auditar('cita.atender', 'citas', $id, ['registro' => $c['paciente'], 'atencion' => $aid]);
        return [$aid, $at ? 'Paciente con atención activa (id ' . $aid . ').' : 'Consulta abierta (atención ' . $aid . ').'];
    }
    requiere_permiso('citas.programar');
    $mapa = ['confirmar' => 'confirmada', 'llego' => 'en_espera', 'no_asistio' => 'no_asistio', 'cancelar' => 'cancelada'];
    if (!isset($mapa[$accion])) throw new RuntimeException('Acción no válida.');
    if ($accion === 'cancelar' && mb_strlen(trim($motivo)) < 3) throw new RuntimeException('Escribe el motivo de la cancelación.');
    if ($accion === 'llego' && strtotime($c['inicio']) > strtotime('+1 day')) throw new RuntimeException('La cita es otro día.');
    q('UPDATE citas SET estado = ?, motivo_cancelacion = ?' . ($accion === 'llego' ? ', llegada_en = NOW()' : '') . ' WHERE id = ?',
      [$mapa[$accion], $accion === 'cancelar' ? mb_substr(trim($motivo), 0, 255) : $c['motivo_cancelacion'], $id]);
    auditar('cita.estado', 'citas', $id, ['registro' => $c['paciente'], 'cambios' => ['estado' => [ESTADOS_CITA[$c['estado']][0], ESTADOS_CITA[$mapa[$accion]][0]]], 'motivo' => $motivo ?: null]);
    return [null, ['confirmada' => 'Cita confirmada.', 'en_espera' => 'Paciente en sala de espera.', 'no_asistio' => 'Marcada como no asistió.', 'cancelada' => 'Cita cancelada.'][$mapa[$accion]]];
}

// Agenda de consulta (Médico y Enfermería): citas de consulta externa por médico.

function agenda_citas_pagina(string $modulo): void
{
    $u = requiere_login();
    requiere_permiso(['citas', 'citas.programar']);
    if (in_array('18_agendas.sql', scripts_pendientes(), true)) {
        layout_inicio('Agenda', $modulo);
        echo '<div class="alerta alerta--peligro">Para usar la agenda ejecuta primero <b>database/18_agendas.sql</b> en Workbench.</div>';
        layout_fin();
        return;
    }
    $medicos = agenda_medicos();
    $ids_med = array_map('intval', array_column($medicos, 'id'));
    $soy_medico = in_array((int) $u['id'], $ids_med, true);
    $med = $_GET['medico'] ?? ($soy_medico ? (string) $u['id'] : 'todos');
    if ($med !== 'todos' && !in_array((int) $med, $ids_med, true)) $med = 'todos';
    $fecha = agenda_fecha();
    $vista = in_array($_GET['vista'] ?? '', ['dia', 'semana'], true) ? $_GET['vista'] : 'dia';
    $base = url($modulo . '/agenda.php') . '?' . http_build_query(['medico' => $med]);
    $volver = $base . '&' . http_build_query(['fecha' => $fecha, 'vista' => $vista]);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verificar();
        $accion = $_POST['accion'] ?? '';
        try {
            if ($accion === 'nueva') {
                $id = cita_guardar($_POST);
                $c = fila('SELECT inicio FROM citas WHERE id = ?', [$id]);
                avisar('ok', 'Cita agendada para el ' . date('d/m/Y \a \l\a\s H:i', strtotime($c['inicio'])) . '.');
                $volver = $base . '&' . http_build_query(['fecha' => substr($c['inicio'], 0, 10), 'vista' => $vista]);
            } elseif ($accion === 'reprogramar') {
                $c = fila('SELECT * FROM citas WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
                if (!$c) throw new RuntimeException('La cita no existe.');
                if (trim($_POST['paciente'] ?? '') === '') unset($_POST['paciente']);
                cita_guardar($_POST, $c);
                avisar('ok', 'Cita actualizada.');
                $volver = $base . '&' . http_build_query(['fecha' => $_POST['fecha'] ?? $fecha, 'vista' => $vista]);
            } else {
                [$aid, $msg] = cita_estado((int) ($_POST['id'] ?? 0), $accion, $_POST['motivo'] ?? '');
                avisar('ok', $msg);
                if ($aid && puede('medico')) ir(medico_url($aid, 'consulta'));
            }
        } catch (RuntimeException | PDOException $e) {
            avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
        }
        ir($volver);
    }

    if ($vista === 'semana') { $desde = agenda_lunes($fecha); $hasta = date('Y-m-d', strtotime("$desde +6 days")); }
    else { $desde = $hasta = $fecha; }
    $params = [$desde, $hasta];
    $sql = citas_sql() . ' WHERE DATE(ci.inicio) BETWEEN ? AND ?';
    if ($med !== 'todos') { $sql .= ' AND ci.medico_id = ?'; $params[] = (int) $med; }
    $citas = filas($sql . ' ORDER BY ci.inicio', $params);
    $espera = filas(citas_sql() . " WHERE DATE(ci.inicio) = CURDATE() AND ci.estado IN ('en_espera','confirmada','programada')" . ($med !== 'todos' ? ' AND ci.medico_id = ' . (int) $med : '') . " ORDER BY ci.estado = 'en_espera' DESC, ci.llegada_en, ci.inicio");
    $kpi = fila("SELECT COUNT(*) AS total, SUM(estado = 'en_espera') AS espera, SUM(estado = 'atendida') AS atendidas, SUM(estado = 'no_asistio') AS faltas
                   FROM citas WHERE DATE(inicio) = CURDATE() AND estado <> 'cancelada'" . ($med !== 'todos' ? ' AND medico_id = ' . (int) $med : ''));
    $programar = puede('citas.programar');
    $atender = puede('nota.nota_consulta.crear');
    $nombre_med = $med === 'todos' ? 'Todos los médicos' : (array_column($medicos, 'nombre', 'id')[(int) $med] ?? '');

    // Columnas: en "Día" una por médico (los que tienen citas o el elegido); en "Semana" una por día
    if ($vista === 'dia') {
        $cols = [];
        foreach ($medicos as $m) if ($med === 'todos' ? (bool) array_filter($citas, fn($c) => (int) $c['medico_id'] === (int) $m['id']) : (int) $m['id'] === (int) $med) $cols[(string) $m['id']] = $m['nombre'];
        if (!$cols && $med === 'todos') foreach (array_slice($medicos, 0, 4) as $m) $cols[(string) $m['id']] = $m['nombre'];
        $en_col = fn($c, $k) => (string) $c['medico_id'] === (string) $k;
    } else {
        $cols = [];
        for ($i = 0; $i < 7; $i++) { $d = date('Y-m-d', strtotime("$desde +$i days")); $cols[$d] = DIAS[(int) date('w', strtotime($d))] . ' ' . date('j', strtotime($d)); }
        $en_col = fn($c, $k) => str_starts_with($c['inicio'], $k);
    }
    [$hi, $hf] = agenda_rango($citas, 'inicio', 'duracion_min', 8, 20);
    $alto = ($hf - $hi) * AG_PX_HORA;
    $extra_form = '<input type="hidden" name="medico" value="' . e($med) . '">';

    layout_inicio('Agenda', $modulo);
    echo agenda_pestanas($modulo, 'citas');
    ?>
<section class="tarjeta ag-cabeza">
  <div class="separado separado--envuelve">
    <div class="en-linea"><span class="ag-cabeza__icono ag-cabeza__icono--citas"><?= icono('agenda') ?></span><div><h1>Agenda</h1><p class="texto-tenue">Citas de consulta externa<?= $med !== 'todos' ? ' · ' . e($nombre_med) : '' ?>. Toca una cita para confirmarla, registrar la llegada o atenderla.</p></div></div>
    <div class="en-linea">
      <form method="get" class="en-linea"><input type="hidden" name="fecha" value="<?= e($fecha) ?>"><input type="hidden" name="vista" value="<?= e($vista) ?>">
        <select class="entrada entrada--chica" name="medico" aria-label="Médico" onchange="this.form.submit()">
          <option value="todos"<?= $med === 'todos' ? ' selected' : '' ?>>Todos los médicos</option>
          <?php foreach ($medicos as $m): ?><option value="<?= (int) $m['id'] ?>"<?= (string) $m['id'] === $med ? ' selected' : '' ?>><?= e($m['nombre']) ?><?= (int) $m['id'] === (int) $u['id'] ? ' (yo)' : '' ?></option><?php endforeach; ?>
        </select></form>
      <?php if ($programar): ?><button type="button" class="btn btn--primario" data-abrir-ventana="v-cita" data-valores="<?= e(json_encode(['fecha' => $fecha >= date('Y-m-d') ? $fecha : date('Y-m-d'), 'hora' => '', 'medico_id' => $med !== 'todos' ? $med : '', 'duracion_min' => 30])) ?>"><?= icono('mas') ?>Nueva cita</button><?php endif; ?>
    </div>
  </div>
  <div class="ag-cifras">
    <span><?= icono('agenda') ?><b><?= (int) $kpi['total'] ?></b> citas hoy</span>
    <span class="<?= $kpi['espera'] ? 'activo' : '' ?>"><?= icono('reloj') ?><b><?= (int) $kpi['espera'] ?></b> en sala de espera</span>
    <span><?= icono('check') ?><b><?= (int) $kpi['atendidas'] ?></b> atendidas</span>
    <span class="<?= $kpi['faltas'] ? 'peligro' : '' ?>"><?= icono('alerta') ?><b><?= (int) $kpi['faltas'] ?></b> no asistieron</span>
  </div>
  <?= agenda_navegacion($base, $fecha, $vista, ['dia' => 'Día', 'semana' => 'Semana'], $extra_form) ?>
</section>

<div class="ag-con-lado">
  <section class="tarjeta ag-calendario">
    <div class="ag-rejilla" style="--cols:<?= max(1, count($cols)) ?>">
      <div class="ag-rejilla__cabeza"><span></span>
        <?php foreach ($cols as $k => $t): $n = count(array_filter($citas, fn($c) => $en_col($c, $k) && $c['estado'] !== 'cancelada')); ?>
          <b<?= $vista === 'semana' && $k === date('Y-m-d') ? ' class="hoy"' : '' ?>><?= e($t) ?><small><?= $n ?> cita<?= $n === 1 ? '' : 's' ?></small></b>
        <?php endforeach; ?>
      </div>
      <div class="ag-rejilla__cuerpo">
        <?= agenda_eje($hi, $hf) ?>
        <?php foreach ($cols as $k => $t): $dia_col = $vista === 'semana' ? $k : $fecha; $med_col = $vista === 'dia' ? $k : ($med !== 'todos' ? $med : ''); ?>
          <div class="ag-col" style="height:<?= $alto ?>px">
            <?php for ($h = $hi * 2; $h < $hf * 2; $h++): $hh = sprintf('%02d:%02d', intdiv($h, 2), ($h % 2) * 30); ?>
              <?php if ($programar && strtotime("$dia_col $hh") > time() - 900): ?>
                <button type="button" class="ag-hueco ag-hueco--media" style="top:<?= ($h / 2 - $hi) * AG_PX_HORA ?>px" data-abrir-ventana="v-cita" title="Agendar a las <?= $hh ?>"
                  data-valores="<?= e(json_encode(['fecha' => $dia_col, 'hora' => $hh, 'medico_id' => $med_col, 'duracion_min' => 30])) ?>"><span><?= icono('mas') ?></span></button>
              <?php elseif ($h % 2 === 0): ?><span class="ag-linea" style="top:<?= ($h / 2 - $hi) * AG_PX_HORA ?>px"></span><?php endif; ?>
            <?php endfor; ?>
            <?= agenda_ahora($dia_col, $hi, $hf) ?>
            <?php foreach ($citas as $c): if (!$en_col($c, $k)) continue; $alto_c = max(26, (int) round($c['duracion_min'] / 60 * AG_PX_HORA) - 3); ?>
              <button type="button" class="ag-evento ag-evento--cita <?= ESTADOS_CITA[$c['estado']][1] ?><?= $alto_c < 50 ? ' ag-evento--corto' : '' ?>" style="top:<?= agenda_y($c['inicio'], $hi) + 1 ?>px;height:<?= $alto_c ?>px" data-abrir-ventana="v-cita-<?= (int) $c['id'] ?>">
                <span class="ag-evento__hora"><?= e(date('H:i', strtotime($c['inicio']))) ?> · <?= e(ESTADOS_CITA[$c['estado']][0]) ?></span>
                <b><?= e($c['paciente']) ?></b>
                <small><?= $c['tipo'] === 'primera_vez' ? 'Primera vez' : 'Subsecuente' ?><?= $vista === 'semana' && $med === 'todos' ? ' · ' . e($c['medico']) : '' ?><?= $c['motivo'] ? ' · ' . e($c['motivo']) : '' ?></small>
              </button>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if (!$citas): ?><p class="ag-vacio texto-tenue">Sin citas<?= $vista === 'semana' ? ' esta semana' : ' este día' ?>.<?= $programar ? ' Toca un horario para agendar.' : '' ?></p><?php endif; ?>
  </section>

  <aside class="tarjeta ag-espera">
    <h2><?= icono('reloj') ?> Hoy</h2>
    <?php if (!$espera): ?><p class="texto-tenue">No hay pacientes pendientes hoy.</p><?php endif; ?>
    <?php foreach ($espera as $c): ?>
      <button type="button" class="ag-espera__fila <?= ESTADOS_CITA[$c['estado']][1] ?>" data-abrir-ventana="v-cita-<?= (int) $c['id'] ?>">
        <b><?= e(date('H:i', strtotime($c['inicio']))) ?></b>
        <span><strong><?= e($c['paciente']) ?></strong><small><?= e($c['medico']) ?><?= $c['estado'] === 'en_espera' && $c['llegada_en'] ? ' · llegó ' . e(date('H:i', strtotime($c['llegada_en']))) : '' ?></small></span>
        <span class="ag-estado <?= ESTADOS_CITA[$c['estado']][1] ?>"><?= e(ESTADOS_CITA[$c['estado']][0]) ?></span>
      </button>
    <?php endforeach; ?>
  </aside>
</div>

<?php // ---------------------------------------------------------- Detalle de cada cita
$todas = $citas; foreach ($espera as $c) if (!in_array($c['id'], array_column($todas, 'id'), false)) $todas[] = $c;
foreach ($todas as $c): $viva = in_array($c['estado'], ['programada', 'confirmada', 'en_espera'], true); ?>
<dialog class="ventana ag-detalle" id="v-cita-<?= (int) $c['id'] ?>" aria-labelledby="v-cita-<?= (int) $c['id'] ?>-t">
  <div class="ventana__cuerpo">
    <div class="separado">
      <div><span class="ag-estado <?= ESTADOS_CITA[$c['estado']][1] ?>"><?= e(ESTADOS_CITA[$c['estado']][0]) ?></span> <span class="chip"><?= $c['tipo'] === 'primera_vez' ? 'Primera vez' : 'Subsecuente' ?></span>
        <h2 id="v-cita-<?= (int) $c['id'] ?>-t"><?= e(mb_strtoupper($c['paciente'])) ?></h2></div>
      <button type="button" class="btn-icono" data-cerrar aria-label="Cerrar">✕</button>
    </div>
    <div class="ag-detalle__datos">
      <div><small>Cuándo</small><b><?= e(agenda_fecha_larga(substr($c['inicio'], 0, 10))) ?></b><span><?= e(date('H:i', strtotime($c['inicio']))) ?> a <?= e(date('H:i', strtotime($c['termina_en']))) ?> · <?= (int) $c['duracion_min'] ?> min</span></div>
      <div><small>Médico</small><b><?= e($c['medico']) ?></b><span><?= e($c['especialidad'] ?: '') ?></span></div>
      <div><small>Paciente</small><span><?= $c['expediente'] ? 'Exp. ' . e($c['expediente']) . ($c['edad'] !== null ? ' · ' . (int) $c['edad'] . ' años' : '') : '<b>Sin expediente</b> (primera vez)' ?><?= $c['tel'] ? '<br>Tel. ' . e($c['tel']) : '' ?></span></div>
      <div><small>Motivo</small><span><?= e($c['motivo'] ?: '—') ?><?= $c['notas'] ? '<br><i>' . e($c['notas']) . '</i>' : '' ?></span></div>
    </div>
    <?php if ($c['alergias']): ?><div class="alerta alerta--peligro">Alergias: <?= e($c['alergias']) ?></div><?php endif; ?>
    <?php if ($c['estado'] === 'cancelada'): ?><div class="alerta alerta--aviso">Cancelada: <?= e($c['motivo_cancelacion']) ?></div><?php endif; ?>
    <?php if (!$c['paciente_id'] && $viva): ?><p class="texto-tenue">Para atenderlo, primero regístralo en Administrativo › Pacientes y luego en "Editar" elige su expediente.</p><?php endif; ?>
    <div class="en-linea en-linea--envuelve">
      <?php if ($viva && $atender && $c['paciente_id']): ?>
        <form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="atender"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn--primario btn--chico"><?= icono('estetoscopio') ?>Atender</button></form>
      <?php endif; ?>
      <?php if ($c['atencion_id'] && puede('medico')): ?><a class="btn btn--chico" href="<?= e(medico_url((int) $c['atencion_id'], 'consulta')) ?>"><?= icono('nota') ?>Nota de consulta</a><?php endif; ?>
      <?php if ($viva && $programar): ?>
        <?php if ($c['estado'] === 'programada'): ?><form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="confirmar"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn--chico"><?= icono('check') ?>Confirmar</button></form><?php endif; ?>
        <?php if ($c['estado'] !== 'en_espera' && substr($c['inicio'], 0, 10) <= date('Y-m-d')): ?><form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="llego"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn--chico"><?= icono('usuario') ?>Llegó</button></form><?php endif; ?>
        <?php if ($c['estado'] !== 'en_espera'): ?>
          <button type="button" class="btn btn--chico" data-abrir-ventana="v-cita-editar" data-valores="<?= e(json_encode(['id' => $c['id'], '_titulo' => $c['paciente'], 'paciente' => '', 'medico_id' => $c['medico_id'], 'fecha' => substr($c['inicio'], 0, 10), 'hora' => date('H:i', strtotime($c['inicio'])),
            'duracion_min' => $c['duracion_min'], 'tipo' => $c['tipo'], 'telefono' => $c['telefono'], 'motivo' => $c['motivo'], 'notas' => $c['notas'], '_sin_exp' => !$c['paciente_id']], JSON_UNESCAPED_UNICODE)) ?>"><?= icono('lapiz') ?>Editar / reprogramar</button>
        <?php endif; ?>
        <?php if (strtotime($c['inicio']) < time()): ?><form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="no_asistio"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn--chico btn--suave">No asistió</button></form><?php endif; ?>
      <?php endif; ?>
    </div>
    <?php if ($viva && $programar): ?>
      <form method="post" class="en-linea ag-cancelar"><?= csrf_campo() ?><input type="hidden" name="accion" value="cancelar"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <input class="entrada entrada--chica" name="motivo" required minlength="3" maxlength="255" placeholder="Motivo de cancelación" aria-label="Motivo de cancelación"><button class="btn btn--chico btn--peligro">Cancelar cita</button></form>
    <?php endif; ?>
  </div>
</dialog>
<?php endforeach; ?>

<?php if ($programar):
  $campos = function (bool $nueva) use ($medicos) { ?>
    <label class="campo"><span class="campo__etiqueta">Paciente <?= $nueva ? '<span class="req">*</span>' : '' ?></span>
      <input class="entrada" name="paciente" list="ag-pacientes" autocomplete="off" data-buscar-paciente="<?= e(url('agenda/pacientes')) ?>"<?= $nueva ? ' required' : '' ?> placeholder="<?= $nueva ? 'Busca por nombre, expediente o teléfono; si es de primera vez escribe su nombre completo' : 'Déjalo vacío para no cambiarlo' ?>"></label>
    <?php if (!$nueva): ?><p class="texto-tenue" data-si="_sin_exp">Paciente de primera vez: búscalo aquí cuando ya tenga expediente.</p><?php endif; ?>
    <div class="md-dos">
      <label class="campo"><span class="campo__etiqueta">Médico <span class="req">*</span></span><select class="entrada" name="medico_id" required><option value="">Elige…</option><?php foreach ($medicos as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['nombre']) ?><?= $m['especialidad'] ? ' · ' . e($m['especialidad']) : '' ?></option><?php endforeach; ?></select></label>
      <label class="campo"><span class="campo__etiqueta">Teléfono</span><input class="entrada" name="telefono" maxlength="20" inputmode="tel"></label>
    </div>
    <div class="ag-tres">
      <label class="campo"><span class="campo__etiqueta">Fecha <span class="req">*</span></span><input class="entrada" type="date" name="fecha" required></label>
      <label class="campo"><span class="campo__etiqueta">Hora <span class="req">*</span></span><input class="entrada" type="time" name="hora" required step="300"></label>
      <label class="campo"><span class="campo__etiqueta">Duración</span><select class="entrada" name="duracion_min"><?php foreach (DURACIONES_CITA as $d): ?><option value="<?= $d ?>"<?= $d === 30 ? ' selected' : '' ?>><?= $d ?> min</option><?php endforeach; ?></select></label>
    </div>
    <div class="md-dos">
      <label class="campo"><span class="campo__etiqueta">Tipo</span><select class="entrada" name="tipo"><option value="subsecuente">Subsecuente</option><option value="primera_vez">Primera vez</option></select></label>
      <label class="campo"><span class="campo__etiqueta">Motivo</span><input class="entrada" name="motivo" maxlength="255" placeholder="Control, revisión de estudios…"></label>
    </div>
    <label class="campo"><span class="campo__etiqueta">Notas</span><input class="entrada" name="notas" maxlength="255" placeholder="Traer estudios, ayuno…"></label>
  <?php }; ?>
<datalist id="ag-pacientes"></datalist>
<dialog class="ventana ag-ventana" id="v-cita" aria-labelledby="v-cita-t">
  <form method="post" class="ventana__cuerpo"><?= csrf_campo() ?><input type="hidden" name="accion" value="nueva">
    <h2 id="v-cita-t">Nueva cita</h2>
    <?php $campos(true); ?>
    <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Cancelar</button><button class="btn btn--primario"><?= icono('agenda') ?>Agendar</button></div>
  </form>
</dialog>
<dialog class="ventana ag-ventana" id="v-cita-editar" aria-labelledby="v-cita-editar-t">
  <form method="post" class="ventana__cuerpo"><?= csrf_campo() ?><input type="hidden" name="accion" value="reprogramar"><input type="hidden" name="id">
    <div><h2 id="v-cita-editar-t">Editar / reprogramar cita</h2><p class="texto-tenue" data-mostrar="_titulo"></p></div>
    <?php $campos(false); ?>
    <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Cancelar</button><button class="btn btn--primario"><?= icono('check') ?>Guardar</button></div>
  </form>
</dialog>
<?php endif;
    layout_fin();
}

// Agenda quirúrgica (Médico y Enfermería): calendario de quirófano por sala.

function agenda_quirurgica_pagina(string $modulo): void
{
    $u = requiere_login();
    requiere_permiso(['agenda', 'agenda.programar']);
    if (in_array('18_agendas.sql', scripts_pendientes(), true)) {
        layout_inicio('Agenda quirúrgica', $modulo);
        echo '<div class="alerta alerta--peligro">Para usar la agenda ejecuta primero <b>database/18_agendas.sql</b> en Workbench.</div>';
        layout_fin();
        return;
    }
    $base = url($modulo . '/quirofano.php');
    $fecha = agenda_fecha();
    $vista = in_array($_GET['vista'] ?? '', ['dia', 'semana', 'lista'], true) ? $_GET['vista'] : 'dia';
    $volver = $base . '?' . http_build_query(['fecha' => $fecha, 'vista' => $vista]);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verificar();
        $accion = $_POST['accion'] ?? '';
        try {
            if ($accion === 'programar') {
                $id = cirugia_guardar((int) ($_POST['atencion_id'] ?? 0), $_POST);
                $c = fila('SELECT programada_en FROM cirugias WHERE id = ?', [$id]);
                avisar('ok', 'Cirugía programada para el ' . date('d/m/Y \a \l\a\s H:i', strtotime($c['programada_en'])) . '. Falta la nota preoperatoria del médico.');
                $volver = $base . '?' . http_build_query(['fecha' => date('Y-m-d', strtotime($c['programada_en'])), 'vista' => $vista]);
            } elseif ($accion === 'reprogramar') {
                $c = fila('SELECT * FROM cirugias WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
                if (!$c) throw new RuntimeException('La cirugía no existe.');
                cirugia_guardar((int) $c['atencion_id'], $_POST, $c);
                avisar('ok', 'Cirugía reprogramada.');
                $volver = $base . '?' . http_build_query(['fecha' => date('Y-m-d', strtotime(str_replace('T', ' ', $_POST['programada_en']))), 'vista' => $vista]);
            } elseif ($accion === 'estado') {
                avisar('ok', cirugia_estado((int) ($_POST['id'] ?? 0), $_POST['estado'] ?? '', $_POST['motivo'] ?? ''));
            }
        } catch (RuntimeException | PDOException $e) {
            avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
        }
        ir($volver);
    }

    // Rango de fechas de la vista
    if ($vista === 'semana') { $desde = agenda_lunes($fecha); $hasta = date('Y-m-d', strtotime("$desde +6 days")); }
    elseif ($vista === 'lista') { $desde = $fecha; $hasta = date('Y-m-d', strtotime("$fecha +30 days")); }
    else { $desde = $hasta = $fecha; }
    $cirugias = filas(cirugias_sql() . ' WHERE DATE(c.programada_en) BETWEEN ? AND ?' . ($vista === 'lista' ? " AND c.estado <> 'cancelada'" : '') . ' ORDER BY c.programada_en, sl.numero', [$desde, $hasta]);
    $verif = cirugias_verificacion($cirugias);
    $salas = agenda_salas();
    foreach ($cirugias as $c) if ($c['sala'] && !in_array($c['sala'], $salas, true)) $salas[] = $c['sala'];
    $hay_sin_sala = (bool) array_filter($cirugias, fn($c) => !$c['sala']);

    $programar = puede('agenda.programar');
    $control = puede('agenda.estado');
    $kpi = fila("SELECT SUM(DATE(programada_en) = CURDATE() AND estado <> 'cancelada') AS hoy, SUM(estado = 'en_curso') AS sala,
                        SUM(DATE(programada_en) >= CURDATE() AND estado = 'programada' AND prioridad = 'urgencia') AS urgencias,
                        SUM(DATE(programada_en) = CURDATE() AND estado = 'realizada') AS realizadas FROM cirugias");
    $pacientes = $programar ? filas("SELECT at.id, CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')) AS nombre, p.expediente, cm.numero AS cama, at.tipo
                                       FROM atenciones at JOIN pacientes p ON p.id = at.paciente_id LEFT JOIN camas cm ON cm.atencion_id = at.id
                                      WHERE at.estado = 'activa' AND at.tipo <> 'externo' ORDER BY cm.numero IS NULL, cm.numero, p.nombre") : [];
    $medicos = $programar ? agenda_medicos() : [];
    $url_paciente = fn(int $a) => $modulo === 'medico' ? medico_url($a, 'quirurgicas', 'programacion') : enfermeria_url($a, 'camas', 'quirofano');

    layout_inicio('Agenda quirúrgica', $modulo);
    echo agenda_pestanas($modulo, 'quirofano');
    ?>
<section class="tarjeta ag-cabeza">
  <div class="separado separado--envuelve">
    <div class="en-linea"><span class="ag-cabeza__icono"><?= icono('bisturi') ?></span><div><h1>Agenda quirúrgica</h1><p class="texto-tenue">Quirófano por sala. Toca una cirugía para ver su lista de verificación<?= $control ? ' y registrar la entrada a sala' : '' ?>.</p></div></div>
    <?php if ($programar): ?><button type="button" class="btn btn--primario" data-abrir-ventana="v-programar" data-valores="<?= e(json_encode(['programada_en' => $fecha . 'T' . ($fecha === date('Y-m-d') ? date('H', strtotime('+1 hour')) : '08') . ':00', 'duracion_min' => 60, 'sala' => $salas[0] ?? ''])) ?>"><?= icono('mas') ?>Programar cirugía</button><?php endif; ?>
  </div>
  <div class="ag-cifras">
    <span><?= icono('agenda') ?><b><?= (int) $kpi['hoy'] ?></b> hoy</span>
    <span class="<?= $kpi['sala'] ? 'activo' : '' ?>"><?= icono('bisturi') ?><b><?= (int) $kpi['sala'] ?></b> en sala ahora</span>
    <span class="<?= $kpi['urgencias'] ? 'peligro' : '' ?>"><?= icono('alerta') ?><b><?= (int) $kpi['urgencias'] ?></b> urgencias pendientes</span>
    <span><?= icono('check') ?><b><?= (int) $kpi['realizadas'] ?></b> realizadas hoy</span>
  </div>
  <?= agenda_navegacion($base, $fecha, $vista, ['dia' => 'Día', 'semana' => 'Semana', 'lista' => 'Lista']) ?>
</section>

<?php if ($vista === 'dia'):
    $cols = $salas; if ($hay_sin_sala || !$cols) $cols[] = '';
    [$hi, $hf] = agenda_rango($cirugias, 'programada_en', 'duracion_min', 7, 21);
    $alto = ($hf - $hi) * AG_PX_HORA; ?>
  <section class="tarjeta ag-calendario">
    <div class="ag-rejilla" style="--cols:<?= count($cols) ?>">
      <div class="ag-rejilla__cabeza"><span></span><?php foreach ($cols as $sl): $n = count(array_filter($cirugias, fn($c) => (string) $c['sala'] === $sl && $c['estado'] !== 'cancelada')); ?><b><?= e($sl !== '' ? 'Sala ' . $sl : 'Sin sala') ?><small><?= $n ?> cirugía<?= $n === 1 ? '' : 's' ?></small></b><?php endforeach; ?></div>
      <div class="ag-rejilla__cuerpo">
        <?= agenda_eje($hi, $hf) ?>
        <?php foreach ($cols as $sl): ?>
          <div class="ag-col" style="height:<?= $alto ?>px">
            <?php for ($h = $hi; $h < $hf; $h++): ?>
              <?php if ($programar && strtotime("$fecha $h:59") > time()): ?>
                <button type="button" class="ag-hueco" style="top:<?= ($h - $hi) * AG_PX_HORA ?>px" data-abrir-ventana="v-programar" title="Programar a las <?= sprintf('%02d', $h) ?>:00<?= $sl !== '' ? ' en sala ' . e($sl) : '' ?>"
                  data-valores="<?= e(json_encode(['programada_en' => sprintf('%sT%02d:00', $fecha, $h), 'sala' => $sl, 'duracion_min' => 60])) ?>"><span><?= icono('mas') ?></span></button>
              <?php else: ?><span class="ag-linea" style="top:<?= ($h - $hi) * AG_PX_HORA ?>px"></span><?php endif; ?>
            <?php endfor; ?>
            <?= agenda_ahora($fecha, $hi, $hf) ?>
            <?php foreach ($cirugias as $c): if ((string) $c['sala'] !== $sl) continue;
              $alto_c = max(30, (int) round(((int) $c['duracion_min']) / 60 * AG_PX_HORA) - 3);
              $puntos = cirugia_puntos($c, $verif[(int) $c['atencion_id']] ?? []);
              $faltan = count(array_filter($puntos, fn($x) => $x[1] !== 'ok')); ?>
              <button type="button" class="ag-evento <?= ESTADOS_CIRUGIA[$c['estado']][1] ?><?= $c['prioridad'] === 'urgencia' ? ' ag-evento--urgente' : '' ?><?= $alto_c < 56 ? ' ag-evento--corto' : '' ?>"
                style="top:<?= agenda_y($c['programada_en'], $hi) + 1 ?>px;height:<?= $alto_c ?>px" data-abrir-ventana="v-cir-<?= (int) $c['id'] ?>">
                <span class="ag-evento__hora"><?= e(date('H:i', strtotime($c['programada_en']))) ?>–<?= e(date('H:i', strtotime($c['termina_en']))) ?><?= $c['prioridad'] === 'urgencia' ? ' · URGENCIA' : '' ?></span>
                <b><?= e($c['procedimiento']) ?></b>
                <small><?= e($c['paciente']) ?><?= $c['cama'] ? ' · ' . e($c['cama']) : '' ?></small>
                <small><?= e($c['cirujano'] ?: 'Sin cirujano') ?></small>
                <?php if ($c['estado'] === 'programada' && $faltan): ?><i class="ag-evento__falta" title="Pendientes de la lista de verificación"><?= $faltan ?></i><?php endif; ?>
              </button>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if (!$cirugias): ?><p class="ag-vacio texto-tenue">No hay cirugías este día.<?= $programar ? ' Toca un horario libre para programar.' : '' ?></p><?php endif; ?>
  </section>

<?php elseif ($vista === 'semana'): ?>
  <section class="tarjeta ag-semana">
    <?php for ($i = 0; $i < 7; $i++): $d = date('Y-m-d', strtotime("$desde +$i days")); $del_dia = array_filter($cirugias, fn($c) => str_starts_with($c['programada_en'], $d)); ?>
      <div class="ag-semana__dia<?= $d === date('Y-m-d') ? ' hoy' : '' ?>">
        <a class="ag-semana__titulo" href="<?= e($base . '?' . http_build_query(['fecha' => $d, 'vista' => 'dia'])) ?>"><small><?= e(DIAS[(int) date('w', strtotime($d))]) ?></small><b><?= date('j', strtotime($d)) ?></b><span class="chip"><?= count(array_filter($del_dia, fn($c) => $c['estado'] !== 'cancelada')) ?></span></a>
        <?php foreach ($del_dia as $c): ?>
          <button type="button" class="ag-mini <?= ESTADOS_CIRUGIA[$c['estado']][1] ?><?= $c['prioridad'] === 'urgencia' ? ' ag-evento--urgente' : '' ?>" data-abrir-ventana="v-cir-<?= (int) $c['id'] ?>">
            <span><?= e(date('H:i', strtotime($c['programada_en']))) ?><?= $c['sala'] ? ' · ' . e($c['sala']) : '' ?></span><b><?= e($c['procedimiento']) ?></b><small><?= e($c['paciente']) ?></small>
          </button>
        <?php endforeach; ?>
        <?php if (!$del_dia): ?><p class="texto-tenue ag-semana__vacio">Libre</p><?php endif; ?>
      </div>
    <?php endfor; ?>
  </section>

<?php else: ?>
  <section class="tarjeta pila">
    <?php if (!$cirugias): ?><p class="vacio">No hay cirugías en los próximos 30 días.</p><?php endif; ?>
    <?php $dia = null; foreach ($cirugias as $c): $d = substr($c['programada_en'], 0, 10);
      if ($d !== $dia): $dia = $d; ?><h3 class="ag-lista__dia"><?= e(agenda_fecha_larga($d)) ?></h3><?php endif;
      $puntos = cirugia_puntos($c, $verif[(int) $c['atencion_id']] ?? []); ?>
      <button type="button" class="ag-lista__fila <?= ESTADOS_CIRUGIA[$c['estado']][1] ?>" data-abrir-ventana="v-cir-<?= (int) $c['id'] ?>">
        <b class="ag-lista__hora"><?= e(date('H:i', strtotime($c['programada_en']))) ?><small><?= (int) $c['duracion_min'] ?> min</small></b>
        <span><strong><?= e($c['procedimiento']) ?></strong><small><?= e($c['paciente']) ?> · Exp. <?= e($c['expediente']) ?><?= $c['cama'] ? ' · Cama ' . e($c['cama']) : '' ?> · <?= e($c['cirujano'] ?: 'Sin cirujano') ?></small></span>
        <span class="ag-puntos"><?php foreach ($puntos as [$t, $st]): ?><i class="ag-punto ag-punto--<?= $st ?>" title="<?= e($t) ?>"></i><?php endforeach; ?></span>
        <span class="chip"><?= e($c['sala'] ? 'Sala ' . $c['sala'] : 'Sin sala') ?></span>
        <span class="ag-estado <?= ESTADOS_CIRUGIA[$c['estado']][1] ?>"><?= e(ESTADOS_CIRUGIA[$c['estado']][0]) ?></span>
      </button>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<?php // ----------------------------------------------------------- Detalle de cada cirugía
foreach ($cirugias as $c): $puntos = cirugia_puntos($c, $verif[(int) $c['atencion_id']] ?? []); $vivo = in_array($c['estado'], ['programada', 'en_curso'], true); ?>
<dialog class="ventana ag-detalle" id="v-cir-<?= (int) $c['id'] ?>" aria-labelledby="v-cir-<?= (int) $c['id'] ?>-t">
  <div class="ventana__cuerpo">
    <div class="separado">
      <div><span class="ag-estado <?= ESTADOS_CIRUGIA[$c['estado']][1] ?>"><?= e(ESTADOS_CIRUGIA[$c['estado']][0]) ?></span><?= $c['prioridad'] === 'urgencia' ? ' <span class="chip chip--peligro">Urgencia</span>' : '' ?>
        <h2 id="v-cir-<?= (int) $c['id'] ?>-t"><?= e($c['procedimiento']) ?></h2><?php if (!empty($c['procedimiento_cve'])): ?><small class="texto-tenue">CIE-9-MC <?= e($c['procedimiento_cve']) ?></small><?php endif; ?></div>
      <button type="button" class="btn-icono" data-cerrar aria-label="Cerrar">✕</button>
    </div>
    <div class="ag-detalle__datos">
      <div><small>Paciente</small><b><?= e(mb_strtoupper($c['paciente'])) ?></b><span>Exp. <?= e($c['expediente']) ?> · <?= $c['edad'] !== null ? (int) $c['edad'] . ' años · ' : '' ?><?= e(sexo_texto($c['sexo'])) ?><?= $c['cama'] ? ' · Cama ' . e($c['cama']) : '' ?></span></div>
      <div><small>Horario</small><b><?= e(agenda_fecha_larga(substr($c['programada_en'], 0, 10))) ?></b><span><?= e(date('H:i', strtotime($c['programada_en']))) ?> a <?= e(date('H:i', strtotime($c['termina_en']))) ?> · <?= (int) $c['duracion_min'] ?> min · <?= e($c['sala'] ? 'Sala ' . $c['sala'] : 'Sin sala') ?></span></div>
      <div><small>Diagnóstico preoperatorio</small><b><?= e($c['diagnostico'] ?: '—') ?></b></div>
      <div><small>Equipo</small><span>Cirujano: <b><?= e($c['cirujano'] ?: '—') ?></b><br>Anestesiólogo: <b><?= e($c['anestesiologo'] ?: '—') ?></b><?= $c['ayudante'] ? '<br>Ayudante: ' . e($c['ayudante']) : '' ?></span></div>
      <div><small>Anestesia propuesta</small><b><?= e($c['tipo_anestesia'] ?: '—') ?></b></div>
      <?php if ($c['iniciada_en']): ?><div><small>Tiempos reales</small><span>Entró a sala <?= e(date('H:i', strtotime($c['iniciada_en']))) ?><?= $c['terminada_en'] ? ' · terminó ' . e(date('H:i', strtotime($c['terminada_en']))) : '' ?></span></div><?php endif; ?>
    </div>
    <?php if ($c['alergias']): ?><div class="alerta alerta--peligro">Alergias: <?= e($c['alergias']) ?></div><?php endif; ?>
    <?php if ($c['observaciones']): ?><p class="texto-suave"><b>Observaciones:</b> <?= e($c['observaciones']) ?></p><?php endif; ?>
    <?php if ($c['estado'] === 'cancelada'): ?><div class="alerta alerta--aviso">Cancelada: <?= e($c['motivo_cancelacion']) ?></div><?php endif; ?>
    <div class="ag-verificacion">
      <b>Lista de verificación</b>
      <?php foreach ($puntos as [$t, $st]): ?>
        <span class="ag-verificacion__item ag-punto--<?= $st ?>"><i class="ag-punto ag-punto--<?= $st ?>"></i><?= e($t) ?><small><?= ['ok' => 'Lista', 'pendiente' => 'En borrador / en proceso', 'falta' => 'Falta'][$st] ?></small></span>
      <?php endforeach; ?>
    </div>
    <div class="en-linea en-linea--envuelve">
      <?php if ($c['atencion_estado'] === 'activa' && puede($modulo)): ?><a class="btn btn--chico" href="<?= e($url_paciente((int) $c['atencion_id'])) ?>"><?= icono($modulo === 'medico' ? 'estetoscopio' : 'corazon') ?>Entrar al paciente</a><?php endif; ?>
      <?php if ($control && $c['estado'] === 'programada' && $c['atencion_estado'] === 'activa'): ?>
        <form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="estado" value="en_curso">
          <button class="btn btn--primario btn--chico"<?= count(array_filter($puntos, fn($x) => $x[1] !== 'ok')) ? ' onclick="return confirm(\'La lista de verificación tiene pendientes. ¿Registrar de todos modos la entrada a sala?\')"' : '' ?>><?= icono('enviar') ?>Paciente entra a sala</button></form>
      <?php endif; ?>
      <?php if ($control && $c['estado'] === 'en_curso'): ?>
        <form method="post"><?= csrf_campo() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="estado" value="realizada">
          <button class="btn btn--primario btn--chico"><?= icono('check') ?>Terminar cirugía (pasa a recuperación)</button></form>
      <?php endif; ?>
      <?php if ($programar && $c['estado'] === 'programada'): ?>
        <button type="button" class="btn btn--chico" data-abrir-ventana="v-reprogramar" data-valores="<?= e(json_encode(['id' => $c['id'], '_titulo' => $c['procedimiento'] . ' · ' . $c['paciente'], 'procedimiento' => (!empty($c['procedimiento_cve']) ? $c['procedimiento_cve'] . ' · ' : '') . $c['procedimiento'], 'diagnostico' => $c['diagnostico'],
          'programada_en' => date('Y-m-d\TH:i', strtotime($c['programada_en'])), 'duracion_min' => $c['duracion_min'], 'sala' => $c['sala'], 'prioridad' => $c['prioridad'], 'cirujano_id' => $c['cirujano_id'], 'anestesiologo_id' => $c['anestesiologo_id'],
          'tipo_anestesia' => $c['tipo_anestesia'], 'ayudante' => $c['ayudante'], 'observaciones' => $c['observaciones']], JSON_UNESCAPED_UNICODE)) ?>"><?= icono('lapiz') ?>Reprogramar</button>
      <?php endif; ?>
    </div>
    <?php if ($programar && $vivo && $c['estado'] === 'programada'): ?>
      <form method="post" class="en-linea ag-cancelar"><?= csrf_campo() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="estado" value="cancelada">
        <input class="entrada entrada--chica" name="motivo" required minlength="3" maxlength="255" placeholder="Motivo de cancelación" aria-label="Motivo de cancelación">
        <button class="btn btn--chico btn--peligro">Cancelar cirugía</button></form>
    <?php endif; ?>
  </div>
</dialog>
<?php endforeach; ?>

<?php if ($programar):
  $campos = function (bool $nueva) use ($pacientes, $medicos, $salas, $u) { ?>
    <?php if ($nueva): ?>
      <label class="campo"><span class="campo__etiqueta">Paciente (atención activa) <span class="req">*</span></span>
        <select class="entrada" name="atencion_id" required><option value="">Elige al paciente…</option>
          <?php foreach ($pacientes as $pa): ?><option value="<?= (int) $pa['id'] ?>"><?= e(($pa['cama'] ? $pa['cama'] . ' · ' : '') . $pa['nombre'] . ' · Exp. ' . $pa['expediente']) ?></option><?php endforeach; ?>
        </select></label>
    <?php endif; ?>
    <label class="campo"><span class="campo__etiqueta">Procedimiento <span class="req">*</span></span><input class="entrada" name="procedimiento" required maxlength="200" list="lista-procedimientos" autocomplete="off" data-buscar-catalogo="<?= e(url('catalogos/buscar?c=procedimientos')) ?>" placeholder="Busca en CIE-9-MC: apendicectomía, 4701…"></label>
    <?php if ($nueva): ?><datalist id="lista-procedimientos"></datalist><?php endif; ?><span class="campo__ayuda texto-tenue" style="margin-top:-8px">Elige del catálogo CIE-9-MC para guardar la clave oficial; también puedes escribirlo libre.</span>
    <label class="campo"><span class="campo__etiqueta">Diagnóstico preoperatorio <span class="req">*</span></span><input class="entrada" name="diagnostico" required maxlength="255"></label>
    <div class="md-dos">
      <label class="campo"><span class="campo__etiqueta">Fecha y hora <span class="req">*</span></span><input class="entrada" type="datetime-local" name="programada_en" required step="900"></label>
      <label class="campo"><span class="campo__etiqueta">Duración (min)</span><input class="entrada" type="number" name="duracion_min" min="15" max="1440" step="15" value="60"></label>
    </div>
    <div class="md-dos">
      <label class="campo"><span class="campo__etiqueta">Sala</span><select class="entrada" name="sala"><option value="">Sin sala</option><?php foreach ($salas as $sl): ?><option value="<?= e($sl) ?>"><?= e($sl) ?></option><?php endforeach; ?></select></label>
      <label class="campo"><span class="campo__etiqueta">Prioridad</span><select class="entrada" name="prioridad"><option value="electiva">Electiva</option><option value="urgencia">Urgencia</option></select></label>
    </div>
    <div class="md-dos">
      <label class="campo"><span class="campo__etiqueta">Cirujano</span><select class="entrada" name="cirujano_id"><option value="">—</option><?php foreach ($medicos as $m): ?><option value="<?= (int) $m['id'] ?>"<?= $nueva && (int) $m['id'] === (int) $u['id'] ? ' selected' : '' ?>><?= e($m['nombre']) ?></option><?php endforeach; ?></select></label>
      <label class="campo"><span class="campo__etiqueta">Anestesiólogo</span><select class="entrada" name="anestesiologo_id"><option value="">—</option><?php foreach ($medicos as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['nombre']) ?></option><?php endforeach; ?></select></label>
    </div>
    <div class="md-dos">
      <label class="campo"><span class="campo__etiqueta">Anestesia propuesta</span><select class="entrada" name="tipo_anestesia"><option value="">—</option><?php foreach (anestesias() as $t): ?><option><?= e($t) ?></option><?php endforeach; ?></select></label>
      <label class="campo"><span class="campo__etiqueta">Ayudante</span><input class="entrada" name="ayudante" maxlength="120"></label>
    </div>
    <label class="en-linea"><input type="checkbox" name="requiere_sangre" value="1"> Requiere reserva de sangre</label>
    <label class="campo"><span class="campo__etiqueta">Observaciones</span><input class="entrada" name="observaciones" maxlength="255" placeholder="Material especial, posición, ayuno…"></label>
  <?php }; ?>
<dialog class="ventana ag-ventana" id="v-programar" aria-labelledby="v-programar-t">
  <form method="post" class="ventana__cuerpo"><?= csrf_campo() ?><input type="hidden" name="accion" value="programar">
    <h2 id="v-programar-t">Programar cirugía</h2>
    <?php $campos(true); ?>
    <p class="texto-tenue">Se revisa que la sala, el cirujano, el anestesiólogo y el paciente estén libres a esa hora.</p>
    <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Cancelar</button><button class="btn btn--primario"><?= icono('agenda') ?>Programar</button></div>
  </form>
</dialog>
<dialog class="ventana ag-ventana" id="v-reprogramar" aria-labelledby="v-reprogramar-t">
  <form method="post" class="ventana__cuerpo"><?= csrf_campo() ?><input type="hidden" name="accion" value="reprogramar"><input type="hidden" name="id">
    <div><h2 id="v-reprogramar-t">Reprogramar cirugía</h2><p class="texto-tenue" data-mostrar="_titulo"></p></div>
    <?php $campos(false); ?>
    <label class="campo"><span class="campo__etiqueta">Motivo del cambio</span><input class="entrada" name="motivo" maxlength="255"></label>
    <div class="en-linea en-linea--derecha"><button type="button" class="btn" data-cerrar>Cancelar</button><button class="btn btn--primario"><?= icono('check') ?>Guardar cambios</button></div>
  </form>
</dialog>
<?php endif;
    layout_fin();
}
