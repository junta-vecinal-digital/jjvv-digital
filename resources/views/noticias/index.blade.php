<x-public-layout>
    <section class="ui-panel p-6 sm:p-8">
        <h1 class="text-3xl font-semibold tracking-tight">Noticias de la comunidad</h1>
        @include('noticias._listado')
        {{ $noticias->links() }}
    </section>
</x-public-layout>
