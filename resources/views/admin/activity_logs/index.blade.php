@extends('layouts.admin')

@section('title', 'Bitácora de Actividades')

@section('content')
<div>
    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="font-display text-2xl sm:text-[32px] font-bold text-[#0F2C59] leading-tight">Bitácora de Actividades</h1>
                <span class="tabular-kpi inline-flex items-center px-2.5 py-1 rounded-full bg-[#0F2C59]/8 text-[#0F2C59] text-[11px] font-semibold uppercase tracking-[0.06em] border border-[#0F2C59]/15">
                    {{ number_format($logs->total()) }} {{ $logs->total() === 1 ? 'registro' : 'registros' }}
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">Auditoría en tiempo real de las acciones críticas del sistema</p>
        </div>

        <a href="{{ route('admin.dashboard') }}"
           class="tactile-btn inline-flex items-center gap-1.5 h-10 px-4 bg-white border border-slate-200 text-[#0F2C59] rounded-lg hover:bg-slate-50 shadow-xs text-xs font-semibold self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Volver al Dashboard
        </a>
    </div>

    @if(isset($error) || session('error'))
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-800 text-sm font-medium flex items-center gap-3">
            <svg class="w-5 h-5 text-[#DC2626] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ $error ?? session('error') }}</span>
        </div>
    @endif

    {{-- Barra de Filtros --}}
    <form action="{{ route('admin.activity-logs.index') }}" method="GET" class="olympic-surface rounded-2xl p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em] mb-1.5">Usuario</label>
                <select name="user_id" onchange="this.form.submit()" class="olympic-input w-full px-3 text-sm text-slate-700 font-medium cursor-pointer">
                    <option value="">Cualquier usuario</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }} ({{ $user->username }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-3">
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em] mb-1.5">Acción</label>
                <select name="action" onchange="this.form.submit()" class="olympic-input w-full px-3 text-sm text-slate-700 font-medium cursor-pointer">
                    <option value="">Cualquier acción</option>
                    @foreach($actions as $action)
                        <option value="{{ $action }}" {{ request('action') == $action ? 'selected' : '' }}>
                            {{ ucfirst(str_replace('_', ' ', $action)) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-3">
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em] mb-1.5">Fecha</label>
                <input type="date" name="date" value="{{ request('date') }}" onchange="this.form.submit()"
                       class="olympic-input w-full px-3 text-sm text-slate-700 font-medium">
            </div>

            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="submit" class="tactile-btn flex-1 inline-flex items-center justify-center gap-1.5 h-10 px-4 bg-[#0F2C59] hover:bg-[#1a3e78] text-white rounded-lg text-xs font-semibold shadow-xs cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    Filtrar
                </button>
                @if(request()->anyFilled(['user_id', 'action', 'date']))
                    <a href="{{ route('admin.activity-logs.index') }}" title="Limpiar filtros"
                       class="tactile-btn inline-flex items-center justify-center h-10 w-10 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-bold">
                        ✕
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Tabla Ejecutiva de Bitácora --}}
    <div class="olympic-surface rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-[#F8FAFC] border-b border-slate-200/80">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em]">Usuario</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em]">Acción</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em]">Detalle</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em]">Fecha y Hora</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em]">Origen</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100/80">
                    @forelse($logs as $log)
                        @php
                            $badgeStyle = match(true) {
                                in_array($log->action, ['inicio_sesion', 'creacion_usuario', 'inscripcion_atleta', 'subida_planificacion', 'restauracion_atleta', 'restauracion_pago'])
                                    => ['bg' => 'bg-[#ECFDF5] text-[#065F46] border-emerald-200/70', 'dot' => 'bg-[#10B981]'],
                                in_array($log->action, ['login_fallido', 'eliminacion_usuario', 'eliminacion_atleta', 'eliminacion_planificacion', 'eliminacion_pago', 'eliminacion_permanente_atleta', 'eliminacion_permanente_pago'])
                                    => ['bg' => 'bg-rose-50 text-rose-800 border-rose-200/70', 'dot' => 'bg-[#DC2626]'],
                                in_array($log->action, ['venta_realizada', 'cambio_contrasena', 'reset_contrasena_ci'])
                                    => ['bg' => 'bg-blue-50 text-blue-800 border-blue-200/70', 'dot' => 'bg-[#2563EB]'],
                                default
                                    => ['bg' => 'bg-slate-100 text-slate-700 border-slate-200/70', 'dot' => 'bg-slate-400'],
                            };

                            $ua = (string) ($log->user_agent ?? '');
                            $browser = str_contains($ua, 'Edg') ? 'Edge'
                                : (str_contains($ua, 'Chrome') ? 'Chrome'
                                : (str_contains($ua, 'Firefox') ? 'Firefox'
                                : (str_contains($ua, 'Safari') ? 'Safari' : 'Web')));
                            $isMobile = str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone');
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-6 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="h-9 w-9 shrink-0 rounded-full bg-[#0F2C59]/8 border border-[#0F2C59]/10 flex items-center justify-center overflow-hidden">
                                        @if($log->user && $log->user->avatar)
                                            <img src="{{ $log->user->avatar_url ?? $log->user->avatar }}" class="h-9 w-9 object-cover" alt="{{ $log->user->name }}">
                                        @else
                                            <span class="text-xs font-bold text-[#0F2C59] uppercase">
                                                {{ mb_substr($log->user ? $log->user->name : 'S', 0, 1) }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-[#0F2C59] leading-tight">
                                            {{ $log->user ? $log->user->name : 'Sistema / Invitado' }}
                                        </div>
                                        <div class="text-xs text-slate-400 mt-0.5">
                                            {{ $log->user ? '@' . $log->user->username : 'Automático' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-6 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $badgeStyle['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $badgeStyle['dot'] }}"></span>
                                    {{ ucfirst(str_replace('_', ' ', $log->action)) }}
                                </span>
                            </td>

                            <td class="px-6 py-3.5">
                                <p class="text-sm text-slate-700 leading-snug max-w-md break-words">
                                    {{ $log->description }}
                                </p>
                            </td>

                            <td class="px-6 py-3.5 whitespace-nowrap">
                                <div class="tabular-kpi text-sm font-semibold text-slate-800">{{ $log->created_at->format('d/m/Y') }}</div>
                                <div class="tabular-kpi text-xs text-slate-400">{{ $log->created_at->format('H:i:s') }} · {{ $log->created_at->diffForHumans() }}</div>
                            </td>

                            <td class="px-6 py-3.5 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="tabular-kpi px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px] font-mono font-semibold">
                                        {{ $log->ip_address ?? '—' }}
                                    </span>
                                    <span class="text-[11px] text-slate-400 font-medium" title="{{ $ua }}">
                                        {{ $browser }}{{ $isMobile ? ' · Móvil' : ' · Escritorio' }}
                                    </span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </div>
                                    <p class="text-sm font-semibold text-slate-600">No se encontraron movimientos</p>
                                    <p class="text-xs text-slate-400 mt-0.5">Prueba cambiando los filtros o la fecha seleccionada</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Barra de Paginación Profesional (saltos de ±3 páginas + selector directo) --}}
        @if($logs->hasPages())
            @php
                $curr = $logs->currentPage();
                $last = $logs->lastPage();
                $prev3 = max(1, $curr - 3);
                $next3 = min($last, $curr + 3);
                $startPage = max(1, $curr - 1);
                $endPage = min($last, $curr + 1);
            @endphp
            <div class="px-6 py-4 bg-[#F8FAFC] border-t border-slate-200/80 flex flex-col lg:flex-row items-center justify-between gap-4">
                {{-- Resumen de rango --}}
                <div class="text-xs text-slate-500 tabular-kpi">
                    Mostrando <span class="font-semibold text-[#0F2C59]">{{ $logs->firstItem() }}–{{ $logs->lastItem() }}</span>
                    de <span class="font-semibold text-[#0F2C59]">{{ number_format($logs->total()) }}</span> movimientos
                </div>

                {{-- Controles de navegación unificados --}}
                <nav aria-label="Paginación de bitácora" class="flex flex-wrap items-center justify-center gap-1.5">
                    {{-- Retroceder 3 páginas --}}
                    <a href="{{ $curr > 1 ? $logs->url($prev3) : '#' }}"
                       aria-disabled="{{ $curr <= 1 ? 'true' : 'false' }}"
                       class="tactile-btn inline-flex items-center justify-center h-9 px-2.5 rounded-lg text-xs font-semibold border transition-colors {{ $curr > 1 ? 'bg-white border-slate-200 text-[#0F2C59] hover:border-[#2563EB] hover:text-[#2563EB]' : 'bg-slate-50 border-slate-200/60 text-slate-300 pointer-events-none' }}"
                       title="Retroceder 3 páginas">
                        « -3
                    </a>

                    {{-- Página anterior --}}
                    <a href="{{ $logs->previousPageUrl() ?? '#' }}"
                       aria-disabled="{{ $logs->onFirstPage() ? 'true' : 'false' }}"
                       class="tactile-btn inline-flex items-center justify-center h-9 w-9 rounded-lg border transition-colors {{ !$logs->onFirstPage() ? 'bg-white border-slate-200 text-[#0F2C59] hover:border-[#2563EB] hover:text-[#2563EB]' : 'bg-slate-50 border-slate-200/60 text-slate-300 pointer-events-none' }}"
                       title="Página anterior">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </a>

                    {{-- Primera página si está fuera de la ventana --}}
                    @if($startPage > 1)
                        <a href="{{ $logs->url(1) }}" class="tactile-btn tabular-kpi inline-flex items-center justify-center h-9 min-w-[36px] px-2.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:border-[#2563EB] hover:text-[#2563EB]">1</a>
                        @if($startPage > 2)
                            <span class="px-1 text-xs text-slate-400">…</span>
                        @endif
                    @endif

                    {{-- Ventana central de páginas --}}
                    @for($p = $startPage; $p <= $endPage; $p++)
                        @if($p === $curr)
                            <span aria-current="page" class="tabular-kpi inline-flex items-center justify-center h-9 min-w-[36px] px-2.5 rounded-lg text-xs font-bold bg-[#0F2C59] text-white shadow-xs">
                                {{ $p }}
                            </span>
                        @else
                            <a href="{{ $logs->url($p) }}" class="tactile-btn tabular-kpi inline-flex items-center justify-center h-9 min-w-[36px] px-2.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:border-[#2563EB] hover:text-[#2563EB]">
                                {{ $p }}
                            </a>
                        @endif
                    @endfor

                    {{-- Última página si está fuera de la ventana --}}
                    @if($endPage < $last)
                        @if($endPage < $last - 1)
                            <span class="px-1 text-xs text-slate-400">…</span>
                        @endif
                        <a href="{{ $logs->url($last) }}" class="tactile-btn tabular-kpi inline-flex items-center justify-center h-9 min-w-[36px] px-2.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:border-[#2563EB] hover:text-[#2563EB]">{{ $last }}</a>
                    @endif

                    {{-- Página siguiente --}}
                    <a href="{{ $logs->nextPageUrl() ?? '#' }}"
                       aria-disabled="{{ !$logs->hasMorePages() ? 'true' : 'false' }}"
                       class="tactile-btn inline-flex items-center justify-center h-9 w-9 rounded-lg border transition-colors {{ $logs->hasMorePages() ? 'bg-white border-slate-200 text-[#0F2C59] hover:border-[#2563EB] hover:text-[#2563EB]' : 'bg-slate-50 border-slate-200/60 text-slate-300 pointer-events-none' }}"
                       title="Página siguiente">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>

                    {{-- Avanzar 3 páginas --}}
                    <a href="{{ $curr < $last ? $logs->url($next3) : '#' }}"
                       aria-disabled="{{ $curr >= $last ? 'true' : 'false' }}"
                       class="tactile-btn inline-flex items-center justify-center h-9 px-2.5 rounded-lg text-xs font-semibold border transition-colors {{ $curr < $last ? 'bg-white border-slate-200 text-[#0F2C59] hover:border-[#2563EB] hover:text-[#2563EB]' : 'bg-slate-50 border-slate-200/60 text-slate-300 pointer-events-none' }}"
                       title="Avanzar 3 páginas">
                        +3 »
                    </a>
                </nav>

                {{-- Salto directo a página exacta --}}
                <form action="{{ route('admin.activity-logs.index') }}" method="GET" class="flex items-center gap-1.5">
                    @foreach(request()->except('page') as $k => $v)
                        @if(is_scalar($v) && $v !== '')
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endif
                    @endforeach
                    <label for="log-page-jump" class="text-xs font-medium text-slate-500">Ir a:</label>
                    <input id="log-page-jump" type="number" name="page" min="1" max="{{ $last }}" value="{{ $curr }}"
                           class="olympic-input !h-9 w-16 px-2 text-center text-xs font-semibold text-[#0F2C59] tabular-kpi">
                    <span class="text-xs text-slate-400 tabular-kpi">/ {{ $last }}</span>
                    <button type="submit" class="tactile-btn h-9 px-3 bg-[#0F2C59] hover:bg-[#1a3e78] text-white text-xs font-semibold rounded-lg cursor-pointer">
                        Ir
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
