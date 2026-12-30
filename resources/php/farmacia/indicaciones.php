<?php
// Farmacia Hospitalaria › Indicaciones médicas: la última hoja de indicaciones (dat_ordenes_med) de cada paciente internado.
$q = trim($_GET['q'] ?? '');
$lista = [];
foreach (farmacia_pacientes_activos() as $p) {
    if ($q !== '' && !str_contains(mb_strtoupper($p['paciente'] . ' ' . $p['expediente'] . ' ' . $p['cama']), mb_strtoupper($q))) continue;
    $hoja = ordenes_de((int) $p['id'], 1)[0] ?? null;
    $meds = orden_medicamentos($hoja);
    if (!$meds) continue;
    $p['hoja'] = $hoja;
    $p['meds'] = $meds;
    $p['pendientes'] = count(farmacia_pedidos((int) $p['id']));
    $lista[] = $p;
}
?>
<section class="tarjeta pila">
  <form class="en-linea" method="get"><input type="hidden" name="f" value="hospitalaria"><input type="hidden" name="v" value="indicaciones">
    <input class="entrada" type="search" name="q" value="<?= e($q) ?>" placeholder="Paciente, expediente o cama…" aria-label="Buscar"><button class="btn">Buscar</button></form>
  <?php if (!$lista) echo $vacio('Sin indicaciones de medicamentos', 'Aquí aparece la última hoja de indicaciones de cada paciente internado que tenga medicamentos.', 'estetoscopio'); ?>
  <div class="f-indicaciones">
  <?php foreach ($lista as $p): ?>
    <article class="f-indicacion">
      <div class="separado separado--envuelve">
        <div><b><?= e(mb_strtoupper($p['paciente'])) ?></b><br><small class="texto-tenue">Exp. <?= e($p['expediente']) ?> · Cama <?= e($p['cama'] ?: '—') ?> · <?= e($p['hoja']['autor']) ?> · <?= e(date('d/m H:i', strtotime($p['hoja']['momento']))) ?></small></div>
        <div class="en-linea"><?php if ($p['pendientes']): ?><a class="chip chip--aviso" href="<?= e($aqui(['v' => 'vales'])) ?>"><?= $p['pendientes'] ?> en vale</a><?php endif; ?>
          <a class="btn btn--chico btn--primario" href="<?= e($aqui(['v' => 'registrar', 'a' => $p['id']])) ?>"><?= icono('mas') ?>Surtir</a></div>
      </div>
      <?php if ($p['alergias']): ?><p class="texto-peligro negritas">Alergias: <?= e($p['alergias']) ?></p><?php endif; ?>
      <ul><?php foreach ($p['meds'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
    </article>
  <?php endforeach; ?>
  </div>
</section>
