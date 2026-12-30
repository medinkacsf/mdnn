<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/administrativo/externos/index.php */
class ExternosLista extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Administrativo › Pago de servicios externos
        // Pacientes que no se internan (laboratorio, rayos X, curaciones, venta de medicamento…).
        // 1) Se registra el pago nuevo con el paciente y su aseguradora → queda PENDIENTE.
        // 2) En "Registrar servicios / pagos" se agregan servicios, medicamentos y otros servicios, y los pagos.
        // 3) Cuando la diferencia queda en $0.00 se marca como pagado (alta y cuenta cerrada).
        $u = usuario_actual();
        requiere_permiso('caja.cobrar');
        
        $vista = ($get['vista'] ?? '') === 'pagados' ? 'pagados' : 'pendientes';
        $pid = (int) ($get['p'] ?? $post['p'] ?? 0);
        $q = trim($get['q'] ?? '');
        
        if (request()->isMethod('post')) {
            csrf_verificar();
            $accion = $post['accion'] ?? '';
            try {
                \DB::beginTransaction();
                if ($accion === 'nuevo') {
                    if (!$pid) {
                        $d = datos_paciente($post);
                        if (empty($post['ignorar_duplicado']) && ($dup = posibles_duplicados($d))) {
                            throw new RuntimeException('Ya existe ' . nombre_paciente($dup[0]) . ' (exp. ' . $dup[0]['expediente'] . ') con esos datos. Búscalo y usa su expediente, o marca "es otra persona".');
                        }
                        $pid = guardar_paciente($d, null, 'externo');
                    } elseif (!valor('SELECT 1 FROM ' . T_PACIENTES . ' x_T_PACIENTES WHERE id = ?', [$pid])) {
                        throw new RuntimeException('El paciente no existe.');
                    }
                    $aid = abrir_atencion($pid, ['tipo' => 'externo', 'motivo' => trim($post['motivo'] ?? '') ?: 'Servicio externo',
                                                 'aseguradora_id' => $post['aseguradora_id'] ?? '', 'medicos' => array_filter([(int) ($post['medico_id'] ?? 0)])]);
                    \DB::commit();
                    ir(url('administrativo/externos/pago?a=' . $aid));
                } elseif ($accion === 'eliminar') {
                    $aid = (int) ($post['a'] ?? 0);
                    $at = fila("SELECT * FROM " . T_ATENCIONES . " x_T_ATENCIONES WHERE id = ? AND tipo = 'externo' AND estado = 'activa'", [$aid]);
                    if (!$at) throw new RuntimeException('Ese pago pendiente ya no existe.');
                    if (valor("SELECT 1 FROM " . T_CARGOS . " x_T_CARGOS WHERE atencion_id = ? AND estado <> 'cancelado'", [$aid]) || valor('SELECT 1 FROM ' . T_PAGOS . ' x_T_PAGOS WHERE atencion_id = ? AND cancelado = 0', [$aid])) {
                        throw new RuntimeException('Tiene servicios o pagos registrados. Cancélalos primero dentro del pago.');
                    }
                    q("UPDATE dat_ingreso SET activo = 'NO', alta_adm = 'SI', fec_egreso = NOW(), motivo_alta = 'CANCELADO', valida = 'SI' WHERE id_atencion = ?", [$aid]);
                    auditar('externo.cancelar', 'dat_ingreso', $aid, ['registro' => 'Atención ' . $aid]);
                    avisar('ok', 'Pago pendiente eliminado.');
                }
                \DB::commit();
            } catch (RuntimeException | PDOException $e) {
                if ((\DB::transactionLevel() > 0)) \DB::rollBack();
                avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
            }
            ir(url('administrativo/externos' . ($pid && $accion === 'nuevo' ? '?p=' . $pid : '')));
        }
        
        $paciente = $pid ? fila('SELECT * FROM ' . T_PACIENTES . ' x_T_PACIENTES WHERE id = ?', [$pid]) : null;
        $res = $q !== '' ? buscar_pacientes($q, 10) : [];
        $aseguradoras = filas('SELECT id, nombre FROM ' . T_ASEGURADORAS . ' x_T_ASEGURADORAS WHERE activo = 1 ORDER BY id');
        $externo_id = valor("SELECT id FROM " . T_ASEGURADORAS . " x_T_ASEGURADORAS WHERE activo = 1 AND nombre LIKE '%extern%' ORDER BY id LIMIT 1");
        $medicos = medicos_activos();
        
        $sql = "SELECT at.id, at.ingreso_en, at.cuenta_cerrada_en, p.id AS paciente_id, p.expediente, p.nombre, p.primer_apellido, p.segundo_apellido, ase.nombre AS aseguradora,
                       CONCAT(us.nombre, ' ', us.apellidos) AS personal, s.cargos, s.pagos, s.saldo,
                       (SELECT GROUP_CONCAT(c.descripcion SEPARATOR ', ') FROM " . T_CARGOS . " c WHERE c.atencion_id = at.id AND c.estado <> 'cancelado') AS servicios,
                       (SELECT GROUP_CONCAT(DISTINCT pg.forma_pago) FROM " . T_PAGOS . " pg WHERE pg.atencion_id = at.id AND pg.cancelado = 0) AS formas
                  FROM " . T_ATENCIONES . " at JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id JOIN " . T_SALDOS . " s ON s.atencion_id = at.id
                  LEFT JOIN " . T_ASEGURADORAS . " ase ON ase.id = at.aseguradora_id LEFT JOIN " . SQL_USUARIOS . " us ON us.id = at.creado_por
                 WHERE at.tipo = 'externo' ";
        if ($vista === 'pendientes') {
            $lista = filas($sql . "AND at.estado = 'activa' ORDER BY at.id");
        } else {
            $desde = $get['desde'] ?? date('Y-m-d');
            $hasta = $get['hasta'] ?? date('Y-m-d');
            foreach (['desde', 'hasta'] as $k) if (!DateTime::createFromFormat('Y-m-d', $$k)) $$k = date('Y-m-d');
            $lista = filas($sql . "AND at.estado = 'alta' AND at.cuenta_estado = 'cerrada' AND at.cuenta_cerrada_en >= ? AND at.cuenta_cerrada_en < ? + INTERVAL 1 DAY ORDER BY at.id DESC LIMIT 500", [$desde, $hasta]);
        }

        $titulo_pagina = 'Pago de servicios externos';
        return view('administrativo.externos.lista', get_defined_vars());
    }
}
