<x-app-layout>
    <x-slot name="header"><x-page-heading :title="($reserva->aporte_variable ? 'Reserva de sede' : 'Arriendo').' #'.$reserva->id" description="Consulta el horario, el solicitante y el estado de la reserva." /></x-slot>
    <div class="max-w-4xl mx-auto px-4 py-6 space-y-6">
        @if ($volverFinanzas)<x-finanzas-tabs />@endif
        @if ($volverReservas)
            <a class="underline" href="{{ route('reservas.index', ['semana' => $reserva->inicio->copy()->startOfWeek()->toDateString()]) }}">Volver a reservas</a>
        @else
            <a class="ui-link" href="{{ route($volverFinanzas ? 'finanzas.arriendos.index' : 'arriendos.index') }}">{{ $volverFinanzas ? 'Volver al registro de garantías' : 'Volver a reservas' }}</a>
        @endif
        @if (session('status'))
            <p role="status" class="ui-panel p-4">{{ match(session('status')) { 'arriendo-solicitado' => 'Solicitud registrada.', 'aporte-definido' => 'Solicitud aprobada. Puedes adjuntar el comprobante.', 'comprobante-adjuntado' => 'Comprobante enviado.', 'arriendo-confirmado' => 'Reserva confirmada.', 'reserva-cancelada' => 'Reserva cancelada.', 'arriendo-registrado' => $reserva->aporte_variable ? 'Aporte registrado en ingresos.' : 'Aporte de sede registrado en ingresos y garantía registrada por separado.', 'garantia-por-devolver' => 'Garantía marcada como por devolver.', 'garantia-resuelta' => 'Resolución de garantía registrada.', 'retencion-registrada' => 'Ingreso reingresado.', default => '' } }}</p>
        @endif
        <x-input-error :messages="$errors->get('arriendo')" />
        <x-input-error :messages="$errors->get('reserva')" />
        <x-input-error :messages="$errors->get('finanzas')" />
        @include('arriendos._detalle')
    </div>
</x-app-layout>
