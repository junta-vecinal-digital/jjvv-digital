<?php

use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
    $this->presidenteInterfaz = User::factory()->create(['role' => 'presidente']);
});

test('la gestión se separa del calendario y guarda en Reservas con las mismas validaciones', function (string $rol) {
    $this->actingAs(User::factory()->create(['role' => $rol]));
    $this->get(route('calendario.index'))->assertOk()
        ->assertDontSee('action="'.route('reservas.store').'"', false)->assertDontSee('Cancelar reserva');
    $this->get(route('reservas.index'))->assertOk()->assertSee(route('reservas.index', ['crear' => 1]));
    $this->get(route('reservas.index', ['crear' => 1]))->assertOk()->assertSee('action="'.route('arriendos.store').'"', false)
        ->assertSee(route('inventario.index'));
    $fecha = now()->addDay();
    $this->post(route('reservas.store'), [
        'fecha' => $fecha->toDateString(), 'hora_inicio' => '10:00', 'hora_fin' => '11:00', 'tipo' => 'actividad',
        'modalidad_solicitante' => 'manual', 'responsable_nombre' => 'Vecino de reserva', 'responsable_rut' => '11111111-1',
        'responsable_direccion' => 'Calle 123', 'responsable_telefono' => '912345678',
    ])->assertSessionHasNoErrors()->assertRedirect(route('reservas.index'));
    $this->assertDatabaseCount('reservas', 1);
    $this->post(route('reservas.store'), [
        'fecha' => $fecha->toDateString(), 'hora_inicio' => '10:00', 'hora_fin' => '11:00', 'tipo' => 'actividad',
    ])->assertSessionHasErrors('arriendo');
    $this->assertDatabaseCount('reservas', 1);
})->with(['presidente', 'secretario']);

test('los demás roles no obtienen gestión de reservas por los nuevos enlaces', function (string $rol) {
    $this->actingAs(User::factory()->create(['role' => $rol]))->get(route('reservas.index'))->assertForbidden();
})->with(['admin', 'tesorero', 'vecino']);

test('la etiqueta de representante conserva su carácter informativo sin conceder permisos', function (bool $vinculoUsuario) {
    $usuario = User::factory()->create(['role' => 'vecino']);
    $socio = Socio::create([
        'user_id' => $usuario->id, 'nombre_completo' => 'Representante inactivo', 'rut' => '12345678-5',
        'direccion' => 'Pasaje 123', 'telefono' => '912345678', 'residente_desde' => '2020-01-01', 'estado' => 'inactivo',
    ]);
    $grupo = Grupo::create([
        'nombre' => 'Grupo de prueba', 'representante_id' => $vinculoUsuario ? null : $socio->id,
        'representante_usuario_id' => $vinculoUsuario ? $usuario->id : null, 'representante_nombre' => $socio->nombre_completo,
    ]);
    $this->actingAs($this->presidenteInterfaz)->get(route('socios.show', $socio))->assertOk()->assertSee('Representante de agrupación');
    $this->actingAs($usuario)->get(route('socios.create'))->assertOk()->assertSee('Representante de agrupación');
    $this->get(route('reservas.index'))->assertForbidden();
    $this->get(route('calendario.index'))->assertForbidden();
    expect($socio->fresh()->estado)->toBe('inactivo')->and($usuario->fresh()->role)->toBe('vecino');
    $grupo->update(['representante_id' => null, 'representante_usuario_id' => null, 'representante_nombre' => null]);
    expect($socio->esRepresentante())->toBeFalse();
})->with([false, true]);

test('la edición de proyectos conserva el nombre histórico sin adivinar una cuenta', function () {
    $proyecto = Proyecto::create([
        'titulo' => 'Proyecto anterior', 'organismo' => 'Municipalidad', 'fecha_postulacion' => '2026-01-01',
        'estado' => 'postulado', 'postulado_por' => 'Persona histórica sin cuenta', 'registrado_por' => $this->presidenteInterfaz->id,
    ]);
    $this->actingAs($this->presidenteInterfaz)->get(route('proyectos.edit', $proyecto))->assertOk()
        ->assertSee('Conservar: Persona histórica sin cuenta');
    $this->put(route('proyectos.update', $proyecto), [
        'titulo' => 'Título editado', 'organismo' => 'Municipalidad', 'fecha_postulacion' => '2026-01-01',
        'estado' => 'adjudicado', 'postulador_id' => '__conservar', 'postulado_por' => 'Nombre manipulado',
    ])->assertSessionHasNoErrors();
    expect($proyecto->fresh()->postulado_por)->toBe('Persona histórica sin cuenta')
        ->and($proyecto->fresh()->postulador_id)->toBeNull()->and($proyecto->fresh()->titulo)->toBe('Título editado');
});

test('proyectos acepta solo dirigentes y guarda su nombre desde el servidor', function () {
    $secretario = User::factory()->create(['role' => 'secretario', 'name' => 'Secretario real']);
    $datos = ['titulo' => 'Proyecto nuevo', 'organismo' => 'Municipalidad', 'fecha_postulacion' => '2026-01-01',
        'estado' => 'postulado', 'postulador_id' => $secretario->id, 'postulado_por' => 'Nombre manipulado'];
    $this->actingAs($this->presidenteInterfaz)->post(route('proyectos.store'), $datos)->assertSessionHasNoErrors();
    expect(Proyecto::sole()->postulado_por)->toBe('Secretario real')->and(Proyecto::sole()->postulador_id)->toBe($secretario->id);
    $vecino = User::factory()->create(['role' => 'vecino']);
    $datos['postulador_id'] = $vecino->id;
    $this->post(route('proyectos.store'), $datos)->assertSessionHasErrors('postulador_id');
    $datos['postulador_id'] = '__conservar';
    $this->post(route('proyectos.store'), $datos)->assertSessionHasErrors('postulador_id');
    $this->assertDatabaseCount('proyectos', 1);
});

test('el detalle de arriendo vuelve a la gestión cuando se abrió desde Reservas', function () {
    $reserva = Reserva::create([
        'tipo' => 'arriendo', 'estado' => 'confirmada', 'inicio' => now()->addDay()->setTime(10, 0),
        'fin' => now()->addDay()->setTime(11, 0), 'motivo' => 'Arriendo', 'valor_arriendo' => 40000, 'valor_garantia' => 40000,
    ]);
    $this->actingAs($this->presidenteInterfaz)->get(route('arriendos.show', [$reserva, 'desde' => 'reservas']))
        ->assertOk()->assertViewHas('volverReservas', true)->assertSee('Volver a reservas');
    $this->get(route('arriendos.show', $reserva))->assertOk()->assertViewHas('volverReservas', false);
});

test('socios separa activos pendientes y archivo sin perder la búsqueda', function (string $rol) {
    foreach (['activo', 'pendiente', 'por_firmar', 'rechazado', 'inactivo'] as $indice => $estado) {
        Socio::create([
            'nombre_completo' => 'Ficha '.$estado, 'rut' => ['12345678-5', '11111111-1', '22222222-2', '33333333-3', '44444444-4'][$indice], 'direccion' => 'Pasaje 123',
            'telefono' => '912345678', 'residente_desde' => '2020-01-01', 'estado' => $estado,
        ]);
    }
    $this->actingAs(User::factory()->create(['role' => $rol]));
    $this->get(route('socios.index'))->assertOk()
        ->assertViewHas('socios', fn ($lista) => $lista->total() === 2 && $lista->every(fn ($socio) => in_array($socio->estado, ['pendiente', 'por_firmar'], true)));
    $this->get(route('socios.index', ['estado' => 'activo']))->assertOk()
        ->assertViewHas('socios', fn ($lista) => $lista->pluck('estado')->all() === ['activo']);
    $this->get(route('socios.index', ['estado' => 'pendientes']))->assertOk()
        ->assertViewHas('socios', fn ($lista) => $lista->total() === 2 && $lista->every(fn ($socio) => in_array($socio->estado, ['pendiente', 'por_firmar'], true)));
    $this->get(route('socios.index', ['estado' => 'pendientes', 'buscar' => 'Ficha por_firmar']))->assertOk()
        ->assertViewHas('socios', fn ($lista) => $lista->pluck('estado')->all() === ['por_firmar']);
    foreach (['rechazado', 'inactivo'] as $estado) {
        $this->get(route('socios.index', ['seccion' => 'archivo', 'estado' => $estado]))->assertOk()
            ->assertViewHas('socios', fn ($lista) => $lista->pluck('estado')->all() === [$estado]);
    }
})->with(['presidente', 'secretario']);

test('la edición en fila recupera los valores solo del proyecto con errores', function () {
    $datos = ['organismo' => 'Municipalidad', 'fecha_postulacion' => '2026-01-01',
        'estado' => 'postulado', 'postulado_por' => 'Nombre histórico', 'registrado_por' => $this->presidenteInterfaz->id];
    $proyecto = Proyecto::create(['titulo' => 'Proyecto que se edita'] + $datos);
    $otro = Proyecto::create(['titulo' => 'Proyecto que se conserva'] + $datos);
    $operacion = 'proyecto_'.$proyecto->id;
    $this->actingAs($this->presidenteInterfaz)->from(route('proyectos.index'))
        ->put(route('proyectos.update', $proyecto), [
            'operacion' => $operacion, 'titulo' => '', 'organismo' => 'Organismo corregido en la fila',
            'fecha_postulacion' => '2026-01-01', 'estado' => 'adjudicado', 'postulador_id' => '__conservar',
        ])->assertRedirect(route('proyectos.index'))->assertSessionHasErrors('titulo')
        ->assertSessionHas('_old_input.operacion', $operacion);
    $respuesta = $this->get(route('proyectos.index'))->assertOk()
        ->assertSee('Organismo corregido en la fila')->assertSee($otro->titulo);
    expect(substr_count($respuesta->getContent(), 'value="Organismo corregido en la fila"'))->toBe(1);
    expect($proyecto->fresh()->titulo)->toBe('Proyecto que se edita')
        ->and($proyecto->fresh()->estado)->toBe('postulado')
        ->and($otro->fresh()->organismo)->toBe('Municipalidad');
});


test('el menú agrupa los módulos y deja la cuenta y la portada en sus accesos acordados', function () {
    $respuesta = $this->actingAs($this->presidenteInterfaz)->get(route('dashboard'))->assertOk();
    preg_match('/<aside\b[^>]*id="sidebar"[\s\S]*?<\/aside>/', $respuesta->getContent(), $menu);
    expect($menu)->toHaveCount(1);
    $html = $menu[0];
    $posiciones = array_map(fn ($texto) => strpos($html, $texto), [
        'Atención a vecinos', 'Socios y agrupaciones', 'Certificados', 'Reservas', 'Calendario',
        'Gestión directiva', 'Inventario', 'Ingresos y egresos', 'Reportes',
        'Informaciones', 'Horarios de atención', 'Noticias', 'Actas',
    ]);
    expect($posiciones)->not->toContain(false);
    $ordenadas = $posiciones;
    sort($ordenadas);
    expect($posiciones)->toBe($ordenadas);
    foreach (['socios.archivo', 'certificados.index', 'profile.edit', 'grupos.index', 'proyectos.index', 'auditoria.index', 'finanzas.arriendos.index'] as $ruta) {
        expect($html)->not->toContain('href="'.route($ruta).'"');
    }
    expect($html)->toContain('href="'.url('/').'"')->toContain('JJVV Digital')
        ->not->toContain('Mi cuenta')->not->toContain('Mis certificados')->not->toContain('Portada pública');
    $respuesta->assertSee('Mi perfil')->assertSee('Cerrar sesión')->assertSee(route('profile.edit'))->assertSee(route('logout'));
});

test('perfil permite llegar a la ficha y desde ella a los certificados personales', function () {
    $usuario = User::factory()->create(['role' => 'vecino']);
    Socio::create([
        'user_id' => $usuario->id, 'nombre_completo' => 'Socio de navegación', 'rut' => '12345678-5',
        'direccion' => 'Pasaje 123', 'telefono' => '912345678', 'residente_desde' => '2020-01-01', 'estado' => 'activo',
    ]);
    $this->actingAs($usuario)->get(route('profile.edit'))->assertOk()->assertSee('Mi ficha de socio')->assertSee(route('socios.create'));
    $this->get(route('socios.create'))->assertOk()->assertSee(route('certificados.index'));
    $this->get(route('certificados.index'))->assertOk()->assertSee('Solicitudes y documentos')->assertSee('Obtener certificado');
    $this->get(route('certificados.index', ['crear' => 1]))->assertOk()
        ->assertDontSee('name="aporte"', false)->assertSee('Comprobante de transacción');
    $this->actingAs($this->presidenteInterfaz)->get(route('admin.certificados.create'))->assertOk()
        ->assertSee('$1.000')->assertDontSee('name="aporte"', false)->assertSee('Comprobante de transferencia');
});

test('inventario finanzas y atención reúnen sus apartados mediante pestañas', function () {
    $this->actingAs($this->presidenteInterfaz);
    foreach (['inventario.index', 'inventario.prestamos.index'] as $ruta) {
        $this->get(route($ruta))->assertOk()->assertSee('Existencias')->assertSee('Historial de préstamos')
            ->assertSee(route('inventario.index'))->assertSee(route('inventario.prestamos.index'));
    }
    foreach (['ingresos.index', 'egresos.index', 'finanzas.arriendos.index'] as $ruta) {
        $this->get(route($ruta))->assertOk()->assertSee(route('ingresos.index'))->assertSee(route('egresos.index'))
            ->assertSee(route('finanzas.arriendos.index'))->assertSee('Garantías');
    }
    $this->get(route('atencion.index'))->assertOk()->assertSee('Horarios de atención')->assertDontSee('Agenda de firmas');
    $this->get(route('grupos.index'))->assertOk()->assertSee('Socios y agrupaciones')->assertSee(route('socios.index'));
    $this->get(route('proyectos.index'))->assertOk()->assertSee('Noticias')->assertSee(route('noticias.gestion'));
    $this->get(route('reservas.index'))->assertOk()->assertSee(route('calendario.index'))->assertSee('Consultar calendario');
});

test('el detalle de agrupación se renderiza y no muestra la instrucción de inclusión', function () {
    $grupo = Grupo::create([
        'nombre' => 'Agrupación de navegación', 'representante_nombre' => 'Representante visible', 'representante_rut' => '12345678-5',
        'contacto_correo' => 'contacto-agrupacion@example.com',
    ]);
    $this->actingAs($this->presidenteInterfaz)->get(route('grupos.index'))->assertOk()
        ->assertSee($grupo->nombre)->assertSee('Representante vigente')->assertSee('contacto-agrupacion@example.com')
        ->assertDontSee("@include('grupos._detalle')", false)->assertDontSee('Horarios fijos semanales');
});
