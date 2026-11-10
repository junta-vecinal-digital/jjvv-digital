<x-app-layout>
    <x-slot name="header"><x-page-heading title="Reportes" description="Distingue el dinero en custodia de los ingresos de la junta.">
        <a class="ui-button ui-button-primary" href="{{ route('reportes.garantias.pdf', $filtros) }}">Descargar informe</a>
    </x-page-heading></x-slot>
    <div class="ui-page space-y-6">
        <x-reportes-tabs />
        @include('reportes._filtros')
        <section class="ui-panel p-6 sm:p-8"><h2 class="text-sm font-medium text-gray-500">Garantías en custodia al cierre</h2><p class="mt-3 text-4xl font-semibold tracking-tight">${{ number_format($totalesGarantias['custodia'], 0, ',', '.') }}</p><p class="mt-3 text-sm text-gray-500">Dinero recibido hasta el {{ \Carbon\Carbon::parse($filtros['hasta'])->format('d/m/Y') }} sin resolución registrada a esa fecha. No forma parte del saldo de caja de ingresos.</p></section>
        <section class="grid gap-4 sm:grid-cols-3" aria-label="Garantías del período">
            @foreach(['recibidas' => 'Recibidas en el período', 'devueltas' => 'Devueltas en el período', 'retenidas' => 'Retenidas por daños'] as $clave => $nombre)
                <div class="ui-panel p-6"><h2 class="text-sm text-gray-500">{{ $nombre }}</h2><p class="mt-2 text-2xl font-semibold">${{ number_format($totalesGarantias[$clave], 0, ',', '.') }}</p></div>
            @endforeach
        </section>
        @if($sinFechaResolucion)<p class="ui-notice">{{ $sinFechaResolucion }} garantías sin fecha de resolución. No se incluyen en los totales de devolución, retención o custodia.</p>@endif
        <section class="ui-panel p-6 overflow-x-auto">
            @include('reportes._garantias')
        </section>
        <details class="text-sm text-gray-500"><summary class="ui-link cursor-pointer">Fechas y alcance del informe</summary>
            <p class="mt-3">Recepciones por fecha de pago o recepción registrada. Devoluciones y retenciones por fecha de resolución. Incluye movimientos del período y garantías en custodia al cierre.</p>
        </details>
    </div>
</x-app-layout>
