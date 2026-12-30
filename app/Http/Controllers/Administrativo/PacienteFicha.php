<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Controller;
use DateTime;
use PDOException;
use RuntimeException;

/** Portado de public/administrativo/pacientes/ficha.php */
class PacienteFicha extends Controller
{
    public function __invoke()
    {
        $get = request()->query();
        $post = request()->post();
        $archivos = request()->allFiles();
        // Administrativo › Pacientes › Ficha
        // Ficha de identificación del paciente y TODAS sus atenciones (visitas).
        $u = usuario_actual();
        requiere_permiso('pacientes');
        
        $pid = (int) ($get['p'] ?? $post['p'] ?? 0);
        $p = paciente_detalle($pid);
        if (!$p) { avisar('aviso', 'El paciente no existe.'); ir(url('administrativo/pacientes')); }
        
        if (request()->isMethod('post') && ($post['accion'] ?? '') === 'editar') {
            csrf_verificar();
            requiere_permiso('admision.registrar');
            try {
                $d = datos_paciente($post);
                if ($dup = posibles_duplicados($d, $pid)) throw new RuntimeException('Esos datos coinciden con el expediente ' . $dup[0]['expediente'] . '. Revisa que no sea la misma persona.');
                guardar_paciente($d, $pid);
                avisar('ok', 'Ficha actualizada.');
            } catch (RuntimeException | PDOException $e) {
                avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
            }
            ir(url('administrativo/pacientes/ficha?p=' . $pid));
        }
        
        auditar('paciente.ver', 'pacientes', $pid, ['registro' => 'Exp. ' . $p['expediente'] . ' · ' . nombre_paciente($p)]);
        $atenciones = atenciones_de($pid);
        $activa = null;
        foreach ($atenciones as $a) if ($a['estado'] === 'activa' && $a['tipo'] !== 'externo') { $activa = $a; break; }
        $saldo_total = array_sum(array_map(fn($a) => (float) $a['saldo'], $atenciones));

        $titulo_pagina = 'Ficha · ' . nombre_paciente($p);
        return view('administrativo.pacientes.ficha', get_defined_vars());
    }
}
