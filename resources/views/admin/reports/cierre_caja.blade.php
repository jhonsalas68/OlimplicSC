@extends('layouts.admin')

@section('title', 'Cierre de Caja Diario')

@section('content')
<div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-[#2563EB] hover:text-[#0F2C59]">← Reportes</a>
            <span class="text-slate-300">/</span>
            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-[0.06em]">Cierre de Caja</span>
        </div>
        <h1 class="font-display text-2xl sm:text-[32px] font-bold text-[#0F2C59] leading-tight">Cierre de Caja Diario</h1>
        <p class="text-sm text-slate-500 capitalize mt-0.5">{{ $cierre['fecha_label'] }}</p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
        <form method="GET" action="{{ route('admin.reports.cierre-caja') }}" class="flex items-center gap-2">
            <input type="date" name="fecha" value="{{ $cierre['fecha'] }}"
                   onchange="this.form.submit()"
                   class="olympic-input px-3.5 text-sm font-medium text-slate-700">
        </form>
        <a href="{{ route('admin.reports.cierre-caja.pdf', ['fecha' => $cierre['fecha']]) }}" data-turbo="false"
           class="tactile-btn inline-flex items-center h-10 px-4 bg-[#DC2626] hover:bg-red-700 text-white rounded-lg text-xs font-semibold shadow-sm shadow-red-600/20">
            <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            Descargar PDF
        </a>
    </div>
</div>

{{-- Resumen del día --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="tactile-card bg-[#0F2C59] text-white rounded-2xl p-6 shadow-md">
        <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-blue-200">Total Recaudado</p>
        <p class="tabular-kpi text-3xl font-bold mt-2">Bs. {{ number_format($cierre['total_general'], 2) }}</p>
        <p class="text-xs text-blue-200 mt-1">{{ $cierre['transacciones'] }} recibos ({{ $cierre['total_items'] }} ítems)</p>
    </div>

    <div class="tactile-card olympic-surface rounded-2xl p-6">
        <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#065F46]">💵 Efectivo en Caja</p>
        <p class="tabular-kpi text-2xl font-bold text-[#0F2C59] mt-2">Bs. {{ number_format($cierre['total_efectivo'], 2) }}</p>
        <p class="text-xs text-slate-500 mt-1">Dinero físico a rendir</p>
    </div>

    <div class="tactile-card olympic-surface rounded-2xl p-6">
        <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#2563EB]">📱 Pagos QR</p>
        <p class="tabular-kpi text-2xl font-bold text-[#0F2C59] mt-2">Bs. {{ number_format($cierre['total_qr'], 2) }}</p>
        <p class="text-xs text-slate-500 mt-1">Transferencias bancarias</p>
    </div>

    <div class="tactile-card olympic-surface rounded-2xl p-6">
        <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-slate-500">💳 Tarjeta / Otros</p>
        <p class="tabular-kpi text-2xl font-bold text-[#0F2C59] mt-2">Bs. {{ number_format($cierre['total_tarjeta'], 2) }}</p>
        <p class="text-xs text-slate-500 mt-1">Cobros electrónicos</p>
    </div>
</div>

{{-- Desglose por Cobrador --}}
<div class="olympic-surface rounded-2xl overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-slate-100">
        <h2 class="text-sm font-black text-slate-800 uppercase tracking-wider">Rendición por Cobrador</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="px-6 py-3">Cobrador</th>
                    <th class="px-6 py-3 text-center">Ítems</th>
                    <th class="px-6 py-3 text-right">Efectivo</th>
                    <th class="px-6 py-3 text-right">QR</th>
                    <th class="px-6 py-3 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($cierre['por_cobrador'] as $row)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-6 py-3.5 font-bold text-slate-800">{{ $row['nombre'] }}</td>
                        <td class="px-6 py-3.5 text-center text-slate-600">{{ $row['items'] }}</td>
                        <td class="px-6 py-3.5 text-right font-semibold text-emerald-700">Bs. {{ number_format($row['efectivo'], 2) }}</td>
                        <td class="px-6 py-3.5 text-right font-semibold text-blue-700">Bs. {{ number_format($row['qr'], 2) }}</td>
                        <td class="px-6 py-3.5 text-right font-black text-slate-900">Bs. {{ number_format($row['total'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-slate-400 italic">No hubo cobros registrados en esta fecha.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Movimientos del día --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="text-sm font-black text-slate-800 uppercase tracking-wider">Detalle de Cobros del Día</h2>
        <span class="text-xs font-bold text-slate-400">{{ $cierre['total_items'] }} registros</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="px-6 py-3">Hora</th>
                    <th class="px-6 py-3">Atleta</th>
                    <th class="px-6 py-3">Concepto</th>
                    <th class="px-6 py-3">Método</th>
                    <th class="px-6 py-3">Cobrador</th>
                    <th class="px-6 py-3 text-right">Monto</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($cierre['pagos'] as $p)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-6 py-3 text-slate-500 font-medium">{{ $p->created_at->format('H:i') }}</td>
                        <td class="px-6 py-3 font-semibold text-slate-800">
                            {{ trim(($p->athlete->nombre ?? 'N/A') . ' ' . ($p->athlete->apellido_paterno ?? '')) }}
                            <span class="block text-[11px] text-slate-400 font-normal">CI: {{ $p->athlete->ci ?? '—' }}</span>
                        </td>
                        <td class="px-6 py-3 text-slate-600">
                            {{ ucfirst(str_replace('_', ' ', $p->concepto)) }}
                            @if($p->concepto === 'mensualidad' && $p->mes_correspondiente)
                                <span class="text-xs text-slate-400">({{ $p->mes_correspondiente }})</span>
                            @elseif($p->descripcion)
                                <span class="text-xs text-slate-400">— {{ $p->descripcion }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $p->metodo_pago === 'efectivo' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700' }}">
                                {{ strtoupper($p->metodo_pago) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-slate-600">{{ $p->cobrador->name ?? 'Sistema' }}</td>
                        <td class="px-6 py-3 text-right font-bold text-slate-900">Bs. {{ number_format($p->monto, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-slate-400 italic">Sin movimientos en la fecha seleccionada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
