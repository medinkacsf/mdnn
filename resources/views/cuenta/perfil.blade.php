@extends('layouts.app', ['titulo' => 'Mi perfil'])

@section('contenido')
<section class="tarjeta perfil">
    @if ($u->foto)
        <img class="ficha__foto" src="{{ route('usuarios.foto', $u) }}" alt="">
    @else
        <span class="ficha__foto ficha__foto--iniciales">{{ iniciales($u->nombre, $u->apellidos) }}</span>
    @endif
    <div class="perfil__titulo">
        <h1>{{ nombre_usuario($u) }}</h1>
        <div class="en-linea">
            <span class="chip chip--rol" style="--rol:{{ $u->rol->color }}">{{ $u->rol->nombre }}</span>
            <span class="chip">Usuario: <b>{{ $u->usuario }}</b></span>
            @if ($u->ultimo_acceso_en)<span class="texto-tenue">Último acceso {{ fecha_hora($u->ultimo_acceso_en) }}</span>@endif
        </div>
    </div>
</section>

@if ($temporal)
    <div class="alerta alerta--aviso perfil__aviso">{!! icono('candado') !!}<div><b>Bienvenido(a). Estás usando una contraseña temporal.</b><br>Por seguridad, pon tu propia contraseña para poder usar el sistema.</div></div>
@endif

<div class="perfil__rejilla">
    <form class="tarjeta pila{{ $temporal ? ' perfil__clave--urgente' : '' }}" method="post" action="{{ route('perfil.clave') }}" id="clave">
        @csrf
        <h2>{!! icono('candado') !!} {{ $temporal ? 'Pon tu propia contraseña' : 'Cambiar contraseña' }}</h2>
        <label class="campo"><span class="campo__etiqueta">{{ $temporal ? 'Contraseña temporal (la que te dieron)' : 'Contraseña actual' }}</span>
            <input class="entrada" type="password" name="actual" required autocomplete="current-password" @if ($temporal) autofocus @endif></label>
        <label class="campo"><span class="campo__etiqueta">Nueva contraseña</span>
            <input class="entrada" type="password" name="nueva" required minlength="10" autocomplete="new-password" data-medidor></label>
        <div class="medidor" aria-hidden="true"><span></span></div>
        <label class="campo"><span class="campo__etiqueta">Confirmar nueva contraseña</span>
            <input class="entrada" type="password" name="nueva_confirmation" required minlength="10" autocomplete="new-password"></label>
        <p class="texto-tenue">Mínimo 10 caracteres, con letras y números. No uses tu usuario ni la contraseña temporal.</p>
        <div><button class="btn btn--primario">{!! icono('check') !!}Guardar contraseña</button></div>
    </form>

    <form class="tarjeta pila" method="post" action="{{ route('perfil.datos') }}" enctype="multipart/form-data">
        @csrf
        <h2>{!! icono('usuario') !!} Mis datos</h2>
        <dl class="perfil__datos">
            <div><dt>Nombre</dt><dd>{{ nombre_usuario($u) }}</dd></div>
            <div><dt>CURP</dt><dd>{{ $u->curp ?: '—' }}</dd></div>
            <div><dt>Cédula profesional</dt><dd>{{ $u->cedula ?: '—' }}</dd></div>
            <div><dt>Especialidad</dt><dd>{{ $u->especialidad?->nombre ?: '—' }}</dd></div>
        </dl>
        <p class="texto-tenue">Para corregir nombre, CURP o cédula pide a Configuración › Personal.</p>
        <fieldset class="pila" @disabled($temporal)>
            <div class="md-dos">
                <label class="campo"><span class="campo__etiqueta">Correo</span><input class="entrada" type="email" name="correo" value="{{ old('correo', $u->correo) }}" maxlength="120"></label>
                <label class="campo"><span class="campo__etiqueta">Teléfono</span><input class="entrada" name="telefono" value="{{ old('telefono', $u->telefono) }}" maxlength="20"></label>
            </div>
            <label class="campo"><span class="campo__etiqueta">Foto de perfil (PNG o JPG, 2 MB)</span><input class="entrada" type="file" name="foto" accept="image/png,image/jpeg,image/webp"></label>
            <div class="en-linea"><button class="btn btn--primario">{!! icono('check') !!}Guardar mis datos</button><a class="btn" href="{{ route('perfil.preferencias') }}">{!! icono('paleta') !!}Tema y color</a></div>
        </fieldset>
    </form>

    <section class="tarjeta pila">
        <h2>{!! icono('llave') !!} Lo que puedo usar</h2>
        <div class="en-linea">
            @foreach ($accesos as $txt)<span class="chip chip--ok">{{ $txt }}</span>@endforeach
        </div>
        <p class="texto-tenue">Si necesitas otro acceso, pídelo a quien administra los permisos.</p>
    </section>
</div>
@endsection
