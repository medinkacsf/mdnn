<?php
// Ficha de una persona (Configuración › Personal › Ver).
// Se incluye desde public/configuracion/index.php; usa $d (definición de Personal) y $volver.

$p = fila(
    "SELECT u.*, r.nombre AS rol_nombre, r.color AS rol_color, IF(r.es_sistema, 'admin', r.clave) AS rol_clave, e.espec AS especialidad
       FROM " . SQL_USUARIOS . " u JOIN " . SQL_ROLES . " r ON r.id = u.rol_id LEFT JOIN cat_espec e ON e.id_espec = u.especialidad_id
      WHERE u.id = ?",
    [(int) $get['ver']]
);
if ($p):
auditar('personal.ver', 'reg_usuarios', (int) $p['id'], ['registro' => $p['usuario']]);

$permisos_rol = $p['rol_clave'] === 'admin' ? claves_permisos() : permisos_de_usuario((int) $p['id'], (int) $p['rol_id']);
$excepciones = $p['rol_clave'] === 'admin' ? [] : filas('SELECT permiso, efecto FROM ' . SQL_PERMISOS . ' t WHERE usuario_id = ?', [$p['id']]);
$actividad = filas('SELECT accion, tabla, ip, dispositivo, creado_en FROM ' . SQL_AUDITORIA . ' t WHERE usuario_id = ? ORDER BY id DESC LIMIT 8', [$p['id']]);
$nombre = trim(($p['titulo'] ? $p['titulo'] . ' ' : '') . $p['nombre'] . ' ' . $p['apellidos']);
$cerrar = preg_replace('/&ver=\d+/', '', $volver);
?>
<section class="tarjeta ficha" id="ficha">
  <div class="ficha__cabeza">
    <?php if ($p['foto']): ?><img class="ficha__foto" src="<?= e(url('usuarios/' . (int) $p['id'] . '/foto')) ?>" alt="">
    <?php else: ?><span class="ficha__foto ficha__foto--iniciales"><?= e(iniciales($p['nombre'], $p['apellidos'])) ?></span><?php endif; ?>
    <div class="ficha__titulo">
      <h2><?= e($nombre) ?></h2>
      <div class="en-linea">
        <span class="chip chip--rol" style="--rol:<?= e($p['rol_color']) ?>"><?= e($p['rol_nombre']) ?></span>
        <span class="chip <?= $p['activo'] ? 'chip--ok' : 'chip--peligro' ?>"><?= $p['activo'] ? 'Activo' : 'Inactivo' ?></span>
        <?php if ($p['debe_cambiar_password']): ?><span class="chip chip--aviso">Clave temporal</span><?php endif; ?>
        <?php if (puede('config.personal') && (int) $p['id'] !== (int) usuario_actual()['id'] && ($p['rol_clave'] !== 'admin' || usuario_actual()['rol'] === 'admin')): ?>
          <form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="accion" value="restablecer_clave"><input type="hidden" name="_id" value="<?= (int) $p['id'] ?>">
            <button class="btn btn--chico btn--suave" onclick="return confirm('Se generará una contraseña temporal nueva y la actual dejará de servir. ¿Continuar?')"><?= icono('llave') ?>Restablecer contraseña</button></form>
        <?php endif; ?>
        <span class="texto-tenue">Usuario: <b><?= e($p['usuario']) ?></b> · Último acceso: <?= $p['ultimo_acceso_en'] ? e(fecha_hora($p['ultimo_acceso_en'])) : 'nunca' ?></span>
      </div>
    </div>
    <div class="en-linea">
      <?php if (puede('auditoria')): ?><a class="btn btn--chico" href="<?= e(url('configuracion/auditoria?usuario=' . (int) $p['id'])) ?>"><?= icono('huella') ?>Toda su actividad</a><?php endif; ?>
      <a class="btn btn--chico" href="<?= e($cerrar) ?>">Cerrar</a>
    </div>
  </div>

  <div class="ficha__cuerpo">
    <div class="pila">
      <h3>Datos</h3>
      <dl class="datos">
        <dt>CURP</dt><dd><?= e($p['curp'] ?: '—') ?></dd>
        <dt>Nacimiento</dt><dd><?= $p['fecha_nacimiento'] ? e(fecha_corta($p['fecha_nacimiento'])) . ' (' . e(edad($p['fecha_nacimiento'])) . ' años)' : '—' ?></dd>
        <dt>Cédula profesional</dt><dd><?= e($p['cedula'] ?: '—') ?></dd>
        <dt>Especialidad</dt><dd><?= e($p['especialidad'] ?: '—') ?></dd>
        <dt>Función</dt><dd><?= e($p['funcion'] ?: '—') ?></dd>
        <dt>Teléfono</dt><dd><?= e($p['telefono'] ?: '—') ?></dd>
        <dt>Correo</dt><dd><?= e($p['correo'] ?: '—') ?></dd>
        <dt>Tipo de sangre</dt><dd><?= e(valor('SELECT tip_sangre FROM reg_usuarios WHERE id_usua = ?', [$p['id']]) ?: '—') ?></dd>
      </dl>
      <h3>Firma digitalizada</h3>
      <div class="ficha__firma"><?php if ($p['firma']): ?><img src="<?= e(url('usuarios/' . (int) $p['id'] . '/firma')) ?>" alt="Firma de <?= e($nombre) ?>"><?php else: ?><span class="texto-tenue">Sin firma cargada</span><?php endif; ?></div>
    </div>

    <div class="pila">
      <h3>Lo que puede hacer (rol <?= e($p['rol_nombre']) ?><?= $excepciones ? ' con ' . count($excepciones) . ' ajuste' . (count($excepciones) > 1 ? 's' : '') . ' personal' . (count($excepciones) > 1 ? 'es' : '') : '' ?>)</h3>
      <?php if ($excepciones): ?>
        <div class="en-linea"><?php foreach ($excepciones as $x): ?><span class="chip <?= $x['efecto'] === 'dar' ? 'chip--ok' : 'chip--peligro' ?>"><?= $x['efecto'] === 'dar' ? '+ ' : '− ' ?><?= e(texto_permiso($x['permiso'])) ?></span><?php endforeach; ?></div>
      <?php endif; ?>
      <div class="permisos-resumen">
        <?php foreach (catalogo_permisos() as $grupo => $g):
          $tiene = array_intersect_key($g['permisos'], array_flip($permisos_rol)); if (!$tiene) continue; ?>
          <div><b><?= e($grupo) ?></b><div class="en-linea"><?php foreach ($tiene as [$txt]): ?><span class="chip"><?= e($txt) ?></span><?php endforeach; ?></div></div>
        <?php endforeach; ?>
        <?php if (!$permisos_rol): ?><span class="texto-tenue">Este rol no tiene permisos.</span><?php endif; ?>
      </div>
      <?php if (puede('config.roles')): ?><div class="en-linea">
        <a class="btn btn--chico btn--suave" href="<?= e(url('configuracion/roles?rol=' . (int) $p['rol_id'])) ?>"><?= icono('llave') ?>Cambiar permisos del rol</a>
        <?php if ($p['rol_clave'] !== 'admin'): ?><a class="btn btn--chico btn--suave" href="<?= e(url('configuracion/permisos_persona?u=' . (int) $p['id'])) ?>"><?= icono('usuario') ?>Permisos solo de esta persona</a><?php endif; ?>
      </div><?php endif; ?>

      <h3>Actividad reciente</h3>
      <div class="lista">
        <?php foreach ($actividad as $a): $disp = describir_dispositivo($a['dispositivo']); ?>
          <div class="lista__fila">
            <span class="lista__icono"><?= icono($disp['tipo']) ?></span>
            <span class="lista__texto"><span class="lista__titulo"><?= e(accion_texto($a['accion'])) ?></span>
              <span class="lista__detalle"><?= e(fecha_hora($a['creado_en'])) ?> · <?= e(ip_legible($a['ip'])) ?> · <?= e($disp['texto']) ?></span></span>
          </div>
        <?php endforeach; ?>
        <?php if (!$actividad): ?><p class="texto-tenue">Sin actividad registrada.</p><?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php else: ?><div class="alerta alerta--aviso">La persona ya no existe.</div><?php endif; ?>
