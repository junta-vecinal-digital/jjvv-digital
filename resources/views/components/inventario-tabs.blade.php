<nav class="ui-tabs" aria-label="Inventario">
    <a href="{{ route('inventario.index') }}" @if(request()->routeIs('inventario.index')) aria-current="page" @endif>Existencias</a>
    <a href="{{ route('inventario.prestamos.index') }}" @if(request()->routeIs('inventario.prestamos.*')) aria-current="page" @endif>Historial de préstamos</a>
</nav>
