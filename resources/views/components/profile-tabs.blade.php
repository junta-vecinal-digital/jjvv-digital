<nav class="ui-tabs" aria-label="Mi perfil">
    <a href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>Datos de cuenta</a>
    @if(auth()->user()->hasRole('vecino', 'presidente', 'secretario', 'tesorero'))
        <a href="{{ route('socios.create') }}" @if(request()->routeIs('socios.create', 'certificados.*', 'citas.*')) aria-current="page" @endif>Mi ficha de socio</a>
    @endif
</nav>
