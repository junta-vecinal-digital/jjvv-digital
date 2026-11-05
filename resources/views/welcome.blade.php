<x-public-layout>
<section class="ui-panel p-6 sm:p-8">
<h1 class="text-3xl font-semibold tracking-tight">Noticias de la comunidad</h1>
<p class="mt-2 text-sm text-gray-500">Novedades y avisos de la junta de vecinos.</p>
@include('noticias._listado')
@if($noticias->isNotEmpty())
<a href="{{ route('noticias.index') }}" class="ui-link">Ver todas las noticias</a>
@endif
</section>
<x-public-hours :horarios="$horariosAtencion" />
<section class="ui-panel p-6 sm:p-8">
<h2 class="text-xl font-semibold">Verificador de certificados</h2>
<p class="my-5 max-w-2xl text-base leading-7 text-gray-500">Ingresa el código que aparece al pie del certificado para comprobar que es auténtico y está vigente, sin cuenta.</p>
<form method="POST" action="{{ route('verificar.buscar') }}" class="space-y-3">
    @csrf
    <x-input-label for="codigo" value="Código del certificado" />
    <x-text-input id="codigo" name="codigo" type="text" class="block w-full font-mono uppercase" placeholder="ABCDE-FGHJK" maxlength="30" required :value="old('codigo')" />
    <x-input-error :messages="$errors->get('codigo')" />
    <x-primary-button>Verificar</x-primary-button>
</form>
</section>
</x-public-layout>
