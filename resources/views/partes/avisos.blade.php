@foreach (session('avisos', []) as $a)
    <div class="alerta alerta--{{ $a['tipo'] }}" role="status">{{ $a['texto'] }}</div>
@endforeach
@if ($errors->any())
    <div class="alerta alerta--peligro" role="alert">{{ $errors->first() }}</div>
@endif
