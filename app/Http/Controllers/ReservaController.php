<?php

namespace App\Http\Controllers;

use App\Models\Reserva;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Calendario de la sede e ingreso de reservas (RFU-31 a RFU-33, RFS-43, RFS-44, RFS-55, RFS-56). */
class ReservaController extends Controller
{
    public function index(Request $request)
    {
        Reserva::liberarVencidos();
        $usuario = $request->user();
        $esDirigente = $usuario->hasRole('presidente', 'secretario');

        abort_unless(
            $esDirigente || $usuario->esSocioActivo(),
            403,
            'El calendario es solo para socios con inscripción activa.'
        );

        $lunes = $this->lunesDe($request->query('semana'));
        $dias = collect(range(0, 6))->map(fn ($i) => $lunes->copy()->addDays($i));
        ['inicios' => $horas, 'fines' => $horasFin] = Reserva::bloquesDeLaSede();

        $celdas = []; // [fecha][hora] => ocupación por reservas existentes

        $reservas = Reserva::with(['grupo', 'socio', 'creador'])
            ->ocupan()
            ->where('fin', '>', $lunes)
            ->where('inicio', '<', $lunes->copy()->addDays(7))
            ->orderBy('inicio')->get();


        // La ocupación depende del intervalo real, aunque hayan cambiado los bloques de la grilla.
        foreach ($dias as $dia) {
            foreach ($horas as $indice => $hora) {
                $inicio = $dia->copy()->setTimeFromTimeString($hora);
                $fin = $dia->copy()->setTimeFromTimeString($horasFin[$indice]);
                $ocupantes = $reservas->filter(fn ($r) => $r->inicio->lt($fin) && $r->fin->gt($inicio));

                if ($ocupantes->isNotEmpty()) {
                    $celdas[$dia->toDateString()][$hora] = [
                        'detalles' => $esDirigente ? $ocupantes->map(fn ($r) => [
                            'titulo' => trim(($r->grupo ? $r->grupo->nombre.' · ' : '').$r->motivo),
                            'horario' => $r->inicio->format('d/m/Y H:i').'–'.$r->fin->format('H:i'),
                            'estado' => Reserva::ESTADOS[$r->estado] ?? $r->estado,
                            'persona' => $r->responsable_nombre ?? $r->socio?->nombre_completo ?? 'Sin registrar',
                            'autor' => $r->creador?->name ?? 'Sin cuenta vinculada',
                        ])->values()->all() : [],
                        'tipo' => 'reserva',
                        'texto' => $esDirigente
                            ? $ocupantes->map(fn ($r) => trim(($r->grupo ? $r->grupo->nombre.' · ' : '').$r->motivo))->implode(' / ')
                            : 'Ocupado',
                    ];

                }
            }
        }

        return view('calendario.index', compact(
            'esDirigente', 'lunes', 'dias', 'horas', 'celdas'
        ));
    }

    public function gestion(Request $request)
    {
        return app(ArriendoController::class)->index($request);
    }

    /** Horario semanal o mensual para impresión (RFU-38, RFS-57). */
    public function imprimir(Request $request)
    {
        $datos = $request->validate([
            'periodo' => ['required', 'in:semana,mes'],
            'fecha' => ['required', 'date_format:Y-m-d'],
        ]);
        Reserva::liberarVencidos();
        $fecha = Carbon::parse($datos['fecha']);
        $desde = $datos['periodo'] === 'mes' ? $fecha->copy()->startOfMonth() : $fecha->copy()->startOfWeek();
        $hasta = $datos['periodo'] === 'mes' ? $desde->copy()->addMonth() : $desde->copy()->addWeek();
        $reservas = Reserva::with('grupo')->ocupan()
            ->where('inicio', '<', $hasta)->where('fin', '>', $desde)->orderBy('inicio')->get();
        $agenda = [];
        for ($dia = $desde->copy(); $dia->lt($hasta); $dia->addDay()) {
            $delDia = $reservas->filter(fn ($r) => $r->inicio->lt($dia->copy()->addDay()) && $r->fin->gt($dia));
            $filas = $delDia->map(fn ($r) => [
                'inicio' => $r->inicio->format('H:i'),
                'fin' => $r->fin->format('H:i'),
                'actividad' => ($r->grupo ? $r->grupo->nombre.' · ' : '').$r->motivo,
                'estado' => Reserva::ESTADOS[$r->estado],
            ]);
            $agenda[] = ['fecha' => $dia->copy(), 'filas' => $filas->sortBy('inicio')->values()];
        }

        return view('calendario.imprimir', [
            'periodo' => $datos['periodo'], 'desde' => $desde, 'hasta' => $hasta->copy()->subDay(),
            'agenda' => $agenda, 'emitidoEn' => now(),
        ]);
    }

    /** RFU-33: el presidente o el secretario ingresa una reserva. */
    public function store(Request $request)
    {
        $request->merge(['actividad_reserva' => $request->input('tipo', 'particular')]);
        if ($request->input('tipo') === 'grupo') {
            $grupo = \App\Models\Grupo::findOrFail($request->input('grupo_id'));
            if (! $grupo->tieneRepresentanteVigente()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['grupo_id' => 'El grupo debe tener un representante vigente.']);
            }
            $representante = $grupo->datosRepresentante();
            $request->merge([
                'modalidad_solicitante' => 'manual', 'responsable_nombre' => $representante['nombre'],
                'responsable_rut' => $representante['rut'], 'responsable_direccion' => $representante['direccion'] ?: $request->input('responsable_direccion'),
                'responsable_telefono' => $representante['telefono'] ?: $request->input('responsable_telefono'),
            ]);
        }
        return app(ArriendoController::class)->store($request);
    }

    public function cancelar(Request $request, Reserva $reserva)
    {
        return DB::transaction(function () use ($request, $reserva) {
            DB::table('parametros')->where('clave', 'sede_hora_inicio')->update(['valor' => DB::raw('valor')]);
            Reserva::liberarVencidos();
            $reserva->refresh();
            abort_unless($request->user()->hasRole('presidente', 'secretario')
                || ($request->user()->esSocioActivo() && $reserva->tipo === 'arriendo'
                    && $reserva->socio_id === $request->user()->socio->id), 403);

            if (! in_array($reserva->estado, Reserva::ESTADOS_OCUPAN, true)) {
                return back()->withInput()->withErrors(['reserva' => 'Esta reserva ya está cancelada o vencida.']);
            }

            $reserva->update([
                'estado' => 'cancelada',
                'cancelada_en' => now(),
                'cancelada_por' => $request->user()->id,
            ]);

            if ($reserva->garantia?->estado === 'recibida') {
                $reserva->garantia->update(['estado' => 'por_devolver']);
            }

            return back()->withInput($request->only('operacion'))->with('status', 'reserva-cancelada');
        });
    }

    private function lunesDe(?string $semana): Carbon
    {
        try {
            $fecha = $semana ? Carbon::createFromFormat('Y-m-d', $semana) : now();
        } catch (\Throwable) {
            $fecha = now();
        }

        return $fecha->copy()->startOfWeek();
    }
}
