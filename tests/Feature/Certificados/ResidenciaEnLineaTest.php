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

function socioActivo(): User
{
    $usuario = User::factory()->create(['role' => 'vecino']);

    Socio::create([
        'user_id' => $usuario->id,
        'nombre_completo' => 'Socio de prueba',
        'rut' => '12345678-5',
        'email' => $usuario->email,
        'direccion' => 'Calle 1',
        'telefono' => '912345678',
        'residente_desde' => '2020-01-01',
        'fecha_ingreso' => '2026-01-01',
        'estado' => 'activo',
    ]);

    return $usuario;
}

function solicitudResidencia(User $usuario): array
{
    return [
        'tipo' => 'residencia',
        'nombre_solicitante' => 'Socio de prueba',
        'rut_solicitante' => '12345678-5',
        'direccion' => 'Calle 1',
        'dirigido_a' => 'Banco',
        'numero_transaccion' => 'TRX-001',
        'comprobante' => UploadedFile::fake()->create('transferencia.pdf', 10, 'application/pdf'),
    ];
}

test('residencia exige número y archivo de transferencia antes de crear la solicitud', function () {
    $usuario = socioActivo();
    $datos = solicitudResidencia($usuario);
    unset($datos['numero_transaccion'], $datos['comprobante']);
    $this->actingAs($usuario)->post('/certificados', $datos)->assertSessionHasErrors(['numero_transaccion', 'comprobante']);
    $this->post('/certificados', $datos + ['numero_transaccion' => 'TRX-001'])->assertSessionHasErrors('comprobante');
    $this->assertDatabaseCount('certificados', 0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
    $this->post('/certificados', solicitudResidencia($usuario))->assertSessionHasNoErrors();
    $certificado = Certificado::sole();
    expect($certificado->numero_transaccion)->toBe('TRX-001')->and((int) $certificado->aporte)->toBe(1000);
    Storage::disk('local')->assertExists($certificado->comprobante_path);
});

test('emitir sin confirmar el pago no es posible', function () {
    $usuario = socioActivo();
    $this->actingAs($usuario)->post('/certificados', solicitudResidencia($usuario));

    $presidente = User::factory()->create(['role' => 'presidente']);
    $certificado = Certificado::latest('id')->first();

    $this->actingAs($presidente)
        ->post("/admin/certificados/{$certificado->id}/emitir", [
            'nombre_solicitante' => 'Socio de prueba',
            'rut_solicitante' => '12345678-5',
            'direccion' => 'Calle 1',
            'dirigido_a' => 'Banco',
            'documentos_verificados' => '1',
        ])->assertSessionHasErrors('pago_verificado');
});

test('emitir registra automáticamente un único ingreso incluso si emite el secretario', function () {
    $usuario = socioActivo();
    $this->actingAs($usuario)->post('/certificados', solicitudResidencia($usuario));

    $secretario = User::factory()->create(['role' => 'secretario']);
    $certificado = Certificado::latest('id')->first();

    $this->actingAs($secretario)->post("/admin/certificados/{$certificado->id}/emitir", [
        'nombre_solicitante' => 'Socio de prueba',
        'rut_solicitante' => '12345678-5',
        'direccion' => 'Calle 1',
        'dirigido_a' => 'Banco',
        'documentos_verificados' => '1',
        'pago_verificado' => '1',
    ]);

    $this->assertDatabaseCount('ingresos', 1);
    expect(Ingreso::sole()->registrado_por)->toBe($secretario->id);
    expect($certificado->fresh()->estado)->toBe('emitido');
    $tesorero = User::factory()->create(['role' => 'tesorero']);
    $this->actingAs($tesorero)->get(route('ingresos.index'))->assertOk()->assertDontSee('Ingresos por aprobar');
    $this->assertDatabaseCount('ingresos', 1);
    $ingreso = Ingreso::where('certificado_id', $certificado->id)->first();
    expect($ingreso)->not->toBeNull()
        ->and($ingreso->monto)->toBe(1000)
        ->and($ingreso->concepto)->toBe('certificados');
});

test('descargar dentro del plazo registra la descarga', function () {
    $usuario = socioActivo();
    $this->actingAs($usuario)->post('/certificados', solicitudResidencia($usuario));

    $certificado = Certificado::latest('id')->first();
    $certificado->forceFill([
        'estado' => 'emitido',
        'folio' => '2026-0001',
        'anio' => 2026,
        'correlativo' => 1,
        'fecha_emision' => now()->toDateString(),
        'fecha_vencimiento' => now()->addDays(90)->toDateString(),
        'descarga_disponible_hasta' => now()->addDays(5),
    ])->save();

    $this->actingAs($usuario)->get("/certificados/{$certificado->id}/pdf")->assertOk();

    expect(DescargaCertificado::where('certificado_id', $certificado->id)->count())->toBe(1);
});

test('descargar fuera del plazo devuelve 410', function () {
    $usuario = socioActivo();
    $this->actingAs($usuario)->post('/certificados', solicitudResidencia($usuario));

    $certificado = Certificado::latest('id')->first();
    $certificado->forceFill([
        'estado' => 'emitido',
        'folio' => '2026-0002',
        'anio' => 2026,
        'correlativo' => 2,
        'fecha_emision' => now()->subDays(10)->toDateString(),
        'fecha_vencimiento' => now()->addDays(80)->toDateString(),
        'descarga_disponible_hasta' => now()->subDays(5),
    ])->save();

    $this->actingAs($usuario)->get("/certificados/{$certificado->id}/pdf")->assertStatus(410);
});


test('no se genera PDF de solicitudes pendientes o rechazadas', function (string $estado) {
    $certificado = Certificado::create([
        'tipo' => 'residencia', 'nombre_solicitante' => 'Titular de prueba', 'rut_solicitante' => '12345678-5',
        'direccion' => 'Calle 1', 'dirigido_a' => 'Municipalidad', 'aporte' => 1000,
    ]);
    $certificado->forceFill(['estado' => $estado])->save();
    $this->actingAs(User::factory()->create(['role' => 'secretario']))
        ->get(route('admin.certificados.pdf', $certificado))->assertNotFound();
    $this->get(route('admin.certificados.show', $certificado))->assertOk()
        ->assertDontSee(route('admin.certificados.pdf', $certificado))->assertDontSee('Ver borrador');
})->with(['solicitado', 'rechazado']);

test('la gestión de certificados separa pendientes emitidos e historial', function () {
    foreach (['solicitado', 'emitido', 'rechazado', 'anulado'] as $indice => $estado) {
        $certificado = Certificado::create([
            'tipo' => 'residencia', 'nombre_solicitante' => 'Titular '.$estado, 'rut_solicitante' => '12345678-5',
            'direccion' => 'Calle 1', 'dirigido_a' => 'Municipalidad', 'aporte' => 1000,
        ]);
        $certificado->forceFill([
            'estado' => $estado,
            'folio' => in_array($estado, ['emitido', 'anulado']) ? now()->year.'-'.str_pad($indice + 1, 4, '0', STR_PAD_LEFT) : null,
            'fecha_emision' => in_array($estado, ['emitido', 'anulado']) ? today() : null,
            'fecha_vencimiento' => in_array($estado, ['emitido', 'anulado']) ? today()->addDays(90) : null,
        ])->save();
    }
    $this->actingAs(User::factory()->create(['role' => 'presidente']));
    $this->get(route('admin.certificados.index'))->assertOk()
        ->assertViewHas('certificados', fn ($lista) => $lista->pluck('estado')->all() === ['solicitado']);
    $this->get(route('admin.certificados.index', ['seccion' => 'emitidos']))->assertOk()
        ->assertViewHas('certificados', fn ($lista) => $lista->pluck('estado')->all() === ['emitido']);
    $this->get(route('admin.certificados.index', ['seccion' => 'historial']))->assertOk()
        ->assertViewHas('certificados', fn ($lista) => $lista->count() === 2 && $lista->every(fn ($c) => in_array($c->estado, ['rechazado', 'anulado'], true)));
});
