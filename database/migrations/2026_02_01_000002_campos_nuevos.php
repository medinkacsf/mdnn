<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Campos y tablas nuevas sobre la base anterior (lo mismo que database/sql/02_campos_nuevos.sql).
 * Solo agrega lo que falta: se puede correr aunque el script ya se haya ejecutado en Workbench.
 * El porqué de cada campo está en docs/CAMPOS_NUEVOS.md
 */
return new class extends Migration
{
    /** tabla => [campo => definición] */
    private const CAMPOS = [
        'reg_usuarios' => [
            'password'              => "VARCHAR(255) NULL COMMENT 'Contraseña cifrada (bcrypt). Sustituye a pass, que está en texto' AFTER `pass`",
            'debe_cambiar_password' => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = contraseña temporal, la cambia al entrar'",
            'ultimo_acceso'         => 'DATETIME NULL',
            'remember_token'        => 'VARCHAR(100) NULL',
            'tema'                  => "VARCHAR(10) NOT NULL DEFAULT 'auto' COMMENT 'claro, oscuro o auto'",
            'color_principal'       => "CHAR(7) NOT NULL DEFAULT '#1F63E0'",
            'id_espec'              => "INT(10) NULL COMMENT 'Especialidad (cat_espec)'",
        ],
        'rol' => [
            'clave'       => "VARCHAR(30) NULL COMMENT 'Clave fija que usa el sistema (admin, medico, enfermeria…)'",
            'color'       => "CHAR(7) NOT NULL DEFAULT '#5A6383' COMMENT 'Color del rol en pantallas'",
            'descripcion' => 'VARCHAR(255) NULL',
        ],
        'paciente' => [
            'cve_nacionalidad' => "VARCHAR(5) NULL COMMENT 'Clave de CAT_NACIONALIDAD (cat_nom024)'",
            'cve_religion'     => "VARCHAR(10) NULL COMMENT 'Clave de CAT_RELIGION (cat_nom024)'",
            'indigena'         => "VARCHAR(2) NULL COMMENT '¿Se considera indígena? SI, NO, NE (no responde)'",
            'habla_lengua'     => "VARCHAR(2) NULL COMMENT '¿Habla lengua indígena? SI, NO, NE'",
            'cve_lengua'       => "VARCHAR(10) NULL COMMENT 'Clave de CAT_LENGUAS_INDIGENAS (cat_nom024)'",
            'escolaridad'      => "TINYINT NULL COMMENT 'Grado máximo de estudios (0 ninguno … 9 posgrado)'",
            'cve_formacion'    => "VARCHAR(10) NULL COMMENT 'Carrera o especialidad: clave de CAT_FORMACION (cat_nom024)'",
            'codigo_postal'    => 'CHAR(5) NULL',
            'colonia'          => "VARCHAR(150) NULL COMMENT 'Asentamiento del código postal'",
            'id_loc'           => "INT NULL COMMENT 'Localidad (cat_localidades)'",
            'correo'           => 'VARCHAR(120) NULL',
        ],
        'dat_ingreso' => [
            'ubicacion'           => "VARCHAR(20) NULL COMMENT 'cama, quirofano o recuperacion'",
            'ubicacion_desde'     => 'DATETIME NULL',
            'alta_programada'     => "DATETIME NULL COMMENT 'Aviso de alta del médico (fecha prevista)'",
            'alta_programada_por' => "INT(10) NULL COMMENT 'Médico que dio el aviso (reg_usuarios)'",
        ],
        'cat_diag' => [
            'linf'    => "VARCHAR(4) NULL COMMENT 'Edad mínima: 3 dígitos + H/D/M/A (ej. 028D)'",
            'lsup'    => "VARCHAR(4) NULL COMMENT 'Edad máxima (ej. 120A)'",
            'vigente' => "TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0 = no se usa para codificar (categoría de 3 caracteres)'",
        ],
        'diag_pac' => [
            'id_atencion' => "INT(10) NULL COMMENT 'Atención en que se diagnosticó'",
            'id_cie10'    => "VARCHAR(10) NULL COMMENT 'Clave CIE-10 (cat_diag.id_cie10)'",
            'tipo'        => "VARCHAR(12) NULL COMMENT 'principal o secundario'",
            'nota'        => "VARCHAR(60) NULL COMMENT 'Nota de origen: tabla:id (ej. dat_nevol:15)'",
        ],
    ];

    /** Tablas de notas que llevan firma, rectificación y anulación (NOM-004 5.10, 5.11). */
    public const NOTAS = ['dat_hclinica', 'dat_c_urgen', 'dat_nurgen', 'dat_c_obs', 'dat_not_ingreso', 'dat_nevol', 'dat_not_inter', 'dat_traslado',
        'dat_not_preop', 'dat_not_preop_amb', 'dat_peri_anest', 'dat_peri_anest_amb', 'dat_trans_anest', 'dat_trans_anest_amb', 'dat_post_anest',
        'dat_post_anest_amb', 'dat_not_postop', 'dat_not_inquir', 'dat_not_inquir_amb', 'dat_egreso', 'dat_not_neona', 'defuncion', 'resumen_clinico',
        'dat_ob', 'nota_posparto', 'dat_yesos', 'dat_choque', 'dat_not_nutricion', 'dat_seg_evol', 'dat_seg_evol_amb', 'dat_trasfucion', 'dat_cir_seg',
        'dat_cir_seg_amb', 'nota_enf_hosp', 'nota_enf_obs', 'nota_enf_ter'];

    private const FIRMA = [
        'estado_nota'      => "ENUM('borrador','firmada','anulada') NOT NULL DEFAULT 'firmada' COMMENT 'NOM-004: la firmada ya no se modifica'",
        'firmada_en'       => 'DATETIME NULL',
        'hash_firma'       => "CHAR(64) NULL COMMENT 'Huella SHA-256 del contenido al firmar'",
        'rectifica_a'      => "INT NULL COMMENT 'Nota que corrige (misma tabla)'",
        'anulada_por'      => 'INT NULL',
        'motivo_anulacion' => 'VARCHAR(255) NULL',
    ];

    public function up(): void
    {
        // Ayuda con tablas muy anchas; en MySQL 8 pide un permiso especial, así que si no se puede se sigue sin él
        try { DB::statement('SET SESSION innodb_strict_mode = 0'); } catch (\Throwable) {}
        $campos = self::CAMPOS;
        foreach (self::NOTAS as $t) $campos[$t] = self::FIRMA;
        foreach ($campos as $tabla => $cols) {
            $faltan = array_filter($cols, fn ($c) => !Schema::hasColumn($tabla, $c), ARRAY_FILTER_USE_KEY);
            if (!$faltan) continue;
            DB::statement("ALTER TABLE `$tabla` " . implode(', ', array_map(fn ($c, $d) => "ADD COLUMN `$c` $d", array_keys($faltan), $faltan)));
        }

        if (!Schema::hasTable('cat_nom024')) DB::statement("CREATE TABLE `cat_nom024` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `catalogo` VARCHAR(30) NOT NULL COMMENT 'nacionalidad, religion, lengua_indigena, formacion, cif',
            `clave` VARCHAR(20) NOT NULL,
            `nombre` VARCHAR(255) NOT NULL,
            `grupo` VARCHAR(150) NULL COMMENT 'Familia, agrupación o capítulo',
            `extra` JSON NULL COMMENT 'Datos propios del catálogo (ej. grado de la formación)',
            `activo` TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (`id`), UNIQUE KEY `uq_cat_nom024` (`catalogo`, `clave`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Catálogos oficiales DGIS (NOM-024)'");

        if (!Schema::hasTable('cat_localidades')) DB::statement("CREATE TABLE `cat_localidades` (
            `id_loc` INT NOT NULL AUTO_INCREMENT,
            `id_mun` INT(11) NOT NULL COMMENT 'municipios.id_mun',
            `clave` VARCHAR(4) NOT NULL COMMENT 'Clave INEGI de la localidad',
            `nombre` VARCHAR(150) NOT NULL,
            `ambito` CHAR(1) NULL COMMENT 'U urbano, R rural',
            PRIMARY KEY (`id_loc`), KEY `ix_loc_mun` (`id_mun`, `nombre`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CAT_LOCALIDADES (INEGI)'");

        if (!Schema::hasTable('cat_codigos_postales')) DB::statement("CREATE TABLE `cat_codigos_postales` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `cp` CHAR(5) NOT NULL,
            `asentamiento` VARCHAR(150) NOT NULL,
            `tipo` VARCHAR(40) NULL COMMENT 'Colonia, fraccionamiento, barrio…',
            `id_mun` INT(11) NOT NULL COMMENT 'municipios.id_mun',
            `ciudad` VARCHAR(100) NULL,
            PRIMARY KEY (`id`), KEY `ix_cp` (`cp`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Catálogo Nacional de Códigos Postales (SEPOMEX)'");

        if (!Schema::hasTable('auditoria')) DB::statement("CREATE TABLE `auditoria` (
            `id_aud` BIGINT NOT NULL AUTO_INCREMENT,
            `fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `id_usua` INT(10) NULL COMMENT 'reg_usuarios',
            `accion` VARCHAR(60) NOT NULL COMMENT 'login, nota.firmar, paciente.editar…',
            `tabla` VARCHAR(64) NULL,
            `registro` VARCHAR(40) NULL COMMENT 'Id del registro afectado',
            `antes` JSON NULL,
            `despues` JSON NULL,
            `detalle` VARCHAR(255) NULL,
            `ip` VARCHAR(45) NULL,
            `dispositivo` VARCHAR(255) NULL,
            PRIMARY KEY (`id_aud`), KEY `ix_aud_fecha` (`fecha`), KEY `ix_aud_usuario` (`id_usua`, `fecha`), KEY `ix_aud_registro` (`tabla`, `registro`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bitácora de acciones'");
    }

    public function down(): void
    {
        // No se quitan campos de la base anterior desde aquí.
    }
};
