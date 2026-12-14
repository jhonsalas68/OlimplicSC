<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    private function extractValidatedFilters(Request $request): array
    {
        $allowedRangos = ['mes_especifico', 'hoy', 'semana', 'mes', 'anio', 'personalizado', 'todos'];
        $rango = in_array($request->get('rango'), $allowedRangos, true) ? $request->get('rango') : 'mes';

        $allowedMetodos = ['todos', 'efectivo', 'qr', 'tarjeta'];
        $metodo = in_array($request->get('metodo'), $allowedMetodos, true) ? $request->get('metodo') : 'todos';

        $conceptoRaw = (string) $request->get('concepto', 'todos');
        $concepto = mb_substr($conceptoRaw, 0, 50);

        $monthRaw = (int) $request->get('month', now()->month);
        $selectedMonth = ($monthRaw >= 1 && $monthRaw <= 12) ? $monthRaw : now()->month;

        $yearRaw = (int) $request->get('year', now()->year);
        $selectedYear = ($yearRaw >= 2000 && $yearRaw <= 2100) ? $yearRaw : now()->year;

        $catRaw = $request->get('category_id', 'todas');
        $categoria = ($catRaw !== 'todas' && ctype_digit((string) $catRaw)) ? (int) $catRaw : 'todas';

        $desde = null;
        $hasta = null;
        if ($rango === 'personalizado' && $request->filled('desde') && $request->filled('hasta')) {
            try {
                $desde = Carbon::parse((string) $request->desde)->startOfDay();
                $hasta = Carbon::parse((string) $request->hasta)->endOfDay();
                if ($desde->gt($hasta)) {
                    [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
                }
            } catch (\Exception $e) {
                $rango = 'mes';
            }
        }

        return [
            'rango' => $rango,
            'metodo' => $metodo,
            'concepto' => $concepto,
            'month' => $selectedMonth,
            'year' => $selectedYear,
            'category_id' => $categoria,
            'desde' => $desde,
            'hasta' => $hasta,
        ];
    }

    private function buildFilteredQuery(array $f)
    {
        $query = \App\Models\Payment::query()->where('estado_pago', 'pagado');

        if ($f['rango'] === 'mes_especifico') {
            $query->whereYear('created_at', $f['year'])
                  ->whereMonth('created_at', $f['month']);
        } elseif ($f['rango'] === 'hoy') {
            $query->whereDate('created_at', now()->toDateString());
        } elseif ($f['rango'] === 'semana') {
            $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($f['rango'] === 'mes') {
            $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        } elseif ($f['rango'] === 'anio') {
            $query->whereBetween('created_at', [now()->startOfYear(), now()->endOfYear()]);
        } elseif ($f['rango'] === 'personalizado' && $f['desde'] && $f['hasta']) {
            $query->whereBetween('created_at', [$f['desde'], $f['hasta']]);
        }

        if ($f['metodo'] !== 'todos') {
            $query->where('metodo_pago', $f['metodo']);
        }

        if ($f['concepto'] !== 'todos') {
            $query->where('concepto', $f['concepto']);
        }

        if ($f['category_id'] !== 'todas') {
            $query->whereHas('athlete', fn($q) => $q->where('category_id', $f['category_id']));
        }

        return $query;
    }

    public function index(Request $request)
    {
        $f = $this->extractValidatedFilters($request);
        $rango = $f['rango'];
        $metodo = $f['metodo'];
        $selectedMonth = $f['month'];
        $selectedYear = $f['year'];

        $query = $this->buildFilteredQuery($f);
        
        // Optimización: Cálculos de totales en una sola consulta de base de datos (Ultra rápido)
        $totales = (clone $query)->selectRaw("
            SUM(CASE WHEN concepto = 'mensualidad' THEN monto ELSE 0 END) as mensualidades,
            SUM(CASE WHEN concepto != 'mensualidad' THEN monto ELSE 0 END) as articulos,
            SUM(CASE WHEN metodo_pago = 'efectivo' THEN monto ELSE 0 END) as efectivo,
            SUM(CASE WHEN metodo_pago = 'qr' THEN monto ELSE 0 END) as qr,
            SUM(CASE WHEN metodo_pago = 'tarjeta' THEN monto ELSE 0 END) as tarjeta
        ")->first();

        $ingresosMensualidades = $totales->mensualidades ?? 0;
        $ingresosArticulos = $totales->articulos ?? 0;
        
        $porMetodo = [
            'efectivo' => $totales->efectivo ?? 0,
            'qr' => $totales->qr ?? 0,
            'tarjeta' => $totales->tarjeta ?? 0,
        ];

        // Traemos los registros paginados para evitar cargar miles de filas en memoria
        $pagosFiltrados = $query->with(['athlete.category', 'cobrador'])->latest()->paginate(25)->withQueryString();

        $historialMeses = \App\Models\Payment::selectRaw('EXTRACT(YEAR FROM created_at) as anio, EXTRACT(MONTH FROM created_at) as mes, COUNT(*) as total_pagos, SUM(monto) as total_monto')
            ->where('estado_pago', 'pagado')
            ->groupBy('anio', 'mes')
            ->orderBy('anio', 'desc')
            ->orderBy('mes', 'desc')
            ->get();
        
        $stats = [
            'total_atletas' => \App\Models\Athlete::count(),
            'atletas_activos' => \App\Models\Athlete::where('habilitado_booleano', true)->count(),
            'por_categoria' => \App\Models\Category::withCount('athletes')->get(),
            
            'rango' => $rango,
            'month' => $selectedMonth,
            'year' => $selectedYear,
            'desde' => $request->desde,
            'hasta' => $request->hasta,
            'metodo' => $metodo,
            'ingresos_mensualidades' => $ingresosMensualidades,
            'ingresos_articulos' => $ingresosArticulos,
            'total_ingresos' => $ingresosMensualidades + $ingresosArticulos,
            'por_metodo' => $porMetodo,
            'pagos' => $pagosFiltrados,
            'historial_meses' => $historialMeses,
            'categories' => \App\Models\Category::all(),
        ];

        return view('admin.reports.index', compact('stats'));
    }

    public function exportExcel(Request $request)
    {
        $f = $this->extractValidatedFilters($request);
        $query = $this->buildFilteredQuery($f);
        $pagosFiltrados = $query->with(['athlete.category'])->latest()->get();

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\ReportExport($pagosFiltrados, $f['rango'], $f['metodo']),
            'Reporte_Financiero_' . now()->format('Y_m_d_H_i') . '.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $f = $this->extractValidatedFilters($request);
        $query = $this->buildFilteredQuery($f);
        $pagos = $query->with(['athlete', 'cobrador'])->latest()->get();

        $filtros = "Reporte: " . strtoupper($f['rango']) . ($f['metodo'] !== 'todos' ? " | Método: " . ucfirst($f['metodo']) : "");
        if ($f['rango'] === 'mes_especifico') {
            $filtros = "Mes: " . Carbon::create($f['year'], $f['month'])->translatedFormat('F Y');
        }

        $pdf = Pdf::loadView('admin.superadmin.pdf.pagos', compact('pagos', 'filtros'))
                  ->setPaper('a4', 'landscape');

        return $pdf->download('Reporte_OlimpicSC_' . now()->format('Ymd_His') . '.pdf');
    }

    private function buildCierreCajaData(Request $request): array
    {
        $fechaRaw = (string) $request->get('fecha', now()->toDateString());
        $fecha = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaRaw) ? $fechaRaw : now()->toDateString();

        $pagos = \App\Models\Payment::with(['athlete.category', 'cobrador'])
            ->where('estado_pago', 'pagado')
            ->whereDate('created_at', $fecha)
            ->orderBy('created_at', 'asc')
            ->get();

        $totalEfectivo = (float) $pagos->where('metodo_pago', 'efectivo')->sum('monto');
        $totalQr       = (float) $pagos->where('metodo_pago', 'qr')->sum('monto');
        $totalTarjeta  = (float) $pagos->where('metodo_pago', 'tarjeta')->sum('monto');
        $totalGeneral  = (float) $pagos->sum('monto');

        $transacciones = $pagos->map(fn($p) => $p->payment_group_id ?: ('single-' . $p->id))->unique()->count();

        $porCobrador = $pagos->groupBy(fn($p) => $p->cobrado_por ?: 0)->map(function ($grupo) {
            $cobrador = $grupo->first()->cobrador;
            return [
                'nombre'   => $cobrador ? trim("{$cobrador->name} {$cobrador->apellido_paterno}") : 'Sistema',
                'items'    => $grupo->count(),
                'efectivo' => (float) $grupo->where('metodo_pago', 'efectivo')->sum('monto'),
                'qr'       => (float) $grupo->where('metodo_pago', 'qr')->sum('monto'),
                'tarjeta'  => (float) $grupo->where('metodo_pago', 'tarjeta')->sum('monto'),
                'total'    => (float) $grupo->sum('monto'),
            ];
        })->values();

        return [
            'fecha'         => $fecha,
            'fecha_label'   => Carbon::createFromFormat('Y-m-d', $fecha)->translatedFormat('l, d \d\e F \d\e Y'),
            'pagos'         => $pagos,
            'total_general' => $totalGeneral,
            'total_efectivo'=> $totalEfectivo,
            'total_qr'      => $totalQr,
            'total_tarjeta' => $totalTarjeta,
            'transacciones' => $transacciones,
            'total_items'   => $pagos->count(),
            'por_cobrador'  => $porCobrador,
        ];
    }

    public function cierreCaja(Request $request)
    {
        $cierre = $this->buildCierreCajaData($request);
        return view('admin.reports.cierre_caja', compact('cierre'));
    }

    public function cierreCajaPdf(Request $request)
    {
        $cierre = $this->buildCierreCajaData($request);
        $pdf = Pdf::loadView('admin.reports.cierre_caja_pdf', compact('cierre'))
            ->setPaper('letter', 'portrait');

        return $pdf->download('Cierre_Caja_' . $cierre['fecha'] . '.pdf');
    }
}
