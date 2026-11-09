@props(['estado'])

@php
    $mapa = [
        'solicitado' => 'ui-status-pending',
        'emitido'    => 'ui-status-success',
        'rechazado'  => 'ui-status-danger',
        'anulado'    => 'ui-status-neutral',
    ];
@endphp

<span class="ui-status {{ $mapa[$estado] ?? $mapa['anulado'] }}">
    {{ \App\Models\Certificado::ESTADOS[$estado] ?? $estado }}
</span>
