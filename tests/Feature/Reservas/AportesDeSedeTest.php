<?php

use App\Models\Ingreso;
use App\Models\Grupo;
use App\Models\Parametro;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    $this->travelTo(now()->startOfDay()->addHours(8));
    $this->directivaAporte = User::factory()->create(['role' => 'presidente']);
    $usuario = User::factory()->create(['role' => 'vecino']);
    $this->socioAporte = Socio::create([
        'user_id' => $usuario->id, 'nombre_completo' => 'Solicitante de sede', 'rut' => '12345678-5',
        'direccion' => 'Calle Vecinal 123', 'telefono' => '912345678',
        'residente_desde' => '2020-01-01', 'estado' => 'activo',
    ]);
    $this->actingAs($this->directivaAporte);
});

afterEach(function () {
    $this->travelBack();
});

function solicitudSedeAporte(array $cambios = []): array
{
    return array_replace([
        'fecha' => now()->addDays(5)->toDateString(), 'hora_inicio' => '10:00', 'hora_fin' => '12:00',
    ], $cambios);
}

function pendienteSedeAporte(Socio $socio, array $cambios = []): Reserva
{
    return Reserva::create(array_replace([
        'tipo' => 'arriendo', 'estado' => 'pendiente', 'motivo' => 'Reserva de sede', 'tipo_nombre' => 'Reserva de sede',
        'inicio' => now()->addDays(5)->setTime(10, 0), 'fin' => now()->addDays(5)->setTime(12, 0),
        'socio_id' => $socio->id, 'creado_por' => $socio->user_id,
        'canal' => 'en_linea',
        'aporte_definido_en' => isset($cambios['valor_arriendo']) ? now() : null,
        'aporte_definido_por' => isset($cambios['valor_arriendo']) ? auth()->id() : null,
        'aporte_variable' => true, 'valor_arriendo' => 40000, 'valor_garantia' => 40000, 'vence_en' => now()->addHours(48),
    ], $cambios));
}

test('la solicitud en línea fija el precio e ignora montos y comprobantes anticipados', function () {
    $this->actingAs($this->socioAporte->user)->post(route('arriendos.store'), solicitudSedeAporte([
        'valor_arriendo' => 0, 'garantia_reserva' => 1, 'aporte_definido_por' => $this->directivaAporte->id,
        'comprobante' => UploadedFile::fake()->create('anticipado.pdf', 10, 'application/pdf'),
    ]))->assertSessionHasNoErrors();
    $reserva = Reserva::sole();
    expect($reserva->valor_arriendo)->toBe(40000)->and($reserva->valor_garantia)->toBe(40000)
        ->and($reserva->aporte_definido_en)->toBeNull()->and($reserva->comprobante_arriendo_path)->toBeNull();
    expect(Storage::disk('local')->allFiles())->toBe([]);
    $this->assertDatabaseCount('ingresos', 0);
});

test('la aprobación no modifica el precio ni extiende el plazo ni registra ingresos', function (string $rol) {
    $reserva = pendienteSedeAporte($this->socioAporte);
    $vence = $reserva->vence_en->copy();
    $usuario = User::factory()->create(['role' => $rol]);
    $this->actingAs($usuario)->post(route('arriendos.aprobar', $reserva), ['valor_arriendo' => 1, 'garantia_reserva' => 1])->assertSessionHasNoErrors();
    expect($reserva->refresh()->valor_arriendo)->toBe(40000)->and($reserva->valor_garantia)->toBe(40000)
        ->and($reserva->aporte_definido_por)->toBe($usuario->id)->and($reserva->vence_en->equalTo($vence))->toBeTrue();
    $this->post(route('arriendos.aprobar', $reserva))->assertSessionHasErrors('arriendo');
    $this->assertDatabaseCount('ingresos', 0);
    $this->assertDatabaseCount('garantias', 0);
})->with(['presidente', 'secretario']);

test('cada actividad tiene el mismo precio aun enviando otros importes', function (string $actividad) {
    $datos = ['actividad_reserva' => $actividad, 'socio_id' => $this->socioAporte->id, 'valor_arriendo' => -1, 'garantia_reserva' => 999];
    if ($actividad === 'grupo') $datos['grupo_id'] = Grupo::create(['nombre' => 'Grupo con representante', 'representante_id' => $this->socioAporte->id])->id;
    $this->post(route('arriendos.store'), solicitudSedeAporte($datos))->assertSessionHasNoErrors();
    expect(Reserva::sole()->valor_arriendo)->toBe(40000)->and(Reserva::sole()->valor_garantia)->toBe(40000);
})->with(['actividad', 'comunitaria', 'grupo', 'particular', 'taller']);

test('otros roles no aprueban ni confirman reservas', function (string $rol) {
    $reserva = pendienteSedeAporte($this->socioAporte);
    $usuario = $rol === 'vecino' ? $this->socioAporte->user : User::factory()->create(['role' => $rol]);
    $this->actingAs($usuario)->post(route('arriendos.aprobar', $reserva))->assertForbidden();
    $this->post(route('arriendos.confirmar', $reserva))->assertForbidden();
})->with(['vecino', 'admin', 'tesorero']);

test('la confirmación requiere respaldo y verifica ambos pagos antes de actualizar caja', function () {
    $reserva = pendienteSedeAporte($this->socioAporte);
    $this->post(route('arriendos.confirmar', $reserva))->assertSessionHasErrors('arriendo');
    $this->post(route('arriendos.aprobar', $reserva))->assertSessionHasNoErrors();
    $this->post(route('arriendos.confirmar', $reserva), ['pago_verificado' => 1, 'garantia_verificada' => 1])->assertSessionHasErrors('arriendo');
    $this->actingAs($this->socioAporte->user)->post(route('arriendos.comprobante.store', $reserva), [
        'numero_transaccion' => 'TRX-80000', 'comprobante' => UploadedFile::fake()->create('total.pdf', 10, 'application/pdf'),
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('ingresos', 0);
    $this->actingAs($this->directivaAporte)->post(route('arriendos.confirmar', $reserva), ['pago_verificado' => 1])->assertSessionHasErrors('garantia_verificada');
    $this->assertDatabaseCount('garantias', 0);
    $this->post(route('arriendos.confirmar', $reserva), ['pago_verificado' => 1, 'garantia_verificada' => 1])->assertSessionHasNoErrors();
    expect(Ingreso::sole()->monto)->toBe(40000)->and(Ingreso::saldoCaja())->toBe(40000)
        ->and($reserva->fresh()->garantia->monto)->toBe(40000)->and($reserva->garantia->registrada_en)->not->toBeNull();
    Storage::disk('local')->assertExists(Ingreso::sole()->comprobante_path);
    $this->post(route('arriendos.confirmar', $reserva), ['pago_verificado' => 1, 'garantia_verificada' => 1])->assertSessionHasErrors('arriendo');
    $this->assertDatabaseCount('ingresos', 1);
    $this->assertDatabaseCount('garantias', 1);
});

test('no admite adjuntos antes de aprobar fuera de plazo ni sustitución del respaldo', function (string $caso) {
    $reserva = pendienteSedeAporte($this->socioAporte, ['aporte_definido_en' => now()]);
    if ($caso === 'sin aprobar') $reserva->update(['aporte_definido_en' => null]);
    if ($caso === 'vencida') $reserva->update(['vence_en' => now()->subMinute()]);
    if (in_array($caso, ['cancelada', 'confirmada'])) $reserva->update(['estado' => $caso]);
    if ($caso === 'duplicado') {
        Storage::disk('local')->put('original.pdf', 'respaldo original');
        $reserva->update(['comprobante_arriendo_path' => 'original.pdf']);
    }
    $archivos = Storage::disk('local')->allFiles();
    $this->actingAs($this->socioAporte->user)->post(route('arriendos.comprobante.store', $reserva), [
        'numero_transaccion' => 'TRX-NUEVA', 'comprobante' => UploadedFile::fake()->create('nuevo.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('arriendo');
    expect(Storage::disk('local')->allFiles())->toBe($archivos);
})->with(['sin aprobar', 'vencida', 'cancelada', 'confirmada', 'duplicado']);

test('el archivo de reserva rechaza tipo y tamaño inválidos sin guardar respaldo', function (string $caso) {
    $reserva = pendienteSedeAporte($this->socioAporte, ['aporte_definido_en' => now()]);
    $archivo = $caso === 'tipo' ? UploadedFile::fake()->create('texto.txt', 1, 'text/plain') : UploadedFile::fake()->create('grande.pdf', 5121, 'application/pdf');
    $this->actingAs($this->socioAporte->user)->post(route('arriendos.comprobante.store', $reserva), ['numero_transaccion' => 'TRX', 'comprobante' => $archivo])->assertSessionHasErrors('comprobante');
    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with(['tipo', 'tamaño']);

test('ventanilla permite adjuntar al crear o después sin confirmar anticipadamente', function (bool $alCrear) {
    $datos = solicitudSedeAporte([
        'modalidad_solicitante' => 'manual', 'responsable_nombre' => 'Vecino sin ficha', 'responsable_rut' => '11111111-1',
        'responsable_direccion' => 'Pasaje 123', 'responsable_telefono' => '912345678', 'numero_transaccion' => 'TRX-SEDE',
    ]);
    if ($alCrear) $datos['comprobante'] = UploadedFile::fake()->create('total.pdf', 10, 'application/pdf');
    $this->post(route('arriendos.store'), $datos)->assertSessionHasNoErrors();
    $reserva = Reserva::sole();
    expect($reserva->estado)->toBe('pendiente')->and($reserva->canal)->toBe('ventanilla');
    $this->assertDatabaseCount('ingresos', 0);
    if (! $alCrear) $this->post(route('arriendos.comprobante.store', $reserva), [
        'numero_transaccion' => 'TRX-SEDE', 'comprobante' => UploadedFile::fake()->create('total.pdf', 10, 'application/pdf'),
    ])->assertSessionHasNoErrors();
    $this->post(route('arriendos.confirmar', $reserva), ['pago_verificado' => 1, 'garantia_verificada' => 1])->assertSessionHasNoErrors();
    expect(Ingreso::saldoCaja())->toBe(40000);
})->with([false, true]);

test('aprobar una solicitud histórica conserva sus montos guardados', function () {
    $reserva = pendienteSedeAporte($this->socioAporte, ['valor_arriendo' => 17500, 'valor_garantia' => 0, 'aporte_definido_en' => null]);
    $this->post(route('arriendos.aprobar', $reserva))->assertSessionHasNoErrors();
    expect($reserva->refresh()->valor_arriendo)->toBe(17500)->and($reserva->valor_garantia)->toBe(0);
});

test('parámetros no permite cambiar precios fijos y la reserva no presenta campos de importe', function () {
    $antes = Parametro::whereIn('clave', ['arriendo_valor', 'arriendo_garantia', 'certificado_residencia_valor'])->pluck('valor', 'clave')->all();
    $this->actingAs(User::factory()->create(['role' => 'admin']))->put(route('parametros.update'), ['valores' =>
        Parametro::whereNotIn('clave', array_keys($antes))->pluck('valor', 'clave')->all() + ['arriendo_valor' => 1, 'arriendo_garantia' => 2, 'certificado_residencia_valor' => 3],
    ])->assertSessionHasNoErrors();
    expect(Parametro::whereIn('clave', array_keys($antes))->pluck('valor', 'clave')->all())->toBe($antes);
    $this->actingAs($this->directivaAporte)->get(route('reservas.index', ['crear' => 1]))->assertOk()->assertSee('$80.000')
        ->assertDontSee('name="valor_arriendo"', false)->assertDontSee('name="garantia_reserva"', false);
});


test('ventanilla conserva efectivo y talonario al registrar automáticamente los dos movimientos', function () {
    $this->post(route('arriendos.store'), solicitudSedeAporte([
        'modalidad_solicitante' => 'manual', 'responsable_nombre' => 'Vecino de caja', 'responsable_rut' => '11111111-1',
        'responsable_direccion' => 'Calle 123', 'responsable_telefono' => '912345678',
        'comprobante' => UploadedFile::fake()->create('recibo.pdf', 10, 'application/pdf'),
    ]))->assertSessionHasNoErrors();
    $reserva = Reserva::sole();
    $pago = ['pago_verificado' => 1, 'garantia_verificada' => 1, 'medio_pago' => 'efectivo'];
    $this->post(route('arriendos.confirmar', $reserva), $pago)->assertSessionHasErrors('talonario');
    $this->assertDatabaseCount('ingresos', 0);
    $this->post(route('arriendos.confirmar', $reserva), $pago + ['talonario' => 'T-80000'])->assertSessionHasNoErrors();
    expect(Ingreso::sole()->medio_pago)->toBe('efectivo')->and(Ingreso::sole()->talonario)->toBe('T-80000')
        ->and($reserva->fresh()->garantia->medio_pago)->toBe('efectivo')->and(Ingreso::saldoCaja())->toBe(40000);
});
