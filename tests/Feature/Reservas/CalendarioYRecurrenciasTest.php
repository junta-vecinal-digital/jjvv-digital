<?php

use App\Models\Grupo;
use App\Models\HorarioFijo;
use App\Models\Parametro;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(Carbon::parse('2026-10-05 08:00:00'));
    $this->directiva3a = User::factory()->create(['role' => 'presidente']);
    $this->grupo3a = Grupo::create(['nombre' => 'Taller de prueba 3a', 'representante_nombre' => 'Representante de prueba 3a', 'representante_rut' => '12345678-5']);
    $this->actingAs($this->directiva3a);
});

afterEach(function () {
    $this->travelBack();
});

function horarioBloque3a(Grupo $grupo, array $cambios = []): HorarioFijo
{
    return $grupo->horariosFijos()->create(array_replace([
        'dia_semana' => 1, 'hora_inicio' => '10:00', 'hora_fin' => '12:00',
    ], $cambios));
}

function datosReservaBloque3a(array $cambios = []): array
{
    return array_replace([
        'fecha' => '2026-11-02', 'hora_inicio' => '10:00', 'hora_fin' => '11:00', 'tipo' => 'actividad',
        'modalidad_solicitante' => 'manual', 'responsable_nombre' => 'Persona del calendario', 'responsable_rut' => '11111111-1',
        'responsable_direccion' => 'Calle 123', 'responsable_telefono' => '912345678',
    ], $cambios);
}


function reservaHistorica3a(Grupo $grupo, User $autor): Reserva
{
    $horario = horarioBloque3a($grupo);
    return Reserva::create([
        'tipo' => 'actividad', 'estado' => 'confirmada', 'motivo' => 'Actividad histórica',
        'grupo_id' => $grupo->id, 'horario_fijo_id' => $horario->id, 'creado_por' => $autor->id,
        'inicio' => '2026-11-02 10:00:00', 'fin' => '2026-11-02 12:00:00',
    ]);
}

test('las antiguas acciones de horarios y generación mensual no están disponibles', function (string $rol) {
    $reserva = reservaHistorica3a($this->grupo3a, $this->directiva3a);
    $antes = $reserva->fresh()->getAttributes();
    $horario = $reserva->horarioFijo;
    $this->actingAs(User::factory()->create(['role' => $rol]));
    $this->post('/grupos/'.$this->grupo3a->id.'/horarios', ['dia_semana' => 2, 'hora_inicio' => '14:00', 'hora_fin' => '15:00'])->assertNotFound();
    $this->put('/grupos/horarios/'.$horario->id, ['hora_inicio' => '14:00'])->assertNotFound();
    $this->delete('/grupos/horarios/'.$horario->id)->assertNotFound();
    $this->post('/grupos/'.$this->grupo3a->id.'/horarios/generar', ['mes' => '2026-11'])->assertNotFound();
    expect($reserva->fresh()->getAttributes())->toBe($antes);
    $this->assertDatabaseCount('reservas', 1);
    $this->assertDatabaseHas('horarios_fijos', ['id' => $horario->id]);
})->with(['presidente', 'secretario']);

test('las pautas sin reservas generadas ya no ocupan el calendario ni bloquean reservas', function () {
    horarioBloque3a($this->grupo3a);
    $this->get(route('calendario.index', ['semana' => '2026-11-02']))->assertOk()
        ->assertViewHas('celdas', fn ($celdas) => ! isset($celdas['2026-11-02']['10:00']));
    $this->post(route('reservas.store'), datosReservaBloque3a())->assertSessionHasNoErrors();
    $this->assertDatabaseCount('reservas', 1);
    $this->assertDatabaseCount('horarios_fijos', 1);
});

test('las reservas históricas siguen ocupando el intervalo y pueden cancelarse sin regenerarse', function () {
    $reserva = reservaHistorica3a($this->grupo3a, $this->directiva3a);
    $this->post(route('reservas.store'), datosReservaBloque3a())->assertSessionHasErrors('arriendo');
    $this->get(route('calendario.index', ['semana' => '2026-11-02']))->assertOk()
        ->assertViewHas('celdas', fn ($celdas) => ($celdas['2026-11-02']['10:00']['tipo'] ?? null) === 'reserva');
    $this->post(route('reservas.cancelar', $reserva))->assertSessionHasNoErrors();
    $this->get(route('calendario.index', ['semana' => '2026-11-02']))->assertOk()
        ->assertViewHas('celdas', fn ($celdas) => ! isset($celdas['2026-11-02']['10:00']));
    $this->post(route('reservas.store'), datosReservaBloque3a())->assertSessionHasNoErrors();
    expect($reserva->fresh()->estado)->toBe('cancelada');
    $this->assertDatabaseCount('reservas', 2);
});

test('los bloques y límites de sede se validan para reservas puntuales', function (int $bloque, string $inicio, string $fin, bool $valido) {
    Parametro::where('clave', 'sede_duracion_bloque_min')->update(['valor' => (string) $bloque]);
    $datos = ['hora_inicio' => $inicio, 'hora_fin' => $fin];
    $respuesta = $this->post(route('reservas.store'), datosReservaBloque3a($datos));
    if ($valido) $respuesta->assertSessionHasNoErrors();
    else $respuesta->assertSessionHasErrors('arriendo');
    $this->assertDatabaseCount('reservas', $valido ? 1 : 0);
})->with([
    [60, '09:00', '10:00', true], [60, '21:00', '22:00', true],
    [60, '09:30', '10:30', false], [30, '09:30', '10:30', true],
    [30, '09:15', '10:15', false], [60, '08:00', '09:00', false], [60, '22:00', '23:00', false],
]);

test('cambiar apertura y bloques conserva la ocupación de los intervalos originales', function (string $apertura, array $ocupadas, array $libres) {
    Reserva::create([
        'tipo' => 'actividad', 'estado' => 'confirmada', 'motivo' => 'Reserva de media hora original',
        'inicio' => '2026-11-02 10:30:00', 'fin' => '2026-11-02 11:30:00', 'creado_por' => $this->directiva3a->id,
    ]);
    Parametro::where('clave', 'sede_hora_inicio')->update(['valor' => $apertura]);
    Parametro::where('clave', 'sede_duracion_bloque_min')->update(['valor' => '60']);
    $this->get(route('calendario.index', ['semana' => '2026-11-02']))->assertOk()
        ->assertViewHas('celdas', function ($celdas) use ($ocupadas, $libres) {
            foreach ($ocupadas as $hora) if (($celdas['2026-11-02'][$hora]['tipo'] ?? null) !== 'reserva') return false;
            foreach ($libres as $hora) if (isset($celdas['2026-11-02'][$hora])) return false;
            return true;
        });
    $this->post(route('reservas.store'), datosReservaBloque3a([
        'hora_inicio' => $ocupadas[0], 'hora_fin' => Carbon::parse($ocupadas[0])->addHour()->format('H:i'),
    ]))->assertSessionHasErrors('arriendo');
})->with([
    ['09:00', ['10:00', '11:00'], ['09:00', '12:00']],
    ['09:30', ['10:30'], ['09:30', '11:30']],
]);

test('el socio consulta solo ocupación sin detalles y no puede gestionar ni imprimir', function () {
    reservaHistorica3a($this->grupo3a, $this->directiva3a);
    $usuario = User::factory()->create(['role' => 'vecino']);
    Socio::create([
        'user_id' => $usuario->id, 'nombre_completo' => 'Socio calendario 3a', 'rut' => '12345678-5',
        'direccion' => 'Calle 123', 'telefono' => '912345678', 'residente_desde' => '2020-01-01', 'estado' => 'activo',
    ]);
    $this->actingAs($usuario)->get(route('calendario.index', ['semana' => '2026-11-02']))->assertOk()
        ->assertSee('Ocupado')->assertDontSee($this->grupo3a->nombre)->assertDontSee('Representante de prueba 3a')
        ->assertViewHas('celdas', fn ($celdas) => $celdas['2026-11-02']['10:00']['texto'] === 'Ocupado');
    $this->post(route('reservas.store'), datosReservaBloque3a())->assertForbidden();
    $this->get(route('calendario.imprimir', ['periodo' => 'mes', 'fecha' => '2026-11-02']))->assertForbidden();
});

test('impresión semanal y mensual incluye reservas históricas sin duplicarlas y omite canceladas y vencidas', function (string $rol, string $periodo, int $dias) {
    reservaHistorica3a($this->grupo3a, $this->directiva3a);
    foreach (['cancelada', 'pendiente'] as $estado) Reserva::create([
        'tipo' => 'arriendo', 'estado' => $estado, 'motivo' => 'Actividad excluida '.$estado,
        'inicio' => '2026-11-03 15:00:00', 'fin' => '2026-11-03 16:00:00',
        'vence_en' => $estado === 'pendiente' ? now()->subMinute() : null,
    ]);
    $this->actingAs(User::factory()->create(['role' => $rol]))
        ->get(route('calendario.imprimir', ['periodo' => $periodo, 'fecha' => '2026-11-02']))->assertOk()
        ->assertSee('Lunes 02/11/2026')->assertDontSee('Actividad excluida')
        ->assertViewHas('agenda', function ($agenda) use ($dias) {
            $lunes = collect($agenda)->first(fn ($d) => $d['fecha']->toDateString() === '2026-11-02');
            return count($agenda) === $dias && $lunes['filas']->count() === 1;
        });
    $this->get(route('calendario.imprimir', ['periodo' => 'semana', 'fecha' => '2026-12-07']))->assertOk()
        ->assertViewHas('agenda', fn ($agenda) => collect($agenda)->every(fn ($dia) => $dia['filas']->isEmpty()));
})->with(['presidente', 'secretario'])->with([['semana', 7], ['mes', 30]]);
