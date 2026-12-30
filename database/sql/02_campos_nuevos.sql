-- =====================================================================
--  CAMPOS Y TABLAS NUEVAS sobre la base anterior (SIMA)
--  Ejecutar después de 01_estructura_sima.sql. No borra ni renombra nada:
--  solo agrega lo que usa el sistema nuevo (NOM-004, NOM-024, seguridad).
--  El detalle de cada campo está en docs/CAMPOS_NUEVOS.md
-- =====================================================================
SET NAMES utf8mb4;
-- La base anterior tiene fechas por defecto '0000-00-00' y campos NOT NULL sin valor por defecto:
-- se permite igual que en el servidor anterior (solo para esta sesión).
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';
SET SESSION innodb_strict_mode = 0;

-- ---------------------------------------------------------------------
-- 1. Usuarios: contraseña cifrada y preferencias
-- ---------------------------------------------------------------------
ALTER TABLE `reg_usuarios`
  ADD COLUMN `password`              VARCHAR(255) NULL COMMENT 'Contraseña cifrada (bcrypt). Sustituye a pass, que está en texto' AFTER `pass`,
  ADD COLUMN `debe_cambiar_password` TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = contraseña temporal, la cambia al entrar',
  ADD COLUMN `ultimo_acceso`         DATETIME     NULL,
  ADD COLUMN `remember_token`        VARCHAR(100) NULL,
  ADD COLUMN `tema`                  VARCHAR(10)  NOT NULL DEFAULT 'auto' COMMENT 'claro, oscuro o auto',
  ADD COLUMN `color_principal`       CHAR(7)      NOT NULL DEFAULT '#1F63E0',
  ADD COLUMN `id_espec`              INT(10)      NULL COMMENT 'Especialidad (cat_espec)';

ALTER TABLE `rol`
  ADD COLUMN `clave`       VARCHAR(30)  NULL COMMENT 'Clave fija que usa el sistema (admin, medico, enfermeria…)',
  ADD COLUMN `color`       CHAR(7)      NOT NULL DEFAULT '#5A6383' COMMENT 'Color del rol en pantallas',
  ADD COLUMN `descripcion` VARCHAR(255) NULL;

-- ---------------------------------------------------------------------
-- 2. Paciente: identificación NOM-024 (CAT_NACIONALIDAD, CAT_RELIGION,
--    CAT_LENGUAS_INDIGENAS, CAT_FORMACION, CODIGO_POSTAL, CAT_LOCALIDADES)
--    Los campos de texto anteriores (nac, religion, l_indigena, loc) se conservan.
-- ---------------------------------------------------------------------
ALTER TABLE `paciente`
  ADD COLUMN `cve_nacionalidad` VARCHAR(5)   NULL COMMENT 'Clave de CAT_NACIONALIDAD (cat_nom024)',
  ADD COLUMN `cve_religion`     VARCHAR(10)  NULL COMMENT 'Clave de CAT_RELIGION (cat_nom024)',
  ADD COLUMN `indigena`         VARCHAR(2)   NULL COMMENT '¿Se considera indígena? SI, NO, NE (no responde)',
  ADD COLUMN `habla_lengua`     VARCHAR(2)   NULL COMMENT '¿Habla lengua indígena? SI, NO, NE',
  ADD COLUMN `cve_lengua`       VARCHAR(10)  NULL COMMENT 'Clave de CAT_LENGUAS_INDIGENAS (cat_nom024)',
  ADD COLUMN `escolaridad`      TINYINT      NULL COMMENT 'Grado máximo de estudios (0 ninguno … 9 posgrado)',
  ADD COLUMN `cve_formacion`    VARCHAR(10)  NULL COMMENT 'Carrera o especialidad: clave de CAT_FORMACION (cat_nom024)',
  ADD COLUMN `codigo_postal`    CHAR(5)      NULL,
  ADD COLUMN `colonia`          VARCHAR(150) NULL COMMENT 'Asentamiento del código postal',
  ADD COLUMN `id_loc`           INT          NULL COMMENT 'Localidad (cat_localidades)',
  ADD COLUMN `correo`           VARCHAR(120) NULL;

-- ---------------------------------------------------------------------
-- 3. Atención (dat_ingreso): dónde está el paciente y aviso de alta
-- ---------------------------------------------------------------------
ALTER TABLE `dat_ingreso`
  ADD COLUMN `ubicacion`           VARCHAR(20) NULL COMMENT 'cama, quirofano o recuperacion',
  ADD COLUMN `ubicacion_desde`     DATETIME    NULL,
  ADD COLUMN `alta_programada`     DATETIME    NULL COMMENT 'Aviso de alta del médico (fecha prevista)',
  ADD COLUMN `alta_programada_por` INT(10)     NULL COMMENT 'Médico que dio el aviso (reg_usuarios)';

-- ---------------------------------------------------------------------
-- 4. Diagnósticos CIE-10: reglas de validación (sexo ya está en id_sex)
--    y diagnóstico por atención
-- ---------------------------------------------------------------------
ALTER TABLE `cat_diag`
  ADD COLUMN `linf`    VARCHAR(4) NULL COMMENT 'Edad mínima: 3 dígitos + H/D/M/A (ej. 028D)',
  ADD COLUMN `lsup`    VARCHAR(4) NULL COMMENT 'Edad máxima (ej. 120A)',
  ADD COLUMN `vigente` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0 = no se usa para codificar (categoría de 3 caracteres)';

ALTER TABLE `diag_pac`
  ADD COLUMN `id_atencion` INT(10)     NULL COMMENT 'Atención en que se diagnosticó',
  ADD COLUMN `id_cie10`    VARCHAR(10) NULL COMMENT 'Clave CIE-10 (cat_diag.id_cie10)',
  ADD COLUMN `tipo`        VARCHAR(12) NULL COMMENT 'principal o secundario',
  ADD COLUMN `nota`        VARCHAR(60) NULL COMMENT 'Nota de origen: tabla:id (ej. dat_nevol:15)';

-- ---------------------------------------------------------------------
-- 5. Notas del expediente: firma, rectificación y anulación (NOM-004 5.10, 5.11)
--    Las notas que ya existen quedan como firmadas.
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS mdn_firma_nota;
DELIMITER //
CREATE PROCEDURE mdn_firma_nota(IN t VARCHAR(64))
BEGIN
  SET @s = CONCAT('ALTER TABLE `', t, '`',
    ' ADD COLUMN `estado_nota` ENUM(''borrador'',''firmada'',''anulada'') NOT NULL DEFAULT ''firmada'' COMMENT ''NOM-004: la firmada ya no se modifica'',',
    ' ADD COLUMN `firmada_en` DATETIME NULL,',
    ' ADD COLUMN `hash_firma` CHAR(64) NULL COMMENT ''Huella SHA-256 del contenido al firmar'',',
    ' ADD COLUMN `rectifica_a` INT NULL COMMENT ''Nota que corrige (misma tabla)'',',
    ' ADD COLUMN `anulada_por` INT NULL,',
    ' ADD COLUMN `motivo_anulacion` VARCHAR(255) NULL');
  PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
END //
DELIMITER ;
CALL mdn_firma_nota('dat_hclinica');        -- Historia clínica (6.1)
CALL mdn_firma_nota('dat_c_urgen');         -- Nota inicial de urgencias (7.1)
CALL mdn_firma_nota('dat_nurgen');          -- Nota de urgencias
CALL mdn_firma_nota('dat_c_obs');           -- Consulta / observación
CALL mdn_firma_nota('dat_not_ingreso');     -- Nota de ingreso (8.1)
CALL mdn_firma_nota('dat_nevol');           -- Nota de evolución (6.2)
CALL mdn_firma_nota('dat_not_inter');       -- Interconsulta (6.3)
CALL mdn_firma_nota('dat_traslado');        -- Referencia / traslado (6.4)
CALL mdn_firma_nota('dat_not_preop');       -- Preoperatoria (8.5)
CALL mdn_firma_nota('dat_not_preop_amb');
CALL mdn_firma_nota('dat_peri_anest');      -- Preanestésica (8.6)
CALL mdn_firma_nota('dat_peri_anest_amb');
CALL mdn_firma_nota('dat_trans_anest');     -- Registro transanestésico
CALL mdn_firma_nota('dat_trans_anest_amb');
CALL mdn_firma_nota('dat_post_anest');      -- Postanestésica
CALL mdn_firma_nota('dat_post_anest_amb');
CALL mdn_firma_nota('dat_not_postop');      -- Postoperatoria (8.7)
CALL mdn_firma_nota('dat_not_inquir');      -- Solicitud / registro quirúrgico
CALL mdn_firma_nota('dat_not_inquir_amb');
CALL mdn_firma_nota('dat_egreso');          -- Egreso (8.8)
CALL mdn_firma_nota('dat_not_neona');       -- Neonatológica
CALL mdn_firma_nota('defuncion');           -- Defunción
CALL mdn_firma_nota('resumen_clinico');     -- Resumen clínico
CALL mdn_firma_nota('dat_ob');              -- Obstetricia
CALL mdn_firma_nota('nota_posparto');
CALL mdn_firma_nota('dat_yesos');
CALL mdn_firma_nota('dat_choque');
CALL mdn_firma_nota('dat_not_nutricion');
CALL mdn_firma_nota('dat_seg_evol');        -- Seguimiento anestésico
CALL mdn_firma_nota('dat_seg_evol_amb');
CALL mdn_firma_nota('dat_trasfucion');      -- Transfusión (NOM-253)
CALL mdn_firma_nota('dat_cir_seg');         -- Cirugía segura (OMS)
CALL mdn_firma_nota('dat_cir_seg_amb');
CALL mdn_firma_nota('nota_enf_hosp');       -- Notas de enfermería (9.1)
CALL mdn_firma_nota('nota_enf_obs');
CALL mdn_firma_nota('nota_enf_ter');
DROP PROCEDURE mdn_firma_nota;

-- ---------------------------------------------------------------------
-- 6. Catálogos NOM-024 que la base anterior no tiene
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cat_nom024` (
  `id`       INT          NOT NULL AUTO_INCREMENT,
  `catalogo` VARCHAR(30)  NOT NULL COMMENT 'nacionalidad, religion, lengua_indigena, formacion, cif',
  `clave`    VARCHAR(20)  NOT NULL,
  `nombre`   VARCHAR(255) NOT NULL,
  `grupo`    VARCHAR(150) NULL COMMENT 'Familia, agrupación o capítulo',
  `extra`    JSON         NULL COMMENT 'Datos propios del catálogo (ej. grado de la formación)',
  `activo`   TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cat_nom024` (`catalogo`, `clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Catálogos oficiales DGIS (NOM-024)';

CREATE TABLE IF NOT EXISTS `cat_localidades` (
  `id_loc`  INT          NOT NULL AUTO_INCREMENT,
  `id_mun`  INT(11)      NOT NULL COMMENT 'municipios.id_mun',
  `clave`   VARCHAR(4)   NOT NULL COMMENT 'Clave INEGI de la localidad',
  `nombre`  VARCHAR(150) NOT NULL,
  `ambito`  CHAR(1)      NULL COMMENT 'U urbano, R rural',
  PRIMARY KEY (`id_loc`),
  KEY `ix_loc_mun` (`id_mun`, `nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CAT_LOCALIDADES (INEGI)';

CREATE TABLE IF NOT EXISTS `cat_codigos_postales` (
  `id`           INT          NOT NULL AUTO_INCREMENT,
  `cp`           CHAR(5)      NOT NULL,
  `asentamiento` VARCHAR(150) NOT NULL,
  `tipo`         VARCHAR(40)  NULL COMMENT 'Colonia, fraccionamiento, barrio…',
  `id_mun`       INT(11)      NOT NULL COMMENT 'municipios.id_mun',
  `ciudad`       VARCHAR(100) NULL,
  PRIMARY KEY (`id`),
  KEY `ix_cp` (`cp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Catálogo Nacional de Códigos Postales (SEPOMEX)';

-- ---------------------------------------------------------------------
-- 7. Auditoría: quién hizo qué, cuándo y desde dónde (NOM-024 seguridad)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `auditoria` (
  `id_aud`      BIGINT       NOT NULL AUTO_INCREMENT,
  `fecha`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_usua`     INT(10)      NULL COMMENT 'reg_usuarios',
  `accion`      VARCHAR(60)  NOT NULL COMMENT 'login, nota.firmar, paciente.editar…',
  `tabla`       VARCHAR(64)  NULL,
  `registro`    VARCHAR(40)  NULL COMMENT 'Id del registro afectado',
  `antes`       JSON         NULL,
  `despues`     JSON         NULL,
  `detalle`     VARCHAR(255) NULL,
  `ip`          VARCHAR(45)  NULL,
  `dispositivo` VARCHAR(255) NULL,
  PRIMARY KEY (`id_aud`),
  KEY `ix_aud_fecha` (`fecha`),
  KEY `ix_aud_usuario` (`id_usua`, `fecha`),
  KEY `ix_aud_registro` (`tabla`, `registro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bitácora de acciones';
