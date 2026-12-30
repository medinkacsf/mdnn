<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Support\Auditoria;
use App\Support\MatrizPermisos;
use App\Support\Permisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Mi perfil: datos, foto, contraseña y preferencias. Al entrar con contraseña temporal, llega aquí hasta poner la suya. */
class PerfilController extends Controller
{
    public const TEMAS = [
        'claro'  => ['Claro',      'linear-gradient(90deg,#F3F6FB 25%,#fff 25%)'],
        'pastel' => ['Pastel',     'linear-gradient(90deg,#EFE5F7 25%,#FDF7FB 25%)'],
        'oscuro' => ['Oscuro',     'linear-gradient(90deg,#0D1326 25%,#151D36 25%)'],
        'auto'   => ['Automático', 'linear-gradient(90deg,#F3F6FB 50%,#0D1326 50%)'],
    ];
    public const COLORES = ['#1F63E0', '#2D2E83', '#0E8FB8', '#4F8F86', '#2E9E5B', '#7C5CC4', '#C2185B', '#E07B1F', '#5A6383'];

    public function ver(Request $request)
    {
        $u = $request->user()->load('rol', 'especialidad');
        $accesos = array_keys(array_filter(MatrizPermisos::vistaPreviaRol()['Menú lateral'], fn ($req) => Permisos::alguno($u, $req)));
        return view('cuenta.perfil', ['u' => $u, 'temporal' => (bool) $u->debe_cambiar_password, 'accesos' => $accesos]);
    }

    public function clave(Request $request)
    {
        $u = $request->user();
        $request->validate([
            'actual' => 'required',
            'nueva' => ['required', 'string', 'min:10', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed', 'different:actual'],
        ], [
            'nueva.min' => 'La nueva contraseña debe tener al menos 10 caracteres, con letras y números.',
            'nueva.regex' => 'La nueva contraseña debe tener al menos 10 caracteres, con letras y números.',
            'nueva.confirmed' => 'Las contraseñas nuevas no coinciden.',
            'nueva.different' => 'La nueva contraseña debe ser distinta a la actual.',
        ]);
        if (!Hash::check($request->actual, $u->password)) throw ValidationException::withMessages(['actual' => 'La contraseña actual no es correcta.']);
        if (mb_stripos($request->nueva, $u->usuario) !== false) throw ValidationException::withMessages(['nueva' => 'La contraseña no debe contener tu usuario.']);

        $temporal = (bool) $u->debe_cambiar_password;
        $u->update(['password' => $request->nueva, 'debe_cambiar_password' => false]);
        $request->session()->regenerate();
        Auditoria::registrar('password.cambiar', 'reg_usuarios', $u->id);
        avisar('ok', $temporal ? 'Listo, ya tienes tu propia contraseña. ¡Bienvenido(a)!' : 'Contraseña actualizada.');
        return $temporal ? redirect()->route('inicio') : redirect()->route('perfil');
    }

    public function datos(Request $request)
    {
        $u = $request->user();
        abort_if($u->debe_cambiar_password, 403, 'Primero cambia tu contraseña temporal.');
        $d = $request->validate([
            'correo' => 'nullable|email|max:50',
            'telefono' => 'nullable|string|max:12',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);
        $cambios = ['correo' => $d['correo'] ?? '', 'telefono' => mb_substr(preg_replace('/[^0-9+ ]/', '', $d['telefono'] ?? ''), 0, 12)];
        // La foto se guarda en la base (reg_usuarios.img_perfil), como en el sistema anterior
        if ($request->hasFile('foto')) DB::table('reg_usuarios')->where('id_usua', $u->id)->update(['img_perfil' => file_get_contents($request->file('foto')->getRealPath())]);
        $u->update($cambios);
        Auditoria::registrar('perfil.editar', 'reg_usuarios', $u->id, ['foto' => $request->hasFile('foto')]);
        avisar('ok', 'Tus datos se guardaron.');
        return redirect()->route('perfil');
    }

    public function preferencias()
    {
        return view('cuenta.preferencias', ['temas' => self::TEMAS, 'colores' => self::COLORES]);
    }

    public function guardarPreferencias(Request $request)
    {
        $tema = $request->boolean('restaurar') ? 'auto' : $request->input('tema', 'auto');
        $color = $request->boolean('restaurar') ? '#1F63E0' : strtoupper((string) $request->input('color_principal', '#1F63E0'));
        if (!isset(self::TEMAS[$tema]) || !preg_match('/^#[0-9A-F]{6}$/', $color)) {
            avisar('peligro', 'Valor no válido.');
        } else {
            $request->user()->update(['tema' => $tema, 'color_principal' => $color]);
            Auditoria::registrar('preferencias', 'reg_usuarios', $request->user()->id, ['tema' => $tema, 'color' => $color]);
            avisar('ok', 'Preferencias guardadas.');
        }
        return redirect()->route('perfil.preferencias');
    }

    /** Foto de perfil (reg_usuarios.img_perfil). */
    public function foto(Usuario $usuario)
    {
        return $this->imagen($usuario->id, 'img_perfil');
    }

    /** Firma digitalizada (reg_usuarios.firma): la ve la propia persona o quien administra al personal. */
    public function firma(Usuario $usuario)
    {
        abort_unless($usuario->id === auth()->id() || puede('config.personal'), 403);
        return $this->imagen($usuario->id, 'firma');
    }

    private function imagen(int $id, string $columna)
    {
        $bin = DB::table('reg_usuarios')->where('id_usua', $id)->value($columna);
        abort_unless($bin !== null && strlen($bin) > 100, 404);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bin) ?: 'image/jpeg';
        abort_unless(str_starts_with($mime, 'image/'), 404);
        return response($bin, 200, ['Content-Type' => $mime, 'Cache-Control' => 'private, max-age=3600']);
    }
}
