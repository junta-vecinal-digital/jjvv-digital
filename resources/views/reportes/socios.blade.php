<x-app-layout>
    <x-slot name="header"><x-page-heading title="Reportes" description="Consulta el padrón activo y prepara los listados para la gestión de la junta.">
            <a class="ui-button ui-button-primary" href="{{ route('reportes.socios.pdf', ['buscar' => $buscar]) }}">Descargar padrón PDF</a>
        </x-page-heading></x-slot>
    <div class="max-w-5xl mx-auto px-4 py-6 space-y-6">
        <x-reportes-tabs />
        <section class="grid gap-4 sm:grid-cols-3" aria-label="Resumen del padrón actual">
            <div class="ui-panel p-6"><h2 class="text-sm text-gray-500">Socios activos</h2><p class="mt-3 text-3xl font-semibold">{{ $totalSocios }}</p></div>
            <div class="ui-panel p-6"><h2 class="text-sm text-gray-500">Agrupaciones registradas</h2><p class="mt-3 text-3xl font-semibold">{{ $agrupaciones->count() }}</p></div>
            <div class="ui-panel p-6"><h2 class="text-sm text-gray-500">Con representante vigente</h2><p class="mt-3 text-3xl font-semibold">{{ $agrupaciones->filter(fn ($grupo) => $grupo->tieneRepresentanteVigente())->count() }}</p></div>
        </section>
        <h2 class="text-xl font-semibold">Padrón de socios activos</h2>
        <form method="GET" action="{{ route('reportes.socios') }}" class="ui-panel p-4 flex flex-wrap gap-3 items-end">
            <div><x-input-label for="buscar" value="Buscar por nombre o RUT" /><x-text-input id="buscar" name="buscar" :value="$buscar" maxlength="100" /></div><button class="ui-button ui-button-secondary">Buscar</button><a class="underline" href="{{ route('reportes.socios') }}">Limpiar</a>
        </form>
        <x-input-error :messages="$errors->get('buscar')" />
        <div class="flex flex-wrap gap-3"><a class="ui-button ui-button-secondary" href="{{ route('reportes.socios.excel', ['buscar' => $buscar]) }}">Descargar padrón Excel</a></div>
        <p>{{ $socios->total() }} socios activos encontrados.</p>
        <section class="ui-panel overflow-x-auto"><table class="ui-table"><thead><tr><th>Nombre</th><th>RUT</th><th>Estado</th><th>Fecha de ingreso</th></tr></thead><tbody>
            @forelse ($socios as $socio)<tr><td>{{ $socio->nombre_completo }}</td><td>{{ $socio->rut }}</td><td>Activo</td><td>{{ $socio->fecha_ingreso?->format('d/m/Y') ?? 'Sin fecha registrada' }}</td></tr>@empty<tr><td colspan="4">No hay socios activos para esta búsqueda.</td></tr>@endforelse
        </tbody></table></section>
        {{ $socios->links() }}
        <details class="ui-panel"><summary class="cursor-pointer p-6 font-semibold">Consultar agrupaciones registradas</summary><div class="px-6 pb-6 overflow-x-auto">
            <p class="text-sm text-gray-500 mb-4">Resumen actual de agrupaciones, independiente de la búsqueda del padrón.</p>
            <table class="ui-table"><thead><tr><th>Agrupación</th><th>Representante vigente</th></tr></thead><tbody>
                @forelse($agrupaciones as $grupo)<tr><td>{{ $grupo->nombre }}</td><td>{{ $grupo->datosRepresentante()['nombre'] ?? 'Sin representante' }}</td></tr>
                @empty<tr><td colspan="2">No hay agrupaciones registradas.</td></tr>@endforelse
            </tbody></table>
        </div></details>
    </div>
</x-app-layout>
