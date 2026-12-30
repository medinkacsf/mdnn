<?php
/*
 * Tipos de nota sobre las tablas de la base anterior (SIMA).
 * Cada tipo dice en qué tabla vive, cuál es su llave, su fecha y su autor, y qué columnas
 * se capturan con su etiqueta (tomada de las pantallas originales de SIMA, con los requisitos de la NOM-004).
 *
 *   'campo'  = columna de la tabla.
 *   tipo 'signos'       = TA, FC, FR, temperatura, SpO2, peso y talla. Si la tabla tiene esas columnas
 *                         se dicen en 'cols'; si no, se guardan en signos_vitales con la misma fecha (como SIMA).
 *   tipo 'diagnosticos' = texto con claves CIE-10; al firmar se registran en diag_pac.
 *   Las columnas estado_nota, firmada_en, hash_firma, rectifica_a, anulada_por y motivo_anulacion
 *   son las que se agregaron a las 36 tablas de notas.
 */

/** Signos que la tabla guarda en sus propias columnas: [clave del formulario => columna]. */
const SV_COLUMNAS_SIMA = ['ta_s' => 'p_sistol', 'ta_d' => 'p_diastol', 'fc' => 'fcard', 'fr' => 'fresp', 'temp' => 'temper', 'spo2' => 'satoxi', 'peso' => 'peso', 'talla' => 'talla'];
const SV_COLUMNAS_URG = ['ta_s' => 'p_sistolica', 'ta_d' => 'p_diastolica', 'fc' => 'f_card', 'fr' => 'f_resp', 'temp' => 'temp', 'spo2' => 'sat_oxigeno', 'peso' => 'peso', 'talla' => 'talla'];

function tipos_nota_sima(): array
{
    static $t = null;
    if ($t !== null) return $t;
    $sv = fn(array $cols = []) => ['campo' => '_signos', 'etiqueta' => 'Signos vitales', 'tipo' => 'signos', 'requerido' => true, 'cols' => $cols];
    $guia = ['campo' => 'guia', 'etiqueta' => 'Guía de práctica clínica', 'tipo' => 'texto', 'requerido' => false];
    $t = [
        'historia_clinica' => [
            'id' => 1, 'nombre' => 'Historia clínica', 'numeral_nom' => '6.1', 'area' => 'medico', 'orden' => 1,
            'tabla' => 'dat_hclinica', 'pk' => 'id_hc', 'fecha' => 'fec_hc', 'usuario' => 'id_usua', 'por_paciente' => true,
            'campos' => [
                ['campo' => '_interrogatorio', 'etiqueta' => 'Interrogatorio', 'tipo' => 'seccion'],
                ['campo' => 'tip_hc', 'etiqueta' => 'Tipo de interrogatorio', 'tipo' => 'opciones', 'requerido' => true, 'opciones' => ['DIRECTO', 'INDIRECTO', 'MIXTO']],
                ['campo' => 'hc_her', 'etiqueta' => 'Antecedentes heredo-familiares', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'hc_her_o', 'etiqueta' => 'Otros antecedentes heredo-familiares', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'hc_otro', 'etiqueta' => 'Antecedentes personales no patológicos', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'hc_pato', 'etiqueta' => 'Antecedentes personales patológicos', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'hc_pato_cual', 'etiqueta' => 'Traumáticos', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'hc_adic_cual', 'etiqueta' => 'Tabaco, alcohol y otras sustancias', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'hc_enf_cual', 'etiqueta' => 'Otros antecedentes personales patológicos', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'hc_ale', 'etiqueta' => 'Alergias', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => '_go', 'etiqueta' => 'Gineco-obstétricos (en mujeres)', 'tipo' => 'seccion'],
                ['campo' => 'hc_men', 'etiqueta' => 'Menarca', 'tipo' => 'texto', 'requerido' => false],
                ['campo' => 'hc_ritmo', 'etiqueta' => 'Ritmo', 'tipo' => 'texto', 'requerido' => false],
                ['campo' => 'hc_ges', 'etiqueta' => 'Gestas', 'tipo' => 'texto', 'requerido' => false],
                ['campo' => 'hc_par', 'etiqueta' => 'Partos', 'tipo' => 'texto', 'requerido' => false],
                ['campo' => 'hc_ces', 'etiqueta' => 'Cesáreas', 'tipo' => 'texto', 'requerido' => false],
                ['campo' => 'hc_abo', 'etiqueta' => 'Abortos', 'tipo' => 'texto', 'requerido' => false],
                ['campo' => 'hc_fechafur', 'etiqueta' => 'Fecha de última regla', 'tipo' => 'fecha', 'requerido' => false],
                ['campo' => '_pa', 'etiqueta' => 'Padecimiento actual', 'tipo' => 'seccion'],
                ['campo' => 'hc_pade', 'etiqueta' => 'Padecimiento actual', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => '_ap', 'etiqueta' => 'Interrogatorio por aparatos y sistemas', 'tipo' => 'seccion'],
                ['campo' => 'cardio', 'etiqueta' => 'Cardiovascular', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'respira', 'etiqueta' => 'Respiratorio', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'gastro', 'etiqueta' => 'Gastrointestinal', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'genito', 'etiqueta' => 'Genitourinario', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'hematico', 'etiqueta' => 'Hemático y linfático', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'endocrino', 'etiqueta' => 'Endócrino', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'nervioso', 'etiqueta' => 'Nervioso', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'musculo', 'etiqueta' => 'Musculoesquelético', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'anexos', 'etiqueta' => 'Piel, mucosas y anexos', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => '_ef', 'etiqueta' => 'Exploración física', 'tipo' => 'seccion'],
                $sv(SV_COLUMNAS_URG),
                ['campo' => 'habitus', 'etiqueta' => 'Habitus exterior', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'cabeza', 'etiqueta' => 'Cabeza', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'neuro', 'etiqueta' => 'Neurológico', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'cuello', 'etiqueta' => 'Cuello', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'torax', 'etiqueta' => 'Tórax', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'abdomen', 'etiqueta' => 'Abdomen', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'genitales', 'etiqueta' => 'Genitales', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'extrem', 'etiqueta' => 'Extremidades', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'piel', 'etiqueta' => 'Piel', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => '_res', 'etiqueta' => 'Estudios y tratamiento', 'tipo' => 'seccion'],
                ['campo' => 'hc_lab', 'etiqueta' => 'Laboratorio', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'hc_gabi', 'etiqueta' => 'Gabinete', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'hc_res_o', 'etiqueta' => 'Otros resultados', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'hc_te', 'etiqueta' => 'Terapéutica empleada y resultados previos', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'hc_ta', 'etiqueta' => 'Terapéutica actual', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'des_diag', 'etiqueta' => 'Diagnósticos o problemas clínicos', 'tipo' => 'diagnosticos', 'requerido' => true],
                ['campo' => 'diag_prev', 'etiqueta' => 'Diagnósticos previos', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'hc_vid', 'etiqueta' => 'Pronóstico para la vida', 'tipo' => 'opciones', 'requerido' => true, 'opciones' => ['BUENO', 'REGULAR', 'MALO', 'RESERVADO']],
                ['campo' => 'hc_def', 'etiqueta' => 'Pronóstico para la función', 'tipo' => 'opciones', 'requerido' => true, 'opciones' => ['BUENO', 'REGULAR', 'MALO', 'RESERVADO']],
                $guia,
            ],
        ],
        'nota_urgencias' => [
            'id' => 2, 'nombre' => 'Nota inicial de urgencias', 'numeral_nom' => '7.1', 'area' => 'medico', 'orden' => 2,
            'tabla' => 'dat_c_urgen', 'pk' => 'id_c_urgen', 'fecha' => 'fecha_urgen', 'usuario' => 'id_usua',
            'campos' => [
                $sv(),
                ['campo' => 'motcon_cu', 'etiqueta' => 'Motivo de la atención', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'pad_cu', 'etiqueta' => 'Padecimiento actual (resumen del interrogatorio)', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'trau_cu', 'etiqueta' => 'Antecedentes traumáticos', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'quir_cu', 'etiqueta' => 'Antecedentes quirúrgicos', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'aler_cu', 'etiqueta' => 'Alergias', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'exp_cu', 'etiqueta' => 'Exploración física y estado mental', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'proc_cu', 'etiqueta' => 'Resultados relevantes de estudios', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'des_diag', 'etiqueta' => 'Diagnósticos o problemas clínicos', 'tipo' => 'diagnosticos', 'requerido' => true],
                ['campo' => 'trat_cu', 'etiqueta' => 'Tratamiento', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'do_cu', 'etiqueta' => 'Pronóstico', 'tipo' => 'pronostico', 'requerido' => true],
                ['campo' => 'dest_cu', 'etiqueta' => 'Destino', 'tipo' => 'opciones', 'requerido' => false, 'opciones' => ['ALTA A DOMICILIO', 'OBSERVACIÓN', 'HOSPITALIZACIÓN', 'QUIRÓFANO', 'TERAPIA INTENSIVA', 'TRASLADO']],
            ],
        ],
        'nota_ingreso' => [
            'id' => 3, 'nombre' => 'Nota de ingreso a hospitalización', 'numeral_nom' => '8.1', 'area' => 'medico', 'orden' => 3,
            'tabla' => 'dat_not_ingreso', 'pk' => 'id_not_ingreso', 'fecha' => 'fecha_dat_ingreso', 'usuario' => 'id_usua',
            'campos' => [
                $sv(),
                ['campo' => 'mot_ingreso', 'etiqueta' => 'Motivo de ingreso hospitalario', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'resinterr_i', 'etiqueta' => 'Resumen del interrogatorio', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'expfis_i', 'etiqueta' => 'Exploración física y estado mental', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'resaux_i', 'etiqueta' => 'Resultados de estudios de los servicios auxiliares de diagnóstico y tratamiento', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'des_diag', 'etiqueta' => 'Diagnósticos o problemas clínicos', 'tipo' => 'diagnosticos', 'requerido' => true],
                ['campo' => 'plan_i', 'etiqueta' => 'Plan de estudio y/o tratamiento', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'pron_i', 'etiqueta' => 'Pronóstico', 'tipo' => 'pronostico', 'requerido' => true],
                $guia,
            ],
        ],
        'nota_evolucion' => [
            'id' => 4, 'nombre' => 'Nota de evolución', 'numeral_nom' => '6.2', 'area' => 'medico', 'orden' => 4,
            'tabla' => 'dat_nevol', 'pk' => 'id_ne', 'fecha' => 'fecha_nu', 'usuario' => 'id_usua',
            'campos' => [
                $sv(),
                ['campo' => 'problema', 'etiqueta' => 'Paciente (edad, género, diagnósticos y tratamientos previos)', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'subjetivo', 'etiqueta' => 'Subjetivo: síntomas, hábitos y a qué atribuye el padecimiento', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'objetivo', 'etiqueta' => 'Objetivo: exploración física', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'analisis', 'etiqueta' => 'Análisis: diagnósticos y correlación con los estudios', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'des_diag', 'etiqueta' => 'Diagnósticos o problemas clínicos', 'tipo' => 'diagnosticos', 'requerido' => true],
                ['campo' => 'plan', 'etiqueta' => 'Plan: tratamiento, medicamentos (dosis, vía y periodicidad) y recomendaciones', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'px', 'etiqueta' => 'Pronóstico (para la vida y la función)', 'tipo' => 'pronostico', 'requerido' => true],
                ['campo' => 'edosalud', 'etiqueta' => 'Estado de salud', 'tipo' => 'opciones', 'requerido' => false, 'opciones' => ['ESTABLE', 'DELICADO', 'GRAVE', 'MUY GRAVE']],
                $guia,
            ],
        ],
        'nota_interconsulta' => [
            'id' => 5, 'nombre' => 'Nota de interconsulta', 'numeral_nom' => '6.3', 'area' => 'medico', 'orden' => 5,
            'tabla' => 'dat_not_inter', 'pk' => 'id_inter', 'fecha' => 'fecha_inter', 'usuario' => 'id_usua',
            'campos' => [
                $sv(),
                ['campo' => 'espec', 'etiqueta' => 'Especialidad que se consulta', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'motinter', 'etiqueta' => 'Motivo de la interconsulta', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'riefeinter', 'etiqueta' => 'Resumen del interrogatorio, exploración física y estado mental', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'revlinter', 'etiqueta' => 'Resultados relevantes de estudios', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'probinter', 'etiqueta' => 'Diagnósticos o problemas clínicos', 'tipo' => 'diagnosticos', 'requerido' => true],
                ['campo' => 'tratprocinter', 'etiqueta' => 'Tratamiento', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'procinter', 'etiqueta' => 'Pronóstico', 'tipo' => 'pronostico', 'requerido' => true],
                ['campo' => 'criteinter', 'etiqueta' => 'Criterios diagnósticos', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'planinter', 'etiqueta' => 'Plan de estudios', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'sugdiaginter', 'etiqueta' => 'Sugerencias diagnósticas y de tratamiento', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'guia', 'etiqueta' => 'Guía de práctica clínica', 'tipo' => 'texto', 'requerido' => false],
            ],
        ],
        'nota_referencia' => [
            'id' => 6, 'nombre' => 'Nota de referencia / traslado', 'numeral_nom' => '6.4', 'area' => 'medico', 'orden' => 6,
            'tabla' => 'dat_traslado', 'pk' => 'id_traslado', 'fecha' => 'horenv', 'usuario' => 'id_usua',
            'campos' => [
                $sv(),
                ['campo' => 'env', 'etiqueta' => 'Establecimiento que envía', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'rec', 'etiqueta' => 'Establecimiento receptor', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'docenv', 'etiqueta' => 'Médico que envía', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'docrec', 'etiqueta' => 'Médico que recibe', 'tipo' => 'texto', 'requerido' => false],
                ['campo' => 'resumclin', 'etiqueta' => 'Resumen clínico (incluye estado actual)', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'motenv', 'etiqueta' => 'Motivo de envío', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'imdiagn', 'etiqueta' => 'Impresión diagnóstica', 'tipo' => 'diagnosticos', 'requerido' => true],
                ['campo' => 'ter', 'etiqueta' => 'Terapéutica empleada', 'tipo' => 'texto_largo', 'requerido' => true],
                $guia,
            ],
        ],
        'nota_egreso' => [
            'id' => 10, 'nombre' => 'Nota de egreso', 'numeral_nom' => '8.9', 'area' => 'medico', 'orden' => 10,
            'tabla' => 'dat_egreso', 'pk' => 'id_egreso', 'fecha' => 'fech_egreso', 'usuario' => 'id_usua',
            'campos' => [
                $sv(),
                ['campo' => 'dias', 'etiqueta' => 'Días de estancia', 'tipo' => 'numero', 'requerido' => true, 'min' => 0, 'max' => 9999],
                ['campo' => 'diag_eg', 'etiqueta' => 'Diagnóstico de ingreso', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'reingreso', 'etiqueta' => 'Reingreso por la misma afección en el año', 'tipo' => 'opciones', 'requerido' => true, 'opciones' => ['NO', 'SI']],
                ['campo' => 'cond', 'etiqueta' => 'Motivo del egreso', 'tipo' => 'opciones', 'requerido' => true, 'opciones' => ['MEJORÍA', 'CURACIÓN', 'ALTA VOLUNTARIA', 'TRASLADO', 'MÁXIMO BENEFICIO', 'DEFUNCIÓN']],
                ['campo' => 'res_clin', 'etiqueta' => 'Resumen de la evolución y estado actual', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'diagfinal', 'etiqueta' => 'Diagnósticos finales', 'tipo' => 'diagnosticos', 'requerido' => true],
                ['campo' => 'cirrealizada', 'etiqueta' => 'Cirugía realizada', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'manejodur', 'etiqueta' => 'Manejo durante la estancia (medicamentos relevantes)', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'trat', 'etiqueta' => 'Medicamentos prescritos al egreso', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'edo', 'etiqueta' => 'Estado del paciente al momento del alta', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'probclip', 'etiqueta' => 'Problemas clínicos pendientes', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'px', 'etiqueta' => 'Pronóstico', 'tipo' => 'pronostico', 'requerido' => true],
                ['campo' => 'exes', 'etiqueta' => 'Plan de manejo y tratamiento', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'cuid', 'etiqueta' => 'Recomendaciones para la vigilancia ambulatoria', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'pcita', 'etiqueta' => 'Próxima cita', 'tipo' => 'fecha', 'requerido' => false],
                ['campo' => 'hcita', 'etiqueta' => 'Hora de la cita', 'tipo' => 'hora', 'requerido' => false],
                $guia,
            ],
        ],
        'nota_defuncion' => [
            'id' => 14, 'nombre' => 'Nota de defunción', 'numeral_nom' => '8.9.4', 'area' => 'medico', 'orden' => 14,
            'tabla' => 'defuncion', 'pk' => 'id_def', 'fecha' => 'fecha', 'usuario' => 'id_usua',
            'campos' => [
                ['campo' => 'defuncion', 'etiqueta' => 'Nota de defunción (causas, hora y circunstancias)', 'tipo' => 'texto_largo', 'requerido' => true],
            ],
        ],
        'resumen_clinico' => [
            'id' => 15, 'nombre' => 'Resumen clínico', 'numeral_nom' => '5.8', 'area' => 'medico', 'orden' => 15,
            'tabla' => 'resumen_clinico', 'pk' => 'id_resum', 'fecha' => 'fecha', 'usuario' => 'id_usua',
            'campos' => [
                ['campo' => 'resum_clinico', 'etiqueta' => 'Resumen clínico', 'tipo' => 'texto_largo', 'requerido' => true],
                $guia,
            ],
        ],
        'nota_consulta' => [
            'id' => 12, 'nombre' => 'Nota de consulta', 'numeral_nom' => '6.2', 'area' => 'medico', 'orden' => 12,
            'tabla' => 'dat_c_obs', 'pk' => 'id_triage', 'fecha' => 'fecha_t', 'usuario' => 'id_usua',
            'campos' => [
                $sv(SV_COLUMNAS_URG),
                ['campo' => 'espec', 'etiqueta' => 'Especialidad', 'tipo' => 'texto', 'requerido' => false],
                ['campo' => 'subjetivo', 'etiqueta' => 'Subjetivo: motivo de consulta y padecimiento', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'objetivo', 'etiqueta' => 'Objetivo: exploración física', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'analisis', 'etiqueta' => 'Análisis', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'diagno_desc', 'etiqueta' => 'Diagnósticos o problemas clínicos', 'tipo' => 'diagnosticos', 'requerido' => true],
                ['campo' => 'plan', 'etiqueta' => 'Plan y tratamiento', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'pronostico', 'etiqueta' => 'Pronóstico', 'tipo' => 'pronostico', 'requerido' => true],
                ['campo' => 'destino', 'etiqueta' => 'Destino', 'tipo' => 'opciones', 'requerido' => false, 'opciones' => ['DOMICILIO', 'OBSERVACIÓN', 'HOSPITALIZACIÓN', 'QUIRÓFANO', 'TRASLADO']],
            ],
        ],
        'nota_neonatologica' => [
            'id' => 13, 'nombre' => 'Nota neonatológica', 'numeral_nom' => '6.2', 'area' => 'medico', 'orden' => 13,
            'tabla' => 'dat_not_neona', 'pk' => 'id_neona', 'fecha' => 'fecha_neona', 'usuario' => 'id_usua',
            'campos' => [
                ['campo' => 'idrecien_nacido', 'etiqueta' => 'Identificación del recién nacido', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'fecnacimiento', 'etiqueta' => 'Fecha de nacimiento', 'tipo' => 'fecha', 'requerido' => true],
                ['campo' => 'horanac', 'etiqueta' => 'Hora de nacimiento', 'tipo' => 'hora', 'requerido' => true],
                $sv(SV_COLUMNAS_SIMA),
                ['campo' => 'apgar', 'etiqueta' => 'Apgar', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'silver', 'etiqueta' => 'Silverman', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'an', 'etiqueta' => 'Anomalías congénitas', 'tipo' => 'texto', 'requerido' => false],
                ['campo' => 'pac_neon', 'etiqueta' => 'Paciente (diagnósticos y tratamientos previos)', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'subjetivo_neon', 'etiqueta' => 'Subjetivo', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'objetivo_neon', 'etiqueta' => 'Objetivo: exploración física', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'analisis_neon', 'etiqueta' => 'Análisis', 'tipo' => 'diagnosticos', 'requerido' => true],
                ['campo' => 'plan_neon', 'etiqueta' => 'Plan', 'tipo' => 'texto_largo', 'requerido' => true],
                ['campo' => 'px_neon', 'etiqueta' => 'Pronóstico', 'tipo' => 'pronostico', 'requerido' => true],
                ['campo' => 'edosalud_neon', 'etiqueta' => 'Estado de salud del recién nacido', 'tipo' => 'opciones', 'requerido' => false, 'opciones' => ['ESTABLE', 'DELICADO', 'GRAVE', 'MUY GRAVE']],
                $guia,
            ],
        ],
        'nota_transfusion' => [
            'id' => 19, 'nombre' => 'Nota de transfusión', 'numeral_nom' => 'NOM-253', 'area' => 'medico', 'orden' => 19,
            'tabla' => 'dat_trasfucion', 'pk' => 'id_tras', 'fecha' => 'fecha_act', 'usuario' => 'id_usua',
            'campos' => [
                ['campo' => 'fec_tras', 'etiqueta' => 'Fecha de la transfusión', 'tipo' => 'fecha', 'requerido' => true],
                ['campo' => 'num_tras', 'etiqueta' => 'Número de transfusión', 'tipo' => 'numero', 'requerido' => true, 'min' => 1, 'max' => 999],
                ['campo' => 'cont_tras', 'etiqueta' => 'Contenido (componente sanguíneo)', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'fol_tras', 'etiqueta' => 'Folio de la unidad', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'san_tras', 'etiqueta' => 'Grupo y Rh', 'tipo' => 'opciones', 'requerido' => true, 'opciones' => ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-']],
                ['campo' => 'hb_tras', 'etiqueta' => 'Hemoglobina', 'tipo' => 'numero', 'requerido' => false, 'unidad' => 'g/dL', 'min' => 0, 'max' => 30],
                ['campo' => 'hto_tras', 'etiqueta' => 'Hematocrito', 'tipo' => 'numero', 'requerido' => false, 'unidad' => '%', 'min' => 0, 'max' => 100],
                ['campo' => 'vol_tras', 'etiqueta' => 'Volumen', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'inicio_tras', 'etiqueta' => 'Hora de inicio', 'tipo' => 'hora', 'requerido' => true],
                ['campo' => 'fin_tras', 'etiqueta' => 'Hora de término', 'tipo' => 'hora', 'requerido' => false],
                $sv(['ta_s' => 'p_sistol', 'ta_d' => 'p_diastol', 'fc' => 'fcard', 'temp' => 'temper']),
                ['campo' => 'med_tras', 'etiqueta' => 'Médico que indica', 'tipo' => 'texto', 'requerido' => true],
                ['campo' => 'ev_tras', 'etiqueta' => 'Eventos durante la transfusión', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'ev_traspost', 'etiqueta' => 'Reacciones adversas', 'tipo' => 'texto_largo', 'requerido' => false],
                ['campo' => 'edo_tras', 'etiqueta' => 'Estado del paciente al terminar', 'tipo' => 'texto_largo', 'requerido' => true],
            ],
        ],
        'nota_enfermeria' => [
            'id' => 18, 'nombre' => 'Nota de enfermería', 'numeral_nom' => '9.1', 'area' => 'enfermeria', 'orden' => 18,
            'tabla' => 'nota_enf_hosp', 'pk' => 'id_nota_enf', 'fecha' => 'fecha_registro', 'usuario' => 'id_usua',
            'campos' => [
                ['campo' => 'turno', 'etiqueta' => 'Turno', 'tipo' => 'opciones', 'requerido' => true, 'opciones' => ['MATUTINO', 'VESPERTINO', 'NOCTURNO']],
                ['campo' => 'hora', 'etiqueta' => 'Hora', 'tipo' => 'hora', 'requerido' => true],
                ['campo' => 'notaenf', 'etiqueta' => 'Nota de enfermería (estado del paciente, procedimientos y observaciones)', 'tipo' => 'texto_largo', 'requerido' => true],
            ],
            'al_guardar' => fn(array $fila) => $fila + ['fecha' => date('Y-m-d')],
        ],
    ];
    foreach ($t as $k => &$x) $x += ['clave' => $k, 'version' => 1, 'activo' => 1];
    return $t;
}
