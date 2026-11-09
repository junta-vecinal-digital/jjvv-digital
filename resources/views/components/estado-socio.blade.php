@props(['estado'])

@php
    $mapa = [
        'pendiente'  => ['Pendiente de revisión', 'ui-status-pending'],
        'por_firmar' => ['Pendiente de firma',    'ui-status-pending'],
        'activo'     => ['Socio activo',          'ui-status-success'],
        'rechazado'  => ['Rechazada',             'ui-status-danger'],
        'inactivo'   => ['Inactivo',              'ui-status-neutral'],
    ];
    [$etiqueta, $clases] = $mapa[$estado];
@endphp

<span class="ui-status {{ $clases }}">
    {{ $etiqueta }}
</span>
