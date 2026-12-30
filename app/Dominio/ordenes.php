<?php
/*
 * Indicaciones médicas sobre dat_ordenes_med (hoja de indicaciones de SIMA).
 * Cada renglón es una hoja completa: dieta, cuidados, medicamentos, soluciones y estudios.
 * La vigente es la más reciente de la atención; el médico hace una nueva partiendo de la anterior.
 * Enfermería la marca como vista (visto = 'SI') y registra lo que aplica en medica_enf.
 */

/** Cuidados de enfermería de la hoja: [columna sí/no, columna detalle, texto] (mismos textos que SIMA). */
const ORDEN_CUIDADOS = [
    ['signos', 'detsignos', 'Signos vitales por turno'],
    ['monitoreo', 'detmonitoreo', 'Monitoreo constante'],
    ['diuresis', 'detdiuresis', 'Diuresis por turno'],
    ['dex', 'detdex', 'Dextrostix por turno'],
    ['semif', 'detsemif', 'Posición semifowler'],
    ['vigilar', 'detvigilar', 'Vigilar datos neurológicos'],
    ['oxigeno', 'detoxigeno', 'Oxígeno'],
    ['nebulizacion', 'detnebu', 'Nebulizaciones'],
    ['bar', 'detbar', 'Barandales en alto'],
    ['baño', 'detbaño', 'Baño diario y deambulación asistida'],
    ['foley', 'detfoley', 'Cuidados de sonda Foley'],
    ['ej', 'detej', 'Ejercicios respiratorios'],
    ['datsan', 'detsan', 'Vigilar datos de sangrado'],
    ['cur', 'curt', 'Curva térmica / control por medios físicos'],
    ['conl', 'conlt', 'Control de líquidos / cuantificar uresis'],
    ['gca', 'gcat', 'Glucemia capilar (avisar si > 180 mg/dl)'],
    ['son', 'sont', 'Sonda nasogástrica a derivación'],
];

/** Textos libres de la hoja: columna => [título, ayuda]. */
const ORDEN_TEXTOS = [
    'med_med'     => ['Medicamentos', 'Uno por renglón: medicamento, dosis, vía y periodicidad (NOM-004 6.2.6).'],
    'soluciones'  => ['Soluciones', 'Solución, volumen, cargas y velocidad.'],
    'detalle_lab' => ['Estudios de laboratorio', ''],
    'det_imagen'  => ['Estudios de imagenología', ''],
    'det_pato'    => ['Estudios de patología', ''],
    'det_sang'    => ['Transfusión sanguínea', 'Componente, unidades y velocidad.'],
    'cuid_gen'    => ['Inhaloterapia', ''],
    'fisio'       => ['Fisioterapia', ''],
    'reha'        => ['Rehabilitación', ''],
    'dialisis'    => ['Diálisis', ''],
    'observ_be'   => ['Otros cuidados e indicaciones', ''],
];

/** Hojas de indicaciones de la atención, la más reciente primero. */
function ordenes_de(int $a, int $limite = 60): array
{
    return filas("SELECT o.*, TIMESTAMP(o.fecha_ord, IFNULL(o.hora_ord, '00:00:00')) AS momento,
                         IFNULL(TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)), o.medico) AS autor, m.cedula
                    FROM dat_ordenes_med o LEFT JOIN " . SQL_USUARIOS . " m ON m.id = o.id_usua
                   WHERE o.id_atencion = ? ORDER BY o.fecha_ord DESC, o.hora_ord DESC, o.id_ord_med DESC LIMIT $limite", [$a]);
}

/** Medicamentos de la hoja, un renglón cada uno. */
function orden_medicamentos(?array $o): array
{
    if (!$o) return [];
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $o['med_med']))));
}

/** Guarda una hoja nueva. $verbal = ['medico' => nombre, 'testigo' => nombre] cuando la registra enfermería. Regresa su id. */
function orden_guardar(array $p, array $post, int $usuario_id, ?array $verbal = null): int
{
    $f = [
        'id_atencion' => (int) $p['atencion_id'], 'id_usua' => $usuario_id, 'fecha_ord' => date('Y-m-d'), 'hora_ord' => date('H:i:s'),
        'dieta' => mb_substr(trim($post['dieta'] ?? ''), 0, 1200), 'det_dieta' => mb_substr(trim($post['det_dieta'] ?? ''), 0, 1200),
        'visto' => 'NO', 'tipo' => mb_substr(mb_strtoupper(mb_substr((string) ($p['area'] ?? 'HOSP'), 0, 4)), 0, 10),
        'medico' => mb_substr($verbal['medico'] ?? nombre_usuario(usuario_actual()), 0, 100),
        'enfermera_tes' => mb_substr($verbal['testigo'] ?? '', 0, 100),
    ];
    $hay = $f['dieta'] !== '';
    foreach (ORDEN_CUIDADOS as [$si, $det]) {
        $marcado = !empty($post['cuidado'][$si]);
        $f[$si] = $marcado ? 'SI' : 'NO';
        $f[$det] = $marcado ? mb_substr(trim($post['det'][$si] ?? ''), 0, 255) : '';
        $hay = $hay || $marcado;
    }
    foreach (ORDEN_TEXTOS as $col => $x) {
        $f[$col] = mb_substr(trim((string) ($post[$col] ?? '')), 0, 1200);
        $hay = $hay || $f[$col] !== '';
    }
    if (!$hay) throw new RuntimeException('La hoja está vacía: indica al menos la dieta, un cuidado o un medicamento.');
    // Columnas de SIMA que esta pantalla no usa por separado
    $f += ['perfillab' => '', 'sol_estudios' => '', 'solicitud_sang' => '', 'sol_pato' => '', 'datsan' => 'NO'];
    $f = sin_nulos('dat_ordenes_med', $f);
    q('INSERT INTO dat_ordenes_med (' . implode(', ', array_map(fn($k) => "`$k`", array_keys($f))) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')', array_values($f));
    $id = (int) ultimo_id();
    auditar($verbal ? 'indicacion.verbal' : 'indicacion.crear', 'dat_ordenes_med', $id, ['registro' => $p['paciente'] ?? '', 'testigo' => $verbal['testigo'] ?? null]);
    return $id;
}

/** La hoja para leer (tarjeta). */
function orden_html(array $o, bool $completa = true): string
{
    $h = '<div class="ord">';
    if (trim((string) $o['dieta']) !== '' || trim((string) $o['det_dieta']) !== '') {
        $h .= '<div class="ord__bloque"><h4>Dieta</h4><p><b>' . e($o['dieta']) . '</b>' . (trim((string) $o['det_dieta']) !== '' ? ' · ' . e($o['det_dieta']) : '') . '</p></div>';
    }
    $cuid = [];
    foreach (ORDEN_CUIDADOS as [$si, $det, $txt]) if (strtoupper((string) ($o[$si] ?? '')) === 'SI') $cuid[] = '<li>' . e($txt) . (trim((string) ($o[$det] ?? '')) !== '' ? ' <span class="texto-tenue">· ' . e($o[$det]) . '</span>' : '') . '</li>';
    if ($cuid) $h .= '<div class="ord__bloque"><h4>Cuidados de enfermería</h4><ul class="ord__lista">' . implode('', $cuid) . '</ul></div>';
    foreach (ORDEN_TEXTOS as $col => [$tit]) {
        if (!$completa && !in_array($col, ['med_med', 'soluciones'], true)) continue;
        $v = trim((string) ($o[$col] ?? ''));
        if ($v === '') continue;
        $h .= '<div class="ord__bloque' . ($col === 'med_med' ? ' ord__bloque--med' : '') . '"><h4>' . e($tit) . '</h4><p class="ord__texto">' . nl2br(e($v)) . '</p></div>';
    }
    return $h . '</div>';
}

/* ------------------------------------------------------------ Recetas (tabla receta de SIMA: el texto lleva un medicamento por renglón) */

const RECETA_EGRESO = 'RECETA DE EGRESO';

/** Renglón de receta: medicamento presentación · dosis · vía · frecuencia · duración · Cant. n · indicaciones */
function receta_texto(array $lineas, bool $egreso): string
{
    $r = $egreso ? [RECETA_EGRESO] : [];
    foreach ($lineas as $l) {
        $r[] = implode(' · ', array_filter([trim($l['medicamento'] . ' ' . ($l['presentacion'] ?? '')), $l['dosis'], $l['via'], $l['frecuencia'], $l['duracion'],
            ($l['cantidad'] ?? '') !== '' ? 'Cant. ' . $l['cantidad'] : '', $l['indicaciones'] ?? ''], fn($x) => $x !== '' && $x !== null));
    }
    return implode("\n", $r);
}

/** Recetas de la atención con sus renglones. */
function recetas_de(int $a): array
{
    $r = filas("SELECT r.id_rec AS id, r.fecha_r_hosp AS creado_en, r.receta, r.alerg, r.fec_pcita, r.hor_pcita, r.id_usua AS medico_id,
                       IFNULL(TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)), r.medi) AS medico, IFNULL(NULLIF(m.cedula, ''), r.reg_ssa) AS cedula
                  FROM receta r LEFT JOIN " . SQL_USUARIOS . " m ON m.id = r.id_usua WHERE r.id_atencion = ? ORDER BY r.id_rec DESC", [$a]);
    foreach ($r as &$x) {
        $renglones = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $x['receta']))));
        $x['tipo'] = ($renglones[0] ?? '') === RECETA_EGRESO ? 'egreso' : 'hospitalizacion';
        if ($x['tipo'] === 'egreso') array_shift($renglones);
        $x['renglones'] = $renglones;
        $x['estado'] = 'activa';
    }
    return $r;
}
