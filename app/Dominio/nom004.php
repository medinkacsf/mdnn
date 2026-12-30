<?php
require_once __DIR__ . '/notas.php';
require_once __DIR__ . '/ordenes.php';
require_once __DIR__ . '/farmacia.php';
// Reglas de la NOM-004 para las notas clínicas.
// La base de datos también las hace cumplir (triggers); aquí se revisan
// antes para mostrar al usuario qué le falta, campo por campo.

const PRONOSTICOS = [
    'Bueno para la vida y la función',
    'Bueno para la vida, reservado para la función',
    'Reservado a evolución',
    'Malo para la vida',
];

/** Regresa la lista de etiquetas de campos obligatorios vacíos. */
function campos_faltantes(array $campos, array $contenido): array
{
    $faltan = [];
    foreach ($campos as $c) {
        if (!empty($c['requerido']) && trim((string) ($contenido[$c['campo']] ?? '')) === '') {
            $faltan[] = $c['etiqueta'];
        }
    }
    return $faltan;
}

/** Limpia lo que llega del formulario: solo acepta los campos del tipo de nota. */
function contenido_desde_post(array $campos, array $post): array
{
    $c = [];
    foreach ($campos as $campo) {
        $v = trim((string) ($post[$campo['campo']] ?? ''));
        if ($v !== '') $c[$campo['campo']] = mb_substr($v, 0, 10000);
    }
    return $c;
}

/** Resumen de los últimos signos vitales en una línea. */
function resumen_signos(?array $s): string
{
    if (!$s) return '';
    $partes = [];
    if ($s['ta_sistolica'])  $partes[] = 'T/A ' . $s['ta_sistolica'] . '/' . $s['ta_diastolica'];
    if ($s['fc'])            $partes[] = 'FC ' . $s['fc'];
    if ($s['fr'])            $partes[] = 'FR ' . $s['fr'];
    if ($s['temperatura'])   $partes[] = 'Temp ' . $s['temperatura'] . ' °C';
    if ($s['spo2'])          $partes[] = 'SpO2 ' . $s['spo2'] . ' %';
    if ($s['glucosa'])       $partes[] = 'Glucosa ' . $s['glucosa'];
    return implode(' · ', $partes) . ' (' . date('d/m H:i', strtotime($s['tomado_en'])) . ')';
}

/* ================================================================ CIE-10 (CAT_DIAGNOSTICOS, NOM-024) */

/** Claves CIE-10 al inicio de cada línea del texto de diagnósticos. Acepta K35.8 o K358; regresa la clave oficial (K358, I10X). */
function cie10_claves_texto(string $texto): array
{
    preg_match_all('/^\s*([A-Za-z][0-9]{2}(?:\.?[0-9X]{1,2})?)(?=[\s·\-:,]|$)/mu', $texto, $m);
    $r = [];
    foreach ($m[1] as $k) {
        $k = strtoupper(str_replace('.', '', $k));
        if (strlen($k) === 3 && !valor('SELECT 1 FROM ' . T_CIE10 . ' x_T_CIE10 WHERE clave = ?', [$k]) && valor('SELECT 1 FROM ' . T_CIE10 . ' x_T_CIE10 WHERE clave = ?', [$k . 'X'])) $k .= 'X';
        $r[$k] = $k;
    }
    return array_values($r);
}

/** Edad del paciente en la unidad del catálogo (H horas, D días, M meses, A años). */
function cie10_edad_en(string $nacimiento, string $unidad): int
{
    $d = (new DateTime($nacimiento))->diff(new DateTime('today'));
    return match ($unidad) { 'H' => $d->days * 24, 'D' => $d->days, 'M' => $d->y * 12 + $d->m, default => $d->y };
}

/**
 * Revisa las claves contra el catálogo oficial: que existan, que sean vigentes para
 * codificar, y que correspondan al sexo y la edad del paciente (LSEX, LINF, LSUP).
 * Regresa ['validas' => [claves], 'errores' => [texto], 'avisos' => [texto]].
 */
function cie10_revisar(int $atencion_id, string $texto): array
{
    $r = ['validas' => [], 'errores' => [], 'avisos' => []];
    $p = fila('SELECT p.sexo, p.fecha_nacimiento FROM ' . T_ATENCIONES . ' a JOIN ' . T_PACIENTES . ' p ON p.id = a.paciente_id WHERE a.id = ?', [$atencion_id]);
    $con_reglas = true;
    $unid = ['H' => 'horas', 'D' => 'días', 'M' => 'meses', 'A' => 'años'];
    foreach (cie10_claves_texto($texto) as $k) {
        $c = fila('SELECT * FROM ' . T_CIE10 . ' x_T_CIE10 WHERE clave = ?', [$k]);
        if (!$c) { $r['avisos'][] = $k . ' no está en el catálogo CIE-10; no se registró como diagnóstico.'; continue; }
        if ($con_reglas) {
            if ($c['vigente'] !== null && !(int) $c['vigente']) {
                $r['avisos'][] = $k . ' no es vigente para codificar (usa una subcategoría de 4 caracteres); no se registró.';
                continue;
            }
            // cie10.sexo y pacientes.sexo usan las mismas letras: H hombre, M mujer
            if ($p && $c['sexo'] && in_array($p['sexo'], ['H', 'M'], true) && $c['sexo'] !== $p['sexo']) {
                $r['errores'][] = $k . ' es solo para ' . ($c['sexo'] === 'H' ? 'hombres' : 'mujeres') . ' y no corresponde al sexo del paciente.';
                continue;
            }
            if ($p && $p['fecha_nacimiento']) {
                foreach (['edad_minima' => 'mínima', 'edad_maxima' => 'máxima'] as $col => $t) {
                    if (!$c[$col] || !preg_match('/^([0-9]{3})([HDMA])$/', $c[$col], $m)) continue;
                    $edad = cie10_edad_en($p['fecha_nacimiento'], $m[2]);
                    if (($col === 'edad_minima' && $edad < (int) $m[1]) || ($col === 'edad_maxima' && $edad > (int) $m[1])) {
                        $r['errores'][] = $k . ': la edad ' . $t . ' para este diagnóstico es ' . (int) $m[1] . ' ' . $unid[$m[2]] . ' y no corresponde a la edad del paciente.';
                        continue 2;
                    }
                }
            }
        }
        $r['validas'][] = $k;
    }
    return $r;
}

/** Pasa las claves CIE-10 escritas en la nota a diag_pac (diagnósticos de la atención). Regresa los avisos. */
function cie10_registrar(int $a, int $nota_id, string $texto, int $usuario_id): array
{
    $rev = cie10_revisar($a, $texto);
    $exp = (int) valor('SELECT Id_exp FROM dat_ingreso WHERE id_atencion = ?', [$a]);
    $hay_principal = (bool) valor("SELECT COUNT(*) FROM diag_pac WHERE id_atencion = ? AND tipo = 'principal'", [$a]);
    foreach ($rev['validas'] as $clave) {
        if (valor('SELECT 1 FROM diag_pac WHERE id_atencion = ? AND id_cie10 = ?', [$a, $clave])) continue;
        $desc = (string) valor('SELECT diagnostico FROM cat_diag WHERE id_cie10 = ?', [$clave]);
        q('INSERT INTO diag_pac (Id_exp, id_usua, diag_paciente, fecha, id_atencion, id_cie10, tipo, nota) VALUES (?, ?, ?, NOW(), ?, ?, ?, ?)',
          [$exp, $usuario_id, mb_substr($clave . ' ' . $desc, 0, 100), $a, $clave, $hay_principal ? 'secundario' : 'principal', (string) $nota_id]);
        $hay_principal = true;
    }
    return $rev['avisos'];
}
