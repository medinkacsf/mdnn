@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => $embebido['menu'] ?? 'configuracion'])

@section('contenido')
<?php if ($embebido) ($embebido['encabezado'])(); else echo config_encabezado($s); ?>

<?php if ($s === 'personal') echo personal_vistas('usuarios'); ?>
@if ($d && $s === 'personal' && !empty($get['ver'])) @include('configuracion.ficha_personal') @endif

<?php if ($d): ?>
<section class="tarjeta pila">
  <div class="separado separado--envuelve">
    <div>
      <h2><?= e($d['titulo']) ?> <span class="chip"><?= $total ?></span></h2>
      <p class="descripcion"><?= e($d['descripcion']) ?></p>
    </div>
    <div class="en-linea">
      <?php if (!empty($d['exportar']) && puede('exportar')): ?>
        <a class="btn" href="<?= e($volver . '&exportar=1') ?>"><?= icono('descargar') ?>Exportar a Excel</a>
      <?php endif; ?>
      <button class="btn btn--primario" type="button" data-nuevo><?= icono('mas') ?><?= $d['genero'] === 'f' ? 'Nueva' : 'Nuevo' ?> <?= e($d['singular']) ?></button>
    </div>
  </div>

  <form class="herramientas" method="get">
    <input type="hidden" name="s" value="<?= e($s) ?>">
    <label class="buscador buscador--tabla"><?= icono('buscar') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar en <?= e(mb_strtolower($d['corto'])) ?>…" aria-label="Buscar"></label>
    <?php if (!empty($d['activo'])): ?>
      <select class="entrada entrada--chica" name="estado" aria-label="Filtrar por estado" onchange="this.form.submit()">
        <option value="">Todos</option>
        <option value="1"<?= $estado === '1' ? ' selected' : '' ?>>Solo activos</option>
        <option value="0"<?= $estado === '0' ? ' selected' : '' ?>>Solo inactivos</option>
      </select>
    <?php endif; ?>
    <button class="btn btn--suave btn--chico">Buscar</button>
    <?php foreach ($d['filtros'] ?? [] as [, $nombre, $todos, $sqlf]): ?>
      <select class="entrada entrada--chica" name="<?= e($nombre) ?>" aria-label="Filtrar" onchange="this.form.submit()">
        <option value=""><?= e($todos) ?></option>
        <?php foreach (filas($sqlf) as $o): ?><option value="<?= (int) $o['id'] ?>"<?= $filtros[$nombre] === (string) $o['id'] ? ' selected' : '' ?>><?= e($o['nombre']) ?></option><?php endforeach; ?>
      </select>
    <?php endforeach; ?>
    <?php if ($q !== '' || $estado !== '' || array_filter($filtros)): ?><a class="btn btn--chico" href="?s=<?= e($s) ?>">Limpiar</a><?php endif; ?>
  </form>

  <div class="tabla-caja">
    <table class="tabla">
      <thead><tr>
        <?php foreach ($d['columnas'] as $c): ?><th scope="col"<?= ($c[2] ?? '') === 'dinero' ? ' class="num"' : '' ?>><?= e($c[1]) ?></th><?php endforeach; ?>
        <?php if (!empty($d['activo'])): ?><th scope="col">Activo</th><?php endif; ?>
        <th scope="col" class="num">Acciones</th>
      </tr></thead>
      <tbody>
      <?php foreach ($filas as $f): $inactivo = !cat_es_activo($d, $f); ?>
        <tr<?= $inactivo ? ' class="fila--inactiva"' : '' ?>>
          <?php foreach ($d['columnas'] as $c): ?><td<?= ($c[2] ?? '') === 'dinero' ? ' class="num"' : '' ?>><?= cat_celda($c, $f) ?></td><?php endforeach; ?>
          <?php if (!empty($d['activo'])): ?>
            <td>
              <form method="post" class="en-linea">
                <?= csrf_campo() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="_id" value="<?= e((string) $f[$d['pk']]) ?>">
                <button class="interruptor<?= !$inactivo ? ' encendido' : '' ?>" role="switch" aria-checked="<?= !$inactivo ? 'true' : 'false' ?>" aria-label="<?= !$inactivo ? 'Desactivar' : 'Activar' ?>"><span></span></button>
              </form>
            </td>
          <?php endif; ?>
          <td class="num">
            <?php $motivo = isset($d['bloqueado']) ? $d['bloqueado']($f) : null; if ($motivo): ?>
              <span class="texto-tenue" title="<?= e($motivo) ?>"><?= e($motivo) ?></span>
            <?php else: ?>
              <span class="en-linea en-linea--derecha">
                <?php if (!empty($d['ver'])): ?><a class="btn btn--chico" href="<?= e($volver . '&ver=' . $f[$d['pk']]) ?>#ficha"><?= icono('ojo') ?>Ver</a><?php endif; ?>
                <button class="btn btn--chico btn--suave" type="button" data-editar="<?= cat_datos_edicion($d, $f) ?>"><?= icono('lapiz') ?>Editar</button>
              </span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$filas): ?><tr><td colspan="<?= count($d['columnas']) + 2 ?>" class="vacio">No hay registros<?= $q !== '' ? ' con “' . e($q) . '”' : '' ?>.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($paginas > 1): ?>
    <nav class="paginas" aria-label="Páginas">
      <?php $base = url($dir_pagina) . '?' . http_build_query(array_filter(['s' => $s, 'q' => $q, 'estado' => $estado] + $filtros)); ?>
      <?php if ($pagina > 1): ?><a class="btn btn--chico" href="<?= e($base . '&p=' . ($pagina - 1)) ?>">‹ Anterior</a><?php endif; ?>
      <span class="texto-tenue">Página <?= $pagina ?> de <?= $paginas ?> · <?= $total ?> registros</span>
      <?php if ($pagina < $paginas): ?><a class="btn btn--chico" href="<?= e($base . '&p=' . ($pagina + 1)) ?>">Siguiente ›</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</section>

<!-- Ventana para agregar / editar -->
<dialog class="ventana" id="ventana-registro" data-singular="<?= e($d['singular']) ?>" data-nuevo-txt="<?= $d['genero'] === 'f' ? 'Nueva' : 'Nuevo' ?>">
  <form method="post" enctype="multipart/form-data" class="ventana__cuerpo">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="guardar">
    <input type="hidden" name="_id" value="">
    <div class="separado">
      <h2 data-titulo></h2>
      <button class="btn-icono" type="button" data-cerrar aria-label="Cerrar">✕</button>
    </div>
    <div class="formulario">
      <?php foreach ($d['form'] as $c):
        [$campo, $etq, $tipo] = $c; $req = ($c[3] ?? false) === true; $id = 'f_' . $campo; ?>
        <div class="campo<?= !empty($c['completo']) || in_array($tipo, ['imagen'], true) ? ' campo--completo' : '' ?>"<?= !empty($c['solo_nuevo']) ? ' data-solo-nuevo' : '' ?>>
          <label class="campo__etiqueta" for="<?= $id ?>"><?= e($etq) ?><?= $req ? ' <span class="req">*</span>' : '' ?></label>
          <?php if ($tipo === 'select'): ?>
            <select class="entrada" id="<?= $id ?>" name="<?= $campo ?>"<?= $req ? ' required' : '' ?>>
              <?php if (!$req): ?><option value="">—</option><?php endif; ?>
              <?php foreach (cat_opciones($c) as $val => $txt): if ($val === '') continue; ?><option value="<?= e((string) $val) ?>"><?= e($txt) ?></option><?php endforeach; ?>
            </select>
          <?php elseif ($tipo === 'imagen'): ?>
            <label class="soltar"><?= icono('subir') ?><span><b>Elegir imagen</b> · PNG, JPG o WEBP, máximo 2 MB</span>
              <input type="file" id="<?= $id ?>" name="<?= $campo ?>" accept="image/png,image/jpeg,image/webp"></label>
            <span class="campo__ayuda" data-tiene="<?= $campo ?>" hidden>Ya tiene una imagen guardada. Sube otra solo si quieres reemplazarla.</span>
          <?php else: ?>
            <input class="entrada" id="<?= $id ?>" name="<?= $campo ?>"
              type="<?= ['password' => 'password', 'fecha' => 'date', 'correo' => 'email', 'dinero' => 'number'][$tipo] ?? 'text' ?>"
              <?= $tipo === 'dinero' ? 'step="0.01" min="0" inputmode="decimal"' : '' ?>
              <?= isset($c['max']) ? 'maxlength="' . (int) $c['max'] . '"' : '' ?>
              <?= $req ? 'required' : '' ?> <?= $tipo === 'password' ? 'autocomplete="new-password" data-password' : '' ?>>
          <?php endif; ?>
          <?php if (!empty($c['ayuda'])): ?><span class="campo__ayuda"><?= e($c['ayuda']) ?></span><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="en-linea en-linea--derecha">
      <button class="btn" type="button" data-cerrar>Cancelar</button>
      <button class="btn btn--primario">Guardar</button>
    </div>
  </form>
</dialog>

<?php else: /* ======================== IMÁGENES DEL SISTEMA (tabla img_sistema) ======================== */
  $nombres = ['logo_menu' => 'Logo del menú', 'pdf_izquierda' => 'Encabezado PDF · izquierda', 'pdf_centro' => 'Encabezado PDF · centro', 'pdf_derecha' => 'Encabezado PDF · derecha'];
  $tam = (array) (\Illuminate\Support\Facades\DB::selectOne('SELECT ' . implode(', ', array_map(fn ($i) => "LENGTH({$i[2]}) AS {$i[2]}", IMAGENES_SISTEMA)) . ' FROM img_sistema ORDER BY id_simg LIMIT 1') ?? []); ?>
<section class="tarjeta pila">
  <div>
    <h2>Imágenes del sistema</h2>
    <p class="descripcion">Logos y encabezados que aparecen en el menú, en el inicio de sesión y en los documentos PDF.</p>
  </div>
  <div class="imagenes">
    <?php foreach (IMAGENES_SISTEMA as $clave => [$descripcion, $original, $col]):
      $propia = ($tam[$col] ?? 0) > 100; $src = imagen_sistema($clave, $original); ?>
      <article class="imagen-sistema">
        <div class="imagen-sistema__vista"><img src="<?= e($src) ?>" alt="<?= e($nombres[$clave]) ?>"></div>
        <div class="pila pila--apretada">
          <h3><?= e($nombres[$clave]) ?></h3>
          <p class="texto-tenue"><?= e($descripcion) ?></p>
          <p class="texto-tenue"><?= $propia ? 'Imagen propia del hospital' : 'Usando la imagen original' ?></p>
        </div>
        <form method="post" enctype="multipart/form-data" class="pila pila--apretada">
          <?= csrf_campo() ?><input type="hidden" name="accion" value="imagen"><input type="hidden" name="clave" value="<?= e($clave) ?>">
          <label class="soltar soltar--chico"><?= icono('subir') ?><span>Elegir imagen</span><input type="file" name="archivo" accept="image/png,image/jpeg,image/webp" onchange="this.form.requestSubmit()"></label>
          <?php if ($propia): ?><button class="btn btn--chico" name="restaurar" value="1">Restaurar original</button><?php endif; ?>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php if (session('mdn_credenciales')): $cr = session('mdn_credenciales');
  $entrada = url('login'); ?>
<dialog class="ventana credenciales" id="v-credenciales" data-abrir-solo aria-labelledby="v-cred-t">
  <div class="ventana__cuerpo">
    <div class="credenciales__cabeza"><span class="icono-grande"><?= icono('llave') ?></span>
      <div><h2 id="v-cred-t"><?= $cr['nuevo'] ? 'Usuario creado' : 'Contraseña restablecida' ?></h2><p class="texto-tenue"><?= e($cr['nombre']) ?></p></div></div>
    <div class="credenciales__datos" id="cred-texto">
      <div><small>Dirección</small><b><?= e($entrada) ?></b></div>
      <div><small>Usuario</small><b class="credenciales__valor"><?= e($cr['usuario']) ?></b></div>
      <div><small>Contraseña temporal</small><b class="credenciales__valor"><?= e($cr['password']) ?></b></div>
    </div>
    <div class="alerta alerta--aviso">Entrégalos a la persona. Es la única vez que se muestra la contraseña. Al entrar, el sistema le abrirá <b>Mi perfil</b> para que ponga su propia contraseña.</div>
    <div class="en-linea en-linea--derecha">
      <button type="button" class="btn" data-copiar="<?= e("Médica Dulce Nombre\nDirección: " . $entrada . "\nUsuario: " . $cr['usuario'] . "\nContraseña temporal: " . $cr['password']) ?>"><?= icono('lista') ?>Copiar</button>
      <button type="button" class="btn" onclick="window.print()"><?= icono('imprimir') ?>Imprimir</button>
      <button type="button" class="btn btn--primario" data-cerrar>Listo</button>
    </div>
  </div>
</dialog>
<?php endif; ?>
@endsection
