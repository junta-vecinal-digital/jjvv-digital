<?php

namespace App\Http\Controllers;

use App\Exports\SociosActivosExcel;
use App\Models\Devolucion;
use App\Models\Egreso;
use App\Models\Grupo;
use App\Models\Garantia;
use App\Models\SolicitudInsumo;
use App\Models\Ingreso;
use App\Models\Reserva;
use App\Models\Socio;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReporteController extends Controller
{
    public function index()
    {
        return redirect()->route(auth()->user()->hasRole('presidente', 'tesorero') ? 'reportes.financieros' : 'reportes.socios');
    }

    public function financieros(Request $request)
    {
        return view('reportes.financieros', $this->datosFinancieros($request));
    }

    public function financierosPdf(Request $request)
    {
        $datos = $this->datosFinancieros($request);
        return Pdf::loadView('reportes.financieros-pdf', $datos)->setPaper('a4', 'landscape')
            ->download('reporte-financiero-'.$datos['filtros']['desde'].'-'.$datos['filtros']['hasta'].'.pdf')
            ->header('Cache-Control', 'private, no-store');
    }

    public function garantias(Request $request)
    {
        return view('reportes.garantias', $this->datosGarantias($request));
    }

    public function garantiasPdf(Request $request)
    {
        $datos = $this->datosGarantias($request);
        return Pdf::loadView('reportes.garantias-pdf', $datos)->setPaper('a4', 'landscape')
            ->download('reporte-garantias-'.$datos['filtros']['desde'].'-'.$datos['filtros']['hasta'].'.pdf')
            ->header('Cache-Control', 'private, no-store');
    }

    public function recursos(Request $request)
    {
        return view('reportes.recursos', $this->datosRecursos($request));
    }

    public function recursosPdf(Request $request)
    {
        $datos = $this->datosRecursos($request);
        return Pdf::loadView('reportes.recursos-pdf', $datos)->setPaper('a4', 'landscape')
            ->download('reporte-recursos-'.$datos['filtros']['desde'].'-'.$datos['filtros']['hasta'].'.pdf')
            ->header('Cache-Control', 'private, no-store');
    }

    public function socios(Request $request)
    {
        return view('reportes.socios', [
            'socios' => $this->sociosActivos($request)->paginate(25)->withQueryString(),
            'buscar' => $request->input('buscar', ''),
            'totalSocios' => Socio::where('estado', 'activo')->count(),
            'agrupaciones' => Grupo::with('representante')->orderBy('nombre')->get(),
        ]);
    }

    public function sociosPdf(Request $request)
    {
        return Pdf::loadView('reportes.socios-pdf', [
            'socios' => $this->sociosActivos($request)->get(), 'buscar' => $request->input('buscar', ''), 'emitidoEn' => now(),
        ])->setPaper('a4')->download('socios-activos-'.now()->format('Y-m-d').'.pdf')->header('Cache-Control', 'private, no-store');
    }

    public function sociosExcel(Request $request)
    {
        return SociosActivosExcel::descargar($this->sociosActivos($request)->get());
    }

    private function sociosActivos(Request $request)
    {
        $datos = $request->validate(['buscar' => ['nullable', 'string', 'max:100']]);
        $buscar = trim($datos['buscar'] ?? '');
        return Socio::select(['id', 'nombre_completo', 'rut', 'estado', 'fecha_ingreso'])->where('estado', 'activo')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->where('nombre_completo', 'like', '%'.$buscar.'%')->orWhere('rut', 'like', '%'.$buscar.'%')))
            ->orderBy('nombre_completo')->orderBy('id');
    }

    private function datosFinancieros(Request $request): array
    {
        $contexto = $this->contextoPeriodo($request);
        $filtros = $contexto['filtros'];
        $vinculos = ['reserva.grupo', 'solicitudInsumo', 'garantia.reserva.grupo', 'garantia.solicitudInsumo'];
        $ingresos = Ingreso::with([...$vinculos, 'registrador'])->vigentes()->whereDate('fecha_pago', '<=', $filtros['hasta'])->get();
        $egresos = Egreso::with('registrador')->vigentes()->whereDate('fecha_pago', '<=', $filtros['hasta'])->get();
        $devoluciones = Devolucion::with([...array_map(fn ($v) => 'ingreso.'.$v, $vinculos), 'registrador'])
            ->whereDate('fecha_devolucion', '<=', $filtros['hasta'])->get();

        $movimientos = collect();
        foreach ($ingresos as $ingreso) {
            $movimientos->push($this->filaMovimiento($ingreso, 'Ingreso', $ingreso->fecha_pago,
                Ingreso::CONCEPTOS[$ingreso->concepto] ?? $ingreso->concepto, $this->grupoDelIngreso($ingreso)));
        }
        foreach ($egresos as $egreso) {
            $movimientos->push($this->filaMovimiento($egreso, 'Egreso', $egreso->fecha_pago,
                Egreso::CONCEPTOS[$egreso->concepto] ?? $egreso->concepto, [null, 'Sin agrupación']));
        }
        foreach ($devoluciones as $devolucion) {
            $movimientos->push($this->filaMovimiento($devolucion, 'Devolución', $devolucion->fecha_devolucion,
                'Devolución de cuota #'.$devolucion->ingreso_id, $this->grupoDelIngreso($devolucion->ingreso)));
        }
        $movimientos = $movimientos->filter(fn ($fila) => $this->coincideGrupo($fila['grupo_id'], $filtros['grupo_id'] ?? null))
            ->sortBy([['fecha', 'asc'], ['tipo', 'asc'], ['id', 'asc']])->values();
        $anteriores = $movimientos->filter(fn ($fila) => $fila['fecha']->toDateString() < $filtros['desde']);
        $saldoInicial = (int) $anteriores->where('tipo', 'Ingreso')->sum('monto')
            - (int) $anteriores->where('tipo', 'Egreso')->sum('monto') - (int) $anteriores->where('tipo', 'Devolución')->sum('monto');
        $movimientos = $movimientos->filter(fn ($fila) => $fila['fecha']->toDateString() >= $filtros['desde'])->values();
        $desglose = $movimientos->where('tipo', 'Ingreso')->groupBy('concepto')->map(fn ($filas, $concepto) => [
            'concepto' => $concepto, 'cantidad' => $filas->count(), 'monto' => (int) $filas->sum('monto'),
        ])->sortByDesc('monto')->values();
        $totales = [
            'ingresos' => (int) $movimientos->where('tipo', 'Ingreso')->sum('monto'),
            'egresos' => (int) $movimientos->where('tipo', 'Egreso')->sum('monto'),
            'devoluciones' => (int) $movimientos->where('tipo', 'Devolución')->sum('monto'),
        ];
        $totales['neto'] = $totales['ingresos'] - $totales['egresos'] - $totales['devoluciones'];
        $saldos = ['inicial' => $saldoInicial, 'final' => $saldoInicial + $totales['neto']];

        return $contexto + compact('movimientos', 'totales', 'saldos', 'desglose');
    }

    private function contextoPeriodo(Request $request): array
    {
        $request->merge([
            'desde' => $request->input('desde', now()->startOfMonth()->toDateString()),
            'hasta' => $request->input('hasta', now()->endOfMonth()->toDateString()),
        ]);
        $filtros = $request->validate([
            'desde' => ['required', 'date_format:Y-m-d'],
            'hasta' => ['required', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'grupo_id' => ['nullable', Rule::when($request->input('grupo_id') !== 'sin_grupo', ['integer', 'exists:grupos,id'])],
        ]);
        $grupos = Grupo::orderBy('nombre')->get(['id', 'nombre']);
        $grupoNombre = empty($filtros['grupo_id']) ? 'Todas las agrupaciones'
            : ($filtros['grupo_id'] === 'sin_grupo' ? 'Sin agrupación' : $grupos->firstWhere('id', $filtros['grupo_id'])->nombre);
        return compact('filtros', 'grupos', 'grupoNombre') + ['emitidoEn' => now()];
    }

    private function datosGarantias(Request $request): array
    {
        $contexto = $this->contextoPeriodo($request);
        $filtros = $contexto['filtros'];
        $garantias = Garantia::with(['reserva.grupo', 'reserva.socio', 'solicitudInsumo'])
            ->where(fn ($q) => $q->whereDate('fecha_pago', '<=', $filtros['hasta'])
                ->orWhere(fn ($q) => $q->whereNull('fecha_pago')->whereDate('recibida_en', '<=', $filtros['hasta'])))
            ->orderByDesc('recibida_en')->get()
            ->filter(fn ($g) => $this->coincideGrupo($g->solicitudInsumo?->grupo_id ?? $g->reserva?->grupo_id, $filtros['grupo_id'] ?? null));
        $enPeriodo = fn ($fecha) => $fecha && $fecha->toDateString() >= $filtros['desde'] && $fecha->toDateString() <= $filtros['hasta'];
        $sinFecha = fn ($g) => ! $g->fecha_resolucion && in_array($g->estado, ['devuelta', 'retenida'], true);
        $enCustodia = fn ($g) => ! $sinFecha($g) && (! $g->fecha_resolucion || $g->fecha_resolucion->toDateString() > $filtros['hasta']);
        $sinFechaResolucion = $garantias->filter($sinFecha)->count();
        $resueltas = $garantias->filter(fn ($g) => $enPeriodo($g->fecha_resolucion));
        $totalesGarantias = [
            'recibidas' => (int) $garantias->filter(fn ($g) => $enPeriodo($g->fecha_pago ?? $g->recibida_en))->sum('monto'),
            'devueltas' => (int) $resueltas->sum('monto_devuelto'),
            'retenidas' => (int) $resueltas->sum('monto_retenido'),
            'custodia' => (int) $garantias->filter($enCustodia)->sum('monto'),
        ];
        $garantias = $garantias->filter(fn ($g) => $enPeriodo($g->fecha_pago ?? $g->recibida_en) || $enPeriodo($g->fecha_resolucion) || $enCustodia($g) || $sinFecha($g))->values();
        return $contexto + compact('garantias', 'totalesGarantias', 'sinFechaResolucion');
    }

    private function datosRecursos(Request $request): array
    {
        $contexto = $this->contextoPeriodo($request);
        $filtros = $contexto['filtros'];
        $reservas = Reserva::with(['grupo', 'socio'])->whereDate('inicio', '>=', $filtros['desde'])->whereDate('inicio', '<=', $filtros['hasta'])
            ->orderBy('inicio')->get()->filter(fn ($r) => $this->coincideGrupo($r->grupo_id, $filtros['grupo_id'] ?? null))->values();
        $prestamos = SolicitudInsumo::with('lineas')->whereDate('created_at', '>=', $filtros['desde'])->whereDate('created_at', '<=', $filtros['hasta'])
            ->orderByDesc('created_at')->get()->filter(fn ($s) => $this->coincideGrupo($s->grupo_id, $filtros['grupo_id'] ?? null))->values();
        $uso = [
            'reservas' => $reservas->count(),
            'horas' => $reservas->where('estado', 'confirmada')->sum(fn ($r) => max(0, $r->inicio->diffInMinutes($r->fin)) / 60),
            'prestamos' => $prestamos->count(),
            'atrasados' => $prestamos->filter(fn ($s) => $s->fecha_comprometida && $s->atrasado())->count(),
        ];
        return $contexto + compact('reservas', 'prestamos', 'uso');
    }

    private function grupoDelIngreso(Ingreso $ingreso): array
    {
        $solicitud = $ingreso->solicitudInsumo ?? $ingreso->garantia?->solicitudInsumo;
        if ($solicitud?->grupo_id) return [$solicitud->grupo_id, $solicitud->grupo_nombre ?? 'Agrupación #'.$solicitud->grupo_id];
        $reserva = $ingreso->reserva ?? $ingreso->garantia?->reserva;
        if ($reserva?->grupo_id) return [$reserva->grupo_id, $reserva->grupo->nombre];
        return [null, 'Sin agrupación'];
    }

    private function filaMovimiento($modelo, string $tipo, $fecha, string $concepto, array $grupo): array
    {
        return [
            'id' => $modelo->id, 'tipo' => $tipo, 'fecha' => $fecha, 'concepto' => $concepto,
            'grupo_id' => $grupo[0], 'grupo_nombre' => $grupo[1], 'monto' => (int) $modelo->monto,
            'autor' => $modelo->registrador?->name ?? 'Cuenta eliminada',
        ];
    }

    private function coincideGrupo($id, $filtro): bool
    {
        if ($filtro === null || $filtro === '') return true;
        return $filtro === 'sin_grupo' ? $id === null : (int) $id === (int) $filtro;
    }
}
