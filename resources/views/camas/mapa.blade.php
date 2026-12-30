@extends('layouts.app', ['titulo' => $titulo_pagina, 'activo' => $activo, 'portada' => true])

@section('contenido')
{!! $contenido !!}
@endsection
