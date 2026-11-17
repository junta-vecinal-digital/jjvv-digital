<section class="ui-panel mt-6 space-y-4 p-6">
    <h3 class="text-lg font-semibold">Catálogo de insumos</h3>
    @if (session('status') === 'insumo-agregado')
        <p role="status" class="text-green-700 dark:text-green-400">Insumo agregado al catálogo.</p>
    @endif
    <p class="text-sm">Configura el precio por unidad y préstamo. Cada tramo aplica a todas las unidades del mismo tipo. Un precio de $0 permite préstamos gratuitos.</p>
    @if ($errors->any())<div role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    @foreach (\App\Models\TipoInsumo::CATEGORIAS as $categoria => $etiqueta)
        <details class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
            <summary class="cursor-pointer font-medium">{{ $etiqueta }}</summary>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($tiposInsumo->get($categoria, collect()) as $tipo)
                    <li class="border-t pt-3">
                        <form method="POST" action="{{ route('parametros.insumos.update', $tipo) }}" class="space-y-3" x-data="{ tramos: @js(old('tipo_id') == $tipo->id ? old('tramos', []) : ($tipo->tramos ?? [])) }">
                            @csrf @method('PUT')
                            <input type="hidden" name="tab" value="insumos">
                            <input type="hidden" name="tipo_id" value="{{ $tipo->id }}">
                            <strong>{{ $tipo->nombre }}</strong>
                            <label class="block">Precio base por unidad (CLP)
                                <input class="ui-input" type="number" name="precio_unitario" min="0" max="4294967295" step="1" value="{{ old('tipo_id') == $tipo->id ? old('precio_unitario') : $tipo->precio_unitario }}" required>
                            </label>
                            @if($tipo->precio_unitario === null)<p>Tarifa pendiente de configuración.</p>@endif
                            <template x-for="(tramo, indice) in tramos" :key="indice">
                                <div class="flex flex-wrap gap-3">
                                    <label>Desde unidades <input class="ui-input" type="number" min="2" step="1" :name="'tramos['+indice+'][desde]'" x-model="tramo.desde" required></label>
                                    <label>Precio por unidad <input class="ui-input" type="number" min="0" step="1" :name="'tramos['+indice+'][precio]'" x-model="tramo.precio" required></label>
                                    <button type="button" class="ui-button ui-button-secondary" @click="tramos.splice(indice, 1)">Quitar tramo</button>
                                </div>
                            </template>
                            <button type="button" class="ui-button ui-button-secondary" @click="tramos.push({ desde: '', precio: '' })" :disabled="tramos.length >= 20">Agregar tramo</button>
                            <x-primary-button>Guardar tarifas</x-primary-button>
                        </form>
                    </li>
                @empty
                    <li>No hay insumos en esta categoría.</li>
                @endforelse
            </ul>
        </details>
    @endforeach
    <form method="POST" action="{{ route('parametros.insumos.store') }}" class="space-y-4 border-t border-gray-200 pt-4 dark:border-gray-700">
        @csrf<input type="hidden" name="tab" value="insumos">
        <div>
            <x-input-label for="nombre_insumo" value="Nuevo insumo" />
            <x-text-input id="nombre_insumo" name="nombre_insumo" :value="old('nombre_insumo')" maxlength="255" required class="mt-1 block w-full" />
            <x-input-error :messages="$errors->get('nombre_insumo')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="categoria_insumo" value="Categoría" />
            <select id="categoria_insumo" name="categoria_insumo" required class="mt-1 block w-full">
                <option value="">Seleccionar</option>
                @foreach (\App\Models\TipoInsumo::CATEGORIAS as $valor => $nombre)
                    <option value="{{ $valor }}" @selected(old('categoria_insumo') === $valor)>{{ $nombre }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('categoria_insumo')" class="mt-2" />
        </div>
        <x-primary-button>Agregar insumo</x-primary-button>
    </form>
</section>
