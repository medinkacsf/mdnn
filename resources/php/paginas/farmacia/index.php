<?php
// Farmacias: Central (almacén), Hospitalaria y Quirófano (CEYE). Cada una con sus pestañas (títulos del sistema anterior).
$u = requiere_login();
requiere_permiso(['farmacia', 'farmacia.central', 'farmacia.hospitalaria', 'farmacia.quirofano', 'farmacia.surtir', 'farmacia.venta', 'farmacia.inventario']);
$almacenes = farmacia_almacenes();
if (!$almacenes) { avisar('peligro', 'No tienes acceso a ninguna farmacia. Pide a Configuración que te asigne Central, Hospitalaria o Quirófano.'); ir(url('/')); }
// Portada "Centro de Farmacias" cuando se entra sin elegir farmacia y hay más de una
if (!isset($_GET['f']) && !isset($_GET['alm']) && !isset($_GET['v']) && $_SERVER['REQUEST_METHOD'] !== 'POST' && count($almacenes) > 1) { require resource_path('php/farmacia/portada.php'); return; }
// Compatibilidad con las direcciones anteriores (?alm=1|2)
$f = $_GET['f'] ?? (isset($_GET['alm']) ? (ALMACENES[(int) $_GET['alm']]['clave'] ?? '') : '');
$alm = 0;
foreach ($almacenes as $k => $a) if ($a['clave'] === $f) $alm = $k;
if (!$alm) $alm = isset($almacenes[1]) ? 1 : array_key_first($almacenes);
$A = ALMACENES[$alm];
$cat = $A['cat'];
$secciones = farmacia_secciones($alm);
$v = $_GET['v'] ?? array_key_first($secciones);
$v = ['surtir' => 'registrar', 'devoluciones' => $alm === 3 ? 'devoluciones' : 'devpacientes', 'entradas' => $alm === 3 ? 'entradas' : 'salidas'][$v] ?? $v;
if ($alm === 3 && $v === 'catalogo') ir(url('farmacia/catalogo'));
if (!isset($secciones[$v]) && !in_array($v, ['kardex', 'ticket', 'lotes'], true)) $v = array_key_first($secciones);
$aqui = fn(array $x = []) => url('farmacia') . '?' . http_build_query(array_filter(array_merge(['f' => $A['clave'], 'v' => $v], $x), fn($y) => $y !== null && $y !== ''));
$ent = fn(string $k) => (int) ($_POST[$k] ?? 0);
$txt = fn(string $k) => trim((string) ($_POST[$k] ?? ''));
$lineas = function (string $item = 'item', string $cant = 'cantidad') {
    $l = [];
    foreach ((array) ($_POST[$item] ?? []) as $i => $it) $l[] = [(int) $it, (int) ($_POST[$cant][$i] ?? 0)];
    return $l;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? '';
    $extra = [];
    try {
        \DB::beginTransaction();
        switch ($accion) {
            /* ---------- Pacientes (Hospitalaria y Quirófano) */
            case 'surtir_pedido':
                requiere_permiso('farmacia.surtir');
                $n = 0;
                foreach (array_map('intval', (array) ($_POST['pedidos'] ?? [])) as $pid) { farmacia_surtir_pedido($pid); $n++; }
                if (!$n) throw new RuntimeException('Marca al menos un medicamento.');
                avisar('ok', "Surtido: $n renglón" . ($n > 1 ? 'es' : '') . '. Se cargó a la cuenta del paciente.');
                break;
            case 'cancelar_pedido':
                requiere_permiso('farmacia.surtir');
                if (mb_strlen($txt('motivo')) < 5) throw new RuntimeException('Escribe el motivo (por ejemplo, sin existencia).');
                q("UPDATE cart_almacen SET tipo = 'CANCELADO', otro = ? WHERE id = ? AND cart_surtido < cart_qty", [mb_substr('CANCELADO: ' . $txt('motivo'), 0, 255), $ent('id')]);
                auditar('farmacia.pedido_cancelar', 'cart_almacen', $ent('id'), ['motivo' => $txt('motivo')]);
                avisar('ok', 'Se quitó del vale. Enfermería verá el motivo.');
                break;
            case 'surtir':
                requiere_permiso('farmacia.surtir');
                $a = $ent('atencion_id');
                $n = 0;
                foreach ($lineas() as [$item, $cant]) { if (!$item) continue; surtir_producto($a, $item, $cant, $alm, null, $alm === 2 ? 'QUIROFANO' : 'FARMACIA'); $n++; }
                if (!$n) throw new RuntimeException('Agrega al menos un ' . ($alm === 2 ? 'material' : 'medicamento o material') . '.');
                avisar('ok', "Cargado a la cuenta del paciente ($n renglón" . ($n > 1 ? 'es' : '') . ').');
                $extra['a'] = $a;
                break;
            case 'paquete_cargar':
                requiere_permiso('farmacia.surtir');
                $n = paquete_cargar($ent('atencion_id'), $alm, $txt('paquete'), max(1, $ent('veces')));
                avisar('ok', 'Paquete cargado: ' . $n . ' productos a la cuenta del paciente.');
                $extra['a'] = $ent('atencion_id');
                break;
            case 'devolver':
                requiere_permiso('farmacia.surtir');
                farmacia_devolver($ent('cargo_id'), $ent('a_inventario'), $ent('merma'), $txt('motivo'), $alm);
                avisar('ok', 'Devolución registrada: se canceló el cargo y lo útil regresó al inventario.');
                $extra['a'] = $ent('atencion_id');
                break;
            /* ---------- Pedidos y devoluciones a la Central */
            case 'pedir':
                requiere_permiso('farmacia.surtir');
                $folio = almacen_pedir($alm, $lineas(), $txt('nota'), !empty($_POST['urgente']));
                avisar('ok', 'Pedido ' . $folio . ' enviado a la Farmacia Central.');
                break;
            case 'cancelar_pedido_almacen':
                requiere_permiso(['farmacia.surtir', 'farmacia.inventario']);
                almacen_cancelar_pedido($ent('folio'), $txt('motivo'));
                avisar('ok', 'Pedido cancelado.');
                break;
            case 'recibir':
                requiere_permiso('farmacia.surtir');
                almacen_recibir($ent('folio'));
                avisar('ok', 'Pedido ' . $ent('folio') . ' recibido: ya está en tu inventario.');
                break;
            case 'devolver_central':
                requiere_permiso('farmacia.surtir');
                almacen_devolver($alm, $ent('item'), $ent('cantidad'), $txt('lote'), $txt('caducidad') ?: null, $txt('motivo'));
                avisar('ok', 'Devolución enviada a la Central. Queda pendiente hasta que la acepte.');
                $extra['v'] = 'pedidos';
                break;
            /* ---------- Ajustes */
            case 'salida':
                requiere_permiso('farmacia.inventario');
                if (!isset(MOTIVOS_AJUSTE[$_POST['tipo'] ?? ''])) throw new RuntimeException('Elige el tipo de salida.');
                if (mb_strlen($txt('nota')) < 3) throw new RuntimeException('Escribe el detalle de la salida.');
                if ($alm === 3) central_sacar($_POST['cat'] === 'C' ? 'C' : 'F', $ent('item'), $ent('cantidad'), $_POST['tipo'], $txt('nota'), $ent('stock_id') ?: null);
                else farmacia_sacar($ent('item'), $alm, $ent('cantidad'), $_POST['tipo'], $txt('nota'));
                auditar('farmacia.salida', $A['stock'], $ent('item'), ['tipo' => MOTIVOS_AJUSTE[$_POST['tipo']], 'cantidad' => $ent('cantidad'), 'nota' => $txt('nota'), 'almacen' => $A['nombre']]);
                avisar('ok', 'Salida registrada.');
                break;
            case 'entrada_ajuste':
                requiere_permiso('farmacia.inventario');
                if (!isset(MOTIVOS_ENTRADA_AJUSTE[$_POST['motivo'] ?? ''])) throw new RuntimeException('Elige el motivo de la entrada.');
                if ($txt('lote') === '') throw new RuntimeException('Escribe el lote.');
                farmacia_entrada($alm, $ent('item'), $ent('cantidad'), mb_strtoupper($txt('lote')), $txt('caducidad') ?: null, (float) ($_POST['costo'] ?? 0), $_POST['motivo']);
                avisar('ok', 'Entrada registrada.');
                break;
            /* ---------- Paquetes */
            case 'paquete_guardar':
                requiere_permiso('farmacia.surtir');
                paquete_guardar($alm, $txt('anterior'), $txt('nombre'), $lineas());
                avisar('ok', 'Paquete guardado.');
                break;
            case 'paquete_borrar':
                requiere_permiso('farmacia.surtir');
                paquete_borrar($alm, $txt('nombre'));
                avisar('ok', 'Paquete eliminado.');
                break;
            /* ---------- Venta al público */
            case 'vender':
                requiere_permiso('farmacia.venta');
                $folio = farmacia_vender($lineas(), $txt('cliente'), (string) ($_POST['forma_pago'] ?? ''));
                avisar('ok', 'Venta ' . $folio . ' registrada.');
                $extra = ['v' => 'ticket', 'folio' => $folio];
                break;
            case 'cancelar_venta':
                requiere_permiso('farmacia.venta');
                farmacia_cancelar_venta($ent('folio'), $txt('motivo'));
                avisar('ok', 'Venta cancelada; los productos regresaron al inventario.');
                break;
            /* ---------- Central */
            case 'central_entrada':
                requiere_permiso('farmacia.inventario');
                $n = 0;
                foreach ((array) ($_POST['item'] ?? []) as $i => $item) {
                    if (!(int) $item) continue;
                    central_entrada($_POST['cat'] === 'C' ? 'C' : 'F', (int) $item, (int) ($_POST['cantidad'][$i] ?? 0), (string) ($_POST['lote'][$i] ?? ''), ($_POST['caducidad'][$i] ?? '') ?: null,
                                    (float) ($_POST['costo'][$i] ?? 0), $txt('factura'), $txt('fecha_factura') ?: null, $txt('proveedor'), $_POST['motivo'] ?? 'COMPRA');
                    $n++;
                }
                if (!$n) throw new RuntimeException('Agrega al menos un producto.');
                avisar('ok', "Entrada registrada: $n producto" . ($n > 1 ? 's' : '') . '.');
                $extra['cat'] = $_POST['cat'] === 'C' ? 'C' : 'F';
                break;
            case 'central_surtir':
                requiere_permiso('farmacia.inventario');
                $n = central_surtir_pedido($ent('folio'), array_map('intval', (array) ($_POST['enviar'] ?? [])));
                avisar('ok', 'Pedido ' . $ent('folio') . " enviado ($n producto" . ($n > 1 ? 's' : '') . '). La farmacia debe confirmar de recibido.');
                break;
            case 'resolver_devolucion':
                requiere_permiso('farmacia.inventario');
                central_resolver_devolucion($ent('id'), ($_POST['resultado'] ?? '') === 'aceptar', $txt('nota'));
                avisar('ok', ($_POST['resultado'] ?? '') === 'aceptar' ? 'Devolución aceptada: entró al inventario de la Central.' : 'Devolución rechazada: regresó a la farmacia.');
                break;
            default:
                throw new RuntimeException('Acción no válida.');
        }
        \DB::commit();
    } catch (RuntimeException | PDOException $e) {
        while (\DB::transactionLevel() > 0) \DB::rollBack();
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
        if (!empty($_POST['atencion_id'])) $extra['a'] = (int) $_POST['atencion_id'];
    }
    ir($aqui($extra));
}

/** <select> de productos con su existencia. */
$selector = function (string $nombre, array $lista, bool $con_existencia = true, bool $requerido = false, string $clase = '') {
    $h = '<select class="entrada ' . e($clase) . '" name="' . e($nombre) . '"' . ($requerido ? ' required' : '') . '><option value="">Elige…</option>';
    foreach ($lista as $p) $h .= '<option value="' . (int) $p['id'] . '"' . ($con_existencia && $p['existencia'] <= 0 ? ' disabled' : '') . '>' . e($p['nombre']) . ($p['controlado'] === 'SI' ? ' · CONTROLADO' : '') . ' · existencia ' . (int) $p['existencia'] . '</option>';
    return $h . '</select>';
};
$vacio = fn(string $titulo, string $texto, string $ico = 'check') => '<div class="md-vacio"><span class="md-vacio__icono">' . icono($ico) . '</span><h3>' . e($titulo) . '</h3><p class="texto-tenue">' . e($texto) . '</p></div>';
$chip_pedido = fn(string $e) => '<span class="chip ' . (ESTATUS_PEDIDO[$e][1] ?? '') . '">' . e(ESTATUS_PEDIDO[$e][0] ?? $e) . '</span>';
$caduca = function (?string $f) {
    if (!$f || $f < '1000-01-02') return '—';
    $d = (int) floor((strtotime($f) - strtotime(date('Y-m-d'))) / 86400);
    $c = $d < 0 ? 'chip--peligro' : ($d <= 90 ? 'chip--aviso' : '');
    return e(date('d/m/Y', strtotime($f))) . ($c ? ' <span class="chip ' . $c . '">' . ($d < 0 ? 'Caducado' : $d . ' días') . '</span>' : '');
};

$titulos_extra = ['kardex' => ['Kárdex', 'Entradas y salidas del producto.'], 'ticket' => ['Ticket de venta', 'Venta al público.'], 'lotes' => ['Lotes', 'Existencia por lote en la Central.']];
layout_inicio($A['nombre'] . ' · ' . ($secciones[$v][0] ?? $titulos_extra[$v][0] ?? ''), 'farmacia');
farmacia_encabezado($v, $alm, $titulos_extra[$v] ?? null);
echo '<div class="f-cuerpo pila" style="--farmacia:' . e($A['color']) . '">';

$parte = match (true) {
    $alm === 3 => 'central',
    $v === 'vales' => 'vales',
    in_array($v, ['registrar', 'materiales', 'devpacientes', 'estado'], true) => 'paciente',
    $v === 'indicaciones' => 'indicaciones',
    in_array($v, ['pedidos', 'recibir'], true) => 'almacen',
    in_array($v, ['existencias', 'kardex'], true) => 'existencias',
    $v === 'salidas' => 'salidas',
    $v === 'paquetes' => 'paquetes',
    in_array($v, ['venta', 'ticket'], true) => 'venta',
    $v === 'catalogo' => 'catalogo',
    default => null,
};
if ($parte) require resource_path('php/farmacia/' . $parte . '.php');

echo '</div>';
layout_fin();
