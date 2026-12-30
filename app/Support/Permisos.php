<?php

namespace App\Support;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

/**
 * Permisos efectivos de una persona (tablas de la base anterior):
 *   seg_rol_permiso      → los de su rol
 *   seg_usuario_permiso  → ajustes de la persona (permitir / denegar)
 *   seg_rol_config.acceso_total = 1 → puede todo (administrador)
 * Cada permiso es una fila de seg_permisos con su clave (pacientes, medico.ver.notas…).
 */
class Permisos
{
    /** @var array<int, array<string, true>> */
    private static array $cache = [];
    private static array $total = [];

    public static function deUsuario(Usuario $u): array
    {
        if (isset(self::$cache[$u->id])) return self::$cache[$u->id];
        $p = DB::table('seg_rol_permiso as rp')->join('seg_permisos as p', 'p.id_permiso', '=', 'rp.id_permiso')
            ->where('rp.id_rol', $u->rol_id)->where('p.activo', 1)->pluck('p.clave')->flip()->map(fn () => true)->all();
        foreach (DB::table('seg_usuario_permiso as up')->join('seg_permisos as p', 'p.id_permiso', '=', 'up.id_permiso')
                     ->where('up.id_usua', $u->id)->get(['p.clave', 'up.tipo']) as $x) {
            if ($x->tipo === 'permitir') $p[$x->clave] = true; else unset($p[$x->clave]);
        }
        return self::$cache[$u->id] = $p;
    }

    public static function olvidar(?int $usuarioId = null): void
    {
        if ($usuarioId) unset(self::$cache[$usuarioId]); else { self::$cache = []; self::$total = []; }
    }

    public static function esAdmin(?Usuario $u): bool
    {
        if (!$u) return false;
        return self::$total[$u->rol_id] ??= (bool) DB::table('seg_rol_config')->where('id_rol', $u->rol_id)->value('acceso_total');
    }

    public static function tiene(?Usuario $u, string $permiso): bool
    {
        if (!$u || !$u->activo) return false;
        return self::esAdmin($u) || isset(self::deUsuario($u)[$permiso]);
    }

    /** Basta con tener uno. */
    public static function alguno(?Usuario $u, array $permisos): bool
    {
        foreach ($permisos as $p) if (self::tiene($u, $p)) return true;
        return false;
    }

    /** ¿Puede crear (o firmar) este tipo de nota? */
    public static function nota(?Usuario $u, string $claveTipo, string $accion = 'crear'): bool
    {
        return self::tiene($u, "nota.$claveTipo.$accion");
    }

    /** ¿Tiene algún permiso que abra Configuración? */
    public static function configurar(?Usuario $u): bool
    {
        return self::alguno($u, MatrizPermisos::config());
    }

    /** Id de un permiso por su clave (lo crea en seg_permisos si falta). */
    public static function idDe(string $clave): int
    {
        static $ids = null;
        $ids ??= DB::table('seg_permisos')->pluck('id_permiso', 'clave')->all();
        if (!isset($ids[$clave])) {
            $ids[$clave] = (int) DB::table('seg_permisos')->insertGetId([
                'clave' => $clave, 'id_modulo' => MatrizPermisos::moduloDe($clave), 'nombre' => mb_substr(MatrizPermisos::texto($clave), 0, 120),
                'ruta' => '', 'contexto' => '', 'en_menu' => 0, 'activo' => 1, 'origen' => 'MDN',
            ], 'id_permiso');
        }
        return $ids[$clave];
    }
}
