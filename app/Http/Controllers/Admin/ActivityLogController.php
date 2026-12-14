<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = ActivityLog::with('user:id,name,username,avatar')
                ->latest('created_at');

            // Filtro por usuario (solo entero positivo)
            if ($request->filled('user_id') && ctype_digit((string) $request->user_id)) {
                $query->where('user_id', (int) $request->user_id);
            }

            // Filtro por acción
            if ($request->filled('action') && is_string($request->action)) {
                $query->where('action', mb_substr($request->action, 0, 100));
            }

            // Filtro por fecha (formato YYYY-MM-DD válido)
            if ($request->filled('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date)) {
                $query->whereDate('created_at', $request->date);
            }

            // 10 movimientos por página con paginación completa (permite saltar de a 3 o ir a cualquier página)
            $logs = $query->paginate(10)->withQueryString();

            $users = Cache::remember('activity_logs_filter_users', 60, function () {
                return User::select('id', 'name', 'username')->whereHas('logs')->orderBy('name')->get();
            });
            $actions = Cache::remember('activity_logs_filter_actions', 60, function () {
                return ActivityLog::select('action')->distinct()->orderBy('action')->pluck('action');
            });

            return view('admin.activity_logs.index', compact('logs', 'users', 'actions'));
        } catch (\Exception $e) {
            // Si la tabla no existe o hay error, mostrar una vista vacía o con error amigable
            if (str_contains($e->getMessage(), 'Relation "activity_logs" does not exist') || 
                str_contains($e->getMessage(), 'Table \'activity_logs\' doesn\'t exist')) {
                return view('admin.activity_logs.index', [
                    'logs' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10),
                    'users' => collect(),
                    'actions' => collect(),
                    'error' => 'La tabla de bitácora no existe. Por favor, ejecuta las migraciones: php artisan migrate'
                ]);
            }
            throw $e; // Re-lanzar si es otro tipo de error
        }
    }
}
