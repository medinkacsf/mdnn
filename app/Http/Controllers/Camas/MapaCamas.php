<?php

namespace App\Http\Controllers\Camas;

use App\Http\Controllers\Controller;

/** Mapa de camas (vista general). Médico y Enfermería tienen el mismo mapa dentro de su módulo. Portado de public/camas/index.php */
class MapaCamas extends Controller
{
    public function __invoke()
    {
        requiere_permiso(['camas', 'camas.estado']);
        if (request()->isMethod('post')) mapa_camas_post(url('camas'));

        $destino = function (array $c): ?array {
            if (puede('medico')) return [url('medico/paciente?a=' . (int) $c['atencion_id']), 'Abrir en Médico', 'estetoscopio'];
            if (puede('enfermeria')) return [url('enfermeria/paciente?a=' . (int) $c['atencion_id']), 'Abrir en Enfermería', 'corazon'];
            if (puede('expediente')) return [url('expediente?a=' . (int) $c['atencion_id']), 'Abrir expediente', 'nota'];
            return null;
        };
        return mapa_camas_pagina([
            'menu' => 'camas', 'migas' => 'Camas', 'migas_icono' => 'cama', 'abrir' => $destino,
            'acciones' => fn($c) => puede('caja') ? '<a class="btn" href="' . e(url('administrativo/cuentas/cuenta?a=' . (int) $c['atencion_id'])) . '">' . icono('caja') . 'Cuenta</a>' : '',
        ]);
    }
}
