<section class="ui-panel p-5 sm:p-6 space-y-4" aria-label="Período y alcance del informe">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h2 class="text-lg font-semibold">Período del informe</h2><p class="mt-1 text-sm text-gray-500">{{ $grupoNombre }} · {{ \Carbon\Carbon::parse($filtros['desde'])->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($filtros['hasta'])->format('d/m/Y') }}</p></div>
        <div class="flex flex-wrap gap-3 text-sm">
            @foreach(['Este mes' => [now()->startOfMonth(), now()->endOfMonth()], 'Mes anterior' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()], 'Este año' => [now()->startOfYear(), now()->endOfYear()]] as $nombre => $fechas)
                <a class="ui-link" href="{{ route(request()->route()->getName(), ['desde' => $fechas[0]->toDateString(), 'hasta' => $fechas[1]->toDateString(), 'grupo_id' => $filtros['grupo_id'] ?? null]) }}">{{ $nombre }}</a>
            @endforeach
        </div>
    </div>
    <form method="GET" action="{{ route(request()->route()->getName()) }}" class="flex flex-wrap gap-4 items-end">
        <div><x-input-label for="desde" value="Desde" /><x-date-input id="desde" name="desde" :value="$filtros['desde']" required /></div>
        <div><x-input-label for="hasta" value="Hasta" /><x-date-input id="hasta" name="hasta" :value="$filtros['hasta']" required /></div>
        <div class="min-w-0 w-full sm:w-72"><x-input-label for="grupo_id" value="Agrupación" />
            <select id="grupo_id" name="grupo_id" class="ui-input w-full"><option value="">Todas las agrupaciones</option><option value="sin_grupo" @selected(($filtros['grupo_id'] ?? '') === 'sin_grupo')>Sin agrupación</option>
                @foreach($grupos as $grupo)<option value="{{ $grupo->id }}" @selected((string)($filtros['grupo_id'] ?? '') === (string)$grupo->id)>{{ $grupo->nombre }}</option>@endforeach
            </select>
        </div>
        <x-secondary-button type="submit">Aplicar filtros</x-secondary-button>
    </form>
    @if($errors->any())<div role="alert" class="text-sm text-red-700">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
</section>
