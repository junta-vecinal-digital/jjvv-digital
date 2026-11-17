<x-app-layout>
    <x-slot name="header"><x-page-heading :title="$gestion ? 'Agenda de firmas' : 'Mis citas de firma'" description="Reserva una hora para firmar presencialmente el libro de socios." /></x-slot>
    <div class="ui-page">
        @unless($gestion)<x-profile-tabs /><x-ficha-tabs />@endunless
        @if(session('status'))<p class="ui-notice" role="status">{{ session('status') }}</p>@endif
        @if($errors->any())<div class="ui-notice" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        @if(! $gestion && $actual)
            <section class="ui-panel p-6 space-y-4">
                <h2 class="text-xl font-semibold">Tu cita reservada</h2>
                <p class="text-lg">{{ $actual->inicio->translatedFormat('l d \d\e F \d\e Y') }}, {{ $actual->inicio->format('H:i') }} a {{ $actual->fin->format('H:i') }}</p>
                <p>Acude a la sede para firmar el libro. Reservar una hora no activa tu ficha de socio.</p>
                @if($actual->inicio->isFuture())
                    <p>Para cambiarla, elige otro horario y confirma. Tu cita actual se conserva hasta completar el cambio.</p>
                    <form method="POST" action="{{ route('citas.cancelar', $actual) }}" onsubmit="return confirm('¿Cancelar tu cita de firma?');">@csrf<x-danger-button>Cancelar mi cita</x-danger-button></form>
                @else
                    <p>Esta cita ya comenzó. Si no asististe, contacta a la directiva para que registre la inasistencia y puedas reservar otra hora.</p>
                @endif
            </section>
        @endif

        @if($gestion)
            <details class="ui-panel p-6" @if($errors->hasAny(['fecha','hora_inicio','hora_fin','duracion','horario'])) open @endif>
                <summary class="cursor-pointer text-lg font-semibold">Publicar cupos de firma</summary>
                <form method="POST" action="{{ route('agenda.publicar') }}" class="mt-4 space-y-4">
                    @csrf
                    <p>Indica una fecha, un tramo de atención y la duración de cada cita. Se publicará un cupo por persona.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div><x-input-label for="publicar_fecha" value="Fecha" /><input class="ui-input w-full" id="publicar_fecha" type="date" name="fecha" min="{{ today()->toDateString() }}" value="{{ old('fecha', $fecha) }}" required></div>
                        <div><x-input-label for="duracion" value="Minutos por cita" /><select class="ui-input w-full" id="duracion" name="duracion">@foreach([10,15,20,30,60] as $minutos)<option value="{{ $minutos }}" @selected(old('duracion',15) == $minutos)>{{ $minutos }} minutos</option>@endforeach</select></div>
                        <div><x-input-label for="hora_inicio" value="Desde" /><input class="ui-input w-full" id="hora_inicio" type="time" name="hora_inicio" value="{{ old('hora_inicio') }}" required></div>
                        <div><x-input-label for="hora_fin" value="Hasta" /><input class="ui-input w-full" id="hora_fin" type="time" name="hora_fin" value="{{ old('hora_fin') }}" required></div>
                    </div>
                    <p class="text-sm">Ejemplo: de 10:00 a 11:00, con 15 minutos por cita, genera 4 cupos. Los horarios generales de atención se mantienen por separado.</p>
                    <x-primary-button>Publicar cupos</x-primary-button>
                </form>
            </details>
        @endif

        @if($gestion || ($socio?->estado === 'por_firmar' && (! $actual || $actual->inicio->isFuture())))
            <section class="ui-panel p-6 space-y-4">
                <h2 class="text-xl font-semibold">{{ $gestion ? 'Consultar día y agendar en ventanilla' : ($actual ? 'Elegir una nueva hora' : 'Elegir día y hora') }}</h2>
                <form method="GET" action="{{ route($gestion ? 'agenda.index' : 'citas.index') }}" class="flex flex-wrap items-end gap-3">
                    @if($gestion)
                        <div><x-input-label for="consultar_fecha" value="Día de atención" /><input class="ui-input" id="consultar_fecha" type="date" name="fecha" value="{{ $fecha }}" required></div>
                        @if(request('socio_id'))<input type="hidden" name="socio_id" value="{{ request('socio_id') }}">@endif
                    @else
                        <div><x-input-label for="consultar_fecha" value="Días con horas disponibles" /><select class="ui-input" id="consultar_fecha" name="fecha" required>@forelse($dias as $dia)<option value="{{ $dia }}" @selected($fecha === $dia)>{{ \Carbon\Carbon::parse($dia)->translatedFormat('l d/m/Y') }}</option>@empty<option value="">No hay horas publicadas</option>@endforelse</select></div>
                    @endif
                    <x-secondary-button type="submit">Ver horarios</x-secondary-button>
                    @if($gestion)<a class="ui-link" href="{{ route('agenda.index') }}">Hoy</a>@endif
                </form>
                @if($cupos->isNotEmpty())
                    <form method="POST" action="{{ route($gestion ? 'agenda.reservar' : 'citas.reservar') }}" class="space-y-4">
                        @csrf
                        @if($gestion)
                            <div><x-input-label for="socio_id" value="Persona con inscripción aprobada" />
                                <select class="ui-input w-full" id="socio_id" name="socio_id" required>
                                    <option value="">Selecciona una persona</option>
                                    @foreach($porFirmar as $persona)<option value="{{ $persona->id }}" @selected(old('socio_id', request('socio_id')) == $persona->id)>{{ $persona->nombre_completo }} · {{ $persona->rut }}{{ $persona->cita ? ' · Cita: '.$persona->cita->inicio->format('d/m H:i') : '' }}</option>@endforeach
                                </select>
                            </div>
                            <p class="text-sm">Si tiene una cita futura, se cambiará por el horario seleccionado. Para una cita pasada, registra primero la firma, inasistencia o cancelación.</p>
                        @endif
                        <fieldset><legend class="font-medium mb-3">Horas disponibles del {{ \Carbon\Carbon::parse($fecha)->format('d/m/Y') }}</legend>
                            <div class="flex flex-wrap gap-3">@foreach($cupos as $cupo)<label class="ui-button ui-button-secondary gap-2 cursor-pointer"><input type="radio" name="cita_id" value="{{ $cupo->id }}" required @checked(old('cita_id') == $cupo->id)><span>{{ $cupo->inicio->format('H:i') }}–{{ $cupo->fin->format('H:i') }}</span></label>@endforeach</div>
                        </fieldset>
                        <x-primary-button>{{ ! $gestion && $actual ? 'Confirmar cambio de hora' : 'Confirmar cita' }}</x-primary-button>
                    </form>
                @else
                    <p>No hay horas disponibles para este día.{{ $gestion ? ' Publica nuevos cupos o consulta otra fecha.' : ' Elige otro día o contacta a la directiva: directiva@contactojjvv.cl.' }}</p>
                @endif
            </section>
        @elseif(! $gestion && $socio?->estado !== 'por_firmar')
            <p class="ui-notice">Podrás agendar cuando tu inscripción esté aprobada y pendiente de firma. <a class="ui-link" href="{{ route('socios.create') }}">Consultar mi ficha</a></p>
        @endif

        @if($gestion)
            <section class="ui-panel p-6 space-y-4">
                <h2 class="text-xl font-semibold">Atención del {{ \Carbon\Carbon::parse($fecha)->format('d/m/Y') }}</h2>
                @forelse($agenda as $cita)
                    <div class="border-t pt-4 space-y-3">
                        <h3 class="font-semibold">{{ $cita->inicio->format('H:i') }}–{{ $cita->fin->format('H:i') }} · {{ $cita->socio?->nombre_completo ?? 'Cupo libre' }}</h3>
                        @if($cita->socio)
                            <p>{{ $cita->socio->rut }} · Teléfono: {{ $cita->socio->telefono }}</p>
                            <div class="flex flex-wrap gap-3">
                                <a class="ui-link" href="{{ route('socios.show', $cita->socio) }}">Ver ficha o confirmar firma</a>
                                @if($cita->fin->lte(now()))
                                    <form method="POST" action="{{ route('agenda.inasistencia', $cita) }}" onsubmit="return confirm('¿Confirmas que esta persona no asistió?');">@csrf<input type="hidden" name="socio_id" value="{{ $cita->socio_id }}"><x-secondary-button type="submit">No asistió</x-secondary-button></form>
                                @endif
                            </div>
                            <details><summary class="cursor-pointer">Cancelar cita y retirar este cupo</summary>
                                <form method="POST" action="{{ route('agenda.cancelar', $cita) }}" class="mt-3 space-y-3">@csrf
                                    <input type="hidden" name="socio_id" value="{{ $cita->socio_id }}">
                                    <x-input-label :for="'motivo_'.$cita->id" value="Motivo visible para el vecino" />
                                    <input class="ui-input w-full" id="motivo_{{ $cita->id }}" name="motivo" maxlength="500" required>
                                    <p class="text-sm">Informa también a la persona por los medios habituales. Esta acción no envía correos ni mensajes.</p>
                                    <x-danger-button>Confirmar cancelación</x-danger-button>
                                </form>
                            </details>
                        @elseif($cita->inicio->isFuture())
                            <form method="POST" action="{{ route('agenda.retirar', $cita) }}">@csrf<x-secondary-button type="submit">Retirar cupo</x-secondary-button></form>
                        @endif
                    </div>
                @empty<p>No hay cupos publicados para esta fecha.</p>@endforelse
            </section>
        @endif

        <section class="ui-panel p-6 space-y-4">
            <h2 class="text-xl font-semibold">{{ $gestion ? 'Historial del día' : 'Historial de mis citas' }}</h2>
            @forelse($historial as $registro)
                <div class="border-t pt-3">
                    <p><strong>{{ \Carbon\Carbon::parse($registro->inicio)->format('d/m/Y H:i') }}</strong>{{ $gestion ? ' · '.$registro->nombre_completo : '' }} · {{ ['cancelada'=>'Cancelada','reprogramada'=>'Cambio de hora','firmada'=>'Firma registrada','no_asistio'=>'No asistió','historica'=>'Registro anterior, sin resultado informado'][$registro->estado] ?? $registro->estado }}</p>
                    @if($registro->motivo)<p>{{ $registro->motivo }}</p>@endif
                </div>
            @empty<p>No hay citas anteriores registradas.</p>@endforelse
            {{ $historial->links() }}
        </section>
    </div>
</x-app-layout>
