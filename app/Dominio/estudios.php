<?php
// =====================================================================
//  ESTUDIOS: Laboratorio (con banco de sangre y patología) e Imagenología
//  · El médico solicita (Médico › Resultados de estudios): una solicitud
//    lleva uno o varios estudios del catálogo, el problema clínico en
//    estudio y la prioridad (NOM-004 numeral 9.2).
//  · El área recibe la muestra, captura el resultado (texto y/o archivo)
//    y, si el estudio tiene servicio ligado, se carga a la cuenta.
//  · Los archivos de resultados se guardan fuera de public/ (storage/estudios)
//    y solo los ve quien tiene permiso.
// =====================================================================

/** área => [nombre, icono, color, título de pendientes, título de resultados, módulo] */
const AREAS_ESTUDIO = [
    'laboratorio'  => ['Laboratorio',     'estudios',    '#0E8FB8', 'Estudios de laboratorio pendientes',      'Resultados de estudios de laboratorio',          'laboratorio'],
    'banco_sangre' => ['Banco de sangre', 'gota',        '#D64545', 'Solicitudes de banco de sangre pendientes', 'Atención de solicitudes de banco de sangre',   'laboratorio'],
    'patologia'    => ['Patología',       'microscopio', '#9333EA', 'Estudios de patología pendientes',        'Resultados de estudios de patología',            'laboratorio'],
    'imagen'       => ['Imagenología',    'imagen',      '#6366F1', 'Estudios de imagen pendientes',           'Resultados de estudios de imagen',               'imagenologia'],
];

const ESTADOS_ESTUDIO = [
    'solicitado' => ['Pendiente', 'chip--aviso'],
    'en_proceso' => ['En proceso', 'chip--primario'],
    'resultado'  => ['Resultado listo', 'chip--ok'],
    'cancelado'  => ['Cancelado', 'chip--peligro'],
];

/**
 * Tablas de SIMA de cada área: [número, tabla, llave, columna del estudio, columna del problema clínico, fecha de solicitud,
 * columna del archivo, columna del texto del resultado, carpeta de resultados de SIMA]
 * El número sirve para formar un id único: área × 100 000 000 + llave (como las notas).
 */
const EST_TABLAS = [
    'laboratorio'  => [1, 'notificaciones_labo', 'not_id', 'sol_estudios', 'det_labo', 'fecha_ord', 'resultado', 'resultado_texto', 'Laboratorio/resultados'],
    'imagen'       => [2, 'notificaciones_imagen', 'not_id', 'sol_estudios', 'det_imagen', 'fecha_ord', 'resultadopdf', 'interpretacion', 'Imagenologia/resultados'],
    'banco_sangre' => [3, 'notificaciones_sangre', 'not_id', 'sol_sangre', 'det_sang', 'fecha_ord', 'resultado', 'resultado_texto', 'Laboratorio/resultados'],
    'patologia'    => [4, 'notificaciones_pato', 'id_notp', 'estudios_obser', 'diagyodc', 'fecha', 'resultado', 'resultado_texto', 'Laboratorio/resultadospat'],
];
const EST_BASE = 100000000;
/** cat_servicios.tipo de cada área */
const EST_TIPO_SERVICIO = ['laboratorio' => '1', 'imagen' => '2', 'banco_sangre' => '5', 'patologia' => '6'];

/** [área, tabla, llave] de un id de estudio. */
function est_partes(int $id): array
{
    $n = intdiv($id, EST_BASE);
    foreach (EST_TABLAS as $area => $t) if ($t[0] === $n) return [$area, $t, $id % EST_BASE];
    throw new RuntimeException('El estudio no existe.');
}

/**
 * Estudios de las cuatro tablas de SIMA con nombres claros.
 * estado: solicitado (realizado = 'NO'), resultado (realizado = 'SI'), cancelado (activo = 'NO').
 * solicitud_id agrupa los estudios pedidos juntos (misma área, atención, médico y hora): es el id del primero.
 */
function est_vista(string $alias = 'e'): string
{
    static $sql = null;
    if ($sql === null) {
        $t = fn(string $x) => "CONVERT($x USING utf8mb4) COLLATE utf8mb4_unicode_ci";
        $partes = [];
        foreach (EST_TABLAS as $area => [$n, $tabla, $pk, $col, $prob, $fecha, $arch, $texto]) {
            $f = $area === 'patologia' ? "TIMESTAMP(x.fecha, IF(x.hora REGEXP '^[0-9]{1,2}:[0-9]{2}', x.hora, '00:00'))" : "x.$fecha";
            $archivo = $area === 'imagen' ? "COALESCE(NULLIF(CAST(x.resultadopdf AS CHAR), ''), NULLIF(CAST(x.resultado AS CHAR), ''))" : "NULLIF(CAST(x.$arch AS CHAR), '')";
            $gid = "$n * " . EST_BASE . " + x.$pk";
            $partes[] = "SELECT $gid AS id, $n AS area_num, x.id_atencion AS atencion_id,
                (SELECT s.id_serv FROM cat_servicios s WHERE s.serv_desc = x.$col AND s.tipo = '" . EST_TIPO_SERVICIO[$area] . "' LIMIT 1) AS servicio_id,
                " . $t("x.$col") . " AS descripcion,
                CASE WHEN IFNULL(x.activo, 'SI') = 'NO' THEN 'cancelado' WHEN x.realizado = 'SI' THEN 'resultado' ELSE 'solicitado' END AS estado,
                NULL AS recibido_en, NULL AS recibido_por, " . $t("NULLIF(CAST(x.$texto AS CHAR), '')") . " AS resultado_texto, " . $t($archivo) . " AS resultado_archivo,
                " . ($area === 'imagen' ? $t("NULLIF(x.link, '')") : 'NULL') . " AS enlace,
                IF(x.realizado = 'SI', x.fecha_resul, NULL) AS resultado_en, x.id_usua_resul AS informa_usuario_id,
                (SELECT c.id_ctapac FROM dat_ctapac c WHERE c.medt = CONCAT('EST', $gid) AND c.cta_activo = 'SI' LIMIT 1) AS cargo_id,
                " . $t('x.motivo_cancelado') . " AS motivo_cancelado, " . $t("'$area'") . " AS tipo, " . $t("x.$prob") . " AS problema_clinico,
                x.id_usua AS solicitado_por, $f AS solicitado_en, " . $t("IFNULL(x.prioridad, 'normal')") . " AS prioridad
                FROM `$tabla` x";
        }
        $sql = "(SELECT u.*, u.servicio_id AS catalogo_id, MIN(u.id) OVER (PARTITION BY u.area_num, u.atencion_id, u.solicitado_por, u.solicitado_en) AS solicitud_id
                   FROM (" . implode("\n UNION ALL ", $partes) . ") u)";
    }
    return "$sql AS $alias";
}

/** Catálogo de estudios = cat_servicios de laboratorio (1), imagen (2), banco de sangre (5) y patología (6). */
function est_catalogo_vista(string $alias = 'estudios_catalogo'): string
{
    return "(SELECT id_serv AS id, CASE tipo WHEN '1' THEN 'laboratorio' WHEN '2' THEN 'imagen' WHEN '5' THEN 'banco_sangre' ELSE 'patologia' END AS tipo,
                    IFNULL(NULLIF(grupo, ''), 'General') AS grupo, serv_desc AS nombre, NULL AS muestra, NULL AS preparacion, id_serv AS servicio_id,
                    (serv_activo = 'SI') AS activo, serv_costo AS precio_hospitalizado
               FROM cat_servicios WHERE tipo IN ('1', '2', '5', '6')) AS $alias";
}

/** Áreas de un módulo que la persona puede ver. */
function estudios_areas(string $modulo): array
{
    return array_filter(AREAS_ESTUDIO, fn($a, $k) => $a[5] === $modulo && puede("estudios.$k"), ARRAY_FILTER_USE_BOTH);
}

/** ¿Puede entrar al módulo? (alguna área o su catálogo) */
function estudios_puede_modulo(string $modulo): bool
{
    return (bool) estudios_areas($modulo) || puede('estudios.catalogo.' . ($modulo === 'imagenologia' ? 'imagen' : 'laboratorio'));
}

/** ¿Puede ver este estudio (archivo, impresión)? */
function estudios_puede_ver(string $tipo): bool
{
    return puede("estudios.$tipo") || puede('medico.ver.estudios') || puede('enf.ver.estudios') || puede('expediente');
}

/** Pendientes por área para avisos y contadores. */
function estudios_contar_pendientes(string $area): array
{
    $r = fila("SELECT SUM(e.estado = 'solicitado') AS pendientes, SUM(e.estado = 'en_proceso') AS proceso,
                      SUM(e.estado IN ('solicitado','en_proceso') AND e.prioridad = 'urgente') AS urgentes,
                      SUM(e.estado = 'resultado' AND DATE(e.resultado_en) = CURDATE()) AS hoy
                 FROM " . est_vista() . " WHERE e.tipo = ?", [$area]);
    return array_map('intval', $r ?: []);
}

/** Consulta base de estudios con paciente, cama, médico tratante y quién solicitó. */
function estudios_sql(): string
{
    return "SELECT e.*, IF(e.prioridad = 'normal', 'ordinaria', e.prioridad) AS prioridad, NULL AS sol_observaciones, NULL AS unidades, e.problema_clinico AS sol_problema,
                   NULL AS indico,
                   at.id AS atencion_id, at.estado AS atencion_estado, p.expediente, p.fecha_nacimiento, p.sexo,
                   CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')) AS paciente,
                   c.numero AS cama, ar.nombre AS area_cama,
                   TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)) AS medico_tratante,
                   TRIM(CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos)) AS solicito,
                   TRIM(CONCAT(IFNULL(CONCAT(inf.titulo, ' '), ''), inf.nombre, ' ', inf.apellidos)) AS informo,
                   e.descripcion AS cat_nombre, NULL AS muestra, NULL AS preparacion
              FROM " . est_vista() . "
              JOIN " . T_ATENCIONES . " at ON at.id = e.atencion_id
              JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
              LEFT JOIN " . T_CAMAS . " c ON c.atencion_id = at.id
              LEFT JOIN " . T_AREAS . " ar ON ar.id = c.area_id
              LEFT JOIN " . SQL_USUARIOS . " m ON m.id = at.medico_tratante_id
              LEFT JOIN " . SQL_USUARIOS . " us ON us.id = e.solicitado_por
              LEFT JOIN " . SQL_USUARIOS . " inf ON inf.id = e.informa_usuario_id";
}

/** Agrupa filas de estudios por solicitud (la hoja que se imprime). */
function estudios_por_solicitud(array $filas): array
{
    $g = [];
    foreach ($filas as $f) {
        $k = $f['solicitud_id'] ?: 'e' . $f['id'];
        $g[$k] ??= ['cab' => $f, 'estudios' => []];
        $g[$k]['estudios'][] = $f;
    }
    return $g;
}

/* ============================================================ Archivos */

/** Guarda un archivo de resultado (PDF o imagen) fuera de public/. Regresa la ruta relativa a storage/. */
function estudios_guardar_archivo(array $f): string
{
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('No se pudo subir el archivo (muy grande o incompleto).');
    if ($f['size'] > 15 * 1024 * 1024) throw new RuntimeException('El archivo pesa más de 15 MB.');
    $tipos = ['application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($tipos[$mime])) throw new RuntimeException('Solo se aceptan PDF o imágenes (PNG, JPG, WEBP).');
    $rel = 'estudios/' . date('Y/m');
    $dir = storage_path('app/private/' . $rel);
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) throw new RuntimeException('No se pudo crear la carpeta de resultados.');
    $nombre = bin2hex(random_bytes(12)) . '.' . $tipos[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nombre)) throw new RuntimeException('No se pudo guardar el archivo.');
    return $rel . '/' . $nombre;
}

/** Dirección para ver el archivo de un estudio. */
function estudios_url_archivo(array $e): ?string
{
    return $e['resultado_archivo'] ? url('estudios/archivo?id=' . (int) $e['id']) : null;
}

/* ============================================================ Cargo a la cuenta y solicitud */

/** Ruta en disco del archivo de un estudio: los nuevos en storage/app/private/estudios; los de SIMA en su carpeta (config mdn.resultados_sima). */
function estudios_ruta_archivo(array $e): ?string
{
    $rel = (string) $e['resultado_archivo'];
    if ($rel === '') return null;
    if (str_starts_with($rel, 'estudios/')) {
        $ruta = realpath(storage_path('app/private/' . $rel));
        $base = realpath(storage_path('app/private/estudios'));
        return $ruta && $base && str_starts_with($ruta, $base . DIRECTORY_SEPARATOR) && is_file($ruta) ? $ruta : null;
    }
    // Resultado subido en SIMA: solo el nombre del archivo
    $raiz = config('mdn.resultados_sima');
    if (!$raiz || basename($rel) !== $rel) return null;
    $ruta = realpath(rtrim($raiz, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, EST_TABLAS[$e['tipo']][8]) . DIRECTORY_SEPARATOR . $rel);
    return $ruta && is_file($ruta) ? $ruta : null;
}

/** Si el estudio corresponde a un servicio del catálogo, lo carga a la cuenta (dat_ctapac, marcado EST<id> en medt). Regresa un aviso o ''. */
function estudios_cargar(array $e): string
{
    if (!$e['servicio_id'] || $e['cargo_id']) return '';
    try {
        $at = cuenta_abierta((int) $e['atencion_id']);
    } catch (RuntimeException $x) {
        return ' No se cargó a la cuenta: ' . $x->getMessage();
    }
    $s = fila('SELECT * FROM ' . T_SERVICIOS . ' x WHERE id = ? AND activo = 1', [$e['servicio_id']]);
    if (!$s) return ' El servicio del estudio está inactivo; no se cargó a la cuenta.';
    $precio = precio_servicio($s, $at['aseguradora_id'] ? (int) $at['aseguradora_id'] : null);
    insertar_cargo(['atencion_id' => $e['atencion_id'], 'prod_serv' => 'S', 'insumo' => $s['id'], 'cantidad' => 1, 'precio_unitario' => $precio,
                    'centro_cto' => 'ESTUDIO', 'medt' => 'EST' . $e['id']]);
    auditar('cargo.agregar', 'dat_ctapac', (int) $e['atencion_id'], ['registro' => 'Atención ' . $e['atencion_id'], 'servicio' => $s['nombre'], 'cantidad' => 1, 'precio' => $precio, 'origen' => 'estudio']);
    return ' Se cargó ' . dinero($precio) . ' a la cuenta.';
}

/**
 * Solicita uno o varios estudios: un renglón por estudio en la tabla de SIMA del área, como lo hacía la hoja de indicaciones.
 * Regresa el id de la solicitud (el del primer estudio).
 */
function estudios_solicitar(array $p, array $post, int $medico_id, ?int $indicado_por = null): int
{
    $tipo = $post['tipo'] ?? '';
    if (!isset(AREAS_ESTUDIO[$tipo])) throw new RuntimeException('Elige el tipo de estudio.');
    if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
    $prob = trim($post['problema_clinico'] ?? '');
    if (mb_strlen($prob) < 3) throw new RuntimeException('Escribe el problema clínico en estudio (NOM-004 9.2).');
    $prio = ($post['prioridad'] ?? '') === 'urgente' ? 'urgente' : 'normal';
    $obs = trim($post['observaciones'] ?? '');
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($post['catalogo'][$tipo] ?? [])))));
    $cat = $ids ? array_column(filas('SELECT serv_desc FROM cat_servicios WHERE serv_activo = \'SI\' AND tipo = ? AND id_serv IN (' . implode(',', $ids) . ')', [EST_TIPO_SERVICIO[$tipo]]), 'serv_desc') : [];
    // Paquetes de estudios (paquetes_labo, como SIMA): agregan todos sus estudios
    foreach ((array) ($post['paquete'][$tipo] ?? []) as $paq) {
        foreach (filas('SELECT c.serv_desc FROM paquetes_labo k JOIN cat_servicios c ON c.id_serv = k.estudio_id WHERE k.nombre = ? AND c.serv_activo = \'SI\' AND c.tipo = ?', [(string) $paq, EST_TIPO_SERVICIO[$tipo]]) as $r) {
            if (!in_array($r['serv_desc'], $cat, true)) $cat[] = $r['serv_desc'];
        }
    }
    $otros = array_values(array_filter(array_map('trim', preg_split('/[\n;]+/', (string) ($post['otro'] ?? '')))));
    $nombres = array_merge($cat, array_map('mb_strtoupper', $otros));
    if (!$nombres) throw new RuntimeException('Marca al menos un estudio del catálogo o escribe cuál.');
    if ($tipo === 'banco_sangre') {
        $unidades = (int) ($post['unidades'] ?? 0);
        if ($unidades < 1 || $unidades > 20) throw new RuntimeException('Escribe cuántas unidades se necesitan (1 a 20).');
        $obs = trim('Unidades solicitadas: ' . $unidades . '. ' . $obs);
    }
    [$n, $tabla, $pk, $col, $col_prob] = EST_TABLAS[$tipo];
    $det = mb_substr($prob . ($obs !== '' ? ' · ' . $obs : ''), 0, 1200);
    if ($indicado_por) $det = mb_substr($det . ' · Indicado verbalmente por ' . nombre_usuario(fila('SELECT * FROM ' . SQL_USUARIOS . ' u WHERE u.id = ?', [$indicado_por]) ?? []), 0, 1200);
    $ahora = date('Y-m-d H:i:s');
    $hab = (string) (valor('SELECT num_cama FROM cat_camas WHERE id_atencion = ?', [$p['atencion_id']]) ?? '');
    $primero = null;
    \DB::beginTransaction();
    foreach ($nombres as $nom) {
        if ($tipo === 'patologia') {
            $f = ['id_atencion' => $p['atencion_id'], 'id_usua' => $medico_id, 'fecha' => date('Y-m-d'), 'hora' => date('H:i'), 'p_medico' => mb_substr(nombre_usuario(usuario_actual()), 0, 50),
                  'dispo_p' => '', 'diagyodc' => $det, 'p_anato' => '', 'tipo_de_i' => mb_substr($nom, 0, 500), 'sitio_ob' => '', 'estudios_obser' => $nom, 'fech_estno' => '', 'realizado' => 'NO',
                  'resultado' => '', 'prioridad' => $prio, 'activo' => 'SI'];
        } else {
            $f = ['id_atencion' => $p['atencion_id'], 'habitacion' => $tipo === 'banco_sangre' ? (int) $hab : $hab, 'fecha_ord' => $ahora, 'id_usua' => $medico_id,
                  $col => mb_substr($nom, 0, $tipo === 'banco_sangre' ? 50 : 500), 'realizado' => 'NO', 'resultado' => '', $col_prob => $det, 'prioridad' => $prio, 'activo' => 'SI'];
            if ($tipo === 'imagen') $f += ['interpretado' => 'NO', 'link' => '', 'resultadopdf' => '', 'interpretacion' => ''];
        }
        $f = sin_nulos($tabla, $f);
        q("INSERT INTO `$tabla` (" . implode(', ', array_map(fn($k) => "`$k`", array_keys($f))) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')', array_values($f));
        $primero ??= $n * EST_BASE + (int) ultimo_id();
    }
    \DB::commit();
    auditar('estudio.solicitar', $tabla, $primero % EST_BASE, ['registro' => implode(', ', $nombres), 'paciente' => $p['paciente'], 'area' => AREAS_ESTUDIO[$tipo][0], 'prioridad' => $prio]);
    return $primero;
}

/* ------------------------------------------------------------ Paquetes de estudios (paquetes_labo de SIMA: un renglón por estudio) */

/** Paquetes de un área: [nombre => ['nombre', 'clave', 'estudios' => [[id, nombre, activo]], 'precio']]. */
function est_paquetes(string $tipo): array
{
    $out = [];
    foreach (filas('SELECT k.id_paquete, k.clave, k.nombre, k.estudio_id, c.serv_desc, (c.serv_activo = \'SI\') AS activo, c.serv_costo
                      FROM paquetes_labo k JOIN cat_servicios c ON c.id_serv = k.estudio_id WHERE c.tipo = ? ORDER BY k.nombre, c.serv_desc', [EST_TIPO_SERVICIO[$tipo]]) as $r) {
        $out[$r['nombre']]['nombre'] = $r['nombre'];
        $out[$r['nombre']]['clave'] = $r['clave'];
        $out[$r['nombre']]['estudios'][] = ['id' => (int) $r['estudio_id'], 'nombre' => $r['serv_desc'], 'activo' => (bool) $r['activo']];
        $out[$r['nombre']]['precio'] = ($out[$r['nombre']]['precio'] ?? 0) + (float) $r['serv_costo'];
    }
    return $out;
}

/** Guarda un paquete (reemplaza sus renglones). */
function est_paquete_guardar(string $tipo, string $anterior, string $nombre, string $clave, array $ids): void
{
    $nombre = mb_substr(mb_strtoupper(trim($nombre)), 0, 50);
    if (mb_strlen($nombre) < 3) throw new RuntimeException('Escribe el nombre del paquete.');
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (count($ids) < 2) throw new RuntimeException('Un paquete lleva al menos 2 estudios.');
    $validos = array_map('intval', array_column(filas('SELECT id_serv FROM cat_servicios WHERE tipo = ? AND id_serv IN (' . implode(',', $ids) . ')', [EST_TIPO_SERVICIO[$tipo]]), 'id_serv'));
    if (count($validos) !== count($ids)) throw new RuntimeException('Un estudio no pertenece a esta área.');
    if ($nombre !== $anterior && valor('SELECT 1 FROM paquetes_labo WHERE nombre = ?', [$nombre])) throw new RuntimeException('Ya existe un paquete con ese nombre.');
    $clave = mb_substr(mb_strtoupper(trim($clave)) ?: 'PAQ-' . strtoupper(substr(md5($nombre), 0, 5)), 0, 30);
    if ($anterior !== '') q('DELETE FROM paquetes_labo WHERE nombre = ?', [$anterior]);
    foreach ($validos as $id) q('INSERT INTO paquetes_labo (clave, nombre, estudio_id, cantidad) VALUES (?, ?, ?, 1)', [$clave, $nombre, $id]);
    auditar('config.editar', 'paquetes_labo', 0, ['seccion' => 'Paquetes de estudios', 'registro' => $nombre, 'estudios' => count($validos)]);
}

function est_paquete_borrar(string $nombre): void
{
    q('DELETE FROM paquetes_labo WHERE nombre = ?', [$nombre]);
    auditar('config.eliminar', 'paquetes_labo', 0, ['seccion' => 'Paquetes de estudios', 'registro' => $nombre]);
}

/** Catálogo de un área en CSV (Excel), como el excel.php de SIMA. */
function est_catalogo_exportar(string $tipo): never
{
    $filas = filas('SELECT serv_cve, serv_desc, grupo, serv_costo, serv_costo2, serv_costo3, serv_costo4, serv_umed, c_cveuni, codigo_sat, serv_activo FROM cat_servicios WHERE tipo = ? ORDER BY grupo, serv_desc', [EST_TIPO_SERVICIO[$tipo]]);
    $pr = TIPOS_PRECIO;
    auditar('exportar', 'cat_servicios', null, ['seccion' => 'Catálogo de ' . AREAS_ESTUDIO[$tipo][0], 'registros' => count($filas)]);
    descargar(csv_descarga('catalogo_' . $tipo . '_' . date('Y-m-d') . '.csv', ['Clave', 'Estudio', 'Grupo', $pr[1], $pr[2], $pr[3], $pr[4], 'Unidad', 'Unidad SAT', 'Código SAT', 'Activo'],
        array_map(fn($f) => array_values($f), $filas)));
}

/** Cambia columnas del renglón de SIMA de un estudio. */
function est_actualizar(int $id, array $cambios): void
{
    [, $t, $pk] = est_partes($id);
    q("UPDATE `{$t[1]}` SET " . implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($cambios))) . " WHERE `{$t[2]}` = ?", [...array_values($cambios), $pk]);
}

/* ============================================================ Acciones del área */

/** Procesa los formularios de Pendientes / Resultados de un área. */
function estudios_post(string $area): void
{
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';
    $u = usuario_actual();
    try {
        $id = (int) ($_POST['id'] ?? 0);
        $e = $id ? fila(estudios_sql() . ' WHERE e.id = ? AND e.tipo = ?', [$id, $area]) : null;
        if ($e && $e['estado'] === 'en_proceso') $e['estado'] = 'solicitado';
        if ($accion !== 'recibir_todo' && !$e) throw new RuntimeException('El estudio no existe.');
        $nombre = AREAS_ESTUDIO[$area][0];

        if ($accion === 'recibir' || $accion === 'recibir_todo') {
            // SIMA no registra la recepción de la muestra: el estudio sigue pendiente hasta que tiene resultado
            avisar('info', 'Captura el resultado cuando esté listo.');
        } elseif ($accion === 'resultado') {
            requiere_permiso("estudios.$area.capturar");
            if (!in_array($e['estado'], ['solicitado', 'en_proceso', 'resultado'], true)) throw new RuntimeException('Este estudio está cancelado.');
            $texto = trim($_POST['resultado_texto'] ?? '');
            if ($area === 'banco_sangre') {
                $uds = (int) ($_POST['unidades_entregadas'] ?? 0);
                if ($uds < 1 || $uds > 20) throw new RuntimeException('Escribe cuántas unidades se entregaron.');
                $folios = trim($_POST['folios'] ?? '');
                $texto = 'Unidades entregadas: ' . $uds . ($folios !== '' ? "\nFolios / sello de calidad: " . $folios : '') . ($texto !== '' ? "\nObservaciones: " . $texto : '');
            }
            $archivo = null;
            if (!empty($_FILES['archivo']['name'])) $archivo = estudios_guardar_archivo($_FILES['archivo']);
            if ($texto === '' && !$archivo && !$e['resultado_archivo']) throw new RuntimeException('Escribe el resultado o sube el archivo.');
            $era = $e['estado'] === 'resultado';
            $t = EST_TABLAS[$area];
            $cambios = ['realizado' => 'SI', $t[7] => $texto !== '' ? $texto : '', 'id_usua_resul' => $u['id']];
            if ($archivo) $cambios[$t[6]] = $archivo;
            if (!$era) $cambios['fecha_resul'] = date('Y-m-d H:i:s');
            if ($area === 'imagen') { $cambios['interpretado'] = $texto !== '' ? 'SI' : 'NO'; $cambios['link'] = mb_substr(trim($_POST['enlace'] ?? ''), 0, 255); }
            est_actualizar((int) $e['id'], $cambios);
            auditar($era ? 'estudio.resultado_editar' : 'estudio.resultado', $t[1], (int) $e['id'], ['registro' => $e['descripcion'], 'paciente' => $e['paciente'], 'area' => $nombre,
                'antes' => $era ? mb_substr((string) $e['resultado_texto'], 0, 500) : null, 'archivo' => (bool) $archivo]);
            $extra = $era || empty($_POST['cargar']) ? '' : estudios_cargar($e);
            avisar('ok', ($era ? 'Resultado corregido.' : ($area === 'banco_sangre' ? 'Atención confirmada.' : 'Resultado guardado. El médico ya lo ve en el expediente.')) . $extra);

        } elseif ($accion === 'cancelar') {
            requiere_permiso("estudios.$area.capturar");
            $motivo = trim($_POST['motivo'] ?? '');
            if (mb_strlen($motivo) < 5) throw new RuntimeException('Escribe el motivo (por ejemplo, muestra insuficiente).');
            if (!in_array($e['estado'], ['solicitado', 'en_proceso'], true)) throw new RuntimeException('Solo se cancela un estudio pendiente.');
            est_actualizar((int) $e['id'], ['activo' => 'NO', 'motivo_cancelado' => mb_substr($motivo, 0, 255)]);
            auditar('estudio.cancelar', EST_TABLAS[$area][1], (int) $e['id'], ['registro' => $e['descripcion'], 'paciente' => $e['paciente'], 'motivo' => $motivo, 'area' => $nombre]);
            avisar('ok', 'Estudio cancelado. El médico verá el motivo.');

        } elseif ($accion === 'quitar') {
            requiere_permiso("estudios.$area.anular");
            $motivo = trim($_POST['motivo'] ?? '');
            if (mb_strlen($motivo) < 5) throw new RuntimeException('Escribe por qué se quita el resultado.');
            if ($e['estado'] !== 'resultado') throw new RuntimeException('Ese estudio no tiene resultado.');
            $t = EST_TABLAS[$area];
            est_actualizar((int) $e['id'], ['realizado' => 'NO', $t[6] => '', $t[7] => '', 'id_usua_resul' => null]);
            auditar('estudio.resultado_quitar', $t[1], (int) $e['id'], ['registro' => $e['descripcion'], 'paciente' => $e['paciente'], 'motivo' => $motivo,
                'antes' => mb_substr((string) $e['resultado_texto'], 0, 1000), 'archivo_antes' => $e['resultado_archivo'], 'area' => $nombre]);
            avisar('ok', 'Resultado quitado; el estudio volvió a pendiente. Queda en Auditoría.' . ($e['cargo_id'] ? ' El cargo a la cuenta sigue: si no procede, cancélalo en Caja.' : ''));
        }
    } catch (RuntimeException | PDOException $x) {
        if ((\DB::transactionLevel() > 0)) \DB::rollBack();
        avisar('peligro', $x instanceof PDOException ? mensaje_bd($x) : $x->getMessage());
    }
}

/* ============================================================ Catálogo */

function estudios_catalogo_post(array $areas): void
{
    csrf_verificar();
    try {
        $tipo = $_POST['tipo'] ?? '';
        if (!isset($areas[$tipo])) throw new RuntimeException('Elige el área.');
        $id = (int) ($_POST['id'] ?? 0);
        if (($_POST['accion'] ?? '') === 'paquete_guardar') {
            est_paquete_guardar($tipo, trim((string) ($_POST['anterior'] ?? '')), (string) ($_POST['nombre'] ?? ''), (string) ($_POST['clave'] ?? ''), (array) ($_POST['estudios'] ?? []));
            avisar('ok', 'Paquete guardado. El médico ya lo puede pedir completo.');
            return;
        }
        if (($_POST['accion'] ?? '') === 'paquete_borrar') {
            est_paquete_borrar(trim((string) ($_POST['nombre'] ?? '')));
            avisar('ok', 'Paquete eliminado.');
            return;
        }
        if (($_POST['accion'] ?? '') === 'estado') {
            $c = fila('SELECT * FROM cat_servicios WHERE id_serv = ? AND tipo = ?', [$id, EST_TIPO_SERVICIO[$tipo]]);
            if (!$c) throw new RuntimeException('El estudio no existe.');
            $activo = $c['serv_activo'] === 'SI';
            q('UPDATE cat_servicios SET serv_activo = ? WHERE id_serv = ?', [$activo ? 'NO' : 'SI', $id]);
            auditar($activo ? 'config.desactivar' : 'config.activar', 'cat_servicios', $id, ['seccion' => 'Catálogo de estudios', 'registro' => $c['serv_desc']]);
            avisar('ok', $activo ? 'Estudio desactivado: ya no aparece al solicitar.' : 'Estudio activado.');
            return;
        }
        $nombre = mb_strtoupper(trim($_POST['nombre'] ?? ''));
        if (mb_strlen($nombre) < 3) throw new RuntimeException('Escribe el nombre del estudio.');
        $grupo = mb_strtoupper(mb_substr(trim($_POST['grupo'] ?? '') ?: 'GENERAL', 0, 60));
        if ($id) {
            $antes = fila('SELECT * FROM cat_servicios WHERE id_serv = ? AND tipo = ?', [$id, EST_TIPO_SERVICIO[$tipo]]);
            if (!$antes) throw new RuntimeException('El estudio no existe.');
            q('UPDATE cat_servicios SET grupo = ?, serv_desc = ? WHERE id_serv = ?', [$grupo, mb_substr($nombre, 0, 150), $id]);
            auditar('config.editar', 'cat_servicios', $id, ['seccion' => 'Catálogo de estudios', 'registro' => $nombre]);
            avisar('ok', 'Estudio actualizado.');
        } else {
            if (valor('SELECT 1 FROM cat_servicios WHERE serv_desc = ? AND tipo = ?', [$nombre, EST_TIPO_SERVICIO[$tipo]])) throw new RuntimeException('Ya existe un estudio con ese nombre en esa área.');
            // Un estudio nuevo es un servicio cobrable; su precio se pone en Configuración › Servicios
            $clave = strtoupper(substr($tipo, 0, 3)) . '-' . str_pad((string) ((int) valor('SELECT IFNULL(MAX(id_serv), 0) FROM cat_servicios') + 1), 4, '0', STR_PAD_LEFT);
            $f = sin_nulos('cat_servicios', ['serv_cve' => $clave, 'serv_desc' => mb_substr($nombre, 0, 150), 'serv_costo' => 0, 'serv_costo2' => 0, 'serv_costo3' => 0, 'serv_costo4' => 0,
                'serv_umed' => 'ESTUDIO', 'serv_activo' => 'SI', 'tipo' => EST_TIPO_SERVICIO[$tipo], 'grupo' => $grupo, 'c_cveuni' => 'E48', 'inmediato' => 'NO']);
            q('INSERT INTO cat_servicios (' . implode(', ', array_keys($f)) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')', array_values($f));
            auditar('config.crear', 'cat_servicios', (int) ultimo_id(), ['seccion' => 'Catálogo de estudios', 'registro' => $nombre]);
            avisar('ok', 'Estudio agregado al catálogo. Ponle precio en Configuración › Servicios.');
        }
    } catch (RuntimeException | PDOException $x) {
        avisar('peligro', $x instanceof PDOException ? (str_contains($x->getMessage(), 'Duplicate') ? 'Ya existe un estudio con ese nombre en esa área.' : mensaje_bd($x)) : $x->getMessage());
    }
}

/* ============================================================ Página del módulo */

/**
 * Laboratorio / Imagenología: cabecera, pestañas y la vista elegida.
 * @param string $modulo laboratorio | imagenologia
 */
function estudios_pagina(string $modulo): void
{
    $u = requiere_login();
    if (false) {
        layout_inicio($modulo === 'imagenologia' ? 'Imagenología' : 'Laboratorio', 'estudios');
        echo '<div class="alerta alerta--peligro">Para usar este módulo ejecuta primero <b>database/16_estudios_permisos.sql</b> en Workbench.</div>';
        layout_fin();
        return;
    }
    if (!estudios_puede_modulo($modulo)) requiere_permiso($modulo === 'imagenologia' ? 'estudios.imagen' : 'estudios.laboratorio');
    $areas = estudios_areas($modulo);
    $cat_perm = 'estudios.catalogo.' . ($modulo === 'imagenologia' ? 'imagen' : 'laboratorio');
    $areas_cat = array_filter(AREAS_ESTUDIO, fn($a) => $a[5] === $modulo);
    $base = url($modulo . '/');

    $area = $_GET['a'] ?? array_key_first($areas) ?? '';
    $vista = $_GET['v'] ?? 'pendientes';
    if ($vista === 'catalogo') {
        if (!puede($cat_perm)) $vista = 'pendientes';
    } elseif (!isset($areas[$area])) {
        $area = array_key_first($areas) ?? '';
    }
    if ($vista !== 'catalogo' && !$area) $vista = 'catalogo';
    if (!in_array($vista, ['pendientes', 'resultados', 'catalogo'], true)) $vista = 'pendientes';

    $aqui = fn(array $extra = []) => $base . '?' . http_build_query(array_merge(['a' => $area, 'v' => $vista], $extra));
    // Exportar el catálogo (Excel) y contador para el aviso con sonido de solicitudes nuevas
    if ($vista === 'catalogo' && isset($_GET['exportar'])) {
        requiere_permiso($cat_perm);
        $t = isset($areas_cat[$_GET['t'] ?? '']) ? $_GET['t'] : array_key_first($areas_cat);
        est_catalogo_exportar($t);
    }
    if (isset($_GET['contar'])) {
        $n = 0;
        foreach ($areas as $k => $x) { $c = estudios_contar_pendientes($k); $n += (int) $c['pendientes'] + (int) $c['proceso']; }
        descargar(response()->json(['pendientes' => $n], 200, ['Cache-Control' => 'no-store']));
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($vista === 'catalogo') { requiere_permiso($cat_perm); estudios_catalogo_post($areas_cat); }
        else estudios_post($area);
        ir($aqui(array_filter(['q' => $_GET['q'] ?? null, 'desde' => $_GET['desde'] ?? null, 'hasta' => $_GET['hasta'] ?? null,
                              'estado' => $_GET['estado'] ?? null, 't' => $vista === 'catalogo' ? ($_POST['tipo'] ?? null) : null])));
    }

    $titulo_mod = $modulo === 'imagenologia' ? 'Imagenología' : 'Laboratorio';
    $info = $vista === 'catalogo' ? null : AREAS_ESTUDIO[$area];
    $titulo = $vista === 'catalogo' ? 'Catálogo de ' . mb_strtolower($titulo_mod) : ($vista === 'pendientes' ? $info[3] : $info[4]);
    $color = $info[2] ?? '#0E8FB8';
    $cuentas = $area ? estudios_contar_pendientes($area) : [];

    layout_inicio($titulo, 'estudios');
    // Laboratorio e Imagenología: mismo lugar, cada uno por separado
    $mods = array_filter(['laboratorio' => ['Laboratorio', 'estudios', '#0E8FB8', 'Laboratorio clínico, banco de sangre y patología'],
                          'imagenologia' => ['Imagenología', 'imagen', '#6366F1', 'Rayos X, ultrasonido, tomografía y gabinete']],
                         fn($k) => estudios_puede_modulo($k), ARRAY_FILTER_USE_KEY);
    if (count($mods) > 1) {
        echo '<nav class="est-modulos" aria-label="Laboratorio e Imagen">';
        foreach ($mods as $k => [$t, $ic, $col, $d]) {
            $pend = 0;
            foreach (AREAS_ESTUDIO as $ak => $ax) if ($ax[5] === $k && puede("estudios.$ak")) { $n = estudios_contar_pendientes($ak); $pend += $n['pendientes'] + $n['proceso']; }
            echo '<a class="est-modulos__op' . ($k === $modulo ? ' activo' : '') . '" style="--c:' . e($col) . '" href="' . e(url($k . '/')) . '"' . ($k === $modulo ? ' aria-current="page"' : '') . '>'
               . '<span class="est-modulos__icono">' . icono($ic) . '</span><span><b>' . e($t) . '</b><small>' . e($d) . '</small></span>'
               . ($pend ? '<i class="contador">' . $pend . '</i>' : '') . '</a>';
        }
        echo '</nav>';
    }
    echo '<header class="f-cabeza" style="--farmacia:' . e($color) . '">';
    echo '<div class="f-cabeza__arriba"><div class="f-cabeza__migas"><a href="' . e($base) . '">' . icono($modulo === 'imagenologia' ? 'imagen' : 'estudios') . e($titulo_mod) . '</a><span>›</span><b>' . e($titulo) . '</b></div>';
    if (count($areas) > 1 || ($areas && puede($cat_perm))) {
        echo '<nav class="f-cambio" aria-label="Áreas">';
        foreach ($areas as $k => $x) {
            $n = estudios_contar_pendientes($k);
            $pend = ($n['pendientes'] ?? 0) + ($n['proceso'] ?? 0);
            echo '<a class="' . ($k === $area && $vista !== 'catalogo' ? 'activo' : '') . '" style="--farmacia:' . e($x[2]) . '" href="' . e($base . '?a=' . $k) . '"><span class="punto"></span>' . e($x[0]) . ($pend ? ' <i class="contador">' . $pend . '</i>' : '') . '</a>';
        }
        echo '</nav>';
    }
    echo '</div>';
    echo '<div class="f-cabeza__titulo"><span class="f-cabeza__icono">' . icono($info[1] ?? 'lista') . '</span><div><h1>' . e($titulo) . '</h1><p>'
       . e($vista === 'catalogo' ? 'Estudios que puede solicitar el médico, su muestra, preparación y el servicio que se carga a la cuenta.' : 'Solicitudes del médico, recepción y resultados. Todo queda en el expediente del paciente.') . '</p></div></div>';
    if ($vista !== 'catalogo') {
        echo '<div class="f-cifras">'
           . '<span class="' . ($cuentas['pendientes'] ? 'aviso' : '') . '">' . icono('reloj') . '<b>' . $cuentas['pendientes'] . '</b> pendientes</span>'
           . '<span class="' . ($cuentas['urgentes'] ? 'peligro' : '') . '">' . icono('alerta') . '<b>' . $cuentas['urgentes'] . '</b> urgentes</span>'
           . '<span>' . icono('lista') . '<b>' . $cuentas['proceso'] . '</b> en proceso</span>'
           . '<span>' . icono('check') . '<b>' . $cuentas['hoy'] . '</b> resultados hoy</span></div>';
    }
    echo '</header>';

    echo '<nav class="f-barra" style="--farmacia:' . e($color) . '" aria-label="Opciones">';
    if ($area) {
        $pend = $cuentas['pendientes'] + $cuentas['proceso'];
        $t_p = ['laboratorio' => 'Solicitud de estudios de laboratorio', 'banco_sangre' => 'Solicitud de banco de sangre', 'patologia' => 'Solicitud de estudios de patología', 'imagen' => 'Solicitud de estudios de imagen'][$area];
        $t_r = ['laboratorio' => 'Consultar resultados estudios de laboratorio', 'banco_sangre' => 'Consultar atención de banco de sangre', 'patologia' => 'Consultar resultados estudios de patología', 'imagen' => 'Consultar resultados estudios de imagen'][$area];
        echo '<a class="' . ($vista === 'pendientes' ? 'activo' : '') . '" href="' . e($base . '?a=' . $area . '&v=pendientes') . '">' . icono('reloj') . '<span>' . e($t_p) . '</span>' . ($pend ? '<i class="contador">' . $pend . '</i>' : '') . '</a>';
        echo '<a class="' . ($vista === 'resultados' ? 'activo' : '') . '" href="' . e($base . '?a=' . $area . '&v=resultados') . '">' . icono('check') . '<span>' . e($t_r) . '</span></a>';
    }
    if (puede($cat_perm)) echo '<a class="' . ($vista === 'catalogo' ? 'activo' : '') . '" href="' . e($base . '?a=' . $area . '&v=catalogo') . '">' . icono('lista') . '<span>Catálogo de ' . e(mb_strtolower($titulo_mod)) . '</span></a>';
    echo '</nav>';

    $vistas = resource_path('php/estudios/');
    if ($vista === 'catalogo') require $vistas . 'catalogo.php';
    elseif ($vista === 'resultados') require $vistas . 'resultados.php';
    else require $vistas . 'pendientes.php';
    layout_fin();
}
