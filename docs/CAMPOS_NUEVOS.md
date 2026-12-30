# Base de datos: la anterior (SIMA) + campos nuevos

La base es la misma de `u915450877_mdn`: **169 tablas con sus nombres y campos de siempre**, sin datos.
No se borra ni se renombra nada. Solo se agregan los campos y las 4 tablas que necesita el sistema nuevo.

Orden en Workbench:

1. `01_estructura_sima.sql`: las 169 tablas de la base anterior, sin datos.
2. `02_campos_nuevos.sql`: lo nuevo (abajo).

Resultado: **173 tablas**.

## Campos nuevos en tablas que ya existían

| Tabla | Campo nuevo | Para qué |
|---|---|---|
| `reg_usuarios` | `password` | Contraseña cifrada. `pass` guarda la contraseña en texto; el sistema nuevo deja de usarla |
| | `debe_cambiar_password` | Contraseña temporal: la persona la cambia al entrar |
| | `ultimo_acceso`, `remember_token` | Sesión |
| | `tema`, `color_principal` | Preferencias de Mi perfil |
| | `id_espec` | Especialidad del médico (`cat_espec`) |
| `rol` | `clave`, `color`, `descripcion` | Clave fija que usa el sistema para cada rol (admin, medico…), su color y para qué es |
| `paciente` | `cve_nacionalidad`, `cve_religion` | Claves NOM-024 (los textos `nac` y `religion` se conservan) |
| | `indigena`, `habla_lengua`, `cve_lengua` | Primero se pregunta si es indígena, luego la lengua (CAT_LENGUAS_INDIGENAS) |
| | `escolaridad`, `cve_formacion` | Escolaridad y formación académica (CAT_FORMACION) |
| | `codigo_postal`, `colonia`, `id_loc` | Domicilio NOM-024 (CODIGO_POSTAL, CAT_LOCALIDADES); `loc` y `dir` se conservan |
| | `correo` | Correo del paciente |
| `dat_ingreso` | `ubicacion`, `ubicacion_desde` | En su cama, en quirófano o en recuperación |
| | `alta_programada`, `alta_programada_por` | Aviso de alta del médico para Censo |
| `cat_diag` | `linf`, `lsup`, `vigente` | Validación CIE-10 por edad y si la clave sirve para codificar (el sexo ya está en `id_sex`) |
| `diag_pac` | `id_atencion`, `id_cie10`, `tipo`, `nota` | Diagnóstico CIE-10 por atención, principal o secundario, y de qué nota salió |

### Firma de notas (NOM-004, numerales 5.10 y 5.11)

En **36 tablas de notas** (`dat_hclinica`, `dat_nevol`, `dat_not_ingreso`, `dat_egreso`, `nota_enf_hosp`, …):

| Campo | Para qué |
|---|---|
| `estado_nota` | borrador, firmada o anulada. Las notas que ya existen quedan como firmadas |
| `firmada_en`, `hash_firma` | Cuándo se firmó y su huella; una nota firmada ya no se modifica |
| `rectifica_a` | La nota que corrige (la original se conserva) |
| `anulada_por`, `motivo_anulacion` | Quién la anuló y por qué; la nota sigue visible |

## Tablas nuevas (4)

| Tabla | Para qué |
|---|---|
| `cat_nom024` | Catálogos DGIS que no había: nacionalidad, religión, lenguas indígenas, formación académica y CIF |
| `cat_localidades` | CAT_LOCALIDADES (INEGI), ligada a `municipios` |
| `cat_codigos_postales` | Códigos postales y colonias (SEPOMEX), ligada a `municipios` |
| `auditoria` | Quién hizo qué, cuándo y desde dónde |

## Lo que se usa tal como está

Por ejemplo:

- **Permisos:** `rol`, `seg_modulos`, `seg_permisos`, `seg_rol_permiso` y `seg_usuario_permiso`.
- **Catálogos:** `cat_camas`, `cat_servicios`, `cat_aseg`, `cat_espec`, `cat_dietas`, `cat_proc`, `estados`, `municipios` e `item` (medicamentos), con `item_type` para "Surte".
- **Expediente y cuentas:** `dat_ingreso`, `dat_ctapac`, `signos_vitales`, las tablas de enfermería, `notificaciones_*` (laboratorio e imagen), `agenda` y `hprog_quir`.

## Laboratorio, banco de sangre, patología e imagen (migración 2026_02_01_000003)

| Tabla | Campo nuevo | Para qué |
|---|---|---|
| notificaciones_labo | resultado_texto | Resultado escrito (además del PDF que ya guardaba `resultado`) |
| notificaciones_labo, _imagen, _sangre, _pato | prioridad | `normal` o `urgente` (NOM-004 9.2) |
| notificaciones_labo, _imagen, _sangre, _pato | motivo_cancelado | Por qué se canceló (muestra insuficiente, etc.) |
| notificaciones_sangre, notificaciones_pato | activo | `SI`/`NO`, igual que labo e imagen, para poder cancelar |
| notificaciones_sangre, notificaciones_pato | resultado_texto | Unidades entregadas / descripción del resultado |

## Farmacia Central y traspasos entre farmacias (migración 2026_02_01_000004)

SIMA tenía dos inventarios: `stock` (Farmacia Hospitalaria, catálogo `item`) y `stock_ceye` (Farmacia Quirófano, catálogo `material_ceye`; lo cargado al paciente va a `dat_ctapac` con `prod_serv = 'PC'`). Estas tablas agregan el almacén central que compra y surte a las dos. Siguen el mismo estilo que las de SIMA.

| Tabla nueva | Para qué |
|---|---|
| `stock_central` | Existencia de la Central, un renglón por lote y caducidad. `catalogo` = `F` (item) o `C` (material_ceye) |
| `entradas_central` | Compras y entradas a la Central con factura, fecha de factura, proveedor, lote, caducidad y costo |
| `salidas_central` | Todo lo que sale de la Central (traspasos, merma, caducado); las devoluciones aceptadas quedan con cantidad negativa |
| `pedidos_almacen` | Pedido de Hospitalaria (1) o Quirófano (2) a la Central: `SOLICITADO` → `ENVIADO` (en camino) → `RECIBIDO`, o `CANCELADO` con motivo |
| `pedidos_almacen_det` | Productos del pedido: cuánto se pidió y cuánto se envió |
| `pedidos_almacen_lotes` | De qué lote de la Central salió lo enviado; al recibir, entra a `entradas_farmacia` / `entradas_ceye` con ese lote |
| `devoluciones_central` | Lo que una farmacia regresa a la Central: `PENDIENTE` → `ACEPTADA` (entra al lote) o `RECHAZADA` (regresa a la farmacia) |
| `paquetes_farmacia` | Paquetes de la Farmacia Hospitalaria, igual que `paquetes_ceye` (un renglón por producto con el nombre del paquete) |
