<x-public-layout>
    <article class="ui-panel p-6 sm:p-8">
        <p class="mb-3 text-sm text-gray-500"><time datetime="{{ $noticia->created_at->toDateString() }}">{{ $noticia->created_at->format('d/m/Y') }}</time></p>
        <h1 class="break-words text-3xl font-semibold tracking-tight">{{ $noticia->titulo }}</h1>
        <div class="my-6 whitespace-pre-wrap break-words leading-7">{{ $noticia->contenido }}</div>
        <a class="ui-link" href="{{ route('noticias.index') }}">Ver todas las noticias</a>
    </article>
</x-public-layout>
