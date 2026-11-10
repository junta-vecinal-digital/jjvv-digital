<x-app-layout>
    <x-slot name="header"><x-page-heading title="Noticias" description="Consulta las noticias y los proyectos de la junta." /></x-slot>
    <div class="ui-page space-y-6">
        <x-noticias-tabs />
        <section class="ui-panel p-6">
            @include('noticias._listado')
            {{ $noticias->links() }}
        </section>
    </div>
</x-app-layout>
