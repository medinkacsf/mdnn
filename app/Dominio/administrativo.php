<?php
// =====================================================================
//  ADMINISTRATIVO
//  Admisión de pacientes, censo y camas, cuentas, servicios externos y caja.
//  Regla de oro: el EXPEDIENTE es del paciente y es único para siempre.
//  Cada llegada al hospital es una ATENCIÓN nueva (id de atención).
// =====================================================================

const TIPOS_ATENCION = [
    'hospitalizacion' => 'Hospitalización',
    'urgencias'       => 'Urgencias',
    'observacion'     => 'Observación',
    'consulta'        => 'Consulta externa',
    'ambulatorio'     => 'Cirugía ambulatoria',
    'externo'         => 'Servicio externo',
];
const FORMAS_PAGO = [
    'efectivo' => 'Efectivo', 'tarjeta_debito' => 'Tarjeta de débito', 'tarjeta_credito' => 'Tarjeta de crédito',
    'transferencia' => 'Transferencia', 'deposito' => 'Depósito', 'cheque' => 'Cheque', 'aseguradora' => 'Aseguradora',
];
const TIPOS_PAGO = ['anticipo' => 'Anticipo', 'abono' => 'Abono', 'liquidacion' => 'Liquidación', 'devolucion' => 'Devolución'];
const MOTIVOS_ALTA = [
    'mejoria' => 'Mejoría', 'voluntaria' => 'Alta voluntaria', 'traslado' => 'Traslado a otra unidad',
    'defuncion' => 'Defunción', 'maximo_beneficio' => 'Máximo beneficio',
];
const ESTADOS_CIVILES = ['Soltero(a)', 'Casado(a)', 'Unión libre', 'Divorciado(a)', 'Viudo(a)', 'Separado(a)'];
const SEXOS = ['M' => 'Mujer', 'H' => 'Hombre', 'I' => 'Intersexual'];
const ESCOLARIDADES = [1 => 'Primaria', 2 => 'Secundaria', 3 => 'Auxiliar de salud', 4 => 'Bachillerato o preparatoria', 5 => 'Curso postécnico de enfermería',
    6 => 'Carrera técnica', 7 => 'Técnico superior universitario / profesional asociado', 8 => 'Licenciatura o ingeniería',
    9 => 'Especialización en educación superior', 10 => 'Maestría', 11 => 'Doctorado', 12 => 'Especialidad médica', 13 => 'Curso de alta especialidad', 0 => 'Otro / no especificado'];

/* ================================================================ Pestañas */

/** Pestañas del módulo, solo las que el usuario puede ver. [clave => [texto, ícono, dirección, permisos]] */
function admin_secciones(): array
{
    $todas = [
        'pacientes'    => ['Gestión de pacientes',                'pacientes', 'administrativo/pacientes',    ['pacientes', 'admision.registrar']],
        'cuentas'      => ['Gestión de cuentas',                  'caja',      'administrativo/cuentas',      ['caja', 'caja.corte']],
        'censo'        => ['Censo',                               'cama',      'administrativo/censo',        ['camas']],
        'servicios'    => ['Servicios',                           'lista',     'administrativo/servicios',    ['config.servicios']],
        'externos'     => ['Pago de servicios externos',          'pesos',     'administrativo/externos',     ['caja.cobrar']],
    ];
    return array_filter($todas, fn ($x) => (bool) array_filter($x[3], 'puede'));
}

function admin_subsecciones(string $pestana): array
{
    $todas = [
        'pacientes' => [
            'activos'     => ['Pacientes activos',       'cama',        'administrativo/pacientes',                 'pacientes'],
            'nuevo'       => ['Nuevo paciente',          'usuario-mas', 'administrativo/pacientes/nuevo',           'admision.registrar'],
            'registrados' => ['Expedientes registrados', 'lista',       'administrativo/pacientes?vista=historico', 'pacientes'],
        ],
        'cuentas' => [
            'abiertas' => ['Cuentas activas',  'caja',    'administrativo/cuentas',                 'caja'],
            'cerradas' => ['Cuentas cerradas', 'candado', 'administrativo/cuentas?vista=cerradas',  'caja'],
            'corte'    => ['Corte de caja',    'pesos',   'administrativo/cuentas/corte',           'caja.corte'],
        ],
        'externos' => [
            'pendientes' => ['Pagos pendientes',  'reloj',  'administrativo/externos',                'caja.cobrar'],
            'pagados'    => ['Servicios pagados', 'recibo', 'administrativo/externos?vista=pagados',  'caja.cobrar'],
        ],
    ];
    return array_filter($todas[$pestana] ?? [], fn ($x) => puede($x[3]));
}

function admin_segmentos(string $pestana, string $activa): void
{
    $subs = admin_subsecciones($pestana);
    if (count($subs) < 2) return;
    echo '<nav class="segmentos" aria-label="Secciones">';
    foreach ($subs as $k => [$txt, $ico, $dir]) {
        $es = $k === $activa;
        echo '<a class="segmento' . ($es ? ' activo' : '') . '" href="' . e(url($dir)) . '"' . ($es ? ' aria-current="page"' : '') . '>' . icono($ico) . e($txt) . '</a>';
    }
    echo '</nav>';
}

function admin_encabezado(string $activa, string $subtitulo = 'Pacientes, cuentas, censo, servicios y caja del hospital.'): void
{
    echo '<section class="tarjeta encabezado"><div class="encabezado__titulo"><span class="icono-grande">' . icono('maletin') . '</span>'
       . '<div><h1>Administrativo</h1><div class="subtitulo">' . e($subtitulo) . '</div></div></div>';
    if (puede('admision.registrar') && $activa !== 'nuevo') {
        echo '<a class="btn btn--primario" href="' . e(url('administrativo/pacientes/nuevo')) . '">' . icono('mas') . 'Nuevo ingreso</a>';
    }
    echo '</section><nav class="subnav subnav--compacta" aria-label="Secciones de Administrativo">';
    foreach (admin_secciones() as $k => [$txt, $ico, $dir]) {
        $es = $k === $activa || ($k === 'pacientes' && $activa === 'nuevo');
        echo '<a class="subnav__item' . ($es ? ' activo' : '') . '" href="' . e(url($dir)) . '"' . ($es ? ' aria-current="page"' : '') . '>' . icono($ico) . e($txt) . '</a>';
    }
    echo '</nav>';
}

/* ================================================================ Pacientes */

function nombre_paciente(array $p): string
{
    return trim($p['nombre'] . ' ' . $p['primer_apellido'] . ' ' . ($p['segundo_apellido'] ?? ''));
}

/** Busca por número de expediente, id de atención, nombre, CURP o teléfono. Un número exacto va primero. */
function buscar_pacientes(string $q, int $limite = 30): array
{
    $q = trim($q);
    if ($q === '') return [];
    $num = preg_replace('/^(exp|a|at|atn)[\s\-#:.]*/i', '', $q);
    $like = '%' . preg_replace('/\s+/', '%', $q) . '%';
    return filas(
        "SELECT p.*, TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) AS edad,
                (SELECT COUNT(*) FROM " . T_ATENCIONES . " x_T_ATENCIONES WHERE paciente_id = p.id) AS visitas,
                ua.id AS ultima_atencion, ua.ingreso_en AS ultimo_ingreso, ua.estado AS ultimo_estado, ua.tipo AS ultimo_tipo,
                CASE WHEN p.expediente = ? THEN 0
                     WHEN EXISTS (SELECT 1 FROM " . T_ATENCIONES . " x_T_ATENCIONES WHERE paciente_id = p.id AND id = ?) THEN 1
                     ELSE 2 END AS prioridad
           FROM " . T_PACIENTES . " p
           LEFT JOIN " . T_ATENCIONES . " ua ON ua.id = (SELECT MAX(id) FROM " . T_ATENCIONES . " x_T_ATENCIONES WHERE paciente_id = p.id)
          WHERE p.expediente = ?
             OR EXISTS (SELECT 1 FROM " . T_ATENCIONES . " x_T_ATENCIONES WHERE paciente_id = p.id AND id = ?)
             OR CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) LIKE ?
             OR CONCAT_WS(' ', p.primer_apellido, p.segundo_apellido, p.nombre) LIKE ?
             OR p.curp = ? OR p.telefono LIKE ?
          ORDER BY prioridad, (ua.estado = 'activa') DESC, p.primer_apellido, p.nombre
          LIMIT " . (int) $limite,
        [$num, ctype_digit($num) ? (int) $num : 0, $num, ctype_digit($num) ? (int) $num : 0, $like, $like, strtoupper($q), '%' . $q . '%']
    );
}

/** Todas las atenciones de un paciente, la más reciente primero. */
function atenciones_de(int $paciente_id): array
{
    return filas(
        "SELECT at.*, c.numero AS cama, ar.nombre AS area, at.aseguradora, at.especialidad,
                TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)) AS medico,
                s.cargos, s.pagos, s.saldo,
                0 AS notas
           FROM " . T_ATENCIONES . " at
           LEFT JOIN " . T_CAMAS . " c ON c.atencion_id = at.id
           LEFT JOIN " . T_AREAS . " ar ON ar.id = c.area_id
                      LEFT JOIN " . SQL_USUARIOS . " m ON m.id = at.medico_tratante_id
           LEFT JOIN " . T_SALDOS . " s ON s.atencion_id = at.id
          WHERE at.paciente_id = ? ORDER BY at.id DESC",
        [$paciente_id]
    );
}

/** Paciente con los nombres de sus catálogos (para mostrar y para el formulario). */
function paciente_detalle(int $id): ?array
{
    return fila('SELECT * FROM ' . T_PACIENTES_FICHA . ' p WHERE p.id = ?', [$id]);
}

/** Campos de la ficha que llegan del formulario. [campo => [etiqueta, requerido, máximo]] */
const CAMPOS_PACIENTE = [
    'primer_apellido' => ['Primer apellido', true, 80], 'segundo_apellido' => ['Segundo apellido', false, 80], 'nombre' => ['Nombre(s)', true, 80],
    'fecha_nacimiento' => ['Fecha de nacimiento', true, 10], 'entidad_nacimiento_clave' => ['Estado de nacimiento', false, 2], 'sexo' => ['Sexo', true, 1],
    'curp' => ['CURP', false, 18], 'nacionalidad_id' => ['Nacionalidad', false, 10], 'estado_civil' => ['Estado civil', false, 20],
    'religion_id' => ['Religión', false, 10], 'ocupacion' => ['Ocupación', false, 80],
    'telefono' => ['Teléfono', false, 20], 'correo' => ['Correo', false, 120], 'domicilio' => ['Domicilio', false, 250],
    'entidad_residencia_clave' => ['Estado donde vive', false, 2], 'municipio_id' => ['Municipio', false, 10],
    'codigo_postal' => ['Código postal', false, 5], 'colonia' => ['Colonia', false, 150], 'localidad' => ['Localidad', false, 150],
    'indigena' => ['¿Se considera indígena?', false, 2], 'habla_lengua_indigena' => ['¿Habla lengua indígena?', false, 2], 'lengua_indigena_id' => ['Lengua indígena', false, 10],
    'escolaridad' => ['Escolaridad', false, 2], 'formacion' => ['Formación académica', false, 130],
    'alergias' => ['Alergias', false, 250],
    'responsable_nombre' => ['Nombre del responsable', false, 150], 'responsable_parentesco' => ['Parentesco', false, 40], 'responsable_telefono' => ['Teléfono del responsable', false, 20],
];

/** Valida los datos del paciente y los convierte a claves de los catálogos NOM-024. */
function datos_paciente(array $post): array
{
    $d = [];
    foreach (CAMPOS_PACIENTE as $c => [$etq, $req, $max]) {
        $v = trim((string) ($post[$c] ?? ''));
        if (in_array($c, ['nombre', 'primer_apellido', 'segundo_apellido', 'curp'], true)) $v = mb_strtoupper($v);
        if ($v === '' && $req) throw new RuntimeException('Falta: ' . $etq . '.');
        if (mb_strlen($v) > $max) throw new RuntimeException($etq . ': máximo ' . $max . ' caracteres.');
        $d[$c] = $v === '' ? null : $v;
    }
    if (!isset(SEXOS[$d['sexo']])) throw new RuntimeException('Elige el sexo del paciente.');
    $f = DateTime::createFromFormat('Y-m-d', (string) $d['fecha_nacimiento']);
    if (!$f || $f > new DateTime('today') || $f < new DateTime('-125 years')) throw new RuntimeException('La fecha de nacimiento no es válida.');
    if ($d['curp'] && !preg_match('/^[A-Z0-9]{18}$/', $d['curp'])) throw new RuntimeException('La CURP debe tener 18 letras y números.');
    if ($d['correo'] && !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('El correo no es válido.');
    if ($d['telefono'] && !preg_match('/^[0-9 +()\-]{7,20}$/', $d['telefono'])) throw new RuntimeException('El teléfono no es válido.');
    if ($d['codigo_postal'] && !preg_match('/^[0-9]{5}$/', $d['codigo_postal'])) throw new RuntimeException('El código postal debe tener 5 números.');
    foreach (['entidad_nacimiento_clave' => 'de nacimiento', 'entidad_residencia_clave' => 'donde vive'] as $c => $t) {
        if ($d[$c] && !valor('SELECT 1 FROM ' . T_ENTIDADES . ' x_T_ENTIDADES WHERE clave = ?', [$d[$c]])) throw new RuntimeException("Elige el estado $t de la lista.");
    }
    if (!$d['entidad_residencia_clave']) $d['entidad_residencia_clave'] = $d['entidad_nacimiento_clave'];
    if ($d['municipio_id']) {
        $m = fila('SELECT id, entidad_clave, nombre FROM ' . T_MUNICIPIOS . ' x_T_MUNICIPIOS WHERE id = ?', [(int) $d['municipio_id']]);
        if (!$m || $m['entidad_clave'] !== $d['entidad_residencia_clave']) throw new RuntimeException('El municipio no pertenece al estado donde vive. Elígelo de la lista.');
        $d['municipio_id'] = (int) $m['id'];
    }
    // Catálogos oficiales: nacionalidad, religión y lengua indígena (id de catalogos_oficiales)
    foreach (['nacionalidad_id' => 'nacionalidad', 'religion_id' => 'religion', 'lengua_indigena_id' => 'lengua_indigena'] as $c => $cat) {
        if ($d[$c] && !valor('SELECT 1 FROM ' . T_CATALOGOS . ' x_T_CATALOGOS WHERE id = ? AND catalogo = ?', [(int) $d[$c], $cat])) throw new RuntimeException('Elige ' . mb_strtolower(CAMPOS_PACIENTE[$c][0]) . ' de la lista.');
    }
    if (!$d['nacionalidad_id'] && $d['entidad_nacimiento_clave'] && $d['entidad_nacimiento_clave'] >= '01' && $d['entidad_nacimiento_clave'] <= '32') {
        $d['nacionalidad_id'] = valor("SELECT id FROM " . T_CATALOGOS . " x_T_CATALOGOS WHERE catalogo = 'nacionalidad' AND clave = '223'");   // mexicana
    }
    // ¿Indígena? → ¿habla lengua indígena? → lengua
    $si_no = ['SI', 'NO', 'NE'];
    if ($d['indigena'] !== null && !in_array($d['indigena'], $si_no, true)) throw new RuntimeException('Indica si el paciente se considera indígena.');
    if ($d['indigena'] !== 'SI') { $d['habla_lengua_indigena'] = null; $d['lengua_indigena_id'] = null; }
    if ($d['habla_lengua_indigena'] !== null && !in_array($d['habla_lengua_indigena'], $si_no, true)) throw new RuntimeException('Indica si habla alguna lengua indígena.');
    if ($d['habla_lengua_indigena'] !== 'SI') $d['lengua_indigena_id'] = null;
    // Escolaridad (grado) → formación académica
    $d['formacion_id'] = null;
    if ($d['escolaridad'] !== null) {
        $g = (int) $d['escolaridad'];
        if (!isset(ESCOLARIDADES[$g])) throw new RuntimeException('Elige la escolaridad de la lista.');
        $d['escolaridad'] = $g;
        $f = null;
        if ($d['formacion'] !== null && preg_match('/^([0-9]{1,4})\s*·/u', $d['formacion'], $m)) {
            $f = valor("SELECT id FROM " . T_CATALOGOS . " x_T_CATALOGOS WHERE catalogo = 'formacion' AND clave = ?", [$m[1]]);
        } elseif ($d['formacion'] !== null) {
            $f = valor("SELECT id FROM " . T_CATALOGOS . " x_T_CATALOGOS WHERE catalogo = 'formacion' AND nombre = ? AND JSON_EXTRACT(extra, '$.grado') = ?", [$d['formacion'], $g]);
        }
        $unica = filas("SELECT id FROM " . T_CATALOGOS . " x_T_CATALOGOS WHERE catalogo = 'formacion' AND JSON_EXTRACT(extra, '$.grado') = ? LIMIT 2", [$g]);
        if (!$f && count($unica) === 1) $f = $unica[0]['id'];        // primaria, secundaria, bachillerato
        if ($d['formacion'] !== null && !$f) throw new RuntimeException('Elige la formación académica de la lista (escribe y selecciona una opción).');
        $d['formacion_id'] = $f ?: null;
    }
    // Colonia (CODIGO_POSTAL) y localidad (CAT_LOCALIDADES)
    $d['asentamiento_id'] = null;
    if ($d['codigo_postal'] && $d['colonia']) {
        $d['asentamiento_id'] = valor('SELECT id FROM ' . T_CODIGOS_POSTALES . ' x_T_CODIGOS_POSTALES WHERE codigo_postal = ? AND asentamiento = ? LIMIT 1', [$d['codigo_postal'], $d['colonia']]) ?: null;
    }
    $d['localidad_id'] = null;
    if ($d['localidad'] && $d['municipio_id']) {
        $d['localidad_id'] = valor('SELECT id FROM ' . T_LOCALIDADES . ' x_T_LOCALIDADES WHERE municipio_id = ? AND nombre = ? LIMIT 1', [$d['municipio_id'], $d['localidad']]) ?: null;
        if (!$d['localidad_id']) throw new RuntimeException('La localidad "' . $d['localidad'] . '" no está en el catálogo de ese municipio. Elígela de la lista.');
    }
    unset($d['colonia'], $d['localidad'], $d['formacion']);
    return $d;
}

/** Posibles duplicados: misma CURP, o mismo nombre completo y fecha de nacimiento. */
function posibles_duplicados(array $d, ?int $excepto = null): array
{
    return filas(
        "SELECT id, expediente, nombre, primer_apellido, segundo_apellido, fecha_nacimiento FROM " . T_PACIENTES . " x_T_PACIENTES
          WHERE id <> ? AND ((? IS NOT NULL AND curp = ?)
             OR (nombre = ? AND primer_apellido = ? AND IFNULL(segundo_apellido, '') = ? AND fecha_nacimiento = ?)) LIMIT 5",
        [$excepto ?? 0, $d['curp'], $d['curp'], $d['nombre'], $d['primer_apellido'], (string) $d['segundo_apellido'], $d['fecha_nacimiento']]
    );
}

/**
 * Pasa los datos del formulario (nombres claros) a las columnas de la tabla paciente de SIMA.
 * Los catálogos NOM-024 se guardan con su clave (cve_*) y también con su texto en las columnas de siempre (nac, religion, l_indigena).
 */
function paciente_columnas(array $d): array
{
    $cat = fn($id) => $id ? fila('SELECT clave, nombre FROM cat_nom024 WHERE id = ?', [(int) $id]) : null;
    $na = $cat($d['nacionalidad_id'] ?? null); $re = $cat($d['religion_id'] ?? null); $li = $cat($d['lengua_indigena_id'] ?? null); $fo = $cat($d['formacion_id'] ?? null);
    $edo = fn($clave) => $clave ? (int) valor('SELECT id_edo FROM estados WHERE clave = ?', [$clave]) : 0;
    $nac = $d['fecha_nacimiento'];
    return [
        'curp' => (string) $d['curp'], 'papell' => $d['primer_apellido'], 'sapell' => (string) $d['segundo_apellido'], 'nom_pac' => $d['nombre'],
        'fecnac' => $nac, 'edad' => (string) (new DateTime($nac))->diff(new DateTime('today'))->y, 'sexo' => ['M' => 'Mujer', 'H' => 'Hombre', 'I' => 'Intersexual'][$d['sexo']],
        'id_edo_nac' => $edo($d['entidad_nacimiento_clave']), 'id_edo' => $edo($d['entidad_residencia_clave']), 'id_mun' => (int) ($d['municipio_id'] ?? 0),
        'loc' => $d['localidad_id'] ? (string) valor('SELECT nombre FROM cat_localidades WHERE id_loc = ?', [$d['localidad_id']]) : '', 'id_loc' => $d['localidad_id'] ?: null,
        'dir' => (string) $d['domicilio'], 'ocup' => (string) $d['ocupacion'], 'tel' => mb_substr((string) $d['telefono'], 0, 12),
        'edociv' => (string) $d['estado_civil'], 'resp' => (string) $d['responsable_nombre'], 'paren' => (string) $d['responsable_parentesco'],
        'tel_resp' => mb_substr((string) $d['responsable_telefono'], 0, 12), 'correo' => $d['correo'],
        'nac' => $na['nombre'] ?? '', 'cve_nacionalidad' => $na['clave'] ?? null, 'religion' => mb_substr($re['nombre'] ?? '', 0, 30), 'cve_religion' => $re['clave'] ?? null,
        'indigena' => $d['indigena'], 'habla_lengua' => $d['habla_lengua_indigena'], 'l_indigena' => mb_substr($li['nombre'] ?? '', 0, 30), 'cve_lengua' => $li['clave'] ?? null,
        'escolaridad' => $d['escolaridad'], 'cve_formacion' => $fo['clave'] ?? null, 'codigo_postal' => $d['codigo_postal'],
        'colonia' => $d['asentamiento_id'] ? (string) valor('SELECT asentamiento FROM cat_codigos_postales WHERE id = ?', [$d['asentamiento_id']]) : null,
    ];
}

/** Crea o actualiza un paciente (tabla paciente). Regresa su número de expediente (Id_exp). Los cambios quedan en Auditoría. */
function guardar_paciente(array $d, ?int $id): int
{
    $f = paciente_columnas($d);
    $alergias = $d['alergias'] ?? null;
    if ($id) {
        $antes = fila('SELECT * FROM paciente WHERE Id_exp = ?', [$id]);
        if (!$antes) throw new RuntimeException('El paciente ya no existe.');
        $cambios = [];
        foreach ($f as $k => $v) if ((string) ($antes[$k] ?? '') !== (string) ($v ?? '')) $cambios[$k] = [$antes[$k], $v];
        if ($cambios) {
            $f = sin_nulos('paciente', $f);
            q('UPDATE paciente SET ' . implode(', ', array_map(fn ($k) => "`$k` = ?", array_keys($f))) . ' WHERE Id_exp = ?', array_merge(array_values($f), [$id]));
            auditar('paciente.editar', 'paciente', $id, ['registro' => 'Exp. ' . $id . ' · ' . nombre_paciente($d), 'cambios' => $cambios]);
        }
        if ($alergias !== null) q("UPDATE dat_ingreso SET alergias = ? WHERE Id_exp = ? AND activo = 'SI'", [mb_substr($alergias, 0, 100), $id]);
        return $id;
    }
    $f += ['fecha' => date('Y-m-d H:i:s'), 'p_activo' => 'SI', 'h_clinica' => 'NO', 'INE' => 'NO', 'dom_resp' => '', 'tip_san' => '', 'folio' => 0];
    $f = sin_nulos('paciente', $f);
    q('INSERT INTO paciente (' . implode(', ', array_map(fn ($k) => "`$k`", array_keys($f))) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')', array_values($f));
    $nuevo = (int) ultimo_id();
    $GLOBALS['mdn_alergias_nuevas'] = $alergias;
    auditar('paciente.crear', 'paciente', $nuevo, ['registro' => 'Exp. ' . $nuevo . ' · ' . nombre_paciente($d)]);
    return $nuevo;
}

/* ================================================================ Atenciones (dat_ingreso) */

/** Área de dat_ingreso para cada tipo de atención */
const AREA_ATENCION = ['hospitalizacion' => 'HOSPITALIZACIÓN', 'urgencias' => 'URGENCIAS', 'observacion' => 'OBSERVACIÓN', 'consulta' => 'CONSULTA',
                       'ambulatorio' => 'AMBULATORIO', 'externo' => 'EXTERNO'];

function atencion_activa(int $paciente_id): ?array
{
    return fila("SELECT * FROM " . T_ATENCIONES . " x WHERE paciente_id = ? AND estado = 'activa' AND tipo <> 'externo' ORDER BY id DESC LIMIT 1", [$paciente_id]);
}

/**
 * Abre una atención nueva (un renglón de dat_ingreso, como la admisión de SIMA), con médicos, cama y anticipo (dat_financieros).
 * $a: tipo, motivo, medicos[] (el primero es el tratante), especialidad_id, aseguradora_id, cama_id, anticipo, forma_pago, detalle_pago
 */
function abrir_atencion(int $paciente_id, array $a): int
{
    if (!isset(TIPOS_ATENCION[$a['tipo'] ?? ''])) throw new RuntimeException('Elige el tipo de atención.');
    if ($a['tipo'] !== 'externo' && ($act = atencion_activa($paciente_id))) {
        throw new RuntimeException('El paciente ya tiene una atención activa (id ' . $act['id'] . '). Dala de alta antes de abrir otra.');
    }
    $medicos = array_values(array_unique(array_filter(array_map('intval', $a['medicos'] ?? []))));
    if ($a['tipo'] !== 'externo' && !$medicos) throw new RuntimeException('Elige al médico tratante.');
    $aseg = fila("SELECT aseg FROM cat_aseg WHERE id_aseg = ? AND aseg_activo = 'SI'", [(int) ($a['aseguradora_id'] ?? 0)])
         ?? fila("SELECT aseg FROM cat_aseg WHERE aseg_activo = 'SI' ORDER BY id_aseg LIMIT 1");
    if (!$aseg) throw new RuntimeException('Elige la aseguradora.');
    $esp = ($a['especialidad_id'] ?? '') ? (string) valor('SELECT espec FROM cat_espec WHERE id_espec = ?', [(int) $a['especialidad_id']]) : '';
    $alergias = $GLOBALS['mdn_alergias_nuevas'] ?? valor("SELECT alergias FROM dat_ingreso WHERE Id_exp = ? ORDER BY id_atencion DESC LIMIT 1", [$paciente_id]) ?? '';
    $f = sin_nulos('dat_ingreso', [
        'Id_exp' => $paciente_id, 'fecha' => date('Y-m-d H:i:s'), 'especialidad' => mb_substr($esp, 0, 50), 'alergias' => mb_substr((string) $alergias, 0, 100),
        'tipo_a' => $a['tipo'] === 'ambulatorio' ? 'QUIRURGICO' : 'TRATAMIENTO MEDICO', 'id_usua' => $medicos[0] ?? 0, 'area' => AREA_ATENCION[$a['tipo']],
        'motivo_atn' => mb_substr(($a['motivo'] ?? '') ?: '', 0, 255), 'cama' => 0, 'alta_med' => 'NO', 'alta_adm' => 'NO', 'activo' => 'SI', 'valida' => 'NO',
        'aseg' => $aseg['aseg'], 'fecha_cama' => date('Y-m-d H:i:s'), 'id_usua2' => $medicos[1] ?? 0, 'id_usua3' => $medicos[2] ?? 0, 'id_usua4' => $medicos[3] ?? 0,
        'id_usua5' => $medicos[4] ?? 0, 'cajero' => usuario_actual()['id'],
    ]);
    q('INSERT INTO dat_ingreso (' . implode(', ', array_keys($f)) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')', array_values($f));
    $id = (int) ultimo_id();
    unset($GLOBALS['mdn_alergias_nuevas']);
    if (!empty($a['cama_id'])) asignar_cama($id, (int) $a['cama_id'], false);
    if ((float) ($a['anticipo'] ?? 0) > 0) registrar_pago($id, (float) $a['anticipo'], $a['forma_pago'] ?? '', 'anticipo', $a['detalle_pago'] ?? '');
    auditar('atencion.abrir', 'dat_ingreso', $id, ['registro' => 'Exp. ' . $paciente_id . ' · ' . TIPOS_ATENCION[$a['tipo']], 'motivo' => $a['motivo'] ?? null]);
    return $id;
}

/** Pone al paciente en una cama (cat_camas). Si ya tenía una, la deja "en limpieza". El área de la atención pasa a ser la de la cama, como en SIMA. */
function asignar_cama(int $atencion_id, int $cama_id, bool $auditar = true): void
{
    $cama = fila('SELECT * FROM cat_camas WHERE id = ? FOR UPDATE', [$cama_id]);
    if (!$cama) throw new RuntimeException('La cama no existe.');
    if (!in_array(strtoupper($cama['estatus']), ['LIBRE', 'LISTA'], true)) throw new RuntimeException('La cama ' . $cama['num_cama'] . ' no está disponible (' . mb_strtolower($cama['estatus']) . ').');
    $actual = fila('SELECT * FROM cat_camas WHERE id_atencion = ? FOR UPDATE', [$atencion_id]);
    if ($actual) q("UPDATE cat_camas SET estatus = 'LIMPIEZA', id_atencion = 0 WHERE id = ?", [$actual['id']]);
    q("UPDATE cat_camas SET estatus = 'OCUPADA', id_atencion = ? WHERE id = ?", [$atencion_id, $cama_id]);
    q("UPDATE dat_ingreso SET cama = 1, area = ?, fecha_cama = NOW(), ubicacion = 'cama', ubicacion_desde = NOW() WHERE id_atencion = ?", [$cama['tipo'], $atencion_id]);
    if ($auditar) auditar('cama.cambiar', 'dat_ingreso', $atencion_id, ['registro' => 'Cama ' . ($actual['num_cama'] ?? '—') . ' → ' . $cama['num_cama'],
        'cambios' => ['cama' => [$actual['num_cama'] ?? null, $cama['num_cama'] . ' · ' . $cama['tipo']]]]);
}

/** ¿Tiene nota de egreso firmada? (NOM-004 8.8) */
function tiene_nota_egreso(int $atencion_id): bool
{
    return (bool) valor("SELECT 1 FROM dat_egreso WHERE id_atencion = ? AND IFNULL(estado_nota, 'firmada') = 'firmada' LIMIT 1", [$atencion_id]);
}

/** Alta administrativa (alta_adm = 'SI'): cierra la atención y libera la cama (queda "en limpieza"). */
function dar_alta(int $atencion_id, string $motivo, bool $sin_nota, string $justificacion = ''): void
{
    $at = fila('SELECT * FROM ' . T_ATENCIONES . ' x WHERE id = ?', [$atencion_id]);
    if (!$at || $at['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
    if (!isset(MOTIVOS_ALTA[$motivo])) throw new RuntimeException('Elige el motivo del alta.');
    $requiere_nota = in_array($at['tipo'], ['hospitalizacion', 'urgencias', 'observacion', 'ambulatorio'], true);
    $hay_nota = tiene_nota_egreso($atencion_id);
    if ($requiere_nota && !$hay_nota) {
        if (!$sin_nota) throw new RuntimeException('Falta la nota de egreso firmada por el médico (NOM-004, numeral 8.8). Si es necesario dar el alta sin ella, marca la casilla y escribe el motivo.');
        if (mb_strlen(trim($justificacion)) < 10) throw new RuntimeException('Escribe por qué se da el alta sin nota de egreso (mínimo 10 letras).');
    }
    $texto = mb_strtoupper(MOTIVOS_ALTA[$motivo]);
    q("UPDATE dat_ingreso SET alta_adm = 'SI', activo = 'NO', fec_egreso = NOW(), motivo_alta = IF(IFNULL(motivo_alta, '') = '', ?, motivo_alta),
              cama_alta = IFNULL((SELECT num_cama FROM cat_camas WHERE id_atencion = ? LIMIT 1), 0), ubicacion = NULL, alta_programada = NULL WHERE id_atencion = ?",
      [mb_substr($texto, 0, 250), $atencion_id, $atencion_id]);
    $cama = fila('SELECT * FROM cat_camas WHERE id_atencion = ?', [$atencion_id]);
    if ($cama) q("UPDATE cat_camas SET estatus = 'LIMPIEZA', id_atencion = 0 WHERE id = ?", [$cama['id']]);
    auditar('atencion.alta', 'dat_ingreso', $atencion_id, ['registro' => 'Atención ' . $atencion_id, 'motivo' => MOTIVOS_ALTA[$motivo],
        'cama_liberada' => $cama['num_cama'] ?? null, 'sin_nota_egreso' => $requiere_nota && !$hay_nota ? $justificacion : null]);
}

/* ================================================================ Cuentas (dat_ctapac, dat_financieros, cta_pagada) */

function tipo_precio(?int $aseguradora_id): int
{
    return $aseguradora_id ? ((int) valor('SELECT tip_precio FROM cat_aseg WHERE id_aseg = ?', [$aseguradora_id]) ?: 1) : 1;
}

/** Precio de un servicio o producto según el tipo de precio de la aseguradora (1 a 4). */
function precio_servicio(array $s, ?int $aseguradora_id): float
{
    $p = (float) ($s['precio_' . tipo_precio($aseguradora_id)] ?? 0);
    return $p > 0 ? $p : (float) $s['precio_1'];
}
function precio_producto(array $p, ?int $aseguradora_id): float
{
    return precio_servicio($p, $aseguradora_id);
}

function cuenta_abierta(int $atencion_id): array
{
    $at = fila('SELECT * FROM ' . T_ATENCIONES . ' x WHERE id = ?', [$atencion_id]);
    if (!$at) throw new RuntimeException('La atención no existe.');
    if ($at['cuenta_estado'] !== 'abierta') throw new RuntimeException('La cuenta ya está cerrada. Para moverla hay que reabrirla (requiere autorización).');
    return $at;
}

/** Inserta un cargo en dat_ctapac. prod_serv: S servicio, H honorarios, P producto, o el texto del concepto libre. cta_tot = precio unitario sin IVA. */
function insertar_cargo(array $c): int
{
    $f = sin_nulos('dat_ctapac', ['id_atencion' => $c['atencion_id'], 'prod_serv' => $c['prod_serv'], 'insumo' => (int) ($c['insumo'] ?? 0),
        'cta_fec' => date('Y-m-d H:i:s'), 'cta_cant' => $c['cantidad'], 'cta_tot' => round((float) $c['precio_unitario'], 2), 'id_usua' => usuario_actual()['id'],
        'cta_activo' => 'SI', 'centro_cto' => $c['centro_cto'] ?? '', 'medt' => $c['medt'] ?? '', 'vdesc' => 0, 'cta_iva' => $c['prod_serv'] === 'H' ? 0 : 0.16]);
    q('INSERT INTO dat_ctapac (' . implode(', ', array_keys($f)) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')', array_values($f));
    return (int) ultimo_id();
}

function agregar_cargo(int $atencion_id, int $servicio_id, float $cantidad, string $nota = ''): void
{
    $at = cuenta_abierta($atencion_id);
    $s = fila('SELECT * FROM ' . T_SERVICIOS . ' x WHERE id = ? AND activo = 1', [$servicio_id]);
    if (!$s) throw new RuntimeException('Elige un servicio activo del catálogo.');
    if ($cantidad <= 0 || $cantidad > 9999) throw new RuntimeException('La cantidad no es válida.');
    $precio = precio_servicio($s, $at['aseguradora_id'] ? (int) $at['aseguradora_id'] : null);
    insertar_cargo(['atencion_id' => $atencion_id, 'prod_serv' => $s['tipo'] === 'honorarios' ? 'H' : 'S', 'insumo' => $servicio_id, 'cantidad' => $cantidad,
                    'precio_unitario' => $precio, 'medt' => mb_substr($nota, 0, 50)]);
    auditar('cargo.agregar', 'dat_ctapac', $atencion_id, ['registro' => 'Atención ' . $atencion_id, 'servicio' => $s['nombre'], 'cantidad' => $cantidad, 'precio' => $precio]);
}

function cancelar_cargo(int $cargo_id, string $motivo): void
{
    $c = fila('SELECT * FROM ' . T_CARGOS . ' x WHERE id = ?', [$cargo_id]);
    if (!$c || $c['estado'] === 'cancelado') throw new RuntimeException('El cargo no existe o ya está cancelado.');
    cuenta_abierta((int) $c['atencion_id']);
    if (mb_strlen(trim($motivo)) < 5) throw new RuntimeException('Escribe el motivo de la cancelación.');
    q("UPDATE dat_ctapac SET cta_activo = 'NO' WHERE id_ctapac = ?", [$cargo_id]);
    // Como SIMA: el movimiento queda en cuentas_reporte
    q('INSERT INTO cuentas_reporte (id_atencion, id_usua, id_ctapac, descripcion, servicio, cantidad, motivo, fecha) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
      [$c['atencion_id'], usuario_actual()['id'], $cargo_id, 'CANCELACIÓN DE CARGO', mb_substr($c['descripcion'], 0, 250), $c['cantidad'], mb_substr($motivo, 0, 250)]);
    if ($c['producto_id']) devolver_inventario($cargo_id);
    auditar('cargo.cancelar', 'dat_ctapac', (int) $c['atencion_id'], ['registro' => 'Atención ' . $c['atencion_id'], 'cargo' => $c['descripcion'], 'importe' => $c['total'], 'motivo' => $motivo]);
}

/** Pago o anticipo: renglón en dat_financieros (deposito, banco = forma de pago, como SIMA). */
function registrar_pago(int $atencion_id, float $monto, string $forma, string $tipo = 'abono', string $detalle = ''): int
{
    cuenta_abierta($atencion_id);
    if ($monto <= 0 || $monto > 9999999) throw new RuntimeException('Escribe una cantidad válida.');
    if (!isset(FORMAS_PAGO[$forma])) throw new RuntimeException('Elige la forma de pago.');
    if (!isset(TIPOS_PAGO[$tipo])) $tipo = 'abono';
    $at = fila('SELECT i.aseg, p.resp, p.paren, p.tel_resp, p.dom_resp FROM dat_ingreso i JOIN paciente p ON p.Id_exp = i.Id_exp WHERE i.id_atencion = ?', [$atencion_id]);
    $f = sin_nulos('dat_financieros', ['id_atencion' => $atencion_id, 'aseg' => $at['aseg'] ?? '', 'resp' => $at['resp'] ?? '', 'dir_resp' => $at['dom_resp'] ?? '',
        'tel' => $at['tel_resp'] ?? '', 'aval' => $at['resp'] ?? '', 'banco' => $tipo === 'devolucion' ? 'DEVOLUCION' : mb_strtoupper(FORMAS_PAGO[$forma]),
        'deposito' => round($monto, 2), 'dep_l' => mb_substr(trim($detalle), 0, 150), 'fec_deposito' => date('Y-m-d H:i:s'), 'fecha' => date('Y-m-d H:i:s'),
        'id_usua' => usuario_actual()['id'], 'total_cta' => 0, 'saldo' => 0, 'id_edo' => 0, 'id_mun' => 0, 'cob' => '', 'cta_banco' => '']);
    q('INSERT INTO dat_financieros (' . implode(', ', array_keys($f)) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')', array_values($f));
    $id = (int) ultimo_id();
    auditar('pago.registrar', 'dat_financieros', $atencion_id, ['registro' => 'Atención ' . $atencion_id, 'monto' => round($monto, 2), 'tipo' => TIPOS_PAGO[$tipo], 'forma' => FORMAS_PAGO[$forma]]);
    return $id;
}

/** Cancela un pago: el renglón se conserva con su monto y queda marcado "CANCELADO: motivo" (dep_l). */
function cancelar_pago(int $pago_id, string $motivo): void
{
    $p = fila('SELECT * FROM ' . T_PAGOS . ' x WHERE id = ?', [$pago_id]);
    if (!$p || $p['cancelado']) throw new RuntimeException('El pago no existe o ya está cancelado.');
    cuenta_abierta((int) $p['atencion_id']);
    if (mb_strlen(trim($motivo)) < 5) throw new RuntimeException('Escribe el motivo de la cancelación.');
    q('UPDATE dat_financieros SET dep_l = ? WHERE id_datfin = ?', [mb_substr('CANCELADO: ' . trim($motivo), 0, 250), $pago_id]);
    auditar('pago.cancelar', 'dat_financieros', (int) $p['atencion_id'], ['registro' => 'Atención ' . $p['atencion_id'], 'monto' => $p['monto'], 'motivo' => $motivo]);
}

/** Cargo escrito a mano ("Otros servicios"): en SIMA el concepto va en prod_serv y el precio en cta_tot. */
function agregar_cargo_libre(int $atencion_id, string $descripcion, float $cantidad, float $precio, float $iva_tasa = 0.16): void
{
    cuenta_abierta($atencion_id);
    $descripcion = mb_strtoupper(trim($descripcion));
    if (mb_strlen($descripcion) < 3) throw new RuntimeException('Describe el servicio.');
    if (in_array($descripcion, ['S', 'H', 'P', 'PC'], true)) throw new RuntimeException('Describe el servicio con más detalle.');
    if ($cantidad <= 0 || $cantidad > 9999) throw new RuntimeException('La cantidad no es válida.');
    if ($precio <= 0 || $precio > 9999999) throw new RuntimeException('Escribe el precio.');
    insertar_cargo(['atencion_id' => $atencion_id, 'prod_serv' => mb_substr($descripcion, 0, 100), 'insumo' => 0, 'cantidad' => $cantidad, 'precio_unitario' => round($precio, 2)]);
    auditar('cargo.agregar', 'dat_ctapac', $atencion_id, ['registro' => 'Atención ' . $atencion_id, 'servicio' => $descripcion . ' (otro servicio)', 'cantidad' => $cantidad, 'precio' => $precio]);
}

/* ======================================================= Medicamentos y materiales (item + stock / stock_ceye de SIMA, ver farmacia.php) */

/** Almacén con el que Caja carga medicamentos: Farmacia hospitalaria (stock). */
function almacen_surtido(): int
{
    return 1;
}

function existencia(int $producto_id, int $almacen_id): float
{
    return farmacia_existencia($producto_id, $almacen_id ?: 1);
}

/** Productos activos con su existencia. Hospitalaria (1) usa item; Quirófano (2) usa material_ceye. Los controlados se surten con receta (Farmacia). */
function productos_con_existencia(int $almacen_id, bool $solo_con_existencia = true, bool $incluir_controlados = false): array
{
    $almacen_id = $almacen_id === 2 ? 2 : 1;
    $t = almacen_tabla($almacen_id);
    return filas('SELECT p.*, IFNULL(x.existencia, 0) AS existencia FROM ' . catalogo_sql(farmacia_catalogo($almacen_id)) . " p
                    LEFT JOIN (SELECT item_id, SUM(stock_qty) AS existencia FROM $t GROUP BY item_id) x ON x.item_id = p.id
                   WHERE p.activo = 1" . ($incluir_controlados ? '' : ' AND p.controlado = 0') . ($solo_con_existencia ? ' AND x.existencia > 0' : '') . ' ORDER BY p.nombre');
}

/** Saca de la farmacia y lo carga a la cuenta: dat_ctapac 'P' (Hospitalaria, item) o 'PC' (Quirófano, material_ceye), como SIMA. Regresa el id del cargo. */
function surtir_producto(int $atencion_id, int $producto_id, float $cantidad, int $almacen_id, ?float $precio = null, string $origen = 'farmacia'): int
{
    $at = cuenta_abierta($atencion_id);
    $almacen_id = $almacen_id === 2 ? 2 : 1;
    $p = farmacia_producto(farmacia_catalogo($almacen_id), $producto_id);
    if (!$p || !$p['activo']) throw new RuntimeException('El medicamento o material no existe o está inactivo.');
    if ($cantidad < 1 || $cantidad > 9999 || floor($cantidad) != $cantidad) throw new RuntimeException('La cantidad debe ser un número entero.');
    $hay = farmacia_existencia($producto_id, $almacen_id);
    if ($hay < $cantidad) throw new RuntimeException('No hay suficiente ' . $p['texto'] . ' en ' . ALMACENES[$almacen_id]['nombre'] . ': existencia ' . $hay . '.');
    $precio = $precio ?? precio_producto($p, $at['aseguradora_id'] ? (int) $at['aseguradora_id'] : null);
    $cargo_id = insertar_cargo(['atencion_id' => $atencion_id, 'prod_serv' => $almacen_id === 2 ? 'PC' : 'P', 'insumo' => $producto_id, 'cantidad' => (int) $cantidad, 'precio_unitario' => $precio,
                                'centro_cto' => $almacen_id === 2 ? 'CEYE' : 'FARMACIA', 'medt' => mb_substr(mb_strtoupper($origen), 0, 50)]);
    farmacia_sacar($producto_id, $almacen_id, (int) $cantidad, 'PACIENTE', 'ATENCION ' . $atencion_id . ' · CARGO ' . $cargo_id);
    return $cargo_id;
}

/** Al cancelar un cargo de farmacia, lo surtido regresa al inventario de donde salió. */
function devolver_inventario(int $cargo_id): void
{
    $h = fila('SELECT * FROM historial_salidas WHERE referencia LIKE ? AND cantidad > 0 ORDER BY id_salida DESC LIMIT 1', ['%CARGO ' . $cargo_id]);
    if (!$h) return;
    $t = str_starts_with($h['tipo_salida'], 'CEYE') ? 'stock_ceye' : 'stock';
    q("UPDATE $t SET stock_qty = stock_qty + ?, stock_devoluciones = stock_devoluciones + ? WHERE stock_id = ?", [$h['cantidad'], $h['cantidad'], $h['stock_id']]);
    q("INSERT INTO historial_salidas (item_id, stock_id, cantidad, tipo_salida, referencia, fecha, id_usuario) VALUES (?, ?, ?, ?, ?, NOW(), ?)",
      [$h['item_id'], $h['stock_id'], -$h['cantidad'], ($t === 'stock_ceye' ? 'CEYE · ' : '') . 'DEVOLUCION', 'CANCELACION CARGO ' . $cargo_id, usuario_actual()['id']]);
}

/** Cierra la cuenta (cta_pagada con cta_cerrada = 'SI' y dat_ingreso.valida = 'SI', como SIMA): saldo en cero y paciente dado de alta. */
function cerrar_cuenta(int $atencion_id): void
{
    $at = cuenta_abierta($atencion_id);
    if ($at['estado'] === 'activa') throw new RuntimeException('El paciente sigue internado. Primero se da de alta en el Censo.');
    $s = fila('SELECT * FROM ' . T_SALDOS . ' x WHERE atencion_id = ?', [$atencion_id]);
    if (abs((float) $s['saldo']) > 0.009) throw new RuntimeException('La cuenta tiene saldo de ' . dinero($s['saldo']) . '. Debe quedar en $0.00 para cerrarla.');
    $formas = implode(', ', array_column(filas('SELECT DISTINCT banco FROM ' . T_PAGOS . ' x WHERE atencion_id = ? AND cancelado = 0', [$atencion_id]), 'banco'));
    $id = valor('SELECT id_cta_pag FROM cta_pagada WHERE id_atencion = ? ORDER BY id_cta_pag DESC LIMIT 1', [$atencion_id]);
    if ($id) q("UPDATE cta_pagada SET diferencia = 0, total = ?, total_noiva = ?, t_pago = ?, fecha_cierre = NOW(), id_usua = ?, cta_cerrada = 'SI' WHERE id_cta_pag = ?",
               [$s['cargos'], $s['subtotal'], mb_substr($formas, 0, 50), usuario_actual()['id'], $id]);
    else q("INSERT INTO cta_pagada (id_atencion, diferencia, total, total_noiva, coaseguro, t_pago, fecha_cierre, id_usua, cta_cerrada) VALUES (?, 0, ?, ?, 0, ?, NOW(), ?, 'SI')",
           [$atencion_id, $s['cargos'], $s['subtotal'], mb_substr($formas, 0, 50), usuario_actual()['id']]);
    q("UPDATE dat_ingreso SET valida = 'SI', activo = 'NO' WHERE id_atencion = ?", [$atencion_id]);
    auditar('cuenta.cerrar', 'cta_pagada', $atencion_id, ['registro' => 'Atención ' . $atencion_id, 'total' => $s['cargos']]);
}

/** Reabre la cuenta (queda constancia en control_ctas_reab, como SIMA). */
function reabrir_cuenta(int $atencion_id, string $motivo): void
{
    if (mb_strlen(trim($motivo)) < 10) throw new RuntimeException('Escribe por qué se reabre la cuenta (mínimo 10 letras).');
    $pac = (string) valor("SELECT CONCAT(p.nom_pac, ' ', p.papell, ' ', p.sapell) FROM dat_ingreso i JOIN paciente p ON p.Id_exp = i.Id_exp WHERE i.id_atencion = ?", [$atencion_id]);
    q("UPDATE cta_pagada SET cta_cerrada = 'NO' WHERE id_atencion = ?", [$atencion_id]);
    q("UPDATE dat_ingreso SET valida = 'NO' WHERE id_atencion = ?", [$atencion_id]);
    q('INSERT INTO control_ctas_reab (id_usua, id_atencion, nompac, fecha, motivo) VALUES (?, ?, ?, NOW(), ?)', [usuario_actual()['id'], $atencion_id, mb_substr($pac, 0, 100), mb_substr($motivo, 0, 255)]);
    auditar('cuenta.reabrir', 'cta_pagada', $atencion_id, ['registro' => 'Atención ' . $atencion_id, 'motivo' => $motivo]);
}

/** Camas disponibles agrupadas por área (para los select). */
function camas_disponibles(): array
{
    $g = [];
    foreach (filas("SELECT c.id, c.numero, c.estado, a.nombre AS area FROM " . T_CAMAS . " c JOIN " . T_AREAS . " a ON a.id = c.area_id
                     WHERE c.activo = 1 AND c.estado IN ('libre','lista') ORDER BY a.orden, c.numero") as $c) {
        $g[$c['area']][$c['id']] = $c['numero'] . ($c['estado'] === 'lista' ? ' (lista)' : '');
    }
    return $g;
}

function medicos_activos(): array
{
    return filas("SELECT u.id, TRIM(CONCAT(IFNULL(CONCAT(u.titulo, ' '), ''), u.nombre, ' ', u.apellidos)) AS nombre
                    FROM " . SQL_USUARIOS . " u JOIN " . SQL_ROLES . " r ON r.id = u.rol_id WHERE u.activo = 1 AND r.clave IN ('medico', 'medico_guardia') ORDER BY u.nombre");
}

/* ======================================================= Catálogos para los formularios */

function entidades_lista(): array
{
    return filas("SELECT clave, nombre, clave_curp FROM " . T_ENTIDADES . " x_T_ENTIDADES WHERE clave BETWEEN '01' AND '32' ORDER BY nombre");
}
function opciones(string $tipo): array
{
    // Catálogos simples de SIMA: especialidad (cat_espec) y dieta (cat_dietas)
    if ($tipo === 'especialidad') return array_column(filas("SELECT id_espec AS id, espec AS nombre FROM cat_espec WHERE espec_activo = 'SI' ORDER BY espec"), 'nombre', 'id');
    if ($tipo === 'dieta') return array_column(filas("SELECT id_dieta AS id, dieta AS nombre FROM cat_dietas WHERE dieta_activo = 'SI' ORDER BY dieta"), 'nombre', 'id');
    return [];
}
/** Catálogo oficial [id => nombre], agrupado por "grupo" si se pide. */
function catalogo_oficial(string $catalogo, bool $agrupar = false): array
{
    $orden = $catalogo === 'nacionalidad' ? "clave = '223' DESC, nombre" : 'grupo, nombre';
    $r = [];
    foreach (filas("SELECT id, clave, nombre, grupo FROM " . T_CATALOGOS . " x_T_CATALOGOS WHERE catalogo = ? ORDER BY $orden", [$catalogo]) as $x) {
        if ($agrupar) $r[$x['grupo'] ?? ''][$x['id']] = $x['nombre']; else $r[$x['id']] = $x['nombre'];
    }
    return $r;
}
/** Grados de escolaridad con cuántas formaciones tiene cada uno. */
function escolaridades_catalogo(): array
{
    $r = [];
    foreach (filas("SELECT JSON_EXTRACT(extra, '$.grado') AS grado, COUNT(*) AS n FROM " . T_CATALOGOS . " x_T_CATALOGOS WHERE catalogo = 'formacion' GROUP BY grado ORDER BY grado = 0, grado + 0") as $x) {
        $g = (int) $x['grado'];
        $r[$g] = [ESCOLARIDADES[$g] ?? ('Grado ' . $g), (int) $x['n']];
    }
    return $r;
}

function encabezado_hoja(): string
{
    return '<header class="hoja__encabezado">'
        . '<img src="' . e(imagen_sistema('pdf_izquierda', 'assets/img/pdf-izquierda.png')) . '" alt="Médica Dulce Nombre">'
        . '<div class="hoja__centro"><img src="' . e(imagen_sistema('pdf_centro', 'assets/img/pdf-centro.png')) . '" alt="Médica Dulce Nombre · dirección y teléfono"></div>'
        . '<img src="' . e(imagen_sistema('pdf_derecha', 'assets/img/pdf-derecha.png')) . '" alt="Responsable sanitario">'
        . '</header>';
}
