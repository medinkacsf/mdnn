@php
    $u = auth()->user();
    $activo = $activo ?? '';
    $portada = $portada ?? false;
@endphp
<!doctype html>
<html lang="es" data-tema="{{ $u->tema ?? 'auto' }}" style="--primario:{{ $u->color_principal ?? '#1F63E0' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ?? 'MDN' }} · {{ config('app.name') }}</title>
    <meta name="mdn-base" content="{{ url('/') }}/">
    <meta name="mdn-csrf" content="{{ csrf_token() }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('assets/img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=31">
    @stack('cabeza')
</head>
<body>
<div class="app{{ !empty($compacto) ? ' app--compacta' : '' }}">
    <aside class="menu">
        <a class="menu__logo" href="{{ route('inicio') }}">
            <img src="{{ imagen_sistema('logo_menu', 'assets/img/logo.png') }}" alt="Médica Dulce Nombre · Inicio" class="menu__logo-grande">
            <img class="menu__logo-mini" src="{{ asset('assets/img/favicon.png') }}" alt="">
        </a>
        <nav class="menu__nav" aria-label="Menú principal">
            @foreach (\App\Support\Menu::opciones($u) as [$clave, $ruta, $texto, $ico])
                <a class="menu__link{{ $clave === $activo ? ' activo' : '' }}" href="{{ route($ruta) }}" title="{{ $texto }}" @if ($clave === $activo) aria-current="page" @endif>{!! icono($ico) !!}{{ $texto }}</a>
            @endforeach
        </nav>
        <div class="menu__pie">
            <svg class="menu__cruces" viewBox="0 0 120 90" aria-hidden="true"><path d="M78 20h14v20h20v14H92v20H78V54H58V40h20z"/><path d="M28 8h6v9h9v6h-9v9h-6v-9h-9v-6h9z"/></svg>
            <form method="post" action="{{ route('salir') }}">@csrf<button class="menu__salir" type="submit">{!! icono('salir') !!}Cerrar sesión</button></form>
        </div>
    </aside>

    <div class="principal">
        @unless ($portada)
            <header class="barra">
                <button class="btn-icono barra__menu-btn" data-abrir-menu aria-label="Abrir menú">{!! icono('menu') !!}</button>
                @include('partes.buscador')
                @if (!empty($paciente_activo['nombre']))
                    <span class="paciente-activo">{!! icono('usuario') !!}{{ mb_strtoupper($paciente_activo['nombre']) }} <span>Cama {{ $paciente_activo['cama'] ?? '—' }} · Exp. {{ $paciente_activo['expediente'] }}</span></span>
                @endif
                <div class="barra__derecha">@include('partes.pastilla')</div>
            </header>
        @endunless

        <main class="contenido{{ $portada ? ' contenido--portada' : '' }}">
            @include('partes.avisos')
            @yield('contenido')
        </main>
    </div>
</div>
<script src="{{ asset('assets/js/app.js') }}?v=27"></script>
@stack('scripts')
</body>
</html>
