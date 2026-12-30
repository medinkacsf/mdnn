<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/administrativo/cuentas/cuenta.php */
class Cuenta extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Administrativo › Cuentas › Cuenta de una atención
        // Cargos del catálogo de servicios, pagos (anticipos, abonos, liquidación, devoluciones), cierre y estado de cuenta impreso.
        $u = usuario_actual();
        requiere_permiso('caja');
        
        $aid = (int) ($get['a'] ?? $post['a'] ?? 0);
        $at = fila(
            "SELECT at.*, p.expediente, p.nombre, p.primer_apellido, p.segundo_apellido, p.fecha_nacimiento, p.alergias, p.id AS pid,
                    ase.nombre AS aseguradora, ase.tipo_precio, at.especialidad, c.numero AS cama,
                    TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)) AS medico,
                    CONCAT(cc.nombre, ' ', cc.apellidos) AS cerro
               FROM " . T_ATENCIONES . " at JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
               LEFT JOIN " . T_ASEGURADORAS . " ase ON ase.id = at.aseguradora_id
               LEFT JOIN " . T_CAMAS . " c ON c.atencion_id = at.id LEFT JOIN " . SQL_USUARIOS . " m ON m.id = at.medico_tratante_id
               LEFT JOIN " . SQL_USUARIOS . " cc ON cc.id = at.cuenta_cerrada_por
              WHERE at.id = ?", [$aid]);
        if (!$at) { avisar('peligro', 'No existe la atención #' . $aid . '.'); ir(url('administrativo/cuentas')); }
        
        /* ------------------------------------------------------------ Acciones */
        if (request()->isMethod('post')) {
            csrf_verificar();
            $accion = $post['accion'] ?? '';
            try {
                \DB::beginTransaction();
                switch ($accion) {
                    case 'cargo':
                        requiere_permiso('caja.cobrar');
                        $ids = (array) ($post['servicio_id'] ?? []);
                        $cant = (array) ($post['cantidad'] ?? []);
                        $n = 0;
                        foreach ($ids as $i => $sid) {
                            if ((int) $sid <= 0) continue;
                            agregar_cargo($aid, (int) $sid, (float) ($cant[$i] ?? 1), trim($post['nota'] ?? ''));
                            $n++;
                        }
                        if (!$n) throw new RuntimeException('Elige al menos un servicio.');
                        avisar('ok', $n === 1 ? 'Cargo agregado.' : $n . ' cargos agregados.');
                        break;
                    case 'otro':
                        requiere_permiso('caja.cobrar');
                        agregar_cargo_libre($aid, (string) ($post['descripcion'] ?? ''), (float) ($post['cantidad'] ?? 1), (float) str_replace([',', '$'], '', $post['precio'] ?? '0'), (float) ($post['iva_tasa'] ?? 0.16));
                        avisar('ok', 'Cargo agregado.');
                        break;
                    case 'cancelar_cargo':
                        requiere_permiso('caja.descuentos');
                        cancelar_cargo((int) $post['id'], trim($post['motivo'] ?? ''));
                        avisar('ok', 'Cargo cancelado. Sigue visible tachado en la cuenta.');
                        break;
                    case 'pago':
                        requiere_permiso('caja.cobrar');
                        registrar_pago($aid, (float) str_replace([',', '$'], '', $post['monto'] ?? '0'), $post['forma_pago'] ?? '', $post['tipo'] ?? 'abono', $post['detalle'] ?? '');
                        avisar('ok', 'Pago registrado.');
                        break;
                    case 'cancelar_pago':
                        requiere_permiso('caja.descuentos');
                        cancelar_pago((int) $post['id'], trim($post['motivo'] ?? ''));
                        avisar('ok', 'Pago cancelado. Sigue visible tachado y sale en el corte como cancelado.');
                        break;
                    case 'cerrar':
                        requiere_permiso('caja.cobrar');
                        cerrar_cuenta($aid);
                        avisar('ok', 'Cuenta cerrada.');
                        break;
                    case 'reabrir':
                        requiere_permiso('caja.descuentos');
                        reabrir_cuenta($aid, trim($post['motivo'] ?? ''));
                        avisar('ok', 'Cuenta reabierta.');
                        break;
                    default:
                        throw new RuntimeException('Acción no válida.');
                }
                \DB::commit();
            } catch (RuntimeException | PDOException $e) {
                if ((\DB::transactionLevel() > 0)) \DB::rollBack();
                avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
            }
            ir(url('administrativo/cuentas/cuenta?a=' . $aid));
        }
        
        /* -------------------------------------------------------------- Datos */
        $cargos = filas("SELECT c.*, c.estado = 'cancelado' AS cancelado, CONCAT(us.nombre, ' ', us.apellidos) AS quien, CONCAT(ux.nombre, ' ', ux.apellidos) AS quien_cancelo
                           FROM " . T_CARGOS . " c LEFT JOIN " . SQL_USUARIOS . " us ON us.id = c.usuario_id LEFT JOIN " . SQL_USUARIOS . " ux ON ux.id = c.cancelado_por
                          WHERE c.atencion_id = ? AND c.estado <> 'pendiente' ORDER BY c.creado_en, c.id", [$aid]);
        $pagos = filas("SELECT p.*, CONCAT(us.nombre, ' ', us.apellidos) AS quien, CONCAT(ux.nombre, ' ', ux.apellidos) AS quien_cancelo
                          FROM " . T_PAGOS . " p LEFT JOIN " . SQL_USUARIOS . " us ON us.id = p.usuario_id LEFT JOIN " . SQL_USUARIOS . " ux ON ux.id = p.cancelado_por
                         WHERE p.atencion_id = ? ORDER BY p.creado_en, p.id", [$aid]);
        $s = fila('SELECT * FROM ' . T_SALDOS . ' x_T_SALDOS WHERE atencion_id = ?', [$aid]) ?: ['subtotal' => 0, 'iva' => 0, 'cargos' => 0, 'pagos' => 0, 'saldo' => 0];
        $abierta = $at['cuenta_estado'] === 'abierta';
        $servicios = filas('SELECT * FROM ' . T_SERVICIOS . ' x_T_SERVICIOS WHERE activo = 1 ORDER BY tipo, nombre');
        $catalogo = [];
        foreach ($servicios as $sv) $catalogo[$sv['tipo']][] = $sv + ['precio_aplicado' => precio_servicio($sv, $at['aseguradora_id'] ? (int) $at['aseguradora_id'] : null)];
        $medicos = filas("SELECT TRIM(CONCAT(IFNULL(CONCAT(u.titulo, ' '), ''), u.nombre, ' ', u.apellidos)) AS nombre FROM " . T_ATENCION_MEDICOS . " am JOIN " . SQL_USUARIOS . " u ON u.id = am.usuario_id WHERE am.atencion_id = ? ORDER BY am.orden", [$aid]);
        $puede_cobrar = puede('caja.cobrar') && $abierta;
        $puede_cancelar = puede('caja.descuentos') && $abierta;
        $saldo = (float) $s['saldo'];

        $titulo_pagina = 'Cuenta #' . $aid;
        return view('administrativo.cuentas.cuenta', get_defined_vars());
    }
}
