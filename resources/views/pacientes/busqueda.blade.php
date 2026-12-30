@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => 'pacientes'])

@section('contenido')
<section class="tarjeta encabezado">
  <div class="encabezado__titulo"><span class="icono-grande"><?= icono('pacientes') ?></span>
    <div><h1>Pacientes</h1><div class="subtitulo"><?= $texto !== '' ? count($lista) . ' resultado(s) para “' . e($texto) . '”' : 'Busca por nombre, expediente, CURP o cama' ?></div></div>
  </div>
</section>

<section class="tarjeta">
  <div class="tabla-caja"><table class="tabla">
    <thead><tr><th scope="col">Expediente</th><th scope="col">Paciente</th><th scope="col">Edad</th><th scope="col">Cama</th><th scope="col">Estado</th><th scope="col"></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $p): ?>
      <tr>
        <td><?= e($p['expediente']) ?></td>
        <td class="negritas"><?= e($p['paciente']) ?></td>
        <td><?= e(edad($p['fecha_nacimiento'])) ?> · <?= e($p['sexo']) ?></td>
        <td><?= e($p['cama'] ?? '—') ?></td>
        <td><?php if ($p['estado'] === 'activa'): ?><span class="chip chip--ok">Internado</span><?php elseif ($p['estado']): ?><span class="chip"><?= e(ucfirst($p['estado'])) ?></span><?php else: ?><span class="chip">Sin atención</span><?php endif; ?></td>
        <td class="num"><?php if ($p['atencion_id'] && puede('expediente')): ?><a class="btn btn--suave btn--chico" href="<?= url('expediente') ?>?a=<?= (int) $p['atencion_id'] ?>">Expediente</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="6" class="vacio">No se encontraron pacientes.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
@endsection
