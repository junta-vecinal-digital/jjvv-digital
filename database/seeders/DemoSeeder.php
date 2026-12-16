<?php

namespace Database\Seeders;

use App\Models\{Acta, Certificado, DescargaCertificado, Devolucion, Egreso, Garantia, Grupo, HorarioAtencion, Ingreso, ItemInventario, Noticia, Parametro, Prestamo, Proyecto, Reserva, Socio, SolicitudInsumo, SolicitudInsumoLinea, TipoInsumo, User};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{Auth, DB, Storage};
use RuntimeException;

/** Datos ficticios para la presentación académica; exclusivamente locales. */
class DemoSeeder extends Seeder
{
    private const ADJUNTO = 'demo/respaldo-academico.pdf';
    private const INSUMOS = [
        'Sillas' => ['cantidad' => 100, 'precio' => 250],
        'Mesas' => ['cantidad' => 30, 'precio' => 750],
        'Toldos' => ['cantidad' => 4, 'precio' => 5000],
        'Vajilla' => ['cantidad' => 60, 'precio' => 100],
        'Equipos de amplificación' => ['cantidad' => 2, 'precio' => 10000],
        'Herramientas de jardinería' => ['cantidad' => 10, 'precio' => 500],
        'Herramientas eléctricas' => ['cantidad' => 3, 'precio' => 3000],
        'Sillas de ruedas' => ['cantidad' => 3, 'precio' => 0],
        'Muletas' => ['cantidad' => 6, 'precio' => 0],
        'Bastones' => ['cantidad' => 8, 'precio' => 0],
    ];
    private array $usuarios = [];
    private array $socios = [];
    private array $grupos = [];
    private int $rutBase = 61000000;

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('DemoSeeder solo puede ejecutarse en el entorno local.');
        }
        DB::transaction(function () {
            DB::table('parametros')->where('clave', 'sede_hora_inicio')->lockForUpdate()->first();
            $anterior = Auth::user();
            try {
                Auth::setUser(User::where('role', 'admin')->firstOrFail());
                $tiposSinPrecio = TipoInsumo::whereIn('nombre', array_keys(self::INSUMOS))
                    ->whereNull('precio_unitario')->lockForUpdate()->get();
                foreach ($tiposSinPrecio as $tipo) {
                    $tipo->update(['precio_unitario' => self::INSUMOS[$tipo->nombre]['precio']]);
                }

                if (User::where('email', 'ana.munoz@example.test')->exists()) {
                    $this->command?->info('La carga académica ya existe. Se conservan sus datos y cambios.');
                    return;
                }
                Storage::disk('local')->put(self::ADJUNTO, Pdf::loadHTML(
                    '<h1>Respaldo ficticio para proyecto académico</h1><p>No acredita identidad, residencia, pagos ni acuerdos reales.</p>'
                )->output());
                foreach (['presidente', 'secretario', 'tesorero'] as $rol) {
                    $this->usuarios[$rol] = User::where('role', $rol)->firstOrFail();
                }
                Auth::setUser($this->usuarios['secretario']);
                $this->personas();
                $this->agrupaciones();
                $this->certificados();
                $this->reservas();
                $this->insumos();
                Auth::setUser($this->usuarios['tesorero']);
                $this->finanzas();
                Auth::setUser($this->usuarios['presidente']);
                $this->informaciones();
            } finally {
                $anterior ? Auth::setUser($anterior) : Auth::forgetUser();
            }
            $this->command?->info('Datos cargados. Consulta DEMO.md para cuentas, escenarios y fuentes.');
        });
    }

    private function rut(): string
    {
        do {
            $numero = (string) ++$this->rutBase;
            $suma = 0;
            foreach (array_reverse(str_split($numero)) as $i => $digito) {
                $suma += (int) $digito * (2 + $i % 6);
            }
            $dv = 11 - $suma % 11;
            $rut = $numero.'-'.match ($dv) { 11 => '0', 10 => 'K', default => (string) $dv };
        } while (Socio::where('rut', $rut)->exists() || Grupo::where('representante_rut', $rut)->exists());
        return $rut;
    }

    private function ficha(string $nombre, string $estado, ?User $usuario): Socio
    {
        return Socio::create([
            'user_id' => $usuario?->id, 'nombre_completo' => $nombre, 'rut' => $this->rut(),
            'email' => $usuario?->email, 'direccion' => 'Pasaje Los Arrayanes '.(120 + count($this->socios)),
            'telefono' => '900000000', 'residente_desde' => today()->subYears(3),
            'estado' => $estado, 'carnet_path' => self::ADJUNTO, 'boleta_path' => self::ADJUNTO,
            'fecha_ingreso' => in_array($estado, ['activo', 'inactivo']) ? today()->subYear() : null,
            'revisado_por' => $estado !== 'pendiente' ? $this->usuarios[$usuario?->role === 'secretario' ? 'presidente' : 'secretario']->id : null,
            'observaciones' => $estado === 'rechazado' ? 'La boleta no permite verificar el domicilio.' : null,
            'motivo_baja' => $estado === 'inactivo' ? 'Traslado de domicilio fuera del sector.' : null,
            'fecha_baja' => $estado === 'inactivo' ? today()->subDays(20) : null,
        ]);
    }

    private function personas(): void
    {
        foreach (User::whereIn('role', ['presidente', 'secretario', 'tesorero'])->get() as $usuario) {
            Auth::setUser($this->usuarios[$usuario->role === 'secretario' ? 'presidente' : 'secretario']);
            if ($usuario->socio) {
                $usuario->socio->update(['estado' => 'activo', 'fecha_ingreso' => $usuario->socio->fecha_ingreso ?? today()->subYear(),
                    'motivo_baja' => null, 'fecha_baja' => null]);
            } else {
                $this->ficha($usuario->name, 'activo', $usuario);
            }
        }
        Auth::setUser($this->usuarios['secretario']);
        foreach ([['Ana Muñoz', 'ana.munoz', 'activo'], ['Carlos Riquelme', 'carlos.riquelme', 'activo'],
            ['Lucía Soto', 'lucia.soto', 'pendiente'], ['Pedro Alarcón', 'pedro.alarcon', 'por_firmar'],
            ['Marta Fuentes', 'marta.fuentes', 'rechazado'], ['José Cárdenas', 'jose.cardenas', 'inactivo']] as [$nombre, $correo, $estado]) {
            $usuario = new User;
            $usuario->forceFill(['name' => $nombre, 'email' => $correo.'@example.test', 'role' => 'vecino',
                'password' => 'Vecinos2026!', 'email_verified_at' => now()])->save();
            $this->socios[] = $this->ficha($nombre, $estado, $usuario);
        }
        $this->socios[] = $this->ficha('Elena Vargas', 'activo', null);
        // La cuenta vecino@jjvv.cl se conserva sin ficha para mostrar ese recorrido.
    }

    private function agrupaciones(): void
    {
        $socio = $this->socios[0];
        $this->grupos[] = Grupo::create(['nombre' => 'Club de Adultos Mayores Los Arrayanes',
            'representante_id' => $socio->id, 'representante_usuario_id' => $socio->user_id,
            'representante_nombre' => $socio->nombre_completo, 'representante_rut' => $socio->rut,
            'representante_correo' => $socio->email, 'representante_telefono' => $socio->telefono,
            'representante_direccion' => $socio->direccion]);
        $this->grupos[] = Grupo::create(['nombre' => 'Agrupación Cultural Raíces del Sur',
            'representante_nombre' => 'Patricia Leal', 'representante_rut' => $this->rut(),
            'representante_correo' => 'patricia.leal@example.test', 'representante_telefono' => '900000000',
            'representante_direccion' => 'Calle Los Avellanos 245']);
        $this->grupos[] = Grupo::create(['nombre' => 'Comité de Huertos Urbanos',
            'contacto_nombre' => 'Rodrigo Paredes', 'contacto_correo' => 'rodrigo.paredes@example.test', 'contacto_telefono' => '900000000']);
    }

    private function certificados(): void
    {
        foreach (['solicitado', 'emitido', 'rechazado', 'anulado', 'vencido', 'descargado', 'retirado', 'plazo-agotado', 'socio', 'impresion', 'ventanilla'] as $caso) {
            $socio = $this->socios[$caso === 'ventanilla' ? 6 : 0];
            $tipo = in_array($caso, ['socio', 'impresion']) ? 'socio' : 'residencia';
            $emitido = ! in_array($caso, ['solicitado', 'rechazado']);
            $dias = match ($caso) {
                'vencido' => Parametro::entero('certificado_vigencia_dias') + 10,
                'retirado', 'plazo-agotado' => Parametro::entero('certificado_plazo_descarga_dias') + 2,
                default => 0,
            };
            $fecha = today()->subDays($dias);
            $certificado = new Certificado;
            $certificado->forceFill([
                'tipo' => $tipo, 'estado' => in_array($caso, ['solicitado', 'rechazado', 'anulado']) ? $caso : 'emitido',
                'user_id' => $caso === 'impresion' ? null : $socio->user_id, 'socio_id' => $socio->id,
                'nombre_solicitante' => $socio->nombre_completo, 'rut_solicitante' => $socio->rut,
                'direccion' => $socio->direccion, 'dirigido_a' => 'Departamento de Asistencia Social',
                'aporte' => $tipo === 'residencia' ? Certificado::MONTO_RESIDENCIA : 0,
                'documentos_verificados' => $emitido, 'solo_impresion' => $caso === 'impresion',
                'observaciones' => in_array($caso, ['rechazado', 'anulado']) ? 'Domicilio informado incorrectamente.' : null,
                'medio_pago' => $tipo === 'residencia' ? ($caso === 'ventanilla' ? 'efectivo' : 'transferencia') : null,
                'talonario' => $caso === 'ventanilla' ? '00125' : null,
                'numero_transaccion' => $tipo === 'residencia' && $caso !== 'ventanilla' ? 'CERT-'.$caso : null,
                'comprobante_path' => $tipo === 'residencia' ? self::ADJUNTO : null,
                'created_at' => $fecha->copy()->subDay(),
            ]);
            if ($emitido) {
                $numero = (int) Certificado::where('anio', $fecha->year)->max('correlativo') + 1;
                $certificado->forceFill(['anio' => $fecha->year, 'correlativo' => $numero,
                    'folio' => sprintf('%d-%04d', $fecha->year, $numero), 'fecha_emision' => $fecha,
                    'fecha_vencimiento' => $fecha->copy()->addDays(Parametro::entero('certificado_vigencia_dias')),
                    'descarga_disponible_hasta' => $tipo === 'residencia' ? $fecha->copy()->endOfDay()->addDays(Parametro::entero('certificado_plazo_descarga_dias')) : null,
                    'otorgado_por' => $this->usuarios[$tipo === 'socio' ? 'presidente' : 'secretario']->id,
                    'otorgante_nombre' => $this->usuarios[$tipo === 'socio' ? 'presidente' : 'secretario']->name,
                    'otorgante_cargo' => $tipo === 'socio' ? 'Presidente' : 'Secretario',
                    'fecha_retiro' => $caso === 'retirado' ? today() : null]);
            }
            $certificado->save();
            if ($emitido && $tipo === 'residencia') $certificado->registrarIngreso($this->usuarios['secretario']);
            if ($caso === 'anulado') $certificado->ingresos()->first()?->anular('Certificado anulado por domicilio incorrecto.', $this->usuarios['tesorero']);
            if ($caso === 'descargado') {
                DescargaCertificado::create(['certificado_id' => $certificado->id, 'user_id' => $socio->user_id,
                    'ip' => '127.0.0.1', 'descargado_en' => now()]);
                $certificado->registrarAuditoria('descargado', ['descarga' => ['antes' => null, 'despues' => 'Descarga del titular']]);
            }
        }
    }

    private function reservas(): void
    {
        foreach (['sin-aprobar', 'sin-comprobante', 'por-validar', 'confirmada', 'cancelada', 'vencida', 'devuelta', 'retencion-parcial', 'retencion-total', 'grupo', 'junta'] as $i => $caso) {
            $pagada = in_array($caso, ['confirmada', 'cancelada', 'devuelta', 'retencion-parcial', 'retencion-total', 'grupo', 'junta']);
            $pasada = in_array($caso, ['devuelta', 'retencion-parcial', 'retencion-total']);
            $fecha = today()->addDays($pasada ? -20 + $i : 1 + $i)->setTimeFromTimeString(Parametro::valor('sede_hora_inicio'));
            $fin = $fecha->copy()->addMinutes(Parametro::entero('sede_duracion_bloque_min'));
            if ($error = Reserva::errorDeConflicto($fecha, $fin)) throw new RuntimeException($error);
            $socio = $this->socios[$caso === 'junta' ? 6 : 0];
            $estado = match ($caso) { 'cancelada', 'vencida' => $caso, default => $pagada ? 'confirmada' : 'pendiente' };
            $comprobante = $pagada || $caso === 'por-validar';
            $reserva = Reserva::create([
                'tipo' => 'arriendo', 'tipo_nombre' => match ($caso) { 'grupo' => 'Actividad de agrupación', 'junta' => 'Actividad de la junta', default => 'Actividad privada' },
                'estado' => $estado, 'inicio' => $fecha, 'fin' => $fin,
                'motivo' => ['Celebración familiar', 'Encuentro de vecinos', 'Taller de cocina saludable'][$i % 3],
                'socio_id' => $caso === 'junta' ? null : $socio->id, 'grupo_id' => $caso === 'grupo' ? $this->grupos[0]->id : null,
                'creado_por' => $caso === 'junta' ? $this->usuarios['secretario']->id : $socio->user_id,
                'responsable_nombre' => $socio->nombre_completo, 'responsable_rut' => $socio->rut,
                'responsable_direccion' => $socio->direccion, 'responsable_telefono' => $socio->telefono,
                'canal' => $caso === 'junta' ? 'ventanilla' : 'en_linea',
                'valor_arriendo' => Reserva::PRECIO_ARRIENDO, 'valor_garantia' => Reserva::MONTO_GARANTIA,
                'aporte_variable' => true, 'aporte_definido_por' => $caso === 'sin-aprobar' ? null : $this->usuarios['secretario']->id,
                'aporte_definido_en' => $caso === 'sin-aprobar' ? null : now()->subDays($pagada ? 30 : 1),
                'comprobante_arriendo_path' => $comprobante ? self::ADJUNTO : null,
                'numero_transaccion' => $comprobante ? 'SEDE-'.($i + 1) : null,
                'vence_en' => $caso === 'vencida' ? now()->subDay() : ($pagada ? null : now()->addDay()),
                'validado_en' => $pagada ? now()->subDays(28) : null,
                'validado_por' => $pagada ? $this->usuarios['secretario']->id : null,
                'cancelada_en' => $caso === 'cancelada' ? now()->subDay() : null,
                'cancelada_por' => $caso === 'cancelada' ? $this->usuarios['secretario']->id : null,
                'created_at' => now()->subDays($pagada ? 30 : ($caso === 'vencida' ? 3 : 1)),
            ]);
            if (! $pagada) continue;
            $reserva->registrarIngreso($this->usuarios['secretario'], 'transferencia', null);
            $garantia = Garantia::create(['reserva_id' => $reserva->id, 'monto' => Reserva::MONTO_GARANTIA,
                'estado' => $caso === 'cancelada' ? 'por_devolver' : 'recibida',
                'recibida_en' => $reserva->validado_en, 'validado_por' => $this->usuarios['secretario']->id,
                'registrada_en' => $reserva->validado_en, 'registrada_por' => $this->usuarios['secretario']->id,
                'fecha_pago' => $reserva->validado_en, 'medio_pago' => 'transferencia']);
            if ($pasada) $this->resolverGarantia($garantia, match ($caso) { 'retencion-parcial' => 15000, 'retencion-total' => 40000, default => 0 });
        }
    }

    private function insumos(): void
    {
        $items = [];
        foreach (self::INSUMOS as $nombre => $insumo) {
            $tipo = TipoInsumo::where('nombre', $nombre)->firstOrFail();
            $items[$nombre] = ItemInventario::create(['tipo_insumo_id' => $tipo->id, 'nombre' => $nombre,
                'cantidad' => $insumo['cantidad'], 'registrado_por' => $this->usuarios['secretario']->id]);
        }
        foreach (['pendiente', 'sin-comprobante', 'por-validar', 'aprobado', 'gratuito', 'solo-garantia', 'entregado', 'atrasado', 'devuelto', 'desgaste', 'danado', 'danado-total'] as $i => $caso) {
            $pendiente = $caso === 'pendiente';
            $devuelto = in_array($caso, ['devuelto', 'desgaste', 'danado', 'danado-total']);
            $entregado = $devuelto || in_array($caso, ['entregado', 'atrasado']);
            $pago = ! in_array($caso, ['pendiente', 'gratuito']);
            $validado = $pago && ! in_array($caso, ['sin-comprobante', 'por-validar']);
            $ventanilla = $caso === 'gratuito';
            $socio = $this->socios[$ventanilla ? 6 : $i % 2];
            $solicitud = SolicitudInsumo::create([
                'estado' => $pendiente ? 'pendiente' : ($devuelto ? 'devuelto' : ($entregado ? 'entregado' : 'aprobado')),
                'solicitante_id' => $ventanilla ? null : $socio->user_id, 'socio_id' => $ventanilla ? null : $socio->id,
                'solicitante_nombre' => $socio->nombre_completo, 'solicitante_rut' => $socio->rut,
                'telefono_contacto' => $socio->telefono, 'direccion_contacto' => $socio->direccion,
                'correo_contacto' => $socio->email, 'canal' => $ventanilla ? 'ventanilla' : 'en_linea',
                'fecha_comprometida' => $devuelto || $caso === 'atrasado' ? today()->subDays(3) : today()->addDays(7),
                'responsable_id' => $pendiente ? null : $this->usuarios['secretario']->id,
                'responsable_nombre' => $pendiente ? null : $this->usuarios['secretario']->name,
                'responsable_cargo' => $pendiente ? null : 'secretario',
                'monto' => $pendiente ? null : ($pago && $caso !== 'solo-garantia' ? 2000 : 0),
                'garantia' => $pendiente ? null : ($pago ? 10000 : 0),
                'registrado_por' => $ventanilla ? $this->usuarios['secretario']->id : $socio->user_id,
                'aprobado_por' => $pendiente ? null : $this->usuarios['secretario']->id,
                'aprobado_en' => $pendiente ? null : now()->subDays(9),
                'entregado_por' => $entregado ? $this->usuarios['secretario']->id : null,
                'fecha_entrega' => $entregado ? today()->subDays(8) : null,
                'devuelto_por' => $devuelto ? $this->usuarios['secretario']->id : null,
                'fecha_devolucion' => $devuelto ? today()->subDays(2) : null,
                'pago_validado_en' => $validado ? now()->subDays(8) : null,
                'pago_validado_por' => $validado ? $this->usuarios['secretario']->id : null,
                'fecha_pago' => $pago && $caso !== 'sin-comprobante' ? today()->subDays(8) : null,
                'medio_pago' => $pago ? 'transferencia' : null,
                'numero_transaccion' => $pago && $caso !== 'sin-comprobante' ? 'INS-'.($i + 1) : null,
                'comprobante_path' => $pago && $caso !== 'sin-comprobante' ? self::ADJUNTO : null,
                'created_at' => now()->subDays(10),
            ]);
            foreach (['Sillas', 'Mesas'] as $nombre) {
                $item = $items[$nombre];
                $prestamo = $entregado ? Prestamo::create(['solicitud_insumo_id' => $solicitud->id,
                    'item_inventario_id' => $item->id, 'cantidad' => 2, 'destinatario_nombre' => $socio->nombre_completo,
                    'responsable_nombre' => $this->usuarios['secretario']->name, 'responsable_telefono' => '900000000',
                    'fecha_solicitud' => today()->subDays(10), 'fecha_prestamo' => $solicitud->fecha_entrega,
                    'estado_salida' => 'bueno', 'fecha_devolucion' => $solicitud->fecha_devolucion,
                    'estado_regreso' => $devuelto ? (str_starts_with($caso, 'danado') ? 'danado' : ($caso === 'desgaste' ? 'desgaste' : 'bueno')) : null,
                    'cantidad_danada' => str_starts_with($caso, 'danado') ? 1 : 0,
                    'registrado_por' => $this->usuarios['secretario']->id,
                    'devuelto_por' => $devuelto ? $this->usuarios['secretario']->id : null]) : null;
                SolicitudInsumoLinea::create(['solicitud_insumo_id' => $solicitud->id,
                    'item_inventario_id' => $item->id, 'nombre_insumo' => $item->nombre, 'cantidad' => 2, 'prestamo_id' => $prestamo?->id]);
            }
            if ($validado) {
                $solicitud->registrarRecepcion($this->usuarios['secretario']);
                $solicitud->update(['pago_registrado_en' => $solicitud->pago_validado_en]);
                $garantia = $solicitud->garantiaRecibida;
                $garantia->update(['registrada_en' => $solicitud->pago_validado_en]);
                if ($devuelto) $this->resolverGarantia($garantia, match ($caso) { 'danado' => 3000, 'danado-total' => 10000, default => 0 });
            }
        }
    }

    private function resolverGarantia(Garantia $garantia, int $retenido): void
    {
        $garantia->update(['estado' => $retenido ? 'retenida' : 'devuelta',
            'fecha_resolucion' => today()->subDay(), 'resuelta_en' => now()->subDay(),
            'resuelta_por' => $this->usuarios['tesorero']->id, 'monto_devuelto' => $garantia->monto - $retenido,
            'monto_retenido' => $retenido, 'motivo_retencion' => $retenido ? 'Daños constatados al recibir los recursos.' : null]);
        if ($retenido) $this->ingreso('Retención por daños', 'otros', $retenido,
            ['garantia_id' => $garantia->id, 'fecha_pago' => today()->subDay()]);
    }

    private function ingreso(string $detalle, string $concepto, int $monto, array $datos = []): Ingreso
    {
        return Ingreso::create($datos + ['concepto' => $concepto, 'monto' => $monto,
            'fecha_pago' => today()->subDays(7), 'medio_pago' => 'transferencia',
            'numero_transaccion' => 'TRX-'.substr(md5($detalle), 0, 12), 'comprobante_path' => self::ADJUNTO,
            'observaciones' => $detalle, 'registrado_por' => $this->usuarios['tesorero']->id]);
    }

    private function finanzas(): void
    {
        foreach (['cuota_socios', 'aporte_grupos'] as $concepto) {
            foreach (['ordinaria', 'extraordinaria'] as $tipo) {
                $this->ingreso('Cuota '.$tipo.' del mes', $concepto, 10000, ['tipo_cuota' => $tipo]);
            }
            $anulado = $this->ingreso('Aporte registrado dos veces', $concepto, 10000, ['tipo_cuota' => 'ordinaria']);
            $anulado->anular('Registro duplicado.', $this->usuarios['tesorero']);
            $devuelto = $this->ingreso('Aporte devuelto al solicitante', $concepto, 5000, ['tipo_cuota' => 'extraordinaria']);
            Devolucion::create(['ingreso_id' => $devuelto->id, 'fecha_devolucion' => today()->subDay(),
                'monto' => 5000, 'motivo' => 'Devolución solicitada por pago equivocado.', 'registrado_por' => $this->usuarios['tesorero']->id]);
        }
        $this->ingreso('Recaudación de feria vecinal', 'otros', 25000,
            ['medio_pago' => 'efectivo', 'talonario' => '00126', 'numero_transaccion' => null]);
        foreach (Egreso::CONCEPTOS as $concepto => $nombre) {
            foreach ([false, true] as $anular) {
                $egreso = Egreso::create(['concepto' => $concepto, 'fecha_pago' => today()->subDays(4),
                    'monto' => $concepto === 'mantencion' ? 45000 : 28000,
                    'numero_transaccion' => 'EGR-'.$concepto.'-'.(int) $anular,
                    'comprobante_path' => self::ADJUNTO, 'pagado_por' => $this->usuarios['tesorero']->name,
                    'observaciones' => $nombre.' de la sede', 'registrado_por' => $this->usuarios['tesorero']->id]);
                if ($anular) $egreso->anular('Comprobante registrado dos veces.', $this->usuarios['tesorero']);
            }
        }
        $ingreso = Ingreso::whereNotNull('reserva_id')->firstOrFail();
        $ingreso->anular('Corrección de respaldo del arriendo.', $this->usuarios['tesorero']);
        $this->ingreso('Reingreso del arriendo con respaldo corregido', 'arriendo', $ingreso->monto,
            ['reserva_id' => $ingreso->reserva_id, 'fecha_pago' => $ingreso->fecha_pago]);
    }

    private function informaciones(): void
    {
        foreach ([['asamblea', 'Aprobación de reparación de techumbre y canaletas.'],
            ['asamblea', 'Presentación del balance y organización de la feria vecinal.'],
            ['directiva', 'Revisión de cotizaciones para seguridad y mantención de sede.'],
            ['directiva', 'Distribución de tareas y revisión de inventario comunitario.']] as $i => [$tipo, $acuerdos]) {
            Acta::create(['tipo' => $tipo, 'fecha' => today()->subDays(15 * ($i + 1)), 'acuerdos' => $acuerdos,
                'escaneo_path' => $i % 2 ? null : self::ADJUNTO, 'registrado_por' => $this->usuarios['secretario']->id]);
        }
        foreach ([
            ['Fondo de subvención municipal para la reparación de la sede', 'Municipalidad de Valdivia — FONDEVE 2025', 'adjudicado', 3500000, '2025-04-15'],
            ['Fondo Gobierno Regional: televigilancia', 'Gobierno Regional de Los Ríos — Fondo Vida en Comunidad, Seguridad Ciudadana 2025', 'postulado', 5000000, '2025-05-05'],
            ['Talleres de actividad física para personas mayores', 'Municipalidad de Valdivia — FONDAM 2025', 'rechazado', 900000, '2025-04-22'],
        ] as [$titulo, $organismo, $estado, $monto, $fecha]) {
            Proyecto::create(['titulo' => $titulo, 'organismo' => $organismo, 'fecha_postulacion' => $fecha,
                'estado' => $estado, 'monto' => $monto, 'postulado_por' => $this->usuarios['presidente']->name,
                'postulador_id' => $this->usuarios['presidente']->id, 'registrado_por' => $this->usuarios['presidente']->id]);
        }
        foreach ([[2, '10:00', '12:00'], [2, '16:00', '18:00'], [4, '16:00', '19:00'], [6, '10:00', '12:00']] as [$dia, $inicio, $fin]) {
            HorarioAtencion::firstOrCreate(['dia_semana' => $dia, 'hora_inicio' => $inicio, 'hora_fin' => $fin]);
        }
        foreach ([
            ['Atención presencial para inscripción de socios', 'Acércate a la sede en los horarios publicados para revisar antecedentes y firmar el libro de socios. No necesitas agendar una cita.'],
            ['Jornada comunitaria de limpieza', 'Invitamos a las familias a participar en la próxima jornada de limpieza del entorno de la sede. Traer guantes y ropa cómoda; consulta la fecha con la directiva.'],
            ['Convocatoria a asamblea de vecinos', 'La próxima asamblea abordará la mantención de la sede, el balance financiero y las actividades del barrio. Consulta la fecha y el horario en atención presencial.'],
        ] as [$titulo, $contenido]) {
            Noticia::create(['titulo' => $titulo, 'contenido' => $contenido, 'autor' => $this->usuarios['presidente']->name]);
        }
    }
}
