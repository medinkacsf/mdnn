<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Respuestas JSON para los formularios: municipios, código postal y buscador de catálogos oficiales (NOM-024). */
class CatalogosController extends Controller
{
    /** Municipios de una entidad: [{id, nombre}]. ?e=clave INEGI (2 dígitos) */
    public function municipios(Request $r): JsonResponse
    {
        $e = (string) $r->query('e', '');
        $lista = preg_match('/^\d{2}$/', $e) && $e !== '88'
            ? filas('SELECT id, nombre FROM ' . T_MUNICIPIOS . ' x_T_MUNICIPIOS WHERE entidad_clave = ? ORDER BY nombre', [$e]) : [];
        return response()->json($lista, 200, ['Cache-Control' => 'private, max-age=3600'], JSON_UNESCAPED_UNICODE);
    }

    /** Código postal → entidad, municipio y colonias (Catálogo Nacional de Códigos Postales). */
    public function codigoPostal(Request $r): JsonResponse
    {
        $cp = (string) $r->query('cp', '');
        if (!preg_match('/^[0-9]{5}$/', $cp)) return response()->json((object) []);
        $f = filas('SELECT c.asentamiento, c.tipo_asentamiento, m.id AS municipio_id, m.nombre AS municipio, m.entidad_clave, e.nombre AS entidad
                      FROM ' . T_CODIGOS_POSTALES . ' c JOIN ' . T_MUNICIPIOS . ' m ON m.id = c.municipio_id JOIN ' . T_ENTIDADES . ' e ON e.clave = m.entidad_clave
                     WHERE c.codigo_postal = ? ORDER BY c.asentamiento', [$cp]);
        if (!$f) return response()->json(['error' => 'Ese código postal no está en el catálogo.'], 200, [], JSON_UNESCAPED_UNICODE);
        return response()->json([
            'estado'        => $f[0]['entidad_clave'],
            'estado_nombre' => $f[0]['entidad'],
            'municipio_id'  => (int) $f[0]['municipio_id'],
            'municipio'     => $f[0]['municipio'],
            'colonias'      => array_map(fn ($x) => ['nombre' => $x['asentamiento'], 'tipo' => $x['tipo_asentamiento']], $f),
        ], 200, ['Cache-Control' => 'private, max-age=300'], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Buscador de los catálogos oficiales para los campos con autocompletar.
     * ?c=procedimientos|cif|nacionalidades|religiones|cie10|formacion|localidades&q=texto
     *   formacion: &g=grado · localidades: &m=id del municipio
     * Responde [{"texto": "4701 · APENDICECTOMÍA LAPAROSCÓPICA"}]
     */
    public function buscar(Request $r): JsonResponse
    {
        $q = trim((string) $r->query('q', ''));
        $c = (string) $r->query('c', '');
        $responder = fn (array $x) => response()->json($x, 200, ['Cache-Control' => 'private, max-age=300'], JSON_UNESCAPED_UNICODE);
        if (mb_strlen($q) < 2) return $responder([]);
        $palabras = array_slice(array_values(array_filter(preg_split('/\s+/', $q))), 0, 5);
        $like = fn (string $col) => '(' . implode(' AND ', array_fill(0, count($palabras), "$col LIKE ?")) . ')';
        $pal = array_map(fn ($p) => '%' . $p . '%', $palabras);

        if ($c === 'localidades') {
            // Solo el nombre: el formulario lo guarda y el servidor busca la clave
            $m = (int) $r->query('m', 0);
            if (!$m) return $responder([]);
            $f = filas('SELECT nombre FROM ' . T_LOCALIDADES . ' x_T_LOCALIDADES WHERE municipio_id = ? AND ' . $like('nombre') . ' ORDER BY nombre LIKE ? DESC, clave LIMIT 30', [$m, ...$pal, $q . '%']);
            return $responder(array_map(fn ($x) => ['texto' => $x['nombre']], $f));
        }
        if ($c === 'procedimientos') {
            // CIE-9-MC de SIMA (cat_proc)
            $f = filas('SELECT cie9 AS k, procedimiento AS t FROM cat_proc WHERE cie9 LIKE ? OR ' . $like('procedimiento') . ' ORDER BY cie9 LIKE ? DESC, procedimiento LIMIT 30', [$q . '%', ...$pal, $q . '%']);
            return $responder(array_map(fn ($x) => ['texto' => $x['k'] . ' · ' . $x['t']], $f));
        }
        if ($c === 'cie10') {
            // Acepta la clave con o sin punto (K35.8 = K358)
            $k = strtoupper(str_replace('.', '', $q));
            $f = filas('SELECT clave AS k, descripcion AS t FROM ' . T_CIE10 . ' x_T_CIE10 WHERE vigente = 1 AND (clave LIKE ? OR ' . $like('descripcion') . ') ORDER BY clave LIKE ? DESC, clave LIMIT 30', [$k . '%', ...$pal, $k . '%']);
            return $responder(array_map(fn ($x) => ['texto' => $x['k'] . ' · ' . $x['t']], $f));
        }
        $catalogo = ['procedimientos' => 'procedimiento', 'cif' => 'cif', 'nacionalidades' => 'nacionalidad', 'religiones' => 'religion',
                     'formacion' => 'formacion', 'lenguas' => 'lengua_indigena'][$c] ?? null;
        if (!$catalogo) return $responder([]);
        $donde = 'catalogo = ?';
        $params = [$catalogo];
        if ($c === 'formacion' && (string) $r->query('g', '') !== '') { $donde .= " AND JSON_EXTRACT(extra, '$.grado') = ?"; $params[] = (int) $r->query('g'); }
        $f = filas("SELECT clave AS k, nombre AS t FROM " . T_CATALOGOS . " x_T_CATALOGOS WHERE $donde AND (clave LIKE ? OR " . $like('nombre') . ')'
                 . ' ORDER BY clave LIKE ? DESC, nombre LIKE ? DESC, nombre LIMIT 25', [...$params, $q . '%', ...$pal, $q . '%', $q . '%']);
        return $responder(array_map(fn ($x) => ['texto' => $x['k'] . ' · ' . $x['t']], $f));
    }
}
