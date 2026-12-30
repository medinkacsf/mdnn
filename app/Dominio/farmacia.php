<?php
/*
 * FARMACIAS sobre las tablas de SIMA, con el almacén central del proyecto PHP.
 *
 *  · Farmacia Central (3): compra (entradas con factura, lote y caducidad) y surte a las otras dos.
 *      stock_central (un renglón por lote) · entradas_central · salidas_central
 *  · Farmacia Hospitalaria (1): catálogo item · stock · entradas_farmacia · devolucion · historial_salidas
 *      Vales de enfermería en cart_almacen, venta al público en ventas_publico, paquetes en paquetes_farmacia.
 *  · Farmacia Quirófano / CEYE (2): catálogo material_ceye · stock_ceye · entradas_ceye · devolucion_ceye
 *      Paquetes en paquetes_ceye. Lo cargado al paciente va a dat_ctapac con prod_serv 'PC' (como SIMA).
 *
 *  Pedido:     Hospitalaria/Quirófano solicita (pedidos_almacen) → la Central surte por lotes, primero lo que
 *              caduca antes (pedidos_almacen_lotes, sale de stock_central, "en camino") → la farmacia confirma
 *              de recibido y entra a su inventario con el mismo lote y caducidad.
 *  Devolución: la farmacia devuelve a la Central (sale de su inventario, devoluciones_central PENDIENTE) →
 *              la Central acepta (entra a su lote) o rechaza (regresa a la farmacia).
 *  Las cantidades son enteras, como en las tablas de SIMA.
 */

/** id => datos de cada farmacia. 'cat' = catálogo que maneja (F = item, C = material_ceye; la Central maneja los dos). */
const ALMACENES = [
    3 => ['nombre' => 'Farmacia Central', 'clave' => 'central', 'stock' => 'stock_central', 'entradas' => 'entradas_central', 'devol' => 'devoluciones_central',
          'color' => '#0E8F7E', 'permiso' => 'farmacia.central', 'cat' => null, 'frase' => 'Almacén general: compra, recibe y surte a Hospitalaria y a Quirófano.'],
    1 => ['nombre' => 'Farmacia Hospitalaria', 'clave' => 'hospitalaria', 'stock' => 'stock', 'entradas' => 'entradas_farmacia', 'devol' => 'devolucion',
          'color' => '#1F63E0', 'permiso' => 'farmacia.hospitalaria', 'cat' => 'F', 'frase' => 'Surte los vales de medicamentos e insumos de los pacientes.'],
    2 => ['nombre' => 'Farmacia Quirófano', 'clave' => 'quirofano', 'stock' => 'stock_ceye', 'entradas' => 'entradas_ceye', 'devol' => 'devolucion_ceye',
          'color' => '#7B3FE4', 'permiso' => 'farmacia.quirofano', 'cat' => 'C', 'frase' => 'Materiales y paquetes para cirugía (CEYE).'],
];

/** Catálogos: F = medicamentos y materiales (item), C = materiales de quirófano (material_ceye). */
const CATALOGOS_FARMACIA = ['F' => 'Medicamentos y materiales', 'C' => 'Materiales de quirófano (CEYE)'];

const MOTIVOS_AJUSTE = ['MERMA' => 'Merma o daño', 'CADUCADO' => 'Caducado', 'AJUSTE INVENTARIO' => 'Ajuste por conteo físico', 'CONSUMO INTERNO' => 'Consumo interno'];
const MOTIVOS_ENTRADA_AJUSTE = ['INVENTARIO INICIAL' => 'Inventario inicial', 'AJUSTE INVENTARIO' => 'Ajuste por conteo físico (sobrante)', 'DONACIÓN' => 'Donación'];
const ESTATUS_PEDIDO = ['SOLICITADO' => ['Por surtir', 'chip--aviso'], 'ENVIADO' => ['En camino', 'chip--info'], 'RECIBIDO' => ['Recibido', 'chip--ok'], 'CANCELADO' => ['Cancelado', 'chip--peligro']];

/* ============================================================ Generales */

function farmacia_id(string $clave): int
{
    foreach (ALMACENES as $id => $a) if ($a['clave'] === $clave) return $id;
    throw new RuntimeException('Farmacia no válida.');
}

/** Farmacias que la persona puede abrir. */
function farmacia_almacenes(): array
{
    return array_filter(ALMACENES, fn($a) => puede($a['permiso']) || puede('farmacia.inventario'));
}

function almacen_tabla(int $almacen): string
{
    return ALMACENES[$almacen]['stock'] ?? throw new RuntimeException('Almacén no válido.');
}

function farmacia_catalogo(int $almacen): string
{
    return ALMACENES[$almacen]['cat'] ?? throw new RuntimeException('La Farmacia Central maneja los dos catálogos: indica cuál.');
}

/** Consulta normalizada del catálogo: id, clave, nombre, concentracion (presentación), contenido (marca), precio_1..4, costo, controlado, activo, minimo, maximo, reorden. */
function catalogo_sql(string $cat): string
{
    return $cat === 'C' ? T_MATERIALES : T_PRODUCTOS;
}

/** Un producto del catálogo, con 'texto' (nombre y presentación). */
function farmacia_producto(string $cat, int $id, bool $solo_activo = false): ?array
{
    $p = fila('SELECT * FROM ' . catalogo_sql($cat) . ' x WHERE id = ?', [$id]);
    if (!$p || ($solo_activo && !$p['activo'])) return null;
    $p['texto'] = trim($p['nombre'] . ' ' . $p['concentracion']);
    $p['cat'] = $cat;
    return $p;
}

function producto_txt(string $cat, int $id): string
{
    return farmacia_producto($cat, $id)['texto'] ?? 'PRODUCTO ' . $id;
}

/** Lista para elegir: productos activos del catálogo con su existencia en el almacén. */
function farmacia_lista_productos(int $almacen, ?string $cat = null, bool $controlados = true): array
{
    $cat = $cat ?? farmacia_catalogo($almacen);
    $t = almacen_tabla($almacen);
    $filtro = $almacen === 3 ? " AND s.catalogo = '$cat'" : '';
    return filas("SELECT p.id, TRIM(CONCAT(p.nombre, ' ', IFNULL(p.concentracion, ''))) AS nombre, p.clave, IF(p.controlado, 'SI', 'NO') AS controlado,
                         IFNULL((SELECT SUM(s.stock_qty) FROM $t s WHERE s.item_id = p.id$filtro), 0) AS existencia
                    FROM " . catalogo_sql($cat) . " p WHERE p.activo = 1" . ($controlados ? '' : ' AND p.controlado = 0') . ' ORDER BY p.nombre');
}

/** Existencia de un producto en un almacén. */
function farmacia_existencia(int $item, int $almacen, ?string $cat = null): int
{
    if ($almacen === 3) return (int) valor('SELECT IFNULL(SUM(stock_qty), 0) FROM stock_central WHERE catalogo = ? AND item_id = ?', [$cat ?? 'F', $item]);
    return (int) valor('SELECT IFNULL(SUM(stock_qty), 0) FROM ' . almacen_tabla($almacen) . ' WHERE item_id = ?', [$item]);
}

/** Renglón de existencias del producto en Hospitalaria o Quirófano (lo crea si no existe). */
function farmacia_renglon(int $item, int $almacen): int
{
    $t = almacen_tabla($almacen);
    $id = valor("SELECT stock_id FROM $t WHERE item_id = ? ORDER BY stock_id LIMIT 1", [$item]);
    if ($id) return (int) $id;
    q("INSERT INTO $t (item_id, stock_inicial, stock_qty, stock_entradas, stock_salidas, stock_devoluciones, stock_added, id_usua) VALUES (?, 0, 0, 0, 0, 0, NOW(), ?)", [$item, usuario_actual()['id']]);
    return (int) ultimo_id();
}

/** Saca de Hospitalaria o Quirófano y lo deja en historial_salidas. Regresa el stock_id. */
function farmacia_sacar(int $item, int $almacen, int $cantidad, string $tipo, string $referencia): int
{
    if ($almacen === 3) throw new RuntimeException('Para la Central usa central_sacar().');
    if ($cantidad < 1) throw new RuntimeException('La cantidad debe ser un número entero mayor a cero.');
    $p = farmacia_producto(farmacia_catalogo($almacen), $item);
    if (!$p) throw new RuntimeException('El producto no existe.');
    $hay = farmacia_existencia($item, $almacen);
    if ($hay < $cantidad) throw new RuntimeException('No hay suficiente ' . $p['texto'] . ' en ' . ALMACENES[$almacen]['nombre'] . ': existencia ' . $hay . '.');
    $sid = farmacia_renglon($item, $almacen);
    q('UPDATE ' . almacen_tabla($almacen) . ' SET stock_qty = stock_qty - ?, stock_salidas = stock_salidas + ? WHERE stock_id = ?', [$cantidad, $cantidad, $sid]);
    q('INSERT INTO historial_salidas (item_id, stock_id, cantidad, tipo_salida, referencia, fecha, id_usuario) VALUES (?, ?, ?, ?, ?, NOW(), ?)',
      [$item, $sid, $cantidad, mb_substr(($almacen === 2 ? 'CEYE · ' : '') . $tipo, 0, 50), mb_substr($referencia, 0, 255), usuario_actual()['id']]);
    return $sid;
}

/** Entrada a Hospitalaria o Quirófano (traspaso de la Central, inventario inicial, ajuste…): entradas_* con lote y caducidad. */
function farmacia_entrada(int $almacen, int $item, int $cantidad, string $lote, ?string $caducidad, float $costo, string $motivo, bool $validar_caducidad = true): void
{
    if ($almacen === 3) throw new RuntimeException('Para la Central usa central_entrada().');
    $p = farmacia_producto(farmacia_catalogo($almacen), $item, true);
    if (!$p) throw new RuntimeException('Elige un producto activo del catálogo.');
    if ($cantidad < 1 || $cantidad > 999999) throw new RuntimeException('La cantidad debe ser un número entero mayor a cero.');
    if ($caducidad && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $caducidad)) throw new RuntimeException('La fecha de caducidad no es válida.');
    if ($validar_caducidad && $caducidad && $caducidad < date('Y-m-d')) throw new RuntimeException('El lote ya está caducado.');
    $u = usuario_actual();
    if ($almacen === 1) {
        q('INSERT INTO entradas_farmacia (item_id, entrada_qty, entrada_added, id_usua, item_cost, motivo, entrada_lote, entrada_expiry) VALUES (?, ?, NOW(), ?, ?, ?, ?, ?)',
          [$item, $cantidad, $u['id'], round($costo, 2), mb_substr($motivo ?: 'ENTRADA', 0, 100), mb_substr($lote, 0, 60), $caducidad ?: '0000-00-00']);
    } else {
        q('INSERT INTO entradas_ceye (item_id, entrada_qty, entrada_added, id_usua, entrada_lote, entrada_expiry) VALUES (?, ?, NOW(), ?, ?, ?)',
          [$item, $cantidad, $u['id'], mb_substr($lote, 0, 60), $caducidad ?: '0000-00-00']);
    }
    $sid = farmacia_renglon($item, $almacen);
    q('UPDATE ' . almacen_tabla($almacen) . ' SET stock_qty = IFNULL(stock_qty, 0) + ?, stock_entradas = stock_entradas + ? WHERE stock_id = ?', [$cantidad, $cantidad, $sid]);
    auditar('farmacia.entrada', ALMACENES[$almacen]['entradas'], $item, ['registro' => $p['texto'], 'cantidad' => $cantidad, 'lote' => $lote, 'caducidad' => $caducidad, 'almacen' => ALMACENES[$almacen]['nombre'], 'motivo' => $motivo]);
}

/* ============================================================ Farmacia Central */

/** Compra o entrada a la Central: un renglón de stock_central por lote. */
function central_entrada(string $cat, int $item, int $cantidad, string $lote, ?string $caducidad, float $costo, string $factura = '', ?string $fecha_factura = null, string $proveedor = '', string $motivo = 'COMPRA', bool $validar_caducidad = true): int
{
    if (!isset(CATALOGOS_FARMACIA[$cat])) throw new RuntimeException('Elige el catálogo.');
    $p = farmacia_producto($cat, $item, true);
    if (!$p) throw new RuntimeException('Elige un producto activo del catálogo.');
    if ($cantidad < 1 || $cantidad > 999999) throw new RuntimeException('La cantidad debe ser un número entero mayor a cero.');
    $lote = mb_strtoupper(trim($lote));
    if ($lote === '') throw new RuntimeException('Escribe el lote.');
    if ($caducidad && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $caducidad)) throw new RuntimeException('La fecha de caducidad no es válida.');
    if ($validar_caducidad && $caducidad && $caducidad < date('Y-m-d')) throw new RuntimeException('El lote ya está caducado.');
    if ($fecha_factura && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_factura)) throw new RuntimeException('La fecha de la factura no es válida.');
    $u = usuario_actual();
    q('INSERT INTO entradas_central (catalogo, item_id, entrada_qty, entrada_added, id_usua, item_cost, entrada_lote, entrada_expiry, factura, fecha_factura, proveedor, motivo) VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?)',
      [$cat, $item, $cantidad, $u['id'], round($costo, 2), mb_substr($lote, 0, 60), $caducidad ?: null, mb_substr(mb_strtoupper(trim($factura)), 0, 60), $fecha_factura ?: null, mb_substr(mb_strtoupper(trim($proveedor)), 0, 150), mb_substr($motivo, 0, 100)]);
    $sid = valor('SELECT stock_id FROM stock_central WHERE catalogo = ? AND item_id = ? AND stock_lote = ? AND IFNULL(stock_expiry, "0000-00-00") = ? LIMIT 1', [$cat, $item, $lote, $caducidad ?: '0000-00-00']);
    if ($sid) q('UPDATE stock_central SET stock_qty = stock_qty + ?, stock_entradas = stock_entradas + ? WHERE stock_id = ?', [$cantidad, $cantidad, $sid]);
    else {
        q('INSERT INTO stock_central (catalogo, item_id, stock_lote, stock_expiry, stock_qty, stock_entradas, stock_salidas, stock_devoluciones, stock_added, id_usua) VALUES (?, ?, ?, ?, ?, ?, 0, 0, NOW(), ?)',
          [$cat, $item, $lote, $caducidad ?: null, $cantidad, $cantidad, $u['id']]);
        $sid = ultimo_id();
    }
    if ($costo > 0) q('UPDATE ' . ($cat === 'C' ? 'material_ceye SET item_cost = ? WHERE material_id = ?' : 'item SET item_cost = ? WHERE item_id = ?'), [round($costo, 2), $item]);
    auditar('farmacia.entrada', 'entradas_central', $item, ['registro' => $p['texto'], 'cantidad' => $cantidad, 'lote' => $lote, 'caducidad' => $caducidad, 'factura' => $factura, 'proveedor' => $proveedor, 'almacen' => 'Farmacia Central']);
    return (int) $sid;
}

/**
 * Saca de la Central, primero el lote que caduca antes (o el lote indicado).
 * Regresa los lotes usados: [[stock_id, lote, caducidad, cantidad], …].
 */
function central_sacar(string $cat, int $item, int $cantidad, string $tipo, string $referencia, ?int $stock_id = null): array
{
    if ($cantidad < 1) throw new RuntimeException('La cantidad debe ser un número entero mayor a cero.');
    $lotes = filas('SELECT * FROM stock_central WHERE catalogo = ? AND item_id = ? AND stock_qty > 0' . ($stock_id ? ' AND stock_id = ' . (int) $stock_id : '')
                 . ' ORDER BY stock_expiry IS NULL, stock_expiry, stock_id FOR UPDATE', [$cat, $item]);
    $hay = array_sum(array_column($lotes, 'stock_qty'));
    if ($hay < $cantidad) throw new RuntimeException('No hay suficiente ' . producto_txt($cat, $item) . ' en la Central: existencia ' . $hay . '.');
    $usados = [];
    $falta = $cantidad;
    foreach ($lotes as $l) {
        if ($falta <= 0) break;
        $n = min($falta, (int) $l['stock_qty']);
        q('UPDATE stock_central SET stock_qty = stock_qty - ?, stock_salidas = stock_salidas + ? WHERE stock_id = ?', [$n, $n, $l['stock_id']]);
        q('INSERT INTO salidas_central (catalogo, item_id, stock_id, cantidad, tipo_salida, referencia, fecha, id_usua) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)',
          [$cat, $item, $l['stock_id'], $n, mb_substr($tipo, 0, 50), mb_substr($referencia, 0, 255), usuario_actual()['id']]);
        $usados[] = [(int) $l['stock_id'], $l['stock_lote'], $l['stock_expiry'], $n];
        $falta -= $n;
    }
    return $usados;
}

/** Regresa a un lote de la Central (devolución aceptada); crea el lote si ya no existe. */
function central_regresar(string $cat, int $item, int $cantidad, string $lote, ?string $caducidad, string $referencia): void
{
    $lote = mb_strtoupper(trim($lote)) ?: 'SIN LOTE';
    $sid = valor('SELECT stock_id FROM stock_central WHERE catalogo = ? AND item_id = ? AND stock_lote = ? AND IFNULL(stock_expiry, "0000-00-00") = ? LIMIT 1', [$cat, $item, $lote, $caducidad ?: '0000-00-00']);
    if ($sid) q('UPDATE stock_central SET stock_qty = stock_qty + ?, stock_devoluciones = stock_devoluciones + ? WHERE stock_id = ?', [$cantidad, $cantidad, $sid]);
    else {
        q('INSERT INTO stock_central (catalogo, item_id, stock_lote, stock_expiry, stock_qty, stock_entradas, stock_salidas, stock_devoluciones, stock_added, id_usua) VALUES (?, ?, ?, ?, ?, 0, 0, ?, NOW(), ?)',
          [$cat, $item, $lote, $caducidad ?: null, $cantidad, $cantidad, usuario_actual()['id']]);
        $sid = ultimo_id();
    }
    q('INSERT INTO salidas_central (catalogo, item_id, stock_id, cantidad, tipo_salida, referencia, fecha, id_usua) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)',
      [$cat, $item, $sid, -$cantidad, 'DEVOLUCION', mb_substr($referencia, 0, 255), usuario_actual()['id']]);
}

/** Existencias de la Central por producto (suma de lotes) con la caducidad más próxima. */
function central_existencias(string $cat, string $q = '', string $filtro = ''): array
{
    $par = [$cat];
    $donde = 'p.activo = 1';
    if ($q !== '') { $donde .= ' AND (p.nombre LIKE ? OR p.clave LIKE ? OR p.contenido LIKE ?)'; array_push($par, "%$q%", "%$q%", "%$q%"); }
    $filas = filas("SELECT p.id, p.clave, p.nombre, p.concentracion AS presentacion, p.contenido AS marca, IF(p.controlado, 'SI', 'NO') AS controlado, p.costo, p.precio_1 AS precio,
                           p.minimo, p.maximo, p.reorden, IFNULL(s.existencia, 0) AS existencia, s.lotes, s.caducidad
                      FROM " . catalogo_sql($cat) . " p
                      LEFT JOIN (SELECT item_id, SUM(stock_qty) AS existencia, SUM(stock_qty > 0) AS lotes, MIN(IF(stock_qty > 0, stock_expiry, NULL)) AS caducidad
                                   FROM stock_central WHERE catalogo = ? GROUP BY item_id) s ON s.item_id = p.id
                     WHERE $donde ORDER BY p.nombre", $par);
    $hoy = date('Y-m-d');
    foreach ($filas as &$f) {
        $f['alerta'] = $f['existencia'] <= 0 ? 'agotado' : '';
        $f['caducado'] = $f['caducidad'] && $f['caducidad'] < $hoy;
        $f['por_caducar'] = $f['caducidad'] && $f['caducidad'] <= date('Y-m-d', strtotime('+90 days'));
    }
    unset($f);
    if ($filtro === 'bajos') $filas = array_values(array_filter($filas, fn($f) => $f['alerta'] !== ''));
    if ($filtro === 'caducar') $filas = array_values(array_filter($filas, fn($f) => $f['por_caducar']));
    if ($filtro === 'con') $filas = array_values(array_filter($filas, fn($f) => $f['existencia'] > 0));
    return $filas;
}

/** Lotes de la Central de un producto. */
function central_lotes(string $cat, int $item): array
{
    return filas('SELECT * FROM stock_central WHERE catalogo = ? AND item_id = ? AND stock_qty > 0 ORDER BY stock_expiry IS NULL, stock_expiry, stock_id', [$cat, $item]);
}

/** Lotes con caducidad dentro de $dias (incluye los ya caducados), de la Central. */
function central_caducidades(int $dias = 90): array
{
    $out = [];
    foreach (['F', 'C'] as $cat) {
        foreach (filas("SELECT s.*, TRIM(CONCAT(p.nombre, ' ', IFNULL(p.concentracion, ''))) AS producto, p.clave, p.costo, DATEDIFF(s.stock_expiry, CURDATE()) AS dias
                          FROM stock_central s JOIN " . catalogo_sql($cat) . " p ON p.id = s.item_id
                         WHERE s.catalogo = ? AND s.stock_qty > 0 AND s.stock_expiry IS NOT NULL AND s.stock_expiry <= DATE_ADD(CURDATE(), INTERVAL ? DAY)", [$cat, $dias]) as $f) $out[] = $f;
    }
    usort($out, fn($a, $b) => strcmp($a['stock_expiry'], $b['stock_expiry']));
    return $out;
}

/** Caducidades más próximas en Hospitalaria o Quirófano, tomadas de sus entradas (SIMA no guarda el lote en stock). */
function farmacia_caducidades(int $almacen, int $dias = 90): array
{
    $cat = farmacia_catalogo($almacen);
    $ent = ALMACENES[$almacen]['entradas'];
    $t = almacen_tabla($almacen);
    return filas("SELECT e.item_id, TRIM(CONCAT(p.nombre, ' ', IFNULL(p.concentracion, ''))) AS producto, p.clave, e.entrada_lote AS lote, e.entrada_expiry AS caducidad,
                         DATEDIFF(e.entrada_expiry, CURDATE()) AS dias, e.entrada_qty AS entro, (SELECT IFNULL(SUM(s.stock_qty), 0) FROM $t s WHERE s.item_id = e.item_id) AS existencia
                    FROM $ent e JOIN " . catalogo_sql($cat) . " p ON p.id = e.item_id
                   WHERE e.entrada_expiry > '1000-01-01' AND e.entrada_expiry <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
                  HAVING existencia > 0 ORDER BY e.entrada_expiry", [$dias]);
}

/** Sugerencia de compra de la Central: lo que piden las farmacias y lo que les falta para llegar a su máximo, menos lo que ya hay en la Central. */
function central_compras(): array
{
    $out = [];
    foreach ([1 => 'F', 2 => 'C'] as $alm => $cat) {
        $t = almacen_tabla($alm);
        $filas = filas("SELECT p.id, p.clave, TRIM(CONCAT(p.nombre, ' ', IFNULL(p.concentracion, ''))) AS producto, p.minimo, p.maximo, p.reorden, p.costo,
                               IFNULL((SELECT SUM(s.stock_qty) FROM $t s WHERE s.item_id = p.id), 0) AS en_farmacia,
                               IFNULL((SELECT SUM(s.stock_qty) FROM stock_central s WHERE s.catalogo = ? AND s.item_id = p.id), 0) AS en_central,
                               IFNULL((SELECT SUM(d.cant_pedida - d.cant_enviada) FROM pedidos_almacen_det d JOIN pedidos_almacen pa ON pa.id_pedido = d.id_pedido
                                        WHERE pa.almacen = ? AND pa.estatus = 'SOLICITADO' AND d.item_id = p.id), 0) AS pedido
                          FROM " . catalogo_sql($cat) . " p WHERE p.activo = 1", [$cat, $alm]);
        foreach ($filas as $f) {
            $limite = max((int) $f['reorden'], (int) $f['minimo']);
            $bajo = $f['maximo'] > 0 && $f['en_farmacia'] <= $limite;
            $para_max = $bajo ? max(0, (int) $f['maximo'] - (int) $f['en_farmacia']) : 0;
            $necesita = max((int) $f['pedido'], $para_max);
            $comprar = max(0, $necesita - (int) $f['en_central']);
            if ($comprar <= 0 && !($f['en_central'] <= 0 && $f['en_farmacia'] <= 0 && $f['maximo'] > 0)) continue;
            if ($comprar <= 0) $comprar = (int) $f['maximo'];
            $f['cat'] = $cat;
            $f['almacen'] = $alm;
            $f['comprar'] = $comprar;
            $f['motivo'] = $f['pedido'] > $f['en_central'] ? 'Pedido sin existencia en la Central' : ($bajo ? 'Farmacia en mínimo o reorden' : 'Agotado en todo el hospital');
            $out[] = $f;
        }
    }
    usort($out, fn($a, $b) => strcmp($a['producto'], $b['producto']));
    return $out;
}

/** Kardex de la Central: entradas y salidas (incluye devoluciones con cantidad negativa en salidas_central). */
function central_kardex(string $cat, int $item): array
{
    $sal = filas("SELECT h.fecha, IF(h.cantidad < 0, 'DEVOLUCIÓN', h.tipo_salida) AS tipo, -h.cantidad AS cantidad, CONCAT(h.referencia, ' · lote ', IFNULL(s.stock_lote, '')) AS referencia,
                         TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien
                    FROM salidas_central h LEFT JOIN stock_central s ON s.stock_id = h.stock_id LEFT JOIN " . SQL_USUARIOS . " us ON us.id = h.id_usua
                   WHERE h.catalogo = ? AND h.item_id = ? ORDER BY h.fecha DESC LIMIT 300", [$cat, $item]);
    $en = filas("SELECT e.entrada_added AS fecha, CONCAT('ENTRADA · ', e.motivo) AS tipo, e.entrada_qty AS cantidad,
                        CONCAT('Lote ', e.entrada_lote, IFNULL(CONCAT(' · cad. ', DATE_FORMAT(e.entrada_expiry, '%d/%m/%Y')), ''), IF(e.factura <> '', CONCAT(' · factura ', e.factura), ''), IF(e.proveedor <> '', CONCAT(' · ', e.proveedor), '')) AS referencia,
                        TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien
                   FROM entradas_central e LEFT JOIN " . SQL_USUARIOS . " us ON us.id = e.id_usua WHERE e.catalogo = ? AND e.item_id = ? ORDER BY e.entrada_added DESC LIMIT 300", [$cat, $item]);
    $todo = array_merge($sal, $en);
    usort($todo, fn($a, $b) => strcmp($b['fecha'], $a['fecha']));
    return $todo;
}

/* ============================================================ Pedidos entre farmacias */

/** Hospitalaria o Quirófano pide a la Central. $lineas = [[item, cantidad], …]. Regresa el folio. */
function almacen_pedir(int $almacen, array $lineas, string $nota = '', bool $urgente = false): int
{
    if (!in_array($almacen, [1, 2], true)) throw new RuntimeException('Solo Hospitalaria y Quirófano piden a la Central.');
    $cat = farmacia_catalogo($almacen);
    $junta = [];
    foreach ($lineas as [$item, $cant]) {
        $item = (int) $item; $cant = (int) $cant;
        if ($item <= 0 || $cant <= 0) continue;
        if (!farmacia_producto($cat, $item, true)) throw new RuntimeException('Un producto ya no está activo en el catálogo.');
        if ($cant > 99999) throw new RuntimeException('La cantidad no es válida.');
        $junta[$item] = ($junta[$item] ?? 0) + $cant;
    }
    if (!$junta) throw new RuntimeException('Agrega al menos un producto con su cantidad.');
    $u = usuario_actual();
    q("INSERT INTO pedidos_almacen (almacen, estatus, urgente, nota, fecha_pide, id_usua_pide) VALUES (?, 'SOLICITADO', ?, ?, NOW(), ?)", [$almacen, $urgente ? 'SI' : 'NO', mb_substr(trim($nota), 0, 255), $u['id']]);
    $folio = (int) ultimo_id();
    foreach ($junta as $item => $cant) q('INSERT INTO pedidos_almacen_det (id_pedido, item_id, cant_pedida, cant_enviada) VALUES (?, ?, ?, 0)', [$folio, $item, $cant]);
    auditar('farmacia.pedido', 'pedidos_almacen', $folio, ['registro' => 'Pedido ' . $folio, 'farmacia' => ALMACENES[$almacen]['nombre'], 'productos' => count($junta), 'urgente' => $urgente]);
    return $folio;
}

/** Pedidos con sus renglones. $donde sobre pa.* */
function almacen_pedidos(string $donde = '1', array $par = [], int $limite = 100): array
{
    $peds = filas("SELECT pa.*, TRIM(CONCAT(u1.nombre, ' ', u1.apellidos)) AS pidio, TRIM(CONCAT(u2.nombre, ' ', u2.apellidos)) AS envio, TRIM(CONCAT(u3.nombre, ' ', u3.apellidos)) AS recibio
                     FROM pedidos_almacen pa LEFT JOIN " . SQL_USUARIOS . " u1 ON u1.id = pa.id_usua_pide LEFT JOIN " . SQL_USUARIOS . " u2 ON u2.id = pa.id_usua_envia
                     LEFT JOIN " . SQL_USUARIOS . " u3 ON u3.id = pa.id_usua_recibe
                    WHERE $donde ORDER BY pa.urgente = 'SI' DESC, pa.id_pedido DESC LIMIT $limite", $par);
    foreach ($peds as &$p) {
        $cat = farmacia_catalogo((int) $p['almacen']);
        $p['lineas'] = filas("SELECT d.*, TRIM(CONCAT(c.nombre, ' ', IFNULL(c.concentracion, ''))) AS producto, c.clave,
                                     IFNULL((SELECT SUM(s.stock_qty) FROM stock_central s WHERE s.catalogo = ? AND s.item_id = d.item_id), 0) AS en_central
                                FROM pedidos_almacen_det d JOIN " . catalogo_sql($cat) . " c ON c.id = d.item_id WHERE d.id_pedido = ? ORDER BY c.nombre", [$cat, $p['id_pedido']]);
        foreach ($p['lineas'] as &$l) $l['lotes'] = filas('SELECT * FROM pedidos_almacen_lotes WHERE id_det = ?', [$l['id_det']]);
        unset($l);
    }
    unset($p);
    return $peds;
}

/** La Central surte un pedido: $surtir = [id_det => cantidad]. Sale por lotes (primero lo que caduca antes) y queda "en camino". */
function central_surtir_pedido(int $folio, array $surtir): int
{
    $p = fila("SELECT * FROM pedidos_almacen WHERE id_pedido = ? AND estatus = 'SOLICITADO' FOR UPDATE", [$folio]);
    if (!$p) throw new RuntimeException('El pedido ya fue surtido o cancelado.');
    $cat = farmacia_catalogo((int) $p['almacen']);
    $n = 0;
    foreach (filas('SELECT * FROM pedidos_almacen_det WHERE id_pedido = ?', [$folio]) as $d) {
        $cant = (int) ($surtir[$d['id_det']] ?? 0);
        if ($cant <= 0) continue;
        if ($cant > $d['cant_pedida'] * 2) throw new RuntimeException('La cantidad a enviar de ' . producto_txt($cat, (int) $d['item_id']) . ' es mucho mayor a lo pedido.');
        $costo = (float) (farmacia_producto($cat, (int) $d['item_id'])['costo'] ?? 0);
        foreach (central_sacar($cat, (int) $d['item_id'], $cant, 'TRASPASO A ' . mb_strtoupper(ALMACENES[$p['almacen']]['clave']), 'PEDIDO ' . $folio) as [$sid, $lote, $cad, $c]) {
            q('INSERT INTO pedidos_almacen_lotes (id_det, stock_id, lote, caducidad, cantidad, costo) VALUES (?, ?, ?, ?, ?, ?)', [$d['id_det'], $sid, $lote, $cad, $c, $costo]);
        }
        q('UPDATE pedidos_almacen_det SET cant_enviada = ? WHERE id_det = ?', [$cant, $d['id_det']]);
        $n++;
    }
    if (!$n) throw new RuntimeException('Escribe cuánto se envía de al menos un producto.');
    q("UPDATE pedidos_almacen SET estatus = 'ENVIADO', fecha_envio = NOW(), id_usua_envia = ? WHERE id_pedido = ?", [usuario_actual()['id'], $folio]);
    auditar('farmacia.surtir_pedido', 'pedidos_almacen', $folio, ['registro' => 'Pedido ' . $folio, 'farmacia' => ALMACENES[$p['almacen']]['nombre'], 'productos' => $n]);
    return $n;
}

/** La farmacia confirma lo que llegó: entra a su inventario con el lote y caducidad de la Central. */
function almacen_recibir(int $folio): void
{
    $p = fila("SELECT * FROM pedidos_almacen WHERE id_pedido = ? AND estatus = 'ENVIADO' FOR UPDATE", [$folio]);
    if (!$p) throw new RuntimeException('El pedido no está en camino.');
    $alm = (int) $p['almacen'];
    foreach (filas('SELECT l.*, d.item_id FROM pedidos_almacen_lotes l JOIN pedidos_almacen_det d ON d.id_det = l.id_det WHERE d.id_pedido = ?', [$folio]) as $l) {
        farmacia_entrada($alm, (int) $l['item_id'], (int) $l['cantidad'], (string) $l['lote'], $l['caducidad'] ?: null, (float) $l['costo'], 'TRASPASO CENTRAL · PEDIDO ' . $folio, false);
    }
    q("UPDATE pedidos_almacen SET estatus = 'RECIBIDO', fecha_recibe = NOW(), id_usua_recibe = ? WHERE id_pedido = ?", [usuario_actual()['id'], $folio]);
    auditar('farmacia.recibir', 'pedidos_almacen', $folio, ['registro' => 'Pedido ' . $folio, 'farmacia' => ALMACENES[$alm]['nombre']]);
}

/** Cancela un pedido que todavía no se surte. */
function almacen_cancelar_pedido(int $folio, string $motivo): void
{
    if (mb_strlen(trim($motivo)) < 5) throw new RuntimeException('Escribe el motivo de la cancelación.');
    $p = fila("SELECT * FROM pedidos_almacen WHERE id_pedido = ? AND estatus = 'SOLICITADO'", [$folio]);
    if (!$p) throw new RuntimeException('Solo se cancela un pedido que todavía no se surte.');
    q("UPDATE pedidos_almacen SET estatus = 'CANCELADO', motivo_cancelado = ? WHERE id_pedido = ?", [mb_substr(trim($motivo), 0, 255), $folio]);
    auditar('farmacia.pedido_cancelar', 'pedidos_almacen', $folio, ['registro' => 'Pedido ' . $folio, 'motivo' => $motivo]);
}

/** Lo que conviene pedir: productos en mínimo o reorden, hasta su máximo (descuenta lo ya pedido o en camino). */
function sugerencia_pedido(int $almacen): array
{
    $cat = farmacia_catalogo($almacen);
    $t = almacen_tabla($almacen);
    $filas = filas("SELECT p.id, TRIM(CONCAT(p.nombre, ' ', IFNULL(p.concentracion, ''))) AS producto, p.minimo, p.maximo, p.reorden,
                           IFNULL((SELECT SUM(s.stock_qty) FROM $t s WHERE s.item_id = p.id), 0) AS existencia,
                           IFNULL((SELECT SUM(IF(pa.estatus = 'SOLICITADO', d.cant_pedida, d.cant_enviada)) FROM pedidos_almacen_det d JOIN pedidos_almacen pa ON pa.id_pedido = d.id_pedido
                                    WHERE pa.almacen = ? AND pa.estatus IN ('SOLICITADO', 'ENVIADO') AND d.item_id = p.id), 0) AS en_camino,
                           IFNULL((SELECT SUM(s.stock_qty) FROM stock_central s WHERE s.catalogo = ? AND s.item_id = p.id), 0) AS en_central
                      FROM " . catalogo_sql($cat) . " p WHERE p.activo = 1 AND p.maximo > 0", [$almacen, $cat]);
    $out = [];
    foreach ($filas as $f) {
        $limite = max((int) $f['reorden'], (int) $f['minimo']);
        if ($f['existencia'] + $f['en_camino'] > $limite) continue;
        $f['sugerido'] = max(0, (int) $f['maximo'] - (int) $f['existencia'] - (int) $f['en_camino']);
        if ($f['sugerido'] > 0) $out[] = $f;
    }
    usort($out, fn($a, $b) => strcmp($a['producto'], $b['producto']));
    return $out;
}

/* ============================================================ Devoluciones a la Central */

/** La farmacia devuelve a la Central (caducado, sobrante…): sale de su inventario y queda pendiente. */
function almacen_devolver(int $almacen, int $item, int $cantidad, string $lote, ?string $caducidad, string $motivo): int
{
    if (!in_array($almacen, [1, 2], true)) throw new RuntimeException('Solo Hospitalaria y Quirófano devuelven a la Central.');
    if (mb_strlen(trim($motivo)) < 5) throw new RuntimeException('Escribe el motivo de la devolución.');
    if ($caducidad && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $caducidad)) throw new RuntimeException('La fecha de caducidad no es válida.');
    farmacia_sacar($item, $almacen, $cantidad, 'DEVOLUCION A CENTRAL', 'DEVOLUCION A CENTRAL · ' . $motivo);
    q("INSERT INTO devoluciones_central (almacen, item_id, cantidad, lote, caducidad, motivo, estatus, fecha, id_usua) VALUES (?, ?, ?, ?, ?, ?, 'PENDIENTE', NOW(), ?)",
      [$almacen, $item, $cantidad, mb_substr(mb_strtoupper(trim($lote)), 0, 60), $caducidad ?: null, mb_substr(trim($motivo), 0, 255), usuario_actual()['id']]);
    $id = (int) ultimo_id();
    auditar('farmacia.devolucion', 'devoluciones_central', $id, ['registro' => producto_txt(farmacia_catalogo($almacen), $item), 'cantidad' => $cantidad, 'farmacia' => ALMACENES[$almacen]['nombre'], 'motivo' => $motivo]);
    return $id;
}

/** La Central acepta (entra a su lote) o rechaza (regresa a la farmacia) una devolución. */
function central_resolver_devolucion(int $id, bool $aceptar, string $nota = ''): void
{
    $d = fila("SELECT * FROM devoluciones_central WHERE id_dev = ? AND estatus = 'PENDIENTE' FOR UPDATE", [$id]);
    if (!$d) throw new RuntimeException('La devolución ya fue resuelta.');
    if (!$aceptar && mb_strlen(trim($nota)) < 5) throw new RuntimeException('Escribe por qué se rechaza.');
    $alm = (int) $d['almacen'];
    $cat = farmacia_catalogo($alm);
    if ($aceptar) central_regresar($cat, (int) $d['item_id'], (int) $d['cantidad'], (string) $d['lote'], $d['caducidad'], 'DEVOLUCION ' . $id . ' DE ' . mb_strtoupper(ALMACENES[$alm]['clave']));
    else farmacia_entrada($alm, (int) $d['item_id'], (int) $d['cantidad'], (string) $d['lote'], $d['caducidad'], 0, 'DEVOLUCION RECHAZADA ' . $id, false);
    q('UPDATE devoluciones_central SET estatus = ?, fecha_resuelve = NOW(), id_usua_resuelve = ?, nota = ? WHERE id_dev = ?', [$aceptar ? 'ACEPTADA' : 'RECHAZADA', usuario_actual()['id'], mb_substr(trim($nota), 0, 255), $id]);
    auditar('farmacia.devolucion', 'devoluciones_central', $id, ['registro' => producto_txt($cat, (int) $d['item_id']), 'resultado' => $aceptar ? 'Aceptada' : 'Rechazada', 'nota' => $nota]);
}

function devoluciones_central(string $donde = '1', array $par = [], int $limite = 100): array
{
    $l = filas("SELECT d.*, TRIM(CONCAT(u1.nombre, ' ', u1.apellidos)) AS quien, TRIM(CONCAT(u2.nombre, ' ', u2.apellidos)) AS resolvio
                  FROM devoluciones_central d LEFT JOIN " . SQL_USUARIOS . " u1 ON u1.id = d.id_usua LEFT JOIN " . SQL_USUARIOS . " u2 ON u2.id = d.id_usua_resuelve
                 WHERE $donde ORDER BY d.id_dev DESC LIMIT $limite", $par);
    foreach ($l as &$d) $d['producto'] = producto_txt(farmacia_catalogo((int) $d['almacen']), (int) $d['item_id']);
    unset($d);
    return $l;
}

/** Pendientes para los contadores: pedidos por surtir y devoluciones (Central), en camino (cada farmacia), vales de enfermería. */
function farmacia_pendientes(): array
{
    static $p = null;
    if ($p !== null) return $p;
    $p = ['por_surtir' => 0, 'devoluciones' => 0, 'en_camino' => [1 => 0, 2 => 0], 'por_surtir_de' => [1 => 0, 2 => 0], 'vales' => 0];
    foreach (filas('SELECT almacen, estatus, COUNT(*) n FROM pedidos_almacen WHERE estatus IN ("SOLICITADO", "ENVIADO") GROUP BY almacen, estatus') as $r) {
        if ($r['estatus'] === 'SOLICITADO') { $p['por_surtir'] += $r['n']; $p['por_surtir_de'][$r['almacen']] = (int) $r['n']; }
        else $p['en_camino'][$r['almacen']] = (int) $r['n'];
    }
    $p['devoluciones'] = (int) valor("SELECT COUNT(*) FROM devoluciones_central WHERE estatus = 'PENDIENTE'");
    $p['vales'] = (int) valor("SELECT COUNT(DISTINCT paciente) FROM cart_almacen WHERE cart_surtido < cart_qty AND tipo <> 'CANCELADO'");
    return $p;
}

/* ============================================================ Existencias de Hospitalaria y Quirófano */

/** Existencias con mínimos, máximos y la caducidad más próxima de sus entradas. */
function farmacia_existencias(int $almacen, string $q = '', string $filtro = ''): array
{
    if ($almacen === 3) return central_existencias('F', $q, $filtro);
    $cat = farmacia_catalogo($almacen);
    $t = almacen_tabla($almacen);
    $ent = ALMACENES[$almacen]['entradas'];
    $donde = 'p.activo = 1';
    $par = [];
    if ($q !== '') { $donde .= ' AND (p.nombre LIKE ? OR p.clave LIKE ? OR p.contenido LIKE ?)'; array_push($par, "%$q%", "%$q%", "%$q%"); }
    $filas = filas("SELECT p.id, p.clave, p.nombre, p.concentracion AS presentacion, p.contenido AS marca, IF(p.controlado, 'SI', 'NO') AS controlado,
                           p.minimo, p.maximo, p.reorden, p.costo, p.precio_1 AS precio, ty.item_type_desc AS surte,
                           IFNULL(s.existencia, 0) AS existencia,
                           (SELECT MIN(e.entrada_expiry) FROM $ent e WHERE e.item_id = p.id AND e.entrada_expiry > '1000-01-01') AS caducidad
                      FROM " . catalogo_sql($cat) . " p LEFT JOIN item_type ty ON ty.item_type_id = p.surte_id
                      LEFT JOIN (SELECT item_id, SUM(stock_qty) AS existencia FROM $t GROUP BY item_id) s ON s.item_id = p.id
                     WHERE $donde ORDER BY p.nombre", $par);
    $hoy = date('Y-m-d');
    foreach ($filas as &$f) {
        if ($f['existencia'] <= 0) $f['caducidad'] = null;
        $f['alerta'] = $f['existencia'] <= 0 ? 'agotado' : ($f['minimo'] > 0 && $f['existencia'] <= $f['minimo'] ? 'minimo' : ($f['reorden'] > 0 && $f['existencia'] <= $f['reorden'] ? 'reorden' : ''));
        $f['caducado'] = $f['caducidad'] && $f['caducidad'] < $hoy;
        $f['por_caducar'] = $f['caducidad'] && $f['existencia'] > 0 && $f['caducidad'] <= date('Y-m-d', strtotime('+90 days'));
    }
    unset($f);
    if ($filtro === 'bajos') $filas = array_values(array_filter($filas, fn($f) => $f['alerta'] !== ''));
    if ($filtro === 'caducar') $filas = array_values(array_filter($filas, fn($f) => $f['por_caducar']));
    return $filas;
}

/** Precio y existencia de un catálogo en las 3 farmacias (Catálogo de consulta). */
function farmacia_catalogo_consulta(string $cat, string $q = ''): array
{
    $par = [$cat];
    $donde = 'p.activo = 1';
    if ($q !== '') { $donde .= ' AND (p.nombre LIKE ? OR p.clave LIKE ? OR p.contenido LIKE ?)'; array_push($par, "%$q%", "%$q%", "%$q%"); }
    $local = $cat === 'C' ? 'stock_ceye' : 'stock';
    return filas("SELECT p.*, IF(p.controlado, 'SI', 'NO') AS controlado_txt,
                         IFNULL((SELECT SUM(s.stock_qty) FROM stock_central s WHERE s.catalogo = ? AND s.item_id = p.id), 0) AS en_central,
                         IFNULL((SELECT SUM(s.stock_qty) FROM $local s WHERE s.item_id = p.id), 0) AS en_farmacia
                    FROM " . catalogo_sql($cat) . " p WHERE $donde ORDER BY p.nombre LIMIT 500", $par);
}

/* ============================================================ Pacientes */

/** Pedidos de enfermería pendientes (cart_almacen con cart_surtido < cart_qty), con el paciente. */
function farmacia_pedidos(?int $atencion = null): array
{
    return filas("SELECT c.*, i.item_name AS nombre, i.item_grams AS presentacion, i.controlado, c.cart_qty - c.cart_surtido AS falta,
                         at.id AS atencion_id, CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')) AS paciente, p.expediente, p.alergias,
                         cm.numero AS cama, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS pidio
                    FROM cart_almacen c JOIN item i ON i.item_id = c.item_id
                    JOIN " . T_ATENCIONES . " at ON at.id = c.paciente JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
                    LEFT JOIN " . T_CAMAS . " cm ON cm.atencion_id = at.id LEFT JOIN " . SQL_USUARIOS . " us ON us.id = c.id_usua
                   WHERE c.cart_surtido < c.cart_qty AND c.tipo <> 'CANCELADO'" . ($atencion ? ' AND c.paciente = ' . (int) $atencion : '') . "
                   ORDER BY c.cart_fecha, c.id");
}

/** Enfermería pide un medicamento o material a farmacia para un paciente (cart_almacen). */
function farmacia_pedir(array $p, int $item, int $cantidad, string $nota = ''): int
{
    if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
    $i = fila("SELECT * FROM item WHERE item_id = ? AND activo = 'SI'", [$item]);
    if (!$i) throw new RuntimeException('Elige un medicamento o material del catálogo.');
    if ($cantidad < 1 || $cantidad > 999) throw new RuntimeException('Escribe una cantidad entera (1 a 999).');
    $h = (int) date('G');
    $u = usuario_actual();
    q("INSERT INTO cart_almacen (item_id, cart_qty, cart_surtido, cart_price, cart_stock_id, id_usua, cart_uniqid, paciente, cart_fecha, enf_fecha, cart_hora, turno, medicam_mat, dosis_mat, unimed, via_mat, tipo, otro)
       VALUES (?, ?, 0, ?, 0, ?, ?, ?, NOW(), CURDATE(), ?, ?, ?, '', '', '', 'PEDIDO', ?)",
      [$item, $cantidad, (float) $i['item_price'], $u['id'], uniqid(), $p['atencion_id'], date('H:i'), $h >= 7 && $h < 14 ? 'MATUTINO' : ($h >= 14 && $h < 21 ? 'VESPERTINO' : 'NOCTURNO'),
       mb_substr(trim($i['item_name'] . ' ' . $i['item_grams']), 0, 200), mb_substr($nota, 0, 255)]);
    $id = (int) ultimo_id();
    auditar('farmacia.pedido', 'cart_almacen', $id, ['registro' => $i['item_name'], 'cantidad' => $cantidad, 'paciente' => $p['paciente']]);
    return $id;
}

/** Farmacia surte un pedido de enfermería: sale de Hospitalaria y se carga a la cuenta. */
function farmacia_surtir_pedido(int $pedido, int $almacen = 1, ?int $cantidad = null): string
{
    $c = fila('SELECT * FROM cart_almacen WHERE id = ? FOR UPDATE', [$pedido]);
    if (!$c || $c['cart_surtido'] >= $c['cart_qty']) throw new RuntimeException('El pedido ya fue surtido.');
    $cant = $cantidad ?? ($c['cart_qty'] - $c['cart_surtido']);
    if ($cant < 1 || $cant > $c['cart_qty'] - $c['cart_surtido']) throw new RuntimeException('La cantidad a surtir no es válida.');
    surtir_producto((int) $c['paciente'], (int) $c['item_id'], $cant, 1, null, 'PEDIDO ' . $pedido);
    q('UPDATE cart_almacen SET cart_surtido = cart_surtido + ? WHERE id = ?', [$cant, $pedido]);
    return $c['medicam_mat'];
}

/** Devolución de piso o de sala: cancela el cargo (el producto regresa al inventario) y queda en devolucion / devolucion_ceye. */
function farmacia_devolver(int $cargo_id, int $a_inventario, int $merma, string $motivo, ?int $almacen = null): void
{
    $c = fila("SELECT * FROM " . T_CARGOS . " x WHERE id = ? AND producto_id IS NOT NULL AND estado = 'cargado'", [$cargo_id]);
    if (!$c) throw new RuntimeException('El cargo no existe o ya fue devuelto.');
    $almacen = (int) ($c['almacen_id'] ?: ($almacen ?: 1));
    if ($a_inventario < 0 || $merma < 0 || $a_inventario + $merma !== (int) $c['cantidad']) throw new RuntimeException('Lo que regresa al inventario más la merma debe sumar ' . (int) $c['cantidad'] . '.');
    if (mb_strlen(trim($motivo)) < 5) throw new RuntimeException('Escribe el motivo de la devolución.');
    cancelar_cargo($cargo_id, 'Devolución a farmacia: ' . $motivo);
    // cancelar_cargo regresó todo al inventario; la merma se vuelve a sacar
    if ($merma > 0) farmacia_sacar((int) $c['producto_id'], $almacen, $merma, 'MERMA', 'DEVOLUCION CARGO ' . $cargo_id . ' · ' . $motivo);
    $pac = (string) valor("SELECT CONCAT(p.nom_pac, ' ', p.papell) FROM dat_ingreso i JOIN paciente p ON p.Id_exp = i.Id_exp WHERE i.id_atencion = ?", [$c['atencion_id']]);
    $datos = [$c['producto_id'], $c['cantidad'], $a_inventario, $merma, usuario_actual()['id'], mb_substr($motivo, 0, 250), $merma ? mb_substr($motivo, 0, 250) : '', mb_substr($c['atencion_id'] . ' · ' . $pac, 0, 500)];
    if ($almacen === 1) q("INSERT INTO devolucion (dev_item, dev_qty, cant_inv, cant_mer, dev_estatus, fecha, id_usua, motivoi, motivom, paciente, tipo) VALUES (?, ?, ?, ?, 'SI', NOW(), ?, ?, ?, ?, 'PACIENTE')", $datos);
    else q("INSERT INTO devolucion_ceye (dev_producto, dev_cantidad, cant_inv, cant_mer, dev_estatus, fecha, id_usua, motivoi, motivom, paciente, tipo) VALUES (?, ?, ?, ?, 'SI', NOW(), ?, ?, ?, ?, 'PACIENTE')", $datos);
}

/** Cargos de farmacia de un paciente (P = Hospitalaria, PC = Quirófano). */
function cargos_farmacia_paciente(int $atencion_id, ?int $almacen = null, bool $solo_vigentes = true): array
{
    return filas('SELECT * FROM ' . T_CARGOS . ' x WHERE atencion_id = ? AND producto_id IS NOT NULL' . ($solo_vigentes ? " AND estado = 'cargado'" : '')
               . ($almacen ? ' AND almacen_id = ' . (int) $almacen : '') . ' ORDER BY creado_en DESC, id DESC', [$atencion_id]);
}

/** Pacientes con cuenta abierta (para surtir). */
function farmacia_pacientes_activos(): array
{
    return filas("SELECT at.id, CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')) AS paciente, p.expediente, p.alergias, c.numero AS cama, at.tipo
                    FROM " . T_ATENCIONES . " at JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id LEFT JOIN " . T_CAMAS . " c ON c.atencion_id = at.id
                   WHERE at.estado = 'activa' AND at.cuenta_estado = 'abierta' ORDER BY p.primer_apellido, p.nombre");
}

/* ============================================================ Paquetes (paquetes_farmacia / paquetes_ceye, como SIMA: un renglón por producto) */

function paquetes_tabla(int $almacen): array
{
    return $almacen === 2 ? ['paquetes_ceye', 'material_id'] : ['paquetes_farmacia', 'item_id'];
}

/** Paquetes con sus productos y para cuántos alcanza con la existencia actual. */
function paquetes_lista(int $almacen): array
{
    [$t, $col] = paquetes_tabla($almacen);
    $cat = farmacia_catalogo($almacen);
    $out = [];
    foreach (filas("SELECT k.id_paquete, k.nombre, k.$col AS item_id, k.cantidad, TRIM(CONCAT(p.nombre, ' ', IFNULL(p.concentracion, ''))) AS producto, p.precio_1, p.activo
                      FROM $t k JOIN " . catalogo_sql($cat) . " p ON p.id = k.$col ORDER BY k.nombre, p.nombre") as $r) {
        $r['existencia'] = farmacia_existencia((int) $r['item_id'], $almacen);
        $out[$r['nombre']]['nombre'] = $r['nombre'];
        $out[$r['nombre']]['lineas'][] = $r;
    }
    foreach ($out as &$k) {
        $k['alcanza'] = min(array_map(fn($l) => $l['cantidad'] > 0 ? intdiv((int) $l['existencia'], (int) $l['cantidad']) : 0, $k['lineas']));
        $k['precio'] = array_sum(array_map(fn($l) => $l['cantidad'] * $l['precio_1'], $k['lineas']));
    }
    unset($k);
    return $out;
}

/** Guarda un paquete (reemplaza sus renglones). $lineas = [[item, cantidad], …]. */
function paquete_guardar(int $almacen, string $anterior, string $nombre, array $lineas): void
{
    [$t, $col] = paquetes_tabla($almacen);
    $cat = farmacia_catalogo($almacen);
    $nombre = mb_substr(mb_strtoupper(trim($nombre)), 0, 50);
    if (mb_strlen($nombre) < 3) throw new RuntimeException('Escribe el nombre del paquete.');
    if ($nombre !== $anterior && valor("SELECT 1 FROM $t WHERE nombre = ?", [$nombre])) throw new RuntimeException('Ya existe un paquete con ese nombre.');
    $junta = [];
    foreach ($lineas as [$item, $cant]) {
        if ((int) $item <= 0 || (int) $cant <= 0) continue;
        if (!farmacia_producto($cat, (int) $item, true)) throw new RuntimeException('Un producto del paquete ya no está activo.');
        $junta[(int) $item] = ($junta[(int) $item] ?? 0) + (int) $cant;
    }
    if (!$junta) throw new RuntimeException('Agrega al menos un producto al paquete.');
    if ($anterior !== '') q("DELETE FROM $t WHERE nombre = ?", [$anterior]);
    foreach ($junta as $item => $cant) q("INSERT INTO $t (nombre, $col, cantidad) VALUES (?, ?, ?)", [$nombre, $item, $cant]);
    auditar('farmacia.paquete', $t, 0, ['registro' => $nombre, 'productos' => count($junta), 'farmacia' => ALMACENES[$almacen]['nombre']]);
}

function paquete_borrar(int $almacen, string $nombre): void
{
    [$t] = paquetes_tabla($almacen);
    q("DELETE FROM $t WHERE nombre = ?", [$nombre]);
    auditar('farmacia.paquete', $t, 0, ['registro' => $nombre, 'accion' => 'Eliminado']);
}

/** Carga un paquete completo a la cuenta del paciente. Regresa cuántos productos se cargaron. */
function paquete_cargar(int $atencion_id, int $almacen, string $nombre, int $veces = 1): int
{
    [$t, $col] = paquetes_tabla($almacen);
    $lineas = filas("SELECT $col AS item_id, cantidad FROM $t WHERE nombre = ?", [$nombre]);
    if (!$lineas) throw new RuntimeException('El paquete no existe.');
    if ($veces < 1 || $veces > 20) throw new RuntimeException('Escribe cuántos paquetes (1 a 20).');
    foreach ($lineas as $l) surtir_producto($atencion_id, (int) $l['item_id'], (int) $l['cantidad'] * $veces, $almacen, null, 'PAQUETE ' . $nombre);
    return count($lineas);
}

/* ============================================================ Venta al público (Hospitalaria) */

/** Venta al público (ventas_publico + detalle_venta_publico). $lineas = [[item_id, cantidad], …]. Regresa el folio. */
function farmacia_vender(array $lineas, string $cliente, string $metodo, int $almacen = 1): int
{
    $lineas = array_values(array_filter($lineas, fn($l) => (int) ($l[0] ?? 0) > 0 && (int) ($l[1] ?? 0) > 0));
    if (!$lineas) throw new RuntimeException('Agrega al menos un producto con su cantidad.');
    if (!isset(FORMAS_PAGO[$metodo]) || $metodo === 'aseguradora') throw new RuntimeException('Elige la forma de pago.');
    $u = usuario_actual();
    $total = 0;
    $detalle = [];
    foreach ($lineas as [$item, $cant]) {
        $i = fila("SELECT * FROM item WHERE item_id = ? AND activo = 'SI'", [(int) $item]);
        if (!$i) throw new RuntimeException('Un producto ya no está activo.');
        if ($i['controlado'] === 'SI') throw new RuntimeException($i['item_name'] . ' es controlado: solo se surte con receta en la cuenta del paciente.');
        $precio = round((float) $i['item_price'] * 1.16, 2);   // precio al público con IVA
        $detalle[] = [$i, (int) $cant, $precio];
        $total += $precio * (int) $cant;
    }
    \DB::beginTransaction();
    q('INSERT INTO ventas_publico (fecha_venta, cliente, metodo_pago, total, id_usuario, id_pac, status) VALUES (NOW(), ?, ?, ?, ?, NULL, 1)',
      [mb_substr(trim($cliente) ?: 'PÚBLICO EN GENERAL', 0, 255), mb_strtoupper(FORMAS_PAGO[$metodo]), round($total, 2), $u['id']]);
    $folio = (int) ultimo_id();
    foreach ($detalle as [$i, $cant, $precio]) {
        $sid = farmacia_sacar((int) $i['item_id'], 1, $cant, 'VENTA', 'VENTA ' . $folio);
        q('INSERT INTO detalle_venta_publico (id_venta, stock_id_almacen, item_id, item_code, item_name, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
          [$folio, $sid, $i['item_id'], $i['item_code'], trim($i['item_name'] . ' ' . $i['item_grams']), $cant, $precio, round($precio * $cant, 2)]);
    }
    \DB::commit();
    auditar('farmacia.venta', 'ventas_publico', $folio, ['registro' => 'Venta ' . $folio, 'total' => round($total, 2)]);
    return $folio;
}

/** Cancela una venta: regresa los productos al inventario (status = 0). */
function farmacia_cancelar_venta(int $folio, string $motivo): void
{
    $v = fila('SELECT * FROM ventas_publico WHERE id_venta = ? AND status = 1', [$folio]);
    if (!$v) throw new RuntimeException('La venta no existe o ya está cancelada.');
    if (mb_strlen(trim($motivo)) < 5) throw new RuntimeException('Escribe el motivo de la cancelación.');
    foreach (filas('SELECT * FROM detalle_venta_publico WHERE id_venta = ?', [$folio]) as $d) {
        q('UPDATE stock SET stock_qty = stock_qty + ?, stock_devoluciones = stock_devoluciones + ? WHERE stock_id = ?', [$d['cantidad'], $d['cantidad'], $d['stock_id_almacen']]);
        q("INSERT INTO historial_salidas (item_id, stock_id, cantidad, tipo_salida, referencia, fecha, id_usuario) VALUES (?, ?, ?, 'DEVOLUCION', ?, NOW(), ?)",
          [$d['item_id'], $d['stock_id_almacen'], -$d['cantidad'], 'CANCELACION VENTA ' . $folio, usuario_actual()['id']]);
    }
    q('UPDATE ventas_publico SET status = 0 WHERE id_venta = ?', [$folio]);
    auditar('farmacia.venta_cancelar', 'ventas_publico', $folio, ['registro' => 'Venta ' . $folio, 'motivo' => $motivo, 'total' => $v['total']]);
}

/* ============================================================ Kardex y salidas */

/** Movimientos de un producto en Hospitalaria o Quirófano: entradas y salidas. */
function farmacia_kardex(int $item, int $almacen): array
{
    $ent = ALMACENES[$almacen]['entradas'];
    $sal = filas("SELECT h.fecha, IF(h.cantidad < 0, 'DEVOLUCIÓN', REPLACE(h.tipo_salida, 'CEYE · ', '')) AS tipo, -h.cantidad AS cantidad, h.referencia, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien
                    FROM historial_salidas h LEFT JOIN " . SQL_USUARIOS . " us ON us.id = h.id_usuario WHERE h.item_id = ? AND "
                    . ($almacen === 2 ? "h.tipo_salida LIKE 'CEYE · %'" : "h.tipo_salida NOT LIKE 'CEYE · %'") . " ORDER BY h.fecha DESC LIMIT 300", [$item]);
    $motivo = $almacen === 1 ? "CONCAT('ENTRADA · ', e.motivo)" : "'ENTRADA'";
    $en = filas("SELECT e.entrada_added AS fecha, $motivo AS tipo, e.entrada_qty AS cantidad, CONCAT('Lote ', e.entrada_lote, IF(e.entrada_expiry > '1000-01-01', CONCAT(' · cad. ', DATE_FORMAT(e.entrada_expiry, '%d/%m/%Y')), '')) AS referencia,
                        TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien FROM $ent e LEFT JOIN " . SQL_USUARIOS . " us ON us.id = e.id_usua WHERE e.item_id = ? ORDER BY e.entrada_added DESC LIMIT 300", [$item]);
    $todo = array_merge($sal, $en);
    usort($todo, fn($a, $b) => strcmp($b['fecha'], $a['fecha']));
    return $todo;
}

/** Salidas de Hospitalaria o Quirófano (historial_salidas), con filtros. */
function farmacia_salidas(int $almacen, string $desde, string $hasta, string $tipo = '', string $q = ''): array
{
    $cat = farmacia_catalogo($almacen);
    $par = [$desde . ' 00:00:00', $hasta . ' 23:59:59'];
    $w = $almacen === 2 ? "h.tipo_salida LIKE 'CEYE · %'" : "h.tipo_salida NOT LIKE 'CEYE · %'";
    if ($tipo !== '') { $w .= ' AND h.tipo_salida LIKE ?'; $par[] = ($almacen === 2 ? 'CEYE · ' : '') . $tipo . '%'; }
    if ($q !== '') { $w .= ' AND (p.nombre LIKE ? OR h.referencia LIKE ?)'; array_push($par, "%$q%", "%$q%"); }
    return filas("SELECT h.*, REPLACE(h.tipo_salida, 'CEYE · ', '') AS tipo, TRIM(CONCAT(p.nombre, ' ', IFNULL(p.concentracion, ''))) AS producto, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien
                    FROM historial_salidas h JOIN " . catalogo_sql($cat) . " p ON p.id = h.item_id LEFT JOIN " . SQL_USUARIOS . " us ON us.id = h.id_usuario
                   WHERE h.fecha BETWEEN ? AND ? AND $w ORDER BY h.fecha DESC LIMIT 500", $par);
}

/* ============================================================ Pestañas y encabezado */

/** Cifras de la farmacia para el encabezado. */
function farmacia_indicadores(int $alm): array
{
    static $memo = [];
    if (isset($memo[$alm])) return $memo[$alm];
    if ($alm === 3) {
        $ex = array_merge(central_existencias('F'), central_existencias('C'));
        $bajo = 0;
        foreach (central_compras() as $c) $bajo++;
        $lotes = central_caducidades(90);
        $valor = (float) valor('SELECT IFNULL(SUM(s.stock_qty * IFNULL(e.costo, 0)), 0) FROM stock_central s LEFT JOIN (SELECT id, costo, "F" AS cat FROM ' . T_PRODUCTOS . ' a UNION ALL SELECT id, costo, "C" FROM ' . T_MATERIALES . ' b) e ON e.id = s.item_id AND e.cat = s.catalogo');
        return $memo[$alm] = ['productos' => count(array_filter($ex, fn($x) => $x['existencia'] > 0)), 'bajo_minimo' => $bajo, 'bajo_txt' => 'por comprar',
            'por_caducar' => count(array_filter($lotes, fn($l) => $l['dias'] >= 0)), 'caducados' => count(array_filter($lotes, fn($l) => $l['dias'] < 0)), 'valor' => $valor];
    }
    $ex = farmacia_existencias($alm);
    $valor = array_sum(array_map(fn($x) => max(0, $x['existencia']) * (float) $x['costo'], $ex));
    return $memo[$alm] = ['productos' => count(array_filter($ex, fn($x) => $x['existencia'] > 0)), 'bajo_minimo' => count(array_filter($ex, fn($x) => in_array($x['alerta'], ['minimo', 'reorden'], true) || ($x['alerta'] === 'agotado' && $x['maximo'] > 0))),
        'bajo_txt' => 'en mínimo, reorden o agotados', 'por_caducar' => count(array_filter($ex, fn($x) => $x['por_caducar'] && !$x['caducado'])), 'caducados' => count(array_filter($ex, fn($x) => $x['caducado'])), 'valor' => $valor];
}

/** Pestañas de cada farmacia (títulos del sistema anterior): clave => [texto, icono, permiso, contador, descripción]. */
function farmacia_secciones(int $alm): array
{
    $p = farmacia_pendientes();
    $t = match ($alm) {
        3 => [
            'pedidos'      => ['Surtir pedidos', 'enviar', 'farmacia.inventario', $p['por_surtir'], 'Lo que piden Hospitalaria y Quirófano. Sale por lote, primero lo que caduca antes.'],
            'entradas'     => ['Registrar entradas', 'subir', 'farmacia.inventario', 0, 'Compras con factura, proveedor, lote y caducidad.'],
            'existencias'  => ['Existencias', 'lista', null, 0, 'Stock por lote, caducidades y kárdex.'],
            'caducidades'  => ['Caducidades', 'reloj', null, 0, 'Lotes caducados y próximos a vencer en las 3 farmacias.'],
            'devoluciones' => ['Devoluciones', 'regresar', 'farmacia.inventario', $p['devoluciones'], 'Lo que regresan las farmacias: se acepta o se rechaza.'],
            'compras'      => ['Compras', 'carrito', 'farmacia.inventario', 0, 'Qué reabastecer según pedidos, mínimos y máximos.'],
            'salidas'      => ['Salidas y ajustes', 'bajar', 'farmacia.inventario', 0, 'Merma, caducados y ajustes por conteo físico.'],
            'catalogo'     => ['Catálogo de productos', 'config', 'farmacia.inventario', 0, 'Medicamentos y materiales con sus 4 precios.'],
        ],
        1 => [
            'vales'        => ['Surtir medicamentos', 'campana', 'farmacia.surtir', $p['vales'], 'Lo que pide enfermería para cada paciente, directo a su cuenta.'],
            'registrar'    => ['Registrar medicamentos y materiales', 'mas', 'farmacia.surtir', 0, 'Arma el vale de un paciente o agrega un paquete.'],
            'indicaciones' => ['Indicaciones médicas', 'estetoscopio', 'farmacia.surtir', 0, 'Lo que indicó el médico a cada paciente internado, listo para surtir.'],
            'devpacientes' => ['Confirmar devoluciones', 'regresar', 'farmacia.surtir', 0, 'Lo que regresa de piso vuelve al inventario y se cancela el cargo.'],
            'pedidos'      => ['Solicitar al almacén', 'bajar', 'farmacia.surtir', 0, 'Pide a la Central o devuélvele lo que sobra o está por caducar.'],
            'recibir'      => ['Confirmar recibido', 'check', 'farmacia.surtir', $p['en_camino'][1], 'Lo que la Central ya envió: al confirmar entra a tu inventario.'],
            'existencias'  => ['Detalle de inventario', 'lista', null, 0, 'Existencias, mínimos, caducidades y kárdex.'],
            'salidas'      => ['Salidas de farmacia', 'subir', null, 0, 'A pacientes, ventas, devoluciones y ajustes.'],
            'paquetes'     => ['Paquetes', 'maletin', 'farmacia.surtir', 0, 'Kits de medicamentos e insumos.'],
            'estado'       => ['Estado de cuenta (paciente)', 'recibo', 'farmacia.surtir', 0, 'Lo cargado a un paciente por farmacia, para imprimir.'],
            'venta'        => ['Venta al público', 'dinero', 'farmacia.venta', 0, 'Venta de mostrador con ticket.'],
            'catalogo'     => ['Catálogo de medicamentos', 'nota', null, 0, 'Precios y existencia en las 3 farmacias.'],
        ],
        2 => [
            'materiales'   => ['Registrar materiales (quirófano)', 'lapiz', 'farmacia.surtir', 0, 'Materiales sueltos o paquetes a la cuenta del paciente.'],
            'devpacientes' => ['Confirmar devoluciones', 'regresar', 'farmacia.surtir', 0, 'Lo que regresa de sala vuelve al inventario y se cancela el cargo.'],
            'pedidos'      => ['Solicitar al almacén', 'bajar', 'farmacia.surtir', 0, 'Pide a la Central o devuélvele lo que sobra o está por caducar.'],
            'recibir'      => ['Confirmar de recibido', 'check', 'farmacia.surtir', $p['en_camino'][2], 'Lo que la Central ya envió: al confirmar entra a tu inventario.'],
            'existencias'  => ['Existencias', 'lista', null, 0, 'Existencias, mínimos, caducidades y kárdex.'],
            'salidas'      => ['Salidas de quirófano', 'subir', null, 0, 'Por paciente y por producto.'],
            'paquetes'     => ['Lista de paquetes', 'maletin', 'farmacia.surtir', 0, 'Kits de cirugía y para cuántos alcanza.'],
            'estado'       => ['Estado de cuenta (paciente)', 'recibo', 'farmacia.surtir', 0, 'Lo cargado a un paciente por quirófano, para imprimir.'],
            'catalogo'     => ['Catálogo de productos', 'nota', null, 0, 'Precios y existencia en las 3 farmacias.'],
        ],
        default => [],
    };
    return array_filter($t, fn($x) => $x[2] === null || puede($x[2]) || puede('farmacia.inventario'));
}

/**
 * Encabezado de Farmacia (como el sistema PHP): migas, cambio de farmacia, título de la sección,
 * cifras y la barra de opciones subrayada con el color de la farmacia.
 * $extra = [título, descripción] para pantallas que no están en la barra (kardex, ticket…).
 */
function farmacia_encabezado(string $activa, int $alm, ?array $extra = null): void
{
    $a = ALMACENES[$alm];
    $p = farmacia_pendientes();
    $secs = farmacia_secciones($alm);
    $ind = farmacia_indicadores($alm);
    [$titulo, $sub] = $extra ?? [$secs[$activa][0] ?? $a['nombre'], $secs[$activa][4] ?? $a['frase']];
    echo '<header class="f-cabeza" style="--farmacia:' . e($a['color']) . '">';
    echo '<div class="f-cabeza__arriba"><div class="f-cabeza__migas">' . icono('farmacia') . '<a href="' . e(url('farmacia')) . '">Farmacia</a><span>›</span>'
       . '<a href="' . e(url('farmacia?f=' . $a['clave'])) . '">' . e($a['nombre']) . '</a><span>›</span><b>' . e($titulo) . '</b></div>';
    $visibles = farmacia_almacenes();
    if (count($visibles) > 1) {
        echo '<nav class="f-cambio" aria-label="Cambiar de farmacia">';
        foreach ($visibles as $k => $x) {
            $n = $k === 3 ? $p['por_surtir'] + $p['devoluciones'] : $p['en_camino'][$k] + ($k === 1 ? $p['vales'] : 0);
            echo '<a class="' . ($k === $alm ? 'activo' : '') . '" style="--farmacia:' . e($x['color']) . '" href="' . e(url('farmacia?f=' . $x['clave'])) . '"><span class="punto"></span>'
               . e(str_replace('Farmacia ', '', $x['nombre'])) . ($n ? ' <i class="contador">' . $n . '</i>' : '') . '</a>';
        }
        echo '</nav>';
    }
    echo '</div>';
    echo '<div class="f-cabeza__titulo"><span class="f-cabeza__icono">' . icono($secs[$activa][1] ?? 'farmacia') . '</span><div><h1>' . e($titulo) . '</h1><p>' . e($sub) . '</p></div></div>';
    echo '<div class="f-cifras">'
       . '<span>' . icono('lista') . '<b>' . $ind['productos'] . '</b> productos con existencia</span>'
       . '<span class="' . ($ind['bajo_minimo'] ? 'aviso' : '') . '">' . icono('alerta') . '<b>' . $ind['bajo_minimo'] . '</b> ' . e($ind['bajo_txt']) . '</span>'
       . '<span class="' . ($ind['por_caducar'] ? 'aviso' : '') . '">' . icono('agenda') . '<b>' . $ind['por_caducar'] . '</b> por caducar (90 días)</span>'
       . '<span class="' . ($ind['caducados'] ? 'peligro' : '') . '">' . icono('reloj') . '<b>' . $ind['caducados'] . '</b> caducados</span>'
       . (puede('farmacia.inventario') ? '<span>' . icono('dinero') . '<b>' . dinero($ind['valor']) . '</b> en inventario a costo</span>' : '')
       . '</div></header>';
    echo '<nav class="f-barra" style="--farmacia:' . e($a['color']) . '" aria-label="Opciones de ' . e($a['nombre']) . '">';
    foreach ($secs as $k => [$txt, $ico, , $n]) {
        $es = $k === $activa;
        $dir = $k === 'catalogo' && $alm === 3 ? 'farmacia/catalogo' : 'farmacia?f=' . $a['clave'] . '&v=' . $k;
        echo '<a class="' . ($es ? 'activo' : '') . '" href="' . e(url($dir)) . '"' . ($es ? ' aria-current="page"' : '') . '>' . icono($ico) . '<span>' . e($txt) . '</span>'
           . ($n ? '<i class="contador">' . $n . '</i>' : '') . '</a>';
    }
    echo '</nav>';
}
