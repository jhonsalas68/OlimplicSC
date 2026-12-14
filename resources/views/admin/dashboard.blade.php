@extends('layouts.admin')

@section('title', 'Vista General')

@section('content')
<!-- Header Section -->
<div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h1 class="font-display text-2xl sm:text-[32px] font-bold text-[#0F2C59] leading-tight">¡Hola, {{ auth()->user()->name }}!</h1>
        <p class="text-sm text-slate-500 mt-1">Aquí tienes el resumen del estado actual de tu club deportivo.</p>
    </div>
    <div class="olympic-surface text-xs text-slate-500 font-semibold px-4 py-2 rounded-full self-start md:self-auto flex items-center gap-2 tabular-kpi">
        <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
        Actualizado: Hoy, {{ now()->format('H:i') }}
    </div>
</div>

<!-- Stat Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    
    <!-- Total Atletas -->
    <a href="{{ route('athletes.index') }}" class="tactile-card olympic-surface p-6 rounded-2xl flex items-center justify-between group">
        <div>
            <span class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em]">Total Atletas</span>
            <span class="tabular-kpi block text-[32px] font-bold text-[#0F2C59] mt-2 leading-none">{{ $totalAtletas }}</span>
            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#2563EB] bg-blue-50 px-2.5 py-0.5 rounded-full mt-3">
                Atletas inscritos
            </span>
        </div>
        <div class="w-12 h-12 bg-[#0F2C59] text-white rounded-xl flex items-center justify-center group-hover:bg-[#2563EB] transition-colors shrink-0">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </div>
    </a>

    <!-- Recaudación Mes -->
    <a href="{{ route('admin.reports.index') }}" class="tactile-card olympic-surface p-6 rounded-2xl flex items-center justify-between group">
        <div>
            <span class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em]">Recaudación ({{ now()->translatedFormat('F') }})</span>
            <span class="tabular-kpi block text-2xl font-bold text-[#0F2C59] mt-2 leading-none">Bs. {{ number_format($recaudacionMes, 2) }}</span>
            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#065F46] bg-[#ECFDF5] px-2.5 py-0.5 rounded-full mt-3">
                <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>
                Recabado este mes
            </span>
        </div>
        <div class="w-12 h-12 bg-[#ECFDF5] text-[#10B981] rounded-xl flex items-center justify-center group-hover:bg-[#10B981] group-hover:text-white transition-colors shrink-0">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
    </a>

    <!-- Entrenamientos -->
    <a href="{{ route('trainings.index') }}" class="tactile-card olympic-surface p-6 rounded-2xl flex items-center justify-between group">
        <div>
            <span class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em]">Entrenamientos</span>
            <span class="tabular-kpi block text-[32px] font-bold text-[#0F2C59] mt-2 leading-none">{{ $totalEntrenamientos }}</span>
            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-700 bg-indigo-50 px-2.5 py-0.5 rounded-full mt-3">
                Planificaciones
            </span>
        </div>
        <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center group-hover:bg-indigo-600 group-hover:text-white transition-colors shrink-0">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        </div>
    </a>

    <!-- Usuarios Inactivos -->
    <div class="tactile-card olympic-surface p-6 rounded-2xl flex items-center justify-between group">
        <div>
            <span class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em]">Usuarios Inactivos</span>
            <span class="tabular-kpi block text-[32px] font-bold text-[#0F2C59] mt-2 leading-none">{{ $usuariosInactivos }}</span>
            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-full mt-3">
                Requieren revisión
            </span>
        </div>
        <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center group-hover:bg-amber-500 group-hover:text-white transition-colors shrink-0">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
    </div>
</div>

<!-- Charts Section Row 1 -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    
    <!-- Tendencia de Recaudación (Línea/Área) -->
    <div class="lg:col-span-2 olympic-surface p-6 rounded-2xl relative overflow-hidden">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h3 class="font-display text-sm font-bold text-[#0F2C59] uppercase tracking-[0.06em]">Flujo de Caja Histórico</h3>
                <p class="text-xs text-slate-500 mt-0.5">Recaudación mensual total de los últimos 6 meses</p>
            </div>
            <span class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#0F2C59] bg-slate-100 px-3 py-1 rounded-full">Moneda: Bs.</span>
        </div>
        <div class="h-[300px] w-full">
            <canvas id="recaudacionChart"></canvas>
        </div>
    </div>

    <!-- Estatus Administrativo (Dona) -->
    <div class="olympic-surface p-6 rounded-2xl relative overflow-hidden flex flex-col justify-between">
        <div class="mb-4">
            <h3 class="font-display text-sm font-bold text-[#0F2C59] uppercase tracking-[0.06em]">Estatus de Mensualidades</h3>
            <p class="text-xs text-slate-500 mt-0.5">Proporción de alumnos Al Día vs Deudores (Debe)</p>
        </div>
        <div class="h-[220px] w-full relative flex items-center justify-center">
            <canvas id="mensualidadChart"></canvas>
            @if($atletasAlDia == 0 && $atletasDeudores == 0)
                <div class="absolute inset-0 flex items-center justify-center text-slate-300 text-xs italic bg-white/90">Sin datos de atletas</div>
            @endif
        </div>
        <div class="flex justify-around items-center mt-4 pt-4 border-t border-slate-100 text-center font-semibold">
            <div>
                <span class="inline-block w-2.5 h-2.5 rounded-full bg-[#10B981] mr-1.5"></span>
                <span class="text-xs text-slate-500">Al Día: <span class="tabular-kpi text-[#0F2C59] font-bold">{{ $atletasAlDia }}</span></span>
            </div>
            <div>
                <span class="inline-block w-2.5 h-2.5 rounded-full bg-[#DC2626] mr-1.5"></span>
                <span class="text-xs text-slate-500">Debe: <span class="tabular-kpi text-[#0F2C59] font-bold">{{ $atletasDeudores }}</span></span>
            </div>
        </div>
    </div>

</div>

<!-- Row 2 -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    
    <!-- Atletas por Categorías (Barras) -->
    <div class="olympic-surface p-6 rounded-2xl relative overflow-hidden">
        <div class="mb-5">
            <h3 class="font-display text-sm font-bold text-[#0F2C59] uppercase tracking-[0.06em]">Atletas por Categorías</h3>
            <p class="text-xs text-slate-500 mt-0.5">Cantidad de deportistas registrados en cada categoría del club</p>
        </div>
        <div class="h-[280px] w-full">
            <canvas id="categoriasChart"></canvas>
            @if(empty($categoriasCounts) || array_sum($categoriasCounts) == 0)
                <div class="absolute inset-0 flex items-center justify-center text-slate-300 text-xs italic bg-white/90">Registra categorías y atletas para graficar</div>
            @endif
        </div>
    </div>

    <!-- Actividad Reciente (Pagos Reales) -->
    <div class="olympic-surface p-6 rounded-2xl relative overflow-hidden flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-display text-sm font-bold text-[#0F2C59] uppercase tracking-[0.06em]">Últimas Transacciones</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Últimos cobros registrados y aprobados en el sistema</p>
                </div>
                <a href="{{ route('payments.index') }}" class="text-xs font-semibold text-[#2563EB] hover:text-[#0F2C59] transition-colors">Ver Todo →</a>
            </div>
            
            <div class="space-y-4">
                @forelse($ultimosPagos as $pago)
                    <div class="flex items-center justify-between p-3 bg-slate-50 rounded-2xl border border-slate-100 hover:border-blue-100 transition-colors">
                        <div class="flex items-center gap-3">
                            <!-- Avatar circular de iniciales -->
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center font-bold text-xs shadow-sm">
                                {{ strtoupper(substr($pago->athlete->nombre ?? 'P', 0, 1) . substr($pago->athlete->apellido_paterno ?? '', 0, 1)) }}
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-800">{{ $pago->athlete->nombre ?? 'N/A' }} {{ $pago->athlete->apellido_paterno ?? '' }}</h4>
                                <p class="text-[9px] font-black text-slate-400 uppercase tracking-wider mt-0.5">
                                    {{ $pago->concepto }} 
                                    @if($pago->mes_correspondiente)
                                        <span class="text-[8px] font-normal lowercase">({{ $pago->mes_correspondiente }})</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="block text-xs font-black text-slate-800">Bs. {{ number_format($pago->monto, 2) }}</span>
                            <span class="block text-[8px] text-slate-400 mt-0.5">{{ $pago->created_at->format('d/m/Y') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center py-12 text-slate-300">
                        <svg class="w-12 h-12 mb-2 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <p class="text-xs italic">Aún no se han registrado cobros.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

</div>

{{-- Recuadro festivo y discreto de próximos cumpleaños (próximos 30 días) --}}
<div class="mt-8 relative overflow-hidden rounded-[2rem] border border-amber-200/70 bg-gradient-to-r from-amber-50/90 via-white to-rose-50/80 p-6 shadow-xl shadow-slate-200/40">
    {{-- Decoración sutil de confeti/estrellas --}}
    <div class="pointer-events-none absolute -right-4 -top-4 h-28 w-28 rounded-full bg-gradient-to-br from-amber-200/35 to-rose-200/35 blur-2xl"></div>
    <div class="pointer-events-none absolute right-6 top-3 flex items-center gap-2 opacity-40 select-none text-lg">
        <span>✨</span><span>🎈</span><span>🎊</span>
    </div>

    <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-amber-400 to-rose-500 text-white flex items-center justify-center text-lg shadow-md shadow-amber-200">
                🎂
            </div>
            <div>
                <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                    Próximos Cumpleaños
                </h3>
                <p class="text-xs text-slate-500">Celebraciones del club en los próximos 30 días</p>
            </div>
        </div>
        <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold text-amber-800 bg-amber-100/80 border border-amber-200 px-3 py-1 rounded-full self-start sm:self-auto shadow-sm">
            🎉 {{ $proximosCumpleanos->count() }} {{ $proximosCumpleanos->count() === 1 ? 'cumpleañero' : 'cumpleañeros' }}
        </span>
    </div>

    @if($proximosCumpleanos->isNotEmpty())
        <div class="relative z-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            @foreach($proximosCumpleanos as $c)
                @php
                    $fotoUrl = $c['foto'] ? (str_starts_with($c['foto'], 'http') ? $c['foto'] : asset('storage/' . $c['foto'])) : null;
                    $waFelicitacion = "¡Feliz cumpleaños {$c['primer_nombre']}! 🎂🎉 Todo el equipo de Olympic SC te desea un excelente día en tus {$c['cumple_anios']} años. ¡A seguir brillando en la cancha! 🏐✨";
                @endphp
                <div class="group flex items-center justify-between gap-3 p-3.5 rounded-2xl border transition-all duration-200 {{ $c['dias'] === 0 ? 'bg-gradient-to-r from-amber-50 to-rose-50 border-amber-300 shadow-md shadow-amber-100/70' : 'bg-white/95 border-slate-100 hover:border-amber-200 hover:shadow-md hover:shadow-amber-100/40' }}">
                    <a href="{{ route('athletes.show', $c['id']) }}" class="flex items-center gap-3 min-w-0 flex-1">
                        <div class="relative shrink-0">
                            @if($fotoUrl)
                                <img src="{{ $fotoUrl }}" alt="{{ $c['nombre'] }}" class="w-11 h-11 rounded-2xl object-cover ring-2 {{ $c['dias'] === 0 ? 'ring-amber-400' : 'ring-amber-100' }} shadow-sm">
                            @else
                                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-amber-400 via-orange-400 to-rose-500 text-white flex items-center justify-center font-black text-xs shadow-sm">
                                    {{ $c['iniciales'] }}
                                </div>
                            @endif
                            <span class="absolute -bottom-1 -right-1 text-xs leading-none bg-white rounded-full p-0.5 shadow-sm">
                                {{ $c['dias'] === 0 ? '🎉' : '🎂' }}
                            </span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-800 capitalize truncate group-hover:text-blue-700 transition-colors">{{ $c['nombre'] }}</p>
                            <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-[10px] font-bold">{{ $c['categoria'] }}</span>
                                <span class="text-[11px] font-semibold text-slate-600">Cumple <strong class="text-rose-600">{{ $c['cumple_anios'] }} años</strong></span>
                            </div>
                        </div>
                    </a>

                    <div class="shrink-0 flex flex-col items-end gap-1.5">
                        @if($c['dias'] === 0)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-gradient-to-r from-amber-500 to-rose-500 text-white text-[10px] font-black uppercase shadow-sm">
                                🎉 ¡Hoy!
                            </span>
                        @elseif($c['dias'] === 1)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-extrabold">
                                🎈 Mañana
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100/80 text-amber-800 text-[10px] font-extrabold">
                                En {{ $c['dias'] }} días
                            </span>
                        @endif
                        <div class="flex items-center gap-1.5">
                            <span class="text-[10px] font-bold text-slate-400 uppercase">{{ $c['fecha'] }}</span>
                            @if($c['wa_phone'])
                                <a href="https://wa.me/{{ $c['wa_phone'] }}?text={{ urlencode($waFelicitacion) }}"
                                   target="_blank" rel="noopener noreferrer"
                                   title="Enviar felicitación por WhatsApp"
                                   class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white border border-emerald-200 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
                                        <path d="M12 0C5.373 0 0 5.373 0 12c0 2.123.554 4.118 1.528 5.855L.057 23.882l6.186-1.443A11.945 11.945 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.818a9.818 9.818 0 01-5.006-1.371l-.36-.214-3.724.868.936-3.42-.235-.372A9.818 9.818 0 1112 21.818z"/>
                                    </svg>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="relative z-10 text-xs text-slate-400 italic py-1">No hay atletas con cumpleaños en los próximos 30 días.</p>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
<script>
function initDashboardCharts() {
    // 1. Chart: Recaudación Histórica (Líneas con Área)
    const ctxRecaudacion = document.getElementById('recaudacionChart');
    if (ctxRecaudacion) {
        const existing = Chart.getChart(ctxRecaudacion);
        if (existing) {
            existing.destroy();
        }

        const months = @json($meses);
        const amounts = @json($recaudaciones);
        
        // Crear gradiente para el relleno
        const canvasCtx = ctxRecaudacion.getContext('2d');
        const gradient = canvasCtx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(59, 130, 246, 0.4)');
        gradient.addColorStop(1, 'rgba(59, 130, 246, 0.0)');

        new Chart(ctxRecaudacion, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Ingresos Mensuales',
                    data: amounts,
                    borderColor: '#2563eb',
                    borderWidth: 3.5,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#2563eb',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        padding: 12,
                        backgroundColor: '#0f172a',
                        titleFont: { size: 11, weight: 'bold' },
                        bodyFont: { size: 12 },
                        callbacks: {
                            label: function(context) {
                                return ' Recibido: Bs. ' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { borderDash: [5, 5], color: '#f1f5f9' },
                        ticks: {
                            color: '#64748b',
                            font: { size: 10, weight: '500' },
                            callback: function(val) { return 'Bs. ' + val; }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', font: { size: 10, weight: '500' } }
                    }
                }
            }
        });
    }

    // 2. Chart: Mensualidad Al Día vs Debe (Dona)
    const ctxMensualidad = document.getElementById('mensualidadChart');
    if (ctxMensualidad) {
        const existing = Chart.getChart(ctxMensualidad);
        if (existing) {
            existing.destroy();
        }

        new Chart(ctxMensualidad, {
            type: 'doughnut',
            data: {
                labels: ['Al Día', 'Debe'],
                datasets: [{
                    data: [{{ $atletasAlDia }}, {{ $atletasDeudores }}],
                    backgroundColor: ['#10b981', '#f43f5e'],
                    borderWidth: 4,
                    borderColor: '#ffffff',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        padding: 10,
                        backgroundColor: '#0f172a',
                        callbacks: {
                            label: function(context) {
                                let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                let val = context.raw;
                                let pct = total > 0 ? ((val / total) * 100).toFixed(0) : 0;
                                return ` Atletas: ${val} (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    // 3. Chart: Atletas por Categoría (Barras)
    const ctxCategorias = document.getElementById('categoriasChart');
    if (ctxCategorias) {
        const existing = Chart.getChart(ctxCategorias);
        if (existing) {
            existing.destroy();
        }

        const catLabels = @json($categoriasLabels);
        const catCounts = @json($categoriasCounts);

        new Chart(ctxCategorias, {
            type: 'bar',
            data: {
                labels: catLabels,
                datasets: [{
                    data: catCounts,
                    backgroundColor: '#4f46e5',
                    borderRadius: 12,
                    borderSkipped: false,
                    barThickness: 24
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        padding: 10,
                        backgroundColor: '#0f172a',
                        callbacks: {
                            label: function(context) {
                                return ` Atletas: ${context.parsed.y}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { borderDash: [5, 5], color: '#f1f5f9' },
                        ticks: {
                            color: '#64748b',
                            font: { size: 10, weight: '500' },
                            stepSize: 1
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', font: { size: 10, weight: '500' } }
                    }
                }
            }
        });
    }
}

// Ejecutar en la carga inicial y en cada navegación de Turbo
document.addEventListener('DOMContentLoaded', initDashboardCharts);
document.addEventListener('turbo:load', initDashboardCharts);
</script>
@endpush
