<x-app-layout>
    <x-slot name="header"><x-page-heading title="Reportes" description="Prepara la rendición de cuentas y explica los movimientos del período.">
        <a class="ui-button ui-button-primary" href="{{ route('reportes.financieros.pdf', $filtros) }}">Descargar informe</a>
    </x-page-heading></x-slot>
    <div class="ui-page space-y-6">
        <x-reportes-tabs />
        @include('reportes._filtros')
        <section class="ui-panel p-6 sm:p-8 grid gap-6 sm:grid-cols-2">
            <div><h2 class="text-sm font-medium text-gray-500">{{ empty($filtros['grupo_id']) ? 'Saldo de caja al cierre' : 'Saldo de los registros filtrados al cierre' }}</h2><p class="mt-3 text-4xl font-semibold tracking-tight">${{ number_format($saldos['final'], 0, ',', '.') }}</p><p class="mt-3 text-sm text-gray-500">Al {{ \Carbon\Carbon::parse($filtros['hasta'])->format('d/m/Y') }} · Garantías en custodia excluidas.</p></div>
            <dl class="ui-meta"><div><dt>Saldo inicial</dt><dd>${{ number_format($saldos['inicial'], 0, ',', '.') }}</dd></div><div><dt>Resultado del período</dt><dd>${{ number_format($totales['neto'], 0, ',', '.') }}</dd></div><div class="sm:col-span-2"><dt>Cómo se calcula</dt><dd>Saldo inicial + ingresos − egresos − cuotas devueltas.</dd></div></dl>
        </section>
        <section class="grid gap-4 sm:grid-cols-3" aria-label="Movimientos del período">
            @foreach(['ingresos' => 'Ingresos del período', 'egresos' => 'Egresos del período', 'devoluciones' => 'Cuotas devueltas'] as $clave => $nombre)
                <div class="ui-panel p-6"><h2 class="text-sm text-gray-500">{{ $nombre }}</h2><p class="mt-2 text-2xl font-semibold">${{ number_format($totales[$clave], 0, ',', '.') }}</p></div>
            @endforeach
        </section>
        <section class="ui-panel p-6 overflow-x-auto">
            @include('reportes._desglose')
        </section>
        <details class="ui-panel"><summary class="cursor-pointer p-6 font-semibold">Consultar los {{ $movimientos->count() }} movimientos del período</summary><div class="px-6 pb-6 overflow-x-auto">
            @include('reportes._movimientos')
        </div></details>
        <details class="text-sm text-gray-500"><summary class="ui-link cursor-pointer">Cómo se calcula el informe</summary>
            <p class="mt-3">Movimientos vigentes por fecha de pago; cuotas devueltas por fecha de devolución. Las retenciones cuentan como ingresos. Las garantías recibidas y devueltas se consultan en su pestaña.</p>
        </details>
        @if(!empty($filtros['grupo_id']))<p class="ui-notice">Saldo de los registros filtrados, no de toda la junta. Los movimientos sin agrupación vinculada quedan en «Sin agrupación».</p>@endif
    </div>
</x-app-layout>
