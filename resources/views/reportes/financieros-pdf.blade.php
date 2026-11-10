@extends('reportes.pdf-layout')
@section('titulo', 'Resumen financiero')
@section('contenido')
    <p>{{ $grupoNombre }} · Del {{ \Carbon\Carbon::parse($filtros['desde'])->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($filtros['hasta'])->format('d/m/Y') }}</p>
    <table><thead><tr><th>Saldo inicial</th><th>Ingresos</th><th>Egresos</th><th>Cuotas devueltas</th><th>Saldo final</th></tr></thead><tbody><tr>
        <td>${{ number_format($saldos['inicial'], 0, ',', '.') }}</td>
        @foreach(['ingresos', 'egresos', 'devoluciones'] as $clave)<td>${{ number_format($totales[$clave], 0, ',', '.') }}</td>@endforeach
        <td>${{ number_format($saldos['final'], 0, ',', '.') }}</td>
    </tr></tbody></table>
    <p class="nota">Saldo inicial + ingresos − egresos − cuotas devueltas = saldo final. Se consideran los movimientos actualmente vigentes. Las garantías recibidas y devueltas se excluyen; las retenciones vigentes se incluyen como ingreso.</p>
    @if(!empty($filtros['grupo_id']))<p class="nota">El saldo corresponde únicamente a los registros del filtro. No representa toda la caja de la junta. No se atribuyen agrupaciones por nombre o concepto.</p>@endif
    @include('reportes._finanzas-tablas')
@endsection
