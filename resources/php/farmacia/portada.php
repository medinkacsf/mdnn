<?php
// Farmacia › Centro de farmacias (portada, como el sistema PHP): foto del hospital, título y las 3 farmacias lado a lado.
// Debajo de cada una, lo que tiene pendiente.
$pend = farmacia_pendientes();
$pendientes = [];
foreach (ALMACENES as $k => $x) {
    $i = farmacia_indicadores($k);
    $p = [];
    if ($k === 3) {
        if ($n = $pend['por_surtir'])   $p[] = [$n . ($n === 1 ? ' pedido' : ' pedidos') . ' por surtir', true];
        if ($n = $pend['devoluciones']) $p[] = [$n . ($n === 1 ? ' devolución' : ' devoluciones') . ' por confirmar', false];
    } else {
        if ($n = $pend['en_camino'][$k]) $p[] = [$n . ' en camino', false];
        if ($k === 1 && $pend['vales']) $p[] = [$pend['vales'] . ($pend['vales'] === 1 ? ' vale' : ' vales') . ' por surtir', true];
    }
    if ($k !== 3 && $i['bajo_minimo']) $p[] = [$i['bajo_minimo'] . ' bajo mínimo', false];
    if ($i['caducados']) $p[] = [$i['caducados'] . ' caducado' . ($i['caducados'] === 1 ? '' : 's'), true];
    elseif ($i['por_caducar']) $p[] = [$i['por_caducar'] . ' por caducar', false];
    $pendientes[$k] = $p;
}

/** Ilustración de cada farmacia: arco, ícono y onda (se pinta con el color de la farmacia). */
$ilustracion = function (string $k): string {
    $icono = match ($k) {
        'central' => '<path class="relleno" d="M44 52h52v34H44z"/>
            <path d="M40 40l6-14h48l6 14"/><path d="M40 40c0 5 4 8 8.6 8S57 45 57 40c0 5 4 8 8.6 8S74 45 74 40c0 5 4 8 8.6 8S91 45 91 40c0 5 4 8 8.6 8"/>
            <path d="M44 50v36h52V50"/><path d="M62 86V66h16v20"/><path d="M50 58h8v8h-8zM82 58h8v8h-8z"/><path d="M53 26l-3 14M70 26v14M87 26l3 14"/>',
        'hospitalaria' => '<path class="relleno" d="M50 40h40v46H50z"/>
            <circle cx="70" cy="24" r="11"/><path d="M70 18v12M64 24h12"/><path d="M50 86V40h40v46"/><path d="M38 86V56h12M102 86V56H90"/>
            <path d="M58 48h6v6h-6zM76 48h6v6h-6zM58 62h6v6h-6zM76 62h6v6h-6z"/><path d="M64 86V76h12v10"/><path d="M42 64h4M42 72h4M94 64h4M94 72h4"/><path d="M32 86h76"/>',
        default => '<path d="M52 86h22"/><path d="M63 86V62"/><path d="M63 62l14-18"/><path d="M77 44l10-6"/>
            <path class="relleno" d="M72 34c4-12 22-18 32-10s6 24-6 30c-10 5-24-2-26-20z"/>
            <path d="M72 34c4-12 22-18 32-10s6 24-6 30c-10 5-24-2-26-20z"/><circle cx="88" cy="36" r="3"/><circle cx="96" cy="31" r="2.5"/><circle cx="94" cy="42" r="2.5"/><circle cx="82" cy="44" r="2"/>',
    };
    return '<svg class="farmacia-puerta__dibujo" viewBox="0 0 140 120" aria-hidden="true">
        <path class="arco" d="M8 106a62 62 0 0 1 124 0"/>
        <g class="icono" transform="translate(19.6 36) scale(.72)">' . $icono . '</g>
        <path class="onda" d="M0 114c30-13 52-15 70-9s46 6 70-7"/>
      </svg>';
};
$visibles = farmacia_almacenes();
// Orden de la portada: Central, Hospitalaria, Quirófano
$orden = [3, 1, 2];

layout_inicio('Farmacia', 'farmacia', null, true);
?>
<section class="centro-farmacias">
  <img class="centro-farmacias__foto" src="<?= e(imagen_sistema('fondo_login', 'assets/img/hospital-portada.jpg')) ?>" alt="" aria-hidden="true">
  <svg class="centro-farmacias__olas" viewBox="0 0 1440 200" preserveAspectRatio="none" aria-hidden="true">
    <path style="fill:<?= ALMACENES[3]['color'] ?>" d="M0 150 C 120 120 240 150 360 200 H0 Z"/>
    <path class="suave" d="M0 160 C 400 90 900 210 1440 120 V200 H0 Z"/>
    <path style="fill:<?= ALMACENES[1]['color'] ?>" d="M980 200 C 1150 150 1300 150 1440 100 V200 Z"/>
    <path style="fill:<?= ALMACENES[2]['color'] ?>;opacity:.85" d="M1180 200 C 1290 175 1380 150 1440 140 V200 Z"/>
  </svg>

  <div class="bienvenida__arriba">
    <button class="btn-icono barra__menu-btn" data-abrir-menu aria-label="Abrir menú"><?= icono('menu') ?></button>
    <?= pastilla_usuario() ?>
  </div>

  <div class="centro-farmacias__texto">
    <p class="centro-farmacias__hola">Bienvenido al</p>
    <h1 class="centro-farmacias__titulo">Centro de<br>Farmacias</h1>
    <span class="centro-farmacias__linea" aria-hidden="true"></span>
    <p class="centro-farmacias__frase">Gestiona y controla el inventario de tus 3 farmacias en un solo lugar. La Central surte a Hospitalaria y a Quirófano.</p>
  </div>

  <nav class="centro-farmacias__puertas" aria-label="Farmacias">
    <?php foreach ($orden as $k): $x = ALMACENES[$k]; $entra = isset($visibles[$k]); ?>
      <<?= $entra ? 'a href="' . e(url('farmacia?f=' . $x['clave'])) . '"' : 'div' ?> class="farmacia-puerta<?= $entra ? '' : ' farmacia-puerta--sin-acceso' ?>" style="--farmacia:<?= e($x['color']) ?>">
        <?= $ilustracion($x['clave']) ?>
        <span class="farmacia-puerta__nombre"><?= str_replace(' ', '<br>', e($x['nombre'])) ?></span>
        <span class="farmacia-puerta__ir" aria-hidden="true"><?= $entra ? icono('flecha') : icono('candado') ?></span>
        <span class="farmacia-puerta__pendientes">
          <?php if ($entra): foreach ($pendientes[$k] as [$t, $urg]): ?><span class="<?= $urg ? 'urgente' : '' ?>"><?= e($t) ?></span><?php endforeach; endif; ?>
          <?php if ($entra && !$pendientes[$k]): ?><span class="al-dia">Todo al día</span><?php endif; ?>
          <?php if (!$entra): ?><span>Sin acceso</span><?php endif; ?>
        </span>
      </<?= $entra ? 'a' : 'div' ?>>
    <?php endforeach; ?>
  </nav>
</section>
<?php layout_fin();
