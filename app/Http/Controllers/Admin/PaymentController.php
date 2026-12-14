<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PaymentExport;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $isSqlite = \DB::connection()->getDriverName() === 'sqlite';
        $aggFunc = $isSqlite ? 'GROUP_CONCAT(concepto, ", ")' : 'STRING_AGG(concepto, \', \')';
        $descFunc = $isSqlite ? 'GROUP_CONCAT(COALESCE(descripcion, ""), " | ")' : 'STRING_AGG(COALESCE(descripcion, \'\'), \' | \')';
        $groupExpr = $isSqlite ? 'COALESCE(payment_group_id, id)' : 'COALESCE(CAST(payment_group_id AS varchar), CAST(id AS varchar))';

        $query = Payment::query()
            ->selectRaw("
                MIN(id) as id,
                MAX(CAST(payment_group_id AS varchar)) as payment_group_id,
                MAX(athlete_id) as athlete_id,
                SUM(monto) as monto,
                MAX(mes_correspondiente) as mes_correspondiente,
                MAX(estado_pago) as estado_pago,
                {$aggFunc} as concepto,
                {$descFunc} as descripcion,
                MAX(cobrado_por) as cobrado_por,
                MAX(metodo_pago) as metodo_pago,
                MAX(whatsapp_number) as whatsapp_number,
                MAX(created_at) as created_at
            ")
            ->with(['athlete.category', 'cobrador'])
            ->groupByRaw($groupExpr);

        // Filtro por mes (default: mes actual)
        $mes = $request->get('mes', now()->format('Y-m'));
        if ($mes) {
            $query->where(function($q) use ($mes) {
                $q->where('mes_correspondiente', 'ilike', $mes . '%')
                  ->orWhereBetween('created_at', [
                      \Carbon\Carbon::createFromFormat('Y-m', $mes)->startOfMonth(),
                      \Carbon\Carbon::createFromFormat('Y-m', $mes)->endOfMonth(),
                  ]);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('athlete', fn($q) =>
                $q->where(function($sub) use ($search) {
                    $sub->where('nombre', 'ilike', "%$search%")
                        ->orWhere('apellido_paterno', 'ilike', "%$search%")
                        ->orWhere('apellido_materno', 'ilike', "%$search%")
                        ->orWhere('ci', 'ilike', "%$search%")
                        ->orWhereRaw("CONCAT(nombre, ' ', apellido_paterno, ' ', COALESCE(apellido_materno,'')) ILIKE ?", ["%$search%"]);
                })
            );
        }

        if ($request->filled('metodo')) {
            $query->where('metodo_pago', $request->metodo);
        }

        if ($request->filled('concepto')) {
            $query->where('concepto', $request->concepto);
        }

        if ($request->filled('estado_pago')) {
            $query->where('estado_pago', $request->estado_pago);
        }

        if ($request->filled('category_id')) {
            $query->whereHas('athlete', fn($q) => $q->where('category_id', $request->category_id));
        }

        $payments = $query->orderByRaw('MAX(created_at) DESC')->paginate(15);
        $categories = \App\Models\Category::all();
        return view('admin.payments.index', compact('payments', 'categories'));
    }

    public function exportPdf(Request $request)
    {
        $isSqlite = \DB::connection()->getDriverName() === 'sqlite';
        $aggFunc = $isSqlite ? 'GROUP_CONCAT(concepto, ", ")' : 'STRING_AGG(concepto, \', \')';
        $descFunc = $isSqlite ? 'GROUP_CONCAT(COALESCE(descripcion, ""), " | ")' : 'STRING_AGG(COALESCE(descripcion, \'\'), \' | \')';
        $groupExpr = $isSqlite ? 'COALESCE(payment_group_id, id)' : 'COALESCE(CAST(payment_group_id AS varchar), CAST(id AS varchar))';

        $query = Payment::query()
            ->selectRaw("
                MIN(id) as id,
                MAX(CAST(payment_group_id AS varchar)) as payment_group_id,
                MAX(athlete_id) as athlete_id,
                SUM(monto) as monto,
                MAX(mes_correspondiente) as mes_correspondiente,
                MAX(estado_pago) as estado_pago,
                {$aggFunc} as concepto,
                {$descFunc} as descripcion,
                MAX(cobrado_por) as cobrado_por,
                MAX(metodo_pago) as metodo_pago,
                MAX(whatsapp_number) as whatsapp_number,
                MAX(created_at) as created_at
            ")
            ->with(['athlete', 'cobrador'])
            ->groupByRaw($groupExpr);

        $this->applyFilters($query, $request);
        $pagos   = $query->orderByRaw('MAX(created_at) DESC')->get();
        $filtros = $this->filtrosLabel($request);

        $pdf = Pdf::loadView('admin.superadmin.pdf.pagos', compact('pagos', 'filtros'))
                  ->setPaper('a4', 'landscape');
        return $pdf->download('pagos_' . now()->format('Y-m-d') . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $isSqlite = \DB::connection()->getDriverName() === 'sqlite';
        $aggFunc = $isSqlite ? 'GROUP_CONCAT(concepto, ", ")' : 'STRING_AGG(concepto, \', \')';
        $descFunc = $isSqlite ? 'GROUP_CONCAT(COALESCE(descripcion, ""), " | ")' : 'STRING_AGG(COALESCE(descripcion, \'\'), \' | \')';
        $groupExpr = $isSqlite ? 'COALESCE(payment_group_id, id)' : 'COALESCE(CAST(payment_group_id AS varchar), CAST(id AS varchar))';

        $query = Payment::query()
            ->selectRaw("
                MIN(id) as id,
                MAX(CAST(payment_group_id AS varchar)) as payment_group_id,
                MAX(athlete_id) as athlete_id,
                SUM(monto) as monto,
                MAX(mes_correspondiente) as mes_correspondiente,
                MAX(estado_pago) as estado_pago,
                {$aggFunc} as concepto,
                {$descFunc} as descripcion,
                MAX(cobrado_por) as cobrado_por,
                MAX(metodo_pago) as metodo_pago,
                MAX(whatsapp_number) as whatsapp_number,
                MAX(created_at) as created_at
            ")
            ->with(['athlete', 'cobrador'])
            ->groupByRaw($groupExpr);

        $this->applyFilters($query, $request);
        $pagos = $query->orderByRaw('MAX(created_at) DESC')->get();

        return Excel::download(
            new PaymentExport($pagos),
            'pagos_' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    private function applyFilters($query, Request $request): void
    {
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';

        $mes = $request->has('mes') ? $request->get('mes') : now()->format('Y-m');
        if ($mes && preg_match('/^\d{4}-\d{2}$/', (string) $mes)) {
            $start = \Carbon\Carbon::createFromFormat('Y-m', $mes)->startOfMonth();
            $end   = \Carbon\Carbon::createFromFormat('Y-m', $mes)->endOfMonth();
            $query->where(fn($q) =>
                $q->where('mes_correspondiente', $likeOp, $mes . '%')
                  ->orWhereBetween('created_at', [$start, $end])
            );
        }
        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->whereHas('athlete', fn($q) =>
                $q->where(function ($sub) use ($s, $likeOp, $driver) {
                    $sub->where('nombre', $likeOp, "%$s%")
                        ->orWhere('apellido_paterno', $likeOp, "%$s%")
                        ->orWhere('apellido_materno', $likeOp, "%$s%")
                        ->orWhere('ci', $likeOp, "%$s%");
                    if ($driver === 'pgsql') {
                        $sub->orWhereRaw("CONCAT(nombre, ' ', apellido_paterno, ' ', COALESCE(apellido_materno,'')) ILIKE ?", ["%$s%"]);
                    }
                })
            );
        }
        if ($request->filled('metodo'))  $query->where('metodo_pago', $request->metodo);
        if ($request->filled('concepto')) $query->where('concepto', $request->concepto);
        if ($request->filled('estado_pago')) $query->where('estado_pago', $request->estado_pago);
        if ($request->filled('category_id')) {
            $query->whereHas('athlete', fn($q) => $q->where('category_id', $request->category_id));
        }
    }

    private function filtrosLabel(Request $request): string
    {
        $parts = [];
        if ($request->filled('mes') && preg_match('/^\d{4}-\d{2}$/', (string) $request->mes)) {
            try {
                $parts[] = \Carbon\Carbon::createFromFormat('Y-m', $request->mes)->translatedFormat('F Y');
            } catch (\Exception $e) {
                // Ignorar formato de mes inválido
            }
        }
        if ($request->filled('metodo'))   $parts[] = ucfirst((string) $request->metodo);
        if ($request->filled('concepto')) $parts[] = $request->concepto === 'mensualidad' ? 'Mensualidad' : 'Artículo Deportivo';
        return implode(' · ', $parts) ?: 'Todos los registros';
    }

    public function destroy(Payment $payment)
    {
        $payment->loadMissing('athlete');
        $athleteName = trim(($payment->athlete->nombre ?? '') . ' ' . ($payment->athlete->apellido_paterno ?? ''));

        if ($payment->payment_group_id) {
            $groupId = $payment->payment_group_id;
            $groupPayments = Payment::where('payment_group_id', $groupId)->get();
            $totalMonto = $groupPayments->sum('monto');
            $count = $groupPayments->count();

            Payment::where('payment_group_id', $groupId)->delete();

            \App\Services\ActivityLogger::log(
                'eliminacion_pago',
                "Transacción grupal eliminada ({$count} ítems, Bs. " . number_format($totalMonto, 2) . ") de {$athleteName}.",
                null,
                ['payment_group_id' => $groupId, 'monto' => $totalMonto, 'items' => $count]
            );
        } else {
            $meta = ['payment_id' => $payment->id, 'monto' => $payment->monto, 'concepto' => $payment->concepto];
            $payment->delete();

            \App\Services\ActivityLogger::log(
                'eliminacion_pago',
                "Pago eliminado (Bs. " . number_format($meta['monto'], 2) . ", {$meta['concepto']}) de {$athleteName}.",
                null,
                $meta
            );
        }

        return redirect()->route('payments.index')->with('success', 'Transacción eliminada.');
    }
}
