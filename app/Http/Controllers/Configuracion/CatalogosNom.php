<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de ../../../tmp/port/x/catalogos_nom.php */
class CatalogosNom extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Configuración › Catálogos NOM-024: consulta de los Catálogos Fundamentales del
        // Apéndice Normativo A de la NOM-024-SSA3-2012 (fuente SIRES / DGIS). Solo lectura.
        
        if (!\App\Support\Permisos::configurar(auth()->user())) requiere_permiso('config.diagnosticos');
        
        /** clave => [identificador, nombre, órgano rector, tabla, columna clave, columna texto, columnas extra [col => título], uso en el sistema] */
        $catalogos = [
            'entidades'      => ['CAT_ENTIDADES', 'Entidades federativas', 'INEGI', 'entidades', 'clave', 'nombre_oficial', ['abreviatura' => 'Abrev.'], 'Estado de nacimiento y de residencia del paciente; CURP.'],
            'municipios'     => ['CAT_MUNICIPIOS', 'Municipios', 'INEGI', 'municipios', 'CONCAT(entidad_clave, clave)', 'nombre', ['entidad_clave' => 'Entidad'], 'Municipio de residencia del paciente.'],
            'nacionalidades' => ['CAT_NACIONALIDAD', 'Nacionalidad', 'RENAPO', "(SELECT *, JSON_UNQUOTE(JSON_EXTRACT(extra, '$.pais')) AS pais FROM catalogos_oficiales WHERE catalogo = 'nacionalidad') o", 'clave', 'nombre', ['pais' => 'País'], 'Nacionalidad del paciente.'],
            'religiones'     => ['CAT_RELIGION', 'Religiones', 'INEGI', "(SELECT * FROM catalogos_oficiales WHERE catalogo = 'religion') o", 'clave', 'nombre', ['grupo' => 'Grupo'], 'Religión del paciente (solo si la institución lo requiere).'],
            'procedimientos' => ['CAT_PROCEDIMIENTOS', 'Procedimientos (CIE-9-MC)', 'DGIS/CEMECE', "(SELECT * FROM catalogos_oficiales WHERE catalogo = 'procedimiento') o", 'clave', 'nombre', ['grupo' => 'Capítulo'], 'Procedimiento de las cirugías (Agenda quirúrgica y Médico).'],
            'cif'            => ['CAT_CIF', 'Clasificación Internacional del Funcionamiento', 'DGIS/CEMECE', "(SELECT * FROM catalogos_oficiales WHERE catalogo = 'cif') o", 'clave', 'nombre', ['grupo' => 'Componente'], 'NOM-039-SSA-2023, certificación de la discapacidad.'],
            'diagnosticos'   => ['CAT_DIAGNOSTICOS', 'Diagnósticos (CIE-10)', 'DGIS/CEMECE', 'cie10', 'clave', 'descripcion', ['sexo' => 'Sexo', 'edad_minima' => 'Edad mín.', 'edad_maxima' => 'Edad máx.', 'vigente' => 'Vigente'], 'Diagnósticos de las notas: valida sexo y edad del paciente al firmar.'],
            'codigos'        => ['CODIGO_POSTAL', 'Códigos postales', 'Correos de México', '(SELECT cp.*, m.nombre AS municipio, m.entidad_clave FROM codigos_postales cp JOIN municipios m ON m.id = cp.municipio_id) c', 'codigo_postal', 'asentamiento', ['tipo_asentamiento' => 'Tipo', 'municipio' => 'Municipio', 'entidad_clave' => 'Entidad'], 'Código postal y colonia del paciente (llena estado y municipio).'],
            'localidades'    => ['CAT_LOCALIDADES', 'Localidades', 'INEGI', '(SELECT l.*, m.entidad_clave, m.nombre AS municipio FROM localidades l JOIN municipios m ON m.id = l.municipio_id) l', 'cvegeo', 'nombre', ['entidad_clave' => 'Entidad', 'municipio' => 'Municipio'], 'Localidad de residencia del paciente.'],
            'lenguas'        => ['CAT_LENGUAS_INDIGENAS', 'Lenguas indígenas', 'INALI', "(SELECT *, JSON_UNQUOTE(JSON_EXTRACT(extra, '$.agrupacion')) AS agrupacion FROM catalogos_oficiales WHERE catalogo = 'lengua_indigena') o", 'clave', 'nombre', ['grupo' => 'Familia', 'agrupacion' => 'Agrupación'], 'Lengua indígena del paciente (si se considera indígena).'],
            'formacion'      => ['CAT_FORMACION', 'Formación académica', 'SEP / DGIS', "(SELECT * FROM catalogos_oficiales WHERE catalogo = 'formacion') o", 'clave', 'nombre', ['grupo' => 'Agrupación'], 'Escolaridad y formación académica del paciente.'],
            'medicamentos'   => ['CAT_MEDICAMENTOS', 'Medicamentos', 'Farmacia del hospital (item)', "(SELECT * FROM " . T_PRODUCTOS . " x WHERE tipo = 'medicamento') m", 'clave', 'nombre', ['nombre_comercial' => 'Comercial', 'concentracion' => 'Concentración', 'contenido' => 'Contenido'], 'Recetas, indicaciones y farmacia. Se edita en Farmacia › Catálogo.'],
        ];
        $faltantes = ['CAT_CLUES' => 'Clave Única de Establecimientos de Salud'];
        $componentes = ['b' => 'Funciones corporales', 's' => 'Estructuras corporales', 'd' => 'Actividades y participación', 'e' => 'Factores ambientales'];
        
        $sin_script = [];
        $conteos = [];
        foreach ($catalogos as $k => $c) {
            try { $conteos[$k] = (int) valor("SELECT COUNT(*) FROM {$c[3]}"); } catch (PDOException) { $conteos[$k] = null; }
        }
        $k = isset($catalogos[$get['c'] ?? '']) ? $get['c'] : 'procedimientos';
        [$ident, $nombre, $rector, $tabla, $col_k, $col_t, $extras, $uso] = $catalogos[$k];
        $q = trim((string) ($get['q'] ?? ''));
        $pagina = max(1, (int) ($get['p'] ?? 1));
        $por = 50;
        $filas = []; $total = 0;
        if ($conteos[$k] !== null) {
            $where = '1'; $params = [];
            if ($q !== '') {
                $pal = array_slice(array_filter(preg_split('/\s+/', $q)), 0, 5);
                $where = "($col_k LIKE ? OR (" . implode(' AND ', array_fill(0, count($pal), "$col_t LIKE ?")) . '))';
                $params = array_merge([($k === 'diagnosticos' ? str_replace('.', '', $q) : $q) . '%'], array_map(fn($x) => "%$x%", $pal));
            }
            $sel = implode('', array_map(fn($c) => ", $c", array_keys($extras)));
            try {
                $total = (int) valor("SELECT COUNT(*) FROM $tabla WHERE $where", $params);
                $filas = filas("SELECT $col_k AS k, $col_t AS t$sel FROM $tabla WHERE $where ORDER BY k LIMIT $por OFFSET " . (($pagina - 1) * $por), $params);
            } catch (PDOException) {
                $extras = [];   // faltan columnas de un script pendiente
                $total = (int) valor("SELECT COUNT(*) FROM $tabla WHERE $where", $params);
                $filas = filas("SELECT $col_k AS k, $col_t AS t FROM $tabla WHERE $where ORDER BY k LIMIT $por OFFSET " . (($pagina - 1) * $por), $params);
            }
        }
        $paginas = max(1, (int) ceil($total / $por));
        $unid = ['H' => 'horas', 'D' => 'días', 'M' => 'meses', 'A' => 'años'];
        $fmt = fn(string $c, $v) => match (true) {
                $c === 'sexo' => ['H' => 'Solo hombres', 'M' => 'Solo mujeres'][$v] ?? '—',
            $c === 'vigente' => $v === null ? '—' : ((int) $v ? 'Sí' : 'No'),
            in_array($c, ['edad_minima', 'edad_maxima'], true) => $v && preg_match('/^([0-9]{3})([HDMA])$/', $v, $m) ? (int) $m[1] . ' ' . $unid[$m[2]] : '—',
            default => (string) $v,
        };
        $enlace = fn(array $x) => '?' . http_build_query(array_merge(['c' => $k, 'q' => $q], $x));

        $titulo_pagina = 'Catálogos NOM-024';
        return view('configuracion.catalogos_nom', get_defined_vars());
    }
}
