<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/administrativo/pacientes/nuevo.php */
class PacienteNuevo extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Administrativo › Admisión
        // 1) Buscar si el paciente ya tiene expediente. 2) Capturar o actualizar su ficha. 3) Abrir la atención.
        $u = usuario_actual();
        requiere_permiso('admision.registrar');
        
        $pid = (int) ($get['p'] ?? $post['p'] ?? 0);
        $nuevo = isset($get['nuevo']) || isset($post['nuevo']);
        $q = trim($get['q'] ?? '');
        
        /* ------------------------------------------------------------ Guardar */
        if (request()->isMethod('post')) {
            csrf_verificar();
            try {
                $d = datos_paciente($post);
                if (!$pid && empty($post['ignorar_duplicado']) && ($dup = posibles_duplicados($d))) {
                    session()->flash('adm_duplicados', $dup);
                    throw new RuntimeException('Ya existe un paciente con esos datos. Revisa abajo si es la misma persona y usa su expediente.');
                }
                \DB::beginTransaction();
                $pid = guardar_paciente($d, $pid ?: null);
                $aid = abrir_atencion($pid, [
                    'tipo' => $post['tipo'] ?? '', 'motivo' => trim($post['motivo'] ?? ''),
                    'medicos' => (array) ($post['medicos'] ?? []), 'especialidad_id' => $post['especialidad_id'] ?? '',
                    'aseguradora_id' => $post['aseguradora_id'] ?? '', 'cama_id' => $post['cama_id'] ?? '',
                    'anticipo' => (float) str_replace([',', '$'], '', $post['anticipo'] ?? '0'), 'forma_pago' => $post['forma_pago'] ?? '',
                    'detalle_pago' => $post['detalle_pago'] ?? '',
                ]);
                \DB::commit();
                $exp = valor('SELECT expediente FROM ' . T_PACIENTES . ' x_T_PACIENTES WHERE id = ?', [$pid]);
                avisar('ok', 'Ingreso registrado. Expediente ' . $exp . ' · atención #' . $aid . '.');
                ir(url('administrativo/pacientes/ficha?p=' . $pid . '&ingreso=' . $aid));
            } catch (RuntimeException | PDOException $e) {
                if ((\DB::transactionLevel() > 0)) \DB::rollBack();
                session()->flash('adm_form', $post);
                avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
                ir(url('administrativo/pacientes/nuevo?' . ($pid ? 'p=' . $pid : 'nuevo=1')));
            }
        }
        
        /* -------------------------------------------------------------- Datos */
        $paciente = $pid ? (paciente_detalle($pid) ?? []) : [];
        $previo = session('adm_form');
        $duplicados = session('adm_duplicados', []);
        if ($previo) $paciente = array_merge($paciente ?: [], array_intersect_key($previo, CAMPOS_PACIENTE));
        $activa = $pid ? atencion_activa($pid) : null;
        $ultima = $pid ? fila('SELECT * FROM ' . T_ATENCIONES . ' x_T_ATENCIONES WHERE paciente_id = ? ORDER BY id DESC LIMIT 1', [$pid]) : null;
        $res = $q !== '' ? buscar_pacientes($q) : [];
        $f = $previo ?? [];
        $elegido = fn(string $c, $v) => (string) ($f[$c] ?? '') === (string) $v ? ' selected' : '';
        
        $medicos = medicos_activos();
        $especialidades = filas("SELECT id_espec AS id, espec AS nombre FROM cat_espec WHERE espec_activo = 'SI' ORDER BY espec");
        $aseguradoras = filas('SELECT id, nombre, tipo_precio FROM ' . T_ASEGURADORAS . ' x_T_ASEGURADORAS WHERE activo = 1 ORDER BY id');
        $camas = camas_disponibles();

        $titulo_pagina = 'Admisión';
        return view('administrativo.pacientes.nuevo', get_defined_vars());
    }
}
