<?php

namespace App\Http\Controllers\Administrativo;

use App\Http\Controllers\Configuracion\Catalogos;
use App\Http\Controllers\Controller;

/** Administrativo › Servicios: el mismo catálogo de Configuración (precios, IVA, claves SAT), dentro de Administrativo. */
class Servicios extends Controller
{
    public function __invoke(Catalogos $catalogos)
    {
        return $catalogos->pagina([
            's'          => 'servicios',
            'dir'        => 'administrativo/servicios',
            'menu'       => 'administrativo',
            'encabezado' => fn() => admin_encabezado('servicios', 'Catálogo de servicios: lo que se cobra en la cuenta del paciente.'),
        ]);
    }
}
