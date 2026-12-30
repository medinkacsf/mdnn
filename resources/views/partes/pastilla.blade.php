@php $u = auth()->user(); @endphp
@if ($u)
<div class="pastilla">
    <span class="pastilla__fecha">{!! icono('agenda') !!}{{ fecha_larga_hoy() }}</span>
    <details class="usuario-menu">
        <summary>
            @if ($u->foto)
                <img class="avatar avatar--foto" src="{{ route('usuarios.foto', $u) }}" alt="">
            @else
                <span class="avatar">{{ iniciales($u->nombre, $u->apellidos) }}</span>
            @endif
            <span class="usuario-menu__nombre">{{ nombre_usuario($u) }}</span>{!! icono('abajo') !!}
        </summary>
        <div class="usuario-menu__lista">
            <span class="usuario-menu__rol">{{ $u->rol?->nombre }}</span>
            <a href="{{ route('perfil') }}">{!! icono('usuario') !!}Mi perfil</a>
            <a href="{{ route('perfil') }}#clave">{!! icono('candado') !!}Cambiar contraseña</a>
            <a href="{{ route('perfil.preferencias') }}">{!! icono('paleta') !!}Personalizar tema y color</a>
            <a href="{{ route('salir') }}">{!! icono('salir') !!}Cerrar sesión</a>
        </div>
    </details>
</div>
@endif
