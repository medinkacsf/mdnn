<?php

namespace App\Support;

/**
 * Catálogo de permisos del sistema (misma matriz que el MDN en PHP).
 * Cada módulo es una tabla con filas y tres columnas: Ver, Capturar y Firmar/Autorizar.
 * Las pantallas de Roles y permisos se dibujan con esta lista; cada ruta valida en el servidor.
 */
class MatrizPermisos
{
    public const OPERACIONES = [
    'consultar' => 'Ver',
    'registrar' => 'Capturar',
    'autorizar' => 'Firmar / autorizar',
    ];

    /** Tipos de nota (NOM-004) y en qué módulo se muestran sus permisos. */
    public const NOTAS = [
    // Médico
    'nota_consulta' => 'Nota de consulta externa', 'historia_clinica' => 'Historia clínica', 'nota_urgencias' => 'Nota inicial de urgencias',
    'nota_ingreso' => 'Nota de ingreso', 'nota_evolucion' => 'Nota de evolución', 'nota_interconsulta' => 'Nota de interconsulta',
    'nota_referencia' => 'Nota de referencia / traslado', 'nota_neonatologica' => 'Nota neonatológica', 'nota_egreso' => 'Nota de egreso',
    'nota_defuncion' => 'Nota de defunción', 'resumen_clinico' => 'Resumen clínico', 'nota_preoperatoria' => 'Nota preoperatoria',
    'nota_postoperatoria' => 'Descripción de la intervención (postoperatoria)', 'nota_preanestesica' => 'Valoración preanestésica',
    'registro_anestesico' => 'Registro transanestésico', 'nota_postanestesica' => 'Nota postanestésica',
    // Enfermería
    'nota_enfermeria' => 'Nota de enfermería', 'hoja_enfermeria' => 'Hoja de enfermería (formato anterior)', 'nota_transfusion' => 'Nota de transfusión',
    'cirugia_segura' => 'Cirugía segura (lista OMS)', 'enf_preoperatoria' => 'Nota preoperatoria de enfermería',
    'enf_transoperatoria' => 'Nota transoperatoria de enfermería', 'enf_postoperatoria' => 'Nota postoperatoria de enfermería',
    'enf_cuidados' => 'Cuidados postquirúrgicos',
    ];

    /** ¿Puede crear/editar (o firmar) este tipo de nota? Permiso nota.<clave>.crear / .firmar */



    /**
 * Matriz de permisos por módulo.
 *   clave => [título, icono, descripción, columnas[3], filas[]]
 *   fila  => ['t' => texto, 'd' => descripción, 'v' => ver, 'c' => capturar, 'f' => firmar/autorizar, 'n' => nivel (0|1)]
 *   fila de título: ['titulo' => 'Notas médicas']
 */
    public static function matriz(): array
    {
    static $m = null;
    if ($m !== null) return $m;
    $nota = fn(string $k, ?string $ver = null, string $d = '') => ['t' => self::NOTAS[$k], 'd' => $d, 'v' => $ver, 'c' => "nota.$k.crear", 'f' => "nota.$k.firmar", 'n' => 1];
    $V = ['Ver', 'Capturar', 'Firmar'];
    $A = ['Ver', 'Capturar', 'Autorizar'];
    return $m = [
        'inicio' => ['Inicio y pacientes', 'casa', 'Portada, búsqueda de pacientes, admisión y expediente.', $A, [
            ['t' => 'Portada', 'd' => 'Pantalla de bienvenida.', 'v' => 'inicio'],
            ['t' => 'Pacientes', 'd' => 'Buscar por expediente, atención, nombre o CURP. Capturar = admisión: registrar pacientes, ingresos y editar la ficha.', 'v' => 'pacientes', 'c' => 'admision.registrar'],
            ['t' => 'Expediente clínico', 'd' => 'Leer e imprimir notas, signos, indicaciones y estudios de cualquier paciente. Solo lectura.', 'v' => 'expediente'],
            ['t' => 'Exportar a Excel', 'd' => 'Descargar listas y reportes.', 'c' => 'exportar'],
        ]],
        'camas' => ['Camas', 'cama', 'Mapa de camas, censo y movimientos de pacientes.', $A, [
            ['t' => 'Mapa de camas y censo', 'd' => 'Ver ocupación, camas libres y en limpieza.', 'v' => 'camas'],
            ['t' => 'Estado de camas libres', 'd' => 'Marcar en limpieza, mantenimiento o lista. Para intendencia, mantenimiento y biomédica (ven el mapa sin datos de pacientes).', 'c' => 'camas.estado'],
            ['t' => 'Mover pacientes y dar altas', 'd' => 'Cambiar de cama, enviar a quirófano o recuperación y dar el alta administrativa.', 'c' => 'camas.asignar'],
        ]],
        'medico' => ['Médico', 'estetoscopio', 'Todo lo que el médico ve y captura en el panel del paciente.', $V, [
            ['t' => 'Entrar a Médico', 'd' => 'Mapa de camas y ficha del paciente. Capturar = tipo de sangre y datos clínicos de la ficha.', 'v' => 'medico', 'c' => 'medico.datos'],
            ['titulo' => 'Agendas'],
            ['t' => 'Agenda de consulta', 'd' => 'Mismo permiso que en Agendas.', 'v' => 'citas', 'c' => 'citas.programar'],
            ['t' => 'Agenda quirúrgica', 'd' => 'Mismo permiso que en Agendas.', 'v' => 'agenda', 'c' => 'agenda.programar'],
            ['titulo' => 'Expediente'],
            ['t' => 'Consulta externa', 'v' => 'medico.ver.consulta', 'c' => 'nota.nota_consulta.crear', 'f' => 'nota.nota_consulta.firmar'],
            ['t' => 'Historia clínica', 'v' => 'medico.ver.historia', 'c' => 'nota.historia_clinica.crear', 'f' => 'nota.historia_clinica.firmar'],
            ['titulo' => 'Notas médicas'],
            ['t' => 'Nota inicial de urgencias', 'd' => 'Desde el expediente.', 'c' => 'nota.nota_urgencias.crear', 'f' => 'nota.nota_urgencias.firmar'],
            ['t' => 'Nota de ingreso', 'v' => 'medico.ver.notas.ingreso', 'c' => 'nota.nota_ingreso.crear', 'f' => 'nota.nota_ingreso.firmar'],
            ['t' => 'Nota de evolución', 'v' => 'medico.ver.notas.evolucion', 'c' => 'nota.nota_evolucion.crear', 'f' => 'nota.nota_evolucion.firmar'],
            ['t' => 'Nota de interconsulta', 'v' => 'medico.ver.notas.interconsulta', 'c' => 'nota.nota_interconsulta.crear', 'f' => 'nota.nota_interconsulta.firmar'],
            ['t' => 'Nota referencia/traslado', 'v' => 'medico.ver.notas.referencia', 'c' => 'nota.nota_referencia.crear', 'f' => 'nota.nota_referencia.firmar'],
            ['t' => 'Nota neonatológica', 'v' => 'medico.ver.notas.neonatologica', 'c' => 'nota.nota_neonatologica.crear', 'f' => 'nota.nota_neonatologica.firmar'],
            ['t' => 'Partograma', 'v' => 'medico.ver.notas.partograma', 'c' => 'medico.partograma'],
            ['t' => 'Nota de egreso', 'v' => 'medico.ver.notas.egreso', 'c' => 'nota.nota_egreso.crear', 'f' => 'nota.nota_egreso.firmar'],
            ['t' => 'Nota de defunción', 'v' => 'medico.ver.notas.defuncion', 'c' => 'nota.nota_defuncion.crear', 'f' => 'nota.nota_defuncion.firmar'],
            ['t' => 'Resumen clínico', 'v' => 'medico.ver.notas.resumen', 'c' => 'nota.resumen_clinico.crear', 'f' => 'nota.resumen_clinico.firmar'],
            ['titulo' => 'Quirúrgicas'],
            ['t' => 'Programación quirúrgica', 'd' => 'Capturar = agendar, reprogramar y cancelar cirugías.', 'v' => 'medico.ver.quirurgicas.programacion', 'c' => 'agenda.programar'],
            $nota('nota_preoperatoria', null, 'Se escribe desde la programación.'),
            ['t' => 'Descripción intervención quirúrgica', 'v' => 'medico.ver.quirurgicas.descripcion', 'c' => 'nota.nota_postoperatoria.crear', 'f' => 'nota.nota_postoperatoria.firmar'],
            ['t' => 'Hoja anestésica', 'v' => 'medico.ver.quirurgicas.anestesica'],
            $nota('nota_preanestesica'), $nota('registro_anestesico'), $nota('nota_postanestesica'),
            ['titulo' => 'Tratamiento y resultados'],
            ['t' => 'Indicaciones médicas', 'd' => 'Capturar = escribir y suspender indicaciones.', 'v' => 'medico.ver.indicaciones', 'c' => 'indicaciones'],
            ['t' => 'Receta hospitalización', 'v' => 'medico.ver.receta', 'c' => 'recetas'],
            ['t' => 'Visualizar signos vitales', 'v' => 'medico.ver.signos'],
            ['titulo' => 'Laboratorio e Imagen'],
            ['t' => 'Resultados de estudios', 'd' => 'Aquí el médico pide laboratorio, imagen, patología y banco de sangre y ve los resultados. Capturar = solicitar.', 'v' => 'medico.ver.estudios', 'c' => 'estudios.solicitar'],
            ['titulo' => 'Egreso'],
            ['t' => 'Aviso de alta', 'v' => 'medico.ver.alta', 'c' => 'alta.aviso'],
            ['t' => 'Imprimir documentos', 'v' => 'medico.ver.imprimir'],
        ]],
        'enfermeria' => ['Enfermería', 'corazon', 'Todo lo que enfermería ve y captura en el panel del paciente.', $V, [
            ['t' => 'Entrar a Enfermería', 'd' => 'Mapa de camas y ficha del paciente.', 'v' => 'enfermeria'],
            ['titulo' => 'Agendas'],
            ['t' => 'Agenda de consulta', 'd' => 'Capturar = registrar llegada y agendar (mismo permiso que en Agendas).', 'v' => 'citas', 'c' => 'citas.programar'],
            ['t' => 'Agenda quirúrgica', 'd' => 'Capturar = control de sala: entrada a quirófano y término (pasa a recuperación).', 'v' => 'agenda', 'c' => 'agenda.estado'],
            ['titulo' => 'Gestión de camas'],
            ['t' => 'Cambio de habitación', 'd' => 'Capturar = mover al paciente (mismo permiso que Camas › Mover pacientes).', 'v' => 'enf.ver.camas.cambio', 'c' => 'camas.asignar'],
            ['t' => 'Paciente a quirófano', 'v' => 'enf.ver.camas.quirofano', 'c' => 'camas.asignar'],
            ['titulo' => 'Indicaciones'],
            ['t' => 'Indicaciones del médico', 'd' => 'Capturar = registrar una indicación verbal con testigo.', 'v' => 'enf.ver.indicaciones', 'c' => 'indicaciones.verbales'],
            ['titulo' => 'Registro clínico'],
            ['t' => 'Hospitalización', 'v' => 'enf.ver.registro.hospitalizacion'],
            ['t' => 'Quirófano', 'v' => 'enf.ver.registro.quirofano'],
            ['t' => 'Observación', 'v' => 'enf.ver.registro.observacion'],
            ['t' => 'Neonatal', 'v' => 'enf.ver.registro.neonatal'],
            ['t' => 'Transfusiones sanguíneas', 'v' => 'enf.ver.registro.transfusion'],
            ['t' => 'Terapia intensiva', 'v' => 'enf.ver.registro.terapia'],
            ['t' => 'Signos, líquidos, dispositivos y escalas', 'd' => 'Lo que se captura dentro de cada área y en Signos vitales.', 'c' => 'signos', 'n' => 1],
            $nota('nota_enfermeria'), $nota('nota_transfusion'), $nota('cirugia_segura'), $nota('enf_preoperatoria'),
            $nota('enf_transoperatoria'), $nota('enf_postoperatoria'), $nota('enf_cuidados'), $nota('hoja_enfermeria'),
            ['titulo' => 'Registros'],
            ['t' => 'Signos vitales', 'v' => 'enf.ver.signos', 'c' => 'signos'],
            ['t' => 'Registro de medicamentos', 'd' => 'Capturar = medicamento aplicado; anular un registro con motivo.', 'v' => 'enf.ver.medicamentos', 'c' => 'ministraciones'],
            ['t' => 'Registro de soluciones/aminas', 'v' => 'enf.ver.soluciones', 'c' => 'soluciones'],
            ['titulo' => 'Laboratorio e Imagen'],
            ['t' => 'Solicitud de estudios', 'd' => 'Capturar = pedir laboratorio, imagen, patología o banco de sangre por indicación del médico (mismo permiso que en Médico).', 'v' => 'enf.ver.estudios', 'c' => 'estudios.solicitar'],
            ['titulo' => 'Farmacia y documentos'],
            ['t' => 'Solicitar medicamentos a farmacia', 'v' => 'enf.ver.solicitar', 'c' => 'enfermeria.solicitar'],
            ['t' => 'Salidas de medicamentos', 'v' => 'enf.ver.salidas'],
            ['t' => 'Imprimir documentos', 'v' => 'enf.ver.imprimir'],
        ]],
        'laboratorio' => ['Laboratorio', 'estudios', 'Laboratorio clínico, banco de sangre y patología.', $A, [
            ['t' => 'Estudios de laboratorio', 'd' => 'Ver = solicitudes pendientes y resultados. Capturar = recibir muestra y subir o corregir resultados. Autorizar = quitar un resultado.', 'v' => 'estudios.laboratorio', 'c' => 'estudios.laboratorio.capturar', 'f' => 'estudios.laboratorio.anular'],
            ['t' => 'Banco de sangre', 'd' => 'Capturar = confirmar la atención de la solicitud (unidades entregadas).', 'v' => 'estudios.banco_sangre', 'c' => 'estudios.banco_sangre.capturar', 'f' => 'estudios.banco_sangre.anular'],
            ['t' => 'Estudios de patología', 'v' => 'estudios.patologia', 'c' => 'estudios.patologia.capturar', 'f' => 'estudios.patologia.anular'],
            ['t' => 'Catálogo de laboratorio', 'd' => 'Estudios que puede pedir el médico, preparación y precio.', 'c' => 'estudios.catalogo.laboratorio'],
        ]],
        'imagenologia' => ['Imagenología', 'imagen', 'Rayos X, ultrasonido, tomografía y demás estudios de gabinete.', $A, [
            ['t' => 'Estudios de imagen', 'd' => 'Ver = solicitudes y resultados. Capturar = subir interpretación e imágenes. Autorizar = quitar un resultado.', 'v' => 'estudios.imagen', 'c' => 'estudios.imagen.capturar', 'f' => 'estudios.imagen.anular'],
            ['t' => 'Catálogo de imagenología', 'c' => 'estudios.catalogo.imagen'],
        ]],
        'agendas' => ['Agendas', 'agenda', 'Agenda de consulta y agenda quirúrgica (en Médico y Enfermería).', $A, [
            ['t' => 'Agenda de consulta', 'd' => 'Citas de consulta externa. Capturar = agendar, confirmar, registrar llegada, reprogramar y cancelar. Atender la cita requiere escribir la nota de consulta.', 'v' => 'citas', 'c' => 'citas.programar'],
            ['t' => 'Agenda quirúrgica', 'd' => 'Calendario de quirófano por sala. Capturar = programar, reprogramar y cancelar cirugías.', 'v' => 'agenda', 'c' => 'agenda.programar'],
            ['t' => 'Control de sala', 'd' => 'Registrar la entrada del paciente a sala y el término de la cirugía (pasa a recuperación).', 'c' => 'agenda.estado'],
        ]],
        'farmacia' => ['Farmacia', 'farmacia', 'Farmacias y almacén.', $A, [
            ['t' => 'Existencias, lotes y caducidades', 'v' => 'farmacia'],
            ['t' => 'Farmacia Central', 'v' => 'farmacia.central'],
            ['t' => 'Farmacia Hospitalaria', 'v' => 'farmacia.hospitalaria'],
            ['t' => 'Farmacia Quirófano', 'v' => 'farmacia.quirofano'],
            ['t' => 'Registrar medicamentos y materiales', 'd' => 'Vale del paciente: agregar lo surtido y cargarlo a la cuenta.', 'c' => 'farmacia.surtir'],
            ['t' => 'Venta al público', 'c' => 'farmacia.venta'],
            ['t' => 'Manejar el almacén', 'd' => 'Entradas, surtir pedidos, devoluciones, catálogo y mínimos.', 'c' => 'farmacia.inventario'],
        ]],
        'caja' => ['Caja', 'caja', 'Cuentas de pacientes y cobros.', $A, [
            ['t' => 'Cuentas de pacientes', 'd' => 'Capturar = cargos y pagos. Autorizar = cancelar cargos o pagos y reabrir cuentas.', 'v' => 'caja', 'c' => 'caja.cobrar', 'f' => 'caja.descuentos'],
            ['t' => 'Corte de caja', 'v' => 'caja.corte'],
        ]],
        'configuracion' => ['Configuración', 'config', 'Catálogos del hospital.', $A, [
            ['t' => 'Camas y habitaciones', 'c' => 'config.camas'],
            ['t' => 'Personal y usuarios', 'd' => 'Alta de usuarios, contraseñas y firmas.', 'c' => 'config.personal'],
            ['t' => 'Diagnósticos CIE-10', 'c' => 'config.diagnosticos'],
            ['t' => 'Servicios y precios', 'c' => 'config.servicios'],
            ['t' => 'Aseguradoras', 'c' => 'config.aseguradoras'],
            ['t' => 'Dietas', 'c' => 'config.dietas'],
            ['t' => 'Especialidades', 'c' => 'config.especialidades'],
            ['t' => 'Imágenes del sistema', 'd' => 'Logos y encabezados de documentos.', 'c' => 'config.imagenes'],
        ]],
        'seguridad' => ['Seguridad', 'escudo', 'Permisos y auditoría.', $A, [
            ['t' => 'Roles y permisos', 'd' => 'Decidir qué ve y hace cada rol y cada persona. Solo para gente de confianza.', 'f' => 'config.roles'],
            ['t' => 'Auditoría', 'd' => 'Quién hizo qué, cuándo y desde dónde.', 'v' => 'auditoria'],
        ]],
    ];
    }

    /** Las tres columnas de una fila: [['v', clave], ['c', clave], ['f', clave]] (null si no aplica). */
    public static function fila(array $f): array
    {
    return ['v' => $f['v'] ?? null, 'c' => $f['c'] ?? null, 'f' => $f['f'] ?? null];
    }

    /** Claves de un módulo (sin repetir). */
    public static function clavesModulo(array $mod): array
    {
    $c = [];
    foreach ($mod[4] as $f) foreach (self::fila($f) as $k) if ($k) $c[$k] = true;
    return array_keys($c);
    }

    /**
 * Lista agrupada (para la ficha del personal y textos):
 * área => ['icono' => …, 'permisos' => [clave => [texto, descripción, operación, listo]]]
 */
    public static function catalogo(): array
    {
    static $cat = null;
    if ($cat !== null) return $cat;
    $cat = []; $vistos = [];
    $ops = ['v' => 'consultar', 'c' => 'registrar', 'f' => 'autorizar'];
    foreach (self::matriz() as [$titulo, $icono, , $cols, $filas]) {
        $grupo = ['icono' => $icono, 'permisos' => []];
        $seccion = '';
        foreach ($filas as $f) {
            if (isset($f['titulo'])) { $seccion = $f['titulo']; continue; }
            foreach (self::fila($f) as $col => $k) {
                if (!$k || isset($vistos[$k])) continue;
                $vistos[$k] = true;
                $i = array_search($col, ['v', 'c', 'f'], true);
                $texto = $f['t'] . ' · ' . mb_strtolower($cols[$i]);
                $grupo['permisos'][$k] = [$texto, $f['d'] ?? '', $ops[$col], true];
            }
        }
        $cat[$titulo] = $grupo;
    }
    return $cat;
    }

    /** Lista plana de claves válidas. */
    public static function claves(): array
    {
    $c = [];
    foreach (self::catalogo() as $g) $c = array_merge($c, array_keys($g['permisos']));
    return $c;
    }

    /** Texto de un permiso por su clave. */
    public static function texto(string $clave): string
    {
    foreach (self::catalogo() as $g) if (isset($g['permisos'][$clave])) return $g['permisos'][$clave][0];
    return $clave;
    }


    /** Módulo de seg_modulos (base anterior) al que pertenece cada grupo de permisos. */
    public const MODULOS_SEG = ['inicio' => 1, 'camas' => 1, 'caja' => 1, 'medico' => 2, 'agendas' => 2, 'enfermeria' => 3, 'farmacia' => 4,
        'laboratorio' => 7, 'imagenologia' => 9, 'configuracion' => 13, 'seguridad' => 13];

    /** id_modulo de seg_modulos para una clave de permiso. */
    public static function moduloDe(string $clave): int
    {
        foreach (self::matriz() as $k => $mod) if (in_array($clave, self::clavesModulo($mod), true)) return self::MODULOS_SEG[$k] ?? 1;
        if (str_starts_with($clave, 'nota.')) return 2;
        return 1;
    }

    /** Permisos que dan entrada a alguna pestaña de Configuración. */
    public static function config(): array
    {
    return array_merge(array_values(array_filter(self::claves(), fn($p) => str_starts_with($p, 'config.'))), ['auditoria']);
    }

    /**
 * Lo que vería un rol: opciones del menú y pestañas de Configuración.
 * [texto => permisos que lo habilitan (basta uno)]
 */
    public static function vistaPreviaRol(): array
    {
    return [
        'Menú lateral' => [
            'Inicio'            => ['inicio'],
            'Administrativo'    => ['pacientes', 'admision.registrar', 'camas', 'caja', 'caja.cobrar', 'caja.corte'],
            'Enfermería'        => ['enfermeria'],
            'Médico'            => ['medico'],
            'Farmacia'          => ['farmacia'],
            'Laboratorio e Imagen' => ['estudios.laboratorio', 'estudios.banco_sangre', 'estudios.patologia', 'estudios.catalogo.laboratorio', 'estudios.imagen', 'estudios.catalogo.imagen'],
            'Configuración'     => self::config(),
        ],
        'Pestañas de Configuración' => [
            'Camas'            => ['config.camas'],
            'Personal'         => ['config.personal'],
            'Roles y permisos' => ['config.roles'],
            'Diagnósticos'     => ['config.diagnosticos'],
            'Servicios'        => ['config.servicios'],
            'Aseguradoras'     => ['config.aseguradoras'],
            'Dietas'           => ['config.dietas'],
            'Especialidades'   => ['config.especialidades'],
            'Imágenes'         => ['config.imagenes'],
            'Auditoría'        => ['auditoria'],
        ],
        'Pestañas de Administrativo' => [
            'Gestión de pacientes'                => ['pacientes'],
            'Nuevo paciente (admisión)'           => ['admision.registrar'],
            'Gestión de cuentas'                  => ['caja'],
            'Corte de caja'                       => ['caja.corte'],
            'Censo'                               => ['camas'],
            'Servicios'                           => ['config.servicios'],
            'Pago de servicios externos'          => ['caja.cobrar'],
            'Registrar medicamentos y materiales' => ['farmacia.surtir'],
        ],
        'Farmacias' => [
            'Farmacia Central'      => ['farmacia.central'],
            'Farmacia Hospitalaria' => ['farmacia.hospitalaria'],
            'Farmacia Quirófano'    => ['farmacia.quirofano'],
            'Surtir pedidos, entradas y compras' => ['farmacia.inventario'],
        ],
    ];
    }
}
