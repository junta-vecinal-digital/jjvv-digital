<h2 class="text-lg font-semibold mb-2">Origen de los ingresos</h2>
<p class="text-sm text-gray-500 mb-4">Conceptos que explican los ingresos del período.</p>
<table class="ui-table"><thead><tr><th>Concepto</th><th>Movimientos</th><th>Total</th><th>Del ingreso del período</th></tr></thead><tbody>
    @forelse($desglose as $fila)<tr><td>{{ $fila['concepto'] }}</td><td>{{ $fila['cantidad'] }}</td><td class="font-semibold">${{ number_format($fila['monto'], 0, ',', '.') }}</td><td>{{ $totales['ingresos'] > 0 ? number_format(100 * $fila['monto'] / $totales['ingresos'], 1, ',', '.') : '0' }} %</td></tr>
    @empty<tr><td colspan="4">No hay ingresos para este período y agrupación.</td></tr>@endforelse
</tbody></table>
