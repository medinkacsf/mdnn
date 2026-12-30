<?php
// =====================================================================
//  COMÚN A LOS MÓDULOS CLÍNICOS (Médico, Enfermería, Expediente, Agendas,
//  Laboratorio e Imagen). Funciones del MDN original que usan esas pantallas,
//  adaptadas a la base nueva.
// =====================================================================

use App\Support\MatrizPermisos;

/* ------------------------------------------------------------ Estructura de la página */

/**
 * Empieza una pantalla con menú lateral. Lo que se imprime hasta layout_fin() es el contenido;
 * lo pone dentro del diseño de Laravel App\Support\PaginaPhp.
 */
function layout_inicio(string $titulo, string $activo = '', ?array $paciente = null, bool $portada = false): void
{
    $GLOBALS['mdn_layout'] = [
        'titulo' => $titulo, 'activo' => $activo, 'portada' => $portada,
        'compacto' => !empty($GLOBALS['menu_compacto']),
        'paciente_activo' => $paciente ? ['nombre' => $paciente['paciente'] ?? '', 'cama' => $paciente['cama'] ?? null, 'expediente' => $paciente['expediente'] ?? ''] : null,
    ];
    ob_start();
}

function layout_fin(): void
{
    if (!isset($GLOBALS['mdn_layout'])) return;
    $GLOBALS['mdn_layout']['contenido'] = ob_get_clean();
}

/** La sesión la exige la ruta; regresa el usuario como arreglo. */
function requiere_login(): array
{
    return usuario_actual();
}

/** Fecha y menú del usuario (arriba a la derecha). */
function pastilla_usuario(): string
{
    return view('partes.pastilla')->render();
}

/** Para documentos de impresión que arman su propia página completa. */
function etiqueta_html(?array $u): string
{
    return '<html lang="es" data-tema="' . e($u['tema'] ?? 'auto') . '" style="--primario:' . e($u['color_principal'] ?? '#1F63E0') . '">';
}

function cabeza_html(string $titulo): string
{
    return '<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>' . e($titulo) . ' · ' . e(config('app.name')) . '</title>
<meta name="mdn-base" content="' . e(url('/')) . '/">
<meta name="mdn-csrf" content="' . e(csrf_token()) . '">
<link rel="icon" href="' . asset('assets/img/favicon.png') . '">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="' . asset('assets/css/app.css') . '?v=31">
</head>';
}

/* ------------------------------------------------------------ Datos del paciente */

/** Columnas de signos_vitales con los nombres cortos que usan las pantallas. */
const SQL_SIGNOS = 'id, atencion_id, tomado_en, area, presion_sistolica AS ta_sistolica, presion_diastolica AS ta_diastolica, frecuencia_cardiaca AS fc,
    frecuencia_respiratoria AS fr, temperatura, saturacion_oxigeno AS spo2, peso, talla, glucosa, dolor AS dolor_eva, usuario_id, creado_en';

/** Datos de una atención con su paciente y cama (el "paciente activo"). */
function atencion_contexto(int $atencion_id): ?array
{
    return fila(
        "SELECT at.id AS atencion_id, at.tipo, at.estado, at.ingreso_en, at.alta_en, at.motivo,
                p.id AS paciente_id, p.expediente, p.nombre, p.primer_apellido, p.segundo_apellido,
                CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')) AS paciente,
                p.fecha_nacimiento, p.sexo, at.alergias,
                c.numero AS cama, ar.nombre AS area,
                DATEDIFF(CURDATE(), DATE(at.ingreso_en)) + 1 AS dia_estancia,
                CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos) AS medico,
                at.aseguradora
           FROM " . T_ATENCIONES . " at
           JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
           LEFT JOIN " . T_CAMAS . " c ON c.atencion_id = at.id
           LEFT JOIN " . T_AREAS . " ar ON ar.id = c.area_id
           LEFT JOIN " . SQL_USUARIOS . " m ON m.id = at.medico_tratante_id
          WHERE at.id = ?",
        [$atencion_id]
    );
}

function ultimos_signos(int $atencion_id): ?array
{
    return fila('SELECT ' . SQL_SIGNOS . ' FROM ' . T_SIGNOS . ' x_T_SIGNOS WHERE atencion_id = ? ORDER BY tomado_en DESC LIMIT 1', [$atencion_id]);
}

/* ------------------------------------------------------------ Permisos de notas */

/** ¿Puede escribir al menos un tipo de nota? */
function puede_alguna_nota(string $accion = 'crear'): bool
{
    $u = auth()->user();
    if (!$u) return false;
    if (\App\Support\Permisos::esAdmin($u)) return true;
    foreach (\App\Support\Permisos::deUsuario($u) as $p) if (str_starts_with($p, 'nota.') && str_ends_with($p, '.' . $accion)) return true;
    return false;
}

/** Texto para mensajes: "la nota de evolución". */
function nombre_nota(array $tipo): string
{
    return mb_strtolower(MatrizPermisos::NOTAS[$tipo['clave'] ?? ''] ?? ($tipo['nombre'] ?? 'esta nota'));
}

/* ------------------------------------------------------------ Registros de enfermería (registros_clinicos)
   Soluciones, dispositivos, valoraciones, textiles, monitoreo, partograma y aviso de alta se guardan en
   una sola tabla con sus datos en JSON. rc_vista() da una subconsulta con las columnas de siempre para
   que las pantallas lean igual que antes. */

const RC_CAMPOS = [
    'enf_soluciones'   => ['indicacion_id', 'solucion', 'inicio_en', 'ml_hora', 'termino_en', 'tipo_cateter', 'volumen_total', 'pvc'],
    'enf_dispositivos' => ['dispositivo', 'calibre', 'sitio', 'instalado_en', 'instalo', 'cambio_programado', 'retirado_en', 'observaciones'],
    'enf_valoraciones' => ['glasgow', 'riesgo_caidas', 'escala_caidas', 'norton'],
    'enf_textiles'     => ['material', 'inicio', 'dentro', 'fuera'],
    'enf_monitoreo'    => ['tipo', 'valor', 'observaciones'],
    'partograma'       => ['dilatacion_cm', 'borramiento_pct', 'altura_presentacion', 'contracciones_10min', 'duracion_contraccion', 'fcf',
                           'ta_sistolica', 'ta_diastolica', 'pulso', 'temperatura', 'membranas', 'liquido_amniotico', 'oxitocina', 'observaciones'],
    'avisos_alta'      => ['nota_egreso_id', 'motivo', 'fecha_prevista', 'observaciones', 'estado', 'cancelado_por', 'cancelado_en'],
];

/** Subconsulta "(SELECT …) [AS alias]" con las columnas del registro como si fuera su propia tabla. */
function rc_vista(string $tipo, ?string $alias = null): string
{
    $cols = ["r.id", "r.atencion_id", "r.area", "r.registrado_para", "r.registrado_para AS registrado_en", "r.usuario_id", "r.usuario_id AS medico_id",
             "r.creado_en", "r.anulado", "r.anulado_por", "r.motivo_anulado"];
    foreach (RC_CAMPOS[$tipo] as $c) $cols[] = "JSON_UNQUOTE(JSON_EXTRACT(r.datos, '$.$c')) AS `$c`";
    if ($tipo === 'enf_valoraciones') $cols[] = "JSON_EXTRACT(r.datos, '$.datos') AS datos";
    return '(SELECT ' . implode(', ', $cols) . " FROM registros_clinicos r WHERE r.tipo = '$tipo')" . ($alias ? " AS $alias" : '');
}

/** Guarda un registro. $datos: campos de RC_CAMPOS (los vacíos no se guardan). Regresa el id. */
function rc_insertar(int $atencion_id, string $tipo, array $datos, ?string $para = null, ?string $area = null, ?int $usuario_id = null): int
{
    $datos = array_filter($datos, fn ($v) => $v !== null && $v !== '');
    q('INSERT INTO registros_clinicos (atencion_id, tipo, area, registrado_para, datos, usuario_id) VALUES (?, ?, ?, ?, ?, ?)',
      [$atencion_id, $tipo, $area, $para ?: date('Y-m-d H:i:s'), json_encode($datos ?: new stdClass(), JSON_UNESCAPED_UNICODE), $usuario_id ?? usuario_actual()['id']]);
    return ultimo_id();
}

/** Cambia campos del JSON de un registro (null lo quita). */
function rc_actualizar(int $id, array $datos): void
{
    $r = fila('SELECT datos FROM registros_clinicos WHERE id = ?', [$id]);
    if (!$r) return;
    $d = json_decode($r['datos'], true) ?: [];
    foreach ($datos as $k => $v) { if ($v === null || $v === '') unset($d[$k]); else $d[$k] = $v; }
    q('UPDATE registros_clinicos SET datos = ? WHERE id = ?', [json_encode($d ?: new stdClass(), JSON_UNESCAPED_UNICODE), $id]);
}

/** Aviso de alta vigente de una atención (o null). */
function aviso_alta(int $atencion_id): ?array
{
    // Alta médica de SIMA: tabla alta + dat_ingreso.alta_med = 'SI' (Administrativo da después el alta administrativa)
    return fila("SELECT al.id_alta AS id, al.alta_por AS motivo, TIMESTAMP(al.fech_alta, al.hor_alta) AS fecha_prevista, NULLIF(al.obs_med, '') AS observaciones,
                        COALESCE(al.fecha_altamed, TIMESTAMP(al.fech_alta, al.hor_alta)) AS creado_en, al.id_usua AS medico_id, 'activo' AS estado
                   FROM alta al JOIN dat_ingreso i ON i.id_atencion = al.id_atencion
                  WHERE al.id_atencion = ? AND i.alta_med = 'SI' ORDER BY al.id_alta DESC LIMIT 1", [$atencion_id]);
}

/* ------------------------------------------------------------ Farmacia: las funciones están en app/Dominio/farmacia.php */

function cantidad_txt($n): string
{
    return rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
}

/** Signos con nombres cortos y prefijo de tabla (para consultas con JOIN). */
function sql_signos(string $t): string
{
    return "$t.id, $t.atencion_id, $t.tomado_en, $t.area, $t.presion_sistolica AS ta_sistolica, $t.presion_diastolica AS ta_diastolica, $t.frecuencia_cardiaca AS fc,
            $t.frecuencia_respiratoria AS fr, $t.temperatura, $t.saturacion_oxigeno AS spo2, $t.peso, $t.talla, $t.glucosa, $t.dolor AS dolor_eva, $t.usuario_id, $t.creado_en";
}

/** Clase de color del avatar según el sexo (M mujer, H hombre, I intersexual). */
function sexo_css(?string $s): string
{
    return ['M' => 'f', 'H' => 'm'][$s ?? ''] ?? 'x';
}

/** Nombre corto del formulario → columna de signos_vitales. */
const SIGNOS_COLUMNAS = ['ta_sistolica' => 'presion_sistolica', 'ta_diastolica' => 'presion_diastolica', 'fc' => 'frecuencia_cardiaca',
    'fr' => 'frecuencia_respiratoria', 'spo2' => 'saturacion_oxigeno', 'dolor_eva' => 'dolor'];
