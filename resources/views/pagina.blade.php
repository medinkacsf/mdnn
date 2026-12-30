@extends('layouts.app', ['titulo' => $titulo, 'activo' => $activo, 'portada' => $portada, 'compacto' => $compacto ?? false, 'paciente_activo' => $paciente_activo ?? null])

@section('contenido')
{!! $contenido !!}
@endsection
