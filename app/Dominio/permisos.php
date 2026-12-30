<?php
// =====================================================================
//  PERMISOS: funciones con los nombres del MDN original, sobre la matriz
//  (App\Support\MatrizPermisos) y la tabla única "permisos":
//    rol_id + usuario_id NULL  → permiso del rol
//    usuario_id                → ajuste de una persona (efecto dar / quitar)
// =====================================================================

use App\Support\MatrizPermisos;

function matriz_permisos(): array { return MatrizPermisos::matriz(); }
function fila_permisos(array $f): array { return MatrizPermisos::fila($f); }
function claves_modulo(array $mod): array { return MatrizPermisos::clavesModulo($mod); }
function catalogo_permisos(): array { return MatrizPermisos::catalogo(); }
function claves_permisos(): array { return MatrizPermisos::claves(); }
function texto_permiso(string $clave): string { return MatrizPermisos::texto($clave); }
function vista_previa_rol(): array { return MatrizPermisos::vistaPreviaRol(); }
function puede_configurar(): bool { return \App\Support\Permisos::configurar(auth()->user()); }
function puede_nota(array $tipo, string $accion = 'crear'): bool { return puede('nota.' . ($tipo['clave'] ?? '') . '.' . $accion); }

/** Permisos efectivos de una persona (los de su rol, más los dados, menos los quitados). */
function permisos_de_usuario(int $usuario_id, int $rol_id): array
{
    $p = array_flip(array_column(filas('SELECT permiso FROM ' . SQL_PERMISOS . ' t WHERE usuario_id IS NULL AND rol_id = ?', [$rol_id]), 'permiso'));
    foreach (filas('SELECT permiso, efecto FROM ' . SQL_PERMISOS . ' t WHERE usuario_id = ?', [$usuario_id]) as $x) {
        if ($x['efecto'] === 'dar') $p[$x['permiso']] = true; else unset($p[$x['permiso']]);
    }
    return array_keys($p);
}

// Editor de permisos compacto (lo usan Roles y Permisos por persona).
// Pestañas por módulo y, en cada una, una tabla: opción · Ver · Capturar · Firmar.
//
//   modo 'rol'     → casillas: el permiso lo tiene el rol o no.
//   modo 'persona' → cada celda: Como su rol / Dar / Quitar (clic para cambiar).

/**
 * @param array $op [
 *   'modo'      => 'rol'|'persona',
 *   'tiene'     => permisos del rol,
 *   'ajustes'   => [clave => 'dar'|'quitar'] (solo persona),
 *   'bloqueado' => bool,
 * ]
 */
function permisos_editor(array $op): void
{
    $modo = $op['modo'];
    $tiene = array_flip($op['tiene']);
    $aj = $op['ajustes'] ?? [];
    $bloq = !empty($op['bloqueado']);
    $mods = matriz_permisos();
    $efectivo = fn(string $k) => ($aj[$k] ?? '') === 'dar' || (isset($tiene[$k]) && ($aj[$k] ?? '') !== 'quitar');
    ?>
<div class="pe" data-pe data-modo="<?= e($modo) ?>"<?= $bloq ? ' data-bloqueado' : '' ?>>
  <nav class="pe-nav" aria-label="Módulos">
    <?php foreach ($mods as $clave => [$titulo, $icono]): $ks = claves_modulo($mods[$clave]); $n = count(array_filter($ks, $efectivo)); ?>
      <button type="button" class="pe-nav__btn" data-pe-tab="<?= e($clave) ?>">
        <?= icono($icono) ?><span><?= e($titulo) ?></span><small data-pe-cuenta><?= $n ?>/<?= count($ks) ?></small>
      </button>
    <?php endforeach; ?>
  </nav>

  <?php foreach ($mods as $clave => [$titulo, $icono, $desc, $cols, $filas]): ?>
    <section class="pe-panel tarjeta" data-pe-panel="<?= e($clave) ?>" hidden>
      <div class="pe-panel__cabeza">
        <div><h3><?= icono($icono) ?><?= e($titulo) ?></h3><p class="texto-tenue"><?= e($desc) ?></p></div>
        <?php if (!$bloq): ?>
          <div class="pe-rapido" role="group" aria-label="Marcar rápido">
            <button type="button" class="btn btn--chico btn--suave" data-pe-expandir>Abrir todo</button>
            <?php if ($modo === 'rol'): ?>
              <button type="button" class="btn btn--chico" data-pe-rapido="todo">Todo</button>
              <button type="button" class="btn btn--chico" data-pe-rapido="ver">Solo ver</button>
              <button type="button" class="btn btn--chico" data-pe-rapido="nada">Nada</button>
            <?php else: ?>
              <button type="button" class="btn btn--chico" data-pe-rapido="rol">Todo como su rol</button>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
      <table class="pe-tabla">
        <thead><tr><th scope="col">Opción</th><?php foreach ($cols as $c): ?><th scope="col"><?= e($c) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($filas as $f):
          if (isset($f['titulo'])): ?>
            </tbody><tbody class="pe-seccion pe-seccion--plegada"><tr class="pe-titulo"><th colspan="4"><button type="button" data-pe-plegar aria-expanded="false"><?= icono('flecha') ?><span><?= e($f['titulo']) ?></span><small data-pe-sec-cuenta></small></button></th></tr>
          <?php continue; endif;
          $celdas = fila_permisos($f); ?>
          <tr class="pe-fila<?= ($f['n'] ?? 0) ? ' pe-fila--sub' : '' ?>" data-pe-fila>
            <th scope="row"><b><?= e($f['t']) ?></b><?php if (!empty($f['d'])): ?><small title="<?= e($f['d']) ?>"><?= e($f['d']) ?></small><?php endif; ?></th>
            <?php foreach ($celdas as $col => $k):
              $i = array_search($col, ['v', 'c', 'f'], true); ?>
              <td data-col="<?= $col ?>">
                <?php if (!$k): ?><span class="pe-nada" aria-hidden="true">·</span>
                <?php elseif ($modo === 'rol'): ?>
                  <label class="pe-c<?= isset($tiene[$k]) ? ' si' : '' ?>" title="<?= e($f['t'] . ' · ' . $cols[$i]) ?>">
                    <input type="checkbox" name="permisos[]" value="<?= e($k) ?>" data-k="<?= e($k) ?>"<?= isset($tiene[$k]) ? ' checked' : '' ?><?= $bloq ? ' disabled' : '' ?>>
                    <span aria-hidden="true"></span><i class="sr-only"><?= e($f['t'] . ' · ' . $cols[$i]) ?></i>
                  </label>
                <?php else: $ef = $aj[$k] ?? ''; $r = isset($tiene[$k]); ?>
                  <button type="button" class="pe-c pe-c--persona<?= $efectivo($k) ? ' si' : '' ?><?= $ef ? ' ' . $ef : '' ?>" data-k="<?= e($k) ?>" data-rol="<?= $r ? '1' : '0' ?>"
                          title="<?= e($f['t'] . ' · ' . $cols[$i] . ' — su rol: ' . ($r ? 'sí' : 'no')) ?>"<?= $bloq ? ' disabled' : '' ?>><span aria-hidden="true"></span></button>
                  <input type="hidden" name="p[<?= e($k) ?>]" value="<?= e($ef) ?>" data-k-ef="<?= e($k) ?>">
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  <?php endforeach; ?>

  <p class="pe-leyenda texto-tenue">
    <?php if ($modo === 'rol'): ?>
      <span class="pe-c si"><span></span></span> lo tiene · <span class="pe-c"><span></span></span> no lo tiene · <span class="pe-c si pe-c--aviso"><span></span></span> captura pero no puede ver la opción
    <?php else: ?>
      Clic en una celda para cambiarla: <span class="pe-c si"><span></span></span> lo tiene por su rol · <span class="pe-c"><span></span></span> no lo tiene · <span class="pe-c si dar"><span></span></span> dado solo a esta persona · <span class="pe-c quitar"><span></span></span> quitado solo a esta persona
    <?php endif; ?>
  </p>
</div>
<?php
}

/** Vista previa en una franja: qué opciones del menú lateral verá. */
function permisos_vista_previa(array $efectivos, string $titulo, bool $todo = false): void
{
    $menu = vista_previa_rol()['Menú lateral']; ?>
<div class="pe-previa" aria-label="Vista previa">
  <span class="pe-previa__titulo"><?= icono('ojo') ?><?= e($titulo) ?>:</span>
  <?php foreach ($menu as $txt => $req): $ok = $todo || (bool) array_intersect($req, $efectivos); ?>
    <span class="pe-previa__item <?= $ok ? 'si' : 'no' ?>" data-requiere="<?= e(implode('|', $req)) ?>"><span class="vista-previa__marca" aria-hidden="true"><?= $ok ? '✓' : '–' ?></span><?= e($txt) ?></span>
  <?php endforeach; ?>
</div>
<?php
}
