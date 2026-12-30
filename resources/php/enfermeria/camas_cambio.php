<?php
// Enfermería › Gestión de camas › Cambio de habitación.
// La cama anterior queda "en limpieza"; el cambio queda en el historial de estancias y en Auditoría.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    requiere_permiso('camas.asignar');
    try {
        if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
        \DB::beginTransaction();
        asignar_cama($a, (int) ($_POST['cama_id'] ?? 0));
        \DB::commit();
        avisar('ok', 'Cambio de habitación registrado. La cama anterior quedó "en limpieza".');
    } catch (RuntimeException | PDOException $e) {
        if ((\DB::transactionLevel() > 0)) \DB::rollBack();
        avisar('peligro', $e instanceof PDOException ? mensaje_bd($e) : $e->getMessage());
    }
    ir($ruta());
}

$libres = filas("SELECT c.id, c.numero, c.estado, c.seccion, a.nombre AS area, a.piso FROM " . T_CAMAS . " c JOIN " . T_AREAS . " a ON a.id = c.area_id
                  WHERE c.activo = 1 AND c.estado IN ('libre','lista') ORDER BY a.orden, LENGTH(c.numero), c.numero");
$por_area = [];
foreach ($libres as $c) $por_area[$c['area'] . ($c['piso'] ? ' · ' . $c['piso'] : '')][] = $c;
// Historial de cambios: Auditoría (SIMA no guarda las estancias por cama)
$historial = filas("SELECT au.fecha AS desde, NULL AS hasta, JSON_UNQUOTE(JSON_EXTRACT(au.despues, '$.registro')) AS numero, '' AS area, TRIM(CONCAT(us.nombre, ' ', us.apellidos)) AS quien
                      FROM auditoria au LEFT JOIN " . SQL_USUARIOS . " us ON us.id = au.id_usua
                     WHERE au.accion = 'cama.cambiar' AND au.tabla = 'dat_ingreso' AND au.registro = ? ORDER BY au.id_aud DESC", [(string) $a]);
$puede = puede('camas.asignar') && $p['estado'] === 'activa';

enfermeria_inicio($p, $s, $n);
enf_cabeza('Cambio de habitación', 'Elige la cama libre a la que pasa el paciente. La anterior queda en limpieza.',
    '<span class="chip chip--grande">' . ($p['cama'] ? 'Cama actual ' . e($p['cama']) . ($p['area'] ? ' · ' . e($p['area']) : '') : 'Sin cama') . '</span>');
?>
<?php if (!$puede): ?><div class="alerta alerta--info"><?= $p['estado'] !== 'activa' ? 'La atención ya no está activa.' : 'Tu rol no puede cambiar de cama.' ?></div><?php endif; ?>
<?php if (!$libres): ?><section class="tarjeta md-vacio"><span class="md-vacio__icono"><?= icono('cama') ?></span><h3>No hay camas libres</h3><p class="texto-tenue">Cuando una cama quede libre o lista aparece aquí.</p></section><?php endif; ?>
<?php if ($puede && $libres): ?>
<form method="post" class="pila" onsubmit="return confirm('¿Pasar al paciente a la cama elegida?')">
  <?= csrf_campo() ?>
  <?php foreach ($por_area as $area => $lista): ?>
    <section class="tarjeta enf-camas">
      <h3><?= icono(icono_area($area)) ?><?= e($area) ?> <small class="texto-tenue"><?= count($lista) ?> libre<?= count($lista) === 1 ? '' : 's' ?></small></h3>
      <div class="enf-camas__lista">
        <?php foreach ($lista as $c): ?>
          <label class="enf-cama"><input type="radio" name="cama_id" value="<?= (int) $c['id'] ?>" required>
            <span><?= dibujo_cama() ?><b><?= e($c['numero']) ?></b><small><?= $c['estado'] === 'lista' ? 'Lista' : 'Libre' ?><?= $c['seccion'] ? ' · ' . e($c['seccion']) : '' ?></small></span></label>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
  <div><button class="btn btn--primario"><?= icono('cama') ?>Cambiar de habitación</button></div>
</form>
<?php endif; ?>

<?php if ($historial): ?>
<section class="tarjeta">
  <div class="tarjeta__cabeza"><h2>Historial de camas de esta atención</h2></div>
  <div class="tabla-caja"><table class="tabla"><thead><tr><th scope="col">Cama</th><th scope="col">Área</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Asignó</th></tr></thead><tbody>
    <?php foreach ($historial as $h): ?><tr><td><b><?= e($h['numero']) ?></b></td><td><?= e($h['area']) ?></td><td class="nowrap"><?= e(fecha_hora($h['desde'])) ?></td><td class="nowrap"><?= $h['hasta'] ? e(fecha_hora($h['hasta'])) : '<span class="chip chip--ok">Actual</span>' ?></td><td><?= e($h['quien'] ?: '—') ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php endif; ?>
<?php enfermeria_fin();
