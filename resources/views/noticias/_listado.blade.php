<div class="my-6 divide-y divide-gray-200">
    @forelse($noticias as $noticia)
        <article class="space-y-3 py-5">
            <p class="text-sm text-gray-500"><time datetime="{{ $noticia->created_at->toDateString() }}">{{ $noticia->created_at->format('d/m/Y') }}</time></p>
            <h2 class="break-words text-xl font-semibold"><a class="ui-link" href="{{ route('noticias.show', $noticia) }}">{{ $noticia->titulo }}</a></h2>
            <p class="break-words text-gray-600">{{ \Illuminate\Support\Str::limit($noticia->contenido, 220) }}</p>
            <a class="ui-link" href="{{ route('noticias.show', $noticia) }}">Leer más<span class="sr-only">: {{ $noticia->titulo }}</span></a>
        </article>
    @empty
        <p class="py-5 text-gray-500">Aún no hay noticias publicadas.</p>
    @endforelse
</div>
