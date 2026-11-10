<h2 class="text-lg font-semibold mb-4">Solicitudes de insumos</h2>
<table class="ui-table"><thead><tr><th>Solicitud / titular</th><th>Agrupación</th><th>Insumos</th><th>Estado actual</th><th>Entrega / devolución</th></tr></thead><tbody>
    @forelse($prestamos as $prestamo)<tr><td>#{{ $prestamo->id }} · {{ $prestamo->solicitante_nombre }}<span class="ui-sub">Solicitado el {{ $prestamo->created_at->format('d/m/Y') }}</span></td><td>{{ $prestamo->grupo_nombre ?? 'Sin agrupación' }}</td>
        <td>@forelse($prestamo->lineas as $linea)<span class="block">{{ $linea->nombre_insumo }} · {{ $linea->cantidad }}</span>@empty Sin detalle registrado @endforelse</td>
        <td>{{ \App\Models\SolicitudInsumo::ESTADOS[$prestamo->estado] ?? $prestamo->estado }}@if($prestamo->fecha_comprometida && $prestamo->atrasado())<span class="ui-sub">Atrasado hoy</span>@endif</td>
        <td>{{ $prestamo->fecha_entrega?->format('d/m/Y') ?? 'Sin entrega' }}<span class="ui-sub">{{ $prestamo->fecha_devolucion ? 'Devuelto: '.$prestamo->fecha_devolucion->format('d/m/Y') : ($prestamo->fecha_comprometida ? 'Compromiso: '.$prestamo->fecha_comprometida->format('d/m/Y') : 'Sin fecha comprometida') }}</span></td></tr>
    @empty<tr><td colspan="5">No hay solicitudes de insumos para este período y agrupación.</td></tr>@endforelse
</tbody></table>
