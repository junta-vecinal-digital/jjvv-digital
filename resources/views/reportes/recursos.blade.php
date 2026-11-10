<x-app-layout>
    <x-slot name="header"><x-page-heading title="Reportes" description="Revisa el uso de la sede y las solicitudes de insumos de la comunidad.">
        <a class="ui-button ui-button-primary" href="{{ route('reportes.recursos.pdf', $filtros) }}">Descargar informe</a>
    </x-page-heading></x-slot>
    <div class="ui-page space-y-6">
        <x-reportes-tabs />
        @include('reportes._filtros')
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Uso de recursos del período">
            @foreach(['reservas' => 'Reservas de sede', 'horas' => 'Horas confirmadas de sede', 'prestamos' => 'Solicitudes de insumos', 'atrasados' => 'Préstamos atrasados hoy'] as $clave => $nombre)
                <div class="ui-panel p-6"><h2 class="text-sm text-gray-500">{{ $nombre }}</h2><p class="mt-3 text-3xl font-semibold">{{ number_format($uso[$clave], $clave === 'horas' ? 1 : 0, ',', '.') }}</p></div>
            @endforeach
        </section>
        <p class="text-sm text-gray-500">Sede: fecha de uso. Insumos: fecha de solicitud. Estados actuales.</p>
        <section class="ui-panel p-6 overflow-x-auto">
            @include('reportes._reservas')
        </section>
        <section class="ui-panel p-6 overflow-x-auto">
            @include('reportes._prestamos')
        </section>
    </div>
</x-app-layout>
