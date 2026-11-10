<nav class="ui-tabs" aria-label="Tipo de reporte">
    @if(auth()->user()->hasRole('presidente', 'tesorero'))
        @foreach(['financieros' => 'Resumen financiero', 'garantias' => 'Garantías', 'recursos' => 'Uso de recursos'] as $ruta => $nombre)
            <a href="{{ route('reportes.'.$ruta, request()->only('desde', 'hasta', 'grupo_id')) }}" @if(request()->routeIs('reportes.'.$ruta)) aria-current="page" @endif>{{ $nombre }}</a>
        @endforeach
    @endif
    @if(auth()->user()->hasRole('presidente', 'secretario'))
        <a href="{{ route('reportes.socios') }}" @if(request()->routeIs('reportes.socios')) aria-current="page" @endif>Socios</a>
    @endif
</nav>
