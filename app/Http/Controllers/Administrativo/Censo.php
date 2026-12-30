<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/administrativo/censo/index.php */
class Censo extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Administrativo › Censo y camas
        // Censo por área, cambio de cama, alta administrativa y estado de las camas.
        $u = usuario_actual();
        requiere_permiso('camas');
        
        if (request()->isMethod('post')) {
            csrf_verificar();
            requiere_permiso('camas.asignar');
            $accion = $post['accion'] ?? '';
            try {
                \DB::beginTransaction();
                if ($accion === 'cambiar') {
                    asignar_cama((int) $post['atencion_id'], (int) $post['cama_id']);
                    avisar('ok', 'Cama asignada. La anterior quedó "en limpieza".');
                } elseif ($accion === 'alta') {
                    dar_alta((int) $post['atencion_id'], $post['motivo_alta'] ?? '', !empty($post['sin_nota']), trim($post['justificacion'] ?? ''));
                    avisar('ok', 'Alta registrada. La cama quedó "en limpieza" y la cuenta sigue abierta en Cuentas.');
                } elseif ($accion === 'estado_cama') {
                    $c = fila('SELECT * FROM ' . T_CAMAS . ' x_T_CAMAS WHERE id = ?', [(int) $post['cama_id']]);
                    $nuevo = $post['estado'] ?? '';
                    if (!$c || $c['estado'] === 'ocupada') throw new RuntimeException('Una cama ocupada no cambia de estado aquí: primero cambia al paciente de cama o dalo de alta.');
                    if (!isset(MAPA_ESTADOS_CAMBIO[$nuevo])) throw new RuntimeException('Estado no válido.');
                    q('UPDATE cat_camas SET estatus = ? WHERE id = ?', [mb_strtoupper($nuevo), $c['id']]);
                    auditar('cama.estado', 'cat_camas', (int) $c['id'], ['registro' => 'Cama ' . $c['numero'], 'cambios' => ['estado' => [$c['estado'], $nuevo]]]);
                    avisar('ok', 'Cama ' . $c['numero'] . ': ' . MAPA_ESTADOS_CAMBIO[$nuevo] . '.');
                }
                \DB::commit();
            } catch (RuntimeException | PDOException $e) {
                if ((\DB::transactionLevel() > 0)) \DB::rollBack();
                avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
            }
            ir(url('administrativo/censo'));
        }
        
        $camas = filas(
            "SELECT c.id AS cama_id, c.numero, c.estado, c.seccion, a.nombre AS area, a.piso, a.orden,
                    at.id AS atencion_id, at.tipo, at.ingreso_en, at.motivo, p.id AS paciente_id, p.expediente, p.nombre, p.primer_apellido, p.segundo_apellido, p.alergias,
                    TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) AS edad, DATEDIFF(CURDATE(), DATE(at.ingreso_en)) + 1 AS dias,
                    TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)) AS medico, ase.nombre AS aseguradora,
                    (SELECT 1 FROM dat_egreso eg WHERE eg.id_atencion = at.id AND IFNULL(eg.estado_nota, 'firmada') = 'firmada' LIMIT 1) AS con_egreso,
                    DATE_FORMAT(at.alta_programada_en, '%d/%m %H:%i') AS aviso_alta
               FROM " . T_CAMAS . " c JOIN " . T_AREAS . " a ON a.id = c.area_id
               LEFT JOIN " . T_ATENCIONES . " at ON at.id = c.atencion_id LEFT JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
               LEFT JOIN " . SQL_USUARIOS . " m ON m.id = at.medico_tratante_id LEFT JOIN " . T_ASEGURADORAS . " ase ON ase.id = at.aseguradora_id
              WHERE c.activo = 1 ORDER BY a.orden, c.numero"
        );
        $por_area = [];
        foreach ($camas as $c) $por_area[$c['area'] . ($c['piso'] ? ' · ' . $c['piso'] : '')][] = $c;
        $sin_cama = filas(
            "SELECT at.id AS atencion_id, at.tipo, at.ingreso_en, p.id AS paciente_id, p.expediente, p.nombre, p.primer_apellido, p.segundo_apellido,
                    TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)) AS medico,
                    (SELECT 1 FROM dat_egreso eg WHERE eg.id_atencion = at.id AND IFNULL(eg.estado_nota, 'firmada') = 'firmada' LIMIT 1) AS con_egreso
               FROM " . T_ATENCIONES . " at JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id LEFT JOIN " . SQL_USUARIOS . " m ON m.id = at.medico_tratante_id
              WHERE at.estado = 'activa' AND at.tipo <> 'externo' AND NOT EXISTS (SELECT 1 FROM " . T_CAMAS . " x_T_CAMAS WHERE atencion_id = at.id) ORDER BY at.ingreso_en"
        );
        $ocupadas = count(array_filter($camas, fn($c) => $c['estado'] === 'ocupada'));
        $disponibles = count(array_filter($camas, fn($c) => in_array($c['estado'], ['libre', 'lista'], true)));
        $opciones_cama = camas_disponibles();
        $puede_mover = puede('camas.asignar');
        $chip_estado = ['libre' => 'chip--ok', 'lista' => 'chip--rosa', 'limpieza' => 'chip--aviso', 'mantenimiento' => 'chip--aviso', 'ocupada' => 'chip--primario'];
        $txt_estado = MAPA_ESTADOS_CAMBIO + ['ocupada' => 'Ocupada'];
        
        /** Botones de cambio de cama y alta para una atención activa. */
        $acciones = function (array $r) use ($puede_mover): string {
            $nombre = e(nombre_paciente($r));
            $h = '<span class="acciones-fila no-imprimir">';
            if (puede('caja')) $h .= '<a class="btn btn--chico" href="' . e(url('administrativo/cuentas/cuenta?a=' . (int) $r['atencion_id'])) . '">' . icono('caja') . 'Cuenta</a>';
            if ($puede_mover) {
                $h .= '<button class="btn btn--chico btn--suave" type="button" data-abrir-ventana="ventana-cama" data-valores="' . e(json_encode(['atencion_id' => $r['atencion_id'], '_paciente' => nombre_paciente($r)])) . '">' . icono('cama') . 'Cama</button>';
                $h .= '<button class="btn btn--chico btn--peligro" type="button" data-abrir-ventana="ventana-alta" data-valores="' . e(json_encode(['atencion_id' => $r['atencion_id'], '_paciente' => nombre_paciente($r), '_egreso' => (bool) $r['con_egreso'] || $r['tipo'] === 'consulta'])) . '">' . icono('flecha') . 'Alta</button>';
            }
            return $h . '</span>';
        };

        $titulo_pagina = 'Censo';
        return view('administrativo.censo', get_defined_vars());
    }
}
