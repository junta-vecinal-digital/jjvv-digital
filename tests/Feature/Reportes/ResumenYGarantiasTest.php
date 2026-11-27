<?php

use App\Models\Auditoria;
use App\Models\Devolucion;
use App\Models\Egreso;
use App\Models\Garantia;
use App\Models\Grupo;
use App\Models\Ingreso;
use App\Models\Reserva;
use App\Models\SolicitudInsumo;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(Carbon::parse('2026-11-02 10:00:00'));
    $this->autorResumen = User::factory()->create(['role' => 'presidente']);
    $this->actingAs($this->autorResumen);
    $this->periodoResumen = ['desde' => '2026-10-01', 'hasta' => '2026-10-31'];
});

afterEach(function () { $this->travelBack(); });

function ingresoParaResumen(array $cambios = []): Ingreso
{
    return Ingreso::create(array_replace([
        'concepto' => 'cuota_socios', 'tipo_cuota' => 'ordinaria', 'monto' => 10000,
        'fecha_pago' => '2026-09-20', 'medio_pago' => 'efectivo', 'talonario' => 'T-RESUMEN', 'registrado_por' => auth()->id(),
    ], $cambios));
}

function egresoParaResumen(string $fecha, int $monto): Egreso
{
    return Egreso::create([
        'concepto' => 'mantencion', 'monto' => $monto, 'fecha_pago' => $fecha, 'numero_transaccion' => 'TRX-RESUMEN',
        'comprobante_path' => 'historico.pdf', 'pagado_por' => 'Directiva', 'registrado_por' => auth()->id(),
    ]);
}

test('saldo inicial y final incluyen historia y separan el resultado del período', function () {
    $cuota = ingresoParaResumen();
    egresoParaResumen('2026-09-25', 1000);
    ingresoParaResumen(['concepto' => 'arriendo', 'tipo_cuota' => null, 'monto' => 40000, 'fecha_pago' => '2026-10-10']);
    egresoParaResumen('2026-10-11', 3000);
    Devolucion::create(['ingreso_id' => $cuota->id, 'fecha_devolucion' => '2026-10-05', 'monto' => 2000, 'motivo' => 'Devolución parcial', 'registrado_por' => $this->autorResumen->id]);
    ingresoParaResumen(['monto' => 80000, 'fecha_pago' => '2026-11-01']);
    $anulado = ingresoParaResumen(['monto' => 99999, 'fecha_pago' => '2026-10-15']);
    $anulado->anular('Duplicado', $this->autorResumen);
    $antes = Auditoria::count();
    $this->get(route('reportes.financieros', $this->periodoResumen))->assertOk()
        ->assertViewHas('saldos', ['inicial' => 9000, 'final' => 44000])
        ->assertViewHas('totales', ['ingresos' => 40000, 'egresos' => 3000, 'devoluciones' => 2000, 'neto' => 35000])
        ->assertViewHas('desglose', fn ($filas) => $filas->count() === 1 && $filas->first()['monto'] === 40000);
    expect(Auditoria::count())->toBe($antes);
});

test('saldo por agrupación solo usa vínculos guardados y conserva filtros entre pestañas', function () {
    $grupo = Grupo::create(['nombre' => 'Grupo del resumen']);
    $reserva = Reserva::create(['tipo' => 'arriendo', 'estado' => 'confirmada', 'inicio' => '2026-10-10 10:00:00', 'fin' => '2026-10-10 12:00:00', 'motivo' => 'Reunión', 'grupo_id' => $grupo->id]);
    ingresoParaResumen(['reserva_id' => $reserva->id]);
    ingresoParaResumen(['reserva_id' => $reserva->id, 'monto' => 40000, 'fecha_pago' => '2026-10-10']);
    ingresoParaResumen(['observaciones' => $grupo->nombre, 'monto' => 99999]);
    egresoParaResumen('2026-10-12', 1000);
    $filtros = $this->periodoResumen + ['grupo_id' => $grupo->id];
    $this->get(route('reportes.financieros', $filtros))->assertOk()
        ->assertViewHas('saldos', ['inicial' => 10000, 'final' => 50000])
        ->assertSee('no de toda la junta')
        ->assertSee(route('reportes.garantias', $filtros))->assertSee(route('reportes.recursos', $filtros))
        ->assertSee(route('reportes.financieros.pdf', $filtros));
});

test('garantías separa recepción resolución y custodia según fecha de cierre', function () {
    Garantia::create(['validado_por' => $this->autorResumen->id,
        'monto' => 60000, 'estado' => 'retenida', 'recibida_en' => '2026-09-20 10:00:00', 'fecha_pago' => '2026-09-20',
        'fecha_resolucion' => '2026-10-10', 'monto_devuelto' => 55000, 'monto_retenido' => 5000,
    ]);
    Garantia::create(['validado_por' => $this->autorResumen->id,
        'monto' => 40000, 'estado' => 'devuelta', 'recibida_en' => '2026-11-01 10:00:00', 'fecha_pago' => '2026-10-25',
        'fecha_resolucion' => '2026-11-02', 'monto_devuelto' => 40000, 'monto_retenido' => 0,
    ]);
    $antes = Auditoria::count();
    $this->get(route('reportes.garantias', $this->periodoResumen))->assertOk()
        ->assertViewHas('totalesGarantias', ['recibidas' => 40000, 'devueltas' => 55000, 'retenidas' => 5000, 'custodia' => 40000])
        ->assertViewHas('garantias', fn ($filas) => $filas->count() === 2);
    $this->assertDatabaseCount('ingresos', 0);
    expect(Auditoria::count())->toBe($antes);
});

test('resoluciones históricas sin fecha no se inventan como dinero en custodia', function () {
    Garantia::create(['validado_por' => $this->autorResumen->id,'monto' => 40000, 'estado' => 'devuelta', 'recibida_en' => '2026-09-01 10:00:00', 'monto_devuelto' => 40000]);
    $this->get(route('reportes.garantias', $this->periodoResumen))->assertOk()
        ->assertViewHas('sinFechaResolucion', 1)
        ->assertViewHas('totalesGarantias', ['recibidas' => 0, 'devueltas' => 0, 'retenidas' => 0, 'custodia' => 0])
        ->assertSee('sin fecha');
});

test('uso de recursos cuenta horas confirmadas e incluye insumos por fecha de solicitud', function () {
    foreach (['confirmada', 'cancelada'] as $indice => $estado) Reserva::create([
        'tipo' => 'actividad', 'estado' => $estado, 'inicio' => '2026-10-'.(10 + $indice).' 10:00:00',
        'fin' => '2026-10-'.(10 + $indice).' 12:00:00', 'motivo' => 'Actividad histórica',
    ]);
    SolicitudInsumo::create([
        'estado' => 'entregado', 'solicitante_nombre' => 'Solicitante del período', 'telefono_contacto' => '912345678',
        'canal' => 'ventanilla', 'monto' => 0, 'garantia' => 0, 'fecha_comprometida' => '2026-10-30',
        'fecha_entrega' => '2026-10-10', 'created_at' => '2026-10-05 10:00:00',
    ]);
    $this->get(route('reportes.recursos', $this->periodoResumen))->assertOk()
        ->assertViewHas('uso', fn ($uso) => $uso['reservas'] === 2 && $uso['horas'] == 2 && $uso['prestamos'] === 1 && $uso['atrasados'] === 1)
        ->assertSee('10/10/2026 10:00')->assertSee('11/10/2026 10:00')->assertSee('Solicitante del período');
    $this->assertDatabaseCount('ingresos', 0);
});

test('las nuevas pestañas y sus PDF respetan los cargos autorizados', function (string $rol, bool $permitido) {
    $this->actingAs(User::factory()->create(['role' => $rol]));
    foreach (['garantias', 'garantias.pdf', 'recursos', 'recursos.pdf'] as $reporte) {
        $respuesta = $this->get(route('reportes.'.$reporte, $this->periodoResumen));
        if ($permitido) $respuesta->assertOk();
        else $respuesta->assertForbidden();
    }
})->with([['presidente', true], ['tesorero', true], ['secretario', false], ['admin', false], ['vecino', false]]);
