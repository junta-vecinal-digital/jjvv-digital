<nav class="ui-tabs" aria-label="Socios y agrupaciones">
    <a href="{{ route('socios.index', ['estado' => 'pendientes']) }}" @if(request()->routeIs('socios.index') && !request('seccion') && request('estado', 'pendientes') !== 'activo') aria-current="page" @endif>Pendientes</a>
    <a href="{{ route('socios.index', ['estado' => 'activo']) }}" @if(request()->routeIs('socios.index') && request('estado') === 'activo') aria-current="page" @endif>Socios activos</a>
    <a href="{{ route('socios.index', ['seccion' => 'archivo']) }}" @if(request('seccion') === 'archivo' || request()->routeIs('socios.archivo')) aria-current="page" @endif>Archivo de socios</a>
    <a href="{{ route('grupos.index') }}" @if(request()->routeIs('grupos.*')) aria-current="page" @endif>Agrupaciones</a>
</nav>
