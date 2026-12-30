<?php

namespace App\Support;

use App\Models\Usuario;

/** Opciones del menú lateral. Solo se muestran las que la persona puede ver. */
class Menu
{
    /** [clave, ruta, texto, ícono] */
    public const OPCIONES = [
        ['inicio',         'inicio',                 'Inicio',               'casa'],
        ['administrativo', 'modulo.administrativo',  'Administrativo',       'maletin'],
        ['enfermeria',     'modulo.enfermeria',      'Enfermería',           'corazon'],
        ['medico',         'modulo.medico',          'Médico',               'estetoscopio'],
        ['camas',          'modulo.camas',           'Mapa de camas',        'cama'],
        ['farmacia',       'modulo.farmacia',        'Farmacia',             'farmacia'],
        ['estudios',       'modulo.estudios',        'Laboratorio e Imagen', 'estudios'],
        ['configuracion',  'modulo.configuracion',   'Configuración',        'config'],
    ];

    /** Permisos que abren cada opción (basta con uno). */
    public static function permisos(string $clave): array
    {
        return match ($clave) {
            'administrativo' => ['pacientes', 'admision.registrar', 'camas', 'caja', 'caja.cobrar', 'caja.corte', 'config.servicios', 'farmacia.surtir'],
            'estudios' => ['estudios.laboratorio', 'estudios.banco_sangre', 'estudios.patologia', 'estudios.catalogo.laboratorio', 'estudios.imagen', 'estudios.catalogo.imagen'],
            'configuracion' => MatrizPermisos::config(),
            'camas' => ['camas.estado'],
            default => [$clave],
        };
    }

    public static function puedeVer(?Usuario $u, string $clave): bool
    {
        // Mapa de camas suelto: solo para quien cuida camas (intendencia, mantenimiento…) sin entrar a Médico ni Enfermería
        if ($clave === 'camas') return Permisos::tiene($u, 'camas.estado') && !Permisos::tiene($u, 'medico') && !Permisos::tiene($u, 'enfermeria');
        return Permisos::alguno($u, self::permisos($clave));
    }

    public static function opciones(?Usuario $u): array
    {
        return array_values(array_filter(self::OPCIONES, fn ($o) => self::puedeVer($u, $o[0])));
    }
}
