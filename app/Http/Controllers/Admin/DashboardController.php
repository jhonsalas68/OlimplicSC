<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\Payment;
use App\Models\Training;
use App\Models\User;
use App\Models\Category;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $totalAtletas = Athlete::count();
        
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';

        $recaudacionMes = Payment::where(function ($q) use ($likeOp) {
            $q->where('mes_correspondiente', $likeOp, now()->format('Y-m') . '%')
              ->orWhereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        })->where('estado_pago', 'pagado')->sum('monto');
        
        $totalEntrenamientos = Training::count();
        
        $usuariosInactivos = User::where('is_active', false)->count();

        // 1. Recaudación histórica de los últimos 6 meses (en 1 sola consulta agrupada)
        $inicio6Meses = now()->subMonths(5)->startOfMonth();
        $monthExpr = $driver === 'pgsql'
            ? "TO_CHAR(created_at, 'YYYY-MM')"
            : "strftime('%Y-%m', created_at)";

        $totalesPorMes = Payment::where('estado_pago', 'pagado')
            ->where('created_at', '>=', $inicio6Meses)
            ->selectRaw("{$monthExpr} as ym, SUM(monto) as total")
            ->groupByRaw($monthExpr)
            ->pluck('total', 'ym');

        $meses = [];
        $recaudaciones = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $meses[] = $date->translatedFormat('F Y');
            $recaudaciones[] = (float) ($totalesPorMes[$date->format('Y-m')] ?? 0);
        }

        // 2. Distribución de atletas por categoría
        $categorias = Category::withCount('athletes')->get();
        $categoriasLabels = $categorias->pluck('nombre')->toArray();
        $categoriasCounts = $categorias->pluck('athletes_count')->toArray();

        // 3. Estatus de mensualidades (Al Día vs Debe)
        $hoy = now()->toDateString();
        $atletasAlDia = Athlete::where('fecha_vencimiento_habilitacion', '>=', $hoy)->count();
        $atletasDeudores = Athlete::where(function($q) use ($hoy) {
            $q->where('fecha_vencimiento_habilitacion', '<', $hoy)
              ->orWhereNull('fecha_vencimiento_habilitacion');
        })->count();

        // 4. Actividad reciente (Últimos 5 pagos procesados)
        $ultimosPagos = Payment::with('athlete')
            ->where('estado_pago', 'pagado')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // 5. Próximos cumpleaños (hoy y siguientes 30 días, aviso discreto)
        $today = now()->startOfDay();
        $proximosCumpleanos = Athlete::with('category')
            ->whereNotNull('fecha_nacimiento')
            ->get(['id', 'nombre', 'apellido_paterno', 'fecha_nacimiento', 'category_id', 'foto', 'telefono', 'telefono_padre'])
            ->map(function (Athlete $a) use ($today) {
                $dob = \Carbon\Carbon::parse($a->fecha_nacimiento);
                $year = $today->year;
                $day = ($dob->month === 2 && $dob->day === 29 && !checkdate(2, 29, $year)) ? 28 : $dob->day;
                $next = \Carbon\Carbon::create($year, $dob->month, $day)->startOfDay();
                if ($next->lt($today)) {
                    $year++;
                    $day = ($dob->month === 2 && $dob->day === 29 && !checkdate(2, 29, $year)) ? 28 : $dob->day;
                    $next = \Carbon\Carbon::create($year, $dob->month, $day)->startOfDay();
                }
                $dias = (int) $today->diffInDays($next, false);
                $rawPhone = $a->telefono ?: $a->telefono_padre;
                $digits = preg_replace('/\D+/', '', (string) $rawPhone);
                $waPhone = strlen($digits) >= 7 ? (str_starts_with($digits, '591') ? $digits : '591' . $digits) : null;
                return [
                    'id' => $a->id,
                    'nombre' => trim("{$a->nombre} {$a->apellido_paterno}"),
                    'primer_nombre' => trim((string) $a->nombre),
                    'iniciales' => strtoupper(mb_substr((string) $a->nombre, 0, 1) . mb_substr((string) $a->apellido_paterno, 0, 1)),
                    'foto' => $a->foto,
                    'categoria' => $a->category->nombre ?? 'Sin categoría',
                    'cumple_anios' => $year - $dob->year,
                    'fecha' => $next->translatedFormat('d M'),
                    'dias' => $dias,
                    'wa_phone' => $waPhone,
                ];
            })
            ->filter(fn($item) => $item['dias'] >= 0 && $item['dias'] <= 30)
            ->sortBy('dias')
            ->take(6)
            ->values();

        return view('admin.dashboard', compact(
            'totalAtletas', 
            'recaudacionMes', 
            'totalEntrenamientos', 
            'usuariosInactivos',
            'meses',
            'recaudaciones',
            'categoriasLabels',
            'categoriasCounts',
            'atletasAlDia',
            'atletasDeudores',
            'ultimosPagos',
            'proximosCumpleanos'
        ));
    }
}
