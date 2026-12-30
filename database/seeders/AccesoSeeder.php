<?php

namespace Database\Seeders;

use App\Support\MatrizPermisos;
use App\Support\Permisos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Roles y permisos en las tablas de la base anterior (rol, seg_rol_config, seg_modulos, seg_permisos, seg_rol_permiso)
 * y usuarios de prueba en reg_usuarios. Los roles son los mismos 19 del sistema anterior, con la misma numeración.
 */
class AccesoSeeder extends Seeder
{
    /** Contraseña de todos los usuarios de prueba. Cámbiala al entrar. */
    public const PASSWORD = 'Demo2026!';

    /** id_rol => [nombre en rol, clave del sistema nuevo (roles.json)] */
    public const ROLES = [
        1 => ['Administrativo', 'administrativo'], 2 => ['Médico', 'medico'], 3 => ['Enfermera', 'enfermeria'],
        4 => ['sauxiliares', 'servicios_auxiliares'], 5 => ['SIMA', 'admin'], 6 => ['Configuración', 'configuracion'],
        7 => ['Farmacia', 'farmacia'], 8 => ['Ceye', 'ceye'], 9 => ['Imagenologia', 'imagenologia'], 10 => ['Laboratorio', 'laboratorio'],
        11 => ['Almacencentral', 'almacen_central'], 12 => ['Médico Guardia', 'medico_guardia'], 13 => ['Patologia', 'patologia'],
        14 => ['mantenimiento', 'mantenimiento'], 15 => ['biomedica', 'biomedica'], 16 => ['intendencia', 'intendencia'],
        17 => ['Calidad', 'calidad'], 18 => ['ejecutivo', 'ejecutivo'], 19 => ['Certificación', 'certificacion'],
    ];

    public const MODULOS = [
        1 => ['administrativo', 'ADMINISTRATIVO', 'fa-briefcase'], 2 => ['medico', 'MÉDICO', 'fa-stethoscope'], 3 => ['enfermeria', 'ENFERMERÍA', 'fa-heartbeat'],
        4 => ['farmacia', 'FARMACIA', 'fa-medkit'], 5 => ['ceye', 'CEYE / QUIRÓFANO', 'fa-scissors'], 6 => ['almacen', 'ALMACÉN CENTRAL', 'fa-cubes'],
        7 => ['laboratorio', 'LABORATORIO', 'fa-flask'], 8 => ['patologia', 'PATOLOGÍA', 'fa-eyedropper'], 9 => ['imagenologia', 'IMAGENOLOGÍA', 'fa-picture-o'],
        10 => ['calidad', 'CALIDAD', 'fa-line-chart'], 11 => ['ejecutivo', 'DIRECCIÓN EJECUTIVA', 'fa-bar-chart'], 12 => ['serv_generales', 'SERVICIOS GENERALES', 'fa-wrench'],
        13 => ['configuracion', 'CONFIGURACIÓN', 'fa-cogs'],
    ];

    public function run(): void
    {
        foreach (self::MODULOS as $id => [$clave, $nombre, $icono]) {
            DB::table('seg_modulos')->updateOrInsert(['id_modulo' => $id], ['clave' => $clave, 'nombre' => $nombre, 'icono' => $icono, 'orden' => $id * 10, 'activo' => 1]);
        }
        // Un permiso por cada clave de la matriz (Configuración › Roles y permisos)
        foreach (MatrizPermisos::claves() as $i => $clave) {
            DB::table('seg_permisos')->updateOrInsert(['clave' => $clave], [
                'id_modulo' => MatrizPermisos::moduloDe($clave), 'nombre' => mb_substr(MatrizPermisos::texto($clave), 0, 120),
                'ruta' => '', 'orden' => $i, 'contexto' => '', 'en_menu' => 0, 'activo' => 1, 'origen' => 'MDN',
            ]);
        }

        $roles = collect(json_decode(file_get_contents(database_path('seeders/datos/roles.json')), true))->keyBy('clave');
        foreach (self::ROLES as $id => [$nombre, $clave]) {
            $r = $roles[$clave] ?? ['color' => '#5A6383', 'descripcion' => null, 'permisos' => []];
            DB::table('rol')->updateOrInsert(['id_rol' => $id], ['rol' => $nombre, 'clave' => $clave, 'color' => $r['color'], 'descripcion' => $r['descripcion']]);
            DB::table('seg_rol_config')->updateOrInsert(['id_rol' => $id], [
                'descripcion' => $r['descripcion'] ?? $nombre, 'menu_inicio' => 'inicio', 'acceso_total' => $clave === 'admin' ? 1 : 0, 'activo' => 1,
            ]);
            if (DB::table('seg_rol_permiso')->where('id_rol', $id)->exists()) continue;   // no se pisan permisos ya ajustados
            foreach ($r['permisos'] as $p) DB::table('seg_rol_permiso')->insertOrIgnore(['id_rol' => $id, 'id_permiso' => Permisos::idDe($p)]);
        }

        $esp = fn (string $n) => DB::table('cat_espec')->where('espec', 'like', "%$n%")->value('id_espec');
        $usuarios = [
            // usuario, id_rol, nombre, primer apellido, segundo apellido, prefijo, cédula, especialidad
            ['admin', 5, 'Administrador', 'del', 'sistema', null, null, null],
            ['lcastillo', 2, 'Laura', 'Castillo', 'Reyes', 'Dra.', '12345678', $esp('CIRUGIA GENERAL')],
            ['aibarra', 2, 'Alberto', 'Ibarra', 'Solís', 'Dr.', '87654321', $esp('MEDICINA INTERNA')],
            ['egarduno', 3, 'Edith', 'Garduño', '', 'Enf.', null, null],
            ['ana', 3, 'Ana', 'Ruiz', 'López', 'Enf.', null, null],
            ['caja1', 1, 'Mónica', 'Ríos', '', null, null, null],
            ['farmacia1', 7, 'Jorge', 'Mendoza', '', null, null, null],
            ['lab', 10, 'Lucía', 'Laboratorio', '', null, null, null],
            ['rx', 9, 'Raúl', 'Imagen', '', null, null, null],
            ['limpia', 16, 'Rosa', 'Pérez', '', null, null, null],
        ];
        foreach ($usuarios as [$usuario, $rol, $nombre, $pa, $sa, $pre, $ced, $espId]) {
            if (DB::table('reg_usuarios')->where('usuario', $usuario)->exists()) continue;
            DB::table('reg_usuarios')->insert([
                'usuario' => $usuario, 'id_rol' => $rol, 'nombre' => $nombre, 'papell' => $pa, 'sapell' => $sa, 'pre' => $pre ?? '',
                'cedp' => $ced ?? '', 'cargp' => self::ROLES[$rol][0], 'id_espec' => $espId, 'u_activo' => 'SI',
                'password' => Hash::make(self::PASSWORD), 'pass' => '', 'debe_cambiar_password' => 0,
                'curp_u' => '', 'fecnac' => '1990-01-01', 'mat' => '', 'tel' => '', 'email' => '', 'univ' => '', 'img_perfil' => '', 'firma' => '',
                'alergias' => '', 'padecimientos' => '', 'tel_emergencia' => '',
            ]);
        }
    }
}
