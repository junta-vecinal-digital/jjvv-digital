@php
    $operacion = 'certificado_'.$certificado->id;
    $c = $certificado;
    $errors = old('operacion') === $operacion ? $errors : new \Illuminate\Support\ViewErrorBag;
@endphp
<section class="ui-panel space-y-6 p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2>Datos del certificado</h2>
        <x-estado-certificado :estado="$c->estado" />
    </div>
    <dl class="ui-meta">
        <div><dt>Solicitante</dt><dd>{{ $c->nombre_solicitante }} · {{ $c->rut_solicitante }}</dd></div>
        <div><dt>Dirección</dt><dd>{{ $c->direccion }}</dd></div>
        <div><dt>Dirigido a</dt><dd>{{ $c->dirigido_a }}</dd></div>
        <div><dt>Solicitud</dt><dd>{{ $c->created_at->format('d/m/Y H:i') }}</dd></div>
        @if($c->tipo === 'residencia')<div><dt>Monto</dt><dd>{{ $c->aporte === null ? 'Sin monto histórico registrado' : '$'.number_format($c->aporte, 0, ',', '.') }}</dd></div>@endif
        @if($c->medio_pago)<div><dt>Medio y referencia</dt><dd>{{ \App\Models\Ingreso::MEDIOS[$c->medio_pago] ?? $c->medio_pago }} · {{ $c->talonario ?? $c->numero_transaccion ?? 'Sin referencia' }}</dd></div>@endif
        @if($c->fecha_emision)
            <div><dt>Folio</dt><dd>{{ $c->folio }}</dd></div>
            <div><dt>Emisión y vigencia</dt><dd>{{ $c->fecha_emision->format('d/m/Y') }} · Hasta {{ $c->fecha_vencimiento->format('d/m/Y') }}</dd></div>
            <div><dt>Otorgante</dt><dd>{{ $c->otorgante_nombre ?? 'Identidad histórica no registrada' }} {{ $c->otorgante_cargo }}</dd></div>
            <div><dt>Código de verificación</dt><dd>{{ $c->codigoFormateado() }}</dd></div>
        @endif
        @if($c->observaciones)<div class="sm:col-span-2"><dt>Motivo u observaciones</dt><dd>{{ $c->observaciones }}</dd></div>@endif
    </dl>
    <div class="flex flex-wrap gap-4">
        @if(in_array($c->estado, ['emitido', 'anulado']))<a class="ui-link" href="{{ route('admin.certificados.pdf', $c) }}" target="_blank" rel="noopener">Ver PDF para imprimir</a>@endif
        @if($c->comprobante_path)<a class="ui-link" href="{{ route('admin.certificados.comprobante', $c) }}" target="_blank" rel="noopener">Ver comprobante</a>@endif
        @if($c->estado === 'solicitado' && $c->socio)
            @if($c->socio->carnet_path)<a class="ui-link" target="_blank" rel="noopener" href="{{ route('socios.documento', [$c->socio, 'carnet']) }}">Ver carnet</a>@endif
            @if($c->socio->boleta_path)<a class="ui-link" target="_blank" rel="noopener" href="{{ route('socios.documento', [$c->socio, 'boleta']) }}">Ver boleta</a>@endif
        @endif
    </div>
    @if($c->tipo === 'residencia' && $c->estado === 'emitido')
        <p class="text-xs text-gray-500">Descargas: {{ $c->descargas->count() }} @if($c->descargas->isNotEmpty()) · Última: {{ $c->descargas->max('descargado_en')->format('d/m/Y H:i') }} @endif</p>
        @if($c->fecha_retiro)
            <p class="text-sm">Retirado en sede el {{ $c->fecha_retiro->format('d/m/Y') }}.</p>
        @elseif($c->descarga_disponible_hasta?->isPast() && $c->descargas->isEmpty())
            <form method="POST" action="{{ route('admin.certificados.retirar', $c) }}">
                @csrf<input type="hidden" name="operacion" value="{{ $operacion }}">
                <x-primary-button>Registrar retiro en sede</x-primary-button>
            </form>
        @endif
    @elseif($c->tipo === 'socio' && $c->solo_impresion)
        <p class="text-sm text-gray-500">Entrega impresa en ventanilla.</p>
    @endif
    @if($c->estado === 'solicitado')
        <form method="POST" action="{{ route('admin.certificados.emitir', $c) }}" class="space-y-4 border-t border-gray-200 pt-5">
            @csrf<input type="hidden" name="operacion" value="{{ $operacion }}"><input type="hidden" name="validar_emitir" value="1">
            @if($c->tipo === 'residencia')
                <label class="flex gap-2"><input type="checkbox" name="documentos_verificados" value="1" required> Verifiqué identidad, domicilio y residencia.</label>
                @if(($c->aporte ?? \App\Models\Parametro::entero('certificado_residencia_valor')) > 0)<label class="flex gap-2"><input type="checkbox" name="pago_verificado" value="1" required> Verifiqué la recepción del monto y su respaldo.</label>@endif
            @endif
            <x-input-error :messages="$errors->get('documentos_verificados')" /><x-input-error :messages="$errors->get('pago_verificado')" />
            <x-primary-button>Validar y emitir certificado</x-primary-button>
        </form>
        <details><summary>Rechazar solicitud</summary>
            <form method="POST" action="{{ route('admin.certificados.rechazar', $c) }}" class="mt-4 space-y-4">
                @csrf<input type="hidden" name="operacion" value="{{ $operacion }}">
                <label for="rechazo_{{ $c->id }}">Motivo del rechazo</label><textarea id="rechazo_{{ $c->id }}" name="observaciones" rows="3" maxlength="500" class="ui-input w-full" required>{{ old('operacion') === $operacion ? old('observaciones') : '' }}</textarea>
                <x-input-error :messages="$errors->get('observaciones')" /><x-danger-button>Confirmar rechazo</x-danger-button>
            </form>
        </details>
    @elseif($c->estado === 'emitido')
        <details><summary>Anular certificado</summary>
            <form method="POST" action="{{ route('admin.certificados.anular', $c) }}" class="mt-4 space-y-4" onsubmit="return confirm('¿Anular el certificado? Esta acción no se puede deshacer.')">
                @csrf<input type="hidden" name="operacion" value="{{ $operacion }}">
                <label for="anulacion_{{ $c->id }}">Motivo de anulación</label><textarea id="anulacion_{{ $c->id }}" name="observaciones" rows="3" maxlength="500" class="ui-input w-full" required>{{ old('operacion') === $operacion ? old('observaciones') : '' }}</textarea>
                <x-input-error :messages="$errors->get('observaciones')" /><x-danger-button>Anular certificado</x-danger-button>
            </form>
        </details>
    @endif
</section>
