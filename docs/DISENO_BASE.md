# MDN en Laravel · Diseño de la base única `mdn`

Una sola base (`mdn`) para hospital, farmacia y almacén. **51 tablas** (el sistema viejo tiene 169 en dos bases; el MDN actual tiene 70).

## Reglas de nombres

- Tablas en plural y en español: `pacientes`, `atenciones`, `movimientos_inventario`.
- Llave primaria `id`. Llaves foráneas `<tabla en singular>_id`, todas con su `FOREIGN KEY`.
- Fechas con hora terminan en `_en` (`ingreso_en`, `firmada_en`) y fechas sin hora en `fecha_` (`fecha_nacimiento`).
- Marcas de tiempo: `creado_en` y `actualizado_en`, en lugar de `created_at`/`updated_at`.
- Sí / no: `activo`, `controlado`, `cancelado` (boolean).
- Sin abreviaturas: `presion_sistolica`, no `ta_sis` ni `p_sistolica`.
- Las claves oficiales (NOM-024) se guardan como relación (`municipio_id`, `cie10_clave`) y no como texto repetido.
- Datos variables por tipo (campos de cada nota, registros de enfermería) van en una columna `datos` JSON validada por el sistema. Así **una tabla reemplaza a decenas**.

## Tablas

### Acceso (3)
| Tabla | Para qué | Viene de (viejo) |
|---|---|---|
| `usuarios` | Personal: usuario, contraseña, nombre, cédula, especialidad, firma y foto | `reg_usuarios` |
| `roles` | Médico, Enfermería, Farmacia… con color | `rol`, `seg_rol_config` |
| `permisos` | Permiso por rol (`rol_id`) o por persona (`usuario_id`, efecto dar/quitar) | `seg_permisos`, `seg_rol_permiso`, `seg_usuario_permiso`, `seg_modulos` |

### Configuración (2)
| `configuracion` | Valores del sistema: logos, consecutivos, datos del hospital | `img_sistema`, consecutivos |
| `catalogo_opciones` | Listas cortas del hospital (`tipo` + `nombre`): especialidades, dietas, unidades de surtido, tipos de anestesia, motivos de alta | `cat_espec`, `cat_dietas`, `item_type` |

### Catálogos oficiales NOM-024 (6)
| `entidades` | 35 entidades (INEGI) | `estados`, `estado_nac` |
| `municipios` | 2,478 municipios | `municipios`, `inegi` |
| `localidades` | 296,597 localidades | — |
| `codigos_postales` | 159,611 asentamientos (Correos de México) | — |
| `cie10` | 14,498 diagnósticos con sexo y edad válidos | `cat_diag` |
| `catalogos_oficiales` | `catalogo` + `clave` + `nombre`: nacionalidades, religiones, lenguas indígenas, formación académica, procedimientos CIE-9-MC y CIF | `cat_proc` |

### Hospital (10)
| `areas` | Urgencias, Hospitalización, Quirófano… | — |
| `camas` | Cama, área, estado y atención actual | `cat_camas` |
| `bitacora_camas` | Limpieza, mantenimiento y biomédica con su lista de revisión (JSON) | `mantenimiento`, `lista_manten`, `biomedica`, `servicios_generales` |
| `aseguradoras` | Qué precio (1 a 4) usa cada una | `cat_aseg` |
| `servicios` | Servicios cobrables, **incluidos los estudios de laboratorio e imagen** (`tipo`, muestra, preparación) | `cat_servicios`, `service_type`, `paquetes_labo` |
| `productos` | Medicamentos y materiales con la estructura de `item_almacen` | `item`, `item_almacen`, `material_ceye`, `medicamentos_ceye` |
| `almacenes` | Almacén central, Farmacia central, Hospitalaria, Quirófano, CEYE | — |
| `paquetes` | Paquetes de insumos (cesárea, parto…) | `paquetes_ceye`, `equipos_ceye` |
| `paquete_productos` | Productos y cantidades de cada paquete | (mismo) |
| `tipos_nota` | Cada tipo de nota con sus campos y cuáles son obligatorios (NOM-004) | — |

### Expediente clínico (20)
| `pacientes` | Expediente único con datos NOM-024. `madre_id` para el recién nacido | `paciente`, `iden_recnac`, `ine` |
| `atenciones` | Cada visita: tipo, médico, aseguradora, ingreso, alta y estado de la cuenta | `dat_ingreso`, `alta`, `dat_egreso`, `dat_financieros` |
| `atencion_medicos` | Médicos que atienden la visita | id_usua2…id_usua5 |
| `estancias_cama` | En qué cama estuvo y cuándo | `cate_enf_hosp`, `cate_enf_ter` |
| `notas` | **Todas las notas** médicas y de enfermería (`tipo_nota_id` + `datos` JSON), con firma, rectificación y anulación | `dat_hclinica`, `dat_nevol`, `dat_not_*` (14 tablas), `dat_peri_anest*`, `dat_trans_anest*`, `dat_post_anest*`, `dat_seg_evol*`, `dat_trasfucion`, `dat_trans_sangre`, `dat_traslado`, `dat_yesos`, `defuncion`, `resumen_clinico`, `nota_enf_*`, `nota_posparto`, `dat_c_urgen`, `dat_c_obs`, `dat_choque`… |
| `diagnosticos` | Diagnósticos CIE-10 de la atención | `diag_pac` |
| `indicaciones` | Órdenes médicas: medicamento, dieta, cuidados | `dat_ordenes_med`, `sol_enf` |
| `ministraciones` | Lo que enfermería aplicó de cada indicación | `medica_enf`, `medica_recnac`, `medica_trans` |
| `signos_vitales` | Signos vitales con nombres completos | `signos_vitales`, `signos_anest`, `glic_*` |
| `registros_clinicos` | Registros de enfermería por `tipo` con `datos` JSON: triage, valoración, Glasgow, dolor, pupilas, dispositivos, soluciones, textiles, monitoreo, partograma | `triage`, `eva`, `val_dolor`, `glasgow_o`, `d_pupilar`, `disp_enf_quir`, `monitoreo_sust`, `textiles`, `partograma`, `irrigacion`, `dialisis_p`, `enf_*` |
| `balance_liquidos` | Ingresos y egresos en ml | `ing_enf_*`, `eg_enf_*`, `ingresos_*`, `egresos_*`, `liquidos_quir` |
| `estudio_solicitudes` | Solicitud a laboratorio o imagen | `notificaciones_labo`, `notificaciones_imagen`, `notificaciones_pato`, `notificaciones_sangre` |
| `estudios` | Cada estudio de la solicitud con su resultado | (mismo) |
| `recetas` | Receta de egreso, urgencias o consulta | `receta`, `recetaurgen`, `receta_ambulatoria` |
| `receta_lineas` | Medicamentos de cada receta | (mismo) |
| `citas` | Agenda de consulta | `agenda`, `agenda_r` |
| `cirugias` | Agenda quirúrgica con procedimiento CIE-9-MC | `hprog_quir`, `solicitud_interv_quir`, `u_toco_cir` |
| `encuestas` | Encuesta de satisfacción (respuestas JSON) | `encuesta`, `encuestas` |
| `documentos` | Archivos adjuntos del expediente (consentimientos, estudios externos) | — |
| `auditoria` | Bitácora: quién, qué, cuándo, antes y después | `historial_salidas`, `reg_*` |

### Cuenta e inventario (10)
| `cargos` | Todo lo que se cobra a la atención (servicio o producto); los vales de insumos son cargos en estado `pendiente` | `dat_ctapac`, `cart_serv`, `cart_enf`, `cart_mat`, `cart_ceye` |
| `pagos` | Depósitos, abonos y liquidación | `cta_pagada`, `cta_pagada_serv`, `cuenta_pag`, `pago_serv`, `depositos_pserv` |
| `presupuestos` | Presupuestos con su detalle (JSON) | `presupuesto` |
| `ventas` | Venta al público de farmacia | `ventas_publico`, `sales`, `sales_almacen` |
| `venta_lineas` | Productos de cada venta | `detalle_venta_publico` |
| `existencias` | Cantidad por almacén, producto, lote y caducidad | `stock`, `stock_ceye`, `stock_almacen`, `expired*` |
| `almacen_productos` | Mínimo y máximo de cada producto en cada almacén | — |
| `movimientos_inventario` | **Kárdex único**: entrada, salida, traspaso, devolución, merma, ajuste, venta (con lote, costo, factura y proveedor) | `entradas_*`, `devolucion*`, `merma_*`, `cart_ent_ajuste`, `cart_sal_ajuste`, `incineracion`, `historial_salidas` |
| `pedidos` | Pedidos entre almacenes, devoluciones y compras a proveedor (`tipo`) | `car_ped`, `cart_recib`, `cart_almacen`, `compras` |
| `pedido_lineas` | Productos de cada pedido (solicitado y surtido) | (mismo) |

## Campos que cambian de nombre (ejemplos)

| Antes | Ahora |
|---|---|
| `paciente.papell`, `sapell`, `nom_pac` | `pacientes.primer_apellido`, `segundo_apellido`, `nombre` |
| `paciente.fecnac`, `tip_san`, `edociv` | `fecha_nacimiento`, `tipo_sangre`, `estado_civil` |
| `paciente.id_edo`, `id_mun`, `loc`, `dir` | `municipio_id`, `localidad_id`, `asentamiento_id`, `domicilio` |
| `paciente.resp`, `paren`, `tel_resp` | `responsable_nombre`, `responsable_parentesco`, `responsable_telefono` |
| `dat_ingreso.id_atencion`, `Id_exp`, `tipo_a` | `atenciones.id`, `paciente_id`, `tipo` |
| `dat_ingreso.alta_med`, `fecha_alt_med` | `alta_medica_en`, `alta_medica_por` |
| `dat_ingreso.aseg`, `cama` | `aseguradora_id`, (relación `estancias_cama`) |
| `reg_usuarios.papell`, `cedp`, `pass` | `usuarios.apellidos`, `cedula`, `password` |
| `signos_vitales` `p_sistolica`, `f_card`, `f_resp`, `sat_oxigeno` | `presion_sistolica`, `frecuencia_cardiaca`, `frecuencia_respiratoria`, `saturacion_oxigeno` |
| `item_almacen.item_code`, `item_name`, `item_grams` | `productos.clave`, `nombre`, `concentracion` |
| `item_almacen.item_price` … `item_price4` | `precio_1` … `precio_4` |
| `item_almacen.item_type_id` | `unidad_surtido_id` (→ `catalogo_opciones`) |
| `cat_servicios.serv_cve`, `serv_desc`, `serv_costo` | `servicios.clave`, `nombre`, `precio_1` |

## Datos de ejemplo

No se copian los datos de las bases viejas. Solo se toman como ejemplo:
- aseguradoras, especialidades, dietas, unidades de surtido (`item_type`) y servicios;
- algunos productos de `item_almacen`;
- áreas y camas.

Los pacientes de ejemplo son ficticios.
