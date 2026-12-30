-- Estructura de la base anterior (SIMA, u915450877_mdn): 169 tablas, sin datos.
SET NAMES utf8mb4;
-- La base anterior tiene fechas por defecto '0000-00-00' y campos NOT NULL sin valor por defecto:
-- se permite igual que en el servidor anterior (solo para esta sesión).
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';
SET FOREIGN_KEY_CHECKS = 0;
SET SESSION innodb_strict_mode = 0;  -- tablas muy anchas (dat_trans_anest, enf_reg_clin…) como en el servidor anterior

CREATE TABLE `agenda` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `descripcion` longtext NOT NULL,
  `color` varchar(255) NOT NULL,
  `textColor` varchar(255) NOT NULL,
  `start` datetime NOT NULL,
  `end` datetime NOT NULL,
  `tipo` varchar(255) NOT NULL,
  `medico` varchar(255) NOT NULL,
  `enfermera` varchar(255) NOT NULL,
  `quirofano` varchar(255) NOT NULL,
  `duracion` varchar(255) NOT NULL,
  `estatus` varchar(30) NOT NULL,
  `motivo` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `agenda_r` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `color` varchar(255) NOT NULL,
  `textColor` varchar(255) NOT NULL,
  `start` datetime NOT NULL,
  `end` datetime NOT NULL,
  `tipo` varchar(255) NOT NULL,
  `quirofano` varchar(255) NOT NULL,
  `papellido` varchar(100) NOT NULL,
  `sapellido` varchar(100) NOT NULL,
  `fechanac` date NOT NULL,
  `sexo` varchar(50) NOT NULL,
  `telefono` varchar(15) NOT NULL,
  `localidad` text NOT NULL,
  `estatus` varchar(50) NOT NULL,
  `motivo` text NOT NULL,
  `id_amb` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `agentes_anest` (
  `id_agentes` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha_a` date NOT NULL,
  `horaa` varchar(50) NOT NULL,
  `turno` varchar(50) NOT NULL,
  `agentes` varchar(2) NOT NULL,
  `cantidades` varchar(50) NOT NULL,
  `metodos` varchar(200) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `agentes_fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `alta` (
  `id_alta` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `alta_por` varchar(50) NOT NULL,
  `fech_alta` date NOT NULL,
  `hor_alta` time NOT NULL,
  `nom_med` varchar(100) DEFAULT NULL,
  `obs_med` varchar(1200) DEFAULT NULL,
  `fecha_altamed` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `biomedica` (
  `id_bio` int(11) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `area` varchar(100) NOT NULL,
  `cama` int(5) NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `t_limpieza` varchar(50) NOT NULL,
  `marca` varchar(20) NOT NULL,
  `modelo` varchar(20) NOT NULL,
  `inventario` varchar(20) NOT NULL,
  `equiserv` varchar(20) NOT NULL,
  `revpl` varchar(20) NOT NULL,
  `revped` varchar(20) NOT NULL,
  `revrued` varchar(20) NOT NULL,
  `revcol` varchar(20) NOT NULL,
  `revcyp` varchar(20) NOT NULL,
  `eledcam` varchar(20) NOT NULL,
  `librcp` varchar(20) NOT NULL,
  `antiburg` varchar(20) NOT NULL,
  `flower` varchar(20) NOT NULL,
  `flexpe` varchar(20) NOT NULL,
  `desbara` varchar(20) NOT NULL,
  `acsegb` varchar(20) NOT NULL,
  `functres` varchar(20) NOT NULL,
  `actcua` varchar(20) NOT NULL,
  `seguropac` varchar(20) NOT NULL,
  `observaciones` mediumtext NOT NULL,
  `realizado` varchar(2) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_egreso` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cart` (
  `cart_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `cart_qty` int(11) DEFAULT NULL,
  `cart_price` double(10,2) NOT NULL,
  `cart_stock_id` int(11) DEFAULT NULL,
  `id_usua` int(11) DEFAULT NULL,
  `cart_uniqid` varchar(50) DEFAULT NULL,
  `paciente` int(10) NOT NULL,
  `cart_fecha` datetime NOT NULL,
  `confirmado` varchar(2) NOT NULL,
  `tipo` varchar(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cart_almacen` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `cart_qty` int(11) NOT NULL,
  `cart_surtido` int(11) NOT NULL,
  `cart_price` double(10,2) NOT NULL,
  `cart_stock_id` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `cart_uniqid` varchar(50) NOT NULL,
  `paciente` int(10) NOT NULL,
  `cart_fecha` datetime NOT NULL,
  `enf_fecha` date NOT NULL,
  `cart_hora` varchar(50) NOT NULL,
  `turno` varchar(50) NOT NULL,
  `medicam_mat` varchar(200) NOT NULL,
  `dosis_mat` varchar(150) NOT NULL,
  `unimed` text NOT NULL,
  `via_mat` varchar(150) NOT NULL,
  `tipo` varchar(25) NOT NULL,
  `otro` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cart_ceye` (
  `cart_id` int(11) NOT NULL,
  `material_id` int(11) DEFAULT NULL,
  `cart_qty` int(11) DEFAULT NULL,
  `cart_surtido` int(11) NOT NULL,
  `cart_price` double(10,2) NOT NULL,
  `cart_stock_id` int(11) DEFAULT NULL,
  `id_usua` int(11) DEFAULT NULL,
  `cart_uniqid` varchar(50) DEFAULT NULL,
  `paciente` int(10) NOT NULL,
  `cart_fecha` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `confirmado` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cart_enf` (
  `cart_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `cart_qty` int(11) DEFAULT NULL,
  `cart_price` double(10,2) NOT NULL,
  `cart_stock_id` int(11) DEFAULT NULL,
  `id_usua` int(11) DEFAULT NULL,
  `cart_uniqid` varchar(50) DEFAULT NULL,
  `paciente` int(10) NOT NULL,
  `cart_fecha` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `tipo` varchar(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cart_ent_ajuste` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `cart_qty` int(11) NOT NULL,
  `cart_price` double(10,2) NOT NULL,
  `cart_stock_id` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `cart_uniqid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `cart_fecha` datetime NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE current_timestamp(),
  `medicam_mat` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `tipo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `motivo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `stock_lote` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `stock_expiry` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cart_mat` (
  `id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `cart_qty` int(11) NOT NULL,
  `cart_surtido` int(11) NOT NULL,
  `cart_price` double(10,2) NOT NULL,
  `cart_stock_id` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `cart_uniqid` varchar(50) NOT NULL,
  `paciente` int(10) NOT NULL,
  `cart_fecha` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `medicam_mat` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cart_sal_ajuste` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `cart_qty` int(11) NOT NULL,
  `cart_price` double(10,2) NOT NULL,
  `cart_stock_id` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `cart_uniqid` varchar(255) NOT NULL,
  `cart_fecha` datetime NOT NULL,
  `medicam_mat` varchar(255) NOT NULL,
  `tipo` varchar(255) NOT NULL,
  `motivo` text NOT NULL,
  `stock_lote` varchar(255) NOT NULL,
  `stock_expiry` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cart_serv` (
  `id` int(11) NOT NULL,
  `servicio_id` int(11) NOT NULL,
  `cart_qty` int(11) NOT NULL,
  `cart_price` double(10,2) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `cart_uniqid` varchar(50) NOT NULL,
  `paciente` int(10) NOT NULL,
  `cart_fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cate_enf_hosp` (
  `id_cateh` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `dispositivos` varchar(50) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `fecha_inst` date NOT NULL,
  `instalo` varchar(50) NOT NULL,
  `dias_inst` varchar(50) NOT NULL,
  `fecha_cambio` date NOT NULL,
  `cultivo` varchar(255) NOT NULL,
  `fecha_registro` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cate_enf_ter` (
  `id` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `dispositivos` varchar(50) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `fecha_inst` date NOT NULL,
  `instalo` varchar(50) NOT NULL,
  `dias_inst` varchar(50) NOT NULL,
  `fecha_cambio` date NOT NULL,
  `cultivo` varchar(255) NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `tip` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cat_aseg` (
  `id_aseg` int(10) NOT NULL,
  `aseg` varchar(50) NOT NULL,
  `aseg_activo` varchar(2) NOT NULL DEFAULT 'SI',
  `tip_precio` int(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cat_camas` (
  `id` int(3) NOT NULL,
  `num_cama` int(5) NOT NULL,
  `estatus` varchar(20) NOT NULL,
  `tipo` varchar(20) NOT NULL,
  `habitacion` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `piso` int(2) NOT NULL,
  `seccion` int(1) NOT NULL,
  `motivo` varchar(255) NOT NULL,
  `serv_cve` int(11) NOT NULL,
  `mantenimiento` varchar(15) NOT NULL,
  `biomedica` varchar(15) NOT NULL,
  `serv_generales` varchar(15) NOT NULL,
  `observacion` varchar(2500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cat_diag` (
  `id_diag` int(10) NOT NULL,
  `diagnostico` varchar(1500) NOT NULL,
  `id_cie10` varchar(50) NOT NULL,
  `id_3digitos` varchar(50) NOT NULL,
  `id_inegi` int(11) NOT NULL,
  `id_sex` varchar(50) NOT NULL,
  `activo` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cat_dietas` (
  `id_dieta` int(10) NOT NULL,
  `dieta` varchar(60) NOT NULL,
  `dieta_activo` varchar(2) NOT NULL DEFAULT 'NO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cat_espec` (
  `id_espec` int(10) NOT NULL,
  `espec` varchar(100) NOT NULL,
  `espec_activo` varchar(2) NOT NULL DEFAULT 'NO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cat_proc` (
  `id_proc` int(10) NOT NULL,
  `procedimiento` varchar(300) NOT NULL,
  `cie9` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cat_servicios` (
  `id_serv` int(10) NOT NULL,
  `serv_cve` varchar(15) NOT NULL,
  `serv_desc` varchar(150) NOT NULL,
  `serv_costo` double(10,2) NOT NULL DEFAULT 0.00,
  `serv_costo2` double(10,2) NOT NULL,
  `serv_costo3` double(10,2) NOT NULL,
  `serv_costo4` double(10,2) NOT NULL,
  `serv_umed` varchar(20) NOT NULL,
  `serv_activo` varchar(2) NOT NULL DEFAULT 'SI',
  `tipo` varchar(50) DEFAULT NULL,
  `tip_insumo` varchar(350) NOT NULL,
  `proveedor` varchar(350) NOT NULL,
  `grupo` varchar(350) NOT NULL,
  `codigo_sat` varchar(50) NOT NULL,
  `c_cveuni` varchar(100) NOT NULL,
  `c_nombre` varchar(100) NOT NULL,
  `inmediato` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cis_enf_quir` (
  `id_cis` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `ing` varchar(1000) NOT NULL DEFAULT '',
  `eg` varchar(1000) NOT NULL DEFAULT '',
  `caract` varchar(1000) NOT NULL DEFAULT '',
  `fecha` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `control_ctas_reab` (
  `id` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `nompac` text NOT NULL,
  `fecha` datetime NOT NULL,
  `motivo` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `control_enf` (
  `id_ctr` int(11) NOT NULL,
  `nom_enf` varchar(255) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `nota` varchar(255) NOT NULL,
  `fecha` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cta_pagada` (
  `id_cta_pag` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `diferencia` double(10,2) NOT NULL,
  `total` double(10,2) NOT NULL,
  `total_noiva` double(10,2) NOT NULL,
  `coaseguro` double(10,2) NOT NULL,
  `t_pago` varchar(100) NOT NULL,
  `fecha_cierre` datetime NOT NULL,
  `id_usua` int(10) NOT NULL,
  `cta_cerrada` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cta_pagada_serv` (
  `id_cta_pag_serv` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `diferencia` double(10,2) NOT NULL,
  `total` double(10,2) NOT NULL,
  `tipo` varchar(100) NOT NULL,
  `fecha_cierre` datetime NOT NULL,
  `id_usua` int(10) NOT NULL,
  `cta_cerrada` varchar(2) NOT NULL DEFAULT 'NO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cuentas_reporte` (
  `id` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `id_ctapac` int(11) NOT NULL,
  `descripcion` text NOT NULL,
  `servicio` text NOT NULL,
  `cantidad` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `fecha` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `cuenta_pag` (
  `id_cta_pag` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha` datetime NOT NULL,
  `tipo` varchar(100) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `cantidad` int(10) NOT NULL,
  `precio` double(10,2) NOT NULL,
  `subtotal` double(10,2) NOT NULL,
  `noIVA` double(10,2) NOT NULL,
  `prod_serv` varchar(50) NOT NULL,
  `insumo` int(10) NOT NULL,
  `cta_iva` decimal(10,2) NOT NULL,
  `tot_iva` decimal(10,2) NOT NULL,
  `tot_concepto` double(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_choque` (
  `id_nota_choque` int(11) NOT NULL,
  `fecha_ch` datetime NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `tip_ech` varchar(50) NOT NULL,
  `problemach` varchar(1200) NOT NULL,
  `subjetivoch` varchar(1200) NOT NULL,
  `objetivoch` varchar(1200) NOT NULL,
  `analisisch` varchar(1200) NOT NULL,
  `planch` varchar(1200) NOT NULL,
  `pxch` varchar(1200) NOT NULL,
  `dest_cu_choque` varchar(50) NOT NULL,
  `id_usua` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_cir_seg` (
  `id_cir_seg` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `identidad` varchar(2) DEFAULT 'No',
  `sitquir` varchar(2) DEFAULT 'No',
  `procquir` varchar(2) DEFAULT 'No',
  `suconsen` varchar(2) DEFAULT 'No',
  `lug_noproc` varchar(15) NOT NULL DEFAULT 'No',
  `circonfase` varchar(15) NOT NULL DEFAULT 'No',
  `conseg` varchar(15) NOT NULL DEFAULT 'No',
  `oximetro` varchar(15) NOT NULL DEFAULT 'No',
  `alerg_con` varchar(15) NOT NULL DEFAULT 'No',
  `dif_via_aerea` varchar(15) NOT NULL DEFAULT 'No',
  `reishemo` varchar(15) NOT NULL DEFAULT 'No',
  `nechemo` varchar(15) NOT NULL DEFAULT 'No',
  `fcirujano` varchar(2) NOT NULL,
  `fayucir` varchar(2) NOT NULL,
  `fanest` varchar(2) NOT NULL,
  `instrumentista` varchar(2) NOT NULL,
  `fotros` varchar(2) NOT NULL,
  `paccorr` varchar(2) NOT NULL,
  `proccorr` varchar(2) NOT NULL,
  `sitquird` varchar(2) NOT NULL,
  `encas` varchar(2) NOT NULL,
  `casmul` varchar(2) NOT NULL,
  `poscpac` varchar(2) NOT NULL,
  `anverpro` varchar(15) NOT NULL DEFAULT 'No',
  `img_diag` varchar(15) NOT NULL DEFAULT 'No',
  `pasocri` varchar(2) NOT NULL,
  `durope` varchar(2) NOT NULL,
  `persangre` varchar(2) NOT NULL,
  `exriesen` varchar(2) NOT NULL,
  `fechm` varchar(2) NOT NULL,
  `exproble` varchar(2) NOT NULL,
  `nomprocre` varchar(2) NOT NULL,
  `recuento` varchar(2) NOT NULL,
  `etqmu` varchar(2) NOT NULL,
  `proineq` varchar(2) NOT NULL,
  `prinrecpost` varchar(2) NOT NULL,
  `plantrat` varchar(2) NOT NULL,
  `riesgpaci` varchar(2) NOT NULL,
  `eventosad` varchar(15) NOT NULL DEFAULT 'No',
  `reieventad` varchar(15) NOT NULL DEFAULT 'No',
  `donde` varchar(255) NOT NULL,
  `fir_cir` varchar(255) NOT NULL,
  `fir_anest` varchar(255) NOT NULL,
  `fir_enf` varchar(255) NOT NULL,
  `fecha_registro` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_cir_seg_amb` (
  `id_cir_seg_amb` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `entrada_pac_confirm` varchar(2) NOT NULL,
  `lug_noproc` varchar(30) NOT NULL,
  `verificado` varchar(2) NOT NULL,
  `pulsioximetro` varchar(2) NOT NULL,
  `ver_inst` varchar(2) NOT NULL,
  `alerg_con` varchar(2) NOT NULL,
  `profilaxis` varchar(2) NOT NULL,
  `dif_via_aerea` varchar(2) NOT NULL,
  `con_hematies` varchar(2) NOT NULL,
  `confirm_presentes` varchar(2) NOT NULL,
  `confirm_verb` varchar(2) NOT NULL,
  `cir_rep` varchar(2) NOT NULL,
  `anest_resp` varchar(2) NOT NULL,
  `enf_rep` varchar(2) NOT NULL,
  `img_diag` varchar(15) NOT NULL,
  `proced` varchar(100) NOT NULL,
  `especialidad` varchar(100) NOT NULL,
  `fecha` date NOT NULL,
  `enf_confirm` varchar(2) NOT NULL,
  `cont_comp_inst` varchar(2) NOT NULL,
  `ident_gest` varchar(20) NOT NULL,
  `problema` varchar(2) NOT NULL,
  `rev_cir_enf_anest` varchar(2) NOT NULL,
  `prof_trombo` varchar(2) NOT NULL,
  `ident_pac` varchar(255) NOT NULL,
  `fir_cir` varchar(255) NOT NULL,
  `fir_anest` varchar(255) NOT NULL,
  `fir_enf` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_ctapac` (
  `id_ctapac` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `prod_serv` varchar(250) NOT NULL DEFAULT '',
  `insumo` int(10) NOT NULL,
  `cta_fec` datetime NOT NULL,
  `cta_cant` int(10) NOT NULL,
  `cta_tot` double(10,2) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `cta_activo` varchar(2) NOT NULL DEFAULT 'SI',
  `centro_cto` varchar(50) NOT NULL,
  `medt` varchar(50) NOT NULL,
  `vdesc` varchar(50) NOT NULL,
  `cta_iva` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_c_obs` (
  `id_triage` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `fecha_t` datetime NOT NULL,
  `id_usua` int(10) NOT NULL,
  `p_sistolica` int(5) NOT NULL,
  `p_diastolica` int(5) NOT NULL,
  `f_card` int(5) NOT NULL,
  `f_resp` int(5) NOT NULL,
  `temp` double(4,1) NOT NULL,
  `sat_oxigeno` int(5) NOT NULL,
  `peso` double(5,1) NOT NULL,
  `talla` double(5,2) NOT NULL,
  `subjetivo` text NOT NULL,
  `objetivo` text NOT NULL,
  `analisis` text NOT NULL,
  `plan` text NOT NULL,
  `pronostico` text NOT NULL,
  `diagno` text NOT NULL,
  `diagno_desc` text NOT NULL,
  `receta` longtext NOT NULL,
  `destino` varchar(100) NOT NULL,
  `referido` varchar(2) NOT NULL DEFAULT 'No',
  `espec` varchar(150) NOT NULL,
  `id_usua2` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_c_urgen` (
  `id_c_urgen` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `diab_pa` text NOT NULL DEFAULT ('NO'),
  `diab_ma` varchar(50) NOT NULL DEFAULT 'NO',
  `diab_ab` varchar(50) NOT NULL DEFAULT 'NO',
  `hip_pa` varchar(50) NOT NULL DEFAULT 'NO',
  `hip_ma` varchar(50) NOT NULL DEFAULT 'NO',
  `hip_ab` varchar(50) NOT NULL DEFAULT 'NO',
  `can_pa` varchar(50) NOT NULL DEFAULT 'NO',
  `can_ma` varchar(50) NOT NULL DEFAULT 'NO',
  `can_ab` varchar(50) NOT NULL DEFAULT 'NO',
  `motcon_cu` varchar(1200) NOT NULL,
  `trau_cu` mediumtext NOT NULL,
  `trans_cu` varchar(50) NOT NULL,
  `adic_cu` varchar(50) NOT NULL,
  `tab_cu` varchar(50) NOT NULL,
  `alco_cu` varchar(50) NOT NULL,
  `otro_cu` varchar(25) DEFAULT NULL,
  `quir_cu` mediumtext NOT NULL,
  `aler_cu` varchar(50) NOT NULL,
  `pad_cu` varchar(1200) NOT NULL,
  `exp_cu` varchar(1200) NOT NULL,
  `diag_cu` varchar(255) NOT NULL,
  `hc_men` varchar(10) NOT NULL,
  `hc_ritmo` varchar(10) NOT NULL,
  `gestas_cu` varchar(10) NOT NULL,
  `partos_cu` varchar(10) NOT NULL,
  `ces_cu` varchar(10) NOT NULL,
  `abo_cu` varchar(10) NOT NULL,
  `fecha_fur` date NOT NULL,
  `hc_desc_hom` varchar(1200) NOT NULL,
  `proc_cu` varchar(1200) NOT NULL,
  `med_cu` varchar(1200) NOT NULL,
  `anproc_cu` varchar(1200) NOT NULL,
  `trat_cu` varchar(1200) NOT NULL,
  `do_cu` varchar(1200) NOT NULL,
  `dis_cu` varchar(1200) NOT NULL,
  `dest_cu` varchar(255) NOT NULL,
  `fecha_urgen` datetime NOT NULL,
  `id_usua` int(10) NOT NULL,
  `despatol` text NOT NULL,
  `diag2` text NOT NULL,
  `des_diag` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_egreso` (
  `id_egreso` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fech_egreso` datetime NOT NULL,
  `id_inegi` int(10) NOT NULL,
  `diag_eg` text NOT NULL,
  `res_clin` text DEFAULT (''),
  `diagfinal` text NOT NULL,
  `reingreso` varchar(50) NOT NULL,
  `cond` text DEFAULT (''),
  `dias` int(5) DEFAULT NULL,
  `manejodur` text NOT NULL,
  `probclip` text DEFAULT NULL,
  `cuid` text DEFAULT NULL,
  `trat` text DEFAULT NULL,
  `exes` text DEFAULT NULL,
  `px` text NOT NULL,
  `edo` text NOT NULL,
  `pcita` date DEFAULT NULL,
  `hcita` time NOT NULL,
  `nota_defuncion` longtext NOT NULL,
  `guia` varchar(255) NOT NULL,
  `tipo_a` varchar(255) NOT NULL,
  `cirrealizada` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_financieros` (
  `id_datfin` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `aseg` varchar(50) NOT NULL,
  `cob` varchar(30) NOT NULL,
  `resp` varchar(50) NOT NULL,
  `dir_resp` varchar(255) NOT NULL,
  `id_edo` int(10) NOT NULL,
  `id_mun` int(10) NOT NULL,
  `tel` varchar(12) NOT NULL,
  `aval` varchar(255) NOT NULL,
  `banco` varchar(50) NOT NULL,
  `cta_banco` int(30) NOT NULL,
  `deposito` double(12,2) NOT NULL DEFAULT 0.00,
  `dep_l` varchar(150) NOT NULL,
  `fec_deposito` date NOT NULL,
  `total_cta` double(12,2) NOT NULL DEFAULT 0.00,
  `saldo` double(12,2) NOT NULL DEFAULT 0.00,
  `fecha` datetime NOT NULL,
  `id_usua` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_hclinica` (
  `id_hc` int(10) NOT NULL,
  `Id_exp` int(10) NOT NULL,
  `fec_hc` datetime NOT NULL,
  `tip_hc` varchar(50) NOT NULL,
  `hc_abu` varchar(30) NOT NULL,
  `hc_pad` varchar(50) NOT NULL,
  `hc_her` text NOT NULL,
  `hc_her_o` text NOT NULL,
  `hc_nac` varchar(5) NOT NULL,
  `hc_zoo` varchar(5) NOT NULL,
  `hc_zoo_cual` varchar(200) NOT NULL,
  `hc_ali` varchar(30) NOT NULL,
  `hc_act` varchar(5) NOT NULL,
  `hc_otro` text NOT NULL,
  `hc_ale` varchar(59) NOT NULL,
  `hc_tra` varchar(5) NOT NULL,
  `hc_tra_fecha` varchar(30) NOT NULL,
  `hc_pato` text NOT NULL,
  `hc_pato_cual` text NOT NULL,
  `hc_adic` varchar(30) NOT NULL,
  `hc_adic_cual` text NOT NULL,
  `hc_enf` text NOT NULL,
  `hc_enf_cual` text NOT NULL,
  `hc_ges` varchar(50) NOT NULL,
  `hc_par` varchar(50) NOT NULL,
  `hc_ces` varchar(50) NOT NULL,
  `hc_abo` varchar(50) NOT NULL,
  `hc_fechafur` date NOT NULL,
  `hc_noap` varchar(50) NOT NULL,
  `hc_pade` text NOT NULL,
  `hc_apa` text NOT NULL,
  `p_sistolica` int(5) NOT NULL,
  `p_diastolica` int(5) NOT NULL,
  `f_card` int(5) NOT NULL,
  `f_resp` int(5) NOT NULL,
  `temp` double(4,1) NOT NULL,
  `sat_oxigeno` int(5) NOT NULL,
  `peso` double(5,1) NOT NULL,
  `talla` double(4,2) NOT NULL,
  `hc_explora` text NOT NULL,
  `hc_lab` text NOT NULL,
  `hc_gabi` text NOT NULL,
  `hc_res_o` text NOT NULL,
  `id_cie_10` varchar(100) NOT NULL,
  `hc_te` text NOT NULL,
  `hc_ta` text NOT NULL,
  `hc_vid` varchar(50) NOT NULL,
  `hc_def` varchar(50) NOT NULL,
  `hc_dis` varchar(50) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `hc_men` varchar(20) NOT NULL,
  `hc_ritmo` varchar(20) NOT NULL,
  `hc_desc_hom` varchar(1200) NOT NULL,
  `diag_prev` text NOT NULL,
  `cro` varchar(50) NOT NULL,
  `crog` varchar(50) NOT NULL,
  `cardio` text NOT NULL,
  `respira` text NOT NULL,
  `gastro` text NOT NULL,
  `genito` text NOT NULL,
  `hematico` text NOT NULL,
  `endocrino` text NOT NULL,
  `nervioso` text NOT NULL,
  `musculo` text NOT NULL,
  `anexos` text NOT NULL,
  `habitus` text NOT NULL,
  `cabeza` text NOT NULL,
  `neuro` text NOT NULL,
  `cuello` text NOT NULL,
  `torax` text NOT NULL,
  `abdomen` text NOT NULL,
  `genitales` text NOT NULL,
  `extrem` text NOT NULL,
  `piel` text NOT NULL,
  `des_diag` text NOT NULL,
  `guia` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_ingreso` (
  `id_atencion` int(10) NOT NULL,
  `Id_exp` int(18) NOT NULL,
  `fecha` datetime NOT NULL,
  `especialidad` varchar(50) NOT NULL,
  `alergias` varchar(100) NOT NULL,
  `tipo_a` varchar(50) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `area` varchar(50) NOT NULL,
  `motivo_atn` varchar(255) NOT NULL,
  `cama` int(1) NOT NULL,
  `alta_med` varchar(2) NOT NULL DEFAULT 'NO',
  `fecha_alt_med` date DEFAULT NULL,
  `hora_alt_med` time NOT NULL,
  `alta_adm` varchar(2) NOT NULL DEFAULT 'NO',
  `fec_egreso` datetime DEFAULT NULL,
  `motivo_alta` varchar(250) NOT NULL,
  `activo` varchar(2) NOT NULL DEFAULT 'SI',
  `valida` varchar(2) NOT NULL DEFAULT 'NO',
  `cajero` int(10) NOT NULL,
  `edo_salud` varchar(50) NOT NULL,
  `cama_alta` int(5) NOT NULL,
  `fecha_cama` datetime NOT NULL,
  `aseg` varchar(255) NOT NULL,
  `id_usua2` int(11) NOT NULL,
  `id_usua3` int(11) NOT NULL,
  `id_usua4` int(11) NOT NULL,
  `id_usua5` int(11) NOT NULL,
  `motivo_recepcion` varchar(255) NOT NULL,
  `correo` varchar(2) NOT NULL DEFAULT 'No',
  `correo_encuesta` varchar(2) NOT NULL DEFAULT 'No',
  `fecha_s` date NOT NULL,
  `referido` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_nevol` (
  `id_ne` int(10) NOT NULL,
  `fecha_nu` datetime DEFAULT NULL,
  `id_atencion` int(10) DEFAULT NULL,
  `tip_ev` varchar(100) NOT NULL,
  `problema` text DEFAULT NULL,
  `subjetivo` text DEFAULT NULL,
  `objetivo` text DEFAULT NULL,
  `analisis` text DEFAULT NULL,
  `plan` text DEFAULT NULL,
  `px` text NOT NULL,
  `guia` varchar(1200) NOT NULL,
  `edosalud` varchar(50) NOT NULL,
  `especialidad` varchar(255) NOT NULL,
  `id_usua` varchar(255) DEFAULT NULL,
  `diagprob_i` varchar(100) NOT NULL,
  `servi` varchar(255) NOT NULL,
  `des_diag` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_not_ingreso` (
  `id_not_ingreso` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecha_dat_ingreso` datetime NOT NULL,
  `mot_ingreso` text NOT NULL,
  `resinterr_i` text NOT NULL,
  `expfis_i` text NOT NULL,
  `resaux_i` text NOT NULL,
  `diagprob_i` text NOT NULL,
  `plan_i` text NOT NULL,
  `pron_i` text NOT NULL,
  `guia` varchar(1200) NOT NULL,
  `des_diag` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_not_inquir` (
  `id_not_inquir` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `tipo_intervencion` text DEFAULT NULL,
  `cama` varchar(50) DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `hora_solicitud` time DEFAULT NULL,
  `intervencion_sol` text DEFAULT NULL,
  `diag_preop` varchar(50) DEFAULT NULL,
  `cirugia_prog` text NOT NULL,
  `quirofano` int(15) DEFAULT NULL,
  `reserva` int(15) DEFAULT NULL,
  `local` varchar(10) DEFAULT NULL,
  `regional` varchar(10) DEFAULT NULL,
  `general` varchar(10) DEFAULT NULL,
  `hb` varchar(10) DEFAULT NULL,
  `hto` varchar(10) DEFAULT NULL,
  `peso` double(3,2) DEFAULT NULL,
  `tipo_sangre` varchar(20) DEFAULT NULL,
  `inst_necesario` text DEFAULT NULL,
  `nom_jefe_serv` varchar(60) DEFAULT NULL,
  `fecha_progra` date DEFAULT NULL,
  `hora_progra` time DEFAULT NULL,
  `sala` varchar(50) DEFAULT NULL,
  `jefe_cirugia` varchar(50) DEFAULT NULL,
  `intervencion_quir` text DEFAULT NULL,
  `inicio` time DEFAULT NULL,
  `termino` time DEFAULT NULL,
  `diag_postop` text DEFAULT NULL,
  `cir_realizada` text DEFAULT NULL,
  `trans` text DEFAULT NULL,
  `posto` text DEFAULT NULL,
  `perd_hema` text DEFAULT NULL,
  `gasas` text DEFAULT NULL,
  `compresas` text DEFAULT NULL,
  `accident_incident` text DEFAULT NULL,
  `anestesia_admin` text DEFAULT NULL,
  `anestesia_dur` varchar(50) DEFAULT NULL,
  `realizada_por` text DEFAULT NULL,
  `cirujano` varchar(60) DEFAULT NULL,
  `prim_ayudante` varchar(60) DEFAULT NULL,
  `seg_ayudante` varchar(60) DEFAULT NULL,
  `ter_ayudante` varchar(60) DEFAULT NULL,
  `anestesiologo` varchar(60) DEFAULT NULL,
  `resid_anest` varchar(60) DEFAULT NULL,
  `circulante` varchar(60) DEFAULT NULL,
  `instrumentista` varchar(60) DEFAULT NULL,
  `quir` text DEFAULT NULL,
  `hora_llegada_quir` time DEFAULT NULL,
  `hora_salida_quir` time DEFAULT NULL,
  `hora_entrada_recup` time DEFAULT NULL,
  `hora_salida_recup` time DEFAULT NULL,
  `nota_preop` text DEFAULT NULL,
  `estado_postop` text DEFAULT NULL,
  `comentario_final` text DEFAULT NULL,
  `descripcion_op` text DEFAULT NULL,
  `nombre_med_cir` text DEFAULT NULL,
  `medmat_necesario` text NOT NULL,
  `plan_ter` text NOT NULL,
  `guia` varchar(255) NOT NULL,
  `cirrealizada` text NOT NULL,
  `id_inegi` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_not_inquir_amb` (
  `id_not_inquir_amb` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `tipo_intervencion` varchar(50) DEFAULT NULL,
  `cama` varchar(50) DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `hora_solicitud` time DEFAULT NULL,
  `intervencion_sol` varchar(100) DEFAULT NULL,
  `diag_preop` varchar(50) DEFAULT NULL,
  `cirugia_prog` varchar(255) NOT NULL,
  `quirofano` int(15) DEFAULT NULL,
  `reserva` int(15) DEFAULT NULL,
  `local` varchar(10) DEFAULT NULL,
  `regional` varchar(10) DEFAULT NULL,
  `general` varchar(10) DEFAULT NULL,
  `hb` varchar(10) DEFAULT NULL,
  `hto` varchar(10) DEFAULT NULL,
  `peso` double(3,2) DEFAULT NULL,
  `tipo_sangre` varchar(20) DEFAULT NULL,
  `inst_necesario` varchar(255) DEFAULT NULL,
  `medmat_necesario` varchar(100) NOT NULL,
  `nom_jefe_serv` varchar(60) DEFAULT NULL,
  `fecha_progra` date DEFAULT NULL,
  `hora_progra` time DEFAULT NULL,
  `sala` varchar(50) DEFAULT NULL,
  `jefe_cirugia` varchar(50) DEFAULT NULL,
  `intervencion_quir` varchar(50) DEFAULT NULL,
  `inicio` time DEFAULT NULL,
  `termino` time DEFAULT NULL,
  `diag_postop` varchar(255) DEFAULT NULL,
  `cir_realizada` varchar(255) DEFAULT NULL,
  `trans` varchar(255) DEFAULT NULL,
  `posto` varchar(255) DEFAULT NULL,
  `perd_hema` varchar(50) DEFAULT NULL,
  `gasas` varchar(50) DEFAULT NULL,
  `compresas` varchar(50) DEFAULT NULL,
  `accident_incident` varchar(50) DEFAULT NULL,
  `anestesia_admin` varchar(50) DEFAULT NULL,
  `anestesia_dur` varchar(50) DEFAULT NULL,
  `realizada_por` varchar(60) DEFAULT NULL,
  `cirujano` varchar(60) DEFAULT NULL,
  `prim_ayudante` varchar(60) DEFAULT NULL,
  `seg_ayudante` varchar(60) DEFAULT NULL,
  `ter_ayudante` varchar(60) DEFAULT NULL,
  `anestesiologo` varchar(60) DEFAULT NULL,
  `resid_anest` varchar(60) DEFAULT NULL,
  `circulante` varchar(60) DEFAULT NULL,
  `instrumentista` varchar(60) DEFAULT NULL,
  `quir` varchar(60) DEFAULT NULL,
  `hora_llegada_quir` time DEFAULT NULL,
  `hora_salida_quir` time DEFAULT NULL,
  `hora_entrada_recup` time DEFAULT NULL,
  `hora_salida_recup` time DEFAULT NULL,
  `nota_preop` varchar(255) DEFAULT NULL,
  `estado_postop` varchar(20) DEFAULT NULL,
  `comentario_final` varchar(300) DEFAULT NULL,
  `plan_ter` varchar(1200) NOT NULL,
  `descripcion_op` varchar(300) DEFAULT NULL,
  `nombre_med_cir` varchar(60) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_not_inter` (
  `id_inter` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecha_inter` datetime NOT NULL,
  `motinter` varchar(1200) NOT NULL,
  `riefeinter` varchar(1200) NOT NULL,
  `revlinter` varchar(1200) NOT NULL,
  `probinter` varchar(1200) NOT NULL,
  `tratprocinter` varchar(1200) NOT NULL,
  `procinter` varchar(1200) NOT NULL,
  `criteinter` varchar(1200) NOT NULL,
  `planinter` varchar(1200) NOT NULL,
  `sugdiaginter` varchar(1200) NOT NULL,
  `espec` varchar(50) NOT NULL,
  `guia` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_not_neona` (
  `id_neona` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecha_neona` datetime NOT NULL,
  `tip_ev_neon` varchar(50) NOT NULL,
  `idrecien_nacido` varchar(50) NOT NULL,
  `pac_neon` varchar(500) NOT NULL,
  `subjetivo_neon` varchar(500) NOT NULL,
  `objetivo_neon` varchar(500) NOT NULL,
  `analisis_neon` varchar(500) NOT NULL,
  `plan_neon` varchar(500) NOT NULL,
  `px_neon` varchar(500) NOT NULL,
  `guia` varchar(1200) NOT NULL,
  `edosalud_neon` varchar(50) NOT NULL,
  `p_sistol` int(5) NOT NULL,
  `p_diastol` int(5) NOT NULL,
  `fcard` int(5) NOT NULL,
  `fresp` int(5) NOT NULL,
  `temper` double(4,1) NOT NULL,
  `satoxi` int(5) NOT NULL,
  `peso` double(5,1) NOT NULL,
  `talla` double(5,1) NOT NULL,
  `apgar` varchar(50) NOT NULL,
  `silver` varchar(50) NOT NULL,
  `an` varchar(50) NOT NULL,
  `fecnacimiento` date NOT NULL,
  `horanac` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_not_nutricion` (
  `id_not_nutri` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_not_nutri` datetime NOT NULL,
  `imc` varchar(50) NOT NULL,
  `ppeso` varchar(50) NOT NULL,
  `dis` varchar(50) NOT NULL,
  `grave` varchar(50) NOT NULL,
  `edopun` varchar(50) NOT NULL,
  `edomas` varchar(50) NOT NULL,
  `sepun` varchar(50) NOT NULL,
  `ptot` varchar(50) NOT NULL,
  `sintomas_gas` mediumtext NOT NULL,
  `dias_ayuno` mediumtext NOT NULL,
  `cambio_peso` mediumtext NOT NULL,
  `funcionalidad` mediumtext NOT NULL,
  `historia_d` mediumtext NOT NULL,
  `malestares` mediumtext NOT NULL,
  `antropo` mediumtext NOT NULL,
  `composicion` mediumtext NOT NULL,
  `p_sistolica` int(5) NOT NULL,
  `p_diastolica` int(5) NOT NULL,
  `f_card` int(5) NOT NULL,
  `f_resp` int(5) NOT NULL,
  `temp` double(4,1) NOT NULL,
  `sat_oxigeno` int(5) NOT NULL,
  `peso` double(5,1) NOT NULL,
  `talla` double(4,2) NOT NULL,
  `hidrico` mediumtext NOT NULL,
  `ingeg` mediumtext NOT NULL,
  `estudioslab` mediumtext NOT NULL,
  `rnutricional` varchar(20) NOT NULL,
  `evanutri` mediumtext NOT NULL,
  `diagnutri` mediumtext NOT NULL,
  `limitantes` mediumtext NOT NULL,
  `requerimientos` mediumtext NOT NULL,
  `conque` mediumtext NOT NULL,
  `pordonde` mediumtext NOT NULL,
  `cuanto` mediumtext NOT NULL,
  `cuando` mediumtext NOT NULL,
  `quemonitoreo` mediumtext NOT NULL,
  `como` mediumtext NOT NULL,
  `minter` varchar(100) NOT NULL,
  `egrenut` int(11) NOT NULL,
  `balineg` int(11) NOT NULL,
  `guia` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_not_postop` (
  `id_not_postp` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `diag_preop` varchar(255) DEFAULT NULL,
  `diag_postop` varchar(255) DEFAULT NULL,
  `cir_progra` varchar(255) DEFAULT NULL,
  `cir_real` varchar(255) DEFAULT NULL,
  `cirujano` varchar(255) DEFAULT NULL,
  `ayud1` varchar(255) DEFAULT NULL,
  `ayud2` varchar(255) DEFAULT NULL,
  `ayud3` varchar(255) DEFAULT NULL,
  `anest` varchar(255) DEFAULT NULL,
  `inst` varchar(255) DEFAULT NULL,
  `circu` varchar(255) DEFAULT NULL,
  `sang` varchar(255) DEFAULT NULL,
  `complic` varchar(255) DEFAULT NULL,
  `in_ac` varchar(255) DEFAULT NULL,
  `cuent_tex` varchar(255) DEFAULT NULL,
  `biops` varchar(255) DEFAULT NULL,
  `envio` varchar(255) DEFAULT NULL,
  `hallazgos` varchar(255) DEFAULT NULL,
  `estado_post` varchar(255) DEFAULT NULL,
  `exp_fis` varchar(255) DEFAULT NULL,
  `ten_sist` varchar(50) DEFAULT NULL,
  `ten_diast` varchar(20) DEFAULT NULL,
  `frec` varchar(255) DEFAULT NULL,
  `frecresp` varchar(255) DEFAULT NULL,
  `tempera` varchar(255) DEFAULT NULL,
  `lab` varchar(255) DEFAULT NULL,
  `tec` varchar(255) DEFAULT NULL,
  `plan_tera` varchar(255) DEFAULT NULL,
  `pron` varchar(255) DEFAULT NULL,
  `resum_clin` varchar(255) DEFAULT NULL,
  `fecha_post` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_not_preop` (
  `id_not_preop` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `tipo_cirugia_preop` varchar(50) NOT NULL,
  `cama_preop` varchar(50) NOT NULL,
  `ta_sist` int(10) NOT NULL,
  `ta_diast` int(10) NOT NULL,
  `frec_card` int(10) NOT NULL,
  `frec_resp` int(10) NOT NULL,
  `sat_oxi` int(10) NOT NULL,
  `preop_temp` int(10) NOT NULL,
  `preop_peso` double(3,2) NOT NULL,
  `preop_talla` double(3,2) NOT NULL,
  `cabeza` varchar(255) DEFAULT NULL,
  `cuello` varchar(255) DEFAULT NULL,
  `torax` varchar(255) DEFAULT NULL,
  `abdomen` varchar(255) DEFAULT NULL,
  `extrem` varchar(255) DEFAULT NULL,
  `colum_vert` varchar(255) DEFAULT NULL,
  `observ` varchar(255) NOT NULL,
  `diag_preop` varchar(255) NOT NULL,
  `fecha_cir` datetime NOT NULL,
  `hora_cir` time NOT NULL,
  `tipo_inter_plan` varchar(255) NOT NULL,
  `beneficios` varchar(255) DEFAULT NULL,
  `riesgos` varchar(255) NOT NULL,
  `cuidados` varchar(255) NOT NULL,
  `pronostico` varchar(255) NOT NULL,
  `anestesia_sug` varchar(255) NOT NULL,
  `nom_medi_cir` varchar(60) NOT NULL,
  `tiempo_estimado` varchar(60) NOT NULL,
  `sangrado_esp` varchar(60) NOT NULL,
  `resumen_clin` varchar(255) NOT NULL,
  `result_lab_gab` varchar(255) NOT NULL,
  `fecha_preop` datetime NOT NULL,
  `hb` varchar(50) NOT NULL,
  `ht` varchar(50) NOT NULL,
  `rh` varchar(50) NOT NULL,
  `d_postoperatorio` varchar(255) NOT NULL,
  `res_pro` varchar(255) NOT NULL,
  `material` varchar(255) NOT NULL,
  `oper_real` varchar(255) NOT NULL,
  `incidentes` varchar(255) NOT NULL,
  `est_transo` varchar(255) NOT NULL,
  `complicaciones` varchar(255) NOT NULL,
  `pieza_quir` varchar(100) NOT NULL,
  `primer_a` varchar(100) NOT NULL,
  `segundo_a` varchar(100) NOT NULL,
  `anestesiologo` varchar(100) NOT NULL,
  `guia` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_not_preop_amb` (
  `id_not_preop_amb` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `tipo_cirugia_preop` varchar(50) NOT NULL,
  `cama_preop` varchar(50) NOT NULL,
  `ta_sist` int(10) NOT NULL,
  `ta_diast` int(10) NOT NULL,
  `frec_card` int(10) NOT NULL,
  `frec_resp` int(10) NOT NULL,
  `sat_oxi` int(10) NOT NULL,
  `preop_temp` int(10) NOT NULL,
  `preop_peso` double(3,2) NOT NULL,
  `preop_talla` double(3,2) NOT NULL,
  `cabeza` varchar(255) DEFAULT NULL,
  `cuello` varchar(255) DEFAULT NULL,
  `torax` varchar(255) DEFAULT NULL,
  `abdomen` varchar(255) DEFAULT NULL,
  `extrem` varchar(255) DEFAULT NULL,
  `colum_vert` varchar(255) DEFAULT NULL,
  `observ` varchar(255) NOT NULL,
  `diag_preop` varchar(255) NOT NULL,
  `fecha_cir` date NOT NULL,
  `hora_cir` time NOT NULL,
  `tipo_inter_plan` varchar(255) NOT NULL,
  `beneficios` varchar(255) DEFAULT NULL,
  `riesgos` varchar(255) NOT NULL,
  `cuidados` varchar(255) NOT NULL,
  `pronostico` varchar(255) NOT NULL,
  `anestesia_sug` varchar(255) NOT NULL,
  `nom_medi_cir` varchar(60) NOT NULL,
  `tiempo_estimado` varchar(60) NOT NULL,
  `sangrado_esp` varchar(60) NOT NULL,
  `resumen_clin` varchar(255) NOT NULL,
  `result_lab_gab` varchar(255) NOT NULL,
  `fecha_preop` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_nurgen` (
  `id_nu` int(10) NOT NULL,
  `fecha_nu` datetime NOT NULL DEFAULT current_timestamp(),
  `id_atencion` int(10) NOT NULL,
  `nu_motivo` varchar(1200) NOT NULL,
  `nu_edom` varchar(1200) NOT NULL,
  `p_sistolica` int(5) NOT NULL,
  `p_diastolica` int(5) NOT NULL,
  `f_card` int(5) NOT NULL,
  `f_resp` int(5) NOT NULL,
  `temp` int(5) NOT NULL,
  `sat_oxigeno` int(5) NOT NULL,
  `peso` double(5,2) NOT NULL,
  `talla` int(5) NOT NULL,
  `nu_int` varchar(1200) NOT NULL,
  `nu_explora` varchar(1200) NOT NULL,
  `nu_lab` varchar(1200) NOT NULL,
  `nu_gabi` varchar(1200) NOT NULL,
  `nu_res_o` varchar(1200) NOT NULL,
  `id_cie_10` varchar(50) NOT NULL,
  `nu_indica` varchar(1200) NOT NULL,
  `nu_pro` varchar(1200) NOT NULL,
  `destino` varchar(50) NOT NULL,
  `id_usua` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_ob` (
  `id_ob` int(11) NOT NULL,
  `fecha_ob` datetime NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `tip_evo` varchar(1200) NOT NULL,
  `problemao` varchar(1200) NOT NULL,
  `subjetivob` varchar(1200) NOT NULL,
  `objetivob` varchar(1200) NOT NULL,
  `analisiso` varchar(1200) NOT NULL,
  `trat_noturgen` varchar(1200) NOT NULL,
  `plano` varchar(1200) NOT NULL,
  `guia` varchar(1200) NOT NULL,
  `pxo` varchar(1200) NOT NULL,
  `dest_cu_ob` varchar(50) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `des_diag` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_ordenes_med` (
  `id_ord_med` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecha_ord` date NOT NULL,
  `hora_ord` time NOT NULL,
  `dieta` varchar(1200) NOT NULL,
  `cuid_gen` varchar(1200) NOT NULL,
  `signos` varchar(50) NOT NULL,
  `monitoreo` varchar(50) NOT NULL,
  `diuresis` varchar(50) NOT NULL,
  `dex` varchar(50) NOT NULL,
  `semif` varchar(50) NOT NULL,
  `vigilar` varchar(50) NOT NULL,
  `oxigeno` varchar(2) NOT NULL,
  `nebulizacion` varchar(2) NOT NULL,
  `bar` varchar(2) NOT NULL,
  `baño` varchar(2) NOT NULL,
  `foley` varchar(2) NOT NULL,
  `ej` varchar(2) NOT NULL,
  `datsan` varchar(2) NOT NULL,
  `detsignos` varchar(255) NOT NULL,
  `detmonitoreo` varchar(255) NOT NULL,
  `detdiuresis` varchar(255) NOT NULL,
  `detdex` varchar(255) NOT NULL,
  `detsemif` varchar(255) NOT NULL,
  `detvigilar` varchar(255) NOT NULL,
  `detoxigeno` varchar(255) NOT NULL,
  `detnebu` varchar(255) NOT NULL,
  `detbar` varchar(255) NOT NULL,
  `detbaño` varchar(255) NOT NULL,
  `detfoley` varchar(255) NOT NULL,
  `detej` varchar(255) NOT NULL,
  `detsan` varchar(255) NOT NULL,
  `med_med` varchar(1200) NOT NULL,
  `soluciones` varchar(1200) NOT NULL DEFAULT 'NINGUNO',
  `perfillab` varchar(1200) NOT NULL,
  `sol_estudios` varchar(1200) NOT NULL DEFAULT 'NINGUNO',
  `solicitud_sang` varchar(500) NOT NULL DEFAULT 'NINGUNO',
  `det_sang` varchar(1200) NOT NULL,
  `observ_be` varchar(1000) NOT NULL,
  `visto` varchar(2) NOT NULL DEFAULT 'NO',
  `medico` varchar(100) NOT NULL,
  `enfermera_tes` varchar(100) NOT NULL,
  `tipo` varchar(10) NOT NULL,
  `det_dieta` varchar(1200) NOT NULL,
  `detalle_lab` varchar(1200) NOT NULL,
  `cur` varchar(2) NOT NULL,
  `curt` varchar(255) NOT NULL,
  `conl` varchar(2) NOT NULL,
  `conlt` varchar(255) NOT NULL,
  `gca` varchar(2) NOT NULL,
  `gcat` varchar(255) NOT NULL,
  `son` varchar(2) NOT NULL,
  `sont` varchar(255) NOT NULL,
  `sol_pato` varchar(1200) NOT NULL,
  `det_pato` varchar(1200) NOT NULL,
  `det_imagen` varchar(1200) NOT NULL,
  `dialisis` text NOT NULL,
  `fisio` text NOT NULL,
  `reha` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_peri_anest` (
  `id_peranest` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `diagpre` varchar(50) NOT NULL,
  `area` varchar(50) NOT NULL,
  `urg` varchar(50) NOT NULL,
  `inter` varchar(50) NOT NULL,
  `proc_prog` varchar(50) NOT NULL,
  `med_proc` varchar(50) NOT NULL,
  `anest` varchar(50) NOT NULL,
  `inmun` text NOT NULL DEFAULT ('NO'),
  `tab` text NOT NULL DEFAULT ('NO'),
  `alc` text NOT NULL DEFAULT ('NO'),
  `trans` text NOT NULL DEFAULT ('NO'),
  `alerg` text NOT NULL DEFAULT ('NO'),
  `toxi` text NOT NULL DEFAULT ('NO'),
  `gastro` text NOT NULL DEFAULT ('NO'),
  `neuro` text NOT NULL DEFAULT ('NO'),
  `neumo` text NOT NULL DEFAULT ('NO'),
  `ren` text NOT NULL DEFAULT ('NO'),
  `card` text NOT NULL DEFAULT ('NO'),
  `tend` text NOT NULL DEFAULT ('NO'),
  `reu` text NOT NULL DEFAULT ('NO'),
  `neo` text NOT NULL DEFAULT ('NO'),
  `herma` text NOT NULL DEFAULT ('NO'),
  `trau` text NOT NULL DEFAULT ('NO'),
  `psi` text NOT NULL DEFAULT ('NO'),
  `quir` text NOT NULL DEFAULT ('NO'),
  `aneste` text NOT NULL DEFAULT ('NO'),
  `gin` text NOT NULL DEFAULT ('NO'),
  `ped` text NOT NULL DEFAULT ('NO'),
  `valant` text NOT NULL,
  `cons` text NOT NULL DEFAULT ('NO'),
  `pad_act` varchar(255) NOT NULL,
  `med_act` varchar(255) NOT NULL,
  `ayuno` varchar(255) NOT NULL,
  `otro` text NOT NULL DEFAULT ('NO'),
  `esp` varchar(255) NOT NULL,
  `ta_sisto` int(10) NOT NULL DEFAULT 0,
  `ta_diasto` int(10) NOT NULL DEFAULT 0,
  `fc` int(10) NOT NULL DEFAULT 0,
  `fr` int(10) NOT NULL DEFAULT 0,
  `tempe` int(10) NOT NULL DEFAULT 0,
  `pes` varchar(50) NOT NULL,
  `tall` varchar(50) NOT NULL,
  `imc` varchar(50) NOT NULL,
  `malla` text NOT NULL DEFAULT ('NO'),
  `patil` text NOT NULL DEFAULT ('NO'),
  `bell` text NOT NULL DEFAULT ('NO'),
  `dist` text NOT NULL DEFAULT ('NO'),
  `buco` text NOT NULL DEFAULT ('NO'),
  `obserb` varchar(255) NOT NULL DEFAULT 'NO',
  `fecha` date NOT NULL,
  `hb` varchar(10) NOT NULL,
  `hto` varchar(10) NOT NULL,
  `gb` varchar(10) NOT NULL,
  `gr` varchar(10) NOT NULL,
  `plaq` varchar(50) NOT NULL,
  `tp` varchar(50) NOT NULL,
  `tpt` varchar(50) NOT NULL,
  `inr` varchar(50) NOT NULL,
  `gluc` varchar(50) NOT NULL,
  `cr` varchar(50) NOT NULL,
  `bun` varchar(50) NOT NULL,
  `urea` varchar(50) NOT NULL,
  `es` varchar(50) NOT NULL,
  `otros` varchar(50) NOT NULL,
  `gab` varchar(255) NOT NULL,
  `valcard` varchar(50) NOT NULL,
  `condfis` varchar(50) NOT NULL,
  `tipanest` varchar(50) NOT NULL,
  `indpre` varchar(255) NOT NULL,
  `obs` varchar(255) NOT NULL,
  `nomanest` varchar(50) NOT NULL,
  `fecha_nota` datetime NOT NULL,
  `hepatico` text NOT NULL,
  `aerea` text NOT NULL,
  `tromboe` text NOT NULL,
  `quirur` text NOT NULL,
  `nauv` text NOT NULL,
  `otr` text NOT NULL,
  `ingresos` text NOT NULL,
  `ingresosc` text NOT NULL,
  `egresos` text NOT NULL,
  `egresosc` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_peri_anest_amb` (
  `id_peranest_amb` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `diagpre` varchar(50) NOT NULL,
  `area` varchar(50) NOT NULL,
  `urg` varchar(50) NOT NULL,
  `inter` varchar(50) NOT NULL,
  `proc_prog` varchar(50) NOT NULL,
  `med_proc` varchar(50) NOT NULL,
  `anest` varchar(50) NOT NULL,
  `inmun` varchar(2) NOT NULL DEFAULT 'NO',
  `tab` varchar(2) NOT NULL DEFAULT 'NO',
  `alc` varchar(2) NOT NULL DEFAULT 'NO',
  `trans` varchar(2) NOT NULL DEFAULT 'NO',
  `alerg` varchar(2) NOT NULL DEFAULT 'NO',
  `toxi` varchar(2) NOT NULL DEFAULT 'NO',
  `gastro` varchar(2) NOT NULL DEFAULT 'NO',
  `neuro` varchar(2) NOT NULL DEFAULT 'NO',
  `neumo` varchar(2) NOT NULL DEFAULT 'NO',
  `ren` varchar(2) NOT NULL DEFAULT 'NO',
  `card` varchar(2) NOT NULL DEFAULT 'NO',
  `tend` varchar(2) NOT NULL DEFAULT 'NO',
  `reu` varchar(2) NOT NULL DEFAULT 'NO',
  `neo` varchar(2) NOT NULL DEFAULT 'NO',
  `herma` varchar(2) NOT NULL DEFAULT 'NO',
  `trau` varchar(2) NOT NULL DEFAULT 'NO',
  `psi` varchar(2) NOT NULL DEFAULT 'NO',
  `quir` varchar(2) NOT NULL DEFAULT 'NO',
  `aneste` varchar(2) NOT NULL DEFAULT 'NO',
  `gin` varchar(2) NOT NULL DEFAULT 'NO',
  `ped` varchar(2) NOT NULL DEFAULT 'NO',
  `valant` varchar(255) NOT NULL,
  `cons` varchar(2) NOT NULL DEFAULT 'NO',
  `pad_act` varchar(255) NOT NULL,
  `med_act` varchar(255) NOT NULL,
  `ayuno` varchar(255) NOT NULL,
  `otro` varchar(2) NOT NULL DEFAULT 'NO',
  `esp` varchar(255) NOT NULL,
  `ta_sisto` int(10) NOT NULL DEFAULT 0,
  `ta_diasto` int(10) NOT NULL DEFAULT 0,
  `fc` int(10) NOT NULL DEFAULT 0,
  `fr` int(10) NOT NULL DEFAULT 0,
  `tempe` int(10) NOT NULL DEFAULT 0,
  `pes` varchar(50) NOT NULL,
  `tall` varchar(50) NOT NULL,
  `imc` varchar(50) NOT NULL,
  `malla` varchar(2) NOT NULL DEFAULT 'NO',
  `patil` varchar(2) NOT NULL DEFAULT 'NO',
  `bell` varchar(2) NOT NULL DEFAULT 'NO',
  `dist` varchar(2) NOT NULL DEFAULT 'NO',
  `buco` varchar(2) NOT NULL DEFAULT 'NO',
  `obserb` varchar(255) NOT NULL DEFAULT 'NO',
  `fecha` date NOT NULL,
  `hb` varchar(10) NOT NULL,
  `hto` varchar(10) NOT NULL,
  `gb` varchar(10) NOT NULL,
  `gr` varchar(10) NOT NULL,
  `plaq` varchar(50) NOT NULL,
  `tp` varchar(50) NOT NULL,
  `tpt` varchar(50) NOT NULL,
  `inr` varchar(50) NOT NULL,
  `gluc` varchar(50) NOT NULL,
  `cr` varchar(50) NOT NULL,
  `bun` varchar(50) NOT NULL,
  `urea` varchar(50) NOT NULL,
  `es` varchar(50) NOT NULL,
  `otros` varchar(50) NOT NULL,
  `gab` varchar(255) NOT NULL,
  `valcard` varchar(50) NOT NULL,
  `condfis` varchar(50) NOT NULL,
  `tipanest` varchar(50) NOT NULL,
  `indpre` varchar(255) NOT NULL,
  `obs` varchar(255) NOT NULL,
  `nomanest` varchar(50) NOT NULL,
  `fecha_nota` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_post_anest` (
  `id_post_anest` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `tecan_pos` varchar(50) DEFAULT '',
  `tiem_pos` varchar(50) DEFAULT '',
  `an_pos` varchar(50) DEFAULT '',
  `ad_pos` varchar(50) DEFAULT '',
  `con_pos` varchar(50) DEFAULT '',
  `bal_pos` varchar(50) DEFAULT '',
  `sist_pos` int(10) NOT NULL DEFAULT 0,
  `dias_pos` int(10) NOT NULL DEFAULT 0,
  `fc_pos` int(10) NOT NULL DEFAULT 0,
  `fr_pos` int(10) NOT NULL DEFAULT 0,
  `temp_pos` int(10) NOT NULL DEFAULT 0,
  `pul_pos` int(10) NOT NULL DEFAULT 0,
  `so_pos` int(10) NOT NULL DEFAULT 0,
  `ae_pos` varchar(50) DEFAULT NULL,
  `san_pos` varchar(50) DEFAULT NULL,
  `ven_pos` varchar(50) DEFAULT NULL,
  `dre_pos` varchar(50) DEFAULT NULL,
  `tras_pos` varchar(50) DEFAULT NULL,
  `ob_pos` varchar(50) DEFAULT NULL,
  `plan_pos` varchar(50) DEFAULT NULL,
  `fecha_pos` date NOT NULL,
  `hora_pos` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_post_anest_amb` (
  `id_post_anest_amb` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `tecan_pos` varchar(50) DEFAULT '',
  `tiem_pos` varchar(50) DEFAULT '',
  `an_pos` varchar(50) DEFAULT '',
  `ad_pos` varchar(50) DEFAULT '',
  `con_pos` varchar(50) DEFAULT '',
  `bal_pos` varchar(50) DEFAULT '',
  `sist_pos` int(10) NOT NULL DEFAULT 0,
  `dias_pos` int(10) NOT NULL DEFAULT 0,
  `fc_pos` int(10) NOT NULL DEFAULT 0,
  `fr_pos` int(10) NOT NULL DEFAULT 0,
  `temp_pos` int(10) NOT NULL DEFAULT 0,
  `pul_pos` int(10) NOT NULL DEFAULT 0,
  `so_pos` int(10) NOT NULL DEFAULT 0,
  `ae_pos` varchar(50) DEFAULT NULL,
  `san_pos` varchar(50) DEFAULT NULL,
  `ven_pos` varchar(50) DEFAULT NULL,
  `dre_pos` varchar(50) DEFAULT NULL,
  `tras_pos` varchar(50) DEFAULT NULL,
  `ob_pos` varchar(50) DEFAULT NULL,
  `plan_pos` varchar(50) DEFAULT NULL,
  `fecha_pos` date NOT NULL,
  `hora_pos` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_quir_grafico` (
  `id` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `hora` varchar(6) NOT NULL,
  `sistg` int(5) NOT NULL,
  `diastg` int(5) NOT NULL,
  `fcardg` int(5) NOT NULL,
  `satg` int(5) NOT NULL,
  `fecha_g` datetime NOT NULL,
  `cuenta` int(11) NOT NULL,
  `fechare` date NOT NULL,
  `glic` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_seg_evol` (
  `id_seg_evol` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecha2` date NOT NULL,
  `hora2` time NOT NULL,
  `ansed` varchar(2) NOT NULL,
  `diaproc` varchar(2) NOT NULL,
  `sist` varchar(10) NOT NULL,
  `diast` varchar(10) NOT NULL,
  `freccard` varchar(10) NOT NULL,
  `frecresp` varchar(10) NOT NULL,
  `temp` varchar(10) NOT NULL,
  `spo2` varchar(10) NOT NULL,
  `med_pre` varchar(50) NOT NULL,
  `dosis` varchar(10) NOT NULL,
  `via` varchar(10) NOT NULL,
  `fechamedi` date NOT NULL,
  `horamedi` time NOT NULL,
  `efect` varchar(50) NOT NULL,
  `med_pre2` varchar(10) NOT NULL,
  `dosis2` varchar(10) NOT NULL,
  `via2` varchar(10) NOT NULL,
  `fechamedi2` date DEFAULT NULL,
  `horamedi2` time DEFAULT NULL,
  `efect2` varchar(50) NOT NULL,
  `hora_ver` time NOT NULL,
  `apan` varchar(2) NOT NULL,
  `vent` varchar(2) NOT NULL,
  `fuen` varchar(2) NOT NULL,
  `ecg` varchar(2) NOT NULL,
  `circ` varchar(2) NOT NULL,
  `para` varchar(2) NOT NULL,
  `fuent` varchar(2) NOT NULL,
  `pani` varchar(2) NOT NULL,
  `fugas` varchar(2) NOT NULL,
  `flujo` varchar(2) NOT NULL,
  `spo` varchar(2) NOT NULL,
  `cal` varchar(2) NOT NULL,
  `vapo` varchar(2) NOT NULL,
  `co2` varchar(2) NOT NULL,
  `ana` varchar(2) NOT NULL,
  `indice` varchar(2) NOT NULL,
  `bomba` varchar(2) NOT NULL,
  `moni` varchar(2) NOT NULL,
  `obser` varchar(255) NOT NULL,
  `noanest` varchar(60) NOT NULL,
  `fecha_nota` datetime NOT NULL,
  `goldman` varchar(100) NOT NULL,
  `asa` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_seg_evol_amb` (
  `id_seg_evol_amb` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecha2` date NOT NULL,
  `hora2` time NOT NULL,
  `ansed` varchar(2) NOT NULL,
  `diaproc` varchar(2) NOT NULL,
  `sist` varchar(10) NOT NULL,
  `diast` varchar(10) NOT NULL,
  `freccard` varchar(10) NOT NULL,
  `frecresp` varchar(10) NOT NULL,
  `temp` varchar(10) NOT NULL,
  `spo2` varchar(10) NOT NULL,
  `med_pre` varchar(50) NOT NULL,
  `dosis` varchar(10) NOT NULL,
  `via` varchar(10) NOT NULL,
  `fechamedi` date NOT NULL,
  `horamedi` time NOT NULL,
  `efect` varchar(50) NOT NULL,
  `med_pre2` varchar(10) NOT NULL,
  `dosis2` varchar(10) NOT NULL,
  `via2` varchar(10) NOT NULL,
  `fechamedi2` date DEFAULT NULL,
  `horamedi2` time DEFAULT NULL,
  `efect2` varchar(50) NOT NULL,
  `hora_ver` time NOT NULL,
  `apan` varchar(2) NOT NULL,
  `vent` varchar(2) NOT NULL,
  `fuen` varchar(2) NOT NULL,
  `ecg` varchar(2) NOT NULL,
  `circ` varchar(2) NOT NULL,
  `para` varchar(2) NOT NULL,
  `fuent` varchar(2) NOT NULL,
  `pani` varchar(2) NOT NULL,
  `fugas` varchar(2) NOT NULL,
  `flujo` varchar(2) NOT NULL,
  `spo` varchar(2) NOT NULL,
  `cal` varchar(2) NOT NULL,
  `vapo` varchar(2) NOT NULL,
  `co2` varchar(2) NOT NULL,
  `ana` varchar(2) NOT NULL,
  `indice` varchar(2) NOT NULL,
  `bomba` varchar(2) NOT NULL,
  `moni` varchar(2) NOT NULL,
  `obser` varchar(255) NOT NULL,
  `noanest` varchar(60) NOT NULL,
  `fecha_nota` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_trans_anest` (
  `id_trans_anest` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `anest` varchar(70) NOT NULL,
  `diagposto` varchar(70) NOT NULL,
  `opreal` varchar(70) NOT NULL,
  `anestreal` varchar(70) NOT NULL,
  `poscui` varchar(70) NOT NULL,
  `ind` varchar(70) NOT NULL,
  `hora` time NOT NULL,
  `agdo` varchar(70) NOT NULL,
  `tin` varchar(70) NOT NULL,
  `masc` varchar(70) NOT NULL,
  `can` varchar(70) NOT NULL,
  `otro` varchar(70) NOT NULL,
  `larin` varchar(70) NOT NULL,
  `venti` varchar(70) NOT NULL,
  `cir` varchar(70) NOT NULL,
  `esasme` varchar(70) NOT NULL,
  `mec` varchar(70) NOT NULL,
  `modo` varchar(70) NOT NULL,
  `fl` varchar(70) NOT NULL,
  `vcor` varchar(70) NOT NULL,
  `fr` varchar(70) NOT NULL,
  `rel` varchar(70) NOT NULL,
  `peep` varchar(70) NOT NULL,
  `com` varchar(70) NOT NULL,
  `mant` varchar(70) NOT NULL,
  `relaj` varchar(70) NOT NULL,
  `agent` varchar(70) NOT NULL,
  `dosis` varchar(70) NOT NULL,
  `ultdosis` varchar(70) NOT NULL,
  `ant` varchar(70) NOT NULL,
  `agdos` varchar(70) NOT NULL,
  `monit` varchar(70) NOT NULL,
  `comen` varchar(70) NOT NULL,
  `bloq` varchar(70) NOT NULL,
  `agdosi` varchar(70) NOT NULL,
  `tec` varchar(70) NOT NULL,
  `cate` varchar(70) NOT NULL,
  `posi` varchar(70) NOT NULL,
  `lat` varchar(70) NOT NULL,
  `asep` varchar(70) NOT NULL,
  `dif` varchar(70) NOT NULL,
  `aguja` varchar(70) NOT NULL,
  `bsim` varchar(70) NOT NULL,
  `bmotor` varchar(70) NOT NULL,
  `bsen` varchar(70) NOT NULL,
  `coment` varchar(70) NOT NULL,
  `caso` varchar(70) NOT NULL,
  `emer` varchar(70) NOT NULL,
  `fecha` datetime NOT NULL,
  `fecha_reporte` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_trans_anest_amb` (
  `id_trans_anest_amb` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `anest` varchar(70) NOT NULL,
  `diagposto` varchar(70) NOT NULL,
  `opreal` varchar(70) NOT NULL,
  `anestreal` varchar(70) NOT NULL,
  `poscui` varchar(70) NOT NULL,
  `ind` varchar(70) NOT NULL,
  `hora` time NOT NULL,
  `agdo` varchar(70) NOT NULL,
  `tin` varchar(70) NOT NULL,
  `masc` varchar(70) NOT NULL,
  `can` varchar(70) NOT NULL,
  `otro` varchar(70) NOT NULL,
  `larin` varchar(70) NOT NULL,
  `venti` varchar(70) NOT NULL,
  `cir` varchar(70) NOT NULL,
  `esasme` varchar(70) NOT NULL,
  `mec` varchar(70) NOT NULL,
  `modo` varchar(70) NOT NULL,
  `fl` varchar(70) NOT NULL,
  `vcor` varchar(70) NOT NULL,
  `fr` varchar(70) NOT NULL,
  `rel` varchar(70) NOT NULL,
  `peep` varchar(70) NOT NULL,
  `com` varchar(70) NOT NULL,
  `mant` varchar(70) NOT NULL,
  `relaj` varchar(70) NOT NULL,
  `agent` varchar(70) NOT NULL,
  `dosis` varchar(70) NOT NULL,
  `ultdosis` varchar(70) NOT NULL,
  `ant` varchar(70) NOT NULL,
  `agdos` varchar(70) NOT NULL,
  `monit` varchar(70) NOT NULL,
  `comen` varchar(70) NOT NULL,
  `bloq` varchar(70) NOT NULL,
  `agdosi` varchar(70) NOT NULL,
  `tec` varchar(70) NOT NULL,
  `cate` varchar(70) NOT NULL,
  `posi` varchar(70) NOT NULL,
  `lat` varchar(70) NOT NULL,
  `asep` varchar(70) NOT NULL,
  `dif` varchar(70) NOT NULL,
  `aguja` varchar(70) NOT NULL,
  `bsim` varchar(70) NOT NULL,
  `bmotor` varchar(70) NOT NULL,
  `bsen` varchar(70) NOT NULL,
  `coment` varchar(70) NOT NULL,
  `caso` varchar(70) NOT NULL,
  `emer` varchar(70) NOT NULL,
  `fecha` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_trans_grafico` (
  `id_trans_graf` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `hora` varchar(2) NOT NULL,
  `ina` time NOT NULL,
  `ino` time NOT NULL,
  `top` time NOT NULL,
  `ta` time NOT NULL,
  `tanest` varchar(100) NOT NULL DEFAULT 'NO',
  `regional` varchar(10) NOT NULL DEFAULT 'NO',
  `general` varchar(10) NOT NULL DEFAULT 'NO',
  `tiva` varchar(10) NOT NULL DEFAULT 'NO',
  `sistg` int(5) NOT NULL,
  `diastg` int(5) NOT NULL,
  `fcardg` int(5) NOT NULL,
  `frespg` int(5) NOT NULL,
  `satg` int(5) NOT NULL,
  `tempg` double(4,1) NOT NULL,
  `fecha_g` datetime NOT NULL,
  `a` text NOT NULL,
  `b` varchar(100) NOT NULL,
  `c` varchar(100) NOT NULL,
  `d` varchar(100) NOT NULL,
  `e` varchar(100) NOT NULL,
  `f` varchar(100) NOT NULL,
  `g` varchar(100) NOT NULL,
  `h` varchar(100) NOT NULL,
  `i` varchar(100) NOT NULL,
  `j` varchar(100) NOT NULL,
  `k` varchar(100) NOT NULL,
  `l` varchar(100) NOT NULL,
  `m` varchar(100) NOT NULL,
  `n` varchar(100) NOT NULL,
  `o` varchar(100) NOT NULL,
  `p` varchar(100) NOT NULL,
  `q` varchar(100) NOT NULL,
  `r` varchar(100) NOT NULL,
  `s` varchar(100) NOT NULL,
  `t` varchar(100) NOT NULL,
  `cuenta` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_trans_sangre` (
  `id_sangre` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecht` date NOT NULL,
  `numt` int(10) NOT NULL,
  `cont` varchar(50) NOT NULL,
  `hor_in` time NOT NULL,
  `t` varchar(10) NOT NULL,
  `td` varchar(10) NOT NULL,
  `tde` varchar(10) NOT NULL,
  `a` varchar(10) NOT NULL,
  `ad` varchar(10) NOT NULL,
  `ade` varchar(10) NOT NULL,
  `fc` varchar(10) NOT NULL,
  `fcd` varchar(10) NOT NULL,
  `fcde` varchar(10) NOT NULL,
  `temp_t` varchar(10) NOT NULL,
  `temp_td` varchar(10) NOT NULL,
  `temp_tde` varchar(10) NOT NULL,
  `hor_t` time NOT NULL,
  `vol` varchar(10) NOT NULL,
  `nom` varchar(10) NOT NULL,
  `estgen` text NOT NULL,
  `fecha_act` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_trasfucion` (
  `id_tras` int(10) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL DEFAULT 0,
  `fec_tras` date NOT NULL,
  `num_tras` int(20) NOT NULL DEFAULT 0,
  `cont_tras` varchar(50) NOT NULL DEFAULT '0',
  `fol_tras` varchar(50) NOT NULL DEFAULT '0',
  `glob_tras` varchar(50) NOT NULL DEFAULT '0',
  `pla_tras` varchar(50) NOT NULL DEFAULT '0',
  `crio_tras` varchar(50) NOT NULL DEFAULT '0',
  `hb_tras` double(4,1) NOT NULL DEFAULT 0.0,
  `hto_tras` double(4,1) NOT NULL DEFAULT 0.0,
  `san_tras` varchar(10) NOT NULL DEFAULT '0',
  `sisto_pre` int(10) NOT NULL,
  `diasto_pre` int(10) NOT NULL,
  `fc_pre` int(10) NOT NULL,
  `temp_pre` double(4,1) NOT NULL,
  `inicio_tras` time NOT NULL DEFAULT '00:00:00',
  `med_tras` varchar(70) NOT NULL DEFAULT '0',
  `medi_tras` varchar(70) NOT NULL DEFAULT '0',
  `ev_tras` varchar(1200) NOT NULL DEFAULT '0',
  `com_tras` varchar(1200) NOT NULL DEFAULT '0',
  `vol_tras` varchar(70) NOT NULL DEFAULT '0',
  `fin_tras` time NOT NULL DEFAULT '00:00:00',
  `com_traspost` varchar(1200) NOT NULL,
  `ev_traspost` varchar(1200) NOT NULL,
  `edo_tras` varchar(1200) NOT NULL DEFAULT '0',
  `ob_tras` varchar(255) NOT NULL DEFAULT '0',
  `sisto_tras` int(10) NOT NULL DEFAULT 0,
  `diasto_tras` int(10) NOT NULL DEFAULT 0,
  `fc_tras` int(10) NOT NULL DEFAULT 0,
  `temp_tras` double(4,1) NOT NULL DEFAULT 0.0,
  `p_sistol` int(10) NOT NULL DEFAULT 0,
  `p_diastol` int(10) NOT NULL DEFAULT 0,
  `fcard` int(10) NOT NULL DEFAULT 0,
  `temper` double(4,1) NOT NULL DEFAULT 0.0,
  `fecha_act` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_traslado` (
  `id_traslado` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `horenv` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `horec` datetime NOT NULL DEFAULT current_timestamp(),
  `env` text DEFAULT (''),
  `rec` text DEFAULT (''),
  `docenv` text DEFAULT (''),
  `docrec` text DEFAULT (''),
  `resumclin` longtext DEFAULT (''),
  `motenv` text DEFAULT (''),
  `imdiagn` text DEFAULT (''),
  `ter` text DEFAULT (''),
  `guia` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_unid_cuid` (
  `id_unid_cuid` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `cirujanoa` varchar(50) NOT NULL,
  `anestesiologoa` varchar(50) NOT NULL,
  `canula` varchar(50) NOT NULL,
  `balanceada` varchar(40) NOT NULL,
  `agentes_in` varchar(40) NOT NULL,
  `desfluorante` varchar(40) NOT NULL,
  `insofluorane` varchar(40) NOT NULL,
  `noit` varchar(40) NOT NULL,
  `incdentesf` varchar(40) NOT NULL,
  `reintipo` varchar(40) NOT NULL,
  `noreinc` varchar(40) NOT NULL,
  `vt` varchar(40) NOT NULL,
  `fr` varchar(40) NOT NULL,
  `pwa` varchar(40) NOT NULL,
  `ventilador` varchar(40) NOT NULL,
  `tuohy` varchar(40) NOT NULL,
  `raquia` varchar(40) NOT NULL,
  `segnointen` varchar(40) NOT NULL,
  `analgesia` varchar(40) NOT NULL,
  `altura` varchar(40) NOT NULL,
  `monitor` varchar(40) NOT NULL,
  `tipoi` varchar(40) NOT NULL,
  `fechanac` date NOT NULL,
  `horanac` time NOT NULL,
  `apgar` varchar(40) NOT NULL,
  `tiempoa` varchar(40) NOT NULL,
  `tiempoq` varchar(40) NOT NULL,
  `posicion` varchar(40) NOT NULL,
  `cuentagasa` varchar(40) NOT NULL,
  `cuentacom` varchar(40) NOT NULL,
  `noveno` varchar(40) NOT NULL,
  `dxpre` varchar(40) NOT NULL,
  `dcpost` varchar(40) NOT NULL,
  `cirpro` varchar(40) NOT NULL,
  `cirre` varchar(40) NOT NULL,
  `altapiso` varchar(40) NOT NULL,
  `med_res` varchar(40) NOT NULL,
  `ind` varchar(40) DEFAULT NULL,
  `mascarilla` varchar(40) NOT NULL,
  `anest_general` varchar(40) NOT NULL,
  `intubacion` varchar(40) NOT NULL,
  `tubglobal` varchar(40) NOT NULL,
  `hojar` varchar(40) NOT NULL,
  `guiai` varchar(40) NOT NULL,
  `cateter` varchar(40) NOT NULL,
  `dificil` varchar(40) NOT NULL,
  `ecg` varchar(40) NOT NULL,
  `tiponac` varchar(40) NOT NULL,
  `vivo` varchar(40) NOT NULL,
  `genero` varchar(40) NOT NULL,
  `asistencia` varchar(40) NOT NULL,
  `ventilacionnac` varchar(40) NOT NULL,
  `intubaneo` varchar(40) NOT NULL,
  `sal` varchar(40) NOT NULL,
  `puncion` varchar(40) NOT NULL,
  `catcentral` varchar(40) NOT NULL,
  `cerrado` varchar(40) NOT NULL,
  `semicerrado` varchar(40) NOT NULL,
  `ventilacion` varchar(40) NOT NULL,
  `manual` varchar(40) NOT NULL,
  `mecanica` varchar(40) NOT NULL,
  `espontanea` varchar(40) NOT NULL,
  `asistida` varchar(40) NOT NULL,
  `controlada` varchar(40) NOT NULL,
  `bloqueo` varchar(40) NOT NULL,
  `sub` varchar(40) NOT NULL,
  `aracnoideo` varchar(40) NOT NULL,
  `peridual` varchar(40) NOT NULL,
  `mixto` varchar(40) NOT NULL,
  `cap` varchar(40) NOT NULL,
  `ul` varchar(40) NOT NULL,
  `capcap` varchar(40) NOT NULL,
  `notevo_un` mediumtext NOT NULL,
  `01t` int(11) NOT NULL DEFAULT 0,
  `02t` int(11) NOT NULL DEFAULT 0,
  `03t` int(11) NOT NULL DEFAULT 0,
  `04t` int(11) NOT NULL DEFAULT 0,
  `05t` int(11) NOT NULL DEFAULT 0,
  `0t` int(11) NOT NULL DEFAULT 0,
  `51t` int(11) NOT NULL DEFAULT 0,
  `52t` int(11) NOT NULL DEFAULT 0,
  `53t` int(11) NOT NULL DEFAULT 0,
  `54t` int(11) NOT NULL DEFAULT 0,
  `55t` int(11) NOT NULL DEFAULT 0,
  `5t` int(11) NOT NULL DEFAULT 0,
  `101t` int(11) NOT NULL DEFAULT 0,
  `102t` int(11) NOT NULL DEFAULT 0,
  `103t` int(11) NOT NULL DEFAULT 0,
  `104t` int(11) NOT NULL DEFAULT 0,
  `105t` int(11) NOT NULL DEFAULT 0,
  `10t` int(11) NOT NULL DEFAULT 0,
  `151t` int(11) NOT NULL DEFAULT 0,
  `152t` int(11) NOT NULL DEFAULT 0,
  `153t` int(11) NOT NULL DEFAULT 0,
  `154t` int(11) NOT NULL DEFAULT 0,
  `155t` int(11) NOT NULL DEFAULT 0,
  `15t` int(11) NOT NULL DEFAULT 0,
  `201t` int(11) NOT NULL DEFAULT 0,
  `202t` int(11) NOT NULL DEFAULT 0,
  `203t` int(11) NOT NULL DEFAULT 0,
  `204t` int(11) NOT NULL DEFAULT 0,
  `205t` int(11) NOT NULL DEFAULT 0,
  `20t` int(11) NOT NULL DEFAULT 0,
  `251t` int(11) NOT NULL DEFAULT 0,
  `252t` int(11) NOT NULL DEFAULT 0,
  `253t` int(11) NOT NULL DEFAULT 0,
  `254t` int(11) NOT NULL DEFAULT 0,
  `255t` int(11) NOT NULL DEFAULT 0,
  `25t` int(11) NOT NULL DEFAULT 0,
  `301t` int(11) NOT NULL DEFAULT 0,
  `302t` int(11) NOT NULL DEFAULT 0,
  `303t` int(11) NOT NULL DEFAULT 0,
  `304t` int(11) NOT NULL DEFAULT 0,
  `305t` int(11) NOT NULL DEFAULT 0,
  `30t` int(11) NOT NULL DEFAULT 0,
  `fecha_nota` datetime NOT NULL,
  `p_an` time NOT NULL,
  `p_op` time NOT NULL,
  `fin_an` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_unid_cuid_amb` (
  `id_unid_cuid_amb` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `t_sisto` int(5) NOT NULL DEFAULT 0,
  `t_diasto` int(5) NOT NULL DEFAULT 0,
  `fc_un` int(5) NOT NULL DEFAULT 0,
  `fr_un` int(5) NOT NULL DEFAULT 0,
  `temp_un` int(5) NOT NULL DEFAULT 0,
  `pul_un` int(5) NOT NULL DEFAULT 0,
  `sp_un` int(5) NOT NULL DEFAULT 0,
  `est_un` varchar(50) DEFAULT NULL,
  `con_un` varchar(50) DEFAULT NULL,
  `via_un` varchar(50) DEFAULT NULL,
  `veni_un` varchar(50) DEFAULT NULL,
  `son_un` varchar(50) DEFAULT NULL,
  `man_un` varchar(50) DEFAULT NULL,
  `trat_un` varchar(50) DEFAULT NULL,
  `fun_un` varchar(50) DEFAULT NULL,
  `mot_un` varchar(50) DEFAULT NULL,
  `tera_un` varchar(50) DEFAULT NULL,
  `h1` varchar(50) NOT NULL,
  `h2` varchar(50) NOT NULL,
  `h3` varchar(50) NOT NULL,
  `h4` varchar(50) NOT NULL,
  `h5` varchar(50) NOT NULL,
  `h6` varchar(50) NOT NULL,
  `h7` varchar(50) NOT NULL,
  `h8` varchar(50) NOT NULL,
  `reg_un` varchar(50) NOT NULL,
  `a` varchar(50) DEFAULT NULL,
  `b` varchar(50) DEFAULT NULL,
  `c` varchar(50) DEFAULT NULL,
  `d` varchar(50) DEFAULT NULL,
  `e` varchar(50) DEFAULT NULL,
  `f` varchar(50) DEFAULT NULL,
  `g` varchar(50) DEFAULT NULL,
  `h` varchar(50) DEFAULT NULL,
  `i` varchar(50) DEFAULT NULL,
  `j` varchar(50) DEFAULT NULL,
  `k` varchar(50) DEFAULT NULL,
  `l` varchar(50) DEFAULT NULL,
  `fecha_un` date NOT NULL,
  `hora_un` time NOT NULL,
  `rec_un` varchar(50) NOT NULL,
  `esp_un` varchar(50) NOT NULL,
  `unirec_un` varchar(50) NOT NULL,
  `fecha2_un` date NOT NULL,
  `hora2_un` time NOT NULL,
  `notevo_un` varchar(50) NOT NULL,
  `01t` int(11) NOT NULL DEFAULT 0,
  `02t` int(11) NOT NULL DEFAULT 0,
  `03t` int(11) NOT NULL DEFAULT 0,
  `04t` int(11) NOT NULL DEFAULT 0,
  `05t` int(11) NOT NULL DEFAULT 0,
  `0t` int(11) NOT NULL DEFAULT 0,
  `51t` int(11) NOT NULL DEFAULT 0,
  `52t` int(11) NOT NULL DEFAULT 0,
  `53t` int(11) NOT NULL DEFAULT 0,
  `54t` int(11) NOT NULL DEFAULT 0,
  `55t` int(11) NOT NULL DEFAULT 0,
  `5t` int(11) NOT NULL DEFAULT 0,
  `101t` int(11) NOT NULL DEFAULT 0,
  `102t` int(11) NOT NULL DEFAULT 0,
  `103t` int(11) NOT NULL DEFAULT 0,
  `104t` int(11) NOT NULL DEFAULT 0,
  `105t` int(11) NOT NULL DEFAULT 0,
  `10t` int(11) NOT NULL DEFAULT 0,
  `151t` int(11) NOT NULL DEFAULT 0,
  `152t` int(11) NOT NULL DEFAULT 0,
  `153t` int(11) NOT NULL DEFAULT 0,
  `154t` int(11) NOT NULL DEFAULT 0,
  `155t` int(11) NOT NULL DEFAULT 0,
  `15t` int(11) NOT NULL DEFAULT 0,
  `201t` int(11) NOT NULL DEFAULT 0,
  `202t` int(11) NOT NULL DEFAULT 0,
  `203t` int(11) NOT NULL DEFAULT 0,
  `204t` int(11) NOT NULL DEFAULT 0,
  `205t` int(11) NOT NULL DEFAULT 0,
  `20t` int(11) NOT NULL DEFAULT 0,
  `251t` int(11) NOT NULL DEFAULT 0,
  `252t` int(11) NOT NULL DEFAULT 0,
  `253t` int(11) NOT NULL DEFAULT 0,
  `254t` int(11) NOT NULL DEFAULT 0,
  `255t` int(11) NOT NULL DEFAULT 0,
  `25t` int(11) NOT NULL DEFAULT 0,
  `301t` int(11) NOT NULL DEFAULT 0,
  `302t` int(11) NOT NULL DEFAULT 0,
  `303t` int(11) NOT NULL DEFAULT 0,
  `304t` int(11) NOT NULL DEFAULT 0,
  `305t` int(11) NOT NULL DEFAULT 0,
  `30t` int(11) NOT NULL DEFAULT 0,
  `fecha_nota` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dat_yesos` (
  `id_yesos` int(11) NOT NULL,
  `fecha_y` datetime NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `tip_ey` varchar(50) NOT NULL,
  `problemay` varchar(1200) NOT NULL,
  `subjetivoy` varchar(1200) NOT NULL,
  `objetivoy` varchar(1200) NOT NULL,
  `analisisy` varchar(1200) NOT NULL,
  `plany` varchar(1200) NOT NULL,
  `pxy` varchar(1200) NOT NULL,
  `dest_cu_yesos` varchar(50) NOT NULL,
  `id_usua` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `defuncion` (
  `id_def` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `defuncion` longtext NOT NULL,
  `fecha` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `depositos_pserv` (
  `id_depserv` int(10) NOT NULL,
  `id_pac` int(10) NOT NULL,
  `deposito` double(10,2) NOT NULL,
  `tipo_pago` varchar(30) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecha` datetime NOT NULL,
  `responsable` varchar(100) NOT NULL,
  `total` double(10,2) NOT NULL,
  `tipo` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `detalle_venta_publico` (
  `id_detalle` int(11) NOT NULL,
  `id_venta` int(11) NOT NULL,
  `stock_id_almacen` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_code` varchar(50) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `devolucion` (
  `dev_id` int(11) NOT NULL,
  `dev_item` int(11) NOT NULL,
  `dev_qty` int(11) NOT NULL,
  `cant_inv` int(11) NOT NULL,
  `cant_mer` int(11) NOT NULL,
  `dev_estatus` varchar(2) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_usua` int(10) NOT NULL,
  `motivoi` varchar(250) NOT NULL,
  `motivom` varchar(250) NOT NULL,
  `paciente` varchar(500) NOT NULL,
  `tipo` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `devolucion_ceye` (
  `id_dev_ceye` int(10) NOT NULL,
  `dev_producto` int(10) NOT NULL,
  `dev_cantidad` int(10) NOT NULL,
  `cant_inv` int(11) NOT NULL,
  `cant_mer` int(11) NOT NULL,
  `dev_estatus` varchar(2) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_usua` int(10) NOT NULL,
  `motivoi` varchar(250) NOT NULL,
  `motivom` varchar(250) NOT NULL,
  `paciente` varchar(500) NOT NULL,
  `tipo` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `diag_pac` (
  `id_diag` int(11) NOT NULL,
  `Id_exp` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `diag_paciente` varchar(100) NOT NULL,
  `fecha` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `dialisis_p` (
  `id_dialisis` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_registro` date NOT NULL,
  `baño` varchar(10) NOT NULL,
  `tiposol` varchar(50) NOT NULL,
  `hrentrada` time NOT NULL,
  `hrsalida` time NOT NULL,
  `centrada` varchar(20) NOT NULL,
  `csalida` varchar(20) NOT NULL,
  `balparcial` varchar(20) NOT NULL,
  `baltot` varchar(20) NOT NULL,
  `obs` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `disp_enf_quir` (
  `id_disp` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `disp` varchar(100) NOT NULL DEFAULT '',
  `cal` varchar(100) NOT NULL DEFAULT '',
  `nom` varchar(100) NOT NULL DEFAULT '',
  `fecha` date NOT NULL,
  `observ` varchar(1200) NOT NULL DEFAULT '',
  `fecha_disp` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `d_pupilar` (
  `id_pupilar` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `hora` varchar(10) NOT NULL,
  `lado` varchar(50) NOT NULL,
  `tamano` text NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `fecha_reporte` date NOT NULL,
  `ter` varchar(2) NOT NULL,
  `obs` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `egresos_anest` (
  `id_egresos_anest` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `horaa` varchar(50) NOT NULL,
  `descripcion` varchar(200) NOT NULL,
  `cantidad` varchar(50) NOT NULL,
  `fecha` date NOT NULL,
  `turno` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `egresos_quir` (
  `id` int(11) NOT NULL,
  `id_usua` text NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `soluciones` varchar(50) NOT NULL,
  `hora` time NOT NULL,
  `volumen` varchar(100) NOT NULL,
  `fecha_registro` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `eg_enf_quir` (
  `id_eg` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `hora_eg` varchar(50) NOT NULL,
  `des_eg` varchar(50) NOT NULL,
  `cant_eg` varchar(50) NOT NULL,
  `carac` varchar(255) NOT NULL,
  `fecha_eg` date NOT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `neonato` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `eg_enf_ter` (
  `id_eg_ter` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `hora_eg` varchar(50) NOT NULL,
  `des_eg` varchar(50) NOT NULL,
  `cant_eg` varchar(50) NOT NULL,
  `carac` text NOT NULL,
  `fecha_eg` date NOT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `encuesta` (
  `id_encsta` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha` datetime NOT NULL,
  `encc` text NOT NULL,
  `encccom` text NOT NULL,
  `acceso` text NOT NULL,
  `accesocom` text NOT NULL,
  `recib` text NOT NULL,
  `recibcom` text NOT NULL,
  `percor` text NOT NULL,
  `percorcom` text NOT NULL,
  `perad` text NOT NULL,
  `peradcm` text NOT NULL,
  `tiempo` text NOT NULL,
  `tiempocom` text NOT NULL,
  `ayuda` text NOT NULL,
  `ayudacom` text NOT NULL,
  `medg` text NOT NULL,
  `medgcom` text NOT NULL,
  `reguar` text NOT NULL,
  `reguarcom` text NOT NULL,
  `medt` text NOT NULL,
  `medtcom` text NOT NULL,
  `entclar` text NOT NULL,
  `entclarcom` text NOT NULL,
  `enfac` text NOT NULL,
  `enfaccom` text NOT NULL,
  `enfcon` text NOT NULL,
  `enfconcom` text NOT NULL,
  `cami` text NOT NULL,
  `camicom` text NOT NULL,
  `limpieza` text NOT NULL,
  `limpiezacom` text NOT NULL,
  `alen` text NOT NULL,
  `alencom` text NOT NULL,
  `calsabor` text NOT NULL,
  `calsaborcom` text NOT NULL,
  `servbe` text NOT NULL,
  `servbecom` text NOT NULL,
  `sevcomida` text NOT NULL,
  `sevcomidacom` text NOT NULL,
  `calaten` text NOT NULL,
  `calatencom` text NOT NULL,
  `rec` text NOT NULL,
  `reccom` text NOT NULL,
  `mejexpcom` text NOT NULL,
  `atensima` text NOT NULL,
  `especifique` text NOT NULL,
  `conlimpieza` text DEFAULT ('5'),
  `consabor` text NOT NULL DEFAULT ('5'),
  `conservbe` text NOT NULL DEFAULT ('5'),
  `consevcomida` text NOT NULL DEFAULT ('5'),
  `concalaten` text NOT NULL DEFAULT ('5'),
  `conrec` text NOT NULL DEFAULT ('10'),
  `concalsabor` text NOT NULL DEFAULT ('5'),
  `imagen` text NOT NULL,
  `imagencom` text NOT NULL,
  `labo` text NOT NULL,
  `labocom` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `encuestas` (
  `id_encuesta` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecenc` timestamp NOT NULL DEFAULT current_timestamp(),
  `resrep` varchar(3) NOT NULL,
  `infop` varchar(3) NOT NULL,
  `admision` varchar(3) NOT NULL,
  `medicos` varchar(3) NOT NULL,
  `enfermeria` varchar(3) NOT NULL,
  `seguridad` varchar(3) NOT NULL,
  `imagen` varchar(3) NOT NULL,
  `labo` varchar(3) NOT NULL,
  `mejoraproc` varchar(3) NOT NULL,
  `frecuencia` varchar(3) NOT NULL,
  `calidad` varchar(3) NOT NULL,
  `tentrega` varchar(3) NOT NULL,
  `calsabor` varchar(3) NOT NULL,
  `cantem` varchar(3) NOT NULL,
  `ropacama` varchar(3) NOT NULL,
  `kit` varchar(3) NOT NULL,
  `mudeha` varchar(3) NOT NULL,
  `banio` varchar(1200) NOT NULL,
  `tnoc` varchar(3) NOT NULL,
  `atensima` text NOT NULL,
  `estrellas` varchar(3) NOT NULL,
  `obs` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `enf_posto` (
  `id_enf_post` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `ter_anes` time NOT NULL,
  `ter_cir` time NOT NULL,
  `tip_cir` varchar(50) NOT NULL,
  `p_medico` varchar(50) NOT NULL,
  `dispo_p` varchar(50) NOT NULL,
  `diagyodc` varchar(100) NOT NULL,
  `p_anato` varchar(100) NOT NULL,
  `tipo_de_i` varchar(100) NOT NULL,
  `sitio_ob` varchar(100) NOT NULL,
  `estudios_obser` varchar(255) NOT NULL,
  `p_a` varchar(50) NOT NULL,
  `s_a` varchar(50) NOT NULL,
  `t_a` varchar(50) NOT NULL,
  `oxi` varchar(5) NOT NULL,
  `con` varchar(5) NOT NULL,
  `muc` varchar(5) NOT NULL,
  `vent` varchar(5) NOT NULL,
  `est` varchar(5) NOT NULL,
  `cirujano` varchar(60) NOT NULL,
  `anestesiologo` varchar(60) NOT NULL,
  `instrumentista` varchar(60) NOT NULL,
  `circulante` varchar(60) NOT NULL,
  `mara` varchar(50) NOT NULL,
  `marb` varchar(50) NOT NULL,
  `marc` varchar(50) NOT NULL,
  `mard` varchar(50) NOT NULL,
  `mare` varchar(50) NOT NULL,
  `marf` varchar(50) NOT NULL,
  `marg` varchar(50) NOT NULL,
  `marh` varchar(50) NOT NULL,
  `pie` varchar(50) NOT NULL,
  `pied` varchar(50) NOT NULL,
  `tod` varchar(50) NOT NULL,
  `toi` varchar(50) NOT NULL,
  `rodi` varchar(50) NOT NULL,
  `rodd` varchar(50) NOT NULL,
  `musloi` varchar(50) NOT NULL,
  `muslod` varchar(50) NOT NULL,
  `inglei` varchar(50) NOT NULL,
  `iabdomen` varchar(50) NOT NULL,
  `ddi` varchar(50) NOT NULL,
  `ddidos` varchar(50) NOT NULL,
  `dditres` varchar(50) NOT NULL,
  `ddicuatro` varchar(50) NOT NULL,
  `ddicinco` varchar(50) NOT NULL,
  `ddoderu` varchar(50) NOT NULL,
  `palmai` varchar(50) NOT NULL,
  `munei` varchar(50) NOT NULL,
  `brazi` varchar(50) NOT NULL,
  `brazci` varchar(50) NOT NULL,
  `homi` varchar(50) NOT NULL,
  `peci` varchar(50) NOT NULL,
  `pecti` varchar(50) NOT NULL,
  `pectd` varchar(50) NOT NULL,
  `cvi` varchar(50) NOT NULL,
  `dedodos` varchar(50) NOT NULL,
  `dedotres` varchar(50) NOT NULL,
  `dedocuatro` varchar(50) NOT NULL,
  `dedocincoo` varchar(50) NOT NULL,
  `palmad` varchar(50) NOT NULL,
  `munecad` varchar(50) NOT NULL,
  `derbraz` varchar(50) NOT NULL,
  `annbraz` varchar(50) NOT NULL,
  `cconder` varchar(50) NOT NULL,
  `hombrod` varchar(50) NOT NULL,
  `mandiderr` varchar(50) NOT NULL,
  `mandicentroo` varchar(50) NOT NULL,
  `mandiizqui` varchar(50) NOT NULL,
  `mejderecha` varchar(50) NOT NULL,
  `narizc` varchar(50) NOT NULL,
  `frenteizquierda` varchar(50) NOT NULL,
  `frentederecha` varchar(50) NOT NULL,
  `nuevo1` varchar(50) NOT NULL,
  `nuevo2` varchar(50) NOT NULL,
  `nuevo3` varchar(50) NOT NULL,
  `nuevo4` varchar(50) NOT NULL,
  `nuevo5` varchar(50) NOT NULL,
  `nuevo6` varchar(50) NOT NULL,
  `nuevo7` varchar(50) NOT NULL,
  `nuevo8` varchar(50) NOT NULL,
  `plantapiea` varchar(50) NOT NULL,
  `plantapieader` varchar(50) NOT NULL,
  `tobilloati` varchar(50) NOT NULL,
  `tobilloatd` varchar(50) NOT NULL,
  `ptiatras` varchar(50) NOT NULL,
  `ptdatras` varchar(50) NOT NULL,
  `pierespaldai` varchar(50) NOT NULL,
  `pierespaldad` varchar(50) NOT NULL,
  `musloatrasiz` varchar(50) NOT NULL,
  `musloatrasder` varchar(50) NOT NULL,
  `glutiz` varchar(50) NOT NULL,
  `glutder` varchar(50) NOT NULL,
  `cinturaiz` varchar(50) NOT NULL,
  `cinturader` varchar(50) NOT NULL,
  `costilliz` varchar(50) NOT NULL,
  `costillder` varchar(50) NOT NULL,
  `espaldarribaiz` varchar(50) NOT NULL,
  `espaldaarribader` varchar(50) NOT NULL,
  `espaldaalta` varchar(50) NOT NULL,
  `dorsaliz` varchar(50) NOT NULL,
  `dorsalder` varchar(50) NOT NULL,
  `munecaatrasiz` varchar(50) NOT NULL,
  `munecaatrasder` varchar(50) NOT NULL,
  `antebiesp` varchar(50) NOT NULL,
  `antebdesp` varchar(50) NOT NULL,
  `casicodoi` varchar(50) NOT NULL,
  `casicododer` varchar(50) NOT NULL,
  `brazalti` varchar(50) NOT NULL,
  `brazaltder` varchar(50) NOT NULL,
  `cuellatrasb` varchar(50) NOT NULL,
  `cuellatrasmedio` varchar(50) NOT NULL,
  `cabedorsalm` varchar(50) NOT NULL,
  `cabealtaizqu` varchar(50) NOT NULL,
  `cabezaaltader` varchar(50) NOT NULL,
  `espizq` varchar(50) NOT NULL,
  `espder` varchar(50) NOT NULL,
  `coxis` varchar(50) NOT NULL,
  `notapost` text NOT NULL,
  `id_usua2` int(11) NOT NULL,
  `cir_real` text NOT NULL,
  `nociru` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `enf_quirurgico` (
  `id_quir` int(11) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `habitus` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `trans` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `cur` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `cir` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `in_isq` time DEFAULT NULL,
  `ter_isq` time DEFAULT NULL,
  `in_ren` time DEFAULT NULL,
  `in_fria` time DEFAULT NULL,
  `ter_ren` time DEFAULT NULL,
  `ter_fria` time DEFAULT NULL,
  `elect` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pos` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ant` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `areaquir` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `tip_cir` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pipat` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pdiast` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `psist` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `f_card` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `f_resp` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `temp` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `spo2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `gasas` int(10) DEFAULT NULL,
  `comp` int(10) DEFAULT NULL,
  `cot` int(10) DEFAULT NULL,
  `lino` int(10) DEFAULT NULL,
  `nas` int(10) DEFAULT NULL,
  `pu` int(10) DEFAULT NULL,
  `ob_mat` varchar(1000) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `diu` int(10) DEFAULT NULL,
  `eva` int(10) DEFAULT NULL,
  `sang` int(10) DEFAULT NULL,
  `vom` int(10) DEFAULT NULL,
  `aspboc` int(10) DEFAULT NULL,
  `gast` int(10) DEFAULT NULL,
  `dren` int(10) DEFAULT NULL,
  `perd` int(10) DEFAULT NULL,
  `egpar_t` int(10) DEFAULT NULL,
  `caidas` int(10) DEFAULT NULL,
  `medi` int(10) DEFAULT NULL,
  `defic` int(10) DEFAULT NULL,
  `estement` int(10) DEFAULT NULL,
  `deamb` int(10) DEFAULT NULL,
  `total` int(10) DEFAULT NULL,
  `classresg` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nom_enf` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `interv_m` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `quem_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `uls_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `nec_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `her_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `tub_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `der_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ras_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `eq_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `enf_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ema_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `frac_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `acc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pete_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ede_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `fron_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mal_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `man_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `del_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pec_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `est_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ant_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mu_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mano_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mus_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `rod_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pier_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pri_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `max_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `men_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ac_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `bra_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pli_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `abd_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `reg_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pub_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pde_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `sde_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `tde_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `cde_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `qde_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `tob_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pie_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `par_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `occ_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `nuca_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `braz_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `codo_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ante_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mune_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mane_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `plieg_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `piern_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `piep_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `cuello_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `regin_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `regesc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `reginf_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `lum_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `glut_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `musl_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `talon_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ingrecup` time DEFAULT '00:00:00',
  `dol1` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dol2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dol3` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dol4` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dol5` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `egrecup` time DEFAULT NULL,
  `medol` varchar(500) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `oxi` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `con` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `muc` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `vent` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `est` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `cito` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `yeso` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `herquir` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `quema` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ext` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `riesg` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `prec` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dena` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `bloq` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `movil` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `const` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `not_preop` longtext CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nom_enf_preop` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `not_trans` longtext CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nom_enf_trans` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `not_post` longtext CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nom_enf_post` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fecha_quir` datetime NOT NULL,
  `gasasdentro` varchar(100) NOT NULL,
  `gasasfuera` varchar(100) NOT NULL,
  `gasastotal` varchar(100) NOT NULL,
  `compdentro` varchar(100) NOT NULL,
  `compfuera` varchar(100) NOT NULL,
  `comptotal` varchar(100) NOT NULL,
  `pudentro` varchar(100) NOT NULL,
  `pufuera` varchar(100) NOT NULL,
  `putotal` varchar(100) NOT NULL,
  `cotdentro` varchar(100) NOT NULL,
  `cotfuera` varchar(100) NOT NULL,
  `cottotal` varchar(100) NOT NULL,
  `linodentro` varchar(100) NOT NULL,
  `linofuera` varchar(100) NOT NULL,
  `linototal` varchar(100) NOT NULL,
  `nasdentro` varchar(100) NOT NULL,
  `nasfuera` varchar(100) NOT NULL,
  `nastotal` varchar(100) NOT NULL,
  `ob_matdentro` varchar(100) NOT NULL,
  `ob_matfuera` varchar(100) NOT NULL,
  `ob_mattotal` varchar(100) NOT NULL,
  `not_recu` text NOT NULL,
  `tipan` text NOT NULL,
  `nom_enf_tipan` varchar(100) NOT NULL,
  `viapar` int(11) DEFAULT 0,
  `hemod` int(11) NOT NULL DEFAULT 0,
  `glice` int(11) NOT NULL DEFAULT 0,
  `imagen` varchar(255) NOT NULL,
  `incidentes` varchar(255) NOT NULL,
  `mara` varchar(100) NOT NULL,
  `marb` varchar(100) NOT NULL,
  `marc` varchar(100) NOT NULL,
  `mard` varchar(100) NOT NULL,
  `mare` varchar(100) NOT NULL,
  `marf` varchar(100) NOT NULL,
  `marg` varchar(100) NOT NULL,
  `marh` varchar(100) NOT NULL,
  `pie` varchar(100) NOT NULL,
  `pied` varchar(100) NOT NULL,
  `tod` varchar(100) NOT NULL,
  `toi` varchar(100) NOT NULL,
  `rodi` varchar(100) NOT NULL,
  `rodd` varchar(100) NOT NULL,
  `musloi` varchar(100) NOT NULL,
  `muslod` varchar(100) NOT NULL,
  `inglei` varchar(100) NOT NULL,
  `iabdomen` varchar(100) NOT NULL,
  `ddi` varchar(100) NOT NULL,
  `ddidos` varchar(100) NOT NULL,
  `dditres` varchar(100) NOT NULL,
  `ddicuatro` varchar(100) NOT NULL,
  `ddicinco` varchar(100) NOT NULL,
  `ddoderu` varchar(100) NOT NULL,
  `palmai` varchar(100) NOT NULL,
  `munei` varchar(100) NOT NULL,
  `brazi` varchar(100) NOT NULL,
  `brazci` varchar(100) NOT NULL,
  `homi` varchar(100) NOT NULL,
  `peci` varchar(100) NOT NULL,
  `pecti` varchar(100) NOT NULL,
  `pectd` varchar(100) NOT NULL,
  `cvi` varchar(100) NOT NULL,
  `dedodos` varchar(100) NOT NULL,
  `dedotres` varchar(100) NOT NULL,
  `dedocuatro` varchar(100) NOT NULL,
  `dedocincoo` varchar(100) NOT NULL,
  `palmad` varchar(100) NOT NULL,
  `munecad` varchar(100) NOT NULL,
  `derbraz` varchar(100) NOT NULL,
  `annbraz` varchar(100) NOT NULL,
  `cconder` varchar(100) NOT NULL,
  `hombrod` varchar(100) NOT NULL,
  `mandiderr` varchar(100) NOT NULL,
  `mandicentroo` varchar(100) NOT NULL,
  `mandiizqui` varchar(100) NOT NULL,
  `mejderecha` varchar(100) NOT NULL,
  `narizc` varchar(100) NOT NULL,
  `frenteizquierda` varchar(100) NOT NULL,
  `frentederecha` varchar(100) NOT NULL,
  `plantapiea` varchar(100) NOT NULL,
  `plantapieader` varchar(100) NOT NULL,
  `tobilloati` varchar(100) NOT NULL,
  `tobilloatd` varchar(100) NOT NULL,
  `ptiatras` varchar(100) NOT NULL,
  `ptdatras` varchar(100) NOT NULL,
  `pierespaldai` varchar(100) NOT NULL,
  `pierespaldad` varchar(100) NOT NULL,
  `musloatrasiz` varchar(100) NOT NULL,
  `musloatrasder` varchar(100) NOT NULL,
  `glutiz` varchar(100) NOT NULL,
  `glutder` varchar(100) NOT NULL,
  `cinturaiz` varchar(100) NOT NULL,
  `cinturader` varchar(100) NOT NULL,
  `costilliz` varchar(100) NOT NULL,
  `costillder` varchar(100) NOT NULL,
  `espaldarribaiz` varchar(100) NOT NULL,
  `espaldaarribader` varchar(100) NOT NULL,
  `espaldaalta` varchar(100) NOT NULL,
  `dorsaliz` varchar(100) NOT NULL,
  `dorsalder` varchar(100) NOT NULL,
  `munecaatrasiz` varchar(100) NOT NULL,
  `munecaatrasder` varchar(100) NOT NULL,
  `antebiesp` varchar(100) NOT NULL,
  `antebdesp` varchar(100) NOT NULL,
  `casicodoi` varchar(100) NOT NULL,
  `casicododer` varchar(100) NOT NULL,
  `brazalti` varchar(100) NOT NULL,
  `brazaltder` varchar(100) NOT NULL,
  `cuellatrasb` varchar(100) NOT NULL,
  `cuellatrasmedio` varchar(100) NOT NULL,
  `cabedorsalm` varchar(100) NOT NULL,
  `cabealtaizqu` varchar(100) NOT NULL,
  `cabezaaltader` varchar(100) NOT NULL,
  `egotro` varchar(100) NOT NULL,
  `p_medico` varchar(50) NOT NULL,
  `dispo_p` varchar(30) NOT NULL,
  `diagyodc` text NOT NULL,
  `p_anato` varchar(100) NOT NULL,
  `tipo_de_i` text NOT NULL,
  `sitio_ob` varchar(50) NOT NULL,
  `estudios_obser` text NOT NULL,
  `des_quir` varchar(20) NOT NULL,
  `p_a` varchar(100) NOT NULL,
  `s_a` varchar(100) NOT NULL,
  `t_a` varchar(100) NOT NULL,
  `nuevo1` varchar(100) NOT NULL,
  `nuevo2` varchar(100) NOT NULL,
  `nuevo3` varchar(100) NOT NULL,
  `nuevo4` varchar(100) NOT NULL,
  `nuevo5` varchar(100) NOT NULL,
  `nuevo6` varchar(100) NOT NULL,
  `nuevo7` varchar(100) NOT NULL,
  `nuevo8` varchar(100) NOT NULL,
  `espizq` varchar(100) NOT NULL,
  `espder` varchar(100) NOT NULL,
  `coxis` varchar(100) NOT NULL,
  `asepsia` varchar(100) NOT NULL,
  `horac` time NOT NULL,
  `horaas` time NOT NULL,
  `otros_asep` varchar(255) NOT NULL,
  `id_usua2` int(11) NOT NULL,
  `cir_prog` text NOT NULL,
  `nociru` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `enf_reg_clin` (
  `id_clinreg` int(11) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `fecha_mat` date NOT NULL,
  `hora_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `turno` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `sist_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `diast_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `freccard_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `frecresp_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `temper_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `satoxi_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `peso_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `talla_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `tam_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pvc_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `peri_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `glicemia_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `insulino_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `llencapilar_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `colora_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `activi_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `tipodieta_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `viaoral_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `viaenteral_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `hemo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `viaparen_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `medica_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `espblanco_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ingpartotal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `diuresis_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `evacua_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `sangrado_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `vomito_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `aspboca_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `cgastrico_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `drenaje_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `perinsen_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ot_i` varchar(50) NOT NULL,
  `ot_in` varchar(50) NOT NULL,
  `ot_ing` varchar(50) NOT NULL,
  `ot_e` varchar(50) NOT NULL,
  `ot_en` varchar(50) NOT NULL,
  `ot_eg` varchar(50) NOT NULL,
  `egrepartotal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `balpar_total` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `modovent_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fio_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `spo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fr_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `volc_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `peep_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pinspir_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pico_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `meseta_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `modovent_mat2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fio_mat2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `spo_mat2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fr_mat2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `volc_mat2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `peep_mat2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pinspir_mat2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pico_mat2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `meseta_mat2` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `modovent_mat3` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fio_mat3` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `spo_mat3` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fr_mat3` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `volc_mat3` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `peep_mat3` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pinspir_mat3` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pico_mat3` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `meseta_mat3` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `quemadura_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `heridap_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `enfisema_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ulcpre_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dermoabra_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `hematoma_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ciano_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `rash_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fracturas_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `herquir_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `equimosis_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `funprev_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fron_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `malar_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `mandi_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `delto_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pecto_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `esternal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `antebrazo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `muñeca_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `manopal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `muslo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `rodilla_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pierna_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pirnasal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `maxsup_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `menton_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `acromial_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `brazo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `plicodo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `abdomen_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `regingui_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `regpub_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pdedo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `sdedo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `tdedo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `cdedo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `qdedo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `tobi_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `piedor_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `parie_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `occi_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nuca_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `brazo2_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `codo2_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `antebrazo2_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `muñeca2_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `manodor_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `plipop_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pierna2_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pieplan_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `cuellopos_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `reginter_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `regesca_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `reginfra_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `lumbar_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `gluteo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `muslo2_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `talon2_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ramsay_mat` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `escaladolor_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `apecular_mat` int(11) DEFAULT NULL,
  `respmot_mat` int(11) DEFAULT NULL,
  `respver_mat` int(11) DEFAULT NULL,
  `tamder_mat` int(11) DEFAULT NULL,
  `tamizq_mat` int(11) DEFAULT NULL,
  `simder_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `simizq_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `caidprev_mat` int(11) DEFAULT NULL,
  `medcaidas_mat` int(11) DEFAULT NULL,
  `defsens_mat` int(11) DEFAULT NULL,
  `edomental_mat` int(11) DEFAULT NULL,
  `deambula_mat` int(11) DEFAULT NULL,
  `totalcaidas_mat` int(11) DEFAULT NULL,
  `clasriesg_mat` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nomenfermera_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `riesgcaida_mat` varchar(500) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `edofisico_mat` int(11) DEFAULT NULL,
  `edomentalnor_mat` int(11) DEFAULT NULL,
  `actividad_mat` int(11) DEFAULT NULL,
  `movilidad_mat` int(11) DEFAULT NULL,
  `incont_mat` int(11) DEFAULT NULL,
  `totnorton_mat` int(11) DEFAULT NULL,
  `clasriesgnor_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nomenfnorton_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `acriesg_mat` varchar(500) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ccalibre_mat` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ctipo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `cnomreal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `cdias_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `cobserv_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `percali_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pertipo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pernomreal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `perdias_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `perobserv_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `per2cali_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `per2tipo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `per2nomreal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `per2dias_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `per2observ_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `tcali_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ttipo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `tnomreal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `tdias_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `tobserv_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `soncali_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `sontipo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `sonnomreal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `sondias_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `sonobserv_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nascali_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nastipo_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nasnomreal_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nasdias_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nasobserv_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `manregtera_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `patsexual_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `detglucion_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nutridefecto_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nutriexc_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `voliqui_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `defivoliq_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `exvoliqui_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `desliqui_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `sinpostra_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `risinpostra_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `temor_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ansiedad_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ansmuerte_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `afronine_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `disre_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `disma_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `eliuri_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `returi_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `inconuri_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `inconurifun_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `inconfecal_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `diarrea_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `estreñ_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `riestreñ_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `detgas_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `sufesp_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `intrat_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `detpasue_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `depri_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `detmov_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `detmovcama_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `detdeam_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `defaut_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `deficitbaño_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `defialim_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `defiwc_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fatiga_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `discardiaco_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `detres_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `patresine_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `resventi_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `pertinular_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `riesinfecc_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `mucoral_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `rieslesion_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `lesperio_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `riesgocai_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `riestrau_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `intecutanea_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `intetis_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dentincion_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `asfix_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `riesasp_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `limvias_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `neuroperi_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `violdir_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `violauto_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `riesuic_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `riesintox_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `tempercorp_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `termoine_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `hipo_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `hiper_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `transens_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `condef_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `confagu_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `confcro_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `detmem_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `propen_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `comver_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dolagudo_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dolcronico_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `nauseas_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `aislasoc_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `idenper_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dperanza_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `riesgsol_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `bajaauto_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `imgcor_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `incapadulto_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `desemrol_mat` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `notenferm_mat` varchar(1000) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `otrodiag` varchar(1000) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `id_usua` int(10) DEFAULT NULL,
  `enf_fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `mara` text NOT NULL,
  `marb` text NOT NULL,
  `marc` varchar(255) NOT NULL,
  `mard` varchar(255) NOT NULL,
  `mare` varchar(255) NOT NULL,
  `marf` varchar(255) NOT NULL,
  `marg` varchar(255) NOT NULL,
  `marh` varchar(255) NOT NULL,
  `pie` varchar(255) NOT NULL,
  `pied` varchar(255) NOT NULL,
  `tod` varchar(255) NOT NULL,
  `toi` varchar(255) NOT NULL,
  `rodi` varchar(255) NOT NULL,
  `rodd` varchar(255) NOT NULL,
  `musloi` varchar(255) NOT NULL,
  `muslod` varchar(255) NOT NULL,
  `inglei` varchar(255) NOT NULL,
  `iabdomen` varchar(255) NOT NULL,
  `ddi` varchar(255) NOT NULL,
  `ddidos` varchar(255) NOT NULL,
  `dditres` varchar(255) NOT NULL,
  `ddicuatro` varchar(255) NOT NULL,
  `ddicinco` varchar(255) NOT NULL,
  `ddoderu` varchar(255) NOT NULL,
  `palmai` varchar(255) NOT NULL,
  `muñei` varchar(255) NOT NULL,
  `brazi` varchar(255) NOT NULL,
  `brazci` varchar(255) NOT NULL,
  `homi` varchar(255) NOT NULL,
  `peci` varchar(255) NOT NULL,
  `pecti` varchar(255) NOT NULL,
  `pectd` varchar(255) NOT NULL,
  `cvi` varchar(255) NOT NULL,
  `dedodos` varchar(255) NOT NULL,
  `dedotres` varchar(255) NOT NULL,
  `dedocuatro` varchar(255) NOT NULL,
  `dedocincoo` varchar(255) NOT NULL,
  `palmad` varchar(255) NOT NULL,
  `muñecad` varchar(255) NOT NULL,
  `derbraz` varchar(255) NOT NULL,
  `annbraz` varchar(255) NOT NULL,
  `cconder` varchar(255) NOT NULL,
  `hombrod` text NOT NULL,
  `mandiderr` varchar(255) NOT NULL,
  `mandicentroo` varchar(255) NOT NULL,
  `mandiizqui` varchar(255) NOT NULL,
  `mejderecha` varchar(255) NOT NULL,
  `narizc` varchar(255) NOT NULL,
  `frenteizquierda` varchar(255) NOT NULL,
  `frentederecha` varchar(255) NOT NULL,
  `plantapiea` varchar(255) NOT NULL,
  `plantapieader` varchar(255) NOT NULL,
  `tobilloati` varchar(255) NOT NULL,
  `tobilloatd` varchar(255) NOT NULL,
  `ptiatras` varchar(255) NOT NULL,
  `ptdatras` varchar(255) NOT NULL,
  `pierespaldai` varchar(255) NOT NULL,
  `pierespaldad` varchar(255) NOT NULL,
  `musloatrasiz` varchar(255) NOT NULL,
  `musloatrasder` varchar(255) NOT NULL,
  `glutiz` varchar(255) NOT NULL,
  `glutder` varchar(255) NOT NULL,
  `cinturaiz` varchar(255) NOT NULL,
  `cinturader` varchar(255) NOT NULL,
  `costilliz` varchar(255) NOT NULL,
  `costillder` varchar(255) NOT NULL,
  `espaldarribaiz` varchar(255) NOT NULL,
  `espaldaarribader` varchar(255) NOT NULL,
  `espaldaalta` varchar(255) NOT NULL,
  `dorsaliz` varchar(255) NOT NULL,
  `dorsalder` text NOT NULL,
  `munecaatrasiz` text NOT NULL,
  `munecaatrasder` text NOT NULL,
  `antebiesp` text NOT NULL,
  `antebdesp` text NOT NULL,
  `casicodoi` text NOT NULL,
  `casicododer` text NOT NULL,
  `brazalti` text NOT NULL,
  `brazaltder` text NOT NULL,
  `cuellatrasb` text NOT NULL,
  `cuellatrasmedio` text NOT NULL,
  `cabedorsalm` text NOT NULL,
  `cabealtaizqu` text NOT NULL,
  `cabezaaltader` text NOT NULL,
  `nuevo` text NOT NULL,
  `nuevo1` text NOT NULL,
  `nuevo2` text NOT NULL,
  `nuevo3` text NOT NULL,
  `nuevo4` text NOT NULL,
  `nuevo5` text NOT NULL,
  `nuevo6` text NOT NULL,
  `nuevo7` text NOT NULL,
  `espizq` text NOT NULL,
  `espder` text NOT NULL,
  `coxis` text NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `tiposlabo` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `enf_reg_urg` (
  `id_enf_urg` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `tdieta` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `apecular` int(11) NOT NULL,
  `rmotora` int(11) NOT NULL,
  `rverbal` int(11) NOT NULL,
  `totglas` int(11) NOT NULL,
  `hora_glas` time NOT NULL,
  `mucosa` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dientes` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cabeza` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `orejas` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ojos` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `higiene` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `col` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `obse` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `datag` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dati` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ex` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cas` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `rep` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `penc` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `agre` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `origen` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `aluc` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tip` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `idea` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ideah` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `edoan` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `com` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `res` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `disvo` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dtipo` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `peri` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `evac` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `abd` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `frecu` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ulte` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ultev` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `uri` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tipou` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `no` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `inst` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `eseva` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tder` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tizq` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `sder` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `sizq` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `hora_gp` time NOT NULL,
  `glic` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `solp` int(11) NOT NULL,
  `voral` int(11) NOT NULL,
  `totingreso` int(11) NOT NULL,
  `vomi` int(11) NOT NULL,
  `orina` int(11) NOT NULL,
  `evc` int(11) NOT NULL,
  `ot` int(11) NOT NULL,
  `totegreso` int(11) NOT NULL,
  `balance` int(11) NOT NULL,
  `notenf` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tra` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `hor` time NOT NULL,
  `entrega` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `pdi` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `psi` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `fcu` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `spoo` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `edocia` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `reci` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `enfur_fecha` datetime NOT NULL,
  `datet` date NOT NULL,
  `frere` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `sol_es` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tempera` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `sol_gab` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `mara` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `marb` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `marc` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `mard` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `mare` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `marf` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `marg` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `marh` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `h_p` time NOT NULL,
  `h_pd` time NOT NULL,
  `pie` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `pied` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tod` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `toi` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `rodi` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `rodd` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `musloi` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `muslod` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `inglei` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `iabdomen` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ddi` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ddidos` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dditres` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ddicuatro` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ddicinco` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ddoderu` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `palmai` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `muñei` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `brazi` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `brazci` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `homi` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `peci` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `pecti` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `pectd` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cvi` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dedodos` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dedotres` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dedocuatro` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dedocincoo` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `palmad` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `muñecad` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `derbraz` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `annbraz` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cconder` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `hombrod` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `mandiderr` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `mandicentroo` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `mandiizqui` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `mejderecha` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `narizc` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `frenteizquierda` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `frentederecha` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `plantapiea` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `plantapieader` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tobilloati` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tobilloatd` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ptiatras` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ptdatras` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `pierespaldai` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `pierespaldad` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `musloatrasiz` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `musloatrasder` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `glutiz` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `glutder` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cinturaiz` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cinturader` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `costilliz` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `costillder` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `espaldarribaiz` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `espaldaarribader` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `espaldaalta` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dorsaliz` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dorsalder` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `munecaatrasiz` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `munecaatrasder` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `antebiesp` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `antebdesp` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `casicodoi` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `casicododer` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `brazalti` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `brazaltder` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cuellatrasb` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cuellatrasmedio` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cabedorsalm` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cabealtaizqu` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cabezaaltader` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `observaciones` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `espizq` varchar(100) NOT NULL,
  `espder` varchar(100) NOT NULL,
  `coxis` varchar(100) NOT NULL,
  `nuevo` varchar(50) NOT NULL,
  `nuevo1` varchar(50) NOT NULL,
  `nuevo2` varchar(50) NOT NULL,
  `nuevo3` varchar(50) NOT NULL,
  `nuevo4` varchar(50) NOT NULL,
  `nuevo5` varchar(50) NOT NULL,
  `nuevo6` varchar(50) NOT NULL,
  `nuevo7` varchar(50) NOT NULL,
  `hora_estoma` time NOT NULL,
  `estoma` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `enf_ter` (
  `id_enf_mat` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `turno` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `fecha_m` date NOT NULL,
  `hora_m` varchar(5) NOT NULL,
  `peso_m` varchar(11) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `talla_m` varchar(11) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `medlegal_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `codigomater_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `asc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `imc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `oxigenacion_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `hidratacion_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `alimentacion_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `eliminacion_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `actydesc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `sol_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `autoconcepto_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `prev_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `resval_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `labdecontrol_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `calv_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `sitv_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `nomv_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `datv_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `calp_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `sitp_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `nomp_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `datp_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `calp2_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `sitp2_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `nomp2_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `datp2_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `cale_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `site_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `nome_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `date_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `cals_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `sits_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `noms_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `dats_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `caln_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `sitn_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `nomn_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `datn_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `quem_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `uls_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `nec_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `her_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `tub_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `der_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ras_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `eq_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `enf_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ema_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `frac_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `acc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pete_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ede_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `fron_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mal_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `man_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `del_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pec_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `est_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ant_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mu_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mano_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mus_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `rod_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pier_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pri_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `max_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `men_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ac_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `bra_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pli_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `abd_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `reg_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pub_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pde_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `sde_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `tde_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `cde_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `qde_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `tob_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `pie_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `par_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `occ_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `nuca_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `braz_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `codo_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `ante_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mune_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `mane_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `plieg_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `piern_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `piep_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `cuello_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `regin_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `regesc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `reginf_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `lum_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `glut_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `musl_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `talon_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '0',
  `f_card_m` int(11) NOT NULL,
  `temp_m` int(11) NOT NULL,
  `f_resp_m` int(11) NOT NULL,
  `sat_oxigeno_m` int(11) NOT NULL,
  `glas_m` varchar(20) NOT NULL,
  `glic_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `pres_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `presper_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `presint_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `per_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `preper_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `tamd_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `tami_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `simd_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `simi_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `agit_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `pdiast_m` int(11) NOT NULL DEFAULT 0,
  `psist_m` int(11) NOT NULL DEFAULT 0,
  `tam_m` int(11) NOT NULL DEFAULT 0,
  `pvc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `peri_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `papm_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `pcp_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `rvp_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `rvs_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `gc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `ic_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `vs_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `vent_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `vol_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `frec_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `fio_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `peep_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `presins_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `prespico_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `diet_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `oral_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `ent_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `hemo_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `parent_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `med_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `esp_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `ing_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `diu_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `eva_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `sang_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `vom_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `aspboc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `gast_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `dren_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `perd_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `egpar_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `balt_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `estfis_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `estmen_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `act_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `mov_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `inc_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `tot_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `clasriesg_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `nomenf_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `caidas_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `classresg_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `medi_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `defic_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `estement_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `deamb_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `total_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `nom_enf_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `interv_m` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `id_usua` int(10) NOT NULL DEFAULT 0,
  `cuidenf` varchar(1200) NOT NULL,
  `fecha_act` datetime NOT NULL,
  `sara` int(11) NOT NULL,
  `ure_h` varchar(50) NOT NULL,
  `marshal` int(11) NOT NULL,
  `mnb` varchar(50) NOT NULL,
  `mara` varchar(100) NOT NULL,
  `marb` varchar(100) NOT NULL,
  `marc` varchar(100) NOT NULL,
  `mard` varchar(100) NOT NULL,
  `mare` varchar(100) NOT NULL,
  `marf` varchar(100) NOT NULL,
  `marg` varchar(100) NOT NULL,
  `marh` varchar(100) NOT NULL,
  `pie` varchar(100) NOT NULL,
  `pied` varchar(100) NOT NULL,
  `tod` varchar(100) NOT NULL,
  `toi` varchar(100) NOT NULL,
  `rodi` varchar(100) NOT NULL,
  `rodd` varchar(100) NOT NULL,
  `musloi` varchar(100) NOT NULL,
  `muslod` varchar(100) NOT NULL,
  `inglei` varchar(100) NOT NULL,
  `iabdomen` varchar(100) NOT NULL,
  `ddi` varchar(100) NOT NULL,
  `ddidos` varchar(100) NOT NULL,
  `dditres` varchar(100) NOT NULL,
  `ddicuatro` varchar(100) NOT NULL,
  `ddicinco` varchar(100) NOT NULL,
  `ddoderu` varchar(100) NOT NULL,
  `palmai` varchar(100) NOT NULL,
  `muñei` varchar(100) NOT NULL,
  `brazi` varchar(100) NOT NULL,
  `brazci` varchar(100) NOT NULL,
  `homi` varchar(100) NOT NULL,
  `peci` varchar(100) NOT NULL,
  `pecti` varchar(100) NOT NULL,
  `pectd` varchar(100) NOT NULL,
  `cvi` varchar(100) NOT NULL,
  `dedodos` varchar(100) NOT NULL,
  `dedotres` varchar(100) NOT NULL,
  `dedocuatro` varchar(100) NOT NULL,
  `dedocincoo` varchar(100) NOT NULL,
  `palmad` varchar(100) NOT NULL,
  `muñecad` varchar(100) NOT NULL,
  `derbraz` varchar(100) NOT NULL,
  `annbraz` varchar(100) NOT NULL,
  `cconder` varchar(100) NOT NULL,
  `hombrod` varchar(100) NOT NULL,
  `mandiderr` varchar(100) NOT NULL,
  `mandicentroo` varchar(100) NOT NULL,
  `mandiizqui` varchar(100) NOT NULL,
  `mejderecha` varchar(100) NOT NULL,
  `narizc` varchar(100) NOT NULL,
  `frenteizquierda` varchar(100) NOT NULL,
  `frentederecha` varchar(100) NOT NULL,
  `plantapiea` varchar(100) NOT NULL,
  `plantapieader` varchar(100) NOT NULL,
  `tobilloati` varchar(100) NOT NULL,
  `tobilloatd` varchar(100) NOT NULL,
  `ptiatras` varchar(100) NOT NULL,
  `ptdatras` varchar(100) NOT NULL,
  `pierespaldai` varchar(100) NOT NULL,
  `pierespaldad` varchar(100) NOT NULL,
  `musloatrasiz` varchar(100) NOT NULL,
  `musloatrasder` varchar(100) NOT NULL,
  `glutiz` varchar(100) NOT NULL,
  `glutder` varchar(100) NOT NULL,
  `cinturaiz` varchar(100) NOT NULL,
  `cinturader` varchar(100) NOT NULL,
  `costilliz` varchar(100) NOT NULL,
  `costillder` varchar(100) NOT NULL,
  `espaldarribaiz` varchar(100) NOT NULL,
  `espaldaarribader` varchar(100) NOT NULL,
  `espaldaalta` varchar(100) NOT NULL,
  `dorsaliz` varchar(100) NOT NULL,
  `dorsalder` varchar(100) NOT NULL,
  `munecaatrasiz` varchar(100) NOT NULL,
  `munecaatrasder` varchar(100) NOT NULL,
  `antebiesp` varchar(100) NOT NULL,
  `antebdesp` varchar(100) NOT NULL,
  `casicodoi` varchar(100) NOT NULL,
  `casicododer` varchar(100) NOT NULL,
  `brazalti` varchar(100) NOT NULL,
  `brazaltder` varchar(100) NOT NULL,
  `cuellatrasb` varchar(100) NOT NULL,
  `cuellatrasmedio` varchar(100) NOT NULL,
  `cabedorsalm` varchar(100) NOT NULL,
  `cabealtaizqu` varchar(100) NOT NULL,
  `cabezaaltader` varchar(100) NOT NULL,
  `espizq` varchar(50) NOT NULL,
  `espder` varchar(50) NOT NULL,
  `coxis` varchar(50) NOT NULL,
  `nuevo` varchar(50) NOT NULL,
  `nuevo1` varchar(50) NOT NULL,
  `nuevo2` varchar(50) NOT NULL,
  `nuevo3` varchar(50) NOT NULL,
  `nuevo4` varchar(50) NOT NULL,
  `nuevo5` varchar(50) NOT NULL,
  `nuevo6` varchar(50) NOT NULL,
  `nuevo7` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `entradas_ceye` (
  `entrada_id` int(11) NOT NULL,
  `item_id` int(10) NOT NULL,
  `entrada_qty` int(10) NOT NULL,
  `entrada_added` timestamp NULL DEFAULT current_timestamp(),
  `id_usua` int(10) NOT NULL,
  `entrada_lote` varchar(60) NOT NULL,
  `entrada_expiry` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `entradas_farmacia` (
  `entrada_id` int(11) NOT NULL,
  `item_id` int(10) NOT NULL,
  `entrada_qty` int(10) NOT NULL,
  `entrada_added` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_usua` int(10) NOT NULL,
  `item_cost` decimal(10,2) NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `entrada_lote` varchar(60) NOT NULL,
  `entrada_expiry` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `equipos_ceye` (
  `id_equipceye` int(10) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `serv_id` int(10) NOT NULL,
  `nombre` varchar(255) NOT NULL DEFAULT '',
  `tiempo` int(10) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `fecha_registro` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `estados` (
  `id_edo` int(11) NOT NULL,
  `clave` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'Cve_Ent - Clave de la entidad',
  `nombre` varchar(40) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'Nom_Ent  - Nombre de la entidad',
  `abrev` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'Nom_Abr - Nombre abreviado de la entidad',
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `estado_nac` (
  `id_edo_nac` int(11) NOT NULL,
  `clave_nac` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Cve_Ent - Clave de la entidad',
  `nom_est_nac` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Nom_Ent  - Nombre de la entidad',
  `abrev_nac` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Nom_Abr - Nombre abreviado de la entidad',
  `activo_nac` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `eva` (
  `id_eva` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_reporte` date NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `hora_eva` time NOT NULL,
  `eseva` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `expired` (
  `exp_id` int(11) NOT NULL,
  `exp_itemName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `exp_itemPrice` float DEFAULT NULL,
  `exp_itemQty` int(11) DEFAULT NULL,
  `exp_expiredDate` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `glasgow_o` (
  `id_gla` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha_reporte` date NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `apecular` text NOT NULL,
  `rmotora` text NOT NULL,
  `rverbal` text NOT NULL,
  `hora_glas` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `glic_ca` (
  `id_glc` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_reporte` date NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `hora_g` time NOT NULL,
  `valor` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `glic_enf_quir` (
  `id_glic` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL DEFAULT 0,
  `id_usua` int(10) NOT NULL DEFAULT 0,
  `mg` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `hora` time NOT NULL DEFAULT '00:00:00',
  `fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `gpclinica` (
  `id_gpc` int(11) NOT NULL,
  `link` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cve_gpc` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `gpc` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `historial_salidas` (
  `id_salida` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `stock_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `tipo_salida` varchar(50) NOT NULL,
  `referencia` varchar(255) DEFAULT NULL,
  `fecha` datetime NOT NULL,
  `id_usuario` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historial completo de salidas incluyendo ventas al público, vales de farmacia y devoluciones';

CREATE TABLE `hprog_quir` (
  `id_hpq` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `tipo_cir` text NOT NULL,
  `fecha_sol` date NOT NULL,
  `hora_sol` time NOT NULL,
  `hb` text NOT NULL,
  `ht` text NOT NULL,
  `persona` text NOT NULL,
  `tiempo_estimado` text NOT NULL,
  `matye` text NOT NULL,
  `ope_proyectada` text NOT NULL,
  `est_transo` text NOT NULL,
  `diag_preop` text NOT NULL,
  `d_posto` text NOT NULL,
  `ope_realizada` text NOT NULL,
  `cirujano` text NOT NULL,
  `anest` text NOT NULL,
  `tipo_ane` text NOT NULL,
  `tip_sangre` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `iden_recnac` (
  `id_rec_nac` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fechab` date DEFAULT NULL,
  `horab` varchar(50) DEFAULT '',
  `tempb` varchar(50) DEFAULT '',
  `pulsob` varchar(50) DEFAULT '',
  `respb` varchar(50) DEFAULT '',
  `sistb` varchar(50) DEFAULT '',
  `diastb` varchar(50) DEFAULT '',
  `caidab` varchar(50) DEFAULT '',
  `dolorb` varchar(50) DEFAULT '',
  `sondab` varchar(50) DEFAULT '',
  `edoconb` varchar(50) DEFAULT '',
  `dietab` varchar(50) DEFAULT '',
  `glucocab` varchar(50) DEFAULT '',
  `glucob` varchar(50) DEFAULT '',
  `insulinab` varchar(50) DEFAULT '',
  `canalizab` varchar(50) DEFAULT '',
  `solparenb` text DEFAULT (''),
  `solparb` varchar(50) DEFAULT '',
  `ingmedb` varchar(50) DEFAULT '',
  `viaoralb` varchar(50) DEFAULT '',
  `otrosb` varchar(50) DEFAULT '',
  `formb` varchar(50) DEFAULT '',
  `ingtotb` varchar(50) DEFAULT '',
  `diuresisb` varchar(50) DEFAULT '',
  `evacuab` varchar(50) DEFAULT '',
  `vomitob` varchar(50) DEFAULT '',
  `canalb` varchar(50) DEFAULT '',
  `perinsenb` varchar(50) DEFAULT '',
  `egtotb` varchar(50) DEFAULT '',
  `baltotb` varchar(50) DEFAULT '',
  `cuideb` varchar(100) DEFAULT '',
  `noteb` varchar(1000) DEFAULT '',
  `fechasistb` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `edad` int(11) NOT NULL,
  `gen` int(11) NOT NULL,
  `dico` int(11) NOT NULL,
  `deter` int(11) NOT NULL,
  `facam` int(11) NOT NULL,
  `cirose` int(11) NOT NULL,
  `medicac` int(11) NOT NULL,
  `tot` int(11) NOT NULL,
  `turno` varchar(50) NOT NULL,
  `apellidos` text NOT NULL,
  `nombremadre` text NOT NULL,
  `fecnac` date NOT NULL,
  `horanac` varchar(50) NOT NULL,
  `sexo` varchar(50) NOT NULL,
  `peso` varchar(25) NOT NULL,
  `talla` varchar(25) NOT NULL,
  `pie` text NOT NULL,
  `apgar` text NOT NULL,
  `silverman` text NOT NULL,
  `capurro` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `img_sistema` (
  `id_simg` int(11) NOT NULL,
  `img_base` longblob NOT NULL,
  `img_ipdf` longblob NOT NULL,
  `img_cpdf` longblob NOT NULL,
  `img_dpdf` longblob NOT NULL,
  `img_cuerpo` longblob NOT NULL,
  `nombre` varchar(250) NOT NULL,
  `codigo_qa` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `incineracion` (
  `id_in` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_inc` datetime NOT NULL,
  `amp` varchar(255) NOT NULL,
  `fechade` date NOT NULL,
  `aceptan` varchar(255) NOT NULL,
  `tesuno` varchar(255) NOT NULL,
  `tesdos` varchar(255) NOT NULL,
  `vobo` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `ine` (
  `id_ine` int(10) NOT NULL,
  `id_exp` int(10) NOT NULL,
  `img_inef` longblob NOT NULL,
  `img_inet` longblob NOT NULL,
  `img_inefr` longblob NOT NULL,
  `img_inetr` longblob NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `inegi` (
  `id_inegi` int(10) NOT NULL,
  `diag_inegi` varchar(1000) NOT NULL,
  `cie10` varchar(300) NOT NULL,
  `id_desp` varchar(3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `ingresos_anest` (
  `id_ing_anest` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `horaa` varchar(50) NOT NULL,
  `descripcion` varchar(200) NOT NULL,
  `cantidad` varchar(50) NOT NULL,
  `fecha` date NOT NULL,
  `turno` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `ingresos_quir` (
  `id` int(11) NOT NULL,
  `id_usua` text NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `tipo` varchar(20) NOT NULL,
  `soluciones` text NOT NULL,
  `hora` varchar(10) NOT NULL,
  `volumen` varchar(10) NOT NULL,
  `fecha_registro` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `ing_enf_quir` (
  `id_ing` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `hora` varchar(50) NOT NULL,
  `des` varchar(50) NOT NULL DEFAULT '',
  `cantidad` varchar(50) NOT NULL DEFAULT '',
  `fecha` date NOT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `neonato` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `ing_enf_ter` (
  `id_ing_ter` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `hora` varchar(50) NOT NULL,
  `des` varchar(50) NOT NULL,
  `cantidad` varchar(50) NOT NULL,
  `fecha` date NOT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `ins_enf_quir` (
  `id_ins` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `dosis` varchar(50) NOT NULL DEFAULT '',
  `via` varchar(50) NOT NULL DEFAULT '',
  `hora` time NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `irrigacion` (
  `id_irrigacion` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `fecha_reporte` date NOT NULL,
  `bolsa` varchar(10) NOT NULL,
  `solucion` varchar(100) NOT NULL,
  `hora_entrada` time NOT NULL,
  `hora_salida` time NOT NULL,
  `vol_entrada` text NOT NULL,
  `vol_salida` text NOT NULL,
  `balance` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `item` (
  `item_id` int(11) NOT NULL,
  `item_code` varchar(50) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `item_grams` varchar(250) NOT NULL,
  `item_cost` double(10,2) NOT NULL,
  `item_price` double(10,2) NOT NULL,
  `item_price2` double(10,2) NOT NULL,
  `item_price3` double(10,2) NOT NULL,
  `item_price4` double(10,2) NOT NULL,
  `item_type_id` int(11) NOT NULL,
  `controlado` varchar(2) NOT NULL,
  `item_min` int(10) NOT NULL DEFAULT 0,
  `item_max` int(10) NOT NULL DEFAULT 0,
  `reorden` int(10) NOT NULL,
  `tip_insumo` varchar(350) NOT NULL,
  `item_brand` varchar(350) NOT NULL,
  `grupo` varchar(350) NOT NULL,
  `codigo_sat` varchar(50) NOT NULL,
  `c_cveuni` varchar(100) NOT NULL,
  `c_nombre` varchar(100) NOT NULL,
  `activo` varchar(2) NOT NULL DEFAULT 'SI'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `item_type` (
  `item_type_id` int(11) NOT NULL,
  `item_type_desc` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `liquidos_quir` (
  `id_liquidos` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `liquidos` varchar(50) NOT NULL,
  `hora` time NOT NULL,
  `volumen` varchar(255) NOT NULL,
  `fecha_registro` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `lista_manten` (
  `id_hman` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `habitacion` varchar(5) NOT NULL,
  `fecha` datetime NOT NULL,
  `estatus` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `mantenimiento` (
  `id_man` int(11) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `area` varchar(100) NOT NULL,
  `cama` int(5) NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `t_limpieza` varchar(50) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `tazawc` varchar(20) NOT NULL,
  `tv` varchar(20) NOT NULL,
  `asientowc` varchar(20) NOT NULL,
  `deco` varchar(20) NOT NULL,
  `flux` varchar(20) NOT NULL,
  `gabb` varchar(20) NOT NULL,
  `ovame` varchar(20) NOT NULL,
  `canasr` varchar(20) NOT NULL,
  `coltarj` varchar(20) NOT NULL,
  `botbas` varchar(20) NOT NULL,
  `mangc` varchar(20) NOT NULL,
  `sofacama` varchar(20) NOT NULL,
  `llmez` varchar(20) NOT NULL,
  `pers` varchar(20) NOT NULL,
  `cespol` varchar(20) NOT NULL,
  `espejo` varchar(20) NOT NULL,
  `regaderab` varchar(20) NOT NULL,
  `cahm` varchar(20) NOT NULL,
  `coldere` varchar(20) NOT NULL,
  `pint` varchar(20) NOT NULL,
  `apagador` varchar(20) NOT NULL,
  `paredes` varchar(20) NOT NULL,
  `contpb` varchar(20) NOT NULL,
  `zoclo` varchar(20) NOT NULL,
  `contpr` varchar(20) NOT NULL,
  `perchero` varchar(20) NOT NULL,
  `contpn` varchar(20) NOT NULL,
  `puertass` varchar(20) NOT NULL,
  `lampdgab` varchar(20) NOT NULL,
  `chapp` varchar(20) NOT NULL,
  `focohab` varchar(20) NOT NULL,
  `venta` varchar(20) NOT NULL,
  `focobaño` varchar(20) NOT NULL,
  `tomoxi` varchar(20) NOT NULL,
  `tomai` varchar(20) NOT NULL,
  `botp` varchar(20) NOT NULL,
  `bac` varchar(20) NOT NULL,
  `seguropac` varchar(20) NOT NULL,
  `observaciones` mediumtext NOT NULL,
  `realizado` varchar(2) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_egreso` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `material_ceye` (
  `material_id` int(11) NOT NULL,
  `material_codigo` varchar(35) NOT NULL,
  `material_nombre` varchar(100) NOT NULL,
  `material_contenido` varchar(250) NOT NULL,
  `item_cost` double(10,2) NOT NULL,
  `material_precio` double(10,2) DEFAULT NULL,
  `material_precio2` double(10,2) NOT NULL,
  `material_precio3` double(10,2) NOT NULL,
  `material_precio4` double(10,2) NOT NULL,
  `material_tipo` int(11) DEFAULT NULL,
  `material_controlado` varchar(2) NOT NULL,
  `item_min` int(10) NOT NULL DEFAULT 0,
  `item_max` int(10) NOT NULL DEFAULT 0,
  `tip_insumo` varchar(350) NOT NULL,
  `material_fabricante` varchar(350) NOT NULL,
  `grupo` varchar(350) NOT NULL,
  `codigo_sat` varchar(50) NOT NULL,
  `c_cveuni` varchar(100) NOT NULL,
  `c_nombre` varchar(100) NOT NULL,
  `activo` varchar(2) NOT NULL DEFAULT 'SI'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `medicamentos_ceye` (
  `id_medceye` int(10) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `id_atencion` int(10) NOT NULL DEFAULT 0,
  `id_usua` int(10) NOT NULL DEFAULT 0,
  `dosis` varchar(255) NOT NULL DEFAULT '',
  `material_id` int(11) NOT NULL DEFAULT 0,
  `mat_nom` varchar(255) NOT NULL DEFAULT '',
  `via` varchar(255) NOT NULL DEFAULT '',
  `frecuencia` varchar(255) NOT NULL DEFAULT '',
  `cantidad` int(10) NOT NULL DEFAULT 0,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `Nombre` varchar(100) NOT NULL,
  `unimed` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `medica_enf` (
  `id_med_reg` int(11) NOT NULL,
  `id_atencion` int(11) DEFAULT NULL,
  `fecha_mat` date NOT NULL,
  `hora_mat` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `turno` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `medicam_mat` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dosis_mat` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `unimed` text NOT NULL,
  `via_mat` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `frec_mat` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `horario_mat` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `id_usua` int(11) DEFAULT NULL,
  `enf_fecha` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `tipo` varchar(25) NOT NULL,
  `otro` varchar(255) NOT NULL,
  `neonato` varchar(2) NOT NULL,
  `cantidad` varchar(10) NOT NULL,
  `surtido` varchar(2) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `material_id` int(11) NOT NULL,
  `material` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `medica_recnac` (
  `id_med_recnac` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `horanac` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `medicab` varchar(500) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dosisb` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `viab` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `medica_trans` (
  `id_mtrans` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `turno` text NOT NULL,
  `medicamento` text NOT NULL,
  `dosis` text NOT NULL,
  `unimed` text NOT NULL,
  `via` text NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `otro` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `merma_ceye` (
  `id_merma` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `merma_qty` int(11) NOT NULL,
  `merma_fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_usua` int(10) NOT NULL,
  `motivo` varchar(2000) NOT NULL,
  `paciente` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `merma_farma` (
  `id_merma` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `merma_qty` int(11) NOT NULL,
  `merma_fecha` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_usua` int(10) NOT NULL,
  `motivo` varchar(2000) NOT NULL,
  `paciente` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `monitoreo_sust` (
  `id_mon_s` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `hora` varchar(10) NOT NULL,
  `tipo` varchar(100) NOT NULL,
  `cantidad` varchar(50) NOT NULL,
  `obs` text NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `fecha` date NOT NULL,
  `ter` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `mp` (
  `id_mp` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_mp` datetime NOT NULL,
  `acto` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `reporte` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `agencia` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `persona` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `municipios` (
  `id_mun` int(11) NOT NULL,
  `estado_id` int(11) NOT NULL COMMENT 'Relación con estados.id',
  `clave` varchar(3) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'Cve_Mun – Clave del municipio',
  `nombre_m` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'Nom_Mun – Nombre del municipio',
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `nota_enf_hosp` (
  `id_nota_enf` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora` varchar(5) NOT NULL,
  `turno` varchar(20) NOT NULL,
  `notaenf` text NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_registro` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `nota_enf_obs` (
  `id_enf_obs` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora` varchar(10) NOT NULL,
  `turno` varchar(50) NOT NULL,
  `notaenf` text NOT NULL,
  `cuidenf` text NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_registro` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `nota_enf_ter` (
  `id_nota_ter` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora` varchar(5) NOT NULL,
  `turno` varchar(20) NOT NULL,
  `nota` text NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha_registro` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `nota_posparto` (
  `id_notpos` int(11) NOT NULL,
  `fecha_nu` datetime NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `problema` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `subjetivo` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `objetivo` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `analisis` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `plan` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `px` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `guia` varchar(1200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `edosalud` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `id_usua` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `notificaciones_imagen` (
  `not_id` int(50) NOT NULL,
  `id_atencion` int(11) DEFAULT NULL,
  `habitacion` varchar(50) DEFAULT NULL,
  `fecha_ord` datetime DEFAULT NULL,
  `id_usua` int(50) DEFAULT NULL,
  `sol_estudios` varchar(1200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `realizado` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'NO',
  `resultado` longblob DEFAULT NULL,
  `link` varchar(255) NOT NULL,
  `resultadopdf` longblob NOT NULL,
  `fecha_resul` datetime DEFAULT NULL,
  `id_usua_resul` int(50) DEFAULT NULL,
  `interpretacion` longblob NOT NULL,
  `det_imagen` varchar(1200) NOT NULL,
  `interpretado` varchar(2) NOT NULL,
  `activo` varchar(2) NOT NULL DEFAULT 'SI'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `notificaciones_labo` (
  `not_id` int(50) NOT NULL,
  `id_atencion` int(11) DEFAULT NULL,
  `habitacion` varchar(50) DEFAULT NULL,
  `fecha_ord` datetime DEFAULT NULL,
  `id_usua` int(50) DEFAULT NULL,
  `sol_estudios` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `realizado` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'NO',
  `resultado` longblob DEFAULT NULL,
  `fecha_resul` datetime DEFAULT NULL,
  `id_usua_resul` int(50) DEFAULT NULL,
  `det_labo` varchar(1200) NOT NULL,
  `activo` varchar(2) NOT NULL DEFAULT 'SI'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `notificaciones_pato` (
  `id_notp` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `p_medico` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dispo_p` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `diagyodc` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `p_anato` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tipo_de_i` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `sitio_ob` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `estudios_obser` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `fech_estno` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `realizado` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT 'NO',
  `resultado` longblob NOT NULL,
  `fecha_resul` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_usua_resul` int(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `notificaciones_sangre` (
  `not_id` int(50) NOT NULL,
  `id_atencion` int(11) DEFAULT NULL,
  `habitacion` int(50) DEFAULT NULL,
  `fecha_ord` timestamp NULL DEFAULT NULL,
  `id_usua` int(50) DEFAULT NULL,
  `sol_sangre` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `realizado` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'NO',
  `resultado` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `fecha_resul` timestamp NULL DEFAULT NULL,
  `id_usua_resul` int(50) DEFAULT NULL,
  `det_sang` varchar(1200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `paciente` (
  `Id_exp` int(18) NOT NULL,
  `curp` varchar(18) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `papell` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sapell` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom_pac` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecnac` date NOT NULL,
  `edad` varchar(15) NOT NULL,
  `id_edo_nac` int(11) NOT NULL,
  `sexo` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tip_san` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nac` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_edo` int(11) NOT NULL,
  `id_mun` int(11) NOT NULL,
  `loc` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `dir` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ocup` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tel` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `fecha` datetime NOT NULL,
  `h_clinica` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NO',
  `religion` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `l_indigena` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `edociv` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `resp` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `paren` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tel_resp` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `dom_resp` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `INE` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NO',
  `p_activo` varchar(2) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'SI',
  `folio` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `pago_serv` (
  `pago_id` int(10) NOT NULL,
  `id_pac` int(10) NOT NULL DEFAULT 0,
  `nombre` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `id_serv` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `servicio` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `cantidad` int(10) NOT NULL DEFAULT 0,
  `precio` double(10,2) NOT NULL DEFAULT 0.00,
  `fecha` datetime NOT NULL,
  `activo` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT 'SI',
  `usuario` int(10) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `stock_id_almacen` int(11) DEFAULT NULL,
  `subtotal` double(10,2) NOT NULL,
  `iva` double(10,2) NOT NULL,
  `total` double(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `paquetes_ceye` (
  `id_paquete` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `material_id` int(11) NOT NULL,
  `cantidad` int(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `paquetes_labo` (
  `id_paquete` int(11) NOT NULL,
  `clave` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nombre` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `estudio_id` int(50) NOT NULL,
  `cantidad` int(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `partograma` (
  `id_partograma` int(10) UNSIGNED NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `fecha` datetime NOT NULL,
  `gestas` int(10) NOT NULL,
  `f_ucesarea` date NOT NULL,
  `partos` int(10) NOT NULL,
  `cesareas` int(10) NOT NULL,
  `abortos` int(10) NOT NULL,
  `fur` date NOT NULL,
  `no_hijos` int(10) NOT NULL,
  `malformaciones` int(10) NOT NULL,
  `fpp` date NOT NULL,
  `sem_gestacion` int(10) NOT NULL,
  `no_consultas` int(10) NOT NULL,
  `c_perinatal` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `unidad` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `lab_prev_rec` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `comp_emb_act` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `tratamiento` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `c_uterina` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `sang_tv` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `inicio_fecha` date NOT NULL,
  `inicio_hora` time NOT NULL,
  `rpm` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `fecha_rpm` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `hora_rpm` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `no_consul_urg` int(10) NOT NULL,
  `mot_fetal` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `dism` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `nl` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `p_sistolica` int(5) NOT NULL,
  `p_diastolica` int(5) NOT NULL,
  `temp` int(3) NOT NULL,
  `fc` int(3) NOT NULL,
  `fr` int(3) NOT NULL,
  `edema` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `alt_utero` int(2) NOT NULL,
  `fcf` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ritmo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `t_uterino` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `memb_int` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `rotas` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `asp_la` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `cervix` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `dilatacion` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `presentacion` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `pelvis` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `util` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `n_util` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `imp_diag` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `p_trat` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `id_usua` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `presupuesto` (
  `id_presupuesto` int(10) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_pac` int(1) NOT NULL DEFAULT 0,
  `nombre` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `id_serv` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `servicio` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `cantidad` int(10) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `pserv` (
  `id_pac` int(10) NOT NULL,
  `nombre` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `fecha` datetime NOT NULL,
  `usuario` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `activo` varchar(2) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT 'SI',
  `tipo` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `aseg` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `receta` (
  `id_rec` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `alerg` varchar(50) NOT NULL,
  `receta` text NOT NULL DEFAULT (''),
  `medi` varchar(100) NOT NULL,
  `reg_ssa` varchar(50) NOT NULL DEFAULT '',
  `fecha_r_hosp` timestamp NOT NULL DEFAULT current_timestamp(),
  `fec_pcita` date NOT NULL,
  `hor_pcita` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `recetaurgen` (
  `id_rec_urgen` int(11) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `alergias` varchar(50) NOT NULL,
  `especialidad` varchar(100) NOT NULL,
  `detesp` varchar(100) NOT NULL,
  `receta_urgen` text NOT NULL,
  `med` varchar(100) NOT NULL,
  `reg_ssa_urgen` varchar(50) NOT NULL,
  `fecha_recurgen` timestamp NOT NULL DEFAULT current_timestamp(),
  `fec_pcita` date NOT NULL,
  `hor_pcita` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `receta_ambulatoria` (
  `id_rec_amb` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecha` datetime NOT NULL,
  `nombre_rec` varchar(60) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `papell_rec` varchar(60) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `sapell_rec` varchar(60) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `fecnac_rec` date NOT NULL,
  `edad` varchar(20) NOT NULL,
  `sexo_rec` varchar(30) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `especialidad` varchar(100) NOT NULL,
  `detesp` varchar(100) NOT NULL,
  `alerg_rec` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '',
  `receta_rec` varchar(2000) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `med_rec` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `reg_ssa_rec` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT '',
  `aseguradora` varchar(50) NOT NULL,
  `pagado` varchar(2) NOT NULL DEFAULT 'NO',
  `resumen_clin` varchar(2000) NOT NULL,
  `fec_pcita` datetime NOT NULL,
  `problema` varchar(1200) NOT NULL,
  `subjetivo` varchar(1200) NOT NULL,
  `objetivo` varchar(1200) NOT NULL,
  `analisis` varchar(1200) NOT NULL,
  `plan` varchar(1200) NOT NULL,
  `px` varchar(1200) NOT NULL,
  `p_sistolica` int(10) NOT NULL,
  `p_diastolica` int(10) NOT NULL,
  `f_card` int(10) NOT NULL,
  `f_resp` int(10) NOT NULL,
  `temp` double(10,1) NOT NULL,
  `sat_oxigeno` double(10,2) NOT NULL,
  `peso` double(5,2) NOT NULL,
  `talla` double(10,2) NOT NULL,
  `med_cont` varchar(2500) NOT NULL,
  `sol_labo` varchar(80) NOT NULL DEFAULT 'NINGUNO',
  `sol_img` varchar(80) NOT NULL DEFAULT 'NINGUNO',
  `telefono` varchar(10) NOT NULL,
  `localidad` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `recu` (
  `id_recu` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `not_recu` mediumtext NOT NULL,
  `text_fecha` date NOT NULL,
  `viapar` time NOT NULL,
  `hemod` varchar(20) NOT NULL,
  `egotro` varchar(20) NOT NULL,
  `diu` varchar(20) NOT NULL,
  `eva` varchar(20) NOT NULL,
  `sang` varchar(20) NOT NULL,
  `vom` varchar(20) NOT NULL,
  `aspboc` varchar(20) NOT NULL,
  `gast` varchar(20) NOT NULL,
  `dren` varchar(20) NOT NULL,
  `otros` varchar(20) NOT NULL,
  `egpar_t` varchar(20) NOT NULL,
  `inicio_cir` time NOT NULL,
  `asepsia` varchar(20) NOT NULL,
  `imagen` text NOT NULL,
  `incidentes` text NOT NULL,
  `piezas` text NOT NULL,
  `ter_cir` text DEFAULT NULL,
  `cirujano` varchar(255) NOT NULL,
  `anestesiologo` varchar(255) NOT NULL,
  `instrumentista` varchar(255) NOT NULL,
  `circulante` varchar(10) NOT NULL,
  `p_a` varchar(255) NOT NULL,
  `s_a` varchar(255) NOT NULL,
  `t_a` varchar(255) NOT NULL,
  `trauma` varchar(255) NOT NULL,
  `neuro` varchar(255) NOT NULL,
  `maxi` varchar(255) NOT NULL,
  `gastro` varchar(255) NOT NULL,
  `onco` varchar(255) NOT NULL,
  `gine` varchar(255) NOT NULL,
  `bari` varchar(255) NOT NULL,
  `id_usua2` int(11) NOT NULL,
  `sala` text NOT NULL,
  `circulante2` text NOT NULL,
  `circulante3` text NOT NULL,
  `nociru` varchar(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `reg_usuarios` (
  `id_usua` int(18) NOT NULL,
  `curp_u` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `papell` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sapell` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecnac` date NOT NULL,
  `mat` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cedp` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `cargp` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tel` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `email` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pre` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pass` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_rol` int(2) NOT NULL,
  `univ` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `img_perfil` longblob NOT NULL DEFAULT ('medicodefault.jpg'),
  `firma` longblob NOT NULL,
  `u_activo` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SI',
  `usuario` varchar(50) NOT NULL,
  `tip_sangre` enum('0 RH(-)','O RH(+)','A RH(-)','A RH(+)','B RH(-)','B RH(+)','AB RH(-)','AB RH (+)','No especificado') NOT NULL,
  `alergias` varchar(100) NOT NULL,
  `padecimientos` varchar(100) NOT NULL,
  `tel_emergencia` varchar(12) NOT NULL,
  `qr_codigo` varchar(40) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `resumen_clinico` (
  `id_resum` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `resum_clinico` longtext NOT NULL,
  `fecha` datetime NOT NULL,
  `id_usua` int(10) NOT NULL,
  `guia` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `rol` (
  `id_rol` int(2) NOT NULL,
  `rol` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `sales` (
  `sales_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_code` varchar(50) DEFAULT NULL,
  `generic_name` varchar(50) DEFAULT NULL,
  `brand` varchar(50) DEFAULT NULL,
  `gram` varchar(50) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `surtido` int(11) NOT NULL,
  `price` float DEFAULT NULL,
  `date_sold` datetime DEFAULT NULL,
  `paciente` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `solicita` varchar(100) NOT NULL,
  `fecha_solicitud` datetime NOT NULL,
  `activo` varchar(2) NOT NULL DEFAULT 'SI',
  `item_cost` double(10,2) NOT NULL,
  `motivo` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `sales_ceye` (
  `sales_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_code` varchar(50) DEFAULT NULL,
  `generic_name` varchar(50) DEFAULT NULL,
  `brand` varchar(50) DEFAULT NULL,
  `gram` varchar(50) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `surtido` int(11) NOT NULL,
  `price` double(10,2) DEFAULT NULL,
  `date_sold` datetime DEFAULT NULL,
  `paciente` int(10) DEFAULT NULL,
  `id_usua` int(10) NOT NULL,
  `solicita` varchar(100) NOT NULL,
  `fecha_solicitud` datetime NOT NULL,
  `devolver` int(11) NOT NULL,
  `confirmar` varchar(2) NOT NULL DEFAULT 'NO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `seg_modulos` (
  `id_modulo` int(11) NOT NULL,
  `clave` varchar(40) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `icono` varchar(40) NOT NULL DEFAULT 'fa-folder',
  `orden` int(11) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seg_permisos` (
  `id_permiso` int(11) NOT NULL,
  `clave` varchar(60) NOT NULL,
  `id_modulo` int(11) NOT NULL,
  `submenu` varchar(80) DEFAULT NULL,
  `nombre` varchar(120) NOT NULL,
  `ruta` varchar(255) NOT NULL COMMENT 'Ruta desde la raíz del sistema, sin ../',
  `icono` varchar(40) NOT NULL DEFAULT 'fa-circle-o',
  `orden` int(11) NOT NULL DEFAULT 0,
  `contexto` varchar(10) NOT NULL DEFAULT '',
  `en_menu` tinyint(1) NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `origen` varchar(160) DEFAULT NULL COMMENT 'Menú del que se extrajo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seg_rol_config` (
  `id_rol` int(2) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `menu_inicio` varchar(255) DEFAULT NULL COMMENT 'Ruta desde la raíz a la que entra el rol',
  `acceso_total` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = ve todo sin importar la matriz',
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seg_rol_permiso` (
  `id_rol` int(2) NOT NULL,
  `id_permiso` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seg_usuario_permiso` (
  `id_usua` int(18) NOT NULL,
  `id_permiso` int(11) NOT NULL,
  `tipo` enum('permitir','denegar') NOT NULL DEFAULT 'permitir'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `service_type` (
  `ser_type_id` int(11) NOT NULL,
  `ser_type_desc` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `servicios_generales` (
  `id_sgen` int(11) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `area` varchar(100) NOT NULL,
  `cama` int(5) NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `t_cama` varchar(50) NOT NULL,
  `t_limpieza` varchar(50) NOT NULL,
  `lcama` varchar(2) NOT NULL,
  `lcolchon` varchar(2) NOT NULL,
  `lcortina` varchar(2) NOT NULL,
  `lburo` varchar(2) NOT NULL,
  `lmesapuente` varchar(2) NOT NULL,
  `lcabecera` varchar(2) NOT NULL,
  `pisos` varchar(2) NOT NULL,
  `nose` varchar(2) NOT NULL,
  `lbaños` varchar(2) NOT NULL,
  `cancel` varchar(2) NOT NULL,
  `lavabos` varchar(2) NOT NULL,
  `ljabo` varchar(2) NOT NULL,
  `cortinas` varchar(2) NOT NULL,
  `tripie` varchar(2) NOT NULL,
  `otoscopio` varchar(2) NOT NULL,
  `tomoxig` varchar(2) NOT NULL,
  `tomaire` varchar(2) NOT NULL,
  `seguropac` varchar(2) NOT NULL DEFAULT 'Si',
  `observaciones` text NOT NULL,
  `realizado` varchar(2) NOT NULL DEFAULT 'No',
  `id_usua` int(11) NOT NULL,
  `fecha_egreso` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `signos_anest` (
  `id_sig_an` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `fecha_anest` date NOT NULL,
  `sist_mat` int(5) NOT NULL,
  `diast_mat` int(5) NOT NULL,
  `freccard_mat` int(5) NOT NULL,
  `p_an` time NOT NULL,
  `p_op` time NOT NULL,
  `fin_an` time NOT NULL,
  `temp` double(4,1) NOT NULL,
  `id_usua` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `signos_vitales` (
  `id_sig` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `fecha` date NOT NULL,
  `p_sistol` varchar(5) DEFAULT NULL,
  `p_diastol` varchar(5) DEFAULT NULL,
  `fcard` varchar(5) DEFAULT NULL,
  `fresp` varchar(5) DEFAULT NULL,
  `temper` varchar(5) DEFAULT NULL,
  `satoxi` varchar(5) DEFAULT NULL,
  `peso` double(5,1) DEFAULT NULL,
  `talla` double(5,2) DEFAULT NULL,
  `niv_dolor` varchar(5) DEFAULT NULL,
  `tam` varchar(5) DEFAULT NULL,
  `hora` varchar(2) DEFAULT NULL,
  `tipo` varchar(50) NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `neonato` varchar(2) NOT NULL,
  `fcardf` varchar(5) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `solicitud_interv_quir` (
  `id_soliq` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `id_usua` int(10) NOT NULL,
  `tipo_intervenciony` varchar(50) NOT NULL,
  `fechay` date NOT NULL,
  `hora_solicitudy` time NOT NULL,
  `intervencion_soly` varchar(100) NOT NULL,
  `diag_preopy` varchar(255) NOT NULL,
  `cirugia_progy` varchar(250) NOT NULL,
  `quirofanoy` varchar(50) NOT NULL,
  `reservay` varchar(50) NOT NULL,
  `localy` varchar(50) NOT NULL,
  `regionaly` varchar(50) NOT NULL,
  `generaly` varchar(50) NOT NULL,
  `hby` varchar(50) NOT NULL,
  `htoy` varchar(50) NOT NULL,
  `pesoy` varchar(50) NOT NULL,
  `tipo_sangrey` varchar(50) NOT NULL,
  `inst_necesarioy` varchar(255) NOT NULL,
  `medmat_necesarioy` varchar(255) NOT NULL,
  `nom_jefe_servy` varchar(255) NOT NULL,
  `fecha_progray` date NOT NULL,
  `hora_progray` time NOT NULL,
  `salay` varchar(50) NOT NULL,
  `intervencion_quiry` varchar(100) NOT NULL,
  `inicioy` time NOT NULL,
  `terminoy` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `sol_enf` (
  `id_sol_enf` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `tipo` varchar(25) NOT NULL,
  `hora_i` time NOT NULL,
  `hora_t` time NOT NULL,
  `sol` varchar(255) NOT NULL,
  `tcate` varchar(255) NOT NULL,
  `sitio` varchar(255) NOT NULL,
  `vol` varchar(255) NOT NULL,
  `sol_fecha` date NOT NULL,
  `pvc` varchar(255) NOT NULL,
  `fecha_registro` datetime NOT NULL,
  `fecha_termino` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `stock` (
  `stock_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `stock_inicial` int(12) NOT NULL,
  `stock_qty` int(12) DEFAULT NULL,
  `stock_entradas` int(12) NOT NULL,
  `stock_salidas` int(12) NOT NULL,
  `stock_devoluciones` int(12) NOT NULL,
  `stock_added` datetime DEFAULT current_timestamp(),
  `id_usua` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `stock_ceye` (
  `stock_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `stock_inicial` int(12) NOT NULL,
  `stock_qty` int(12) DEFAULT NULL,
  `stock_entradas` int(12) NOT NULL,
  `stock_salidas` int(12) NOT NULL,
  `stock_devoluciones` int(12) NOT NULL,
  `stock_added` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_usua` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `textiles` (
  `id` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `mat` varchar(50) NOT NULL,
  `inicio` varchar(100) NOT NULL,
  `dentro` varchar(100) NOT NULL,
  `fuera` varchar(100) NOT NULL,
  `total` varchar(100) NOT NULL,
  `text_fecha` datetime NOT NULL,
  `id_usua` text NOT NULL,
  `fechare` date NOT NULL,
  `id_usua2` text NOT NULL,
  `iniciototal` varchar(10) NOT NULL,
  `cirugia` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `triage` (
  `id_triage` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `p_sistolica` int(5) NOT NULL,
  `p_diastolica` int(5) NOT NULL,
  `f_card` int(5) NOT NULL,
  `f_resp` int(5) NOT NULL,
  `temp` double(4,1) NOT NULL DEFAULT 0.0,
  `sat_oxigeno` int(5) NOT NULL,
  `peso` double(5,1) NOT NULL,
  `talla` double(5,2) NOT NULL,
  `niv_dolor` int(2) NOT NULL,
  `diab` varchar(2) NOT NULL DEFAULT 'NO',
  `h_arterial` varchar(2) NOT NULL DEFAULT 'NO',
  `enf_card_pulm` varchar(2) NOT NULL DEFAULT 'NO',
  `cancer` varchar(2) NOT NULL DEFAULT 'NO',
  `emb` varchar(2) NOT NULL DEFAULT 'NO',
  `otro` text NOT NULL DEFAULT ('NO'),
  `val_total` int(2) NOT NULL,
  `edo_clin` varchar(1200) NOT NULL,
  `imp_diag` varchar(1200) NOT NULL,
  `urgencia` varchar(30) NOT NULL,
  `fecha_t` datetime NOT NULL,
  `destino` varchar(50) NOT NULL,
  `id_usua` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `u_toco_cir` (
  `id_toco_cir` int(10) NOT NULL,
  `id_atencion` int(10) NOT NULL,
  `fecha` datetime NOT NULL,
  `frec_car` int(3) NOT NULL,
  `frec_car_fet` int(3) NOT NULL,
  `contracciones` int(5) NOT NULL,
  `mu_oxitocina` int(5) NOT NULL,
  `p_sistolica` int(5) NOT NULL,
  `p_diastolica` int(5) NOT NULL,
  `pulso` int(5) NOT NULL,
  `temp` int(5) NOT NULL,
  `dilatacion` int(2) NOT NULL,
  `a_presentacion` varchar(2) NOT NULL,
  `id_usua` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `val_dolor` (
  `id_val` int(11) NOT NULL,
  `id_atencion` int(11) NOT NULL,
  `id_usua` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `escu` varchar(35) NOT NULL,
  `tipo` varchar(25) NOT NULL,
  `hora_v` varchar(25) NOT NULL,
  `treinta` varchar(10) NOT NULL,
  `dosh` varchar(10) NOT NULL,
  `dosvpt` varchar(10) NOT NULL,
  `unavez` varchar(10) NOT NULL,
  `turno` varchar(10) NOT NULL,
  `val_fecha` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE `ventas_publico` (
  `id_venta` int(11) NOT NULL,
  `fecha_venta` datetime NOT NULL,
  `cliente` varchar(255) NOT NULL,
  `metodo_pago` varchar(50) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_pac` int(11) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `agenda`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `agenda_r`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `agentes_anest`
  ADD PRIMARY KEY (`id_agentes`);

ALTER TABLE `alta`
  ADD PRIMARY KEY (`id_alta`),
  ADD KEY `FK__dat_ingreso` (`id_atencion`),
  ADD KEY `FK__reg_usuarios` (`id_usua`);

ALTER TABLE `biomedica`
  ADD PRIMARY KEY (`id_bio`);

ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `cart-usuarios` (`id_usua`),
  ADD KEY `cart-item` (`item_id`),
  ADD KEY `paciente` (`paciente`);

ALTER TABLE `cart_almacen`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cart_item` (`item_id`),
  ADD KEY `id_usua` (`id_usua`),
  ADD KEY `paciente` (`paciente`);

ALTER TABLE `cart_ceye`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `cart-usuarios` (`id_usua`),
  ADD KEY `cart-item` (`material_id`) USING BTREE,
  ADD KEY `paciente` (`paciente`);

ALTER TABLE `cart_enf`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `cart-usuarios-enf` (`id_usua`),
  ADD KEY `cart-item-enf` (`item_id`),
  ADD KEY `paciente` (`paciente`);

ALTER TABLE `cart_ent_ajuste`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cart_item` (`item_id`),
  ADD KEY `id_usua` (`id_usua`);

ALTER TABLE `cart_mat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `material_id` (`material_id`),
  ADD KEY `id_usua` (`id_usua`) USING BTREE,
  ADD KEY `paciente` (`paciente`);

ALTER TABLE `cart_sal_ajuste`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cart_item` (`item_id`),
  ADD KEY `id_usua` (`id_usua`);

ALTER TABLE `cart_serv`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `cate_enf_hosp`
  ADD PRIMARY KEY (`id_cateh`);

ALTER TABLE `cate_enf_ter`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `cat_aseg`
  ADD PRIMARY KEY (`id_aseg`) USING BTREE;

ALTER TABLE `cat_camas`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `cat_diag`
  ADD PRIMARY KEY (`id_diag`);

ALTER TABLE `cat_dietas`
  ADD PRIMARY KEY (`id_dieta`) USING BTREE;

ALTER TABLE `cat_espec`
  ADD PRIMARY KEY (`id_espec`);

ALTER TABLE `cat_proc`
  ADD PRIMARY KEY (`id_proc`);

ALTER TABLE `cat_servicios`
  ADD PRIMARY KEY (`id_serv`);

ALTER TABLE `cis_enf_quir`
  ADD PRIMARY KEY (`id_cis`);

ALTER TABLE `control_ctas_reab`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_usua` (`id_usua`),
  ADD KEY `id_atencion` (`id_atencion`);

ALTER TABLE `control_enf`
  ADD PRIMARY KEY (`id_ctr`);

ALTER TABLE `cta_pagada`
  ADD PRIMARY KEY (`id_cta_pag`),
  ADD KEY `id_atencion` (`id_atencion`),
  ADD KEY `id_usua` (`id_usua`);

ALTER TABLE `cta_pagada_serv`
  ADD PRIMARY KEY (`id_cta_pag_serv`),
  ADD KEY `id_atencion` (`id_atencion`),
  ADD KEY `id_usua` (`id_usua`);

ALTER TABLE `cuentas_reporte`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `cuenta_pag`
  ADD PRIMARY KEY (`id_cta_pag`),
  ADD KEY `id_atencion` (`id_atencion`),
  ADD KEY `fecha` (`fecha`);

ALTER TABLE `dat_choque`
  ADD PRIMARY KEY (`id_nota_choque`),
  ADD KEY `fk_atencion_ch` (`id_atencion`),
  ADD KEY `fk_usua_ch` (`id_usua`);

ALTER TABLE `dat_cir_seg`
  ADD PRIMARY KEY (`id_cir_seg`),
  ADD KEY `fk_id_atencion_cir_seg` (`id_atencion`),
  ADD KEY `fk_id_usua_cir_seg` (`id_usua`);

ALTER TABLE `dat_cir_seg_amb`
  ADD PRIMARY KEY (`id_cir_seg_amb`),
  ADD KEY `fk_id_atencion_cir_seg_amb` (`id_atencion`),
  ADD KEY `fk_id_usua_cir_seg_amb` (`id_usua`);

ALTER TABLE `dat_ctapac`
  ADD PRIMARY KEY (`id_ctapac`),
  ADD KEY `FK2_id_atencion` (`id_atencion`),
  ADD KEY `cta_fec` (`cta_fec`);

ALTER TABLE `dat_c_obs`
  ADD PRIMARY KEY (`id_triage`),
  ADD KEY `id_atencion` (`id_atencion`);

ALTER TABLE `dat_c_urgen`
  ADD PRIMARY KEY (`id_c_urgen`),
  ADD KEY `fk_id_atencion_c_urge` (`id_atencion`),
  ADD KEY `fk_id_usua_c_urge` (`id_usua`);

ALTER TABLE `dat_egreso`
  ADD PRIMARY KEY (`id_egreso`),
  ADD KEY `FK_dat_egreso_dat_ingreso` (`id_atencion`),
  ADD KEY `FK_dat_egreso_reg_usuarios` (`id_usua`);

ALTER TABLE `dat_financieros`
  ADD PRIMARY KEY (`id_datfin`),
  ADD KEY `FKid_atencion_di` (`id_atencion`);

ALTER TABLE `dat_hclinica`
  ADD PRIMARY KEY (`id_hc`),
  ADD KEY `fk_hclinica_pac` (`Id_exp`),
  ADD KEY `fk_id_usua_reg_usu` (`id_usua`);

ALTER TABLE `dat_ingreso`
  ADD PRIMARY KEY (`id_atencion`),
  ADD KEY `fk_paciente` (`Id_exp`),
  ADD KEY `fk_reg_usuarios` (`id_usua`);

ALTER TABLE `dat_nevol`
  ADD PRIMARY KEY (`id_ne`),
  ADD KEY `FK_dat_nevol_dat_ingreso` (`id_atencion`);

ALTER TABLE `dat_not_ingreso`
  ADD PRIMARY KEY (`id_not_ingreso`),
  ADD KEY `fk_atencion_ingreso` (`id_atencion`),
  ADD KEY `fk_usua_ingreso` (`id_usua`);

ALTER TABLE `dat_not_inquir`
  ADD PRIMARY KEY (`id_not_inquir`),
  ADD KEY `fk_id_atencion_inquir` (`id_atencion`),
  ADD KEY `fk_id_usua_inquir` (`id_usua`);

ALTER TABLE `dat_not_inquir_amb`
  ADD PRIMARY KEY (`id_not_inquir_amb`),
  ADD KEY `fk_id_atencion_inquir_amb` (`id_atencion`),
  ADD KEY `fk_id_usua_inquir_amb` (`id_usua`);

ALTER TABLE `dat_not_inter`
  ADD PRIMARY KEY (`id_inter`),
  ADD KEY `fk_atencion_inter` (`id_atencion`),
  ADD KEY `fk_usua_inter` (`id_usua`);

ALTER TABLE `dat_not_neona`
  ADD PRIMARY KEY (`id_neona`),
  ADD KEY `fk_atencion_neon` (`id_atencion`),
  ADD KEY `fk_usua_neon` (`id_usua`);

ALTER TABLE `dat_not_nutricion`
  ADD PRIMARY KEY (`id_not_nutri`);

ALTER TABLE `dat_not_postop`
  ADD PRIMARY KEY (`id_not_postp`),
  ADD KEY `fk_id_atencion_postop` (`id_atencion`),
  ADD KEY `fk_id_usua_postop` (`id_usua`);

ALTER TABLE `dat_not_preop`
  ADD PRIMARY KEY (`id_not_preop`),
  ADD KEY `fk_id_atencion_preop` (`id_atencion`),
  ADD KEY `fk_id_usua_preop` (`id_usua`);

ALTER TABLE `dat_not_preop_amb`
  ADD PRIMARY KEY (`id_not_preop_amb`),
  ADD KEY `fk_id_atencion_preop_amb` (`id_atencion`),
  ADD KEY `fk_id_usua_preop_amb` (`id_usua`);

ALTER TABLE `dat_nurgen`
  ADD PRIMARY KEY (`id_nu`),
  ADD KEY `FK_urgen_id_atencion` (`id_atencion`);

ALTER TABLE `dat_ob`
  ADD PRIMARY KEY (`id_ob`),
  ADD KEY `fk_atencion_ob` (`id_atencion`),
  ADD KEY `fk_usua_ob` (`id_usua`);

ALTER TABLE `dat_ordenes_med`
  ADD PRIMARY KEY (`id_ord_med`),
  ADD KEY `fk_atencion_ord` (`id_atencion`),
  ADD KEY `fk_usua_ord` (`id_usua`);

ALTER TABLE `dat_peri_anest`
  ADD PRIMARY KEY (`id_peranest`),
  ADD KEY `fk_id_atencion_anest` (`id_atencion`),
  ADD KEY `fk_id_usua_anest` (`id_usua`);

ALTER TABLE `dat_peri_anest_amb`
  ADD PRIMARY KEY (`id_peranest_amb`),
  ADD KEY `fk_id_atencion_anest_amb` (`id_atencion`),
  ADD KEY `fk_id_usua_anest_amb` (`id_usua`);

ALTER TABLE `dat_post_anest`
  ADD PRIMARY KEY (`id_post_anest`),
  ADD KEY `FK_dat_post_anest_dat_ingreso` (`id_atencion`),
  ADD KEY `FK_dat_post_anest_reg_usuarios` (`id_usua`);

ALTER TABLE `dat_post_anest_amb`
  ADD PRIMARY KEY (`id_post_anest_amb`),
  ADD KEY `FK_dat_post_anest_dat_ingreso_amb` (`id_atencion`),
  ADD KEY `FK_dat_post_anest_reg_usuarios_amb` (`id_usua`);

ALTER TABLE `dat_quir_grafico`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `dat_seg_evol`
  ADD PRIMARY KEY (`id_seg_evol`),
  ADD KEY `fk_id_atencion_seg` (`id_atencion`),
  ADD KEY `fk_id_usua_seg` (`id_usua`);

ALTER TABLE `dat_seg_evol_amb`
  ADD PRIMARY KEY (`id_seg_evol_amb`),
  ADD KEY `fk_id_atencion_seg_amb` (`id_atencion`),
  ADD KEY `fk_id_usua_seg_amb` (`id_usua`);

ALTER TABLE `dat_trans_anest`
  ADD PRIMARY KEY (`id_trans_anest`),
  ADD KEY `FK_dat_trans_anest_dat_ingreso` (`id_atencion`),
  ADD KEY `FK_dat_trans_anest_reg_usuarios` (`id_usua`);

ALTER TABLE `dat_trans_anest_amb`
  ADD PRIMARY KEY (`id_trans_anest_amb`),
  ADD KEY `FK_dat_trans_anest_dat_ingreso_amb` (`id_atencion`),
  ADD KEY `FK_dat_trans_anest_reg_usuarios_amb` (`id_usua`);

ALTER TABLE `dat_trans_grafico`
  ADD PRIMARY KEY (`id_trans_graf`),
  ADD KEY `fk_atencion_graf` (`id_atencion`),
  ADD KEY `fk_usua_graf` (`id_usua`);

ALTER TABLE `dat_trans_sangre`
  ADD PRIMARY KEY (`id_sangre`),
  ADD KEY `fk_usuario` (`id_usua`),
  ADD KEY `fk_ingreso` (`id_atencion`);

ALTER TABLE `dat_trasfucion`
  ADD PRIMARY KEY (`id_tras`),
  ADD KEY `FK_dat_trasfucion_dat_ingreso` (`id_atencion`),
  ADD KEY `FK_dat_trasfucion_reg_usuarios` (`id_usua`);

ALTER TABLE `dat_traslado`
  ADD PRIMARY KEY (`id_traslado`),
  ADD KEY `FK_dat_traslado_dat_ingreso` (`id_atencion`),
  ADD KEY `FK_dat_traslado_reg_usuarios` (`id_usua`);

ALTER TABLE `dat_unid_cuid`
  ADD PRIMARY KEY (`id_unid_cuid`),
  ADD KEY `FK_dat_unid_cuid_dat_ingreso` (`id_atencion`),
  ADD KEY `FK_dat_unid_cuid_reg_usuarios` (`id_usua`);

ALTER TABLE `dat_unid_cuid_amb`
  ADD PRIMARY KEY (`id_unid_cuid_amb`),
  ADD KEY `FK_dat_unid_cuid_dat_ingreso_amb` (`id_atencion`),
  ADD KEY `FK_dat_unid_cuid_reg_usuarios_amb` (`id_usua`);

ALTER TABLE `dat_yesos`
  ADD PRIMARY KEY (`id_yesos`),
  ADD KEY `fk_atencion_y` (`id_atencion`),
  ADD KEY `fk_usua_y` (`id_usua`);

ALTER TABLE `defuncion`
  ADD PRIMARY KEY (`id_def`);

ALTER TABLE `depositos_pserv`
  ADD PRIMARY KEY (`id_depserv`);

ALTER TABLE `detalle_venta_publico`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `idx_venta` (`id_venta`),
  ADD KEY `idx_stock` (`stock_id_almacen`),
  ADD KEY `idx_item` (`item_id`);

ALTER TABLE `devolucion`
  ADD PRIMARY KEY (`dev_id`);

ALTER TABLE `devolucion_ceye`
  ADD PRIMARY KEY (`id_dev_ceye`);

ALTER TABLE `diag_pac`
  ADD PRIMARY KEY (`id_diag`);

ALTER TABLE `dialisis_p`
  ADD PRIMARY KEY (`id_dialisis`);

ALTER TABLE `disp_enf_quir`
  ADD PRIMARY KEY (`id_disp`);

ALTER TABLE `d_pupilar`
  ADD PRIMARY KEY (`id_pupilar`);

ALTER TABLE `egresos_anest`
  ADD PRIMARY KEY (`id_egresos_anest`);

ALTER TABLE `egresos_quir`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `eg_enf_quir`
  ADD PRIMARY KEY (`id_eg`);

ALTER TABLE `eg_enf_ter`
  ADD PRIMARY KEY (`id_eg_ter`);

ALTER TABLE `encuesta`
  ADD PRIMARY KEY (`id_encsta`);

ALTER TABLE `encuestas`
  ADD PRIMARY KEY (`id_encuesta`);

ALTER TABLE `enf_posto`
  ADD PRIMARY KEY (`id_enf_post`);

ALTER TABLE `enf_quirurgico`
  ADD PRIMARY KEY (`id_quir`);

ALTER TABLE `enf_reg_clin`
  ADD PRIMARY KEY (`id_clinreg`),
  ADD KEY `id_atencion` (`id_atencion`),
  ADD KEY `fecha_mat` (`fecha_mat`);

ALTER TABLE `enf_reg_urg`
  ADD PRIMARY KEY (`id_enf_urg`);

ALTER TABLE `enf_ter`
  ADD PRIMARY KEY (`id_enf_mat`);

ALTER TABLE `entradas_ceye`
  ADD PRIMARY KEY (`entrada_id`);

ALTER TABLE `entradas_farmacia`
  ADD PRIMARY KEY (`entrada_id`);

ALTER TABLE `equipos_ceye`
  ADD PRIMARY KEY (`id_equipceye`);

ALTER TABLE `estados`
  ADD PRIMARY KEY (`id_edo`);

ALTER TABLE `estado_nac`
  ADD PRIMARY KEY (`id_edo_nac`);

ALTER TABLE `eva`
  ADD PRIMARY KEY (`id_eva`);

ALTER TABLE `expired`
  ADD PRIMARY KEY (`exp_id`);

ALTER TABLE `glasgow_o`
  ADD PRIMARY KEY (`id_gla`);

ALTER TABLE `glic_ca`
  ADD PRIMARY KEY (`id_glc`);

ALTER TABLE `glic_enf_quir`
  ADD PRIMARY KEY (`id_glic`);

ALTER TABLE `gpclinica`
  ADD PRIMARY KEY (`id_gpc`);

ALTER TABLE `historial_salidas`
  ADD PRIMARY KEY (`id_salida`),
  ADD KEY `idx_item` (`item_id`),
  ADD KEY `idx_stock` (`stock_id`),
  ADD KEY `idx_fecha` (`fecha`);

ALTER TABLE `hprog_quir`
  ADD PRIMARY KEY (`id_hpq`);

ALTER TABLE `iden_recnac`
  ADD PRIMARY KEY (`id_rec_nac`);

ALTER TABLE `img_sistema`
  ADD PRIMARY KEY (`id_simg`);

ALTER TABLE `incineracion`
  ADD PRIMARY KEY (`id_in`);

ALTER TABLE `ine`
  ADD PRIMARY KEY (`id_ine`);

ALTER TABLE `inegi`
  ADD PRIMARY KEY (`id_inegi`);

ALTER TABLE `ingresos_anest`
  ADD PRIMARY KEY (`id_ing_anest`);

ALTER TABLE `ingresos_quir`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `ing_enf_quir`
  ADD PRIMARY KEY (`id_ing`);

ALTER TABLE `ing_enf_ter`
  ADD PRIMARY KEY (`id_ing_ter`);

ALTER TABLE `ins_enf_quir`
  ADD PRIMARY KEY (`id_ins`);

ALTER TABLE `irrigacion`
  ADD PRIMARY KEY (`id_irrigacion`);

ALTER TABLE `item`
  ADD PRIMARY KEY (`item_id`);

ALTER TABLE `item_type`
  ADD PRIMARY KEY (`item_type_id`);

ALTER TABLE `liquidos_quir`
  ADD PRIMARY KEY (`id_liquidos`);

ALTER TABLE `lista_manten`
  ADD PRIMARY KEY (`id_hman`);

ALTER TABLE `mantenimiento`
  ADD PRIMARY KEY (`id_man`);

ALTER TABLE `material_ceye`
  ADD PRIMARY KEY (`material_id`);

ALTER TABLE `medicamentos_ceye`
  ADD PRIMARY KEY (`id_medceye`) USING BTREE;

ALTER TABLE `medica_enf`
  ADD PRIMARY KEY (`id_med_reg`);

ALTER TABLE `medica_recnac`
  ADD PRIMARY KEY (`id_med_recnac`);

ALTER TABLE `medica_trans`
  ADD PRIMARY KEY (`id_mtrans`);

ALTER TABLE `merma_ceye`
  ADD PRIMARY KEY (`id_merma`);

ALTER TABLE `merma_farma`
  ADD PRIMARY KEY (`id_merma`);

ALTER TABLE `monitoreo_sust`
  ADD PRIMARY KEY (`id_mon_s`);

ALTER TABLE `mp`
  ADD PRIMARY KEY (`id_mp`);

ALTER TABLE `municipios`
  ADD PRIMARY KEY (`id_mun`);

ALTER TABLE `nota_enf_hosp`
  ADD PRIMARY KEY (`id_nota_enf`);

ALTER TABLE `nota_enf_obs`
  ADD PRIMARY KEY (`id_enf_obs`);

ALTER TABLE `nota_enf_ter`
  ADD PRIMARY KEY (`id_nota_ter`);

ALTER TABLE `nota_posparto`
  ADD PRIMARY KEY (`id_notpos`),
  ADD KEY `fk_atencion_pos` (`id_atencion`);

ALTER TABLE `notificaciones_imagen`
  ADD PRIMARY KEY (`not_id`);

ALTER TABLE `notificaciones_labo`
  ADD PRIMARY KEY (`not_id`);

ALTER TABLE `notificaciones_pato`
  ADD PRIMARY KEY (`id_notp`);

ALTER TABLE `notificaciones_sangre`
  ADD PRIMARY KEY (`not_id`);

ALTER TABLE `paciente`
  ADD PRIMARY KEY (`Id_exp`),
  ADD KEY `fk_estado_nac` (`id_edo_nac`),
  ADD KEY `fk_estados` (`id_edo`),
  ADD KEY `fk_municipios` (`id_mun`);

ALTER TABLE `pago_serv`
  ADD PRIMARY KEY (`pago_id`);

ALTER TABLE `paquetes_ceye`
  ADD PRIMARY KEY (`id_paquete`),
  ADD KEY `nombre` (`nombre`),
  ADD KEY `material_id` (`material_id`);

ALTER TABLE `paquetes_labo`
  ADD PRIMARY KEY (`id_paquete`);

ALTER TABLE `partograma`
  ADD PRIMARY KEY (`id_partograma`),
  ADD KEY `id_atencion` (`id_atencion`),
  ADD KEY `id_usua` (`id_usua`);

ALTER TABLE `presupuesto`
  ADD PRIMARY KEY (`id_presupuesto`);

ALTER TABLE `pserv`
  ADD PRIMARY KEY (`id_pac`);

ALTER TABLE `receta`
  ADD PRIMARY KEY (`id_rec`),
  ADD KEY `FK_receta_dat_ingreso` (`id_atencion`),
  ADD KEY `FK_receta_reg_usuarios` (`id_usua`);

ALTER TABLE `recetaurgen`
  ADD PRIMARY KEY (`id_rec_urgen`),
  ADD KEY `fk_atencion` (`id_atencion`),
  ADD KEY `fk_usua` (`id_usua`);

ALTER TABLE `receta_ambulatoria`
  ADD PRIMARY KEY (`id_rec_amb`),
  ADD KEY `FK_receta_ambulatoria_reg_usuarios` (`id_usua`);

ALTER TABLE `recu`
  ADD PRIMARY KEY (`id_recu`);

ALTER TABLE `reg_usuarios`
  ADD PRIMARY KEY (`id_usua`),
  ADD UNIQUE KEY `idx_qr_codigo` (`qr_codigo`),
  ADD KEY `fk_rol_id_usua` (`id_rol`);

ALTER TABLE `resumen_clinico`
  ADD PRIMARY KEY (`id_resum`);

ALTER TABLE `rol`
  ADD PRIMARY KEY (`id_rol`);

ALTER TABLE `sales`
  ADD PRIMARY KEY (`sales_id`),
  ADD KEY `paciente` (`paciente`),
  ADD KEY `item_id` (`item_id`);

ALTER TABLE `sales_ceye`
  ADD PRIMARY KEY (`sales_id`),
  ADD KEY `paciente` (`paciente`),
  ADD KEY `item_id` (`item_id`);

ALTER TABLE `seg_modulos`
  ADD PRIMARY KEY (`id_modulo`),
  ADD UNIQUE KEY `uk_modulo_clave` (`clave`);

ALTER TABLE `seg_permisos`
  ADD PRIMARY KEY (`id_permiso`),
  ADD UNIQUE KEY `uk_permiso_clave` (`clave`),
  ADD KEY `idx_permiso_ruta` (`ruta`),
  ADD KEY `idx_permiso_modulo` (`id_modulo`);

ALTER TABLE `seg_rol_config`
  ADD PRIMARY KEY (`id_rol`);

ALTER TABLE `seg_rol_permiso`
  ADD PRIMARY KEY (`id_rol`,`id_permiso`),
  ADD KEY `idx_rp_permiso` (`id_permiso`);

ALTER TABLE `seg_usuario_permiso`
  ADD PRIMARY KEY (`id_usua`,`id_permiso`),
  ADD KEY `idx_up_permiso` (`id_permiso`);

ALTER TABLE `service_type`
  ADD PRIMARY KEY (`ser_type_id`);

ALTER TABLE `servicios_generales`
  ADD PRIMARY KEY (`id_sgen`);

ALTER TABLE `signos_anest`
  ADD PRIMARY KEY (`id_sig_an`);

ALTER TABLE `signos_vitales`
  ADD PRIMARY KEY (`id_sig`),
  ADD KEY `FK_signos_vitales_dat_ingreso` (`id_atencion`);

ALTER TABLE `solicitud_interv_quir`
  ADD PRIMARY KEY (`id_soliq`),
  ADD KEY `fk_atencion_solquir` (`id_atencion`),
  ADD KEY `fk_id_usua_solquir` (`id_usua`);

ALTER TABLE `sol_enf`
  ADD PRIMARY KEY (`id_sol_enf`);

ALTER TABLE `stock`
  ADD PRIMARY KEY (`stock_id`);

ALTER TABLE `stock_ceye`
  ADD PRIMARY KEY (`stock_id`);

ALTER TABLE `textiles`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `triage`
  ADD PRIMARY KEY (`id_triage`),
  ADD KEY `fk_id_atencion_triage` (`id_atencion`);

ALTER TABLE `u_toco_cir`
  ADD PRIMARY KEY (`id_toco_cir`),
  ADD KEY `id_atencion` (`id_atencion`),
  ADD KEY `id_usua` (`id_usua`);

ALTER TABLE `val_dolor`
  ADD PRIMARY KEY (`id_val`);

ALTER TABLE `ventas_publico`
  ADD PRIMARY KEY (`id_venta`),
  ADD KEY `idx_fecha` (`fecha_venta`),
  ADD KEY `idx_usuario` (`id_usuario`),
  ADD KEY `idx_pac` (`id_pac`);

ALTER TABLE `agenda`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `agenda_r`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `agentes_anest`
  MODIFY `id_agentes` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `alta`
  MODIFY `id_alta` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `biomedica`
  MODIFY `id_bio` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cart`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cart_almacen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cart_ceye`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cart_enf`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cart_ent_ajuste`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cart_mat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cart_sal_ajuste`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cart_serv`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cate_enf_hosp`
  MODIFY `id_cateh` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cate_enf_ter`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cat_aseg`
  MODIFY `id_aseg` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cat_camas`
  MODIFY `id` int(3) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cat_diag`
  MODIFY `id_diag` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cat_dietas`
  MODIFY `id_dieta` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cat_espec`
  MODIFY `id_espec` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cat_proc`
  MODIFY `id_proc` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cat_servicios`
  MODIFY `id_serv` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cis_enf_quir`
  MODIFY `id_cis` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `control_ctas_reab`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `control_enf`
  MODIFY `id_ctr` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cta_pagada`
  MODIFY `id_cta_pag` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cta_pagada_serv`
  MODIFY `id_cta_pag_serv` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cuentas_reporte`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cuenta_pag`
  MODIFY `id_cta_pag` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_choque`
  MODIFY `id_nota_choque` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_cir_seg`
  MODIFY `id_cir_seg` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_cir_seg_amb`
  MODIFY `id_cir_seg_amb` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_ctapac`
  MODIFY `id_ctapac` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_c_obs`
  MODIFY `id_triage` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_c_urgen`
  MODIFY `id_c_urgen` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_egreso`
  MODIFY `id_egreso` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_financieros`
  MODIFY `id_datfin` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_hclinica`
  MODIFY `id_hc` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_ingreso`
  MODIFY `id_atencion` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_nevol`
  MODIFY `id_ne` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_not_ingreso`
  MODIFY `id_not_ingreso` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_not_inquir`
  MODIFY `id_not_inquir` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_not_inquir_amb`
  MODIFY `id_not_inquir_amb` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_not_inter`
  MODIFY `id_inter` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_not_neona`
  MODIFY `id_neona` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_not_nutricion`
  MODIFY `id_not_nutri` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_not_postop`
  MODIFY `id_not_postp` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_not_preop`
  MODIFY `id_not_preop` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_not_preop_amb`
  MODIFY `id_not_preop_amb` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_nurgen`
  MODIFY `id_nu` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_ob`
  MODIFY `id_ob` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_ordenes_med`
  MODIFY `id_ord_med` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_peri_anest`
  MODIFY `id_peranest` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_peri_anest_amb`
  MODIFY `id_peranest_amb` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_post_anest`
  MODIFY `id_post_anest` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_post_anest_amb`
  MODIFY `id_post_anest_amb` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_quir_grafico`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_seg_evol`
  MODIFY `id_seg_evol` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_seg_evol_amb`
  MODIFY `id_seg_evol_amb` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_trans_anest`
  MODIFY `id_trans_anest` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_trans_anest_amb`
  MODIFY `id_trans_anest_amb` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_trans_grafico`
  MODIFY `id_trans_graf` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_trans_sangre`
  MODIFY `id_sangre` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_trasfucion`
  MODIFY `id_tras` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_traslado`
  MODIFY `id_traslado` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_unid_cuid`
  MODIFY `id_unid_cuid` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_unid_cuid_amb`
  MODIFY `id_unid_cuid_amb` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_yesos`
  MODIFY `id_yesos` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `defuncion`
  MODIFY `id_def` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `depositos_pserv`
  MODIFY `id_depserv` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `detalle_venta_publico`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `devolucion`
  MODIFY `dev_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `devolucion_ceye`
  MODIFY `id_dev_ceye` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `diag_pac`
  MODIFY `id_diag` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dialisis_p`
  MODIFY `id_dialisis` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `disp_enf_quir`
  MODIFY `id_disp` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `d_pupilar`
  MODIFY `id_pupilar` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `egresos_anest`
  MODIFY `id_egresos_anest` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `egresos_quir`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `eg_enf_quir`
  MODIFY `id_eg` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `eg_enf_ter`
  MODIFY `id_eg_ter` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `encuesta`
  MODIFY `id_encsta` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `encuestas`
  MODIFY `id_encuesta` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `enf_posto`
  MODIFY `id_enf_post` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `enf_quirurgico`
  MODIFY `id_quir` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `enf_reg_clin`
  MODIFY `id_clinreg` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `enf_reg_urg`
  MODIFY `id_enf_urg` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `enf_ter`
  MODIFY `id_enf_mat` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `entradas_ceye`
  MODIFY `entrada_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `entradas_farmacia`
  MODIFY `entrada_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `equipos_ceye`
  MODIFY `id_equipceye` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `estados`
  MODIFY `id_edo` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `estado_nac`
  MODIFY `id_edo_nac` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `eva`
  MODIFY `id_eva` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `expired`
  MODIFY `exp_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `glasgow_o`
  MODIFY `id_gla` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `glic_ca`
  MODIFY `id_glc` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `glic_enf_quir`
  MODIFY `id_glic` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `gpclinica`
  MODIFY `id_gpc` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `historial_salidas`
  MODIFY `id_salida` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `hprog_quir`
  MODIFY `id_hpq` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `iden_recnac`
  MODIFY `id_rec_nac` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `img_sistema`
  MODIFY `id_simg` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `incineracion`
  MODIFY `id_in` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `ine`
  MODIFY `id_ine` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `inegi`
  MODIFY `id_inegi` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `ingresos_anest`
  MODIFY `id_ing_anest` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `ingresos_quir`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `ing_enf_quir`
  MODIFY `id_ing` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `ing_enf_ter`
  MODIFY `id_ing_ter` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `ins_enf_quir`
  MODIFY `id_ins` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `irrigacion`
  MODIFY `id_irrigacion` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `item`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `item_type`
  MODIFY `item_type_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `liquidos_quir`
  MODIFY `id_liquidos` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `lista_manten`
  MODIFY `id_hman` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `mantenimiento`
  MODIFY `id_man` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `material_ceye`
  MODIFY `material_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `medicamentos_ceye`
  MODIFY `id_medceye` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `medica_enf`
  MODIFY `id_med_reg` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `medica_recnac`
  MODIFY `id_med_recnac` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `medica_trans`
  MODIFY `id_mtrans` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `merma_ceye`
  MODIFY `id_merma` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `merma_farma`
  MODIFY `id_merma` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `monitoreo_sust`
  MODIFY `id_mon_s` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `mp`
  MODIFY `id_mp` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `municipios`
  MODIFY `id_mun` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `nota_enf_hosp`
  MODIFY `id_nota_enf` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `nota_enf_obs`
  MODIFY `id_enf_obs` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `nota_enf_ter`
  MODIFY `id_nota_ter` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `nota_posparto`
  MODIFY `id_notpos` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `notificaciones_imagen`
  MODIFY `not_id` int(50) NOT NULL AUTO_INCREMENT;

ALTER TABLE `notificaciones_labo`
  MODIFY `not_id` int(50) NOT NULL AUTO_INCREMENT;

ALTER TABLE `notificaciones_pato`
  MODIFY `id_notp` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `notificaciones_sangre`
  MODIFY `not_id` int(50) NOT NULL AUTO_INCREMENT;

ALTER TABLE `paciente`
  MODIFY `Id_exp` int(18) NOT NULL AUTO_INCREMENT;

ALTER TABLE `pago_serv`
  MODIFY `pago_id` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `paquetes_ceye`
  MODIFY `id_paquete` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `paquetes_labo`
  MODIFY `id_paquete` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `partograma`
  MODIFY `id_partograma` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `presupuesto`
  MODIFY `id_presupuesto` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `pserv`
  MODIFY `id_pac` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `receta`
  MODIFY `id_rec` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `recetaurgen`
  MODIFY `id_rec_urgen` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `receta_ambulatoria`
  MODIFY `id_rec_amb` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `recu`
  MODIFY `id_recu` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `reg_usuarios`
  MODIFY `id_usua` int(18) NOT NULL AUTO_INCREMENT;

ALTER TABLE `resumen_clinico`
  MODIFY `id_resum` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `rol`
  MODIFY `id_rol` int(2) NOT NULL AUTO_INCREMENT;

ALTER TABLE `sales`
  MODIFY `sales_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `sales_ceye`
  MODIFY `sales_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `seg_modulos`
  MODIFY `id_modulo` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `seg_permisos`
  MODIFY `id_permiso` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `service_type`
  MODIFY `ser_type_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `servicios_generales`
  MODIFY `id_sgen` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `signos_anest`
  MODIFY `id_sig_an` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `signos_vitales`
  MODIFY `id_sig` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `solicitud_interv_quir`
  MODIFY `id_soliq` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `sol_enf`
  MODIFY `id_sol_enf` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `stock`
  MODIFY `stock_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `stock_ceye`
  MODIFY `stock_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `textiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `triage`
  MODIFY `id_triage` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `u_toco_cir`
  MODIFY `id_toco_cir` int(10) NOT NULL AUTO_INCREMENT;

ALTER TABLE `val_dolor`
  MODIFY `id_val` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `ventas_publico`
  MODIFY `id_venta` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `dat_cir_seg`
  ADD CONSTRAINT `fk_id_atencion_cir_seg_amb` FOREIGN KEY (`id_atencion`) REFERENCES `dat_ingreso` (`id_atencion`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_id_usua_cir_seg_amb` FOREIGN KEY (`id_usua`) REFERENCES `reg_usuarios` (`id_usua`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `dat_not_inquir_amb`
  ADD CONSTRAINT `fk_id_atencion_inquir_amb` FOREIGN KEY (`id_atencion`) REFERENCES `dat_ingreso` (`id_atencion`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_id_usua_inquir_amb` FOREIGN KEY (`id_usua`) REFERENCES `reg_usuarios` (`id_usua`);

ALTER TABLE `dat_trans_grafico`
  ADD CONSTRAINT `fk_atencion_graf` FOREIGN KEY (`id_atencion`) REFERENCES `dat_ingreso` (`id_atencion`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_usua_graf` FOREIGN KEY (`id_usua`) REFERENCES `reg_usuarios` (`id_usua`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `seg_permisos`
  ADD CONSTRAINT `fk_permiso_modulo` FOREIGN KEY (`id_modulo`) REFERENCES `seg_modulos` (`id_modulo`);

ALTER TABLE `seg_rol_config`
  ADD CONSTRAINT `fk_rc_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`) ON DELETE CASCADE;

ALTER TABLE `seg_rol_permiso`
  ADD CONSTRAINT `fk_rp_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `seg_permisos` (`id_permiso`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rp_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`) ON DELETE CASCADE;

ALTER TABLE `seg_usuario_permiso`
  ADD CONSTRAINT `fk_up_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `seg_permisos` (`id_permiso`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_up_usuario` FOREIGN KEY (`id_usua`) REFERENCES `reg_usuarios` (`id_usua`) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;
