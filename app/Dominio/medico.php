<?php
// =====================================================================
//  MÉDICO
//  El médico elige al paciente en el mapa de camas y trabaja sobre su
//  atención (id de atención). Las notas siguen la NOM-004-SSA3-2012: los
//  campos de cada nota están en `tipos_nota` y la base exige los obligatorios
//  al firmar. Los títulos de las opciones son los del sistema anterior.
// =====================================================================

/**
 * Pestañas del paciente: clave => [título, ícono, subpestañas].
 * Subpestaña de nota: clave => [título, clave de tipos_nota]. Las especiales no tienen tipo (null).
 */
function medico_secciones(): array
{
    return [
        'paciente'     => ['Paciente', 'usuario', []],
        'consulta'     => ['Consulta externa', 'estetoscopio', []],
        'historia'     => ['Historia clínica', 'lista', []],
        'notas'        => ['Notas médicas', 'nota', [
            'ingreso'       => ['Nota de ingreso', 'nota_ingreso'],
            'evolucion'     => ['Nota de evolución', 'nota_evolucion'],
            'interconsulta' => ['Nota de interconsulta', 'nota_interconsulta'],
            'referencia'    => ['Nota referencia/traslado', 'nota_referencia'],
            'neonatologica' => ['Nota neonatológica', 'nota_neonatologica'],
            'partograma'    => ['Partograma', null],
            'egreso'        => ['Nota de egreso', 'nota_egreso'],
            'defuncion'     => ['Nota de defunción', 'nota_defuncion'],
            'resumen'       => ['Resumen clínico', 'resumen_clinico'],
        ]],
        'quirurgicas'  => ['Quirúrgicas', 'bisturi', [
            'programacion' => ['Programación quirúrgica', null],
            'descripcion'  => ['Descripción intervención quirúrgica', 'nota_postoperatoria'],
            'anestesica'   => ['Hoja anestésica', null],
        ]],
        'receta'       => ['Receta hospitalización', 'recibo', []],
        'signos'       => ['Visualizar signos vitales', 'signos', []],
        'indicaciones' => ['Indicaciones médicas', 'check', []],
        'estudios'     => ['Resultados de estudios', 'estudios', []],
        'alta'         => ['Aviso de alta', 'flecha', []],
        'imprimir'     => ['Imprimir documentos', 'imprimir', []],
    ];
}

/** Opciones de Médico que aún se adaptan a la base anterior. */
const MEDICO_PENDIENTES = ['quirurgicas', 'notas|partograma'];

function pendiente_html(string $que = 'Esta sección'): string
{
    return '<section class="tarjeta md-vacio"><span class="md-vacio__icono">' . icono('reloj') . '</span><h3>' . e($que) . ' se está adaptando a la base anterior</h3>'
         . '<p class="texto-tenue">Llega en la siguiente entrega (quirófano, partograma, laboratorio e imagen).</p></section>';
}

/** Partes de la Hoja anestésica (NOM-006-SSA3-2011). */
const HOJA_ANESTESICA = [
    'preanestesica' => ['Valoración preanestésica', 'nota_preanestesica'],
    'registro'      => ['Registro transanestésico', 'registro_anestesico'],
    'postanestesica'=> ['Nota postanestésica', 'nota_postanestesica'],
];

const TIPOS_SANGRE = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
const VIAS_ADMINISTRACION = ['Oral', 'Intravenosa', 'Intramuscular', 'Subcutánea', 'Sublingual', 'Inhalada', 'Tópica', 'Rectal', 'Oftálmica', 'Ótica', 'Nasal', 'Vaginal', 'Intradérmica', 'Epidural'];
const TIPOS_INDICACION = ['medicamento' => 'Medicamento', 'solucion' => 'Solución', 'dieta' => 'Dieta', 'cuidado' => 'Cuidados de enfermería', 'otro' => 'Otra'];
const TIPOS_ESTUDIO = ['laboratorio' => 'Laboratorio', 'imagen' => 'Imagen (gabinete)', 'patologia' => 'Patología', 'banco_sangre' => 'Banco de sangre'];

function medico_url(int $a, string $s = 'paciente', ?string $n = null, array $extra = []): string
{
    return url('medico/paciente') . '?' . http_build_query(['a' => $a, 's' => $s] + ($n ? ['n' => $n] : []) + $extra);
}

/** Datos del paciente para el encabezado del médico. */
function medico_contexto(int $a): ?array
{
    $p = fila(
        "SELECT at.id AS atencion_id, at.tipo, at.estado, at.ingreso_en, at.alta_en, at.motivo, at.medico_tratante_id,
                p.id AS paciente_id, p.expediente, p.nombre, p.primer_apellido, p.segundo_apellido, p.curp,
                CONCAT(p.nombre, ' ', p.primer_apellido, IFNULL(CONCAT(' ', p.segundo_apellido), '')) AS paciente,
                p.fecha_nacimiento, p.sexo, at.alergias, p.religion, p.tipo_sangre,
                c.numero AS cama, ar.nombre AS area, ar.piso,
                DATEDIFF(CURDATE(), DATE(at.ingreso_en)) + 1 AS dia_estancia,
                TRIM(CONCAT(IFNULL(CONCAT(m.titulo, ' '), ''), m.nombre, ' ', m.apellidos)) AS medico,
                at.aseguradora, at.ubicacion, at.ubicacion_desde, at.area_texto, at.especialidad
           FROM " . T_ATENCIONES . " at
           JOIN " . T_PACIENTES . " p ON p.id = at.paciente_id
           LEFT JOIN " . T_CAMAS . " c ON c.atencion_id = at.id
           LEFT JOIN " . T_AREAS . " ar ON ar.id = c.area_id
           LEFT JOIN " . SQL_USUARIOS . " m ON m.id = at.medico_tratante_id
          WHERE at.id = ?",
        [$a]
    );
    if (!$p) return null;
    if (!$p['cama']) $p['area'] = $p['area_texto'] ? mb_convert_case(mb_strtolower($p['area_texto']), MB_CASE_TITLE) : null;
    $p['diagnostico'] = valor("SELECT descripcion FROM " . T_DIAGNOSTICOS . " d WHERE d.atencion_id = ? ORDER BY d.tipo = 'principal' DESC, d.id LIMIT 1", [$a]) ?: $p['motivo'];
    $p['aviso_alta'] = aviso_alta($a);
    return $p;
}

/** Panel de opciones del médico, agrupado: [grupo => [[sección, subsección], ...]]. */
function medico_panel(): array
{
    return [
        ''                => [['paciente', null]],
        'Expediente'      => [['consulta', null], ['historia', null]],
        'Notas médicas'   => array_map(fn($k) => ['notas', $k], array_keys(medico_secciones()['notas'][2])),
        'Quirúrgicas'     => array_map(fn($k) => ['quirurgicas', $k], array_keys(medico_secciones()['quirurgicas'][2])),
        'Tratamiento'     => [['indicaciones', null], ['receta', null]],
        'Resultados'      => [['signos', null]],
        'Laboratorio e Imagen' => [['estudios', null]],
        'Egreso'          => [['alta', null], ['imprimir', null]],
    ];
}

/** Contadores para el panel: 'seccion|sub' => [número, ¿pendiente?]. */
function medico_contadores(int $a): array
{
    $u = usuario_actual();
    $por_tipo = [];
    foreach (filas("SELECT n.clave, SUM(n.estado = 'firmada') AS firmadas, SUM(n.estado = 'borrador' AND n.autor_id = ?) AS borradores
                      FROM " . T_NOTAS . " n WHERE n.atencion_id = ? GROUP BY n.clave", [$u['id'], $a]) as $r) {
        $por_tipo[$r['clave']] = [(int) $r['firmadas'], (int) $r['borradores']];
    }
    $c = [];
    $tipo = fn(string ...$claves) => [array_sum(array_map(fn($k) => $por_tipo[$k][0] ?? 0, $claves)), array_sum(array_map(fn($k) => $por_tipo[$k][1] ?? 0, $claves)) > 0];
    foreach (medico_secciones() as $s => [, , $subs]) foreach ($subs as $n => [, $clave]) if ($clave) $c["$s|$n"] = $tipo($clave);
    $c['consulta|'] = $tipo('nota_consulta');
    $c['historia|'] = $tipo('historia_clinica');
    $c['quirurgicas|anestesica'] = $tipo(...array_column(HOJA_ANESTESICA, 1));
    $c['quirurgicas|programacion'] = [0, false];   // Programación quirúrgica (hprog_quir): siguiente entrega
    $c['indicaciones|'] = [(int) valor('SELECT COUNT(*) FROM dat_ordenes_med WHERE id_atencion = ? AND fecha_ord = CURDATE()', [$a]), false];
    $c['receta|'] = [(int) valor('SELECT COUNT(*) FROM receta WHERE id_atencion = ?', [$a]), false];
    $c['signos|'] = [(int) valor('SELECT COUNT(*) FROM signos_vitales WHERE id_atencion = ?', [$a]), false];
    return $c;
}

/**
 * Página de un paciente con panel de opciones (lo usan Médico y Enfermería).
 * $cfg: menu, modulo, icono, inicio (url del mapa), url (fn(s, n): url), secciones, panel, contadores, s, n, titulo
 */
/** Permiso "Ver" de una opción del panel: medico.ver.<s>[.<n>] / enf.ver.<s>[.<n>]. La ficha del paciente no lleva. */
function panel_permiso_ver(string $prefijo, string $s, ?string $n): ?string
{
    return $s === 'paciente' ? null : $prefijo . '.ver.' . $s . ($n ? '.' . $n : '');
}

function panel_puede_ver(string $prefijo, string $s, ?string $n): bool
{
    $k = panel_permiso_ver($prefijo, $s, $n);
    return $k === null || puede($k);
}

/** Quita del panel las opciones que la persona no puede ver. */
function panel_filtrado(array $panel, string $prefijo): array
{
    $r = [];
    foreach ($panel as $grupo => $items) {
        $items = array_values(array_filter($items, fn($it) => panel_puede_ver($prefijo, $it[0], $it[1])));
        if ($items) $r[$grupo] = $items;
    }
    return $r;
}

/**
 * Decide qué sección/subsección abrir respetando los permisos "Ver".
 * Devuelve [s, n] o null si no puede ver lo que pidió.
 */
function panel_resolver(array $secs, string $prefijo, string $s, ?string $n_pedida): ?array
{
    if (!isset($secs[$s])) $s = 'paciente';
    $subs = $secs[$s][2];
    if (!$subs) return panel_puede_ver($prefijo, $s, null) ? [$s, null] : null;
    if ($n_pedida !== null && isset($subs[$n_pedida])) return panel_puede_ver($prefijo, $s, $n_pedida) ? [$s, $n_pedida] : null;
    foreach (array_keys($subs) as $n) if (panel_puede_ver($prefijo, $s, $n)) return [$s, $n];
    return null;
}

function panel_paciente_inicio(array $p, array $cfg): void
{
    $secs = $cfg['secciones'];
    if (!empty($cfg['prefijo'])) $cfg['panel'] = panel_filtrado($cfg['panel'], $cfg['prefijo']);
    $s = $cfg['s']; $n = $cfg['n'] ?? null;
    $url = $cfg['url'];
    $GLOBALS['menu_compacto'] = true;
    $actual = $n ? $secs[$s][2][$n][0] : $secs[$s][0];
    layout_inicio(($cfg['titulo'] ?: $actual) . ' · ' . $p['paciente'], $cfg['menu'], null, true);
    $a = (int) $p['atencion_id'];
    $ini = mb_strtoupper(mb_substr($p['nombre'], 0, 1) . mb_substr($p['primer_apellido'], 0, 1));
    $cont = $cfg['contadores'];
    $ubic = ['quirofano' => 'En quirófano', 'recuperacion' => 'En recuperación'][$p['ubicacion'] ?? ''] ?? null;
    ?>
<div class="md md--<?= e($cfg['menu']) ?>" data-registro="atenciones:<?= $a ?>">
  <div class="md-arriba">
    <button class="btn-icono barra__menu-btn" data-abrir-menu aria-label="Abrir menú"><?= icono('menu') ?></button>
    <nav class="md-migas" aria-label="Ruta"><a href="<?= e($cfg['inicio']) ?>"><?= icono($cfg['icono']) ?><?= e($cfg['modulo']) ?></a><span>›</span><a href="<?= e($url('paciente', null)) ?>" class="md-migas__paciente"><?= e($p['paciente']) ?></a><span>›</span><b><?= e($actual) ?></b></nav>
    <?= pastilla_usuario() ?>
  </div>

  <div class="md-cuerpo">
    <aside class="md-panel" aria-label="Paciente y opciones">
      <a class="md-panel__paciente" href="<?= e($url('paciente', null)) ?>" title="Ver datos del paciente">
        <span class="md-paciente__avatar md-paciente__avatar--<?= e(sexo_css($p['sexo'])) ?>"><?= e($ini) ?></span>
        <span class="md-panel__nombre"><b><?= e($p['paciente']) ?></b>
          <small><?= $p['fecha_nacimiento'] ? e(edad($p['fecha_nacimiento'])) . ' años · ' : '' ?><?= e(sexo_texto($p['sexo'])) ?></small></span>
      </a>
      <div class="md-panel__chips">
        <?php if ($p['cama']): ?><span class="md-chip md-chip--cama"><?= icono('cama') ?><b><?= e($p['cama']) ?></b></span><?php endif; ?>
        <span class="md-chip">Exp. <b><?= e($p['expediente']) ?></b></span>
        <span class="md-chip">Día <b><?= (int) $p['dia_estancia'] ?></b></span>
        <?php if ($ubic): ?><span class="md-chip md-chip--quirofano"><?= icono('bisturi') ?><?= e($ubic) ?></span><?php endif; ?>
        <?php if ($p['aviso_alta']): ?><span class="md-chip md-chip--alta"><?= icono('flecha') ?>Aviso de alta</span><?php endif; ?>
        <?php if ($p['estado'] !== 'activa'): ?><span class="md-chip md-chip--gris"><?= $p['estado'] === 'alta' ? 'Dado de alta' : e($p['estado']) ?></span><?php endif; ?>
      </div>
      <?php if ($p['alergias']): ?><div class="md-panel__alergia" title="Alergias"><?= icono('alerta') ?><span><?= e($p['alergias']) ?></span></div><?php endif; ?>

      <details class="md-panel__menu" open data-panel-menu>
        <summary><span>Opciones</span><b><?= e($actual) ?></b></summary>
        <nav class="md-opciones">
          <?php foreach ($cfg['panel'] as $grupo => $items):
            $con_subs = !empty($secs[$items[0][0]][2]) && $items[0][1] !== null;
            if ($con_subs):
              $gs = $items[0][0];
              $tot = array_sum(array_map(fn($it) => $cont[$it[0] . '|' . $it[1]][0] ?? 0, $items));
              $pend = array_filter($items, fn($it) => $cont[$it[0] . '|' . $it[1]][1] ?? false); ?>
              <details class="md-opciones__grupo"<?= $gs === $s ? ' open' : '' ?>>
                <summary><?= icono($secs[$gs][1]) ?><span><?= e($grupo) ?></span>
                  <?php if ($pend): ?><i class="md-pend" title="Pendiente"></i><?php endif; ?><?php if ($tot): ?><em><?= $tot ?></em><?php endif; ?></summary>
                <?php foreach ($items as [$is, $in]): $k = "$is|$in"; $act = $is === $s && $in === $n; ?>
                  <a class="md-opcion md-opcion--sub<?= $act ? ' activo' : '' ?>" href="<?= e($url($is, $in)) ?>"<?= $act ? ' aria-current="page"' : '' ?>>
                    <span><?= e($secs[$is][2][$in][0]) ?></span>
                    <?php if (!empty($cont[$k][1])): ?><i class="md-pend" title="Pendiente"></i><?php endif; ?><?php if (!empty($cont[$k][0])): ?><em><?= $cont[$k][0] ?></em><?php endif; ?>
                  </a>
                <?php endforeach; ?>
              </details>
            <?php else: ?>
              <div class="md-opciones__bloque">
                <?php if ($grupo !== '' && !is_int($grupo)): ?><span class="md-opciones__titulo"><?= e($grupo) ?></span><?php endif; ?>
                <?php foreach ($items as [$is, $in]): $k = "$is|"; $act = $is === $s; ?>
                  <a class="md-opcion<?= $act ? ' activo' : '' ?>" href="<?= e($url($is, null)) ?>"<?= $act ? ' aria-current="page"' : '' ?>>
                    <?= icono($secs[$is][1]) ?><span><?= e($secs[$is][0]) ?></span>
                    <?php if (isset($cont[$k]['ok'])): ?><em class="md-ok">✓</em><?php endif; ?>
                    <?php if (!empty($cont[$k][1])): ?><i class="md-pend" title="Pendiente"></i><?php endif; ?><?php if (!empty($cont[$k][0])): ?><em><?= $cont[$k][0] ?></em><?php endif; ?>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        </nav>
      </details>
      <a class="btn btn--bloque md-panel__otros" href="<?= e($cfg['inicio']) ?>"><?= icono('cama') ?>Seleccionar otros pacientes</a>
    </aside>

    <div class="md-contenido">
<?php
}

/** Empieza la página del paciente en Médico. */
function medico_inicio(array $p, string $s, ?string $n = null, string $titulo = ''): void
{
    $a = (int) $p['atencion_id'];
    $cont = medico_contadores($a);
    if ($p['aviso_alta']) $cont['alta|'] = ['ok' => true];
    panel_paciente_inicio($p, [
        'menu' => 'medico', 'modulo' => 'Médico', 'icono' => 'estetoscopio', 'inicio' => url('medico/'),
        'url' => fn($is, $in) => medico_url($a, $is, $in), 'secciones' => medico_secciones(), 'panel' => medico_panel(),
        'contadores' => $cont, 's' => $s, 'n' => $n, 'titulo' => $titulo, 'prefijo' => 'medico',
    ]);
}

function medico_fin(): void
{
    echo "    </div>\n  </div>\n</div>\n";
    layout_fin();
}

/** Ficha completa del paciente (pestaña Paciente). */
function medico_ficha(array $p): void
{
    $d = fn($x) => ($x === null || $x === '') ? '<span class="texto-tenue">—</span>' : e((string) $x);
    $ini = mb_strtoupper(mb_substr($p['nombre'], 0, 1) . mb_substr($p['primer_apellido'], 0, 1));
    ?>
    <section class="md-paciente">
      <div class="md-paciente__principal">
        <span class="md-paciente__avatar md-paciente__avatar--<?= e(sexo_css($p['sexo'])) ?>"><?= e($ini) ?></span>
        <div class="md-paciente__nombre">
          <span class="md-paciente__etiqueta">Paciente</span>
          <h1><?= e(mb_strtoupper($p['paciente'])) ?></h1>
          <div class="md-paciente__chips">
            <span class="md-chip"><?= icono('lista') ?>Expediente <b><?= e($p['expediente']) ?></b></span>
            <span class="md-chip"><?= icono('nota') ?>Atención <b>#<?= (int) $p['atencion_id'] ?></b></span>
            <span class="md-chip"><?= icono('reloj') ?>Día de estancia <b><?= (int) $p['dia_estancia'] ?></b></span>
          </div>
        </div>
      </div>
      <?php if ($p['alergias']): ?><div class="md-alergia"><?= icono('alerta') ?>Alergias: <b><?= e($p['alergias']) ?></b></div><?php endif; ?>
      <dl class="md-datos">
        <div><dt>Género</dt><dd><?= $d(sexo_texto($p['sexo'])) ?></dd></div>
        <div><dt>Fecha de nacimiento</dt><dd><?= $p['fecha_nacimiento'] ? e(date('d/m/Y', strtotime($p['fecha_nacimiento']))) : $d(null) ?></dd></div>
        <div><dt>Edad</dt><dd><?= $p['fecha_nacimiento'] ? e(edad($p['fecha_nacimiento'])) . ' años' : $d(null) ?></dd></div>
        <div><dt>Tipo de sangre</dt><dd><?= $d($p['tipo_sangre']) ?></dd></div>
        <div><dt>Religión</dt><dd><?= $d($p['religion']) ?></dd></div>
        <div><dt>Fecha de ingreso</dt><dd><?= e(date('d/m/Y H:i', strtotime($p['ingreso_en']))) ?></dd></div>
        <div><dt>Área</dt><dd><?= $d($p['area'] ?: (TIPOS_ATENCION[$p['tipo']] ?? $p['tipo'])) ?></dd></div>
        <div><dt>Habitación</dt><dd><?= $d($p['cama'] ? $p['cama'] . ($p['area'] ? ' ' . $p['area'] : '') : null) ?></dd></div>
        <div class="md-datos__ancho"><dt>Diagnóstico</dt><dd><?= $d($p['diagnostico']) ?></dd></div>
        <div class="md-datos__ancho"><dt>Médico tratante</dt><dd><?= $d($p['medico']) ?></dd></div>
      </dl>
    </section>
    <?php
}

/** ¿Puede escribir esta clase de nota? Sin tipo: ¿alguna nota? (permisos notas.<grupo>.crear) */
function medico_puede_escribir(?array $tipo = null): bool
{
    return $tipo ? puede_nota($tipo) : puede_alguna_nota();
}

/** ¿Puede firmar este tipo de nota? (permiso notas.<grupo>.firmar) */
function medico_puede_firmar(array $tipo): bool
{
    return puede_nota($tipo, 'firmar');
}

/* ================================================================ Motor de notas */

/** Notas de un tipo en esta atención (o de todo el paciente). Los borradores solo los ve su autor. */
function medico_notas_de(array $p, array $tipo, bool $todo_el_paciente = false): array
{
    $u = usuario_actual();
    $donde = $todo_el_paciente ? 'n.paciente_id = ?' : 'n.atencion_id = ?';
    return filas(
        "SELECT n.*, TRIM(CONCAT(IFNULL(CONCAT(us.titulo, ' '), ''), us.nombre, ' ', us.apellidos)) AS autor, us.cedula AS autor_cedula, 0 AS rectificaciones
           FROM " . T_NOTAS . " n LEFT JOIN " . SQL_USUARIOS . " us ON us.id = n.autor_id
          WHERE $donde AND n.tipo_nota_id = ? AND (n.estado <> 'borrador' OR n.autor_id = ?)
          ORDER BY (n.estado = 'borrador') DESC, COALESCE(n.firmada_en, n.creado_en) DESC",
        [$todo_el_paciente ? $p['paciente_id'] : $p['atencion_id'], $tipo['id'], $u['id']]
    );
}

/** Limpia lo que llega del formulario según los campos del tipo de nota. */
function medico_contenido_post(array $campos, array $post): array
{
    $c = [];
    foreach ($campos as $campo) {
        if (($campo['tipo'] ?? '') === 'seccion') continue;
        if ($campo['tipo'] === 'signos') {
            $sv = [];
            foreach (SIGNOS_NOTA as $k => [$et, , $min, $max]) {
                $v = str_replace(',', '.', trim((string) ($post['_sv'][$k] ?? '')));
                if ($v === '') continue;
                if (!is_numeric($v) || $v < $min || $v > $max) throw new RuntimeException("$et: debe ser un número entre $min y $max.");
                $sv[$k] = rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
            }
            if ($sv) { $c['_sv'] = $sv; $c['_signos'] = resumen_sv($sv); }
            continue;
        }
        if (in_array($campo['tipo'], ['casillas', 'zonas'], true)) {
            $validas = $campo['tipo'] === 'zonas' ? zonas_piel_lista() : $campo['opciones'];
            $marcadas = array_values(array_intersect($validas, (array) ($post[$campo['campo']] ?? [])));
            if ($marcadas) $c[$campo['campo']] = implode('; ', $marcadas);
            continue;
        }
        $v = trim((string) ($post[$campo['campo']] ?? ''));
        if ($v === '') continue;
        if ($campo['tipo'] === 'numero') {
            $v = str_replace(',', '.', $v);
            if (!is_numeric($v)) throw new RuntimeException($campo['etiqueta'] . ': escribe solo el número.');
            if ((isset($campo['min']) && $v < $campo['min']) || (isset($campo['max']) && $v > $campo['max'])) {
                throw new RuntimeException($campo['etiqueta'] . ': debe estar entre ' . $campo['min'] . ' y ' . $campo['max'] . '.');
            }
            $v = rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        }
        $c[$campo['campo']] = mb_substr($v, 0, 10000);
    }
    return $c;
}

/** Signos que se capturan dentro de una nota: clave => [etiqueta, unidad, mínimo, máximo] */
const SIGNOS_NOTA = [
    'ta_s' => ['T/A sistólica', 'mmHg', 40, 300], 'ta_d' => ['T/A diastólica', 'mmHg', 20, 200], 'fc' => ['Frecuencia cardiaca', 'lpm', 20, 250],
    'fr' => ['Frecuencia respiratoria', 'rpm', 4, 80], 'temp' => ['Temperatura', '°C', 30, 45], 'spo2' => ['Saturación de oxígeno', '%', 40, 100],
    'peso' => ['Peso', 'kg', 0.3, 400], 'talla' => ['Talla', 'm', 0.2, 2.5],
];

function resumen_sv(array $sv): string
{
    $p = [];
    if (isset($sv['ta_s'])) $p[] = 'T/A ' . $sv['ta_s'] . '/' . ($sv['ta_d'] ?? '—');
    foreach (['fc' => 'FC %s', 'fr' => 'FR %s', 'temp' => 'Temp %s °C', 'spo2' => 'SpO2 %s %%', 'peso' => 'Peso %s kg', 'talla' => 'Talla %s'] as $k => $f) if (isset($sv[$k])) $p[] = sprintf($f, $sv[$k]);
    return implode(' · ', $p);
}

/** Valor de un campo para leer. */
function medico_valor_campo(array $campo, string $v): string
{
    return match ($campo['tipo'] ?? '') {
        'fecha_hora' => ($t = strtotime($v)) ? date('d/m/Y H:i', $t) : $v,
        'fecha' => ($t = strtotime($v)) ? date('d/m/Y', $t) : $v,
        'numero' => $v . (isset($campo['unidad']) ? ' ' . $campo['unidad'] : ''),
        'casillas', 'zonas' => '• ' . implode("\n• ", explode('; ', $v)),
        default => $v,
    };
}


/**
 * Pantalla completa de un tipo de nota dentro del paciente: lista de notas de ese tipo,
 * formulario del borrador o lectura de la nota firmada. Atiende también el POST.
 * $ruta = fn(array $extra): url de esta misma pantalla.
 */
function medico_pantalla_nota(array $p, string $s, ?string $n, string $clave_tipo, callable $ruta, array $op = []): void
{
    $u = usuario_actual();
    $a = (int) $p['atencion_id'];
    $tipo = tipo_nota_clave($clave_tipo);
    $inicio = $op['inicio'] ?? fn($titulo) => medico_inicio($p, $s, $n, $titulo);
    $fin = $op['fin'] ?? fn() => medico_fin();
    if (!$tipo) { $inicio('En adaptación'); echo '<section class="tarjeta md-vacio"><span class="md-vacio__icono">' . icono('nota') . '</span><h3>Esta nota se está adaptando a la base anterior</h3><p class="texto-tenue">Llega en la siguiente entrega.</p></section>'; $fin(); return; }

    // Nota abierta (de esta atención o, para leer, de otra atención del mismo paciente)
    $nota = null;
    $id = (int) ($_REQUEST['nota'] ?? 0);
    if ($id) {
        $nota = nota_leer($id);
        if ($nota && (int) $nota['tipo_nota_id'] !== (int) $tipo['id']) $nota = null;
        if (!$nota || (int) $nota['paciente_id'] !== (int) $p['paciente_id']) { avisar('peligro', 'Esa nota no es de este paciente.'); ir($ruta([])); }
    }
    $de_esta_atencion = !$nota || (int) $nota['atencion_id'] === $a;
    $editable = $de_esta_atencion && (!$nota || ($nota['estado'] === 'borrador' && (int) $nota['autor_id'] === (int) $u['id']));
    $puede_escribir = medico_puede_escribir($tipo) && $p['estado'] === 'activa';

    /* ---------------------------- Acciones */
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_nota'])) {
        csrf_verificar();
        $accion = $_POST['accion_nota'];
        try {
            if ($accion === 'guardar' || $accion === 'firmar') {
                if (!medico_puede_escribir($tipo)) throw new RuntimeException('No tienes permiso para escribir ' . nombre_nota($tipo) . '.');
                if (!$editable) throw new RuntimeException('Esta nota ya no se puede modificar.');
                if ($p['estado'] !== 'activa' && !$nota) throw new RuntimeException('La atención ya no está activa.');
                $contenido = medico_contenido_post($tipo['campos'], $_POST['c'] ?? []);
                \DB::beginTransaction();
                $rect = !$nota && !empty($_POST['rectifica_a']) ? (int) $_POST['rectifica_a'] : null;
                if ($rect && !valor("SELECT 1 FROM " . T_NOTAS . " n WHERE n.id = ? AND n.atencion_id = ? AND n.estado = 'firmada'", [$rect, $a])) $rect = null;
                $nid = guardar_borrador($a, $tipo, $contenido, $nota ? (int) $nota['id'] : null, (int) $u['id'], $rect);
                if ($accion === 'firmar') {
                    if (!medico_puede_firmar($tipo)) throw new RuntimeException('No tienes permiso para firmar ' . nombre_nota($tipo) . '. Guarda el borrador para que la firme quien corresponda.');
                    $faltan = campos_faltantes(array_filter($tipo['campos'], fn($c) => ($c['tipo'] ?? '') !== 'seccion'), $contenido);
                    if ($faltan) throw new RuntimeException('Faltan campos obligatorios de la NOM: ' . implode(', ', $faltan) . '.');
                    $dx_avisos = [];
                    $dx_campo = current(array_filter($tipo['campos'], fn($c) => ($c['tipo'] ?? '') === 'diagnosticos'))['campo'] ?? 'diagnosticos';
                    if (isset($contenido[$dx_campo])) {
                        $rev = cie10_revisar($a, $contenido[$dx_campo]);
                        if ($rev['errores']) {   // se queda como borrador para no perder lo escrito
                            \DB::commit();
                            avisar('peligro', 'No se firmó; quedó como borrador. Revisa los diagnósticos: ' . implode(' ', $rev['errores']));
                            ir($ruta(['nota' => $nid]));
                        }
                    }
                    firmar_nota($nid, (int) $u['id']);
                    if (isset($contenido[$dx_campo])) $dx_avisos = cie10_registrar($a, $nid, $contenido[$dx_campo], (int) $u['id']);
                }
                \DB::commit();
                avisar('ok', $accion === 'firmar' ? $tipo['nombre'] . ' firmada. Ya forma parte del expediente.' : 'Borrador guardado.');
                if (!empty($dx_avisos)) avisar('aviso', implode(' ', $dx_avisos));
                ir($ruta(['nota' => $nid]));
            }
            if ($accion === 'anular' && $nota && $nota['estado'] === 'firmada' && $de_esta_atencion) {
                if ((int) $nota['autor_id'] !== (int) $u['id'] && $u['rol'] !== 'admin') throw new RuntimeException('Solo el autor puede anular su nota.');
                $motivo = trim($_POST['motivo'] ?? '');
                if (mb_strlen($motivo) < 10) throw new RuntimeException('Escribe el motivo de la anulación (mínimo 10 letras).');
                nota_anular((int) $nota['id'], $motivo, (int) $u['id']);
                avisar('aviso', 'La nota quedó anulada. Sigue visible en el expediente.');
                ir($ruta(['nota' => $nota['id']]));
            }
            if ($accion === 'descartar' && $nota && $editable) {
                nota_descartar((int) $nota['id']);
                avisar('ok', 'Borrador descartado.');
                ir($ruta(['lista' => 1]));
            }
        } catch (RuntimeException | PDOException $ex) {
            if ((\DB::transactionLevel() > 0)) \DB::rollBack();
            avisar('peligro', $ex instanceof PDOException ? mensaje_bd($ex) : $ex->getMessage());
            ir($ruta($nota ? ['nota' => $nota['id']] : ['nueva' => 1]));
        }
    }

    $lista = medico_notas_de($p, $tipo, !empty($op['todo_el_paciente']));
    // Qué se muestra: la nota pedida, una nueva, o la más reciente (primero mi borrador)
    $rectifica = null;
    $contenido = [];
    if (!$nota && !empty($_GET['rectificar'])) {
        $orig = nota_leer((int) $_GET['rectificar']);
        if ($orig && $orig['estado'] === 'firmada' && (int) $orig['atencion_id'] === $a && (int) $orig['tipo_nota_id'] === (int) $tipo['id']) { $rectifica = (int) $orig['id']; $contenido = nota_contenido($orig); }
    }
    $nueva = !$nota && ($rectifica || !empty($_GET['nueva']));
    if (!$nota && !$nueva && empty($_GET['lista']) && $lista) {
        $nota = nota_leer((int) $lista[0]['id']);
        $de_esta_atencion = (int) $nota['atencion_id'] === $a;
        $editable = $de_esta_atencion && $nota['estado'] === 'borrador' && (int) $nota['autor_id'] === (int) $u['id'];
    }
    if (!$nota && !$nueva && !$lista && $puede_escribir && empty($_GET['lista'])) $nueva = true;
    if ($nueva && !$puede_escribir) $nueva = false;
    if ($nota) $contenido = nota_contenido($nota);
    if ($nota && !$editable && $_SERVER['REQUEST_METHOD'] === 'GET') auditar('nota.ver', nota_partes((int) $nota['id'])[0]['tabla'], (int) $nota['id'] % NOTA_BASE, ['registro' => $tipo['nombre'] . ' · ' . $p['paciente']]);

    if ($nueva && !$rectifica && !empty($op['inicial'])) $contenido = $op['inicial'] + $contenido;
    $inicio($op['titulo'] ?? $tipo['nombre']);
    $chip = ['borrador' => 'md-estado--borrador', 'firmada' => 'md-estado--firmada', 'anulada' => 'md-estado--anulada'];
    ?>
    <div class="md-nota-cabeza">
      <div>
        <h2><?= e($op['titulo'] ?? $tipo['nombre']) ?></h2>
        <p class="texto-tenue"><?= e($op['norma'] ?? ('NOM-004-SSA3-2012 · numeral ' . $tipo['numeral_nom'])) ?><?= !empty($op['titulo']) && $op['titulo'] !== $tipo['nombre'] ? ' · ' . e($tipo['nombre']) : '' ?></p>
      </div>
      <?php if ($puede_escribir && !$nueva): ?><a class="btn btn--primario" href="<?= e($ruta(['nueva' => 1])) ?>"><?= icono('mas') ?>Nueva</a><?php endif; ?>
    </div>
    <?php if (!empty($op['antes'])) ($op['antes'])(); ?>

    <?php if ($lista): ?>
      <div class="md-linea" role="list" aria-label="Notas de este tipo">
        <?php foreach ($lista as $l): $act = $nota && (int) $nota['id'] === (int) $l['id']; ?>
          <a role="listitem" class="md-linea__nota <?= $chip[$l['estado']] ?><?= $act ? ' activo' : '' ?>" href="<?= e($ruta(['nota' => $l['id']])) ?>">
            <b><?= e(date('d/m/Y H:i', strtotime($l['firmada_en'] ?? $l['creado_en']))) ?></b>
            <span><?= e($l['autor']) ?></span>
            <i><?= $l['estado'] === 'borrador' ? 'Borrador' : ($l['estado'] === 'anulada' ? 'Anulada' : 'Firmada') ?><?= $l['rectifica_a'] ? ' · rectificación' : '' ?><?= (int) $l['atencion_id'] !== $a ? ' · atención #' . (int) $l['atencion_id'] : '' ?></i>
          </a>
        <?php endforeach; ?>
        <?php if ($nueva): ?><span class="md-linea__nota md-estado--nueva activo"><b>Nueva</b><span><?= e(nombre_usuario($u)) ?></span><i>Sin guardar</i></span><?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($nueva || ($nota && $editable)): medico_formulario_nota($p, $tipo, $nota, $contenido, $rectifica);
    elseif ($nota): medico_lectura_nota($p, $tipo, $nota, $contenido, $ruta, $de_esta_atencion);
    else: ?>
      <section class="tarjeta md-vacio">
        <span class="md-vacio__icono"><?= icono('nota') ?></span>
        <h3>Sin <?= e(mb_strtolower($tipo['nombre'])) ?></h3>
        <p class="texto-tenue"><?= $puede_escribir ? 'Toca «Nueva» para elaborarla.' : ($p['estado'] !== 'activa' ? 'La atención ya no está activa.' : 'Tu rol no puede escribir notas.') ?></p>
        <?php medico_lista_requisitos($tipo); ?>
      </section>
    <?php endif;
    if (!empty($op['despues'])) ($op['despues'])();
    $fin();
}

/** Lo que pide la norma para este tipo de nota. */
function medico_lista_requisitos(array $tipo): void
{
    echo '<ul class="md-requisitos">';
    foreach ($tipo['campos'] as $c) {
        if (($c['tipo'] ?? '') === 'seccion') continue;
        echo '<li class="' . (!empty($c['requerido']) ? 'req' : '') . '">' . e($c['etiqueta']) . (!empty($c['requerido']) ? '' : ' <small>(opcional)</small>') . '</li>';
    }
    echo '</ul>';
}

function medico_formulario_nota(array $p, array $tipo, ?array $nota, array $contenido, ?int $rectifica): void
{
    $u = usuario_actual();
    $a = (int) $p['atencion_id'];
    $sv = ultimos_signos($a);
    ?>
    <form class="fila md-form" method="post" data-nota>
      <?= csrf_campo() ?>
      <?php if ($nota): ?><input type="hidden" name="nota" value="<?= (int) $nota['id'] ?>"><?php endif; ?>
      <?php if ($rectifica): ?><input type="hidden" name="rectifica_a" value="<?= $rectifica ?>"><?php endif; ?>
      <section class="tarjeta ancho pila">
        <div class="md-form__firma">
          <span><?= icono('agenda') ?>Fecha: <b><?= e(date('d/m/Y H:i', strtotime($nota['creado_en'] ?? 'now'))) ?></b></span>
          <span><?= icono('usuario') ?>Elabora: <b><?= e($nota['autor'] ?? nombre_usuario($u)) ?></b><?= ($nota['autor_cedula'] ?? $u['cedula']) ? ' · Céd. ' . e($nota['autor_cedula'] ?? $u['cedula']) : '' ?></span>
          <span class="md-estado <?= $nota ? 'md-estado--borrador' : 'md-estado--nueva' ?>"><?= $nota ? 'Borrador' : 'Nueva' ?></span>
        </div>
        <?php if ($rectifica): ?><div class="alerta alerta--info">Estás corrigiendo una nota firmada. La original se conserva y esta nueva queda ligada a ella.</div><?php endif; ?>
        <?php foreach ($tipo['campos'] as $c):
          if (($c['tipo'] ?? '') === 'seccion') { echo '<h3 class="md-form__seccion">' . e($c['etiqueta']) . '</h3>'; continue; }
          $nombre = 'c[' . $c['campo'] . ']';
          $val = (string) ($contenido[$c['campo']] ?? '');
          $idc = 'f_' . $c['campo']; ?>
          <div class="campo" data-campo="<?= e($c['campo']) ?>">
            <div class="separado">
              <label class="campo__etiqueta" for="<?= $idc ?>"><?= e($c['etiqueta']) ?><?= !empty($c['requerido']) ? ' <span class="req" aria-label="obligatorio">*</span>' : ' <span class="texto-tenue">(opcional)</span>' ?></label>
              <?php if ($c['tipo'] === 'signos' && $sv): ?>
                <button type="button" class="btn btn--suave btn--chico" data-traer-signos="<?= e($c['campo']) ?>" data-valor="<?= e(resumen_signos($sv)) ?>" data-sv-json="<?= e(json_encode(['ta_s' => $sv['ta_sistolica'], 'ta_d' => $sv['ta_diastolica'], 'fc' => $sv['fc'], 'fr' => $sv['fr'], 'temp' => $sv['temperatura'], 'spo2' => $sv['spo2'], 'peso' => $sv['peso'], 'talla' => $sv['talla']])) ?>">Traer signos de las <?= e(hora($sv['tomado_en'])) ?></button>
              <?php endif; ?>
            </div>
            <?php switch ($c['tipo']):
              case 'signos': ?>
                <div class="md-sv-form" id="<?= $idc ?>">
                  <?php foreach (SIGNOS_NOTA as $k => [$et, $uni, $min, $max]): if ($c['cols'] && !isset($c['cols'][$k])) continue; ?>
                    <label class="md-signo"><span><?= e($et) ?></span><span class="md-numero"><input class="entrada" type="number" step="any" inputmode="decimal" name="c[_sv][<?= $k ?>]" min="<?= $min ?>" max="<?= $max ?>" value="<?= e((string) ($contenido['_sv'][$k] ?? '')) ?>" data-sv="<?= $k ?>"><i><?= e($uni) ?></i></span></label>
                  <?php endforeach; ?>
                  <input type="hidden" name="<?= $nombre ?>" value="<?= e($val) ?>" data-sv-resumen>
                </div>
              <?php break; case 'texto': ?>
                <input class="entrada" id="<?= $idc ?>" name="<?= $nombre ?>" value="<?= e($val) ?>" maxlength="500">
              <?php break; case 'fecha': ?>
                <input class="entrada md-corto" type="date" id="<?= $idc ?>" name="<?= $nombre ?>" value="<?= e($val) ?>">
              <?php break; case 'fecha_hora': ?>
                <input class="entrada md-corto" type="datetime-local" id="<?= $idc ?>" name="<?= $nombre ?>" value="<?= e($val) ?>">
              <?php break; case 'hora': ?>
                <input class="entrada md-corto" type="time" id="<?= $idc ?>" name="<?= $nombre ?>" value="<?= e($val) ?>">
              <?php break; case 'numero': ?>
                <span class="md-numero"><input class="entrada" type="number" step="any" inputmode="decimal" id="<?= $idc ?>" name="<?= $nombre ?>" value="<?= e($val) ?>"<?= isset($c['min']) ? ' min="' . $c['min'] . '"' : '' ?><?= isset($c['max']) ? ' max="' . $c['max'] . '"' : '' ?>><?= isset($c['unidad']) ? '<i>' . e($c['unidad']) . '</i>' : '' ?></span>
              <?php break; case 'pronostico': case 'opciones':
                $ops = $c['tipo'] === 'pronostico' ? PRONOSTICOS : $c['opciones']; ?>
                <select class="entrada md-medio" id="<?= $idc ?>" name="<?= $nombre ?>">
                  <option value="">Selecciona…</option>
                  <?php foreach ($ops as $o): ?><option<?= $o === $val ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?>
                  <?php if ($val !== '' && !in_array($val, $ops, true)): ?><option selected><?= e($val) ?></option><?php endif; ?>
                </select>
              <?php break; case 'casillas': $marc = array_map('trim', explode(';', $val)); ?>
                <div class="md-casillas" id="<?= $idc ?>">
                  <?php foreach ($c['opciones'] as $o): ?><label class="md-casilla"><input type="checkbox" name="<?= $nombre ?>[]" value="<?= e($o) ?>"<?= in_array($o, $marc, true) ? ' checked' : '' ?>><span><?= e($o) ?></span></label><?php endforeach; ?>
                </div>
              <?php break; case 'zonas': ?>
                <?= zonas_piel_html($nombre, array_map('trim', explode(';', $val)), $idc) ?>
              <?php break; case 'diagnosticos': ?>
                <textarea class="entrada" id="<?= $idc ?>" name="<?= $nombre ?>" rows="3" placeholder="Una línea por diagnóstico. Empieza con la clave CIE-10 para que se registre: J189 Neumonía, no especificada"><?= e($val) ?></textarea>
                <input class="entrada md-medio" data-agregar-dx="<?= e($c['campo']) ?>" list="dl-cie10-<?= e($c['campo']) ?>" autocomplete="off" aria-label="Agregar diagnóstico del catálogo CIE-10"
                       placeholder="+ Buscar en CIE-10 (clave o nombre) y elegir…" data-buscar-catalogo="<?= e(url('catalogos/buscar?c=cie10')) ?>">
                <datalist id="dl-cie10-<?= e($c['campo']) ?>"></datalist>
              <?php break; default: ?>
                <textarea class="entrada" id="<?= $idc ?>" name="<?= $nombre ?>" rows="<?= $c['tipo'] === 'signos' ? 2 : 4 ?>"><?= e($val) ?></textarea>
            <?php endswitch; ?>
          </div>
        <?php endforeach; ?>
      </section>

      <aside class="lateral lateral--fija">
        <section class="tarjeta md-rev">
          <div class="md-rev__cabeza">
            <b>Revisión NOM-004</b>
            <span class="md-rev__cuenta" data-cuenta>…</span>
          </div>
          <div class="progreso progreso--fino"><div class="progreso__barra" data-progreso style="width:0"></div></div>
          <p class="md-rev__estado" data-faltan>Revisando…</p>
          <p class="md-rev__estado md-rev__estado--ok oculto" data-completa>✓ Completa, lista para firmar</p>
          <button type="button" class="md-rev__sig oculto" data-siguiente title="Ir al campo"><span>Siguiente:</span> <b data-sig-nombre></b></button>
          <details class="md-rev__todo">
            <summary data-ver-lista>Ver lista</summary>
            <div class="revision revision--chica">
              <div class="revision__item"><span class="revision__marca">✓</span><span class="revision__txt">Paciente, edad, sexo y cama</span></div>
              <div class="revision__item"><span class="revision__marca">✓</span><span class="revision__txt">Fecha, hora, nombre y cédula</span></div>
              <?php foreach ($tipo['campos'] as $c): if (($c['tipo'] ?? '') === 'seccion') continue; $corta = trim(preg_replace('/\s*\(.*$/u', '', $c['etiqueta'])); ?>
                <div class="revision__item" data-revision="<?= e($c['campo']) ?>" data-requerido="<?= !empty($c['requerido']) ? '1' : '0' ?>" data-etiqueta="<?= e($corta) ?>" title="<?= e($c['etiqueta']) ?>"><span class="revision__marca">!</span><span class="revision__txt"><?= e($corta) ?></span></div>
              <?php endforeach; ?>
            </div>
          </details>
          <div class="md-rev__botones">
            <?php if (medico_puede_firmar($tipo)): ?>
              <button class="btn btn--primario btn--chico" name="accion_nota" value="firmar" data-firmar><?= icono('check') ?>Firmar</button>
            <?php endif; ?>
            <button class="btn btn--chico" name="accion_nota" value="guardar">Guardar borrador</button>
          </div>
          <?php if ($nota): ?><button class="md-rev__descartar" name="accion_nota" value="descartar" formnovalidate onclick="return confirm('¿Descartar este borrador?')">Descartar borrador</button><?php endif; ?>
          <p class="md-rev__nota">Firmada queda bloqueada; se corrige con una rectificación.</p>
        </section>
      </aside>
    </form>
    <?php
}

/** Nota firmada o anulada, para leer. */
function medico_lectura_nota(array $p, array $tipo, array $nota, array $contenido, callable $ruta, bool $de_esta_atencion): void
{
    $u = usuario_actual();
    $conocidos = [];
    ?>
    <div class="fila" data-registro="notas:<?= (int) $nota['id'] ?>">
      <section class="tarjeta ancho md-lectura">
        <div class="md-form__firma">
          <span><?= icono('agenda') ?><b><?= e(date('d/m/Y H:i', strtotime($nota['firmada_en'] ?? $nota['creado_en']))) ?></b></span>
          <span><?= icono('usuario') ?><b><?= e($nota['autor']) ?></b><?= $nota['autor_cedula'] ? ' · Céd. ' . e($nota['autor_cedula']) : '' ?></span>
          <span class="md-estado md-estado--<?= e($nota['estado']) ?>"><?= e(ucfirst($nota['estado'])) ?></span>
        </div>
        <?php if ($nota['estado'] === 'anulada'): ?><div class="alerta alerta--peligro">Nota anulada. Motivo: <?= e($nota['motivo_anulacion']) ?></div><?php endif; ?>
        <?php if ($nota['estado'] === 'borrador'): ?><div class="alerta alerta--aviso">Borrador de otro usuario: solo su autor puede editarlo.</div><?php endif; ?>
        <?php if (!$de_esta_atencion): ?><div class="alerta alerta--info">Esta nota es de otra atención del paciente (#<?= (int) $nota['atencion_id'] ?>).</div><?php endif; ?>
        <dl class="nota-texto md-nota-texto">
          <?php foreach ($tipo['campos'] as $c):
            $conocidos[$c['campo']] = true;
            if (($c['tipo'] ?? '') === 'seccion') { echo '<h3 class="md-form__seccion">' . e($c['etiqueta']) . '</h3>'; continue; }
            if (!isset($contenido[$c['campo']])) continue; ?>
            <dt><?= e($c['etiqueta']) ?></dt><dd><?= e(medico_valor_campo($c, (string) $contenido[$c['campo']])) ?></dd>
          <?php endforeach; ?>
          <?php foreach ($contenido as $k => $v): if (isset($conocidos[$k])) continue; // campos de una versión anterior del formato ?>
            <dt><?= e(ucfirst(str_replace('_', ' ', $k))) ?></dt><dd><?= e((string) $v) ?></dd>
          <?php endforeach; ?>
        </dl>
      </section>
      <aside class="lateral no-imprimir">
        <section class="tarjeta pila">
          <h2>Firma</h2>
          <?php if ($nota['firmada_en']): ?>
            <p>Firmada por <b><?= e($nota['autor']) ?></b><?= $nota['autor_cedula'] ? ' · Céd. ' . e($nota['autor_cedula']) : '' ?><br><span class="texto-tenue"><?= e(date('d/m/Y H:i', strtotime($nota['firmada_en']))) ?></span></p>
            <p class="texto-tenue md-huella">Huella: <?= e($nota['hash_firma']) ?></p>
          <?php endif; ?>
          <?php if ($nota['estado'] !== 'borrador'): ?><a class="btn btn--bloque" href="<?= e(url('medico/imprimir?a=' . (int) $nota['atencion_id'] . '&n[]=' . (int) $nota['id'])) ?>" target="_blank"><?= icono('imprimir') ?>Imprimir</a><?php endif; ?>
          <?php if ($de_esta_atencion && $nota['estado'] === 'firmada' && medico_puede_escribir($tipo) && $p['estado'] === 'activa'): ?>
            <a class="btn btn--suave btn--bloque" href="<?= e($ruta(['rectificar' => $nota['id']])) ?>">Rectificar nota</a>
          <?php endif; ?>
          <?php if ($de_esta_atencion && $nota['estado'] === 'firmada' && ((int) $nota['autor_id'] === (int) $u['id'] || $u['rol'] === 'admin')): ?>
            <form method="post" class="pila">
              <?= csrf_campo() ?><input type="hidden" name="nota" value="<?= (int) $nota['id'] ?>">
              <label class="campo"><span class="campo__etiqueta">Anular nota</span>
                <textarea class="entrada" name="motivo" rows="2" placeholder="Motivo (por ejemplo: se registró en el paciente equivocado)" required minlength="10"></textarea></label>
              <button class="btn btn--peligro btn--bloque btn--chico" name="accion_nota" value="anular">Anular</button>
            </form>
          <?php endif; ?>
        </section>
      </aside>
    </div>
    <?php
}

/* ================================================================ Gráficas */

/**
 * Línea de tendencia en SVG. $series = [[nombre, color, [[ts, valor], ...]], ...]
 * $rango = [min, max] opcional; $normal = [min, max] franja de valores normales.
 */
function svg_tendencia(array $series, ?array $rango = null, ?array $normal = null, int $ancho = 320, int $alto = 120): string
{
    $pts = [];
    foreach ($series as $s) foreach ($s[2] as $p) $pts[] = $p;
    if (!$pts) return '<svg class="md-graf" viewBox="0 0 ' . $ancho . ' ' . $alto . '"></svg>';
    $ts = array_column($pts, 0); $vs = array_column($pts, 1);
    $t0 = min($ts); $t1 = max($ts); if ($t1 === $t0) { $t0 -= 3600; $t1 += 3600; }
    $v0 = $rango[0] ?? min($vs); $v1 = $rango[1] ?? max($vs);
    if ($normal) { $v0 = min($v0, $normal[0]); $v1 = max($v1, $normal[1]); }
    $pad = ($v1 - $v0) * .15 ?: 1; $v0 -= $pad; $v1 += $pad;
    $m = 8;
    $x = fn($t) => round($m + ($t - $t0) / ($t1 - $t0) * ($ancho - 2 * $m), 1);
    $y = fn($v) => round($alto - $m - ($v - $v0) / ($v1 - $v0) * ($alto - 2 * $m), 1);
    $h = '<svg class="md-graf" viewBox="0 0 ' . $ancho . ' ' . $alto . '" preserveAspectRatio="none" role="img">';
    if ($normal) $h .= '<rect class="md-graf__normal" x="0" y="' . $y($normal[1]) . '" width="' . $ancho . '" height="' . max(0, $y($normal[0]) - $y($normal[1])) . '"/>';
    foreach ($series as $i => [$nombre, $color, $datos]) {
        if (!$datos) continue;
        usort($datos, fn($p, $q) => $p[0] <=> $q[0]);
        $linea = implode(' ', array_map(fn($p) => $x($p[0]) . ',' . $y($p[1]), $datos));
        if ($i === 0) {
            $h .= '<polygon class="md-graf__area" style="fill:' . $color . '" points="' . $x($datos[0][0]) . ',' . ($alto - $m) . ' ' . $linea . ' ' . $x(end($datos)[0]) . ',' . ($alto - $m) . '"/>';
        }
        $h .= '<polyline class="md-graf__linea" style="stroke:' . $color . '" points="' . $linea . '"/>';
        foreach ($datos as $p) $h .= '<circle class="md-graf__punto" style="stroke:' . $color . '" cx="' . $x($p[0]) . '" cy="' . $y($p[1]) . '" r="3"><title>' . e($nombre . ': ' . $p[1] . ' · ' . date('d/m H:i', $p[0])) . '</title></circle>';
    }
    return $h . '</svg>';
}

/** A qué pestaña lleva cada tipo de nota: clave => url. */
function medico_url_nota(int $a, string $clave, int $nota_id): string
{
    if ($clave === 'historia_clinica') return medico_url($a, 'historia', null, ['nota' => $nota_id]);
    if ($clave === 'nota_consulta') return medico_url($a, 'consulta', null, ['nota' => $nota_id]);
    foreach (HOJA_ANESTESICA as $parte => [, $c]) if ($c === $clave) return medico_url($a, 'quirurgicas', 'anestesica', ['parte' => $parte, 'nota' => $nota_id]);
    if ($clave === 'nota_preoperatoria') return medico_url($a, 'quirurgicas', 'programacion', ['ver' => 'preoperatoria', 'nota' => $nota_id]);
    foreach (medico_secciones() as $s => [, , $subs]) foreach ($subs as $n => [, $c]) if ($c === $clave) return medico_url($a, $s, $n, ['nota' => $nota_id]);
    return url('expediente/nota?id=' . $nota_id);
}

/* ================================================================ Mapa de piel */

/** Zonas del cuerpo: [vista, nombre, x, y] en un lienzo de 100 × 200. */
function zonas_piel(): array
{
    return [
        ['Anterior', 'Cabeza y cara', 50, 15], ['Anterior', 'Cuello', 50, 29], ['Anterior', 'Hombro derecho', 34, 37], ['Anterior', 'Hombro izquierdo', 66, 37],
        ['Anterior', 'Tórax', 50, 47], ['Anterior', 'Abdomen', 50, 70], ['Anterior', 'Brazo derecho', 22, 56], ['Anterior', 'Brazo izquierdo', 78, 56],
        ['Anterior', 'Mano derecha', 22, 99], ['Anterior', 'Mano izquierda', 78, 99], ['Anterior', 'Genitales', 50, 91], ['Anterior', 'Muslo derecho', 41, 112],
        ['Anterior', 'Muslo izquierdo', 59, 112], ['Anterior', 'Rodilla derecha', 41, 134], ['Anterior', 'Rodilla izquierda', 59, 134], ['Anterior', 'Pierna derecha', 41, 157],
        ['Anterior', 'Pierna izquierda', 59, 157], ['Anterior', 'Pie derecho', 41, 186], ['Anterior', 'Pie izquierdo', 59, 186],
        ['Posterior', 'Occipital', 50, 13], ['Posterior', 'Nuca', 50, 29], ['Posterior', 'Omóplato izquierdo', 38, 45], ['Posterior', 'Omóplato derecho', 62, 45],
        ['Posterior', 'Columna dorsal', 50, 58], ['Posterior', 'Codo izquierdo', 22, 70], ['Posterior', 'Codo derecho', 78, 70], ['Posterior', 'Región lumbar', 50, 77],
        ['Posterior', 'Sacro', 50, 88], ['Posterior', 'Glúteo izquierdo', 42, 97], ['Posterior', 'Glúteo derecho', 58, 97], ['Posterior', 'Trocánter izquierdo', 33, 95],
        ['Posterior', 'Trocánter derecho', 67, 95], ['Posterior', 'Pantorrilla izquierda', 41, 152], ['Posterior', 'Pantorrilla derecha', 59, 152],
        ['Posterior', 'Talón izquierdo', 41, 188], ['Posterior', 'Talón derecho', 59, 188],
    ];
}

function zonas_piel_lista(): array
{
    return array_map(fn($z) => $z[0] . ': ' . $z[1], zonas_piel());
}

/** Dos siluetas (frente y espalda) con puntos para marcar las zonas con lesión. */
function zonas_piel_html(string $nombre, array $marcadas, string $id = ''): string
{
    $figura = '<svg class="md-figura__cuerpo" viewBox="0 0 100 200" aria-hidden="true"><circle cx="50" cy="15" r="10"/><rect x="45" y="24" width="10" height="9" rx="3"/>'
        . '<rect x="30" y="32" width="40" height="64" rx="12"/><rect x="16" y="35" width="12" height="60" rx="6"/><rect x="72" y="35" width="12" height="60" rx="6"/>'
        . '<circle cx="22" cy="99" r="6"/><circle cx="78" cy="99" r="6"/><rect x="33" y="90" width="15" height="92" rx="7"/><rect x="52" y="90" width="15" height="92" rx="7"/>'
        . '<ellipse cx="40" cy="187" rx="9" ry="5"/><ellipse cx="60" cy="187" rx="9" ry="5"/></svg>';
    $h = '<div class="md-zonas"' . ($id ? ' id="' . e($id) . '"' : '') . '>';
    foreach (['Anterior', 'Posterior'] as $vista) {
        $h .= '<div class="md-figura"><span class="md-figura__titulo">' . $vista . '</span><div class="md-figura__lienzo">' . $figura;
        foreach (zonas_piel() as [$v, $zona, $x, $y]) {
            if ($v !== $vista) continue;
            $valor = $v . ': ' . $zona;
            $h .= '<label class="md-zona" style="left:' . $x . '%;top:' . ($y / 2) . '%" title="' . e($zona) . '"><input type="checkbox" name="' . e($nombre) . '[]" value="' . e($valor) . '"'
                . (in_array($valor, $marcadas, true) ? ' checked' : '') . ' aria-label="' . e($vista . ' · ' . $zona) . '"><span></span></label>';
        }
        $h .= '</div></div>';
    }
    return $h . '<p class="texto-tenue md-zonas__ayuda">Toca los puntos donde hay lesión, úlcera o herida.</p></div>';
}

/* ================================================================ Indicaciones médicas */

const FRECUENCIAS_INDICACION = ['1' => 'Cada hora', '2' => 'Cada 2 h', '4' => 'Cada 4 h', '6' => 'Cada 6 h', '8' => 'Cada 8 h', '12' => 'Cada 12 h', '24' => 'Cada 24 h', 'unica' => 'Dosis única', 'prn' => 'Por razón necesaria (PRN)'];

/**
 * Guarda una indicación médica (NOM-004 6.2.6: medicamentos con dosis, vía y periodicidad). Regresa su tipo.
 * $verbal: [registrada_por, testigo] cuando la registra enfermería por orden verbal.
 */
function medico_guardar_indicacion(array $p, array $post, int $medico_id, ?array $verbal = null): string
{
    $a = (int) $p['atencion_id'];
    if ($p['estado'] !== 'activa') throw new RuntimeException('La atención ya no está activa.');
    $tipo = $post['tipo'] ?? '';
    if (!isset(TIPOS_INDICACION[$tipo])) throw new RuntimeException('Elige el tipo de indicación.');
    $prod = null; $dieta = null; $dosis = null; $via = null; $frec = null; $dur = null;
    $obs = trim($post['observaciones'] ?? '');
    if ($tipo === 'medicamento' || $tipo === 'solucion') {
        $pid = (int) ($post['producto_id'] ?? 0);
        if ($pid) {
            $prod = fila('SELECT id, nombre, concentracion AS presentacion FROM ' . T_PRODUCTOS . ' x WHERE id = ? AND activo = 1', [$pid]);
            if (!$prod) throw new RuntimeException('El producto ya no está en el catálogo.');
        }
        $libre = trim($post['nombre_libre'] ?? '');
        if (!$prod && $libre === '') throw new RuntimeException('Elige el medicamento del catálogo o escribe su nombre.');
        $dosis = trim($post['dosis'] ?? '');
        $via = $post['via'] ?? '';
        $f = $post['frecuencia'] ?? '';
        if ($dosis === '') throw new RuntimeException('Escribe la dosis (NOM-004 6.2.6).');
        if (!in_array($via, VIAS_ADMINISTRACION, true)) throw new RuntimeException('Elige la vía de administración (NOM-004 6.2.6).');
        if (!isset(FRECUENCIAS_INDICACION[$f])) throw new RuntimeException('Elige la periodicidad (NOM-004 6.2.6).');
        $frec = ctype_digit((string) $f) ? (int) $f : null;
        $dur = (int) ($post['duracion_dias'] ?? 0) ?: null;
        $nombre = $prod ? $prod['nombre'] : mb_strtoupper($libre);
        $desc = $nombre . ' · ' . $dosis . ' · ' . $via . ' · ' . mb_strtolower(FRECUENCIAS_INDICACION[$f]) . ($dur ? ' por ' . $dur . ' día' . ($dur > 1 ? 's' : '') : '') . ($obs ? ' · ' . $obs : '');
    } elseif ($tipo === 'dieta') {
        $dieta = fila('SELECT id, nombre FROM catalogo_opciones WHERE tipo = "dieta" AND id = ? AND activo = 1', [(int) ($post['dieta_id'] ?? 0)]);
        if (!$dieta) throw new RuntimeException('Elige la dieta.');
        $desc = 'Dieta ' . mb_strtolower($dieta['nombre']) . ($obs ? ' · ' . $obs : '');
    } else {
        if (mb_strlen($obs) < 3) throw new RuntimeException('Escribe la indicación.');
        $desc = $obs;
    }
    q('INSERT INTO indicaciones (atencion_id, medico_id, tipo, descripcion, producto_id, dieta_id, dosis, via, frecuencia_horas, duracion_dias, fin_en, verbal, registrada_por, testigo)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
      [$a, $medico_id, $tipo, mb_substr($desc, 0, 255), $prod['id'] ?? null, $dieta['id'] ?? null, $dosis ? mb_substr($dosis, 0, 40) : null, $via, $frec, $dur,
       $dur ? date('Y-m-d H:i:s', strtotime("+$dur days")) : null, $verbal ? 1 : 0, $verbal[0] ?? null, isset($verbal[1]) ? mb_substr($verbal[1], 0, 120) : null]);
    $id = (int) ultimo_id();
    auditar($verbal ? 'indicacion.verbal' : 'indicacion.crear', 'indicaciones', $id, ['registro' => $desc, 'paciente' => $p['paciente']] + ($verbal ? ['testigo' => $verbal[1]] : []));
    return $tipo;
}

/** Formulario de una indicación nueva. $antes: html extra al inicio (por ejemplo, médico que ordena). */
function medico_form_indicacion(array $productos, array $dietas, string $titulo, string $antes = '', string $boton = 'Agregar indicación'): void
{
    ?>
    <form class="tarjeta pila md-nueva-ind" method="post" data-segun-form>
      <?= csrf_campo() ?><input type="hidden" name="accion" value="agregar">
      <h2><?= e($titulo) ?></h2>
      <?= $antes ?>
      <div class="md-tipos" role="radiogroup" aria-label="Tipo de indicación">
        <?php foreach (TIPOS_INDICACION as $t => $tt): ?><label class="md-tipo-op md-tipo--<?= $t ?>"><input type="radio" name="tipo" value="<?= $t ?>"<?= $t === 'medicamento' ? ' checked' : '' ?> data-segun="tipo"><span><?= e($tt) ?></span></label><?php endforeach; ?>
      </div>
      <div class="pila" data-mostrar-si="tipo" data-valores="medicamento solucion">
        <div class="campo"><div class="campo__etiqueta"><label for="ind_prod">Del catálogo</label>
          <input class="entrada filtro-lista" type="search" placeholder="Buscar…" aria-label="Filtrar medicamentos" data-filtrar-select="ind_prod"></div>
          <select class="entrada" id="ind_prod" name="producto_id"><option value="">Selecciona…</option>
            <?php foreach ($productos as $pr): ?><option value="<?= (int) $pr['id'] ?>"><?= e($pr['nombre'] . ($pr['presentacion'] ? ' · ' . $pr['presentacion'] : '')) ?></option><?php endforeach; ?></select></div>
        <label class="campo"><span class="campo__etiqueta">O escribe el nombre (si no está en el catálogo)</span><input class="entrada" name="nombre_libre" maxlength="120"></label>
        <div class="md-dos">
          <label class="campo"><span class="campo__etiqueta">Dosis <span class="req">*</span></span><input class="entrada" name="dosis" maxlength="40" placeholder="1 g, 500 mg, 1000 ml…"></label>
          <label class="campo"><span class="campo__etiqueta">Vía <span class="req">*</span></span><select class="entrada" name="via"><option value="">Selecciona…</option><?php foreach (VIAS_ADMINISTRACION as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></label>
        </div>
        <div class="md-dos">
          <label class="campo"><span class="campo__etiqueta">Periodicidad <span class="req">*</span></span><select class="entrada" name="frecuencia"><option value="">Selecciona…</option><?php foreach (FRECUENCIAS_INDICACION as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></label>
          <label class="campo"><span class="campo__etiqueta">Duración (días)</span><input class="entrada" type="number" name="duracion_dias" min="1" max="365" placeholder="Opcional"></label>
        </div>
      </div>
      <div data-mostrar-si="tipo" data-valores="dieta" hidden>
        <label class="campo"><span class="campo__etiqueta">Dieta</span><select class="entrada" name="dieta_id"><option value="">Selecciona…</option><?php foreach ($dietas as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['nombre']) ?></option><?php endforeach; ?></select></label>
      </div>
      <label class="campo"><span class="campo__etiqueta">Indicación / observaciones</span><textarea class="entrada" name="observaciones" rows="2" maxlength="200" placeholder="Para cuidados y otras: escribe aquí la indicación"></textarea></label>
      <button class="btn btn--primario btn--bloque"><?= icono('mas') ?><?= e($boton) ?></button>
    </form>
    <?php
}
