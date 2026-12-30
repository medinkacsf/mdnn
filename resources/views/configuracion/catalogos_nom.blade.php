@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'configuracion'])

@section('contenido')
@php
echo config_encabezado('nom024');
@endphp
<?php if ($sin_script): ?><div class="alerta alerta--peligro">Ejecuta en Workbench, en orden: <b><?= e(implode(', ', array_map(fn($x) => 'database/' . $x, $sin_script))) ?></b> para cargar los catálogos oficiales.</div><?php endif; ?>

<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <div><h2>Catálogos fundamentales</h2><p class="texto-tenue">Apéndice Normativo A de la NOM-024-SSA3-2012 (SIRES / DGIS). El sistema guarda las claves oficiales; aquí solo se consultan.</p></div>
  </div>
  <nav class="cn-lista" aria-label="Catálogos">
    <?php foreach ($catalogos as $ck => $c): ?>
      <a class="cn-item<?= $ck === $k ? ' activo' : '' ?>" href="?c=<?= $ck ?>">
        <small><?= e($c[0]) ?></small><b><?= e($c[1]) ?></b>
        <span class="chip <?= $conteos[$ck] ? 'chip--ok' : 'chip--peligro' ?>"><?= $conteos[$ck] === null ? 'Falta cargar' : number_format($conteos[$ck]) . ' registros' ?></span>
      </a>
    <?php endforeach; ?>
    <?php foreach ($faltantes as $id => $t): ?>
      <span class="cn-item cn-item--falta" title="Aún no se carga: adjunta el archivo de SIRES para agregarlo"><small><?= e($id) ?></small><b><?= e($t) ?></b><span class="chip">Pendiente</span></span>
    <?php endforeach; ?>
  </nav>
</section>

<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <div><h2><?= e($nombre) ?></h2><p class="texto-tenue"><b><?= e($ident) ?></b> · Órgano rector: <?= e($rector) ?> · Se usa en: <?= e($uso) ?></p></div>
    <form method="get" class="en-linea"><input type="hidden" name="c" value="<?= e($k) ?>">
      <input class="entrada entrada--chica" type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por clave o texto" aria-label="Buscar en el catálogo">
      <button class="btn btn--chico btn--primario"><?= icono('buscar') ?>Buscar</button></form>
  </div>
  <?php if ($conteos[$k] === null): ?>
    <p class="vacio">Este catálogo aún no está en la base.</p>
  <?php else: ?>
    <div class="tabla-caja">
      <table class="tabla">
        <thead><tr><th scope="col">Clave</th><th scope="col">Descripción</th><?php foreach ($extras as $t): ?><th scope="col"><?= e($t) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($filas as $f): ?>
            <tr><td><code><?= e($f['k']) ?></code></td><td><?= e($f['t']) ?></td>
              <?php foreach (array_keys($extras) as $c): ?><td><small><?= e($fmt($c, $f[$c])) ?></small></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
          <?php if (!$filas): ?><tr><td colspan="<?= 2 + count($extras) ?>" class="vacio">Sin resultados.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="separado">
      <span class="texto-tenue"><?= number_format($total) ?> resultado<?= $total === 1 ? '' : 's' ?> · página <?= $pagina ?> de <?= $paginas ?></span>
      <div class="en-linea">
        <?php if ($pagina > 1): ?><a class="btn btn--chico" href="<?= e($enlace(['p' => $pagina - 1])) ?>">Anterior</a><?php endif; ?>
        <?php if ($pagina < $paginas): ?><a class="btn btn--chico" href="<?= e($enlace(['p' => $pagina + 1])) ?>">Siguiente</a><?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</section>
@endsection
