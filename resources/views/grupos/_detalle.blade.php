@php
    $operacion = 'grupo_'.$grupo->id;
    $valorFormulario = fn ($campo, $defecto = null) => old('operacion') === $operacion ? old($campo, $defecto) : $defecto;
    $errors = old('operacion') === $operacion ? $errors : new \Illuminate\Support\ViewErrorBag;
    $representante = $grupo->datosRepresentante();
@endphp
<h2 class="text-xl font-semibold">{{ $grupo->nombre }}</h2>
<dl class="ui-meta"><div><dt>Representante vigente</dt><dd>{{ $representante['nombre'] ?? 'Sin representante' }}</dd></div><div><dt>RUT</dt><dd>{{ $representante['rut'] ?? 'Sin registrar' }}</dd></div><div><dt>Correo del representante</dt><dd>{{ $representante['correo'] ?? 'Sin registrar' }}</dd></div><div><dt>Teléfono / dirección</dt><dd>{{ $representante['telefono'] ?? '' }} · {{ $representante['direccion'] ?? '' }}</dd></div><div><dt>Contacto de la agrupación</dt><dd>{{ $grupo->contacto_nombre }} · {{ $grupo->contacto_correo }}</dd></div><div><dt>Teléfono / dirección de contacto</dt><dd>{{ $grupo->contacto_telefono }} · {{ $grupo->contacto_direccion }}</dd></div></dl>
            <details class="ui-panel" @if (old('accion') === 'editar' && $errors->any()) open @endif>
                <summary class="cursor-pointer p-4 font-medium">Editar grupo</summary>
                @include('grupos._form', ['grupo' => $grupo])
            </details>

