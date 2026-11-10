<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold">Noticias</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <x-noticias-tabs />
        @if(session('status'))
            <p role="status" class="ui-panel p-4">{{ session('status') }}</p>
        @endif
        <section class="ui-panel p-6">
            <h2 class="text-xl font-semibold">Agregar noticia</h2>
            <p class="mb-5 mt-2 text-sm text-gray-500">Al publicar, la noticia será visible para cualquier persona en la portada.</p>
            <form method="POST" action="{{ route('noticias.store') }}" class="space-y-4">
                @csrf
                <div>
                    <x-input-label for="titulo" value="Título" />
                    <x-text-input id="titulo" name="titulo" class="mt-1 block w-full" :value="old('titulo')" maxlength="255" required />
                    <x-input-error :messages="$errors->get('titulo')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="contenido" value="Contenido" />
                    <textarea id="contenido" name="contenido" rows="8" maxlength="20000" class="mt-1 block w-full" required>{{ old('contenido') }}</textarea>
                    <x-input-error :messages="$errors->get('contenido')" class="mt-2" />
                </div>
                <button type="submit" class="ui-button ui-button-primary">Publicar noticia</button>
            </form>
        </section>
        <section class="ui-panel p-6">
            <h2 class="text-xl font-semibold">Noticias publicadas</h2>
            @include('noticias._listado')
            {{ $noticias->links() }}
        </section>
    </div>
</x-app-layout>
