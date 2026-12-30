<!doctype html>
<html lang="es" data-tema="claro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=31">
</head>
<body>
<div class="login">
    <section class="login__foto">
        <img src="{{ imagen_sistema('fondo_login', 'assets/img/hospital.jpg') }}" alt="Fachada del Hospital de Especialidades Dulce Nombre">
        <svg class="login__ola" viewBox="0 0 120 860" preserveAspectRatio="none" aria-hidden="true"><path d="M120 0 H70 C20 140 95 260 55 400 C20 520 100 640 60 860 H120 Z" fill="#EEF3FC"/><path d="M70 0 C20 140 95 260 55 400 C20 520 100 640 60 860" fill="none" stroke="#9CC0F5" stroke-width="10" opacity=".6"/></svg>
        <div class="login__logo"><img src="{{ imagen_sistema('logo_menu', 'assets/img/logo.png') }}" alt="Médica Dulce Nombre"></div>
        <div class="login__franja">
            <span>{!! icono('escudo') !!}Atención<br>de calidad</span>
            <span>{!! icono('corazon') !!}Compromiso<br>con tu salud</span>
            <span>{!! icono('mas') !!}Hospital de<br>Especialidades</span>
        </div>
    </section>

    <section class="login__lado">
        <form class="login__tarjeta" method="post" action="{{ route('login.entrar') }}" autocomplete="on">
            @csrf
            <span class="login__avatar"><span>{!! icono('usuario-mas') !!}</span></span>
            <div class="login__titulo">
                <h1>Médica Dulce Nombre</h1>
                <p>Ingresa con tu cuenta institucional</p>
            </div>
            @include('partes.avisos')
            <label class="login__campo">{!! icono('usuario') !!}
                <input type="text" name="usuario" placeholder="Usuario" aria-label="Usuario" required autofocus value="{{ old('usuario') }}" autocomplete="username">
            </label>
            <label class="login__campo">{!! icono('candado') !!}
                <input type="password" name="password" placeholder="Contraseña" aria-label="Contraseña" required autocomplete="current-password">
            </label>
            <div class="login__opciones">
                <span class="texto-tenue">¿Olvidaste tu contraseña? Pide a sistemas que la restablezca.</span>
            </div>
            <button class="login__boton" type="submit">Entrar →</button>
            <div class="login__pie">Sistema Integral Médico Administrativo</div>
        </form>
    </section>
</div>
</body>
</html>
