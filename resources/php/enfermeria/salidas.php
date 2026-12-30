<?php
// Enfermería › Salidas de medicamentos: lo que Farmacia Hospitalaria y Farmacia Quirófano entregaron al paciente.
$cargos = [];
foreach ([1, 2] as $k) foreach (cargos_farmacia_paciente($a, $k) as $c) { $c['farmacia'] = ALMACENES[$k]['nombre']; $c['presentacion'] = ''; $c['lotes'] = ''; $cargos[] = $c; }
usort($cargos, fn($x, $y) => strcmp($y['creado_en'], $x['creado_en']));
$por_dia = [];
foreach ($cargos as $c) $por_dia[date('Y-m-d', strtotime($c['creado_en']))][] = $c;

enfermeria_inicio($p, $s);
enf_cabeza('Salidas de medicamentos', 'Lo que Farmacia surtió a este paciente. Para regresar algo, Farmacia registra la devolución.',
    '<span class="chip chip--grande">' . count($cargos) . ' salida' . (count($cargos) === 1 ? '' : 's') . '</span>');
?>
<?php if (!$cargos): ?><section class="tarjeta md-vacio"><span class="md-vacio__icono"><?= icono('bandeja') ?></span><h3>Farmacia aún no surte nada a este paciente</h3></section><?php endif; ?>
<?php foreach ($por_dia as $dia => $lista): ?>
  <section class="tarjeta">
    <div class="tarjeta__cabeza"><h2><?= e(DIAS[(int) date('w', strtotime($dia))] . ' ' . date('d/m/Y', strtotime($dia))) ?></h2><span class="chip"><?= count($lista) ?></span></div>
    <div class="tabla-caja"><table class="tabla">
      <thead><tr><th scope="col">Hora</th><th scope="col">Medicamento / material</th><th scope="col" class="num">Cantidad</th><th scope="col">Farmacia</th></tr></thead>
      <tbody><?php foreach ($lista as $c): ?><tr><td class="nowrap"><?= e(date('H:i', strtotime($c['creado_en']))) ?></td><td><?= e($c['descripcion']) ?><?= $c['presentacion'] ? ' <small class="texto-tenue">' . e($c['presentacion']) . '</small>' : '' ?></td><td class="num"><b><?= e(cantidad_txt($c['cantidad'])) ?></b></td><td><?= e($c['farmacia']) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
  </section>
<?php endforeach; ?>
<?php enfermeria_fin();
