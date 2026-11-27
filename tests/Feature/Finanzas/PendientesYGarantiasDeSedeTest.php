<?php

use App\Models\Garantia;
use App\Models\Ingreso;
use App\Models\ItemInventario;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\SolicitudInsumo;
use App\Models\TipoInsumo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    $this->presidentePendientes = User::factory()->create(['role' => 'presidente']);
    $this->secretarioPendientes = User::factory()->create(['role' => 'secretario']);
    $this->tesoreroPendientes = User::factory()->create(['role' => 'tesorero']);
    $this->vecinoPendientes = User::factory()->create(['role' => 'vecino']);
    $this->socioPendientes = Socio::create([
        'user_id' => $this->vecinoPendientes->id, 'nombre_completo' => 'Solicitante', 'rut' => '12345678-5',
        'direccion' => 'Calle 123', 'telefono' => '912345678', 'residente_desde' => '2020-01-01', 'estado' => 'activo',
    ]);
});

test('confirmar una reserva registra cuarenta mil de ingreso y cuarenta mil de garantía', function (string $rol) {
    $this->actingAs($this->vecinoPendientes)->post(route('arriendos.store'), [
        'actividad_reserva' => 'particular', 'fecha' => today()->addDays(5)->toDateString(), 'hora_inicio' => '10:00', 'hora_fin' => '11:00',
    ])->assertSessionHasNoErrors();
    $reserva = Reserva::sole();
    $dirigente = User::factory()->create(['role' => $rol]);
    $this->actingAs($dirigente)->post(route('arriendos.aprobar', $reserva), ['valor_arriendo' => 1, 'garantia_reserva' => 1])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('ingresos', 0);
    $this->actingAs($this->vecinoPendientes)->post(route('arriendos.comprobante.store', $reserva), [
        'numero_transaccion' => 'TRX-TOTAL', 'comprobante' => UploadedFile::fake()->create('total.pdf', 10, 'application/pdf'),
    ])->assertSessionHasNoErrors();
    $this->actingAs($dirigente)->post(route('arriendos.confirmar', $reserva), ['pago_verificado' => 1])->assertSessionHasErrors('garantia_verificada');
    $this->post(route('arriendos.confirmar', $reserva), ['pago_verificado' => 1, 'garantia_verificada' => 1])->assertSessionHasNoErrors();
    expect(Ingreso::sole()->monto)->toBe(40000)->and(Ingreso::saldoCaja())->toBe(40000)
        ->and(Ingreso::sole()->registrado_por)->toBe($dirigente->id)->and(Garantia::sole()->monto)->toBe(40000)
        ->and(Garantia::sole()->registrada_en)->not->toBeNull();
    $this->post(route('arriendos.confirmar', $reserva), ['pago_verificado' => 1, 'garantia_verificada' => 1])->assertSessionHasErrors('arriendo');
    $this->assertDatabaseCount('ingresos', 1);
    $this->assertDatabaseCount('garantias', 1);
})->with(['presidente', 'secretario']);

test('responsable automático conserva registrador de ventanilla y usa aprobador en línea sin aceptar tesorero', function (bool $ventanilla) {
    TipoInsumo::where('nombre', 'Sillas')->update(['precio_unitario' => 2500]);
    $item = ItemInventario::create(['nombre' => 'Sillas', 'cantidad' => 5, 'tipo_insumo_id' => TipoInsumo::where('nombre', 'Sillas')->value('id')]);
    $datos = [
        'solicitante' => 'socio:'.$this->socioPendientes->id, 'telefono_contacto' => '912345678',
        'fecha_comprometida' => today()->addWeek()->toDateString(),
        'lineas' => [['precio_unitario' => 2500, 'item_inventario_id' => $item->id, 'cantidad' => 2]],
        'responsable_id' => $this->tesoreroPendientes->id,
    ];
    if ($ventanilla) $datos += ['monto' => 5000, 'garantia' => 10000];
    $this->actingAs($ventanilla ? $this->presidentePendientes : $this->vecinoPendientes)->post(route('insumos.store'), $datos)->assertSessionHasNoErrors();
    $solicitud = SolicitudInsumo::sole();
    $this->actingAs($this->secretarioPendientes)->post(route('insumos.aprobar', $solicitud), [
        'responsable_id' => $this->tesoreroPendientes->id, 'monto' => 5000, 'garantia' => 10000,
        'fecha_comprometida' => today()->addWeek()->toDateString(),
    ])->assertSessionHasNoErrors();
    $solicitud->refresh();
    expect($solicitud->responsable_id)->toBe($ventanilla ? $this->presidentePendientes->id : $this->secretarioPendientes->id)
        ->and($solicitud->responsable_cargo)->toBe($ventanilla ? 'presidente' : 'secretario');
    $this->actingAs($this->secretarioPendientes)->get(route('insumos.show', $solicitud))->assertOk()->assertDontSee('name="responsable_id"', false);
    $this->actingAs($this->tesoreroPendientes)->get(route('ingresos.index'))->assertOk()->assertDontSee('Ingresos por aprobar');
    $this->actingAs($ventanilla ? $this->secretarioPendientes : $this->vecinoPendientes)->post(route('insumos.pago', $solicitud), [
        'fecha_pago' => today()->toDateString(), 'medio_pago' => 'transferencia',
        'comprobante' => UploadedFile::fake()->create('pago.pdf', 10, 'application/pdf'),
    ])->assertSessionHasNoErrors();
    $this->actingAs($this->secretarioPendientes)->post(route('insumos.validar-pago', $solicitud), ['pago_verificado' => 1])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('ingresos', 1);
    $this->get(route('ingresos.index'))->assertForbidden();
    $this->actingAs($this->tesoreroPendientes)->get(route('ingresos.index'))->assertOk()->assertSee(route('finanzas.insumos.show', $solicitud));
    expect(Ingreso::saldoCaja())->toBe(5000);
    $this->assertDatabaseCount('garantias', 1);
    $this->get(route('ingresos.index'))->assertOk()->assertDontSee('Ingresos por aprobar');
    $ingreso = Ingreso::sole();
    $ingreso->anulado_en = now();
    $ingreso->save();
    $this->get(route('ingresos.index'))->assertOk()->assertDontSee('Ingresos por aprobar');
    $this->post(route('finanzas.insumos.reingresar', $solicitud))->assertSessionHasNoErrors();
    $this->assertDatabaseCount('garantias', 1);
    expect(Ingreso::saldoCaja())->toBe(5000);
})->with([true, false]);

test('solo presidente y tesorero acceden a pendientes financieros', function (string $rol) {
    $usuario = User::factory()->create(['role' => $rol]);
    $this->actingAs($usuario)->get(route('ingresos.index'))->assertForbidden();
    $this->get('/finanzas/pendientes')->assertNotFound();
    $this->get(route('finanzas.insumos.index'))->assertForbidden();
})->with(['secretario', 'vecino', 'admin']);

test('las entradas financieras anteriores redirigen a las vistas agrupadas sin ampliar permisos', function (string $rol) {
    $this->actingAs(User::factory()->create(['role' => $rol]));
    $this->get('/finanzas/pendientes')->assertNotFound();
    $this->get(route('finanzas.insumos.index'))->assertRedirect(route('finanzas.arriendos.index'));
    $this->get(route('ingresos.index'))->assertOk()->assertDontSee('Ingresos por aprobar');
    $this->get(route('finanzas.arriendos.index'))->assertOk()->assertSee('Registro garantías');
})->with(['presidente', 'tesorero']);

test('también las actividades comunitarias usan la tarifa fija sin campos editables', function () {
    $this->actingAs($this->presidentePendientes)->post(route('arriendos.store'), [
        'actividad_reserva' => 'comunitaria', 'socio_id' => $this->socioPendientes->id,
        'valor_arriendo' => 0, 'garantia_reserva' => 0,
        'fecha' => today()->addDays(5)->toDateString(), 'hora_inicio' => '10:00', 'hora_fin' => '11:00',
    ])->assertSessionHasNoErrors();
    expect(Reserva::sole()->valor_arriendo)->toBe(40000)->and(Reserva::sole()->valor_garantia)->toBe(40000);
    $this->get(route('reservas.index', ['crear' => 1]))->assertOk()->assertSee('$80.000')
        ->assertDontSee('name="valor_arriendo"', false)->assertDontSee('name="garantia_reserva"', false);
    $this->get(route('ingresos.index'))->assertOk()->assertDontSee('Ingresos por aprobar');
});
