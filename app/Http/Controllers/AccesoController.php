<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Support\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AccesoController extends Controller
{
    public function formulario()
    {
        return view('acceso.login');
    }

    public function entrar(Request $request)
    {
        $datos = $request->validate(['usuario' => 'required|string|max:40', 'password' => 'required|string']);
        $llave = 'login:' . mb_strtolower($datos['usuario']) . '|' . $request->ip();

        // Freno contra intentos repetidos: 5 fallos = esperar 5 minutos
        if (RateLimiter::tooManyAttempts($llave, 5)) {
            return back()->withInput($request->only('usuario'))->withErrors(['usuario' => 'Demasiados intentos. Espera 5 minutos e inténtalo de nuevo.']);
        }

        $u = Usuario::where('usuario', $datos['usuario'])->where('u_activo', 'SI')->first();
        $ok = false;
        if ($u && $u->password) {
            $ok = Hash::check($datos['password'], $u->password);
        } elseif ($u) {
            // Usuario de la base anterior: su contraseña está en texto (pass). Al entrar se guarda cifrada en password.
            $pass = DB::table('reg_usuarios')->where('id_usua', $u->id)->value('pass');
            if ($pass !== null && $pass !== '' && hash_equals((string) $pass, $datos['password'])) {
                $ok = true;
                $u->forceFill(['password' => $datos['password']])->saveQuietly();
            }
        }
        if (!$ok) {
            RateLimiter::hit($llave, 300);
            Auditoria::registrar('login.fallido', despues: ['usuario' => $datos['usuario']]);
            return back()->withInput($request->only('usuario'))->withErrors(['usuario' => 'Usuario o contraseña incorrectos.']);
        }

        RateLimiter::clear($llave);
        Auth::login($u);
        $request->session()->regenerate();
        $u->forceFill(['ultimo_acceso' => now()])->saveQuietly();
        Auditoria::registrar('login', usuarioId: $u->id);
        return redirect()->intended(route('inicio'));
    }

    public function salir(Request $request)
    {
        if (Auth::check()) Auditoria::registrar('logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
