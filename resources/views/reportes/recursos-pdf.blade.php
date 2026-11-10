@extends('reportes.pdf-layout')
@section('titulo', 'Informe de uso de recursos')
@section('contenido')
    <p>{{ $grupoNombre }} · Del {{ \Carbon\Carbon::parse($filtros['desde'])->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($filtros['hasta'])->format('d/m/Y') }}</p>
    <table><thead><tr><th>Reservas de sede</th><th>Horas confirmadas</th><th>Solicitudes de insumos</th><th>Atrasados hoy</th></tr></thead><tbody><tr>@foreach(['reservas', 'horas', 'prestamos', 'atrasados'] as $clave)<td>{{ number_format($uso[$clave], $clave === 'horas' ? 1 : 0, ',', '.') }}</td>@endforeach</tr></tbody></table>
    <p class="nota">Sede por fecha de uso; insumos por fecha de solicitud. Estados actuales. Solo las reservas confirmadas suman horas. Los importes operativos no se vuelven a sumar a ingresos.</p>
    @include('reportes._reservas')
    @include('reportes._prestamos')
@endsection
