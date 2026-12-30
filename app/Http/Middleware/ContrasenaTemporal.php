<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Con contraseña temporal (usuario nuevo o restablecida) solo puede entrar a Mi perfil hasta poner la suya. */
class ContrasenaTemporal
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->debe_cambiar_password && !$request->routeIs('perfil*', 'salir', 'usuarios.foto')) {
            return redirect()->to(route('perfil') . '#clave');
        }
        return $next($request);
    }
}
