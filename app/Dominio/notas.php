<?php
/*
 * Notas clínicas sobre las tablas de notas de SIMA (dat_nevol, dat_not_ingreso, dat_hclinica…).
 *
 * Cada nota se identifica en las pantallas con un número único: tipo × 100 000 000 + llave de su tabla
 * (la nota de evolución 25 es la 400000025). Así una sola lista puede mezclar notas de varias tablas.
 *
 * T_NOTAS        lista de todas las notas (sin su contenido)    → para contar y listar
 * T_NOTAS_DATOS  lo mismo con su contenido en `datos` (JSON)    → para leer e imprimir
 * T_TIPOS_NOTA   los tipos definidos en tipos_nota.php
 * Para escribir se usan las funciones de abajo (guardar_borrador, firmar_nota, nota_anular, nota_descartar).
 */
require_once __DIR__ . '/tipos_nota.php';

const NOTA_BASE = 100000000;

function nota_gid(array $tipo, int $pk): int { return (int) $tipo['id'] * NOTA_BASE + $pk; }

/** [tipo, llave] de un número de nota. */
function nota_partes(int $gid): array
{
    $id_tipo = intdiv($gid, NOTA_BASE);
    foreach (tipos_nota_sima() as $t) if ($t['id'] === $id_tipo) return [$t, $gid % NOTA_BASE];
    throw new RuntimeException('La nota no existe.');
}

function tipo_nota_clave(string $clave): ?array { return tipos_nota_sima()[$clave] ?? null; }

function tipo_nota(int $id): ?array
{
    foreach (tipos_nota_sima() as $t) if ($t['id'] === $id) return $t;
    return null;
}

/** Tipos de nota que la persona actual puede escribir (según sus permisos notas.<grupo>.crear). */
function tipos_nota_para(string $rol = ''): array
{
    $t = array_values(tipos_nota_sima());
    usort($t, fn($a, $b) => $a['orden'] <=> $b['orden']);
    return array_values(array_filter($t, fn($x) => puede_nota($x)));
}

/** Resumen de signos en texto, desde columnas SQL (para el JSON de la nota). */
function sql_resumen_signos(string $p, array $c): string
{
    $col = fn($k) => isset($c[$k]) ? "NULLIF(TRIM($p.`{$c[$k]}`), '')" : 'NULL';
    $num = fn($k) => isset($c[$k]) ? "NULLIF(NULLIF(TRIM($p.`{$c[$k]}`), ''), '0')" : 'NULL';
    return "NULLIF(CONCAT_WS(' · ',
        IF({$num('ta_s')} IS NULL, NULL, CONCAT('T/A ', {$col('ta_s')}, '/', IFNULL({$col('ta_d')}, '—'))),
        IF({$num('fc')} IS NULL, NULL, CONCAT('FC ', {$col('fc')})), IF({$num('fr')} IS NULL, NULL, CONCAT('FR ', {$col('fr')})),
        IF({$num('temp')} IS NULL, NULL, CONCAT('Temp ', {$col('temp')}, ' °C')), IF({$num('spo2')} IS NULL, NULL, CONCAT('SpO2 ', {$col('spo2')}, ' %')),
        IF({$num('peso')} IS NULL, NULL, CONCAT('Peso ', {$col('peso')}, ' kg')), IF({$num('talla')} IS NULL, NULL, CONCAT('Talla ', {$col('talla')}))), '')";
}

/** Subconsulta UNION con todas las notas. $datos: incluir el contenido. */
function sql_notas(bool $datos): string
{
    static $cache = [];
    if (isset($cache[$datos])) return $cache[$datos];
    $txt = fn(string $x) => "CONVERT($x USING utf8mb4) COLLATE utf8mb4_unicode_ci";
    $partes = [];
    foreach (tipos_nota_sima() as $t) {
        $f = "n.`{$t['fecha']}`";
        $atencion = !empty($t['por_paciente'])
            ? "(SELECT MAX(i.id_atencion) FROM dat_ingreso i WHERE i.Id_exp = n.Id_exp)"
            : 'n.id_atencion';
        $paciente = !empty($t['por_paciente']) ? 'n.Id_exp' : '(SELECT i.Id_exp FROM dat_ingreso i WHERE i.id_atencion = n.id_atencion)';
        $sel = "SELECT {$t['id']} * " . NOTA_BASE . " + n.`{$t['pk']}` AS id, {$t['id']} AS tipo_nota_id, " . $txt("'{$t['clave']}'") . " AS clave,
                $atencion AS atencion_id, $paciente AS paciente_id, " . $txt('IFNULL(n.estado_nota, \'firmada\')') . " AS estado,
                CAST(n.`{$t['usuario']}` AS UNSIGNED) AS autor_id, $f AS creado_en,
                IF(IFNULL(n.estado_nota, 'firmada') = 'borrador', NULL, IFNULL(n.firmada_en, $f)) AS firmada_en,
                IF(IFNULL(n.estado_nota, 'firmada') = 'borrador', NULL, CAST(n.`{$t['usuario']}` AS UNSIGNED)) AS firmada_por,
                " . $txt('n.hash_firma') . " AS hash_firma, IF(n.rectifica_a IS NULL, NULL, {$t['id']} * " . NOTA_BASE . " + n.rectifica_a) AS rectifica_a,
                n.anulada_por, " . $txt('n.motivo_anulacion') . " AS motivo_anulacion, NULL AS anulada_en";
        if ($datos) {
            $pares = [];
            foreach ($t['campos'] as $c) {
                if (($c['tipo'] ?? '') === 'seccion') continue;
                if ($c['tipo'] === 'signos') {
                    $resumen = $c['cols'] ? sql_resumen_signos('n', $c['cols'])
                        : '(SELECT ' . sql_resumen_signos('s', SV_COLUMNAS_SIMA) . " FROM signos_vitales s WHERE s.id_atencion = $atencion AND s.fecha_registro = $f ORDER BY s.id_sig DESC LIMIT 1)";
                    $pares[] = "'_signos', $resumen";
                    continue;
                }
                $pares[] = "'{$c['campo']}', n.`{$c['campo']}`";
            }
            $sel .= ', JSON_OBJECT(' . implode(', ', $pares) . ') AS datos';
        }
        $partes[] = $sel . " FROM `{$t['tabla']}` n";
    }
    return $cache[$datos] = '(' . implode("\n UNION ALL ", $partes) . ')';
}

function sql_tipos_nota(): string
{
    $partes = [];
    foreach (tipos_nota_sima() as $t) {
        $partes[] = sprintf("SELECT %d AS id, '%s' AS clave, '%s' AS nombre, '%s' AS numeral_nom, '%s' AS area, %d AS orden, 1 AS version, 1 AS activo",
            $t['id'], $t['clave'], str_replace("'", "''", $t['nombre']), $t['numeral_nom'], $t['area'], $t['orden']);
    }
    return '(' . implode(' UNION ALL ', $partes) . ')';
}

define('T_NOTAS', sql_notas(false));
define('T_NOTAS_DATOS', sql_notas(true));
define('T_TIPOS_NOTA', sql_tipos_nota());

/** Contenido de una nota leída de T_NOTAS_DATOS (sin campos vacíos). */
function nota_contenido(?array $nota): array
{
    if (!$nota || empty($nota['datos'])) return [];
    $c = json_decode($nota['datos'], true) ?: [];
    return array_filter($c, fn($v) => $v !== null && !in_array(trim((string) $v), ['', '0000-00-00', '00:00:00', '0000-00-00 00:00:00'], true));
}

/** Una nota con autor, para leer. */
function nota_leer(int $gid): ?array
{
    return fila("SELECT n.*, TRIM(CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos)) AS autor, us.cedula AS autor_cedula
                   FROM " . T_NOTAS_DATOS . " n LEFT JOIN " . SQL_USUARIOS . " us ON us.id = n.autor_id WHERE n.id = ?", [$gid]);
}

/* ------------------------------------------------------------ Escritura */

/** Fila de la tabla de la nota a partir del contenido del formulario. */
function nota_fila(array $tipo, array $contenido): array
{
    $fila = [];
    foreach ($tipo['campos'] as $c) {
        if (($c['tipo'] ?? '') === 'seccion') continue;
        if ($c['tipo'] === 'signos') {
            foreach ($c['cols'] as $k => $col) $fila[$col] = $contenido['_sv'][$k] ?? null;
            continue;
        }
        $v = $contenido[$c['campo']] ?? null;
        if ($c['tipo'] === 'fecha_hora' && $v) $v = str_replace('T', ' ', $v);
        $fila[$c['campo']] = $v;
    }
    return $fila;
}

/** Guarda los signos de la nota en signos_vitales (si la tabla no tiene sus propias columnas), con la misma fecha. */
function nota_signos_guardar(array $tipo, int $a, string $fecha, array $contenido, int $usuario_id): void
{
    $campo = current(array_filter($tipo['campos'], fn($c) => ($c['tipo'] ?? '') === 'signos'));
    if (!$campo || $campo['cols'] || !empty($tipo['por_paciente'])) return;
    $sv = array_filter($contenido['_sv'] ?? [], fn($v) => $v !== '' && $v !== null);
    q('DELETE FROM signos_vitales WHERE id_atencion = ? AND fecha_registro = ?', [$a, $fecha]);
    if (!$sv) return;
    $area = valor('SELECT area FROM dat_ingreso WHERE id_atencion = ?', [$a]) ?: 'HOSPITALIZACIÓN';
    q('INSERT INTO signos_vitales (id_atencion, id_usua, fecha, hora, fecha_registro, p_sistol, p_diastol, fcard, fresp, temper, satoxi, peso, talla, niv_dolor, tam, tipo, neonato, fcardf)
       VALUES (?, ?, DATE(?), DATE_FORMAT(?, \'%H\'), ?, ?, ?, ?, ?, ?, ?, ?, ?, \'\', \'\', ?, \'NO\', \'\')',
      [$a, $usuario_id, $fecha, $fecha, $fecha, $sv['ta_s'] ?? '', $sv['ta_d'] ?? '', $sv['fc'] ?? '', $sv['fr'] ?? '', $sv['temp'] ?? '', $sv['spo2'] ?? '',
       (float) ($sv['peso'] ?? 0), (float) ($sv['talla'] ?? 0), $area]);
}

/** Guarda (crea o actualiza) un borrador. Regresa el número de la nota. */
function guardar_borrador(int $atencion_id, array $tipo, array $contenido, ?int $nota_id, int $usuario_id, ?int $rectifica_a = null): int
{
    $fila = nota_fila($tipo, $contenido);
    if (isset($tipo['al_guardar'])) $fila = ($tipo['al_guardar'])($fila);
    $tabla = $tipo['tabla'];
    if ($nota_id) {
        [$t, $pk] = nota_partes($nota_id);
        $n = fila("SELECT `{$t['usuario']}` AS autor, estado_nota, `{$t['fecha']}` AS fecha FROM `$tabla` WHERE `{$t['pk']}` = ?", [$pk]);
        if (!$n || $n['estado_nota'] !== 'borrador' || (int) $n['autor'] !== $usuario_id) throw new RuntimeException('Solo quien la escribió puede editar el borrador.');
        $fila = sin_nulos($tabla, $fila);
        q("UPDATE `$tabla` SET " . implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($fila))) . " WHERE `{$t['pk']}` = ?", [...array_values($fila), $pk]);
        nota_signos_guardar($tipo, $atencion_id, $n['fecha'], $contenido, $usuario_id);
        auditar('nota.editar', $tabla, $pk, ['tipo' => $tipo['clave']]);
        return $nota_id;
    }
    $fecha = date('Y-m-d H:i:s');
    $fila[$tipo['fecha']] = $fecha;
    $fila[$tipo['usuario']] = $usuario_id;
    if (!empty($tipo['por_paciente'])) $fila['Id_exp'] = (int) valor('SELECT Id_exp FROM dat_ingreso WHERE id_atencion = ?', [$atencion_id]);
    else $fila['id_atencion'] = $atencion_id;
    $fila['estado_nota'] = 'borrador';
    if ($rectifica_a) { [, $pk_orig] = nota_partes($rectifica_a); $fila['rectifica_a'] = $pk_orig; }
    $fila = sin_nulos($tabla, $fila);
    q("INSERT INTO `$tabla` (" . implode(', ', array_map(fn($k) => "`$k`", array_keys($fila))) . ') VALUES (' . implode(', ', array_fill(0, count($fila), '?')) . ')', array_values($fila));
    $pk = (int) ultimo_id();
    nota_signos_guardar($tipo, $atencion_id, $fecha, $contenido, $usuario_id);
    auditar('nota.crear', $tabla, $pk, ['tipo' => $tipo['clave']]);
    return nota_gid($tipo, $pk);
}

/** Firma la nota. Después de esto ya no se puede modificar. */
function firmar_nota(int $nota_id, int $usuario_id): void
{
    [$t, $pk] = nota_partes($nota_id);
    $n = nota_leer($nota_id);
    if (!$n || (int) $n['autor_id'] !== $usuario_id) throw new RuntimeException('Solo quien elaboró la nota puede firmarla.');
    $hash = hash('sha256', $t['tabla'] . '|' . $pk . '|' . $n['datos'] . '|' . $usuario_id);
    q("UPDATE `{$t['tabla']}` SET estado_nota = 'firmada', firmada_en = NOW(), hash_firma = ? WHERE `{$t['pk']}` = ?", [$hash, $pk]);
    auditar('nota.firmar', $t['tabla'], $pk, ['tipo' => $t['clave'], 'hash' => $hash]);
}

function nota_anular(int $nota_id, string $motivo, int $usuario_id): void
{
    [$t, $pk] = nota_partes($nota_id);
    q("UPDATE `{$t['tabla']}` SET estado_nota = 'anulada', motivo_anulacion = ?, anulada_por = ? WHERE `{$t['pk']}` = ? AND estado_nota = 'firmada'", [$motivo, $usuario_id, $pk]);
    auditar('nota.anular', $t['tabla'], $pk, ['tipo' => $t['clave'], 'motivo' => $motivo]);
}

function nota_descartar(int $nota_id): void
{
    [$t, $pk] = nota_partes($nota_id);
    $fecha = valor("SELECT `{$t['fecha']}` FROM `{$t['tabla']}` WHERE `{$t['pk']}` = ? AND estado_nota = 'borrador'", [$pk]);
    if (!$fecha) return;
    if (empty($t['por_paciente'])) {
        $a = valor("SELECT id_atencion FROM `{$t['tabla']}` WHERE `{$t['pk']}` = ?", [$pk]);
        $c = current(array_filter($t['campos'], fn($c) => ($c['tipo'] ?? '') === 'signos'));
        if ($c && !$c['cols']) q('DELETE FROM signos_vitales WHERE id_atencion = ? AND fecha_registro = ?', [$a, $fecha]);
    }
    q("DELETE FROM `{$t['tabla']}` WHERE `{$t['pk']}` = ? AND estado_nota = 'borrador'", [$pk]);
    auditar('nota.descartar', $t['tabla'], $pk, ['tipo' => $t['clave']]);
}
