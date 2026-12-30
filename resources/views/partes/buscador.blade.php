@puede('pacientes')
    <form class="buscador" action="{{ route('pacientes') }}" method="get" role="search">{!! icono('buscar') !!}
        <input type="search" name="q" placeholder="Buscar paciente, cama o expediente" aria-label="Buscar paciente" value="{{ request('q') }}">
    </form>
@endpuede
