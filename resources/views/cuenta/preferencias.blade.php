@extends('layouts.app', ['titulo' => 'Personaliza tu experiencia'])

@section('contenido')
@php $u = auth()->user(); @endphp
<section class="tarjeta encabezado">
    <div class="encabezado__titulo">
        <span class="icono-grande">{!! icono('paleta') !!}</span>
        <div><h1>Personaliza tu experiencia</h1><div class="subtitulo">Haz que el sistema se adapte a tu estilo. Solo cambia para tu usuario.</div></div>
    </div>
</section>

<form class="pila" method="post" action="{{ route('perfil.preferencias.guardar') }}" data-preferencias>
    @csrf
    <section class="tarjeta pila">
        <h2>Tema</h2>
        <div class="temas">
            @foreach ($temas as $k => [$txt, $muestra])
                <label class="tema-opcion"><input type="radio" name="tema" value="{{ $k }}" @checked($u->tema === $k)>
                    <span class="tema-opcion__muestra" style="background:{{ $muestra }}"></span>{{ $txt }}</label>
            @endforeach
        </div>
        <p class="texto-tenue">Automático sigue el modo claro u oscuro de tu dispositivo.</p>
    </section>

    <section class="tarjeta pila">
        <h2>Color principal</h2>
        <p class="texto-suave">Es el color de botones, menú activo, indicadores y campos seleccionados.</p>
        <div class="colores">
            @foreach ($colores as $col)
                <label class="color-opcion" style="background:{{ $col }}" title="{{ $col }}"><input type="radio" name="color_principal" value="{{ $col }}" @checked(strtoupper($u->color_principal) === $col) aria-label="Color {{ $col }}"></label>
            @endforeach
        </div>
        <label class="en-linea"><span class="negritas">O elige tu color:</span>
            <input type="color" name="color_principal" value="{{ $u->color_principal }}" data-color-libre aria-label="Elegir otro color"></label>
    </section>

    <div class="en-linea">
        <button class="btn btn--primario">Guardar cambios</button>
        <button class="btn" name="restaurar" value="1">Restaurar por defecto</button>
    </div>
</form>
@endsection
