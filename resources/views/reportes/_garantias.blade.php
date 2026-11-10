<h2 class="text-lg font-semibold mb-4">Detalle de garantías</h2>
<table class="ui-table"><thead><tr><th>Origen / titular</th><th>Agrupación</th><th>Recepción</th><th>Monto recibido</th><th>Situación al cierre</th><th>Devuelto / retenido</th></tr></thead><tbody>
    @forelse($garantias as $garantia)
        @php
            $resuelta = $garantia->fecha_resolucion && $garantia->fecha_resolucion->toDateString() <= $filtros['hasta'];
            $sinFecha = ! $garantia->fecha_resolucion && in_array($garantia->estado, ['devuelta', 'retenida'], true);
            $reserva = $garantia->reserva;
            $solicitud = $garantia->solicitudInsumo;
        @endphp
        <tr><td><strong>{{ $solicitud ? 'Insumos #'.$solicitud->id : ($reserva ? 'Sede #'.$reserva->id : 'Garantía #'.$garantia->id) }}</strong><span class="ui-sub">{{ $solicitud?->solicitante_nombre ?? $reserva?->responsable_nombre ?? $reserva?->socio?->nombre_completo ?? 'Sin nombre registrado' }}</span></td>
            <td>{{ $solicitud?->grupo_nombre ?? $reserva?->grupo?->nombre ?? 'Sin agrupación' }}</td><td>{{ ($garantia->fecha_pago ?? $garantia->recibida_en)->format('d/m/Y') }}</td><td>${{ number_format($garantia->monto, 0, ',', '.') }}</td>
            <td>{{ $sinFecha ? 'Sin fecha de resolución' : ($resuelta ? \App\Models\Garantia::ESTADOS[$garantia->estado] : 'En custodia') }}@if($resuelta)<span class="ui-sub">{{ $garantia->fecha_resolucion->format('d/m/Y') }}</span>@endif</td>
            <td>{{ $resuelta || $sinFecha ? '$'.number_format($garantia->monto_devuelto ?? 0, 0, ',', '.').' / $'.number_format($garantia->monto_retenido ?? 0, 0, ',', '.') : 'Sin resolución al cierre' }}</td></tr>
    @empty<tr><td colspan="6">No hay garantías del período ni en custodia al cierre para estos filtros.</td></tr>@endforelse
</tbody></table>
