<x-app-layout>
<x-slot name="header">
<x-page-heading title="Socios y agrupaciones">
@unless(request('crear'))<a href="{{ route('grupos.index', ['crear' => 1]) }}" class="ui-button ui-button-primary">Registrar agrupación</a>
@endunless
</x-page-heading>
</x-slot>
<div class="ui-page">
<x-socios-tabs />
<x-operation-notice />
@if(request('crear')) @include('grupos._form', ['grupo' => null]) @else
<section class="ui-panel overflow-x-auto">
<table class="ui-table">
<thead>
<tr>
<th>Agrupación</th>
<th>Representante</th>
<th>Estado</th>
<th>Gestión</th>
</tr>
</thead>
@forelse($grupos as $grupo)<x-record-row :id="'grupo_'.$grupo->id" :columns="4" label="Ver detalles y gestionar">
<x-slot name="summary">
<td>
<strong>{{ $grupo->nombre }}</strong>
</td>
<td>{{ $grupo->datosRepresentante()['nombre'] ?? 'Sin representante' }}</td>
<td>{{ $grupo->tieneRepresentanteVigente() ? 'Con representante' : 'Sin representante vigente' }}</td>
</x-slot>
@include('grupos._detalle')
</x-record-row>
@empty
<tbody>
<tr>
<td colspan="4">No hay agrupaciones registradas.</td>
</tr>
</tbody>
@endforelse
</table>
</section>
@endif
</div>
</x-app-layout>
