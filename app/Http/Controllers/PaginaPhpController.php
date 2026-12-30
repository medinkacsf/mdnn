<?php

namespace App\Http\Controllers;

use App\Support\PaginaPhp;
use Illuminate\Http\Request;

/**
 * Pantallas clínicas (Médico, Enfermería, Expediente, Agendas, Laboratorio e Imagen).
 * Cada ruta indica su archivo en resources/php/paginas (por ejemplo medico/paciente).
 */
class PaginaPhpController extends Controller
{
    public function __invoke(Request $request)
    {
        $archivo = resource_path('php/paginas/' . $request->route('archivo') . '.php');
        abort_unless(is_file($archivo), 404);
        return PaginaPhp::correr(function () use ($archivo) {
            return require $archivo;
        });
    }
}
