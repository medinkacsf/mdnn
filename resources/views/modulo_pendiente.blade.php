@extends('layouts.app', ['titulo' => $titulo, 'activo' => $modulo])

@section('contenido')
<section class="tarjeta vacio">
    <h2>{{ $titulo }}</h2>
    <p class="texto-suave">Este módulo se está adaptando a la base de datos anterior (SIMA con los campos nuevos). Llega en la <b>fase {{ $fase }}</b>.</p>
    <p class="texto-tenue">Sus tablas ya están en la base; falta conectar las pantallas.</p>
</section>
@endsection
