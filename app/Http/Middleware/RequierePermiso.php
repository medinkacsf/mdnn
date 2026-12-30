<?php

namespace App\Http\Middleware;

use App\Support\Auditoria;
use App\Support\Permisos;
use Closure;
use Illuminate\Http\Request;

/**
 * Ruta protegida por permiso: ->middleware('permiso:camas,camas.asignar') (basta con uno).
 * Ocultar un botón no basta: cada ruta valida aquí en el servidor.
 */
class RequierePermiso
{
    public function handle(Request $request, Closure $next, string ...$permisos)
    {
        if (!Permisos::alguno($request->user(), $permisos)) {
            Auditoria::registrar('acceso.denegado', despues: ['pagina' => $request->getRequestUri(), 'permiso' => implode(',', $permisos)]);
            return response()->view('errores.sin_acceso', [], 403);
        }
        return $next($request);
    }
}
