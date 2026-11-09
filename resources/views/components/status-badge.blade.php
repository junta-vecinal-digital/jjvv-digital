@props(['state', 'label'])

@php
    $color = match ($state) {
        'pendiente', 'por_devolver' => 'ui-status-pending',
        'confirmada', 'aprobado', 'devuelto', 'devuelta' => 'ui-status-success',
        'atrasado', 'retenida' => 'ui-status-danger',
        default => 'ui-status-neutral',
    };
@endphp
<span class="ui-status {{ $color }}">{{ $label }}</span>
