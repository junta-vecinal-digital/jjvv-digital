@extends('reportes.pdf-layout')
@section('titulo', 'Informe de garantías')
@section('contenido')
    <p>{{ $grupoNombre }} · Del {{ \Carbon\Carbon::parse($filtros['desde'])->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($filtros['hasta'])->format('d/m/Y') }}</p>
    <table><thead><tr><th>En custodia al cierre</th><th>Recibidas en el período</th><th>Devueltas en el período</th><th>Retenidas en el período</th></tr></thead><tbody><tr>@foreach(['custodia', 'recibidas', 'devueltas', 'retenidas'] as $clave)<td>${{ number_format($totalesGarantias[$clave], 0, ',', '.') }}</td>@endforeach</tr></tbody></table>
    <p class="nota">Las garantías están separadas de caja. Recepciones según fecha de pago o recepción histórica; devoluciones y retenciones según resolución. El listado incluye movimientos del período y garantías en custodia al cierre.</p>
    @if($sinFechaResolucion)<p class="nota">{{ $sinFechaResolucion }} registros sin fecha de resolución no se atribuyen al período de devolución o retención ni al total en custodia.</p>@endif
    @include('reportes._garantias')
@endsection
