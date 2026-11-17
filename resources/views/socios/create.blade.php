<x-app-layout>
    <x-slot name="header"><x-page-heading title="Mi ficha de socio" /></x-slot>

    @php
        // Se puede editar la solicitud mientras esté pendiente (incluye las reabiertas tras un rechazo).
        $edicion = $socio && $socio->estado === 'pendiente';
        $mostrarFormulario = ! $socio || $edicion;
    @endphp

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-profile-tabs />
            <x-ficha-tabs />

            @if($socio?->estado === 'por_firmar')
                <section class="ui-panel p-6 space-y-3">
                    <h2 class="text-lg font-semibold">Firma del libro de socios</h2>
                    <p>{{ $socio->cita ? 'Tu cita: '.$socio->cita->inicio->format('d/m/Y H:i') : 'Elige una hora disponible para firmar en la sede.' }}</p>
                    <a href="{{ route('citas.index') }}" class="ui-button ui-button-primary">{{ $socio->cita ? 'Ver o cambiar mi cita' : 'Agendar firma' }}</a>
                </section>
                <x-public-hours :horarios="$horariosAtencion" />
            @endif

            @if (session('status') === 'solicitud-enviada')
                <div class="p-4 bg-green-100 dark:bg-green-900/40 text-green-800 dark:text-green-200 rounded-lg text-sm">
                    Tu solicitud fue enviada. Un dirigente revisará tus documentos.
                </div>
            @endif

            @if (session('status') === 'solicitud-corregida')
                <div class="p-4 bg-green-100 dark:bg-green-900/40 text-green-800 dark:text-green-200 rounded-lg text-sm">
                    Guardamos tus cambios. Un dirigente revisará tu solicitud.
                </div>
            @endif

            @if ($socio)
                {{-- Ya existe una solicitud: se muestra su estado --}}
                <x-representante-badge :socio="$socio" />
                <div class="p-6 ui-panel space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Estado de tu solicitud</h3>
                        <x-estado-socio :estado="$socio->estado" />
                    </div>

                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        @switch($socio->estado)
                            @case('pendiente')
                                Documentación en revisión desde el {{ $socio->created_at->format('d/m/Y') }}.
                                @if ($socio->observaciones)
                                    <span class="block mt-2 font-medium">Motivo del rechazo anterior: {{ $socio->observaciones }}</span>
                                @endif
                                @break
                            @case('por_firmar')
                                Documentación aprobada. Puedes reservar una cita de firma o acudir durante la atención general, sujeto a disponibilidad.
                                @break
                            @case('activo')
                                Eres socio de la junta de vecinos desde el {{ $socio->fecha_ingreso?->format('d/m/Y') }}.
                                @break
                            @case('rechazado')
                                Tu solicitud no pudo ser aprobada.
                                @if ($socio->observaciones)
                                    <span class="block mt-2 font-medium">Motivo: {{ $socio->observaciones }}</span>
                                @endif
                                <span class="block mt-2">Solicita en sede la reapertura para corregir tus antecedentes.</span>
                                @break
                            @case('inactivo')
                                Ficha dada de baja el {{ $socio->fecha_baja?->format('d/m/Y') }}. Para consultas, acércate a la sede.
                                @break
                        @endswitch
                    </p>
                </div>
            @endif

            @if($socio && ! $mostrarFormulario)
            <section class="ui-panel p-6 space-y-6"><dl class="ui-meta"><div><dt>Nombre</dt><dd>{{ $socio->nombre_completo }}</dd></div><div><dt>RUT</dt><dd>{{ $socio->rut }}</dd></div><div><dt>Dirección</dt><dd>{{ $socio->direccion }}</dd></div><div><dt>Teléfono</dt><dd>{{ $socio->telefono }}</dd></div><div><dt>Residencia desde</dt><dd>{{ $socio->residente_desde->format('d/m/Y') }}</dd></div></dl><details><summary class="cursor-pointer font-medium">Documentos de mi ficha</summary><div class="mt-4 flex flex-wrap gap-4">@foreach(['carnet'=>'Carnet de identidad','boleta'=>'Boleta de servicio básico'] as $tipo=>$texto)@if($socio->{$tipo.'_path'})<a href="{{ route('socios.documento-propio',$tipo) }}" class="ui-link" target="_blank" rel="noopener">{{ $texto }}</a>@endif @endforeach</div></details></section>
            @endif
            @if ($mostrarFormulario)
                <div class="p-4 sm:p-8 ui-panel">
                    <header>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                            {{ $edicion ? 'Corregir mis datos' : 'Datos del solicitante' }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            Requisitos: residir en el sector hace al menos 6 meses, adjuntar tu carnet de identidad y una boleta de luz, agua u otro servicio básico que indique tu dirección.
                        </p>
                    </header>

                    <x-form-wizard :steps="['Identidad', 'Residencia', 'Documentos']" :fields="[['nombre_completo','rut'],['direccion','telefono','residente_desde'],['carnet','boleta']]">
                        <form novalidate method="POST" action="{{ $edicion ? route('socios.reenviar') : route('socios.store') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
                            @csrf
                            @if ($edicion)
                                @method('PUT')
                            @endif

                            <x-form-step number="0">
                                <div>
                                    <x-input-label for="nombre_completo" value="Nombre completo" />
                                    <x-text-input id="nombre_completo" name="nombre_completo" autocomplete="name" type="text" class="mt-1 block w-full"
                                        :value="old('nombre_completo', $socio?->nombre_completo ?? auth()->user()->name)" required autofocus />
                                    <x-input-error class="mt-2" :messages="$errors->get('nombre_completo')" />
                                </div>

                                <div>
                                    <x-input-label for="rut" value="RUT" />
                                    <x-text-input id="rut" name="rut" type="text" class="mt-1 block w-full"
                                        :value="old('rut', $socio?->rut)" placeholder="12345678-5" required />
                                    <x-input-error class="mt-2" :messages="$errors->get('rut')" />
                                </div>

                            </x-form-step>

                            <x-form-step number="1">
                                <div>
                                    <x-input-label for="direccion" value="Dirección" />
                                    <x-text-input id="direccion" name="direccion" autocomplete="street-address" type="text" class="mt-1 block w-full"
                                        :value="old('direccion', $socio?->direccion)" required />
                                    <x-input-error class="mt-2" :messages="$errors->get('direccion')" />
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                    <div>
                                        <x-input-label for="telefono" value="Teléfono (fijo o móvil)" />
                                        <x-text-input id="telefono" name="telefono" autocomplete="tel" type="tel" maxlength="20" class="mt-1 block w-full"
                                            :value="old('telefono', $socio?->telefono)" required />
                                        <x-input-error class="mt-2" :messages="$errors->get('telefono')" />
                                    </div>

                                    <div>
                                        <x-input-label for="residente_desde" value="Resido en el sector desde" />
                                        <x-date-input id="residente_desde" name="residente_desde" class="mt-1 block w-full"
                                            :value="old('residente_desde', $socio?->residente_desde?->toDateString())" max="{{ now()->subMonths(6)->toDateString() }}" required />
                                        <x-input-error class="mt-2" :messages="$errors->get('residente_desde')" />
                                    </div>
                                </div>

                            </x-form-step>

                            <x-form-step number="2">
                                <div>
                                    <x-input-label for="carnet" value="Carnet de identidad (foto o PDF)" />
                                    <x-file-input id="carnet" name="carnet" accept=".jpg,.jpeg,.png,.pdf" :required="! $edicion" />
                                    @if ($edicion)
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Déjalo vacío para conservar el archivo actual.</p>
                                    @endif
                                    <x-input-error class="mt-2" :messages="$errors->get('carnet')" />
                                </div>

                                <div>
                                    <x-input-label for="boleta" value="Boleta de luz, agua u otro servicio básico (foto o PDF)" />
                                    <x-file-input id="boleta" name="boleta" accept=".jpg,.jpeg,.png,.pdf" :required="! $edicion" />
                                    @if ($edicion)
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Déjalo vacío para conservar el archivo actual.</p>
                                    @endif
                                    <x-input-error class="mt-2" :messages="$errors->get('boleta')" />
                                </div>

                            </x-form-step>

                            <x-wizard-actions />
                        </form>
                    </x-form-wizard>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
