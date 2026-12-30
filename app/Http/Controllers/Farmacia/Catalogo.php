<?php

namespace App\Http\Controllers\Farmacia;

use App\Http\Controllers\Configuracion\Catalogos;
use App\Http\Controllers\Controller;

/**
 * Farmacia Central › Catálogo de productos: los dos catálogos de SIMA dentro de Farmacia,
 * los mismos de Configuración: medicamentos y materiales (item) y materiales de quirófano (material_ceye).
 */
class Catalogo extends Controller
{
    public function __invoke(Catalogos $catalogos, ?string $cual = null)
    {
        $ceye = $cual === 'materiales';
        return $catalogos->pagina([
            's'          => $ceye ? 'materiales_ceye' : 'productos',
            'dir'        => $ceye ? 'farmacia/catalogo/materiales' : 'farmacia/catalogo',
            'menu'       => 'farmacia',
            'encabezado' => function () use ($ceye) {
                farmacia_encabezado('catalogo', 3);
                echo '<nav class="pestanas-chicas" aria-label="Catálogo">'
                   . '<a class="' . ($ceye ? '' : 'activo') . '" href="' . e(url('farmacia/catalogo')) . '">' . icono('farmacia') . 'Medicamentos y materiales (Hospitalaria)</a>'
                   . '<a class="' . ($ceye ? 'activo' : '') . '" href="' . e(url('farmacia/catalogo/materiales')) . '">' . icono('maletin') . 'Materiales de quirófano (CEYE)</a></nav>';
            },
        ]);
    }
}
