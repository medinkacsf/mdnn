<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/administrativo/externos/pago.php */
class ExternoPago extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Administrativo › Pago de servicios externos › Registrar servicios / pagos
        // Servicios del catálogo, medicamentos y materiales (se descuentan del inventario) y otros servicios;
        // después los pagos. Cuando la diferencia queda en $0.00 se marca como pagado.
        $u = usuario_actual();
        requiere_permiso('caja.cobrar');
        
        $aid = (int) ($get['a'] ?? $post['a'] ?? 0);
        $at = fila("SELECT at.*, p.expediente, p.nombre, p.primer_apellido, p.segundo_apellido, p.id AS pid, ase.nombre AS aseguradora
                      FROM " . T_ATENCIONES . " at JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id LEFT JOIN " . T_ASEGURADORAS . " ase ON ase.id = at.aseguradora_id
                     WHERE at.id = ? AND at.tipo = 'externo'", [$aid]);
        if (!$at) { avisar('peligro', 'No existe ese pago externo.'); ir(url('administrativo/externos')); }
        $almacen = almacen_surtido();
        
        if (request()->isMethod('post')) {
            csrf_verificar();
            $accion = $post['accion'] ?? '';
            $num = fn(string $k) => (float) str_replace([',', '$'], '', (string) ($post[$k] ?? '0'));
            try {
                \DB::beginTransaction();
                switch ($accion) {
                    case 'servicio':
                        agregar_cargo($aid, (int) ($post['servicio_id'] ?? 0), $num('cantidad'));
                        avisar('ok', 'Servicio agregado.');
                        break;
                    case 'medicamento':
                        surtir_producto($aid, (int) ($post['producto_id'] ?? 0), $num('cantidad'), $almacen);
                        avisar('ok', 'Medicamento agregado y descontado del inventario.');
                        break;
                    case 'otro':
                        agregar_cargo_libre($aid, (string) ($post['descripcion'] ?? ''), $num('cantidad'), $num('precio'), (float) ($post['iva_tasa'] ?? 0.16));
                        avisar('ok', 'Servicio agregado.');
                        break;
                    case 'cancelar_cargo':
                        cancelar_cargo((int) ($post['id'] ?? 0), trim($post['motivo'] ?? ''));
                        avisar('ok', 'Cargo cancelado.');
                        break;
                    case 'pago':
                        registrar_pago($aid, $num('monto'), $post['forma_pago'] ?? '', 'liquidacion', $post['detalle'] ?? '');
                        avisar('ok', 'Pago registrado.');
                        break;
                    case 'cancelar_pago':
                        cancelar_pago((int) ($post['id'] ?? 0), trim($post['motivo'] ?? ''));
                        avisar('ok', 'Pago cancelado.');
                        break;
                    case 'terminar':
                        $s = fila('SELECT * FROM ' . T_SALDOS . ' x_T_SALDOS WHERE atencion_id = ?', [$aid]);
                        if (!$s || (float) $s['cargos'] <= 0) throw new RuntimeException('Agrega al menos un servicio.');
                        if (abs((float) $s['saldo']) >= 0.01) throw new RuntimeException('Todavía hay una diferencia de ' . dinero($s['saldo']) . '.');
                        dar_alta($aid, 'mejoria', false);
                        cerrar_cuenta($aid);
                        auditar('externo.cobrar', 'atenciones', $aid, ['registro' => 'Atención ' . $aid, 'total' => (float) $s['cargos']]);
                        \DB::commit();
                        avisar('ok', 'Pago terminado: ' . dinero($s['cargos']) . ' · atención #' . $aid . '.');
                        ir(url('administrativo/externos?vista=pagados'));
                    default:
                        throw new RuntimeException('Acción no válida.');
                }
                \DB::commit();
            } catch (RuntimeException | PDOException $e) {
                if ((\DB::transactionLevel() > 0)) \DB::rollBack();
                avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
            }
            ir(url('administrativo/externos/pago?a=' . $aid));
        }
        
        $abierta = $at['cuenta_estado'] === 'abierta' && $at['estado'] === 'activa';
        $cargos = filas("SELECT *, estado = 'cancelado' AS cancelado FROM " . T_CARGOS . " x_T_CARGOS WHERE atencion_id = ? AND estado <> 'pendiente' ORDER BY id", [$aid]);
        $pagos = filas("SELECT p.*, CONCAT(us.nombre, ' ', us.apellidos) AS quien FROM " . T_PAGOS . " p LEFT JOIN " . SQL_USUARIOS . " us ON us.id = p.usuario_id WHERE p.atencion_id = ? ORDER BY p.id", [$aid]);
        $s = fila('SELECT * FROM ' . T_SALDOS . ' x_T_SALDOS WHERE atencion_id = ?', [$aid]) ?: ['subtotal' => 0, 'iva' => 0, 'cargos' => 0, 'pagos' => 0, 'saldo' => 0];
        $saldo = (float) $s['saldo'];
        $servicios = filas('SELECT * FROM ' . T_SERVICIOS . ' x_T_SERVICIOS WHERE activo = 1 ORDER BY nombre');
        $ase = $at['aseguradora_id'] ? (int) $at['aseguradora_id'] : null;
        $productos = productos_con_existencia($almacen);
        $cant = fn($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');

        $titulo_pagina = 'Pago externo #' . $aid;
        return view('administrativo.externos.pago', get_defined_vars());
    }
}
