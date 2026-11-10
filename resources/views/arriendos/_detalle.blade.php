@php
    $operacion = 'reserva_'.$reserva->id;
    $reintento = old('operacion') === $operacion;
    $valor = fn ($campo, $defecto = null) => $reintento ? old($campo, $defecto) : $defecto;
    $errors = $reintento ? $errors : new \Illuminate\Support\ViewErrorBag;
@endphp
@if ($esDirigente && $reserva->aporte_variable && $reserva->estado === 'pendiente' && $reserva->aporte_definido_en && ($reserva->valor_arriendo > 0 || $reserva->valor_garantia > 0) && ! $reserva->comprobante_arriendo_path)
    <p class="ui-notice">Falta el comprobante de pago.</p>
@endif
<section class="ui-panel p-6 space-y-4">
    <p>Estado: <x-status-badge :state="$reserva->estado" :label="\App\Models\Reserva::ESTADOS[$reserva->estado] ?? $reserva->estado" /></p>
    <dl class="ui-meta">
        <div><dt>Solicitante</dt><dd>{{ $reserva->responsable_nombre ?? $reserva->socio?->nombre_completo }}</dd></div>
        <div><dt>Actividad</dt><dd>{{ $reserva->motivo }}</dd></div>
        @if ($reserva->responsable_rut)<div><dt>RUT</dt><dd>{{ $reserva->responsable_rut }}</dd></div>@endif
        @if ($reserva->responsable_direccion)<div><dt>Domicilio</dt><dd>{{ $reserva->responsable_direccion }}</dd></div>@endif
        @if ($reserva->responsable_telefono)<div><dt>Teléfono</dt><dd>{{ $reserva->responsable_telefono }}</dd></div>@endif
        @if ($reserva->canal)<div><dt>Canal</dt><dd>{{ $reserva->canal === 'ventanilla' ? 'Ventanilla' : 'En línea' }}</dd></div>@endif
        @if ($reserva->grupo)<div><dt>Agrupación</dt><dd>{{ $reserva->grupo->nombre }}</dd></div>@endif
        <div><dt>Fecha y horario</dt><dd>{{ $reserva->inicio->format('d/m/Y') }} · {{ $reserva->inicio->format('H:i') }} a {{ $reserva->fin->format('H:i') }}</dd></div>
    </dl>
    @if ($reserva->tipo !== 'arriendo')
        <p>Actividad: {{ $reserva->motivo }} · Sin aporte</p>
    @elseif ($reserva->aporte_variable)
        <p class="font-semibold">Arriendo: {{ $reserva->valor_arriendo === null ? 'Pendiente de definir por presidente o secretario' : ($reserva->valor_arriendo == 0 ? '$0 · Reserva sin aporte' : '$'.number_format($reserva->valor_arriendo, 0, ',', '.')) }}</p>
    @else
        <p>Arriendo: ${{ number_format($reserva->valor_arriendo, 0, ',', '.') }} · Garantía: ${{ number_format($reserva->valor_garantia, 0, ',', '.') }}</p>
        <p class="font-semibold">Total: ${{ number_format($reserva->valor_arriendo + $reserva->valor_garantia, 0, ',', '.') }}</p>
    @endif
    @if ($reserva->aporte_variable && $reserva->valor_garantia > 0)<p>Garantía: ${{ number_format($reserva->valor_garantia, 0, ',', '.') }}</p>@endif
    @if ($reserva->estado === 'pendiente')
        <p>Confirmar antes del {{ $reserva->vence_en->format('d/m/Y H:i') }}. Después se libera el horario.</p>
    @elseif ($reserva->estado === 'vencida')
        <p>La solicitud venció sin validación. El horario quedó liberado.</p>
    @endif
    @if ($reserva->garantia)
        <p>Garantía: {{ \App\Models\Garantia::ESTADOS[$reserva->garantia->estado] }}</p>
    @endif
    <p>Número de transacción: {{ $reserva->numero_transaccion ?? 'Sin registrar' }}</p>
    @if ($reserva->comprobante_arriendo_path)
        <a class="underline" href="{{ route('arriendos.comprobante', $reserva) }}" target="_blank" rel="noopener">Ver comprobante del total</a>
    @endif
</section>
@if ($esDirigente && $reserva->aporte_variable && $reserva->estado === 'pendiente' && ! $reserva->aporte_definido_en)
    <form class="ui-panel p-6 space-y-4" method="POST" action="{{ route('arriendos.aprobar', $reserva) }}">
        @csrf
        <input type="hidden" name="operacion" value="{{ $operacion }}">
        <h3 class="text-lg font-semibold">Aprobar solicitud</h3>
        <x-primary-button>Aprobar solicitud</x-primary-button>
    </form>
@endif
@if ($reserva->aporte_variable && $reserva->estado === 'pendiente' && ($reserva->valor_arriendo > 0 || $reserva->valor_garantia > 0) && $reserva->aporte_definido_en && $reserva->valor_arriendo !== null && ! $reserva->comprobante_arriendo_path && ($reserva->canal === 'ventanilla' ? $esDirigente : (auth()->user()->esSocioActivo() && $reserva->socio_id === auth()->user()->socio->id)))
    <form class="ui-panel p-6 space-y-4" method="POST" enctype="multipart/form-data" action="{{ route('arriendos.comprobante.store', $reserva) }}">
        @csrf
        <input type="hidden" name="operacion" value="{{ $operacion }}">
        <x-datos-transferencia :monto="$reserva->valor_arriendo + $reserva->valor_garantia" />
        <x-input-label :for="'transaccion_'.$reserva->id" value="Número de transacción" />
        <x-text-input :id="'transaccion_'.$reserva->id" name="numero_transaccion" maxlength="50" :value="$valor('numero_transaccion', $reserva->numero_transaccion)" required />
        <x-input-error :messages="$errors->get('numero_transaccion')" />
        <x-input-label :for="'archivo_'.$reserva->id" value="Comprobante del total (PDF, JPG o PNG, máximo 5 MB)" />
        <x-file-input :id="'archivo_'.$reserva->id" name="comprobante" accept=".pdf,.jpg,.jpeg,.png" required />
        <x-input-error :messages="$errors->get('comprobante')" />
        <x-primary-button>Enviar comprobante para revisión</x-primary-button>
    </form>
@endif
@if ($volverFinanzas) @include('finanzas._garantia', ['garantia' => $reserva->garantia, 'esFinanciero' => $esFinanciero]) @endif
@if ($esDirigente && $reserva->tipo === 'arriendo' && $reserva->estado === 'pendiente' && (! $reserva->aporte_variable || ($reserva->valor_arriendo !== null && (($reserva->valor_arriendo == 0 && $reserva->valor_garantia <= 0) || $reserva->comprobante_arriendo_path))))
    <form class="ui-panel p-6 space-y-4" method="POST" action="{{ route('arriendos.confirmar', $reserva) }}" x-data="{ medio: @js($valor('medio_pago', 'transferencia')) }">
        @csrf
        <input type="hidden" name="operacion" value="{{ $operacion }}">
        <h3 class="text-lg font-semibold">Verificar pago y confirmar</h3>
        @if($reserva->canal === 'ventanilla')
            <div><x-input-label :for="'medio_pago_'.$reserva->id" value="Medio de pago recibido" />
                <select id="medio_pago_{{ $reserva->id }}" name="medio_pago" x-model="medio" class="ui-input w-full" required>
                    @foreach(\App\Models\Ingreso::MEDIOS as $clave => $nombre)<option value="{{ $clave }}">{{ $nombre }}</option>@endforeach
                </select><x-input-error :messages="$errors->get('medio_pago')" />
            </div>
            <div x-show="medio === 'efectivo'"><x-input-label :for="'talonario_'.$reserva->id" value="Número de talonario" />
                <x-text-input :id="'talonario_'.$reserva->id" name="talonario" :value="$valor('talonario')" x-bind:disabled="medio !== 'efectivo'" x-bind:required="medio === 'efectivo'" maxlength="30" />
                <x-input-error :messages="$errors->get('talonario')" />
            </div>
        @endif
        @if (! $reserva->aporte_variable || $reserva->valor_arriendo > 0)
            <label class="flex gap-2"><input type="checkbox" name="pago_verificado" value="1" required @checked($valor('pago_verificado'))> Arriendo verificado</label>
            <x-input-error :messages="$errors->get('pago_verificado')" />
        @else
            <p>La reserva puede confirmarse sin aporte.</p>
        @endif
        @if (! $reserva->aporte_variable || $reserva->valor_garantia > 0)
            <label class="flex gap-2"><input type="checkbox" name="garantia_verificada" value="1" required @checked($valor('garantia_verificada'))> Pago de la garantía verificado</label>
            <x-input-error :messages="$errors->get('garantia_verificada')" />
        @endif
        <x-primary-button>Confirmar pago y reserva</x-primary-button>
    </form>
@endif
@if (($esDirigente || (auth()->user()->esSocioActivo() && $reserva->socio_id === auth()->user()->socio->id)) && in_array($reserva->estado, \App\Models\Reserva::ESTADOS_OCUPAN, true))
    <form method="POST" action="{{ route('reservas.cancelar', $reserva) }}" onsubmit="return confirm('¿Cancelar la reserva y liberar el horario? Si hay garantía recibida, quedará por devolver.')">
        @csrf
        <input type="hidden" name="operacion" value="{{ $operacion }}">
        <x-secondary-button type="submit">Cancelar reserva</x-secondary-button>
    </form>
@endif
