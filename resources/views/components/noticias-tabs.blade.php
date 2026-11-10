<nav class="ui-tabs" aria-label="Noticias">
    <a href="{{ route(auth()->user()->hasRole('presidente', 'secretario') ? 'noticias.gestion' : 'noticias.panel') }}" @if(request()->routeIs('noticias.*')) aria-current="page" @endif>Noticias</a>
    <a href="{{ route('proyectos.index') }}" @if(request()->routeIs('proyectos.*')) aria-current="page" @endif>Proyectos</a>
</nav>
