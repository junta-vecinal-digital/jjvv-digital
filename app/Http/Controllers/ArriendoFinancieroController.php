<?php

namespace App\Http\Controllers;

use App\Models\Garantia;
use App\Models\Ingreso;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Presidente y tesorero: resolución de garantías y corrección de ingresos anulados. */
class ArriendoFinancieroController extends Controller
{
    public function index()
    {
        return view('finanzas.arriendos.index', [
            'garantias' => Garantia::with(['reserva.socio', 'solicitudInsumo', 'ingresos'])
                ->latest('id')->paginate(20),
        ]);
    }

    public function reingresar(Request $request, Reserva $reserva)
    {
        return DB::transaction(function () use ($request, $reserva) {
            DB::table('parametros')->where('clave', 'sede_hora_inicio')->update(['valor' => DB::raw('valor')]);
            $reserva->refresh();
            $original = $reserva->ingresos()->oldest('id')->first();
            if (! $reserva->validado_en || ! $original || $reserva->ingresos()->vigentes()->exists()) {
                throw ValidationException::withMessages(['finanzas' => 'Solo puedes reingresar un cobro previamente anulado.']);
            }
            Ingreso::create([
                'reserva_id' => $reserva->id, 'concepto' => $original->concepto, 'monto' => $original->monto,
                'fecha_pago' => $original->fecha_pago, 'medio_pago' => $original->medio_pago,
                'talonario' => $original->talonario, 'numero_transaccion' => $original->numero_transaccion,
                'comprobante_path' => $original->comprobante_path, 'observaciones' => $original->observaciones,
                'registrado_por' => $request->user()->id,
            ]);
            return back()->with('status', 'Cobro reingresado.');
        });
    }

    public function porDevolver(Garantia $garantia)
    {
        return DB::transaction(function () use ($garantia) {
            DB::table('parametros')->where('clave', 'sede_hora_inicio')->update(['valor' => DB::raw('valor')]);
            $garantia->refresh();
            $this->validarDevolucionInsumos($garantia);
            if ($garantia->estado !== 'recibida') {
                return back()->withInput()->withErrors(['finanzas' => 'Solo una garantía recibida puede quedar por devolver.']);
            }
            $garantia->update(['estado' => 'por_devolver']);

            return back()->with('status', 'garantia-por-devolver');
        });
    }

    public function devolver(Request $request, Garantia $garantia)
    {
        $datos = $request->validate(['fecha_resolucion' => ['required', 'date', 'before_or_equal:today']]);

        return DB::transaction(function () use ($request, $garantia, $datos) {
            DB::table('parametros')->where('clave', 'sede_hora_inicio')->update(['valor' => DB::raw('valor')]);
            $garantia->refresh();
            $this->validarDevolucionInsumos($garantia, $datos['fecha_resolucion']);
            if (! in_array($garantia->estado, ['recibida', 'por_devolver'], true)) {
                return back()->withInput()->withErrors(['finanzas' => 'La garantía debe estar recibida y pendiente de resolución.']);
            }
            if ($datos['fecha_resolucion'] < ($garantia->fecha_pago ?? $garantia->recibida_en)->toDateString()) {
                return back()->withInput()->withErrors(['fecha_resolucion' => 'La devolución no puede ser anterior al pago.']);
            }
            $garantia->update([
                'estado' => 'devuelta',
                'fecha_resolucion' => $datos['fecha_resolucion'],
                'resuelta_en' => now(),
                'resuelta_por' => $request->user()->id,
                'monto_devuelto' => $garantia->monto,
                'monto_retenido' => 0,
            ]);

            return back()->with('status', 'garantia-resuelta');
        });
    }

    public function retener(Request $request, Garantia $garantia)
    {
        $datos = $request->validate([
            'fecha_resolucion' => ['required', 'date', 'before_or_equal:today'],
            'medio_pago' => $garantia->medio_pago ? ['exclude'] : ['required', \Illuminate\Validation\Rule::in(array_keys(Ingreso::MEDIOS))],
            'monto_retenido' => ['required', 'integer', 'min:1'],
            'motivo_retencion' => ['required', 'string', 'max:500'],
        ]);

        return DB::transaction(function () use ($request, $garantia, $datos) {
            DB::table('parametros')->where('clave', 'sede_hora_inicio')->update(['valor' => DB::raw('valor')]);
            $garantia->refresh();
            $this->validarDevolucionInsumos($garantia, $datos['fecha_resolucion']);
            if (! $garantia->registrada_en || ! in_array($garantia->estado, ['recibida', 'por_devolver'], true)) {
                return back()->withInput()->withErrors(['finanzas' => 'La garantía no está pendiente de resolución.']);
            }
            if ($datos['fecha_resolucion'] < $garantia->fecha_pago->toDateString()) {
                return back()->withInput()->withErrors(['fecha_resolucion' => 'La resolución no puede ser anterior al pago.']);
            }
            if ($datos['monto_retenido'] > $garantia->monto) {
                return back()->withInput()->withErrors(['monto_retenido' => 'El monto retenido no puede superar la garantía.']);
            }
            $garantia->update([
                'estado' => 'retenida',
                'fecha_resolucion' => $datos['fecha_resolucion'],
                'resuelta_en' => now(),
                'resuelta_por' => $request->user()->id,
                'medio_pago' => $garantia->medio_pago ?? $datos['medio_pago'],
                'monto_retenido' => $datos['monto_retenido'],
                'monto_devuelto' => $garantia->monto - $datos['monto_retenido'],
                'motivo_retencion' => $datos['motivo_retencion'],
            ]);
            $this->crearIngresoRetencion($garantia, $request->user()->id);

            return back()->with('status', 'garantia-resuelta');
        });
    }

    public function registrarRetencion(Request $request, Garantia $garantia)
    {
        return DB::transaction(function () use ($request, $garantia) {
            DB::table('parametros')->where('clave', 'sede_hora_inicio')->update(['valor' => DB::raw('valor')]);
            $garantia->refresh();
            if ($garantia->estado !== 'retenida' || $garantia->ingresos()->vigentes()->exists()) {
                return back()->withInput()->withErrors(['finanzas' => 'La retención ya tiene un ingreso vigente o la garantía no está retenida.']);
            }
            $this->crearIngresoRetencion($garantia, $request->user()->id);

            return back()->with('status', 'retencion-registrada');
        });
    }

    private function crearIngresoRetencion(Garantia $garantia, int $autor): void
    {
        Ingreso::create([
            'garantia_id' => $garantia->id,
            'concepto' => 'otros',
            'fecha_pago' => $garantia->fecha_resolucion,
            'monto' => $garantia->monto_retenido,
            'medio_pago' => $garantia->medio_pago,
            'talonario' => $garantia->talonario,
            'numero_transaccion' => $garantia->solicitudInsumo?->numero_transaccion,
            'observaciones' => $garantia->solicitud_insumo_id
                ? 'Retención por daños del préstamo de insumos #'.$garantia->solicitud_insumo_id.': '.$garantia->motivo_retencion
                : 'Retención por daños del arriendo #'.$garantia->reserva_id.': '.$garantia->motivo_retencion,
            'registrado_por' => $autor,
        ]);
    }

    private function validarDevolucionInsumos(Garantia $garantia, ?string $fecha = null): void
    {
        if (! $garantia->solicitud_insumo_id) return;
        $solicitud = $garantia->solicitudInsumo;
        if ($solicitud->estado !== 'devuelto') {
            throw ValidationException::withMessages(['finanzas' => 'Registra primero la devolución completa de los insumos para resolver su garantía.']);
        }
        if ($fecha && $fecha < $solicitud->fecha_devolucion->toDateString()) {
            throw ValidationException::withMessages(['fecha_resolucion' => 'La resolución no puede ser anterior a la devolución de los insumos.']);
        }
    }
}
