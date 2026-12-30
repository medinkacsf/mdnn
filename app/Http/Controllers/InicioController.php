<?php

namespace App\Http\Controllers;

use App\Support\Auditoria;
use App\Support\Menu;
use Illuminate\Http\Request;

class InicioController extends Controller
{
    public function inicio()
    {
        return view('inicio');
    }

    /** Módulos que se pasan a Laravel en las siguientes fases. */
    public function pendiente(Request $request)
    {
        $ruta = (string) $request->route('modulo');               // medico/agenda → módulo medico, título Agenda
        $modulo = explode('/', $ruta)[0];
        if (!Menu::puedeVer($request->user(), $modulo)) {
            Auditoria::registrar('acceso.denegado', despues: ['pagina' => $request->getRequestUri(), 'modulo' => $modulo]);
            abort(403);
        }
        $fases = ['administrativo' => 2, 'camas' => 2, 'medico' => 3, 'enfermeria' => 3, 'expediente' => 3, 'agenda' => 3, 'estudios' => 3, 'laboratorio' => 3, 'imagenologia' => 3, 'farmacia' => 4];
        $texto = collect(Menu::OPCIONES)->firstWhere(0, $modulo)[2] ?? ucfirst($modulo);
        if (str_contains($ruta, '/')) $texto .= ' · ' . ucfirst(explode('/', $ruta)[1]);
        return view('modulo_pendiente', ['modulo' => $modulo, 'titulo' => $texto, 'fase' => $fases[$modulo] ?? 2]);
    }

    /** Se registra cada impresión (botón o Ctrl+P). */
    public function impresion(Request $request)
    {
        Auditoria::registrar('imprimir', $request->input('tabla'), $request->input('id'),
            ['pagina' => mb_substr((string) $request->input('pagina'), 0, 200), 'titulo' => mb_substr((string) $request->input('titulo'), 0, 120)]);
        return response()->noContent();
    }

    /** Sirve una imagen de img_sistema (logo del menú, encabezados de PDF, silueta). */
    public function imagenSistema(string $clave)
    {
        $col = IMAGENES_SISTEMA[$clave][2] ?? abort(404);
        $bytes = \Illuminate\Support\Facades\DB::table('img_sistema')->orderBy('id_simg')->value($col);
        if (!$bytes || strlen($bytes) < 100) return redirect(asset(IMAGENES_SISTEMA[$clave][1]));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/png';
        return response($bytes, 200, ['Content-Type' => $mime, 'Cache-Control' => 'public, max-age=86400']);
    }
}
