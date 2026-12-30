{{-- Ficha de identificación del paciente (Admisión y Editar ficha). Espera $paciente (arreglo; [] si es nuevo). --}}
@php
    $paciente = $paciente ?? [];
    $v = fn (string $c) => (string) ($paciente[$c] ?? '');
    $sel = fn (string $c, $val) => (string) ($paciente[$c] ?? '') === (string) $val ? 'selected' : '';
    $entidades = entidades_lista();
    $nacionalidades = catalogo_oficial('nacionalidad');
    $religiones = catalogo_oficial('religion', true);
    $lenguas = catalogo_oficial('lengua_indigena', true);
    $escolaridades = escolaridades_catalogo();
    $g = $paciente['escolaridad'] ?? '';
    $nac = $paciente['nacionalidad_id'] ?? (empty($paciente) ? array_key_first($nacionalidades) : '');
    $vive_otro = !empty($paciente['entidad_residencia_clave']) && ($paciente['entidad_residencia_clave'] ?? '') !== ($paciente['entidad_nacimiento_clave'] ?? '');
    $formacion = !empty($paciente['formacion_clave']) ? $paciente['formacion_clave'] . ' · ' . $paciente['formacion'] : $v('formacion');
@endphp
<h3 class="campo--completo formulario__titulo">Datos del paciente</h3>
<div class="campo"><label class="campo__etiqueta" for="pa_primer_apellido">Primer apellido <span class="req">*</span></label><input class="entrada entrada--mayus" id="pa_primer_apellido" name="primer_apellido" value="{{ $v('primer_apellido') }}" required maxlength="80"></div>
<div class="campo"><label class="campo__etiqueta" for="pa_segundo_apellido">Segundo apellido</label><input class="entrada entrada--mayus" id="pa_segundo_apellido" name="segundo_apellido" value="{{ $v('segundo_apellido') }}" maxlength="80"></div>
<div class="campo"><label class="campo__etiqueta" for="pa_nombre">Nombre(s) <span class="req">*</span></label><input class="entrada entrada--mayus" id="pa_nombre" name="nombre" value="{{ $v('nombre') }}" required maxlength="80"></div>
<div class="campo"><label class="campo__etiqueta" for="pa_fecha_nacimiento">Fecha de nacimiento <span class="req">*</span></label><input class="entrada" type="date" id="pa_fecha_nacimiento" name="fecha_nacimiento" value="{{ substr($v('fecha_nacimiento'), 0, 10) }}" required max="{{ date('Y-m-d') }}"></div>
<div class="campo"><label class="campo__etiqueta" for="pa_entidad_nacimiento_clave">Estado de nacimiento</label>
    <select class="entrada" id="pa_entidad_nacimiento_clave" name="entidad_nacimiento_clave"><option value="">Seleccionar…</option>
        @foreach ($entidades as $en)<option value="{{ $en['clave'] }}" data-curp="{{ $en['clave_curp'] }}" {{ $sel('entidad_nacimiento_clave', $en['clave']) }}>{{ $en['nombre'] }}</option>@endforeach
        <option value="88" data-curp="NE" {{ $sel('entidad_nacimiento_clave', '88') }}>Nacido en el extranjero</option>
    </select></div>
<div class="campo"><label class="campo__etiqueta" for="pa_sexo">Sexo <span class="req">*</span></label>
    <select class="entrada" id="pa_sexo" name="sexo" required><option value="">Seleccionar…</option>
        @foreach (SEXOS as $k => $t)<option value="{{ $k }}" {{ $sel('sexo', $k) }}>{{ $t }}</option>@endforeach
    </select></div>
<div class="campo"><label class="campo__etiqueta" for="pa_curp">CURP</label><input class="entrada entrada--mayus entrada--mono" id="pa_curp" name="curp" value="{{ $v('curp') }}" maxlength="18" pattern="[A-Za-z0-9]{18}" title="18 letras y números" data-curp-auto>
    <span class="campo__ayuda" data-curp-ayuda>Se calcula sola con nombre, apellidos, fecha, sexo y estado de nacimiento.</span></div>
<div class="campo"><label class="campo__etiqueta" for="pa_estado_civil">Estado civil</label>
    <select class="entrada" id="pa_estado_civil" name="estado_civil"><option value="">Seleccionar…</option>
        @foreach (ESTADOS_CIVILES as $t)<option {{ $sel('estado_civil', $t) }}>{{ $t }}</option>@endforeach
    </select></div>
<div class="campo"><label class="campo__etiqueta" for="pa_nacionalidad_id">Nacionalidad</label>
    <select class="entrada" id="pa_nacionalidad_id" name="nacionalidad_id"><option value="">Seleccionar…</option>
        @foreach ($nacionalidades as $id => $t)<option value="{{ $id }}" @selected((string) $nac === (string) $id)>{{ $t }}</option>@endforeach
    </select></div>
<div class="campo"><label class="campo__etiqueta" for="pa_religion_id">Religión</label>
    <select class="entrada" id="pa_religion_id" name="religion_id"><option value="">Seleccionar…</option>
        @foreach ($religiones as $grupo => $ops)<optgroup label="{{ $grupo }}">@foreach ($ops as $id => $t)<option value="{{ $id }}" {{ $sel('religion_id', $id) }}>{{ $t }}</option>@endforeach</optgroup>@endforeach
    </select></div>
<div class="campo"><label class="campo__etiqueta" for="pa_ocupacion">Ocupación</label><input class="entrada" id="pa_ocupacion" name="ocupacion" value="{{ $v('ocupacion') }}" maxlength="80"></div>
<div class="campo"><label class="campo__etiqueta" for="pa_escolaridad">Escolaridad</label>
    <select class="entrada" id="pa_escolaridad" name="escolaridad" data-escolaridad><option value="">Seleccionar…</option>
        @foreach ($escolaridades as $gr => [$t, $n])<option value="{{ $gr }}" data-n="{{ $n }}" @selected((string) $g === (string) $gr)>{{ $t }}</option>@endforeach
    </select></div>
<div class="campo" data-formacion @if ($g === '' || $g === null || ($escolaridades[(int) $g][1] ?? 1) < 2) hidden @endif><label class="campo__etiqueta" for="pa_formacion">Formación académica</label>
    <input class="entrada" id="pa_formacion" name="formacion" value="{{ $formacion }}" maxlength="130" list="dl-formacion" autocomplete="off" placeholder="Escribe la carrera o especialidad"
           data-buscar-catalogo="{{ url('catalogos/buscar') }}?c=formacion&g={{ $g }}">
    <datalist id="dl-formacion"></datalist></div>
<div class="campo"><label class="campo__etiqueta" for="pa_indigena">¿Se considera indígena?</label>
    <select class="entrada" id="pa_indigena" name="indigena"><option value="">Seleccionar…</option>
        @foreach (['SI' => 'Sí', 'NO' => 'No', 'NE' => 'No responde'] as $k => $t)<option value="{{ $k }}" {{ $sel('indigena', $k) }}>{{ $t }}</option>@endforeach
    </select></div>
<div class="campo" data-depende="pa_indigena=SI" @if (($paciente['indigena'] ?? '') !== 'SI') hidden @endif><label class="campo__etiqueta" for="pa_habla_lengua_indigena">¿Habla alguna lengua indígena?</label>
    <select class="entrada" id="pa_habla_lengua_indigena" name="habla_lengua_indigena"><option value="">Seleccionar…</option>
        @foreach (['SI' => 'Sí', 'NO' => 'No', 'NE' => 'No responde'] as $k => $t)<option value="{{ $k }}" {{ $sel('habla_lengua_indigena', $k) }}>{{ $t }}</option>@endforeach
    </select></div>
<div class="campo" data-depende="pa_indigena=SI pa_habla_lengua_indigena=SI" @if (($paciente['indigena'] ?? '') !== 'SI' || ($paciente['habla_lengua_indigena'] ?? '') !== 'SI') hidden @endif><label class="campo__etiqueta" for="pa_lengua_indigena_id">Lengua indígena</label>
    <select class="entrada" id="pa_lengua_indigena_id" name="lengua_indigena_id"><option value="">Seleccionar…</option>
        @foreach ($lenguas as $fam => $ops)<optgroup label="Familia {{ mb_convert_case($fam, MB_CASE_TITLE) }}">@foreach ($ops as $id => $t)<option value="{{ $id }}" {{ $sel('lengua_indigena_id', $id) }}>{{ mb_convert_case($t, MB_CASE_TITLE) }}</option>@endforeach</optgroup>@endforeach
    </select></div>
<div class="campo campo--doble"><label class="campo__etiqueta" for="pa_alergias">Alergias</label><input class="entrada" id="pa_alergias" name="alergias" value="{{ $v('alergias') }}" maxlength="250" placeholder="Negadas, o escribe a qué"></div>

<h3 class="campo--completo formulario__titulo">Contacto</h3>
<div class="campo"><label class="campo__etiqueta" for="pa_codigo_postal">Código postal</label>
    <input class="entrada entrada--mono" id="pa_codigo_postal" name="codigo_postal" value="{{ $v('codigo_postal') }}" maxlength="5" inputmode="numeric" pattern="[0-9]{5}" title="5 números" placeholder="5 números"
           data-codigo-postal="{{ url('api/codigo-postal') }}">
    <span class="campo__ayuda" data-cp-ayuda>Llena estado, municipio y colonias.</span></div>
<div class="campo" data-vive-otro @unless ($vive_otro) hidden @endunless><label class="campo__etiqueta" for="pa_entidad_residencia_clave">Estado donde vive</label>
    <select class="entrada" id="pa_entidad_residencia_clave" name="entidad_residencia_clave" data-estado-municipios="pa_municipio_id" data-copiar-de="pa_entidad_nacimiento_clave" data-sigue="{{ $vive_otro ? '0' : '1' }}"><option value="">Seleccionar…</option>
        @foreach ($entidades as $en)<option value="{{ $en['clave'] }}" {{ $sel('entidad_residencia_clave', $en['clave']) }}>{{ $en['nombre'] }}</option>@endforeach
        <option value="88" {{ $sel('entidad_residencia_clave', '88') }}>Otro país</option>
    </select></div>
<div class="campo"><label class="campo__etiqueta" for="pa_municipio_id">Municipio <button class="enlace-chico" type="button" data-mostrar-vive @if ($vive_otro) hidden @endif>¿Vive en otro estado?</button></label>
    <select class="entrada" id="pa_municipio_id" name="municipio_id" data-actual="{{ $v('municipio_id') }}">
        <option value="{{ $v('municipio_id') }}">{{ $v('municipio') ?: 'Primero elige el estado' }}</option>
    </select></div>
<div class="campo"><label class="campo__etiqueta" for="pa_colonia">Colonia</label>
    <input class="entrada" id="pa_colonia" name="colonia" value="{{ $v('colonia') }}" maxlength="150" list="dl-colonias" autocomplete="off" placeholder="Escribe el código postal primero">
    <datalist id="dl-colonias"></datalist></div>
<div class="campo"><label class="campo__etiqueta" for="pa_localidad">Localidad</label>
    <input class="entrada" id="pa_localidad" name="localidad" value="{{ $v('localidad') }}" maxlength="150" list="dl-localidades" autocomplete="off" placeholder="Ciudad, pueblo o ranchería"
           data-buscar-catalogo="{{ url('catalogos/buscar') }}?c=localidades" data-localidad>
    <datalist id="dl-localidades"></datalist></div>
<div class="campo"><label class="campo__etiqueta" for="pa_telefono">Teléfono</label><input class="entrada" type="tel" id="pa_telefono" name="telefono" value="{{ $v('telefono') }}" maxlength="20" placeholder="10 dígitos"></div>
<div class="campo"><label class="campo__etiqueta" for="pa_correo">Correo</label><input class="entrada" type="email" id="pa_correo" name="correo" value="{{ $v('correo') }}" maxlength="120"></div>
<div class="campo campo--completo"><label class="campo__etiqueta" for="pa_domicilio">Domicilio</label><input class="entrada" id="pa_domicilio" name="domicilio" value="{{ $v('domicilio') }}" maxlength="250" placeholder="Calle, número exterior e interior"></div>

<h3 class="campo--completo formulario__titulo">Responsable del paciente</h3>
<div class="campo"><label class="campo__etiqueta" for="pa_responsable_nombre">Nombre</label><input class="entrada" id="pa_responsable_nombre" name="responsable_nombre" value="{{ $v('responsable_nombre') }}" maxlength="150"></div>
<div class="campo"><label class="campo__etiqueta" for="pa_responsable_parentesco">Parentesco</label><input class="entrada" id="pa_responsable_parentesco" name="responsable_parentesco" value="{{ $v('responsable_parentesco') }}" maxlength="40" list="parentescos"></div>
<div class="campo"><label class="campo__etiqueta" for="pa_responsable_telefono">Teléfono</label><input class="entrada" type="tel" id="pa_responsable_telefono" name="responsable_telefono" value="{{ $v('responsable_telefono') }}" maxlength="20"></div>
<datalist id="parentescos"><option>Esposo(a)</option><option>Hijo(a)</option><option>Padre</option><option>Madre</option><option>Hermano(a)</option><option>Otro familiar</option><option>Amigo(a)</option></datalist>
