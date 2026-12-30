@extends('layouts.app', ['titulo' => 'Inicio', 'activo' => 'inicio', 'portada' => true])

@section('contenido')
<section class="bienvenida">
  <img class="bienvenida__foto" src="{{ imagen_sistema('fondo_login', 'assets/img/hospital-portada.jpg') }}" alt="" aria-hidden="true">
  <svg class="bienvenida__ola" viewBox="0 0 1440 210" preserveAspectRatio="none" aria-hidden="true">
    <path class="ola-clara"  d="M0 120 C 300 40 700 200 1040 110 C 1220 62 1350 70 1440 40 V210 H0 Z"/>
    <path class="ola-media"  d="M0 170 C 380 100 760 220 1100 150 C 1260 118 1370 110 1440 96 V210 H0 Z"/>
    <path class="ola-fuerte" d="M520 210 C 860 180 1160 196 1440 130 V210 Z"/>
  </svg>

  <div class="bienvenida__arriba">
    <button class="btn-icono barra__menu-btn" data-abrir-menu aria-label="Abrir menú">{!! icono('menu') !!}</button>
    @include('partes.buscador')
    @include('partes.pastilla')
  </div>

  <div class="bienvenida__texto">
    <p class="bienvenida__hola">Bienvenido(a),</p>
    <h1 class="bienvenida__nombre">{{ nombre_usuario(auth()->user()) }}</h1>
    <span class="bienvenida__linea" aria-hidden="true"></span>
    <p class="bienvenida__frase">Gestiona tu hospital de manera eficiente, segura y confiable.</p>
  </div>

  <svg class="bienvenida__pulso" viewBox="0 0 560 80" aria-hidden="true">
    <path d="M0 50 H300 l12 -30 l16 56 l14 -42 l10 16 H392"/>
    <path d="M420 26 a17 17 0 0 1 29 -8 a17 17 0 0 1 29 8 c0 19 -29 35 -29 35 s-29 -16 -29 -35 z"/>
  </svg>

  <div class="bienvenida__tarjetas">
    <div class="vidrio"><span class="vidrio__icono">{!! icono('cama-mas') !!}</span>
      <div class="vidrio__texto"><b>Comprometidos con tu salud</b><span>Atención médica de calidad siempre contigo.</span></div></div>
    <div class="vidrio"><span class="vidrio__icono">{!! icono('escudo-cruz') !!}</span>
      <div class="vidrio__texto"><b>Tu bienestar, nuestra prioridad</b><span>Servicios integrales y profesionales.</span></div></div>
    <div class="vidrio"><span class="vidrio__icono">{!! icono('grupo') !!}</span>
      <div class="vidrio__texto"><b>Cuidando lo más importante: tu salud</b></div></div>
  </div>
</section>
@endsection
