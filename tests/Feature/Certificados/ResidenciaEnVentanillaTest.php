<?php

use App\Models\Certificado;
use App\Models\DescargaCertificado;
use App\Models\Ingreso;
use App\Models\Socio;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
});

function datosVentanillaResidencia(array $cambios = []): array
{
    return array_merge([
        'tipo' => 'residencia',
        'aporte' => 1000,
        'nombre_solicitante' => 'Vecina de prueba',
        'rut_solicitante' => '12345678-5',
        'direccion' => 'Calle 1',
        'dirigido_a' => 'Banco',
        'documentos_verificados' => '1',
        'residencia_6_meses' => '1',
        'pago_verificado' => '1',
        'medio_pago' => 'efectivo',
        'talonario' => 'T-9',
        'numero_transaccion' => 'TRX-VENTANILLA-9',
    ], $cambios);
}

test('la emisión en ventanilla exige medio de pago', function () {
    $presidente = User::factory()->create(['role' => 'presidente']);

    $datos = datosVentanillaResidencia();
    unset($datos['medio_pago']);

    $this->actingAs($presidente)
        ->post('/admin/certificados', $datos)
        ->assertSessionHasErrors('medio_pago');
});

test('la emisión en ventanilla crea el ingreso automáticamente conservando el talonario', function (string $rol) {
    $presidente = User::factory()->create(['role' => $rol]);

    $this->actingAs($presidente)->post('/admin/certificados', datosVentanillaResidencia())->assertSessionHasNoErrors();

    $certificado = Certificado::sole();
    $this->assertDatabaseCount('ingresos', 1);
    expect(Ingreso::sole()->registrado_por)->toBe($presidente->id);
    $this->actingAs(User::factory()->create(['role' => 'tesorero']));
    $this->get(route('ingresos.index'))->assertOk()->assertDontSee('Ingresos por aprobar');
    $this->assertDatabaseCount('ingresos', 1);
    $ingreso = Ingreso::where('medio_pago', 'efectivo')->where('talonario', 'T-9')->first();
    expect($ingreso)->not->toBeNull()
        ->and($ingreso->monto)->toBe(1000)
        ->and($ingreso->concepto)->toBe('certificados');
})->with(['presidente', 'secretario']);

test('el retiro asigna la fecha actual ignora la fecha enviada y conserva vigencia', function () {
    $presidente = User::factory()->create(['role' => 'presidente']);
    $this->actingAs($presidente)->post('/admin/certificados', datosVentanillaResidencia())->assertSessionHasNoErrors();
    $certificado = Certificado::sole();
    $certificado->forceFill(['descarga_disponible_hasta' => now()->subDay()])->save();
    $vigenciaAntes = $certificado->fecha_vencimiento->toDateString();
    $this->post(route('admin.certificados.retirar', $certificado), ['fecha_retiro' => '2000-01-01'])->assertSessionHasNoErrors();
    expect($certificado->fresh()->fecha_retiro->toDateString())->toBe(today()->toDateString())
        ->and($certificado->fecha_vencimiento->toDateString())->toBe($vigenciaAntes);
    $this->post(route('admin.certificados.retirar', $certificado))->assertStatus(422);
    $this->assertDatabaseHas('auditorias', ['auditable_type' => Certificado::class, 'auditable_id' => $certificado->id,
        'user_id' => $presidente->id, 'evento' => 'modificado']);
});

test('no permite retirar antes del cierre de descarga ni certificados no emitidos', function (string $estado) {
    $presidente = User::factory()->create(['role' => 'presidente']);
    $this->actingAs($presidente)->post('/admin/certificados', datosVentanillaResidencia())->assertSessionHasNoErrors();
    $certificado = Certificado::sole();
    $certificado->forceFill(['estado' => $estado, 'descarga_disponible_hasta' => $estado === 'emitido' ? now()->addDay() : now()->subDay()])->save();
    $this->post(route('admin.certificados.retirar', $certificado))->assertStatus(422);
    expect($certificado->fresh()->fecha_retiro)->toBeNull();
})->with(['solicitado', 'rechazado', 'anulado', 'emitido']);

test('un certificado descargado muestra solo el contador y no permite retiro', function () {
    $presidente = User::factory()->create(['role' => 'presidente']);
    $this->actingAs($presidente)->post('/admin/certificados', datosVentanillaResidencia())->assertSessionHasNoErrors();

    $certificado = Certificado::latest('id')->first();
    $vecino = User::factory()->create(['role' => 'vecino']);

    DescargaCertificado::create([
        'certificado_id' => $certificado->id,
        'user_id' => $vecino->id,
        'ip' => '127.0.0.1',
        'descargado_en' => now(),
    ]);

    $certificado->forceFill(['descarga_disponible_hasta' => now()->subDay()])->save();
    $this->actingAs($presidente)
        ->post("/admin/certificados/{$certificado->id}/retirar", [])
        ->assertStatus(422);
    $this->get(route('admin.certificados.show', $certificado))->assertOk()
        ->assertSee('Descargas: 1')->assertDontSee($vecino->name)->assertDontSee('127.0.0.1')
        ->assertDontSee('Registrar retiro')->assertDontSee('Retiro en la sede');
});

test('un socio inactivo no puede solicitar certificados', function () {
    $usuario = User::factory()->create(['role' => 'vecino']);
    Socio::create([
        'user_id' => $usuario->id,
        'nombre_completo' => 'Socio inactivo',
        'rut' => '12345678-5',
        'email' => $usuario->email,
        'direccion' => 'Calle 1',
        'telefono' => '912345678',
        'residente_desde' => '2020-01-01',
        'fecha_ingreso' => '2026-01-01',
        'estado' => 'inactivo',
    ]);

    $this->actingAs($usuario)
        ->post('/certificados', [
            'tipo' => 'residencia',
            'nombre_solicitante' => 'Socio inactivo',
            'rut_solicitante' => '12345678-5',
            'direccion' => 'Calle 1',
            'dirigido_a' => 'Banco',
            'numero_transaccion' => 'TRX-1',
        ])
        ->assertForbidden();
});
test('transferencia exige transacción y efectivo exige talonario sin exigir transacción', function (string $medio) {
    $secretario = User::factory()->create(['role' => 'secretario']);
    $datos = datosVentanillaResidencia(['medio_pago' => $medio]);
    unset($datos['numero_transaccion'], $datos['talonario']);
    $campo = $medio === 'efectivo' ? 'talonario' : 'numero_transaccion';
    $this->actingAs($secretario)->post(route('admin.certificados.store'), $datos)->assertSessionHasErrors($campo);
    $this->assertDatabaseCount('certificados', 0);
    $this->post(route('admin.certificados.store'), $datos + [$campo => 'REF-123'])->assertSessionHasNoErrors();
    expect(Certificado::sole()->{$campo})->toBe('REF-123')->and(Certificado::sole()->comprobante_path)->toBeNull();
})->with(['efectivo', 'transferencia']);

test('ventanilla guarda comprobante opcional con monto fijo y redirige a emitidos', function () {
    $this->actingAs(User::factory()->create(['role' => 'secretario']))->post(route('admin.certificados.store'), datosVentanillaResidencia([
        'aporte' => 0, 'medio_pago' => 'transferencia',
        'comprobante' => UploadedFile::fake()->create('transferencia.pdf', 10, 'application/pdf'),
    ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.certificados.index', ['seccion' => 'emitidos']));
    $certificado = Certificado::sole();
    expect((int) $certificado->aporte)->toBe(1000);
    Storage::disk('local')->assertExists($certificado->comprobante_path);
});
