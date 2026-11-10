<nav aria-label="Movimientos financieros" class="ui-tabs">
    <a href="{{ route('ingresos.index') }}" @if (request()->routeIs('ingresos.*')) aria-current="page" @endif>Ingresos</a>
    <a href="{{ route('egresos.index') }}" @if (request()->routeIs('egresos.*')) aria-current="page" @endif>Egresos</a>
    <a href="{{ route('finanzas.arriendos.index') }}" @if(request()->routeIs('finanzas.arriendos.*', 'finanzas.insumos.*') || (request()->routeIs('arriendos.show') && request('desde') === 'finanzas')) aria-current="page" @endif>Garantías</a>
</nav>
