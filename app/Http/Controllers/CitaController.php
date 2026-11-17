<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Socio;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CitaController extends Controller
{
    public function index(Request $request)
    {
        $gestion = $request->routeIs('agenda.*');
        $request->validate(['fecha' => ['nullable', 'date_format:Y-m-d']]);
        $socio = $request->user()->socio;
        $disponibles = Cita::where('habilitada', true)->whereNull('socio_id')->where('inicio', '>', now());
        $dias = (clone $disponibles)->orderBy('inicio')->get()->map(fn ($cita) => $cita->inicio->toDateString())->unique()->values();
        $fecha = $request->input('fecha') ?: ($gestion ? today()->toDateString() : ($dias->first() ?? today()->toDateString()));

        return view('citas.index', [
            'gestion' => $gestion,
            'socio' => $socio,
            'actual' => $socio?->cita,
            'dias' => $dias,
            'fecha' => $fecha,
            'cupos' => $disponibles->whereDate('inicio', $fecha)->orderBy('inicio')->get(),
            'agenda' => $gestion ? Cita::with('socio')->whereDate('inicio', $fecha)->where('habilitada', true)->orderBy('inicio')->get() : collect(),
            'porFirmar' => $gestion ? Socio::with('cita')->where('estado', 'por_firmar')->orderBy('nombre_completo')->get() : collect(),
            'historial' => DB::table('historial_citas')->leftJoin('socios', 'socios.id', '=', 'historial_citas.socio_id')
                ->select('historial_citas.*', 'socios.nombre_completo')
                ->when($gestion, fn ($q) => $q->whereDate('inicio', $fecha), fn ($q) => $q->where('socio_id', $socio?->id ?? 0))
                ->orderByDesc('historial_citas.id')->paginate(15)->withQueryString(),
        ]);
    }

    public function publicar(Request $request)
    {
        $datos = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'duracion' => ['required', 'integer', 'in:10,15,20,30,60'],
        ]);
        $inicio = Carbon::parse($datos['fecha'].' '.$datos['hora_inicio']);
        $fin = Carbon::parse($datos['fecha'].' '.$datos['hora_fin']);
        if ($inicio->lte(now()) || ((int) $inicio->diffInMinutes($fin)) % $datos['duracion'] !== 0) {
            throw ValidationException::withMessages(['horario' => 'Elige un horario futuro cuya duración sea múltiplo del tiempo de cada cita.']);
        }

        Cita::serializar(function () use ($inicio, $fin, $datos, $request) {
            if (Cita::where('habilitada', true)->where('inicio', '<', $fin)->where('fin', '>', $inicio)->exists()) {
                throw ValidationException::withMessages(['horario' => 'Ya existen cupos en ese tramo. Revisa la agenda antes de publicar.']);
            }
            for ($hora = $inicio->copy(); $hora->lt($fin); $hora->addMinutes((int) $datos['duracion'])) {
                Cita::updateOrCreate(['inicio' => $hora->toDateTimeString()], [
                    'fin' => $hora->copy()->addMinutes((int) $datos['duracion']),
                    'habilitada' => true,
                    'creado_por' => $request->user()->id,
                ]);
            }
        });

        return redirect()->route('agenda.index', ['fecha' => $datos['fecha']])->with('status', 'Cupos publicados.');
    }

    public function reservar(Request $request)
    {
        $gestion = $request->routeIs('agenda.*');
        $datos = $request->validate([
            'cita_id' => ['required', 'integer', 'exists:citas,id'],
            'socio_id' => $gestion ? ['required', 'integer', 'exists:socios,id'] : ['exclude'],
        ]);

        Cita::serializar(function () use ($datos, $gestion, $request) {
            $socio = $gestion ? Socio::findOrFail($datos['socio_id']) : Socio::where('user_id', $request->user()->id)->first();
            abort_unless($socio && $socio->estado === 'por_firmar', 403, 'La inscripción debe estar aprobada y pendiente de firma.');
            $cita = Cita::findOrFail($datos['cita_id']);
            if (! $cita->habilitada || $cita->inicio->lte(now()) || $cita->socio_id !== null) {
                throw ValidationException::withMessages(['cita' => 'Ese horario ya no está disponible. Elige otro; conservamos tu cita anterior.']);
            }
            $anterior = $socio->cita;
            if ($anterior && $anterior->inicio->lte(now())) {
                throw ValidationException::withMessages(['cita' => 'La cita anterior ya comenzó. La directiva debe registrar la firma, la inasistencia o su cancelación antes de agendar otra.']);
            }
            $anterior?->cerrar('reprogramada', 'Cambio a '.$cita->inicio->format('d/m/Y H:i').'.');
            $cita->update(['socio_id' => $socio->id]);
        });

        return back()->with('status', 'Cita confirmada. Preséntate en la sede para firmar el libro.');
    }

    public function cancelar(Request $request, Cita $cita)
    {
        $gestion = $request->routeIs('agenda.*');
        $datos = $request->validate([
            'motivo' => [$gestion ? 'required' : 'nullable', 'string', 'max:500'],
            'socio_id' => $gestion ? ['required', 'integer'] : ['exclude'],
        ]);
        Cita::serializar(function () use ($cita, $gestion, $request, $datos) {
            $cita->refresh();
            abort_unless($cita->socio_id && ($gestion || $cita->socio?->user_id === $request->user()->id), 403);
            if ($gestion && $cita->socio_id !== (int) $datos['socio_id']) {
                throw ValidationException::withMessages(['cita' => 'La persona asignada a este cupo cambió. Actualiza la agenda antes de continuar.']);
            }
            if (! $gestion && $cita->inicio->lte(now())) {
                throw ValidationException::withMessages(['cita' => 'La cita ya comenzó. Contacta a la directiva.']);
            }
            $cita->cerrar('cancelada', $datos['motivo'] ?? 'Cancelada por el vecino.');
            // Una cancelación de la directiva retira el cupo para no volver a ofrecer una hora sin atención.
            if ($gestion) $cita->update(['habilitada' => false]);
        });

        return back()->with('status', 'Cita cancelada. El motivo quedó registrado en el historial.');
    }

    public function inasistencia(Request $request, Cita $cita)
    {
        $datos = $request->validate(['socio_id' => ['required', 'integer']]);
        Cita::serializar(function () use ($cita, $datos) {
            $cita->refresh();
            if (! $cita->socio_id || $cita->socio_id !== (int) $datos['socio_id'] || $cita->fin->gt(now())) {
                throw ValidationException::withMessages(['cita' => 'Solo puedes registrar inasistencia después del término de una cita reservada.']);
            }
            $cita->cerrar('no_asistio');
        });

        return back()->with('status', 'Inasistencia registrada. La persona puede reservar una nueva cita.');
    }

    public function retirar(Cita $cita)
    {
        Cita::serializar(function () use ($cita) {
            $cita->refresh();
            if ($cita->socio_id || $cita->inicio->lte(now())) {
                throw ValidationException::withMessages(['cita' => 'Solo puedes retirar cupos futuros libres. Cancela primero las citas reservadas indicando el motivo.']);
            }
            $cita->update(['habilitada' => false]);
        });

        return back()->with('status', 'Cupo retirado.');
    }
}
