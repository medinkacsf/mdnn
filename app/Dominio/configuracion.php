<?php
// =====================================================================
//  CATÁLOGOS DE CONFIGURACIÓN (portado de app/modulos/configuracion/catalogos.php)
//  Cada sección (camas, personal, servicios…) se describe con un arreglo.
//  La misma página dibuja la tabla, la búsqueda, el filtro, la ventana de
//  edición y la exportación. Para agregar un catálogo basta otra entrada.
//
//  Los nombres de tablas y columnas salen SOLO de este archivo; los valores
//  que escribe el usuario siempre viajan como parámetros (?).
// =====================================================================

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

const TITULOS = ['' => '—', 'Dr.' => 'Dr.', 'Dra.' => 'Dra.', 'Enf.' => 'Enf.', 'Lic.' => 'Lic.', 'Q.F.B.' => 'Q.F.B.', 'Ing.' => 'Ing.'];
/** cat_camas.estatus (la base anterior usa LIBRE / OCUPADA; OCUPADA la pone el sistema) */
const ESTADOS_CAMA = ['LIBRE' => 'Libre', 'LISTA' => 'Cama lista', 'LIMPIEZA' => 'En limpieza', 'MANTENIMIENTO' => 'Mantenimiento'];
/** cat_camas.tipo: área de la cama, como en la base anterior */
const TIPOS_CAMA = ['HOSPITALIZACIÓN' => 'Hospitalización', 'OBSERVACIÓN' => 'Urgencias y observación', 'TERAPIA INTENSIVA' => 'Terapia intensiva',
                    'CXC' => 'Quirófano (CXC)', 'CUNEROS' => 'Cuneros', 'CONSULTA' => 'Consulta externa'];
const UNIDADES_SAT = ['E48' => 'E48 · Unidad de servicio', 'H87' => 'H87 · Pieza', 'HUR' => 'HUR · Hora', 'DAY' => 'DAY · Día', 'ACT' => 'ACT · Actividad'];
/** cat_servicios.tipo = service_type.ser_type_id */
const TIPOS_SERVICIO = ['1' => 'Laboratorio', '2' => 'Imagenología', '3' => 'Servicios hospitalarios', '4' => 'CEYE', '5' => 'Banco de sangre', '6' => 'Patología', '7' => 'Honorarios'];
const UNIDADES_SERVICIO = ['SERVICIO' => 'Servicio', 'ESTUDIO' => 'Estudio', 'CONSULTA' => 'Consulta', 'DIA' => 'Día', 'HORA' => 'Hora', 'MATERIAL' => 'Material', 'EQUIPO' => 'Equipo'];
const TIPOS_PRECIO = [1 => '1 · Precio hospitalizado', 2 => '2 · Precio externo', 3 => '3 · Precio 3', 4 => '4 · Precio 4'];
const SI_NO = ['NO' => 'No', 'SI' => 'Sí'];

/**
 * Imágenes que se pueden cambiar en Configuración › Imágenes: [clave => [descripción, imagen de fábrica, columna de img_sistema]]
 * Se guardan en la tabla img_sistema de la base anterior (una sola fila).
 */
const IMAGENES_SISTEMA = [
    'logo_menu'     => ['Aparece arriba del menú lateral y en el inicio de sesión.', 'assets/img/logo.png', 'img_base'],
    'pdf_izquierda' => ['Logo a la izquierda del encabezado de los documentos impresos.', 'assets/img/pdf-izquierda.png', 'img_ipdf'],
    'pdf_centro'    => ['Dirección y teléfono al centro del encabezado.', 'assets/img/pdf-centro.png', 'img_cpdf'],
    'pdf_derecha'   => ['Responsable sanitario a la derecha del encabezado.', 'assets/img/pdf-derecha.png', 'img_dpdf'],
];

function catalogos(): array
{
    static $c = null;
    if ($c !== null) return $c;
    $pr = precios_etiquetas();
    $catalogo_simple = fn(string $tabla, string $pk, string $col, string $col_activo, string $permiso, string $titulo, string $corto, string $icono, string $singular, string $desc, string $etq) => [
        'permiso' => $permiso, 'titulo' => $titulo, 'corto' => $corto, 'icono' => $icono, 'singular' => $singular, 'genero' => 'f',
        'descripcion' => $desc,
        'tabla' => $tabla, 'pk' => $pk, 'alias' => 'o',
        'consulta' => "SELECT o.* FROM $tabla o",
        'buscar' => ["o.$col"],
        'orden' => "o.$col",
        'activo' => $col_activo, 'si_no' => true,
        'columnas' => [[$col, $etq, 'negritas']],
        'form' => [[$col, 'Nombre', 'texto', true, 'max' => 100, 'completo' => true, 'mayusculas' => true]],
        'exportar' => true,
    ];

    return $c = [
        // ------------------------------------------------------------ CAMAS (cat_camas)
        'camas' => [
            'permiso' => 'config.camas', 'titulo' => 'Camas y habitaciones', 'corto' => 'Camas', 'icono' => 'cama', 'singular' => 'cama', 'genero' => 'f',
            'descripcion' => 'Camas por área, piso y habitación. Una cama ocupada no se puede editar hasta que el paciente se dé de alta.',
            'tabla' => 'cat_camas', 'pk' => 'id', 'alias' => 'c',
            'consulta' => 'SELECT c.* FROM cat_camas c',
            'buscar' => ['c.num_cama', 'c.tipo', 'c.habitacion'],
            'orden' => "FIELD(c.tipo, 'HOSPITALIZACIÓN', 'TERAPIA INTENSIVA', 'OBSERVACIÓN', 'CXC', 'CUNEROS', 'CONSULTA'), c.num_cama",
            'columnas' => [
                ['num_cama', 'Cama', 'negritas'],
                ['estatus', 'Estatus', 'cama_estado'],
                ['tipo', 'Área', 'tipo_cama'],
                ['habitacion', 'Habitación'],
                ['piso', 'Piso'],
                ['seccion', 'Sección'],
            ],
            'form' => [
                ['num_cama', 'Número de cama', 'entero', true],
                ['tipo', 'Área', 'select', true, 'opciones' => TIPOS_CAMA],
                ['habitacion', 'Habitación', 'entero', false],
                ['piso', 'Piso', 'entero', false],
                ['seccion', 'Sección', 'entero', false],
                ['estatus', 'Estatus', 'select', true, 'opciones' => ESTADOS_CAMA, 'ayuda' => '“Ocupada” solo la pone el sistema al ingresar un paciente.'],
                ['observacion', 'Observaciones', 'texto', false, 'max' => 500, 'completo' => true],
            ],
            'antes_guardar' => function (array $datos, ?array $actual): array {
                if ($actual && $actual['estatus'] === 'OCUPADA') {
                    throw new RuntimeException('La cama ' . $actual['num_cama'] . ' está ocupada. Da de alta o cambia de cama al paciente antes de editarla.');
                }
                $otra = valor('SELECT id FROM cat_camas WHERE num_cama = ? AND id <> ?', [(int) $datos['num_cama'], (int) ($actual['id'] ?? 0)]);
                if ($otra) throw new RuntimeException('Ya existe la cama ' . $datos['num_cama'] . '.');
                return $datos;
            },
            'bloqueado' => fn(array $f) => $f['estatus'] === 'OCUPADA' ? 'Ocupada por un paciente' : null,
            'exportar' => true,
        ],

        // ---------------------------------------------------------- PERSONAL (reg_usuarios)
        'personal' => [
            'permiso' => 'config.personal', 'titulo' => 'Personal y usuarios', 'corto' => 'Personal', 'icono' => 'personal', 'singular' => 'usuario', 'genero' => 'm',
            'descripcion' => 'Quién entra al sistema, con qué rol y con qué datos firma (cédula, firma digitalizada).',
            'tabla' => 'reg_usuarios', 'pk' => 'id_usua', 'alias' => 'u',
            'ver' => true,
            'consulta' => "SELECT u.id_usua, u.id_usua AS id, u.usuario, u.nombre, u.papell, u.sapell, CONCAT(u.papell, ' ', u.sapell) AS apellidos, u.pre, u.curp_u, u.fecnac,
                                  u.tel, u.email, u.cedp, u.cargp, u.id_rol, u.id_espec, u.u_activo, u.ultimo_acceso, u.debe_cambiar_password,
                                  (LENGTH(u.img_perfil) > 100) AS img_perfil, (LENGTH(u.firma) > 100) AS firma, (LENGTH(u.img_perfil) > 100) AS foto,
                                  r.rol AS rol_nombre, r.color AS rol_color, e.espec AS especialidad,
                                  TRIM(CONCAT(IFNULL(CONCAT(NULLIF(u.pre, ''), ' '), ''), u.nombre, ' ', u.papell, ' ', u.sapell)) AS nombre_completo
                             FROM reg_usuarios u LEFT JOIN rol r ON r.id_rol = u.id_rol LEFT JOIN cat_espec e ON e.id_espec = u.id_espec",
            'buscar' => ['u.usuario', 'u.nombre', 'u.papell', 'u.sapell', 'u.cedp', 'u.cargp', 'r.rol'],
            'orden' => "u.u_activo = 'SI' DESC, u.nombre, u.papell",
            'activo' => 'u_activo', 'si_no' => true,
            'columnas' => [
                ['nombre_completo', 'Nombre', 'persona'],
                ['usuario', 'Usuario'],
                ['cedp', 'Cédula profesional'],
                ['cargp', 'Función'],
                ['rol_nombre', 'Rol', 'rol'],
                ['ultimo_acceso', 'Último acceso', 'fecha'],
            ],
            'form' => [
                ['pre', 'Prefijo', 'select', false, 'opciones' => TITULOS],
                ['nombre', 'Nombre(s)', 'texto', true, 'max' => 50],
                ['papell', 'Primer apellido', 'texto', true, 'max' => 50],
                ['sapell', 'Segundo apellido', 'texto', false, 'max' => 50],
                ['curp_u', 'CURP', 'texto', false, 'max' => 18, 'mayusculas' => true],
                ['fecnac', 'Fecha de nacimiento', 'fecha', false],
                ['tel', 'Teléfono', 'texto', false, 'max' => 12],
                ['email', 'Correo electrónico', 'correo', false, 'max' => 50],
                ['cedp', 'Cédula profesional', 'texto', false, 'max' => 50],
                ['id_espec', 'Especialidad', 'select', false, 'sql' => "SELECT id_espec AS id, espec AS nombre FROM cat_espec WHERE espec_activo = 'SI' ORDER BY espec"],
                ['cargp', 'Función o puesto', 'texto', false, 'max' => 50, 'ayuda' => 'Ejemplo: Gerente, Enfermería, Médico interno.'],
                ['id_rol', 'Rol de acceso', 'select', true, 'sql' => 'SELECT r.id_rol AS id, r.rol AS nombre FROM rol r LEFT JOIN seg_rol_config c ON c.id_rol = r.id_rol WHERE IFNULL(c.activo, 1) = 1 ORDER BY r.id_rol', 'ayuda' => 'Define qué secciones ve. Los permisos de cada rol se ajustan en la pestaña Roles.'],
                ['usuario', 'Usuario', 'texto', true, 'max' => 40, 'minusculas' => true],
                ['password', 'Contraseña temporal', 'password', false, 'ayuda' => 'Déjala vacía y el sistema genera una. Al guardar verás el usuario y la contraseña para entregarlos. Al entrar, la persona deberá cambiarla en Mi perfil.'],
                ['img_perfil', 'Foto de perfil', 'imagen', false, 'blob' => true],
                ['firma', 'Firma digitalizada', 'imagen', false, 'blob' => true, 'ayuda' => 'Se usará en las notas impresas.'],
            ],
            'filtros' => [['u.id_rol', 'rol', 'Todos los roles', 'SELECT id_rol AS id, rol AS nombre FROM rol ORDER BY id_rol']],
            'antes_guardar' => function (array $datos, ?array $actual): array {
                // Solo un administrador puede crear administradores o tocar a uno
                $yo = usuario_actual();
                $es_total = fn($rol) => (bool) valor('SELECT acceso_total FROM seg_rol_config WHERE id_rol = ?', [(int) $rol]);
                if ($yo['rol'] !== 'admin') {
                    if ($es_total($datos['id_rol'] ?? 0) || ($actual && $es_total($actual['id_rol']))) {
                        throw new RuntimeException('Solo un administrador puede asignar o modificar usuarios con acceso total.');
                    }
                    if ($actual && (int) $actual['id_usua'] === (int) $yo['id'] && (int) $datos['id_rol'] !== (int) $actual['id_rol']) {
                        throw new RuntimeException('No puedes cambiar tu propio rol.');
                    }
                }
                if (!$actual && !isset($datos['password'])) $datos['password'] = clave_temporal();
                if (isset($datos['password'])) {
                    $p = $datos['password'];
                    if (mb_strlen($p) < 10 || !preg_match('/[A-Za-z]/', $p) || !preg_match('/[0-9]/', $p)) {
                        throw new RuntimeException('La contraseña debe tener al menos 10 caracteres, con letras y números.');
                    }
                    $GLOBALS['mdn_credenciales'] = ['usuario' => $datos['usuario'] ?? ($actual['usuario'] ?? ''), 'password' => $p,
                        'nombre' => trim(($datos['nombre'] ?? $actual['nombre'] ?? '') . ' ' . ($datos['papell'] ?? $actual['papell'] ?? '')), 'nuevo' => !$actual];
                    $datos['password'] = \Illuminate\Support\Facades\Hash::make($p);
                    $datos['debe_cambiar_password'] = 1;
                    if (!$actual) $datos['pass'] = '';
                }
                if (!$actual) $datos['u_activo'] = 'SI';
                if (!empty($datos['curp_u']) && !preg_match('/^[A-Z0-9]{18}$/', $datos['curp_u'])) {
                    throw new RuntimeException('La CURP debe tener 18 letras y números.');
                }
                if (!preg_match('/^[a-z0-9._-]{3,40}$/', $datos['usuario'] ?? '')) {
                    throw new RuntimeException('El usuario solo puede llevar letras minúsculas, números, punto, guion o guion bajo (mínimo 3).');
                }
                if (valor('SELECT 1 FROM reg_usuarios WHERE usuario = ? AND id_usua <> ?', [$datos['usuario'], (int) ($actual['id_usua'] ?? 0)])) {
                    throw new RuntimeException('Ya existe el usuario ' . $datos['usuario'] . '.');
                }
                foreach (['pre', 'sapell', 'curp_u', 'tel', 'email', 'cedp', 'cargp'] as $k) if (array_key_exists($k, $datos) && $datos[$k] === null) $datos[$k] = '';
                return $datos;
            },
            'antes_estado' => function (array $actual): void {
                if ((int) $actual['id_usua'] === (int) usuario_actual()['id']) throw new RuntimeException('No puedes desactivar tu propio usuario.');
            },
            'exportar' => true,
        ],

        // ------------------------------------------------------- DIAGNÓSTICOS (cat_diag)
        'diagnosticos' => [
            'permiso' => 'config.diagnosticos', 'titulo' => 'Catálogo de diagnósticos CIE-10', 'corto' => 'Diagnósticos', 'icono' => 'estetoscopio', 'singular' => 'diagnóstico', 'genero' => 'm',
            'descripcion' => 'Catálogo CIE-10 (NOM-024). El médico elige de aquí al escribir una nota; el sistema valida sexo y edad.',
            'tabla' => 'cat_diag', 'pk' => 'id_diag', 'alias' => 'd',
            'consulta' => 'SELECT d.* FROM cat_diag d',
            'buscar' => ['d.id_cie10', 'd.diagnostico'],
            'orden' => 'd.id_cie10',
            'activo' => 'activo', 'si_no' => true,
            'columnas' => [
                ['id_cie10', 'CIE-10', 'clave'],
                ['diagnostico', 'Diagnóstico'],
                ['id_sex', 'Sexo', 'sexo_cie'],
                ['linf', 'Edad mínima', 'edad_cie'],
                ['lsup', 'Edad máxima', 'edad_cie'],
            ],
            'form' => [
                ['id_cie10', 'Clave CIE-10', 'texto', true, 'max' => 10, 'mayusculas' => true, 'ayuda' => 'Sin punto. Ejemplo: K358'],
                ['diagnostico', 'Diagnóstico', 'texto', true, 'max' => 1500, 'completo' => true, 'mayusculas' => true],
                ['id_sex', 'Solo aplica a', 'select', true, 'opciones' => ['NO' => 'Ambos sexos', 'HOMBRE' => 'Hombres', 'MUJER' => 'Mujeres']],
                ['linf', 'Edad mínima', 'texto', false, 'max' => 4, 'mayusculas' => true, 'ayuda' => '3 números + H (horas), D (días), M (meses) o A (años). Ej. 028D'],
                ['lsup', 'Edad máxima', 'texto', false, 'max' => 4, 'mayusculas' => true, 'ayuda' => 'Ej. 120A'],
            ],
            'antes_guardar' => function (array $datos, ?array $actual): array {
                foreach (['linf', 'lsup'] as $k) if (!empty($datos[$k]) && !preg_match('/^[0-9]{3}[HDMA]$/', $datos[$k])) throw new RuntimeException('La edad se escribe con 3 números y H, D, M o A (ej. 028D).');
                $datos['id_3digitos'] = substr($datos['id_cie10'] ?? $actual['id_cie10'], 0, 3);
                return $datos;
            },
            'exportar' => true,
        ],

        // ---------------------------------------------------------- SERVICIOS (cat_servicios)
        'servicios' => [
            'permiso' => 'config.servicios', 'titulo' => 'Catálogo de servicios', 'corto' => 'Servicios', 'icono' => 'lista', 'singular' => 'servicio', 'genero' => 'm',
            'descripcion' => 'Lo que se cobra en la cuenta del paciente. La aseguradora decide cuál de los 4 precios aplica.',
            'tabla' => 'cat_servicios', 'pk' => 'id_serv', 'alias' => 's',
            'consulta' => 'SELECT s.* FROM cat_servicios s',
            'buscar' => ['s.serv_cve', 's.serv_desc', 's.codigo_sat', 's.grupo'],
            'orden' => 's.serv_desc',
            'activo' => 'serv_activo', 'si_no' => true,
            'columnas' => [
                ['serv_cve', 'Clave', 'clave'],
                ['serv_desc', 'Servicio', 'negritas'],
                ['serv_costo', $pr[1], 'dinero'],
                ['serv_costo2', $pr[2], 'dinero'],
                ['serv_costo3', $pr[3], 'dinero'],
                ['serv_costo4', $pr[4], 'dinero'],
                ['tipo', 'Tipo', 'tipo_servicio'],
                ['serv_umed', 'Unidad'],
                ['c_cveuni', 'Unidad SAT'],
                ['codigo_sat', 'Código SAT'],
            ],
            'form' => [
                ['serv_cve', 'Clave interna', 'texto', true, 'max' => 15, 'mayusculas' => true],
                ['codigo_sat', 'Código SAT (producto/servicio)', 'texto', false, 'max' => 50],
                ['serv_desc', 'Nombre del servicio', 'texto', true, 'max' => 150, 'completo' => true, 'mayusculas' => true],
                ['serv_costo', $pr[1], 'dinero', true],
                ['serv_costo2', $pr[2], 'dinero', true],
                ['serv_costo3', $pr[3], 'dinero', false],
                ['serv_costo4', $pr[4], 'dinero', false],
                ['tipo', 'Tipo', 'select', true, 'opciones' => TIPOS_SERVICIO],
                ['serv_umed', 'Unidad', 'select', true, 'opciones' => UNIDADES_SERVICIO],
                ['c_cveuni', 'Unidad de medida (SAT)', 'select', false, 'opciones' => UNIDADES_SAT],
                ['grupo', 'Grupo', 'texto', false, 'max' => 350, 'mayusculas' => true, 'ayuda' => 'Para laboratorio e imagen: química, hematología, rayos X…'],
                ['inmediato', 'Se cobra de inmediato', 'select', false, 'opciones' => SI_NO],
            ],
            'antes_guardar' => function (array $datos, ?array $actual): array {
                foreach (['codigo_sat', 'grupo', 'c_cveuni', 'inmediato'] as $k) if (array_key_exists($k, $datos) && $datos[$k] === null) $datos[$k] = $k === 'inmediato' ? 'NO' : '';
                return $datos;
            },
            'exportar' => true,
        ],

        // ------------------------------------------- MEDICAMENTOS Y MATERIALES (item)
        'productos' => [
            'permiso' => 'farmacia.inventario', 'titulo' => 'Catálogo de medicamentos y materiales', 'corto' => 'Medicamentos y materiales', 'icono' => 'farmacia', 'singular' => 'medicamento o material', 'genero' => 'm',
            'descripcion' => 'Lo que surte farmacia y se carga a la cuenta (tabla item). Cada aseguradora usa uno de los 4 precios.',
            'tabla' => 'item', 'pk' => 'item_id', 'alias' => 'p',
            'consulta' => 'SELECT p.*, t.item_type_desc AS surte, (SELECT IFNULL(SUM(x.stock_qty), 0) FROM stock x WHERE x.item_id = p.item_id) AS existencia
                            FROM item p LEFT JOIN item_type t ON t.item_type_id = p.item_type_id',
            'buscar' => ['p.item_code', 'p.item_name', 'p.item_grams', 'p.item_brand', 'p.tip_insumo', 'p.grupo', 'p.codigo_sat'],
            'orden' => 'p.item_name',
            'activo' => 'activo', 'si_no' => true,
            'columnas' => [
                ['item_code', 'Código', 'clave'],
                ['item_name', 'Descripción', 'negritas'],
                ['item_grams', 'Presentación'],
                ['item_brand', 'Marca / comercial'],
                ['surte', 'Surte'],
                ['item_max', 'Máximo', 'cantidad'],
                ['reorden', 'Reorden', 'cantidad'],
                ['item_min', 'Mínimo', 'cantidad'],
                ['item_cost', 'Costo', 'dinero'],
                ['item_price', $pr[1], 'dinero'],
                ['item_price2', $pr[2], 'dinero'],
                ['item_price3', $pr[3], 'dinero'],
                ['item_price4', $pr[4], 'dinero'],
                ['tip_insumo', 'Subfamilia'],
                ['grupo', 'Grupo'],
                ['controlado', 'Controlado', 'si_no'],
                ['existencia', 'Existencia', 'cantidad'],
            ],
            'form' => [
                ['item_code', 'Código', 'texto', true, 'max' => 50, 'mayusculas' => true],
                ['item_name', 'Descripción', 'texto', true, 'max' => 100, 'completo' => true, 'mayusculas' => true],
                ['item_grams', 'Presentación', 'texto', false, 'max' => 250, 'mayusculas' => true, 'ayuda' => 'Ej. 500 MG/ 2 ML · CAJA CON 10'],
                ['item_brand', 'Marca o nombre comercial', 'texto', false, 'max' => 350, 'mayusculas' => true],
                ['item_type_id', 'Surte', 'select', true, 'sql' => 'SELECT item_type_id AS id, item_type_desc AS nombre FROM item_type ORDER BY item_type_desc'],
                ['item_max', 'Máximo', 'entero', false],
                ['reorden', 'Reorden', 'entero', false],
                ['item_min', 'Mínimo', 'entero', false],
                ['item_cost', 'Costo', 'dinero', false],
                ['item_price', $pr[1], 'dinero', true],
                ['item_price2', $pr[2], 'dinero', false],
                ['item_price3', $pr[3], 'dinero', false],
                ['item_price4', $pr[4], 'dinero', false],
                ['tip_insumo', 'Subfamilia', 'texto', false, 'max' => 350, 'mayusculas' => true, 'ayuda' => 'Ej. ANTIBIOTICO, ANALGÉSICO, MATERIAL'],
                ['grupo', 'Grupo', 'select', true, 'opciones' => ['MEDICAMENTOS' => 'Medicamentos', 'MATERIALES' => 'Materiales']],
                ['controlado', 'Controlado', 'select', true, 'opciones' => ['NO' => 'No', 'SI' => 'Sí (solo con receta)']],
                ['codigo_sat', 'Código SAT', 'texto', false, 'max' => 50],
                ['c_cveuni', 'Unidad (SAT)', 'select', false, 'opciones' => UNIDADES_SAT],
            ],
            'antes_guardar' => function (array $datos, ?array $actual): array {
                foreach (['item_grams', 'item_brand', 'tip_insumo', 'codigo_sat', 'c_cveuni'] as $k) if (array_key_exists($k, $datos) && $datos[$k] === null) $datos[$k] = '';
                return $datos;
            },
            'exportar' => true,
        ],

        // ------------------------------------- MATERIALES DE QUIRÓFANO / CEYE (material_ceye)
        'materiales_ceye' => [
            'permiso' => 'farmacia.inventario', 'titulo' => 'Catálogo de materiales de quirófano (CEYE)', 'corto' => 'Materiales de quirófano', 'icono' => 'maletin', 'singular' => 'material de quirófano', 'genero' => 'm',
            'descripcion' => 'Lo que surte la Farmacia Quirófano y se carga a la cuenta como material de CEYE (tabla material_ceye). Cada aseguradora usa uno de los 4 precios.',
            'tabla' => 'material_ceye', 'pk' => 'material_id', 'alias' => 'p',
            'consulta' => 'SELECT p.*, t.item_type_desc AS surte, (SELECT IFNULL(SUM(x.stock_qty), 0) FROM stock_ceye x WHERE x.item_id = p.material_id) AS existencia
                            FROM material_ceye p LEFT JOIN item_type t ON t.item_type_id = p.material_tipo',
            'buscar' => ['p.material_codigo', 'p.material_nombre', 'p.material_contenido', 'p.material_fabricante', 'p.tip_insumo', 'p.grupo', 'p.codigo_sat'],
            'orden' => 'p.material_nombre',
            'activo' => 'activo', 'si_no' => true,
            'columnas' => [
                ['material_codigo', 'Código', 'clave'],
                ['material_nombre', 'Descripción', 'negritas'],
                ['material_contenido', 'Presentación'],
                ['material_fabricante', 'Fabricante'],
                ['surte', 'Surte'],
                ['item_max', 'Máximo', 'cantidad'],
                ['item_min', 'Mínimo', 'cantidad'],
                ['item_cost', 'Costo', 'dinero'],
                ['material_precio', $pr[1], 'dinero'],
                ['material_precio2', $pr[2], 'dinero'],
                ['material_precio3', $pr[3], 'dinero'],
                ['material_precio4', $pr[4], 'dinero'],
                ['tip_insumo', 'Subfamilia'],
                ['grupo', 'Grupo'],
                ['material_controlado', 'Controlado', 'si_no'],
                ['existencia', 'Existencia', 'cantidad'],
            ],
            'form' => [
                ['material_codigo', 'Código', 'texto', true, 'max' => 35, 'mayusculas' => true],
                ['material_nombre', 'Descripción', 'texto', true, 'max' => 100, 'completo' => true, 'mayusculas' => true],
                ['material_contenido', 'Presentación', 'texto', false, 'max' => 250, 'mayusculas' => true, 'ayuda' => 'Ej. CAJA CON 50 · CALIBRE 3-0'],
                ['material_fabricante', 'Fabricante o marca', 'texto', false, 'max' => 350, 'mayusculas' => true],
                ['material_tipo', 'Surte', 'select', true, 'sql' => 'SELECT item_type_id AS id, item_type_desc AS nombre FROM item_type ORDER BY item_type_desc'],
                ['item_max', 'Máximo', 'entero', false],
                ['item_min', 'Mínimo', 'entero', false],
                ['item_cost', 'Costo', 'dinero', false],
                ['material_precio', $pr[1], 'dinero', true],
                ['material_precio2', $pr[2], 'dinero', false],
                ['material_precio3', $pr[3], 'dinero', false],
                ['material_precio4', $pr[4], 'dinero', false],
                ['tip_insumo', 'Subfamilia', 'texto', false, 'max' => 350, 'mayusculas' => true, 'ayuda' => 'Ej. SUTURA, GASA, GUANTE'],
                ['grupo', 'Grupo', 'select', true, 'opciones' => ['MATERIALES' => 'Materiales', 'MEDICAMENTOS' => 'Medicamentos']],
                ['material_controlado', 'Controlado', 'select', true, 'opciones' => ['NO' => 'No', 'SI' => 'Sí (solo con receta)']],
                ['codigo_sat', 'Código SAT', 'texto', false, 'max' => 50],
                ['c_cveuni', 'Unidad (SAT)', 'select', false, 'opciones' => UNIDADES_SAT],
            ],
            'antes_guardar' => function (array $datos, ?array $actual): array {
                foreach (['material_contenido', 'material_fabricante', 'tip_insumo', 'codigo_sat', 'c_cveuni', 'c_nombre'] as $k) if (!isset($datos[$k])) $datos[$k] = $actual[$k] ?? '';
                foreach (['item_cost', 'material_precio2', 'material_precio3', 'material_precio4', 'item_min', 'item_max'] as $k) if (array_key_exists($k, $datos) && $datos[$k] === null) $datos[$k] = 0;
                return $datos;
            },
            'exportar' => true,
        ],

        // ------------------------------------------------------- ASEGURADORAS (cat_aseg)
        'aseguradoras' => [
            'permiso' => 'config.aseguradoras', 'titulo' => 'Aseguradoras y tipos de paciente', 'corto' => 'Aseguradoras', 'icono' => 'escudo', 'singular' => 'aseguradora', 'genero' => 'f',
            'descripcion' => 'Cada aseguradora cobra con uno de los 4 precios del catálogo de servicios.',
            'tabla' => 'cat_aseg', 'pk' => 'id_aseg', 'alias' => 'a',
            'consulta' => 'SELECT a.* FROM cat_aseg a',
            'buscar' => ['a.aseg'],
            'orden' => 'a.aseg',
            'activo' => 'aseg_activo', 'si_no' => true,
            'columnas' => [
                ['aseg', 'Aseguradora', 'negritas'],
                ['tip_precio', 'Precio que aplica', 'tipo_precio'],
            ],
            'form' => [
                ['aseg', 'Nombre', 'texto', true, 'max' => 50, 'completo' => true, 'mayusculas' => true],
                ['tip_precio', 'Precio que aplica', 'select', true, 'opciones' => TIPOS_PRECIO],
            ],
            'exportar' => true,
        ],

        // ------------------------------------------------- DIETAS Y ESPECIALIDADES
        'dietas' => $catalogo_simple('cat_dietas', 'id_dieta', 'dieta', 'dieta_activo', 'config.dietas', 'Catálogo de dietas', 'Dietas', 'cubiertos', 'dieta',
            'Dietas que el médico indica y que ve el servicio de nutrición.', 'Dieta'),
        'especialidades' => $catalogo_simple('cat_espec', 'id_espec', 'espec', 'espec_activo', 'config.especialidades', 'Catálogo de especialidades', 'Especialidades', 'medico', 'especialidad',
            'Especialidades del personal médico.', 'Especialidad'),
    ];
}

/** Encabezado de cada precio con la aseguradora que lo usa, como en SIMA: "Precio 1 PARTICULAR +2". */
function precios_etiquetas(): array
{
    $r = [1 => 'Precio 1', 2 => 'Precio 2', 3 => 'Precio 3', 4 => 'Precio 4'];
    try {
        foreach (filas("SELECT tip_precio, GROUP_CONCAT(aseg ORDER BY id_aseg SEPARATOR ', ') AS n FROM cat_aseg WHERE aseg_activo = 'SI' GROUP BY tip_precio") as $x) {
            $n = explode(', ', $x['n']);
            if (isset($r[(int) $x['tip_precio']])) $r[(int) $x['tip_precio']] .= ' ' . mb_strtoupper($n[0]) . (count($n) > 1 ? ' +' . (count($n) - 1) : '');
        }
    } catch (\Throwable) {}
    return $r;
}

/* =====================================================================
   Motor común
   ===================================================================== */

/** Lista con búsqueda, filtro de estado y páginas. */
function cat_lista(array $d, string $q, string $estado, int $pagina, int $por_pagina = 25, bool $todo = false, array $filtros = []): array
{
    $where = [];
    $params = [];
    foreach ($d['filtros'] ?? [] as [$col, $nombre]) {
        if (($filtros[$nombre] ?? '') !== '') { $where[] = "$col = ?"; $params[] = $filtros[$nombre]; }
    }
    if ($q !== '') {
        $partes = [];
        foreach ($d['buscar'] as $col) { $partes[] = "$col LIKE ?"; $params[] = '%' . $q . '%'; }
        $where[] = '(' . implode(' OR ', $partes) . ')';
    }
    if (!empty($d['activo']) && in_array($estado, ['1', '0'], true)) {
        $where[] = $d['alias'] . '.' . $d['activo'] . ' = ?';
        $params[] = !empty($d['si_no']) ? ($estado === '1' ? 'SI' : 'NO') : (int) $estado;
    }
    // Si la consulta ya trae WHERE (catálogos de catalogo_opciones), se agrega con AND
    $une = stripos($d['consulta'], ' WHERE ') !== false ? ' AND ' : ' WHERE ';
    $sql = $d['consulta'] . ($where ? $une . implode(' AND ', $where) : '');
    $total = (int) valor('SELECT COUNT(*) FROM (' . $sql . ') t', $params);
    $sql .= ' ORDER BY ' . $d['orden'];
    if (!$todo) $sql .= ' LIMIT ' . (int) $por_pagina . ' OFFSET ' . (int) (max(1, $pagina) - 1) * $por_pagina;
    return [filas($sql, $params), $total];
}

function cat_registro(array $d, $id): ?array
{
    $extra = '';
    $params = [$id];
    foreach ($d['fijos'] ?? [] as $k => $v) { $extra .= " AND `$k` = ?"; $params[] = $v; }
    return fila('SELECT * FROM ' . $d['tabla'] . ' WHERE ' . $d['pk'] . ' = ?' . $extra, $params);
}

/** Opciones de un campo select (fijas o desde la base). */
function cat_opciones(array $campo): array
{
    if (isset($campo['opciones'])) return $campo['opciones'];
    return array_column(filas($campo['sql']), 'nombre', 'id');
}

/** Guarda (nuevo o edición). Regresa el valor de la llave. */
function cat_guardar(array $d, array $post, array $files)
{
    $pk = $d['pk'];
    $id = trim((string) ($post['_id'] ?? ''));
    $actual = $id !== '' ? cat_registro($d, $id) : null;
    if ($id !== '' && !$actual) throw new RuntimeException('El registro ya no existe.');

    $datos = [];
    foreach ($d['form'] as $c) {
        [$campo, $etiqueta, $tipo] = $c;
        $req = $c[3] ?? false;
        if (!empty($c['solo_nuevo']) && $actual) continue;

        if ($tipo === 'imagen') {
            if (!empty($files[$campo]) && !empty($c['blob'])) {
                // La base anterior guarda la imagen dentro del registro (longblob)
                $datos[$campo] = imagen_binaria($files[$campo]);
            } elseif (!empty($files[$campo])) {
                $datos[$campo] = guardar_imagen($files[$campo], $c['carpeta']);
                if ($actual && !empty($actual[$campo])) \Illuminate\Support\Facades\Storage::disk('local')->delete($c['carpeta'] . '/' . $actual[$campo]);
            }
            continue;
        }

        $v = trim((string) ($post[$campo] ?? ''));
        if ($tipo === 'password') {
            if ($v !== '') $datos['password'] = $v;
            continue;
        }
        if (!empty($c['mayusculas'])) $v = mb_strtoupper($v);
        if (!empty($c['minusculas'])) $v = mb_strtolower($v);
        if ($v === '' && $req === true) throw new RuntimeException('Falta: ' . $etiqueta . '.');
        if (isset($c['max']) && mb_strlen($v) > $c['max']) throw new RuntimeException($etiqueta . ': máximo ' . $c['max'] . ' caracteres.');

        switch ($tipo) {
            case 'dinero':
            case 'entero':
                $v = $v === '' ? '0' : str_replace([',', '$', ' '], '', $v);
                if (!is_numeric($v) || $v < 0) throw new RuntimeException($etiqueta . ': escribe una cantidad válida.');
                if ($tipo === 'entero') $v = (string) (int) $v;
                break;
            case 'fecha':
                if ($v !== '' && !DateTime::createFromFormat('Y-m-d', $v)) throw new RuntimeException($etiqueta . ': fecha no válida.');
                break;
            case 'correo':
                if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('El correo no es válido.');
                break;
            case 'select':
                if ($v !== '' && !array_key_exists($v, cat_opciones($c))) throw new RuntimeException($etiqueta . ': opción no válida.');
                break;
        }
        $datos[$campo] = $v === '' ? null : $v;
    }

    if (isset($d['antes_guardar'])) $datos = $d['antes_guardar']($datos, $actual);
    // Lo nuevo entra activo
    if (!$actual && !empty($d['activo']) && !array_key_exists($d['activo'], $datos)) $datos[$d['activo']] = !empty($d['si_no']) ? 'SI' : 1;
    $datos = sin_nulos($d['tabla'], $datos);

    if ($actual) {
        if (!$datos) return $id;
        // Qué cambió exactamente (para la auditoría: antes y después)
        $antes = $despues = [];
        foreach ($datos as $k => $v) {
            if ($k === 'debe_cambiar_password') continue;
            if ($k === 'password') { $antes['contraseña'] = '—'; $despues['contraseña'] = 'cambiada'; continue; }
            if (in_array($k, ['foto', 'firma', 'img_perfil'], true)) { $antes[$k] = $actual[$k] ? 'imagen' : '—'; $despues[$k] = 'imagen nueva'; continue; }
            if ((string) ($actual[$k] ?? '') !== (string) ($v ?? '')) { $antes[$k] = $actual[$k]; $despues[$k] = $v; }
        }
        $sets = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($datos)));
        q('UPDATE ' . $d['tabla'] . " SET $sets WHERE $pk = ?", array_merge(array_values($datos), [$id]));
        if ($despues) \App\Support\Auditoria::registrar('config.editar', $d['tabla'], $id, $despues, $antes, null, $d['corto'] . ' · ' . cat_nombre($d, array_merge($actual, $datos)));
        return $id;
    }
    $datos += $d['fijos'] ?? [];
    $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($datos)));
    q('INSERT INTO ' . $d['tabla'] . " ($cols) VALUES (" . implode(', ', array_fill(0, count($datos), '?')) . ')', array_values($datos));
    $nuevo = !empty($d['pk_texto']) ? $datos[$pk] : ultimo_id();
    $limpio = array_diff_key($datos, ['password' => 1, 'debe_cambiar_password' => 1, 'pass' => 1, 'img_perfil' => 1, 'firma' => 1]);
    \App\Support\Auditoria::registrar('config.crear', $d['tabla'], $nuevo, $limpio, null, null, $d['corto'] . ' · ' . cat_nombre($d, $datos));
    return $nuevo;
}

/** Nombre legible de un registro para la auditoría (Cama 101, usuario lcastillo…). */
function cat_nombre(array $d, array $f): string
{
    if (!empty($f['numero']))  return 'Cama ' . $f['numero'];
    if (!empty($f['num_cama'])) return 'Cama ' . $f['num_cama'];
    if (!empty($f['id_cie10'])) return $f['id_cie10'] . ' · ' . mb_substr((string) ($f['diagnostico'] ?? ''), 0, 80);
    if (!empty($f['serv_cve'])) return $f['serv_cve'] . ' · ' . ($f['serv_desc'] ?? '');
    if (!empty($f['item_code'])) return $f['item_code'] . ' · ' . ($f['item_name'] ?? '');
    foreach (['aseg', 'dieta', 'espec'] as $k) if (!empty($f[$k])) return (string) $f[$k];
    if (!empty($f['usuario'])) return (string) $f['usuario'];
    if (!empty($f['clave']))   return $f['clave'] . (!empty($f['nombre']) ? ' · ' . $f['nombre'] : (!empty($f['descripcion']) ? ' · ' . $f['descripcion'] : ''));
    if (!empty($f['nombre']))  return (string) $f['nombre'];
    return (string) ($f[$d['pk']] ?? '');
}

/** Activa o desactiva un registro. */
function cat_cambiar_estado(array $d, $id): bool
{
    $actual = cat_registro($d, $id);
    if (!$actual) throw new RuntimeException('El registro ya no existe.');
    if (isset($d['antes_estado'])) $d['antes_estado']($actual);
    $nuevo = cat_es_activo($d, $actual) ? 0 : 1;
    $valor = fn(int $x) => !empty($d['si_no']) ? ($x ? 'SI' : 'NO') : $x;
    q('UPDATE ' . $d['tabla'] . ' SET ' . $d['activo'] . ' = ? WHERE ' . $d['pk'] . ' = ?', [$valor($nuevo), $id]);
    \App\Support\Auditoria::registrar($nuevo ? 'config.activar' : 'config.desactivar', $d['tabla'], $id,
        [$d['activo'] => $valor($nuevo)], [$d['activo'] => $valor(1 - $nuevo)], null, $d['corto'] . ' · ' . cat_nombre($d, $actual));
    return (bool) $nuevo;
}

/** ¿El registro está activo? (la base anterior usa 'SI'/'NO'; otras tablas 1/0) */
function cat_es_activo(array $d, array $f): bool
{
    if (empty($d['activo'])) return true;
    $v = $f[$d['activo']] ?? null;
    return !empty($d['si_no']) ? strtoupper((string) $v) === 'SI' : (bool) $v;
}

/** Descarga la lista (con la búsqueda actual) como archivo que abre Excel. */
function cat_exportar(array $d, string $clave, string $q, string $estado, array $filtros = []): never
{
    requiere_permiso('exportar');
    [$filas] = cat_lista($d, $q, $estado, 1, 0, true, $filtros);
    $columnas = array_merge($d['columnas'], !empty($d['activo']) ? [[$d['activo'], 'Activo']] : []);
    \App\Support\Auditoria::registrar('exportar', $d['tabla'], null, ['busqueda' => $q, 'registros' => count($filas)], null, null, $d['corto']);
    descargar(csv_descarga($clave . '_' . date('Y-m-d') . '.csv', array_map(fn($c) => $c[1], $columnas),
        array_map(fn($f) => array_map(function ($c) use ($f, $d) {
            $v = $f[$c[0]] ?? '';
            if (!empty($d['activo']) && $c[0] === $d['activo']) return cat_es_activo($d, $f) ? 'Sí' : 'No';
            return $v;
        }, $columnas), $filas)));
}

/** Contraseña temporal fácil de dictar: 3 letras + 4 números + 3 letras (sin letras que se confunden). */
/**
 * La base anterior casi no acepta NULL: un campo vacío se guarda como '' (texto) o 0 (número)
 * cuando la columna es NOT NULL. Las que sí aceptan NULL se dejan igual.
 */
function sin_nulos(string $tabla, array $datos): array
{
    static $cols = [];
    $cols[$tabla] ??= array_column(filas('SELECT column_name AS c, data_type AS t, is_nullable AS n FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?', [$tabla]), null, 'c');
    foreach ($datos as $k => $v) {
        $c = $cols[$tabla][$k] ?? null;
        if ($v !== null || !$c || $c['n'] === 'YES') continue;
        $datos[$k] = match (true) {
            in_array($c['t'], ['int', 'tinyint', 'smallint', 'mediumint', 'bigint', 'decimal', 'float', 'double'], true) => 0,
            in_array($c['t'], ['date', 'datetime', 'timestamp'], true) => $c['t'] === 'date' ? '0000-00-00' : '0000-00-00 00:00:00',
            default => '',
        };
    }
    return $datos;
}

/** Lee una imagen subida y regresa sus bytes (para columnas longblob de la base anterior). */
function imagen_binaria($f): string
{
    if (!$f instanceof \Illuminate\Http\UploadedFile || !$f->isValid()) throw new RuntimeException('No se pudo subir la imagen.');
    if ($f->getSize() > 2 * 1024 * 1024) throw new RuntimeException('La imagen pesa más de 2 MB.');
    if (!in_array($f->getMimeType(), ['image/png', 'image/jpeg', 'image/webp'], true)) throw new RuntimeException('La imagen debe ser PNG, JPG o WEBP.');
    return file_get_contents($f->getRealPath());
}

/** Edad CIE-10 '028D' → '28 días'. */
function edad_cie(string $v): string
{
    if (!preg_match('/^(\d{3})([HDMA])$/', $v, $m)) return $v === '' ? '' : e($v);
    $n = (int) $m[1];
    $u = ['H' => ['hora', 'horas'], 'D' => ['día', 'días'], 'M' => ['mes', 'meses'], 'A' => ['año', 'años']][$m[2]];
    return $n . ' ' . ($n === 1 ? $u[0] : $u[1]);
}

function clave_temporal(): string
{
    $l = 'abcdefghjkmnpqrstuvwxyz';
    $x = fn(int $n) => implode('', array_map(fn() => $l[random_int(0, strlen($l) - 1)], range(1, $n)));
    return ucfirst($x(3)) . random_int(1000, 9999) . $x(3);
}

/** Valida y guarda una imagen subida. Privada: storage/app/private/<carpeta>. Pública: storage/app/public/<carpeta>. */
function guardar_imagen($f, string $carpeta, bool $publica = false): string
{
    if (!$f instanceof UploadedFile || !$f->isValid()) throw new RuntimeException('No se pudo subir la imagen (archivo muy grande o incompleto).');
    if ($f->getSize() > 2 * 1024 * 1024) throw new RuntimeException('La imagen pesa más de 2 MB.');
    $tipos = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    $mime = $f->getMimeType();
    if (!isset($tipos[$mime])) throw new RuntimeException('Solo se aceptan imágenes PNG, JPG o WEBP.');
    $nombre = bin2hex(random_bytes(12)) . '.' . $tipos[$mime];
    if (!$f->storeAs($carpeta, $nombre, $publica ? 'public' : 'local')) throw new RuntimeException('No se pudo guardar la imagen.');
    return $nombre;
}

/**
 * Pestañas de Configuración, en orden, solo las que el usuario puede ver.
 * [clave => [texto, ícono, dirección, permiso]]
 */
function config_secciones(): array
{
    $c = catalogos();
    $todas = [];
    $todas['camas'] = [$c['camas']['corto'], $c['camas']['icono'], 'configuracion?s=camas', 'config.camas'];
    // Personal y accesos: usuarios + roles y permisos en una sola pestaña
    if (puede('config.personal') || puede('config.roles')) {
        $todas['personal'] = ['Personal y accesos', 'personal', puede('config.personal') ? 'configuracion?s=personal' : 'configuracion/roles', null];
    }
    foreach (['diagnosticos', 'servicios', 'aseguradoras', 'dietas', 'especialidades'] as $k) $todas[$k] = [$c[$k]['corto'], $c[$k]['icono'], 'configuracion?s=' . $k, $c[$k]['permiso']];
    $todas['imagenes'] = ['Imágenes', 'imagen', 'configuracion?s=imagenes', 'config.imagenes'];
    if (\App\Support\Permisos::configurar(auth()->user())) $todas['nom024'] = ['Catálogos NOM-024', 'lista', 'configuracion/catalogos_nom', null];
    $todas['auditoria'] = ['Auditoría', 'huella', 'configuracion/auditoria', 'auditoria'];
    return array_filter($todas, fn($x) => $x[3] === null || puede($x[3]));
}

/** Encabezado y barra de pestañas comunes a todas las secciones de Configuración. */
function config_encabezado(string $activa): string
{
    $h = '<section class="tarjeta encabezado"><div class="encabezado__titulo"><span class="icono-grande">' . icono('config') . '</span>'
       . '<div><h1>Configuración del sistema</h1><div class="subtitulo">Catálogos, personal, permisos, imágenes y auditoría del hospital.</div></div></div></section>';
    $h .= '<nav class="subnav" aria-label="Secciones de configuración">';
    foreach (config_secciones() as $k => [$txt, $ico, $dir]) {
        $es = $k === $activa;
        $h .= '<a class="subnav__item' . ($es ? ' activo' : '') . '" href="' . e(url($dir)) . '"' . ($es ? ' aria-current="page"' : '') . '>' . icono($ico) . e($txt) . '</a>';
    }
    return $h . '</nav>';
}

/** Selector "Usuarios | Roles y permisos | Permisos por persona" dentro de Personal y accesos. */
function personal_vistas(string $activa): string
{
    $v = [];
    if (puede('config.personal')) $v['usuarios'] = ['Usuarios', 'pacientes', 'configuracion?s=personal'];
    if (puede('config.roles'))    $v['roles']    = ['Roles y permisos', 'llave', 'configuracion/roles'];
    if (puede('config.roles'))    $v['personas'] = ['Permisos por persona', 'usuario', 'configuracion/permisos_persona'];
    if (count($v) < 2) return '';
    $h = '<nav class="segmentos" aria-label="Personal y accesos">';
    foreach ($v as $k => [$txt, $ico, $dir]) {
        $h .= '<a class="segmento' . ($k === $activa ? ' activo' : '') . '" href="' . e(url($dir)) . '"' . ($k === $activa ? ' aria-current="page"' : '') . '>' . icono($ico) . e($txt) . '</a>';
    }
    return $h . '</nav>';
}

/** Permisos que abren Configuración (basta uno). */
function permisos_config(): array
{
    return \App\Support\MatrizPermisos::config();
}
/** Dibuja una celda según su tipo. */
function cat_celda(array $col, array $f): string
{
    $v = $f[$col[0]] ?? null;
    switch ($col[2] ?? '') {
        case 'negritas':    return '<span class="negritas">' . e($v) . '</span>';
        case 'clave':       return '<span class="chip chip--primario">' . e($v) . '</span>';
        case 'chip':        return $v ? '<span class="chip">' . e($v) . '</span>' : '';
        case 'dinero':      return dinero($v);
        case 'alerta':      return $v && strtoupper(trim($v)) !== 'N/A' ? '<span class="chip ' . (stripos($v, 'RIESGO') !== false ? 'chip--peligro' : 'chip--aviso') . '">' . e($v) . '</span>' : '';
        case 'cantidad':    return e(rtrim(rtrim(number_format((float) $v, 2), '0'), '.'));
        case 'fecha':       return $v ? e(fecha_hora($v)) : '<span class="texto-tenue">Nunca</span>';
        case 'tipo_servicio': return $v ? '<span class="chip">' . e(TIPOS_SERVICIO[$v] ?? $v) . '</span>' : '';
        case 'tipo_cama':   return $v ? '<span class="chip">' . e(TIPOS_CAMA[$v] ?? mb_convert_case((string) $v, MB_CASE_TITLE)) . '</span>' : '';
        case 'sexo_cie':    return $v === 'HOMBRE' ? 'Hombres' : ($v === 'MUJER' ? 'Mujeres' : '<span class="texto-tenue">Ambos</span>');
        case 'edad_cie':    return edad_cie((string) $v);
        case 'si_no':       return strtoupper((string) $v) === 'SI' ? '<span class="chip chip--aviso">Sí</span>' : '<span class="texto-tenue">No</span>';
        case 'tipo_precio': return e(TIPOS_PRECIO[(int) $v] ?? $v);
        case 'iva':         return (float) $v > 0 ? e(round((float) $v * 100) . ' %') : '<span class="texto-tenue">Exento</span>';
        case 'rol':         return '<span class="chip chip--rol" style="--rol:' . e($f['rol_color'] ?? '#5A6383') . '">' . e($v) . '</span>'
                                 . (!empty($f['debe_cambiar_password']) ? ' <span class="chip chip--aviso" title="Debe cambiar su contraseña al entrar">Clave temporal</span>' : '');
        case 'cama_estado':
            $chip_cama = ['LIBRE' => 'chip--ok', 'OCUPADA' => 'chip--peligro', 'LISTA' => 'chip--rosa', 'LIMPIEZA' => 'chip--aviso', 'MANTENIMIENTO' => 'chip--aviso'];
            $txt_cama = ESTADOS_CAMA + ['OCUPADA' => 'Ocupada'];
            $v = strtoupper((string) $v);
            return '<span class="chip ' . ($chip_cama[$v] ?? '') . '">' . e($txt_cama[$v] ?? $v) . '</span>';
        case 'persona':
            $foto = $f['foto'] ? '<img class="avatar avatar--foto" src="' . url('usuarios/' . (int) $f['id'] . '/foto') . '" alt="">'
                               : '<span class="avatar">' . e(iniciales($f['nombre'], $f['apellidos'])) . '</span>';
            return '<span class="persona">' . $foto . '<span><b>' . e($v) . '</b><small>' . e($f['especialidad'] ?? '') . '</small></span></span>';
    }
    return e((string) $v);
}

/** Datos que la ventana de edición necesita para llenar el formulario. */
function cat_datos_edicion(array $d, array $f): string
{
    $r = ['_id' => (string) $f[$d['pk']]];
    foreach ($d['form'] as $c) {
        if ($c[2] === 'password') continue;
        if ($c[2] === 'imagen') { $r['__tiene_' . $c[0]] = !empty($f[$c[0]]); continue; }
        $r[$c[0]] = $f[$c[0]] ?? '';
    }
    return e(json_encode($r, JSON_UNESCAPED_UNICODE));
}

