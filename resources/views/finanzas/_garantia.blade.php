@php
    $operacion = 'garantia_'.($garantia?->id ?? 'sin-garantia');
    $reintento = old('operacion') === $operacion;
    $valor = fn ($campo, $defecto = null) => $reintento ? old($campo, $defecto) : $defecto;
    $errors = $reintento ? session('errors', new \Illuminate\Support\ViewErrorBag) : new \Illuminate\Support\ViewErrorBag;
@endphp
@if ($garantia?->resuelta_en)
    <section class="ui-panel p-6 space-y-3">
        <h3 class="text-lg font-semibold">Resolución de la garantía</h3>
        <p>Fecha: {{ $garantia->fecha_resolucion->format('d/m/Y') }}</p>
        <p>Devuelto: ${{ number_format($garantia->monto_devuelto, 0, ',', '.') }}</p>
        <p>Retenido por daños: ${{ number_format($garantia->monto_retenido, 0, ',', '.') }}</p>
        @if ($garantia->motivo_retencion)<p>{{ $garantia->motivo_retencion }}</p>@endif
        @if ($esFinanciero && $garantia->estado === 'retenida')
            @foreach ($garantia->ingresos as $ingreso)
                <p>Ingreso por retención #{{ $ingreso->id }}: {{ $ingreso->estaAnulado() ? 'Anulado' : 'Vigente' }}</p>
            @endforeach
            @unless ($garantia->ingresos->contains(fn ($ingreso) => ! $ingreso->estaAnulado()))
                <p>El ingreso por retención está anulado.</p>
                <form method="POST" action="{{ route('finanzas.garantias.registrar-retencion', $garantia) }}">
                    @csrf
            <input type="hidden" name="operacion" value="{{ $operacion }}">
                    <x-primary-button>Volver a registrar ingreso por retención</x-primary-button>
                </form>
            @endunless
        @endif
    </section>
@endif
@if ($esFinanciero && $garantia && in_array($garantia->estado, ['recibida', 'por_devolver'], true))
    <section class="ui-panel p-6 space-y-4">
        <h3 class="text-lg font-semibold">Gestionar garantía</h3>
        <form method="POST" action="{{ route('finanzas.garantias.devolver', $garantia) }}" class="space-y-3" onsubmit="return confirm('¿Confirmar que ya devolviste el total de la garantía?')">
            @csrf
            <input type="hidden" name="operacion" value="{{ $operacion }}">
            <x-input-label for="fecha_devolucion_garantia_{{ $garantia->id }}" value="Fecha de devolución" />
            <x-date-input id="fecha_devolucion_garantia_{{ $garantia->id }}" name="fecha_resolucion" :value="$valor('fecha_resolucion', now()->toDateString())" min="{{ $minFecha ?? ($garantia->fecha_pago ?? $garantia->recibida_en)->toDateString() }}" max="{{ now()->toDateString() }}" required />
            <x-input-error :messages="$errors->get('fecha_resolucion')" />
            <x-primary-button>Registrar devolución total</x-primary-button>
        </form>
        <details @if ($reintento && old('accion') === 'retener') open @endif>
            <summary class="cursor-pointer underline">Retener por daños y devolver el resto</summary>
            <form method="POST" action="{{ route('finanzas.garantias.retener', $garantia) }}" class="mt-4 space-y-4"
                x-data="{ retenido: @js($valor('monto_retenido', '')), total: {{ $garantia->monto }} }"
                @submit="if (!confirm('¿Confirmar la retención y que ya devolviste el saldo restante?')) $event.preventDefault()">
                @csrf
            <input type="hidden" name="operacion" value="{{ $operacion }}">
                <input type="hidden" name="accion" value="retener">
                <div>
                    <x-input-label for="fecha_retencion_garantia_{{ $garantia->id }}" value="Fecha de retención y devolución del saldo" />
                    <x-date-input id="fecha_retencion_garantia_{{ $garantia->id }}" name="fecha_resolucion" :value="$valor('fecha_resolucion', now()->toDateString())" min="{{ $minFecha ?? $garantia->fecha_pago->toDateString() }}" max="{{ now()->toDateString() }}" required />
                    <x-input-error :messages="$errors->get('fecha_resolucion')" />
                </div>
                <div>
                    <x-input-label for="monto_retenido_garantia_{{ $garantia->id }}" value="Monto retenido por daños (CLP)" />
                    <x-text-input id="monto_retenido_garantia_{{ $garantia->id }}" name="monto_retenido" type="number" x-model="retenido" min="1" max="{{ $garantia->monto }}" step="1" required />
                    <x-input-error :messages="$errors->get('monto_retenido')" />
                </div>
                <p>Saldo a devolver: <strong x-text="'$' + Math.max(0, total - Number(retenido || 0)).toLocaleString('es-CL')"></strong></p>
                <div>
                    <x-input-label for="motivo_retencion_garantia_{{ $garantia->id }}" value="Motivo de la retención" />
                    <textarea id="motivo_retencion_garantia_{{ $garantia->id }}" name="motivo_retencion" maxlength="500" rows="3" class="ui-input w-full" required>{{ $valor('motivo_retencion') }}</textarea>
                    <x-input-error :messages="$errors->get('motivo_retencion')" />
                </div>
                @unless($garantia->medio_pago)
                    <div><x-input-label :for="'medio_historico_'.$garantia->id" value="Medio de recepción de la garantía" />
                        <select id="medio_historico_{{ $garantia->id }}" name="medio_pago" class="ui-input w-full" required>
                            <option value="">Seleccionar medio recibido</option>
                            @foreach(\App\Models\Ingreso::MEDIOS as $medio => $nombre)<option value="{{ $medio }}">{{ $nombre }}</option>@endforeach
                        </select><x-input-error :messages="$errors->get('medio_pago')" />
                    </div>
                @endunless
                <p>Confirma cuando hayas devuelto el saldo restante.</p>
                <x-primary-button>Registrar retención y devolución del saldo</x-primary-button>
            </form>
        </details>
    </section>
@endif
