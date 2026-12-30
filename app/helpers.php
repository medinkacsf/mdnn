<?php
// Funciones de apoyo para las vistas (fechas, dinero, íconos…), las mismas del MDN en PHP.

/* ----------------------------------------------------------- Fechas */
if (!defined('MESES')) define('MESES', ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']);
if (!defined('DIAS')) define('DIAS', ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb']);

if (!function_exists('fecha_corta')) {
function fecha_corta($f): string
{
    if (!$f) return '';
    $t = $f instanceof \DateTimeInterface ? $f->getTimestamp() : strtotime((string) $f);
    return date('d/m/Y', $t);
}
}

if (!function_exists('fecha_hora')) {
function fecha_hora($f): string
{
    if (!$f) return '';
    $t = $f instanceof \DateTimeInterface ? $f->getTimestamp() : strtotime((string) $f);
    $hoy = date('Y-m-d');
    if (date('Y-m-d', $t) === $hoy) return 'Hoy ' . date('H:i', $t);
    if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) return 'Ayer ' . date('H:i', $t);
    return date('d/m H:i', $t);
}
}

/** Fecha y hora completas (para documentos impresos y cuentas). */
if (!function_exists('fecha_hora_completa')) {
function fecha_hora_completa($f): string
{
    return $f ? date('d/m/Y H:i', $f instanceof \DateTimeInterface ? $f->getTimestamp() : strtotime((string) $f)) : '';
}
}

if (!function_exists('hora')) {
function hora($f): string
{
    return $f ? date('H:i', $f instanceof \DateTimeInterface ? $f->getTimestamp() : strtotime((string) $f)) : '';
}
}

if (!function_exists('fecha_larga_hoy')) {
function fecha_larga_hoy(): string
{
    $t = time();
    return DIAS[(int) date('w', $t)] . ' ' . date('j', $t) . ' de ' . MESES[(int) date('n', $t) - 1] . ' · ' . date('g:i a', $t);
}
}

if (!function_exists('edad')) {
function edad($nacimiento): string
{
    if (!$nacimiento) return '';
    return (string) (new DateTime($nacimiento instanceof \DateTimeInterface ? $nacimiento->format('Y-m-d') : $nacimiento))->diff(new DateTime('today'))->y;
}
}

if (!function_exists('dinero')) {
function dinero($n): string
{
    return '$' . number_format((float) $n, 2);
}
}

if (!function_exists('iniciales')) {
function iniciales(string $nombre, string $apellidos = ''): string
{
    return mb_strtoupper(mb_substr($nombre, 0, 1) . mb_substr($apellidos, 0, 1));
}
}

if (!function_exists('sexo_texto')) {
function sexo_texto(?string $s): string
{
    return ['H' => 'Hombre', 'M' => 'Mujer', 'I' => 'Intersexual'][$s] ?? (string) $s;
}
}

/* ------------------------------------------------ Dispositivo e IP */
/** Convierte el "user agent" del navegador en algo legible: Chrome · Windows · Computadora */
if (!function_exists('describir_dispositivo')) {
function describir_dispositivo(?string $ua): array
{
    $ua = (string) $ua;
    if ($ua === '') return ['texto' => 'Desconocido', 'tipo' => 'computadora', 'navegador' => 'Desconocido', 'so' => 'Desconocido'];
    $nav = match (true) {
        str_contains($ua, 'Edg/')                              => 'Edge',
        str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
        str_contains($ua, 'SamsungBrowser')                     => 'Samsung Internet',
        str_contains($ua, 'Firefox/')                           => 'Firefox',
        str_contains($ua, 'Chrome/')                            => 'Chrome',
        str_contains($ua, 'Safari/')                            => 'Safari',
        default                                                 => 'Otro navegador',
    };
    $so = match (true) {
        str_contains($ua, 'Windows')                            => 'Windows',
        str_contains($ua, 'iPhone')                             => 'iPhone',
        str_contains($ua, 'iPad')                               => 'iPad',
        str_contains($ua, 'Android')                            => 'Android',
        str_contains($ua, 'Mac OS X')                           => 'Mac',
        str_contains($ua, 'Linux')                              => 'Linux',
        default                                                 => 'otro sistema',
    };
    $tipo = match (true) {
        str_contains($ua, 'iPad') || (str_contains($ua, 'Android') && !str_contains($ua, 'Mobile')) => 'tableta',
        str_contains($ua, 'Mobile') || str_contains($ua, 'iPhone')                                  => 'celular',
        default                                                                                     => 'computadora',
    };
    return ['texto' => "$nav · $so", 'tipo' => $tipo, 'navegador' => $nav, 'so' => $so];
}
}

if (!function_exists('ip_legible')) {
function ip_legible(?string $ip): string
{
    if (!$ip) return '—';
    return in_array($ip, ['127.0.0.1', '::1'], true) ? $ip . ' (este equipo)' : $ip;
}
}

/* ------------------------------------------------------------ Íconos */
// Íconos de línea (SVG) para no depender de librerías externas.
if (!function_exists('icono')) {
function icono(string $nombre): string
{
    static $p = [
        'inicio'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'cama'       => '<path d="M3 18V7M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="2"/>',
        'pacientes'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a5 5 0 0 1 3.5 6"/>',
        'agenda'     => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'farmacia'   => '<rect x="4" y="7" width="16" height="14" rx="2"/><path d="M9 7V4h6v3M12 11v6M9 14h6"/>',
        'estudios'   => '<path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 2 3h10a2 2 0 0 0 2-3l-5-9V3"/>',
        'caja'       => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/>',
        'config'     => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
        'buscar'     => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
        'campana'    => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/>',
        'paleta'     => '<path d="M12 3a9 9 0 1 0 0 18c1 0 1.5-.8 1.5-1.5 0-1.2-1-1.5-1-2.5s.8-1.5 2-1.5H17a4 4 0 0 0 4-4c0-4.7-4-8.5-9-8.5z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="15" cy="7" r="1"/>',
        'salir'      => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H4"/>',
        'menu'       => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'atras'      => '<path d="M15 6l-6 6 6 6"/>',
        'mas'        => '<path d="M12 5v14M5 12h14"/>',
        'flecha'     => '<path d="M5 12h12M13 6l6 6-6 6"/>',
        'reloj'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'nota'       => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        'alerta'     => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.5"/>',
        'usuario'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'candado'    => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'corazon'    => '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
        'escudo'     => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        'imprimir'   => '<path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><rect x="6" y="14" width="12" height="7"/>',
        'signos'     => '<path d="M3 12h4l2-6 4 12 2-6h6"/>',
        'pesos'      => '<path d="M12 3v18M17 7H9.5a3 3 0 0 0 0 6h5a3 3 0 0 1 0 6H6"/>',
        'casa'       => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
        'abajo'      => '<path d="M6 9l6 6 6-6"/>',
        'cama-mas'   => '<path d="M3 19V8M3 15h18v4M21 15v-2a3 3 0 0 0-3-3h-6v5"/><circle cx="7" cy="12" r="2"/><path d="M17 2v5M14.5 4.5h5"/>',
        'escudo-cruz'=> '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M12 8.5v7M8.5 12h7"/>',
        'grupo'      => '<circle cx="12" cy="8" r="3.2"/><path d="M6 20a6 6 0 0 1 12 0"/><circle cx="5" cy="10" r="2.3"/><circle cx="19" cy="10" r="2.3"/><path d="M1.5 18a4 4 0 0 1 4.5-3.8M22.5 18a4 4 0 0 0-4.5-3.8"/>',
        'personal'   => '<circle cx="12" cy="7" r="4"/><path d="M10 7h4M12 5v4M4 21a8 8 0 0 1 16 0"/>',
        'estetoscopio'=> '<path d="M6 3v6a5 5 0 0 0 10 0V3"/><path d="M11 14v2a4 4 0 0 0 8 0v-2"/><circle cx="19" cy="12" r="2"/>',
        'lista'      => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/>',
        'cubiertos'  => '<path d="M7 3v8M5 3v5a2 2 0 0 0 4 0V3M7 11v10M17 3c-2 2-2 6 0 8v10"/>',
        'medico'     => '<circle cx="12" cy="7" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/><path d="M9 15v3a3 3 0 0 0 6 0v-3"/>',
        'imagen'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
        'descargar'  => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
        'lapiz'      => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M14 6l4 4"/>',
        'subir'      => '<path d="M12 20V9M7 14l5-5 5 5M5 4h14"/>',
        'bajar'      => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
        'regresar'   => '<path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
        'dinero'     => '<path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'maletin'    => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 12h18"/>',
        'cubo'       => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/>',
        'cartera'    => '<path d="M4 7a2 2 0 0 1 2-2h11v4"/><rect x="4" y="9" width="16" height="11" rx="2"/><path d="M16 14.5h2"/>',
        'bandeja'    => '<path d="M3 13h5l1.5 3h5L16 13h5"/><path d="M5 5h14l2 8v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-6z"/>',
        'devolver'   => '<path d="M4 4v6h6"/><path d="M5.5 15a8 8 0 1 0 1.9-8.4L4 10"/>',
        'carrito'    => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a1 1 0 0 0 1 .8h9.5a1 1 0 0 0 1-.8L21 7H6"/>',
        'enviar'     => '<path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/>',
        'basura'     => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-13M9 7V4h6v3"/>',
        'check'      => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'recibo'     => '<path d="M6 2h12v20l-3-2-3 2-3-2-3 2z"/><path d="M9 7h6M9 11h6M9 15h4"/>',
        'computadora'=> '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        'celular'    => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
        'tableta'    => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M11 17h2"/>',
        'ambulancia' => '<path d="M2 16V7a1 1 0 0 1 1-1h11v10M14 9h4l4 4v3h-2M10 16H6"/><circle cx="8" cy="17" r="2"/><circle cx="18" cy="17" r="2"/><path d="M8 8.5v4M6 10.5h4"/>',
        'bisturi'    => '<path d="M3 21l8-8"/><path d="M11 13c2.5-4.5 6.5-8.6 10-10-1.2 4.6-4.8 9-9 11.6z"/>',
        'ojo'        => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'llave'      => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
        'microscopio'=> '<path d="M6 18h8M3 22h18M14 22a7 7 0 1 0 0-14h-1"/><path d="M9 14h2M9 12a2 2 0 0 1-2-2V6h6v4a2 2 0 0 1-2 2zM12 6V3a1 1 0 0 0-1-1H9a1 1 0 0 0-1 1v3"/>',
        'gota'       => '<path d="M12 3s6 6.4 6 11a6 6 0 0 1-12 0c0-4.6 6-11 6-11z"/>',
        'huella'     => '<path d="M12 11v3a8 8 0 0 1-2 5M8 8.5A5 5 0 0 1 17 11v2M5 12a7 7 0 0 1 12.5-4.3M15 15a12 12 0 0 1-1 4M19 12v1a15 15 0 0 1-.5 3.5"/>',
        'usuario-mas'=> '<circle cx="11" cy="8" r="4"/><path d="M3 21a8 8 0 0 1 13-6.2M19 15v6M16 18h6"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true">' . ($p[$nombre] ?? '') . '</svg>';
}
}

/* ------------------------------------------------------------ Laravel */
if (!function_exists('avisar')) {
/** Mensaje para la siguiente pantalla: ok, aviso, peligro, info. */
function avisar(string $tipo, string $texto): void
{
    $a = session('avisos', []);
    $a[] = ['tipo' => $tipo, 'texto' => $texto];
    session()->flash('avisos', $a);
}
}

if (!function_exists('nombre_usuario')) {
/** "Dra. Laura Castillo Reyes" */
function nombre_usuario($u): string
{
    if (!$u) return '';
    $u = is_array($u) ? (object) $u : $u;
    return trim(($u->titulo ? $u->titulo . ' ' : '') . $u->nombre . ' ' . $u->apellidos);
}
}

if (!function_exists('imagen_sistema')) {
/**
 * Imagen configurable (logos, encabezados de PDF) o la de fábrica.
 * Las cambiadas en Configuración › Imágenes viven en la tabla img_sistema (longblob) de la base anterior.
 */
function imagen_sistema(string $clave, string $porDefecto): string
{
    static $tam = null;
    $col = IMAGENES_SISTEMA[$clave][2] ?? null;
    if (!$col) return asset($porDefecto);
    try {
        $tam ??= (array) (\Illuminate\Support\Facades\DB::selectOne('SELECT ' . implode(', ', array_map(fn ($i) => "LENGTH({$i[2]}) AS {$i[2]}", IMAGENES_SISTEMA))
            . ' FROM img_sistema ORDER BY id_simg LIMIT 1') ?? []);
    } catch (\Throwable) { $tam = []; }
    return ($tam[$col] ?? 0) > 100 ? url('sistema/imagen/' . $clave) . '?v=' . $tam[$col] : asset($porDefecto);
}
}

/* ------------------------------------------------------------ Tablas de la base anterior con nombres claros
 * Subconsultas para LEER (FROM / JOIN) las tablas de SIMA con los nombres que usan las pantallas.
 * MySQL las une a la consulta principal, así que no hay costo extra. Para escribir se usan las tablas reales.
 */
if (!defined('SQL_USUARIOS')) {
    /** reg_usuarios */
    define('SQL_USUARIOS', "(SELECT id_usua AS id, usuario, nombre, TRIM(CONCAT(papell, ' ', sapell)) AS apellidos, papell, sapell, NULLIF(pre, '') AS titulo,
        id_rol AS rol_id, id_espec AS especialidad_id, (u_activo = 'SI') AS activo, ultimo_acceso AS ultimo_acceso_en, (LENGTH(img_perfil) > 100) AS foto,
        (LENGTH(firma) > 100) AS firma, cedp AS cedula, cargp AS funcion, email AS correo, tel AS telefono, curp_u AS curp,
        NULLIF(fecnac, '0000-00-00') AS fecha_nacimiento, debe_cambiar_password, NULL AS creado_en FROM reg_usuarios)");
    /** rol + seg_rol_config (es_sistema = acceso total) */
    define('SQL_ROLES', "(SELECT r.id_rol AS id, IFNULL(r.clave, CONCAT('rol_', r.id_rol)) AS clave, r.rol AS nombre, IFNULL(r.color, '#5A6383') AS color, r.descripcion,
        IFNULL(c.activo, 1) AS activo, IFNULL(c.acceso_total, 0) AS es_sistema FROM rol r LEFT JOIN seg_rol_config c ON c.id_rol = r.id_rol)");
    /** auditoria */
    define('SQL_AUDITORIA', "(SELECT id_aud AS id, fecha AS creado_en, id_usua AS usuario_id, accion, tabla, registro AS registro_id, antes, despues, detalle, ip, dispositivo FROM auditoria)");
    /** seg_rol_permiso + seg_usuario_permiso con la clave del permiso. efecto: dar / quitar */
    define('SQL_PERMISOS', "(SELECT rp.id_rol AS rol_id, NULL AS usuario_id, p.clave AS permiso, 'dar' AS efecto FROM seg_rol_permiso rp JOIN seg_permisos p ON p.id_permiso = rp.id_permiso
        UNION ALL SELECT NULL, up.id_usua, p.clave, IF(up.tipo = 'permitir', 'dar', 'quitar') FROM seg_usuario_permiso up JOIN seg_permisos p ON p.id_permiso = up.id_permiso)");
}

/* Expediente clínico (tablas de SIMA) con los nombres que usan las pantallas de Médico y Enfermería */
if (!defined('T_PACIENTES')) {
    /** paciente. sexo: 'Mujer' → M, 'Hombre' → H */
    define('T_PACIENTES', "(SELECT Id_exp AS id, Id_exp AS expediente, curp, nom_pac AS nombre, papell AS primer_apellido, NULLIF(sapell, '') AS segundo_apellido,
        NULLIF(fecnac, '0000-00-00') AS fecha_nacimiento, CASE WHEN sexo LIKE 'M%' THEN 'M' WHEN sexo LIKE 'H%' THEN 'H' ELSE 'I' END AS sexo,
        NULLIF(tip_san, '') AS tipo_sangre, NULLIF(edociv, '') AS estado_civil, NULLIF(ocup, '') AS ocupacion, NULLIF(tel, '') AS telefono, correo,
        dir AS domicilio, codigo_postal, NULLIF(religion, '') AS religion, NULLIF(resp, '') AS responsable, NULLIF(paren, '') AS responsable_parentesco,
        NULLIF(tel_resp, '') AS responsable_telefono, (IFNULL(p_activo, 'SI') <> 'NO') AS activo, fecha AS creado_en,
        (SELECT IF(UPPER(TRIM(IFNULL(i.alergias, ''))) IN ('', 'NINGUNA', 'NINGUNO', 'NEGADA', 'NEGADAS', 'NEGADO', 'NEGADOS', 'NO', 'N/A', 'NA', 'SIN ALERGIAS', 'NO REFIERE', 'PREGUNTADAS Y NEGADAS'), NULL, i.alergias) FROM dat_ingreso i WHERE i.Id_exp = paciente.Id_exp ORDER BY i.id_atencion DESC LIMIT 1) AS alergias FROM paciente)");
    /** dat_ingreso: una atención (hospitalización, urgencias, consulta…) */
    define('T_ATENCIONES', "(SELECT i.id_atencion AS id, i.Id_exp AS paciente_id,
        CASE WHEN i.area LIKE '%URGEN%' THEN 'urgencias' WHEN i.area LIKE '%OBSERV%' THEN 'observacion' WHEN i.area LIKE '%CONSULTA%' THEN 'consulta'
             WHEN i.area LIKE '%AMBUL%' THEN 'ambulatorio' WHEN i.area LIKE 'EXTERN%' THEN 'externo' ELSE 'hospitalizacion' END AS tipo,
        IF(i.alta_adm = 'SI' OR i.activo = 'NO', 'alta', 'activa') AS estado, i.aseg AS aseguradora, i.especialidad, i.id_usua AS medico_tratante_id,
        i.motivo_atn AS motivo, i.fecha AS ingreso_en, i.area AS area_texto, i.tipo_a, IF(UPPER(TRIM(IFNULL(i.alergias, ''))) IN ('', 'NINGUNA', 'NINGUNO', 'NEGADA', 'NEGADAS', 'NEGADO', 'NEGADOS', 'NO', 'N/A', 'NA', 'SIN ALERGIAS', 'NO REFIERE', 'PREGUNTADAS Y NEGADAS'), NULL, i.alergias) AS alergias,
        i.ubicacion, i.ubicacion_desde, i.alta_programada AS alta_programada_en, i.alta_programada_por,
        IF(i.alta_med = 'SI', TIMESTAMP(NULLIF(i.fecha_alt_med, '0000-00-00'), IFNULL(i.hora_alt_med, '00:00:00')), NULL) AS alta_medica_en,
        IF(i.alta_adm = 'SI', NULLIF(i.fec_egreso, '0000-00-00 00:00:00'), NULL) AS alta_en, NULLIF(i.motivo_alta, '') AS motivo_alta, i.edo_salud,
        (SELECT ca.id_aseg FROM cat_aseg ca WHERE ca.aseg = i.aseg LIMIT 1) AS aseguradora_id, i.id_usua2, i.id_usua3, i.id_usua4, i.id_usua5,
        IF(EXISTS (SELECT 1 FROM cta_pagada cp WHERE cp.id_atencion = i.id_atencion AND cp.cta_cerrada = 'SI'), 'cerrada', 'abierta') AS cuenta_estado,
        (SELECT MAX(cp.fecha_cierre) FROM cta_pagada cp WHERE cp.id_atencion = i.id_atencion) AS cuenta_cerrada_en, i.cajero AS cuenta_cerrada_por,
        i.cama AS tiene_cama, NULL AS especialidad_id, i.id_usua AS creado_por, i.fecha AS creado_en
        FROM dat_ingreso i)");
    /** Áreas = cat_camas.tipo */
    define('T_AREAS', "(SELECT tipo AS id, CASE tipo WHEN 'HOSPITALIZACIÓN' THEN 'Hospitalización' WHEN 'OBSERVACIÓN' THEN 'Urgencias y observación'
        WHEN 'TERAPIA INTENSIVA' THEN 'Terapia intensiva' WHEN 'CXC' THEN 'Quirófano' WHEN 'CUNEROS' THEN 'Cuneros' WHEN 'CONSULTA' THEN 'Consulta externa' ELSE tipo END AS nombre,
        MIN(piso) AS piso, FIELD(tipo, 'HOSPITALIZACIÓN', 'TERAPIA INTENSIVA', 'OBSERVACIÓN', 'CXC', 'CUNEROS', 'CONSULTA') AS orden, 1 AS activo FROM cat_camas GROUP BY tipo)");
    /** cat_camas. estado: libre, ocupada, lista, limpieza, mantenimiento */
    define('T_CAMAS', "(SELECT id, tipo AS area_id, CAST(num_cama AS CHAR) AS numero, piso, seccion, habitacion, LOWER(estatus) AS estado,
        NULLIF(id_atencion, 0) AS atencion_id, 1 AS activo, observacion FROM cat_camas)");
    /** signos_vitales */
    define('T_SIGNOS', "(SELECT id_sig AS id, id_atencion AS atencion_id,
        COALESCE(NULLIF(fecha_registro, '0000-00-00 00:00:00'), TIMESTAMP(fecha, CONCAT(LPAD(IFNULL(NULLIF(TRIM(hora), ''), '0'), 2, '0'), ':00:00'))) AS tomado_en,
        tipo AS area, NULLIF(TRIM(p_sistol), '') + 0 AS presion_sistolica, NULLIF(TRIM(p_diastol), '') + 0 AS presion_diastolica,
        NULLIF(TRIM(fcard), '') + 0 AS frecuencia_cardiaca, NULLIF(TRIM(fresp), '') + 0 AS frecuencia_respiratoria, NULLIF(TRIM(temper), '') + 0 AS temperatura,
        NULLIF(TRIM(satoxi), '') + 0 AS saturacion_oxigeno, NULLIF(peso, 0) AS peso, NULLIF(talla, 0) AS talla, NULL AS glucosa, NULLIF(TRIM(niv_dolor), '') + 0 AS dolor,
        id_usua AS usuario_id, fecha_registro AS creado_en FROM signos_vitales)");
    /** cat_diag (CIE-10). sexo H/M como en pacientes */
    define('T_CIE10', "(SELECT id_cie10 AS clave, diagnostico AS descripcion, CASE id_sex WHEN 'HOMBRE' THEN 'H' WHEN 'MUJER' THEN 'M' ELSE NULL END AS sexo,
        NULLIF(linf, '') AS edad_minima, NULLIF(lsup, '') AS edad_maxima, IF(activo = 'SI', vigente, 0) AS vigente FROM cat_diag)");
    /** diag_pac */
    define('T_DIAGNOSTICOS', "(SELECT id_diag AS id, id_atencion AS atencion_id, Id_exp AS paciente_id, NULLIF(id_cie10, '') AS cie10_clave, diag_paciente AS descripcion,
        IFNULL(NULLIF(tipo, ''), 'principal') AS tipo, nota, id_usua AS registrado_por, fecha AS creado_en FROM diag_pac)");
    /** Lo que antes era la vista v_mapa_camas */
    define('T_MAPA_CAMAS', "(SELECT c.id AS cama_id, c.numero, c.estado, c.piso AS piso_cama, c.seccion, ar.id AS area_id, ar.nombre AS area, ar.piso, ar.orden,
        a.id AS atencion_id, p.id AS paciente_id, p.expediente,
        CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')) AS paciente,
        TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) AS edad, p.sexo, a.alergias,
        DATEDIFF(CURDATE(), DATE(a.ingreso_en)) + 1 AS dia_estancia,
        CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos) AS medico
        FROM " . T_CAMAS . " c JOIN " . T_AREAS . " ar ON ar.id = c.area_id
        LEFT JOIN " . T_ATENCIONES . " a ON a.id = c.atencion_id AND a.estado = 'activa'
        LEFT JOIN " . T_PACIENTES . " p ON p.id = a.paciente_id
        LEFT JOIN " . SQL_USUARIOS . " m ON m.id = a.medico_tratante_id)");
    /* ---- Catálogos geográficos y NOM-024 (estados, municipios, cat_localidades, cat_codigos_postales, cat_nom024) */
    define('T_ENTIDADES', "(SELECT clave, nombre, id_edo, abrev AS clave_curp FROM estados)");
    /** Paciente con todos sus datos NOM-024 (para la ficha y el formulario de admisión) */
    define('T_PACIENTES_FICHA', "(SELECT p.id, p.expediente, p.curp, p.nombre, p.primer_apellido, p.segundo_apellido, p.fecha_nacimiento, p.sexo, p.tipo_sangre, p.estado_civil,
        p.ocupacion, p.telefono, p.correo, p.domicilio, p.codigo_postal, p.alergias, p.responsable AS responsable_nombre, p.responsable_parentesco, p.responsable_telefono,
        p.activo, p.creado_en, en.clave AS entidad_nacimiento_clave, en.nombre AS estado_nacimiento, er.clave AS entidad_residencia_clave, er.nombre AS estado_residencia,
        NULLIF(x.id_mun, 0) AS municipio_id, m.nombre_m AS municipio, NULLIF(x.id_loc, 0) AS localidad_id, IFNULL(l.nombre, NULLIF(x.loc, '')) AS localidad,
        NULLIF(x.colonia, '') AS colonia, (SELECT cp.id FROM cat_codigos_postales cp WHERE cp.cp = x.codigo_postal AND cp.asentamiento = x.colonia LIMIT 1) AS asentamiento_id,
        na.id AS nacionalidad_id, IFNULL(na.nombre, NULLIF(x.nac, '')) AS nacionalidad, re.id AS religion_id, IFNULL(re.nombre, NULLIF(x.religion, '')) AS religion,
        NULLIF(x.indigena, '') AS indigena, NULLIF(x.habla_lengua, '') AS habla_lengua_indigena, li.id AS lengua_indigena_id, IFNULL(li.nombre, NULLIF(x.l_indigena, '')) AS lengua_indigena,
        x.escolaridad, fo.id AS formacion_id, fo.nombre AS formacion, fo.clave AS formacion_clave
        FROM " . T_PACIENTES . " p JOIN paciente x ON x.Id_exp = p.id
        LEFT JOIN estados en ON en.id_edo = x.id_edo_nac LEFT JOIN estados er ON er.id_edo = x.id_edo LEFT JOIN municipios m ON m.id_mun = x.id_mun
        LEFT JOIN cat_localidades l ON l.id_loc = x.id_loc
        LEFT JOIN cat_nom024 na ON na.catalogo = 'nacionalidad' AND na.clave = x.cve_nacionalidad LEFT JOIN cat_nom024 re ON re.catalogo = 'religion' AND re.clave = x.cve_religion
        LEFT JOIN cat_nom024 li ON li.catalogo = 'lengua_indigena' AND li.clave = x.cve_lengua LEFT JOIN cat_nom024 fo ON fo.catalogo = 'formacion' AND fo.clave = x.cve_formacion)");
    /** cat_servicios con los nombres del catálogo de servicios */
    define('T_SERVICIOS', "(SELECT id_serv AS id, serv_cve AS clave, serv_desc AS nombre,
        CASE tipo WHEN '1' THEN 'laboratorio' WHEN '2' THEN 'imagen' WHEN '3' THEN 'hospitalario' WHEN '5' THEN 'banco_sangre' WHEN '6' THEN 'patologia' WHEN '7' THEN 'honorarios' ELSE 'otro' END AS tipo,
        NULLIF(grupo, '') AS grupo, serv_umed AS unidad, serv_costo AS precio_1, serv_costo2 AS precio_2, serv_costo3 AS precio_3, serv_costo4 AS precio_4,
        0.16 AS iva_tasa, NULLIF(codigo_sat, '') AS codigo_sat, (serv_activo = 'SI') AS activo FROM cat_servicios)");
    /** item (medicamentos y materiales) */
    define('T_PRODUCTOS', "(SELECT item_id AS id, item_code AS clave, item_name AS nombre, NULLIF(item_grams, '') AS concentracion, NULLIF(item_brand, '') AS contenido,
        item_price AS precio_1, item_price2 AS precio_2, item_price3 AS precio_3, item_price4 AS precio_4, item_cost AS costo, 0.16 AS iva_tasa,
        (controlado = 'SI') AS controlado, (activo = 'SI') AS activo, IF(grupo = 'MATERIALES', 'material', 'medicamento') AS tipo, item_min AS minimo, item_max AS maximo,
        reorden, item_type_id AS surte_id FROM item)");
    /* Materiales de quirófano / CEYE (material_ceye): catálogo propio de SIMA, mismas columnas que T_PRODUCTOS */
    define('T_MATERIALES', "(SELECT material_id AS id, material_codigo AS clave, material_nombre AS nombre, NULLIF(material_contenido, '') AS concentracion, NULLIF(material_fabricante, '') AS contenido,
        IFNULL(material_precio, 0) AS precio_1, material_precio2 AS precio_2, material_precio3 AS precio_3, material_precio4 AS precio_4, item_cost AS costo, 0.16 AS iva_tasa,
        (material_controlado = 'SI') AS controlado, (activo = 'SI') AS activo, IF(grupo = 'MEDICAMENTOS', 'medicamento', 'material') AS tipo, item_min AS minimo, item_max AS maximo,
        0 AS reorden, material_tipo AS surte_id FROM material_ceye)");
    define('T_MUNICIPIOS', "(SELECT m.id_mun AS id, e.clave AS entidad_clave, m.clave, m.nombre_m AS nombre FROM municipios m JOIN estados e ON e.id_edo = m.estado_id)");
    define('T_LOCALIDADES', "(SELECT id_loc AS id, id_mun AS municipio_id, clave, nombre FROM cat_localidades)");
    define('T_CODIGOS_POSTALES', "(SELECT id, cp AS codigo_postal, asentamiento, tipo AS tipo_asentamiento, id_mun AS municipio_id, ciudad FROM cat_codigos_postales)");
    define('T_CATALOGOS', "(SELECT id, catalogo, clave, nombre, grupo, extra, activo FROM cat_nom024)");

    /* ---- Cuentas: cargos (dat_ctapac), pagos (dat_financieros) y saldo, con las mismas reglas de precio que SIMA:
     *  S servicio  → precio del catálogo según la aseguradora (si es 0, el guardado en cta_tot) + IVA 16 %
     *  H honorarios → cta_tot sin IVA · P/PC producto → cta_tot + IVA 16 % · otro texto → concepto libre, cta_tot + IVA 16 % */
    define('T_CARGOS', "(SELECT x.*, ROUND(x.cantidad * x.precio_unitario, 2) AS subtotal, ROUND(x.cantidad * x.precio_unitario * x.iva_tasa, 2) AS iva,
        ROUND(x.cantidad * x.precio_unitario * (1 + x.iva_tasa), 2) AS total FROM (SELECT c.id_ctapac AS id, c.id_atencion AS atencion_id,
        IF(c.prod_serv IN ('S', 'H'), NULLIF(c.insumo, 0), NULL) AS servicio_id, IF(c.prod_serv IN ('P', 'PC'), NULLIF(c.insumo, 0), NULL) AS producto_id,
        CASE WHEN c.prod_serv = 'S' THEN IFNULL(sv.serv_desc, 'SERVICIO') WHEN c.prod_serv = 'H' THEN CONCAT('HONORARIOS · ', IFNULL(sv.serv_desc, ''))
             WHEN c.prod_serv = 'P' THEN TRIM(CONCAT(IFNULL(it.item_name, 'PRODUCTO'), ' ', IFNULL(it.item_grams, '')))
             WHEN c.prod_serv = 'PC' THEN TRIM(CONCAT(IFNULL(mc.material_nombre, 'MATERIAL'), ' ', IFNULL(mc.material_contenido, ''))) ELSE c.prod_serv END AS descripcion,
        c.cta_cant AS cantidad, ROUND(CASE WHEN c.prod_serv = 'S' THEN COALESCE(NULLIF(CASE IFNULL(ca.tip_precio, 1) WHEN 2 THEN sv.serv_costo2 WHEN 3 THEN sv.serv_costo3
             WHEN 4 THEN sv.serv_costo4 ELSE sv.serv_costo END, 0), c.cta_tot) ELSE c.cta_tot END, 2) AS precio_unitario,
        IF(c.prod_serv = 'H', 0, 0.16) AS iva_tasa,
        CASE WHEN c.prod_serv IN ('P', 'PC') THEN 'farmacia' WHEN c.prod_serv = 'H' THEN 'honorarios' ELSE 'manual' END AS origen,
        IF(IFNULL(c.cta_activo, 'SI') = 'NO', 'cancelado', 'cargado') AS estado, (IFNULL(c.cta_activo, 'SI') = 'NO') AS cancelado,
        c.cta_fec AS creado_en, c.id_usua AS usuario_id, CASE c.prod_serv WHEN 'P' THEN 1 WHEN 'PC' THEN 2 END AS almacen_id, NULL AS cancelado_por, NULL AS motivo_cancelado, c.prod_serv
        FROM dat_ctapac c LEFT JOIN dat_ingreso i ON i.id_atencion = c.id_atencion LEFT JOIN cat_aseg ca ON ca.aseg = i.aseg
        LEFT JOIN cat_servicios sv ON sv.id_serv = c.insumo AND c.prod_serv IN ('S', 'H') LEFT JOIN item it ON it.item_id = c.insumo AND c.prod_serv = 'P' LEFT JOIN material_ceye mc ON mc.material_id = c.insumo AND c.prod_serv = 'PC') x)");
    define('T_PAGOS', "(SELECT f.id_datfin AS id, f.id_atencion AS atencion_id, f.deposito AS monto,
        CASE WHEN f.banco = 'DEVOLUCION' THEN 'devolucion' WHEN f.id_datfin = (SELECT MIN(f2.id_datfin) FROM dat_financieros f2 WHERE f2.id_atencion = f.id_atencion AND f2.deposito <> 0) THEN 'anticipo' ELSE 'abono' END AS tipo,
        CASE WHEN f.banco LIKE 'EFECTIVO%' THEN 'efectivo' WHEN f.banco LIKE 'TARJETA%D%BITO%' THEN 'tarjeta_debito' WHEN f.banco LIKE 'TARJETA%' THEN 'tarjeta_credito'
             WHEN f.banco LIKE 'TRANSF%' THEN 'transferencia' WHEN f.banco LIKE 'DEP%' THEN 'deposito' WHEN f.banco LIKE 'CHEQUE%' THEN 'cheque'
             WHEN f.banco IN ('ASEGURADORA', 'COASEGURO') THEN 'aseguradora' ELSE 'efectivo' END AS forma_pago,
        IF(f.dep_l LIKE 'CANCELADO%', NULL, NULLIF(f.dep_l, '')) AS detalle, COALESCE(NULLIF(f.fec_deposito, '0000-00-00 00:00:00'), f.fecha) AS creado_en, f.id_usua AS usuario_id,
        (f.dep_l LIKE 'CANCELADO%') AS cancelado, IF(f.dep_l LIKE 'CANCELADO%', SUBSTRING(f.dep_l, 12), NULL) AS motivo_cancelado, NULL AS cancelado_por, f.banco
        FROM dat_financieros f WHERE f.deposito <> 0)");
    define('T_SALDOS', "(SELECT i.id_atencion AS atencion_id, IFNULL(c.subtotal, 0) AS subtotal, IFNULL(c.iva, 0) AS iva, IFNULL(c.total, 0) AS cargos,
        IFNULL(p.pagos, 0) AS pagos, IFNULL(c.total, 0) - IFNULL(p.pagos, 0) AS saldo
        FROM dat_ingreso i
        LEFT JOIN (SELECT atencion_id, SUM(subtotal) AS subtotal, SUM(iva) AS iva, SUM(total) AS total FROM " . T_CARGOS . " cg WHERE estado = 'cargado' GROUP BY atencion_id) c ON c.atencion_id = i.id_atencion
        LEFT JOIN (SELECT atencion_id, SUM(IF(tipo = 'devolucion', -monto, monto)) AS pagos FROM " . T_PAGOS . " pg WHERE cancelado = 0 GROUP BY atencion_id) p ON p.atencion_id = i.id_atencion)");
    /** Médicos de la atención: dat_ingreso.id_usua (tratante) e id_usua2…id_usua5 */
    define('T_ATENCION_MEDICOS', "(SELECT id_atencion AS atencion_id, id_usua AS usuario_id, 1 AS orden FROM dat_ingreso WHERE id_usua > 0
        UNION ALL SELECT id_atencion, id_usua2, 2 FROM dat_ingreso WHERE id_usua2 > 0 UNION ALL SELECT id_atencion, id_usua3, 3 FROM dat_ingreso WHERE id_usua3 > 0
        UNION ALL SELECT id_atencion, id_usua4, 4 FROM dat_ingreso WHERE id_usua4 > 0 UNION ALL SELECT id_atencion, id_usua5, 5 FROM dat_ingreso WHERE id_usua5 > 0)");
    define('T_ASEGURADORAS', "(SELECT id_aseg AS id, aseg AS nombre, tip_precio AS tipo_precio, (aseg_activo = 'SI') AS activo FROM cat_aseg)");
}

/* ------------------------------------------------------------ Base de datos (consultas con arreglos) */
if (!function_exists('filas')) {
/** Varias filas como arreglos asociativos. */
function filas(string $sql, array $params = []): array
{
    return array_map(fn ($r) => (array) $r, \Illuminate\Support\Facades\DB::select($sql, $params));
}
function fila(string $sql, array $params = []): ?array
{
    $r = \Illuminate\Support\Facades\DB::selectOne($sql, $params);
    return $r ? (array) $r : null;
}
function valor(string $sql, array $params = [])
{
    $r = \Illuminate\Support\Facades\DB::selectOne($sql, $params);
    if (!$r) return null;
    $a = (array) $r;
    return reset($a);
}
/** INSERT / UPDATE / DELETE. Regresa las filas afectadas. */
function q(string $sql, array $params = []): int
{
    return \Illuminate\Support\Facades\DB::affectingStatement($sql, $params);
}
/** Conexión PDO (transacciones y último id insertado). */
function db(): \PDO
{
    return \Illuminate\Support\Facades\DB::getPdo();
}
function ultimo_id(): int
{
    return (int) db()->lastInsertId();
}
}

/* ------------------------------------------------------------ Sesión, permisos y navegación */
if (!function_exists('usuario_actual')) {
/** Usuario de la sesión como arreglo (con rol, rol_nombre y especialidad). */
function usuario_actual(): ?array
{
    $u = auth()->user();
    if (!$u) return null;
    static $cache = [];
    if (isset($cache[$u->id])) return $cache[$u->id];
    $rol = $u->rol;
    return $cache[$u->id] = [
        'id' => $u->id, 'usuario' => $u->usuario, 'nombre' => $u->nombre, 'apellidos' => $u->apellidos, 'titulo' => $u->titulo,
        'cedula' => $u->cedula, 'funcion' => $u->funcion, 'correo' => $u->correo, 'telefono' => $u->telefono, 'curp' => $u->curp,
        'rol_id' => $u->rol_id, 'rol' => \App\Support\Permisos::esAdmin($u) ? 'admin' : ($rol?->clave ?? ''), 'rol_nombre' => $rol?->nombre, 'rol_color' => $rol?->color,
        'especialidad_id' => $u->especialidad_id, 'especialidad' => $u->especialidad?->nombre, 'foto' => $u->foto, 'firma' => $u->firma_digital,
        'tema' => $u->tema, 'color_principal' => $u->color_principal, 'debe_cambiar_password' => (bool) $u->debe_cambiar_password,
        'ultimo_acceso' => $u->ultimo_acceso_en, 'ultimo_acceso_en' => $u->ultimo_acceso_en, 'activo' => $u->activo,
    ];
}
function puede(string $permiso): bool
{
    return \App\Support\Permisos::tiene(auth()->user(), $permiso);
}
/** Corta la petición si no tiene ninguno de los permisos (basta con uno). */
function requiere_permiso(string|array $permiso): void
{
    if (\App\Support\Permisos::alguno(auth()->user(), (array) $permiso)) return;
    \App\Support\Auditoria::registrar('acceso.denegado', despues: ['pagina' => request()->getRequestUri(), 'permiso' => implode(',', (array) $permiso)]);
    throw new \App\Exceptions\Redireccion(response()->view('errores.sin_acceso', [], 403));
}
/** Redirige y termina (se puede llamar desde cualquier función). */
function ir(string $url): never
{
    throw new \App\Exceptions\Redireccion(redirect()->to($url));
}
function csrf_campo(): string
{
    return (string) csrf_field();
}
/** El token lo revisa Laravel en cada POST; se deja por compatibilidad. */
function csrf_verificar(): void {}
function auditar(string $accion, ?string $tabla = null, $registro = null, ?array $detalle = null, ?int $usuario_id = null): void
{
    \App\Support\Auditoria::registrar($accion, $tabla, $registro, $detalle, usuarioId: $usuario_id);
}
/** Mensaje entendible para errores de la base. */
function mensaje_bd(\Throwable $e): string
{
    $m = $e->getMessage();
    if (str_contains($m, 'Duplicate entry')) return 'Ya existe un registro con ese dato (clave, nombre o usuario repetido).';
    if (str_contains($m, 'foreign key constraint')) return 'No se puede: el registro está ligado a otros datos.';
    report($e);
    return 'No se pudo guardar. Intenta de nuevo o avisa a sistemas.';
}
/** Ya no hay scripts por ejecutar: la base se crea con las migraciones de Laravel. */
function scripts_pendientes(): array
{
    return [];
}
/** Descarga CSV que abre Excel (con acentos). */
function csv_descarga(string $archivo, array $encabezados, iterable $filas): \Symfony\Component\HttpFoundation\StreamedResponse
{
    return response()->streamDownload(function () use ($encabezados, $filas) {
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $encabezados);
        foreach ($filas as $f) fputcsv($out, $f);
        fclose($out);
    }, $archivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
}
/** Termina con una descarga (desde cualquier función). */
function descargar(\Symfony\Component\HttpFoundation\Response $r): never
{
    throw new \App\Exceptions\Redireccion($r);
}
}
