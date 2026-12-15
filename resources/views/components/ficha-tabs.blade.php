<nav class="ui-tabs" aria-label="Apartados de mi ficha">
    <a href="{{ route('socios.create') }}" @if(request()->routeIs('socios.create')) aria-current="page" @endif>Inscripción y antecedentes</a>
    <a href="{{ route('citas.index') }}" @if(request()->routeIs('citas.*')) aria-current="page" @endif>Mis citas de firma</a>
    @if(auth()->user()->esSocioActivo())<a href="{{ route('certificados.index', ['desde' => 'ficha']) }}" @if(request()->routeIs('certificados.*')) aria-current="page" @endif>Certificados</a>@endif
</nav>
