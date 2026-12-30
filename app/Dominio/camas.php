<?php
// Mapa de camas compartido: lo usan Médico, Enfermería y camas/.
// Cada módulo decide a dónde lleva una cama ocupada (su expediente) con $op['abrir'].

const MAPA_ESTADOS = [
    'disponible'    => ['Disponible',    'Libre para recibir paciente'],
    'ocupada'       => ['Ocupada',       'Con paciente'],
    'limpieza'      => ['En limpieza',   'Liberando la cama'],
    'mantenimiento' => ['Mantenimiento', 'Fuera de servicio'],
];

function mapa_grupo(string $estado): string
{
    return in_array($estado, ['libre', 'lista'], true) ? 'disponible' : $estado;
}

/** Ícono según el nombre del área. */
function icono_area(string $nombre): string
{
    $n = mb_strtolower($nombre);
    return match (true) {
        str_contains($n, 'terapia') || str_contains($n, 'uci') || str_contains($n, 'intensiv') => 'signos',
        str_contains($n, 'urgencia') => 'ambulancia',
        str_contains($n, 'observa') => 'ojo',
        str_contains($n, 'quir') => 'bisturi',
        str_contains($n, 'pediat') || str_contains($n, 'cuna') => 'corazon',
        str_contains($n, 'sin cama') => 'usuario',
        default => 'cama',
    };
}

/** Dibujo de cama (con cobija y almohada) para cada mosaico. */
function dibujo_cama(): string
{
    return '<svg class="mc-cama__dibujo" viewBox="0 0 64 40" aria-hidden="true">'
        . '<rect class="b-marco" x="3" y="6" width="5" height="30" rx="2.5"/><rect class="b-marco" x="56" y="16" width="5" height="20" rx="2.5"/>'
        . '<rect class="b-colchon" x="6" y="20" width="53" height="9" rx="3"/>'
        . '<rect class="b-almohada" x="9" y="14" width="14" height="8" rx="4"/>'
        . '<path class="b-cobija" d="M24 19h30a4 4 0 0 1 4 4v6H24z"/>'
        . '<rect class="b-pata" x="6" y="29" width="53" height="3" rx="1.5"/></svg>';
}

/** Estados que se eligen en el mapa (cat_camas.estatus en mayúsculas). */
const MAPA_ESTADOS_CAMBIO = ['libre' => 'Libre', 'lista' => 'Cama lista', 'limpieza' => 'En limpieza', 'mantenimiento' => 'Mantenimiento'];

/** Cambio de estado de una cama sin paciente (POST). */
function mapa_camas_post(string $volver): never
{
    csrf_verificar();
    requiere_permiso('camas.estado');
    try {
        $c = fila('SELECT * FROM ' . T_CAMAS . ' x_T_CAMAS WHERE id = ? AND activo = 1', [(int) (request()->post('cama_id') ?? 0)]);
        $nuevo = request()->post('estado') ?? '';
        if (!$c) throw new RuntimeException('La cama no existe.');
        if ($c['estado'] === 'ocupada') throw new RuntimeException('Una cama ocupada no cambia de estado aquí: cambia al paciente de cama o dalo de alta en Censo.');
        if (!isset(MAPA_ESTADOS_CAMBIO[$nuevo])) throw new RuntimeException('Estado no válido.');
        if ($nuevo !== $c['estado']) {
            q('UPDATE cat_camas SET estatus = ? WHERE id = ?', [mb_strtoupper($nuevo), $c['id']]);
            \App\Support\Auditoria::registrar('cama.estado', 'cat_camas', $c['id'], ['estado' => $nuevo], ['estado' => $c['estado']], null, 'Camas · Cama ' . $c['numero']);
        }
        avisar('ok', 'Cama ' . $c['numero'] . ': ' . MAPA_ESTADOS_CAMBIO[$nuevo] . '.');
    } catch (RuntimeException | \PDOException $e) {
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($volver . ((string) request()->post('area', '') !== '' ? '?area=' . rawurlencode(request()->post('area')) : ''));
}

/**
 * Dibuja la página completa del mapa.
 * $op: menu, migas (texto del módulo), migas_icono, titulo (html), subtitulo,
 *      abrir (fn(array cama): [url, texto, icono]) para camas ocupadas,
 *      acciones (fn(array cama): string html extra), sin_cama (bool: agrega a los pacientes activos sin cama).
 */
function mapa_camas_pagina(array $op): \Illuminate\Contracts\View\View
{
    $camas = filas('SELECT * FROM ' . T_MAPA_CAMAS . ' x_T_MAPA_CAMAS ORDER BY orden, area_id, LENGTH(numero), numero');
    $borradores = [];
    foreach (filas("SELECT n.atencion_id, COUNT(*) n FROM " . T_NOTAS . " n WHERE n.estado = 'borrador' GROUP BY n.atencion_id") as $r) $borradores[(int) $r['atencion_id']] = (int) $r['n'];
    $avisos = [];
    foreach (filas("SELECT id FROM " . T_ATENCIONES . " x_T_ATENCIONES WHERE estado = 'activa' AND alta_programada_en IS NOT NULL") as $r) $avisos[(int) $r['id']] = true;
    $GLOBALS['mapa_ubicaciones'] = [];
    // Quien solo cuida camas (intendencia, mantenimiento, biomédica) no ve datos del paciente
    $GLOBALS['mapa_ver_pacientes'] = puede('camas') || puede('medico') || puede('enfermeria') || puede('expediente');
    try { foreach (filas("SELECT id, ubicacion FROM " . T_ATENCIONES . " x_T_ATENCIONES WHERE estado = 'activa' AND ubicacion IN ('quirofano', 'recuperacion')") as $r) $GLOBALS['mapa_ubicaciones'][(int) $r['id']] = $r['ubicacion']; } catch (\PDOException) {}

    $areas = [];
    $cuenta = array_fill_keys(array_keys(MAPA_ESTADOS), 0);
    foreach ($camas as $c) {
        $id = (string) $c['area_id'];
        $areas[$id] ??= ['nombre' => $c['area'], 'piso' => $c['piso'], 'camas' => [], 'ocupadas' => 0];
        $areas[$id]['camas'][] = $c;
        if ($c['estado'] === 'ocupada') $areas[$id]['ocupadas']++;
        $cuenta[mapa_grupo($c['estado'])]++;
    }
    $total = count($camas);
    $pct = $total ? (int) round($cuenta['ocupada'] * 100 / $total) : 0;

    // Pacientes activos que no tienen cama (consulta, urgencias en espera…)
    if (!empty($op['sin_cama'])) {
        $sin = filas(
            "SELECT NULL AS cama_id, at.tipo AS numero, 'ocupada' AS estado, NULL AS seccion, at.id AS atencion_id, p.id AS paciente_id, p.expediente,
                    CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')) AS paciente,
                    TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, CURDATE()) AS edad, p.sexo, p.alergias,
                    DATEDIFF(CURDATE(), DATE(at.ingreso_en)) + 1 AS dia_estancia,
                    CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos) AS medico
               FROM " . T_ATENCIONES . " at JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id LEFT JOIN " . SQL_USUARIOS . " m ON m.id = at.medico_tratante_id
              WHERE at.estado = 'activa' AND NOT EXISTS (SELECT 1 FROM " . T_CAMAS . " c WHERE c.atencion_id = at.id)
              ORDER BY at.ingreso_en"
        );
        if ($sin) {
            foreach ($sin as &$s) { $s['cama_id'] = 'a' . $s['atencion_id']; $s['numero'] = TIPOS_ATENCION[$s['numero']] ?? ucfirst($s['numero']); }
            unset($s);
            $areas['sin'] = ['nombre' => 'Pacientes sin cama', 'piso' => 'Consulta, urgencias y ambulatorios', 'camas' => $sin, 'ocupadas' => count($sin), 'sin_cama' => true];
        }
    }

    $area_inicial = (string) (request()->query('area') ?? '0');
    if ($area_inicial !== '0' && !isset($areas[$area_inicial])) $area_inicial = '0';
    $puede_cambiar = puede('camas.estado');
    $tonos = ['#1F63E0', '#7B3FE4', '#0E8F7E', '#E0861F', '#D6336C', '#0EA5C6'];

    ob_start();
    if (!empty($op['pestanas'])) echo $op['pestanas'];
    ?>
<div class="mc" data-mapa-camas>
  <header class="mc-hero">
    <img class="mc-hero__foto" src="<?= e(imagen_sistema('fondo_login', 'assets/img/hospital-portada.jpg')) ?>" alt="" aria-hidden="true">
    <div class="mc-hero__arriba">
      <button class="btn-icono barra__menu-btn" data-abrir-menu aria-label="Abrir menú"><?= icono('menu') ?></button>
      <span class="mc-hero__migas"><?= icono($op['migas_icono'] ?? 'cama') ?><?= e($op['migas'] ?? 'Camas') ?></span>
      <?= view('partes.pastilla')->render() ?>
    </div>
    <div class="mc-hero__cuerpo">
      <div class="mc-hero__texto">
        <h1><?= $op['titulo'] ?? 'Mapa <span>de camas</span>' ?></h1>
        <p><?= e($op['subtitulo'] ?? 'Consulta el estado y la disponibilidad de las camas del hospital. Toca una cama para ver su detalle.') ?></p>
        <span class="mc-hero__linea" aria-hidden="true"></span>
      </div>
      <div class="mc-anillo" role="img" aria-label="Ocupación <?= $pct ?>%">
        <svg viewBox="0 0 120 120" aria-hidden="true">
          <defs><linearGradient id="mc-grad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2F80FF"/><stop offset="1" stop-color="#14B8A6"/></linearGradient></defs>
          <circle class="mc-anillo__fondo" cx="60" cy="60" r="50"/>
          <circle class="mc-anillo__valor" cx="60" cy="60" r="50" pathLength="100" stroke-dasharray="<?= $pct ?> 100"/>
        </svg>
        <div class="mc-anillo__centro"><b><?= $pct ?><small>%</small></b><span>Ocupación</span></div>
        <div class="mc-anillo__pie"><b><?= $cuenta['ocupada'] ?></b> de <b><?= $total ?></b> camas ocupadas</div>
      </div>
    </div>

    <div class="mc-estados" role="group" aria-label="Filtrar por estado">
      <?php foreach (MAPA_ESTADOS as $k => [$t, $d]): ?>
        <button type="button" class="mc-estado mc-estado--<?= $k ?>" data-filtro-estado="<?= $k ?>" aria-pressed="false">
          <span class="mc-estado__punto"></span><b><?= $cuenta[$k] ?></b><span><?= e($t) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  </header>

  <div class="mc-barra">
    <div class="mc-areas" role="group" aria-label="Filtrar por área">
      <button type="button" class="mc-area<?= $area_inicial === '0' ? ' activo' : '' ?>" data-filtro-area="0"><?= icono('lista') ?>Todos <i><?= $total + (isset($areas['sin']) ? count($areas['sin']['camas']) : 0) ?></i></button>
      <?php foreach ($areas as $id => $a): ?>
        <button type="button" class="mc-area<?= $area_inicial === (string) $id ? ' activo' : '' ?>" data-filtro-area="<?= e($id) ?>"><?= icono(icono_area($a['nombre'])) ?><?= e($a['nombre']) ?> <i><?= count($a['camas']) ?></i></button>
      <?php endforeach; ?>
    </div>
    <label class="mc-buscar"><?= icono('buscar') ?><input type="search" placeholder="Buscar cama o paciente" aria-label="Buscar cama o paciente" data-buscar-cama autocomplete="off"></label>
  </div>

  <?php if (!$camas): ?><p class="mc-vacio">Aún no hay camas. Agrégalas en Configuración › Camas.</p><?php endif; ?>

  <div class="mc-areas-lista">
  <?php $i = 0; foreach ($areas as $id => $a): $tono = !empty($a['sin_cama']) ? '#64748B' : $tonos[$i++ % count($tonos)]; $n = count($a['camas']); ?>
    <section class="mc-fila<?= !empty($a['sin_cama']) ? ' mc-fila--sin' : '' ?>" data-area="<?= e($id) ?>" style="--tono:<?= $tono ?>"<?= $area_inicial !== '0' && $area_inicial !== (string) $id ? ' hidden' : '' ?>>
      <div class="mc-fila__area">
        <span class="mc-fila__icono"><?= icono(icono_area($a['nombre'])) ?></span>
        <div class="mc-fila__nombre"><h2><?= e($a['nombre']) ?></h2><span><?= e($a['piso'] ?: '—') ?></span></div>
        <div class="mc-fila__total"><b><?= $n ?></b><span><?= !empty($a['sin_cama']) ? 'Paciente' . ($n === 1 ? '' : 's') : 'Cama' . ($n === 1 ? '' : 's') ?></span></div>
        <?php if (empty($a['sin_cama'])): ?>
          <div class="mc-fila__barra" title="<?= $a['ocupadas'] ?> de <?= $n ?> ocupadas"><i style="width:<?= $n ? round($a['ocupadas'] * 100 / $n) : 0 ?>%"></i></div>
          <small class="mc-fila__libres"><?= $n - $a['ocupadas'] ?> libre<?= $n - $a['ocupadas'] === 1 ? '' : 's' ?> · <?= $a['ocupadas'] ?> ocupada<?= $a['ocupadas'] === 1 ? '' : 's' ?></small>
        <?php endif; ?>
      </div>
      <div class="mc-fila__camas">
        <?php foreach ($a['camas'] as $c): mapa_cama_mosaico($c, $a, $op, $borradores, $avisos, $puede_cambiar); endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
  </div>
  <p class="mc-vacio" hidden data-camas-vacio>No hay camas con ese filtro.</p>

  <dialog class="ventana mc-detalle" id="mc-detalle"><div class="ventana__cuerpo" data-detalle-cuerpo></div></dialog>
</div>
<?php
    return view('camas.mapa', ['titulo_pagina' => strip_tags($op['titulo_texto'] ?? 'Mapa de camas'), 'activo' => $op['menu'], 'contenido' => ob_get_clean()]);
}

/** Un mosaico de cama y su detalle (en <template>). */
function mapa_cama_mosaico(array $c, array $a, array $op, array $borradores, array $avisos, bool $puede_cambiar): void
{
    $g = mapa_grupo($c['estado']);
    $privado = empty($GLOBALS['mapa_ver_pacientes']);
    if ($privado) { $c['paciente'] = $c['expediente'] = $c['medico'] = $c['alergias'] = ''; $borradores = $avisos = []; }
    $aid = (int) $c['atencion_id'];
    $pend = $borradores[$aid] ?? 0;
    $sin_cama = !empty($a['sin_cama']);
    $partes = preg_split('/\s+/', trim((string) $c['paciente']));
    $corto = $c['paciente'] ? mb_substr($partes[0], 0, 1) . '. ' . ($partes[1] ?? '') : '';
    $tid = 'cama-' . $c['cama_id'];
    ?>
    <button type="button" class="mc-cama mc-cama--<?= $g ?><?= $c['estado'] === 'lista' ? ' mc-cama--lista' : '' ?><?= $sin_cama ? ' mc-cama--sin' : '' ?>" data-cama="<?= e($c['cama_id']) ?>" data-estado="<?= $g ?>"
            data-texto="<?= e(mb_strtolower($c['numero'] . ' ' . $c['paciente'] . ' ' . $c['expediente'] . ' ' . $c['medico'])) ?>"
            aria-label="<?= $sin_cama ? '' : 'Cama ' ?><?= e($c['numero']) ?>: <?= e($c['paciente'] ?: MAPA_ESTADOS[$g][0]) ?>">
      <?php if ($c['alergias']): ?><span class="mc-cama__alergia" title="Alergias: <?= e($c['alergias']) ?>">!</span><?php endif; ?>
      <?php if ($pend): ?><span class="mc-cama__pend" title="<?= $pend ?> nota(s) en borrador"><?= $pend ?></span><?php endif; ?>
      <?php if (isset($avisos[$aid])): ?><span class="mc-cama__alta" title="Aviso de alta">Alta</span><?php endif; ?>
      <?php $ub = $GLOBALS['mapa_ubicaciones'][$aid] ?? null; if ($ub): ?><span class="mc-cama__qx" title="<?= $ub === 'quirofano' ? 'En quirófano' : 'En recuperación' ?>"><?= $ub === 'quirofano' ? 'Qx' : 'Rec' ?></span><?php endif; ?>
      <?= $sin_cama ? '<span class="mc-cama__persona">' . icono('usuario') . '</span>' : dibujo_cama() ?>
      <span class="mc-cama__pie"><span class="mc-cama__punto"></span><b><?= e($sin_cama ? $corto : $c['numero']) ?></b></span>
      <small class="mc-cama__info"><?= $sin_cama ? e($c['numero']) . ' · Día ' . (int) $c['dia_estancia'] : ($c['paciente'] ? e($corto) . ' · Día ' . (int) $c['dia_estancia'] : ($c['estado'] === 'lista' ? 'Lista' : e(MAPA_ESTADOS[$g][0]))) ?></small>
    </button>

    <template id="<?= e($tid) ?>">
      <div class="mc-detalle__cabeza mc-detalle__cabeza--<?= $g ?>">
        <?= dibujo_cama() ?>
        <div><span class="mc-detalle__area"><?= e($a['nombre']) ?><?= $a['piso'] && !$sin_cama ? ' · ' . e($a['piso']) : '' ?><?= !empty($c['seccion']) ? ' · Sección ' . e($c['seccion']) : '' ?></span>
          <h2><?= $sin_cama ? e($c['numero']) : 'Cama ' . e($c['numero']) ?></h2>
          <span class="mc-detalle__estado"><span class="mc-cama__punto"></span><?= e($sin_cama ? 'Sin cama asignada' : ($c['estado'] === 'lista' ? 'Lista para ingreso' : MAPA_ESTADOS[$g][0])) ?></span></div>
        <button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button>
      </div>
      <?php if ($c['estado'] === 'ocupada' && $privado): ?>
        <p class="mc-detalle__nota">Cama ocupada. Los datos del paciente solo los ve el personal clínico.</p>
      <?php elseif ($c['estado'] === 'ocupada'): ?>
        <div class="mc-detalle__paciente">
          <span class="mc-detalle__avatar"><?= e(mb_strtoupper(mb_substr($partes[0], 0, 1) . mb_substr($partes[1] ?? '', 0, 1))) ?></span>
          <div><b><?= e($c['paciente']) ?></b><span>Exp. <?= e($c['expediente']) ?> · Atención #<?= $aid ?></span></div>
        </div>
        <dl class="mc-detalle__datos">
          <div><dt>Edad</dt><dd><?= (int) $c['edad'] ?> años<?= $c['sexo'] ? ' · ' . e($c['sexo']) : '' ?></dd></div>
          <div><dt>Día de estancia</dt><dd><?= (int) $c['dia_estancia'] ?></dd></div>
          <div class="ancho"><dt>Médico tratante</dt><dd><?= e($c['medico'] ?: '—') ?></dd></div>
          <?php if ($c['alergias']): ?><div class="ancho mc-detalle__alergia"><dt>Alergias</dt><dd><?= e($c['alergias']) ?></dd></div><?php endif; ?>
          <?php if ($pend): ?><div class="ancho"><dt>Pendientes</dt><dd><?= $pend ?> nota<?= $pend > 1 ? 's' : '' ?> en borrador</dd></div><?php endif; ?>
          <?php if (isset($avisos[$aid])): ?><div class="ancho"><dt>Aviso de alta</dt><dd>El médico ya dio aviso de alta</dd></div><?php endif; ?>
          <?php if ($ub): ?><div class="ancho"><dt>Ubicación</dt><dd><?= $ub === 'quirofano' ? 'En quirófano' : 'En recuperación' ?> (su cama se conserva)</dd></div><?php endif; ?>
        </dl>
        <div class="mc-detalle__acciones">
          <?php $abrir = ($op['abrir'])($c); if ($abrir): [$url, $txt, $ico] = $abrir; ?>
          <a class="btn btn--primario" href="<?= e($url) ?>"><?= icono($ico) ?><?= e($txt) ?></a>
          <?php endif; ?>
          <?= isset($op['acciones']) ? ($op['acciones'])($c) : '' ?>
        </div>
      <?php else: ?>
        <p class="mc-detalle__nota"><?= e($c['estado'] === 'lista' ? 'Limpia y preparada para el siguiente ingreso.' : MAPA_ESTADOS[$g][1] . '.') ?></p>
        <?php if ($puede_cambiar): ?>
          <form method="post" class="mc-detalle__form">
            <?= csrf_campo() ?><input type="hidden" name="cama_id" value="<?= (int) $c['cama_id'] ?>"><input type="hidden" name="area" value="" data-area-actual>
            <span class="campo__etiqueta">Cambiar estado</span>
            <div class="mc-detalle__opciones">
              <?php foreach (MAPA_ESTADOS_CAMBIO as $k => $t): ?>
                <button class="mc-opcion mc-opcion--<?= mapa_grupo($k) ?><?= $c['estado'] === $k ? ' activo' : '' ?>" name="estado" value="<?= $k ?>"<?= $c['estado'] === $k ? ' aria-current="true"' : '' ?>><span class="mc-cama__punto"></span><?= e($t) ?></button>
              <?php endforeach; ?>
            </div>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </template>
    <?php
}
