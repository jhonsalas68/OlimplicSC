@extends('layouts.admin')
@section('title', 'Historial de Pagos')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="font-display text-2xl sm:text-[32px] font-bold text-[#0F2C59] leading-tight">Historial de Pagos</h1>
        <p class="text-sm text-slate-500 mt-1">Registro mensual de cobros realizados</p>
    </div>
    <a href="{{ route('cobros.index') }}"
       class="tactile-btn inline-flex items-center justify-center gap-2 h-10 px-4 bg-[#DC2626] hover:bg-red-700 text-white text-xs font-semibold rounded-lg shadow-sm shadow-red-600/20">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
        </svg>
        Nuevo Cobro
    </a>
</div>

{{-- FILTROS (colapsable en móvil, siempre visible en escritorio) --}}
<form action="{{ route('payments.index') }}" method="GET" id="filtros-form"
      x-data="{ openFilters: {{ request()->anyFilled(['search','metodo','concepto','category_id','estado_pago']) ? 'true' : 'false' }} }">
<div class="olympic-surface rounded-2xl p-4 mb-5">
    <div class="flex items-center justify-between sm:hidden mb-2">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Filtros de búsqueda</span>
        <button type="button" @click="openFilters = !openFilters"
                class="text-xs font-semibold text-blue-600 hover:text-blue-700 px-2.5 py-1 rounded-lg bg-blue-50">
            <span x-text="openFilters ? 'Ocultar' : 'Mostrar filtros'"></span>
        </button>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-8 gap-4 items-end"
         :class="openFilters ? 'grid' : 'hidden sm:grid'">

        {{-- Búsqueda dinámica en tiempo real (filtra la tabla al escribir sin presionar Enter) --}}
        <div class="lg:col-span-2 relative">
            <label for="payments-search-input" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Atleta / CI</label>
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input id="payments-search-input" type="text" name="search" value="{{ request('search') }}"
                       autocomplete="off"
                       placeholder="Escribe nombre o CI..."
                       class="w-full pl-9 pr-8 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="button" id="payments-search-clear"
                        aria-label="Limpiar búsqueda"
                        class="{{ request()->filled('search') ? '' : 'hidden' }} absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs font-bold px-1 cursor-pointer">
                    ✕
                </button>
                <svg id="payments-search-spinner" class="hidden animate-spin absolute right-2.5 top-1/2 -translate-y-1/2 h-4 w-4 text-blue-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                </svg>
            </div>
        </div>

        {{-- Mes --}}
        <div class="sm:col-span-1">
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Mes</label>
            <input type="month" name="mes" value="{{ request('mes', now()->format('Y-m')) }}"
                   class="payments-live-filter w-full px-3 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        {{-- Método de pago --}}
        <div class="sm:col-span-1">
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Método</label>
            <select name="metodo" class="payments-live-filter w-full px-3 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Todos</option>
                <option value="efectivo" {{ request('metodo') == 'efectivo' ? 'selected' : '' }}>💵 Efectivo</option>
                <option value="qr"       {{ request('metodo') == 'qr'       ? 'selected' : '' }}>📱 QR</option>
                <option value="tarjeta"  {{ request('metodo') == 'tarjeta'  ? 'selected' : '' }}>💳 Tarjeta</option>
            </select>
        </div>

        {{-- Concepto --}}
        <div class="sm:col-span-1">
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Concepto</label>
            <select name="concepto" class="payments-live-filter w-full px-3 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Todos</option>
                <option value="mensualidad"       {{ request('concepto') == 'mensualidad'       ? 'selected' : '' }}>Mensualidad</option>
                <option value="articulo_deportivo" {{ request('concepto') == 'articulo_deportivo' ? 'selected' : '' }}>Artículo Deportivo</option>
            </select>
        </div>

        {{-- Categoría --}}
        <div class="sm:col-span-1">
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Categoría</label>
            <select name="category_id" class="payments-live-filter w-full px-3 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Todas</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->nombre }}</option>
                @endforeach
            </select>
        </div>

        {{-- Estado --}}
        <div class="sm:col-span-1">
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Estado</label>
            <select name="estado_pago" class="payments-live-filter w-full px-3 py-2 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Todos</option>
                <option value="pagado" {{ request('estado_pago') == 'pagado' ? 'selected' : '' }}>Pagado</option>
                <option value="pendiente" {{ request('estado_pago') == 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                <option value="devuelto" {{ request('estado_pago') == 'devuelto' ? 'selected' : '' }}>Devuelto</option>
            </select>
        </div>

        {{-- Botones --}}
        <div class="flex gap-2 sm:col-span-1 lg:col-span-1">
            <button type="submit"
                    class="tactile-btn flex-1 h-10 bg-[#0F2C59] hover:bg-[#1a3e78] text-white text-xs font-semibold rounded-lg cursor-pointer">
                Filtrar
            </button>
            <a href="{{ route('payments.index') }}"
               class="tactile-btn h-10 px-3 inline-flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-lg">
                ✕
            </a>
        </div>
    </div>
</div>
</form>

{{-- CONTENEDOR ACTUALIZADO EN VIVO AL ESCRIBIR --}}
<div id="payments-live-results" class="transition-opacity duration-150">
{{-- RESUMEN + EXPORTAR --}}
@php
    $totalMonto   = $payments->sum('monto');
    $mesLabel     = request('mes') ? \Carbon\Carbon::createFromFormat('Y-m', request('mes'))->translatedFormat('F Y') : 'Todos los meses';
    $queryString  = http_build_query(array_filter(request()->only(['search','mes','metodo','concepto','estado_pago','category_id'])));
@endphp
<div class="flex items-center justify-between mb-4 flex-wrap gap-3">
    <div class="flex items-center gap-3 flex-wrap">
        <span class="text-sm text-slate-600 font-medium">
            {{ $payments->total() }} registro(s) &mdash; Total: <span class="font-bold text-slate-900">Bs. {{ number_format($totalMonto, 2) }}</span>
        </span>
        @if(request('mes'))
            <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full font-semibold">{{ $mesLabel }}</span>
        @endif
        @if(request('metodo'))
            <span class="text-xs bg-purple-100 text-purple-700 px-2 py-0.5 rounded-full font-semibold">{{ ucfirst(request('metodo')) }}</span>
        @endif
    </div>
    <div class="flex gap-2">
        <button type="button" onclick="openPaymentsExportModal('pdf')"
           class="tactile-btn inline-flex items-center gap-1.5 h-9 px-3 bg-rose-50 hover:bg-rose-100 text-rose-800 text-xs font-semibold rounded-lg border border-rose-200/80 cursor-pointer">
            <svg class="h-3.5 w-3.5 text-[#DC2626]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            PDF
        </button>
        <button type="button" onclick="openPaymentsExportModal('excel')"
           class="tactile-btn inline-flex items-center gap-1.5 h-9 px-3 bg-[#ECFDF5] hover:bg-emerald-100 text-[#065F46] text-xs font-semibold rounded-lg border border-emerald-200/80 cursor-pointer">
            <svg class="h-3.5 w-3.5 text-[#10B981]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Excel
        </button>
    </div>
</div>

@if(session('success'))
    <div class="mb-4 p-4 bg-emerald-50 border border-emerald-100 rounded-xl text-emerald-700 text-sm font-medium flex items-center gap-2">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        {{ session('success') }}
    </div>
@endif

<x-admin.table>
    <x-slot name="header">
        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Atleta</th>
        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Concepto</th>
        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Monto</th>
        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Método</th>
        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Fecha</th>
        <th class="px-6 py-3 text-right text-xs font-bold text-slate-500 uppercase tracking-wider">Acciones</th>
    </x-slot>

    @forelse($payments as $payment)
    <tr class="hover:bg-slate-50/50 transition-colors">
        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-slate-900">
            {{ trim($payment->athlete->nombre . ' ' . $payment->athlete->apellido_paterno) }}
            <span class="text-xs text-slate-400 block font-normal">{{ $payment->athlete->category->nombre ?? 'Sin Categoría' }}</span>
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
            @php
                $conceptosUnicos = array_unique(array_filter(explode(', ', $payment->concepto)));
                $conceptoLabels = array_map(function($c) {
                    return $c === 'mensualidad' ? 'Mensualidad' : 'Artículo';
                }, $conceptosUnicos);
                
                $descripciones = array_unique(array_filter(array_map('trim', explode(' | ', $payment->descripcion))));
            @endphp
            <span class="font-bold text-slate-700 bg-slate-100/80 border border-slate-200 px-2 py-0.5 rounded-md text-[10px] uppercase tracking-wider inline-block">
                {{ implode(' + ', $conceptoLabels) }}
            </span>
            @if(!empty($descripciones))
                <span class="text-slate-500 text-xs block mt-1 max-w-[250px] truncate" title="{{ implode(', ', $descripciones) }}">
                    {{ implode(', ', $descripciones) }}
                </span>
            @endif
            @if(in_array('mensualidad', $conceptosUnicos) && $payment->mes_correspondiente)
                <span class="text-slate-400 text-[10px] block mt-0.5">Mes: {{ $payment->mes_correspondiente }}</span>
            @endif
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-slate-900">
            Bs. {{ number_format($payment->monto, 2) }}
        </td>
        <td class="px-6 py-4 whitespace-nowrap">
            @php
                $ml = ['efectivo'=>'💵 Efectivo','qr'=>'📱 QR','tarjeta'=>'💳 Tarjeta'][$payment->metodo_pago] ?? ($payment->metodo_pago ?? '—');
                $mc = ['efectivo'=>'bg-green-100 text-green-800','qr'=>'bg-blue-100 text-blue-800','tarjeta'=>'bg-purple-100 text-purple-800'][$payment->metodo_pago] ?? 'bg-slate-100 text-slate-800';
            @endphp
            <span class="px-2 py-1 text-[10px] font-bold rounded-full {{ $mc }}">{{ $ml }}</span>
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
            {{ $payment->created_at->format('d/m/Y H:i') }}
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
            <div class="flex items-center justify-end space-x-3">
                <a href="{{ route('cobros.nota', $payment->payment_group_id ?? $payment->id) }}" class="text-blue-600 hover:text-blue-900 transition-colors" title="Ver nota">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </a>
                <form action="{{ route('payments.destroy', $payment) }}" method="POST" onsubmit="return confirm('¿Eliminar registro?')">
                    @csrf @method('DELETE')
                    <button class="text-red-600 hover:text-red-900 transition-colors cursor-pointer">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </form>
            </div>
        </td>
    </tr>
    @empty
    <tr>
        <td colspan="6" class="px-6 py-12 text-center text-slate-400 italic">No hay pagos para los filtros seleccionados.</td>
    </tr>
    @endforelse

    <x-slot name="footer">
        {{ $payments->appends(request()->query())->links() }}
    </x-slot>
</x-admin.table>
</div>

{{-- MODAL DE EXPORTACIÓN DE PAGOS CON FILTROS --}}
<div id="exportPaymentsModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4" onclick="if(event.target === this) closePaymentsExportModal()">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <div>
                <h3 id="exportPaymentsTitle" class="text-base font-black text-slate-800 uppercase tracking-tight">Exportar Pagos</h3>
                <p class="text-xs text-slate-500 mt-0.5">Filtra exactamente qué pagos descargar</p>
            </div>
            <button type="button" onclick="closePaymentsExportModal()" class="text-slate-400 hover:text-slate-600 p-2 hover:bg-slate-100 rounded-full transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="exportPaymentsForm" action="{{ route('payments.export.excel') }}" method="GET" data-turbo="false" onsubmit="setTimeout(closePaymentsExportModal, 250)" class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl">
                <button type="button" id="pay-fmt-excel" onclick="setPaymentsExportFormat('excel')" class="py-2 rounded-lg text-xs font-bold transition-all cursor-pointer">📊 Excel (.xlsx)</button>
                <button type="button" id="pay-fmt-pdf" onclick="setPaymentsExportFormat('pdf')" class="py-2 rounded-lg text-xs font-bold transition-all cursor-pointer">📄 PDF (Imprimible)</button>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Atleta / CI</label>
                <input type="text" name="search" id="exp-pay-search" placeholder="Dejar vacío para todos..."
                       class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Mes</label>
                        <button type="button" onclick="document.getElementById('exp-pay-mes').value=''" class="text-[10px] font-bold text-blue-600 hover:underline cursor-pointer">Todos los meses</button>
                    </div>
                    <input type="month" name="mes" id="exp-pay-mes"
                           class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Método de Pago</label>
                    <select name="metodo" id="exp-pay-metodo" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Todos</option>
                        <option value="efectivo">💵 Efectivo</option>
                        <option value="qr">📱 QR</option>
                        <option value="tarjeta">💳 Tarjeta</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Concepto</label>
                    <select name="concepto" id="exp-pay-concepto" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Todos</option>
                        <option value="mensualidad">Mensualidad</option>
                        <option value="articulo_deportivo">Artículo Deportivo</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Categoría</label>
                    <select name="category_id" id="exp-pay-category" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Todas</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Estado del Pago</label>
                <select name="estado_pago" id="exp-pay-estado" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Todos</option>
                    <option value="pagado">Pagado</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="devuelto">Devuelto</option>
                </select>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                <button type="button" onclick="resetPaymentsExportFilters()" class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">Limpiar filtros (Todo)</button>
                <div class="flex gap-2">
                    <button type="button" onclick="closePaymentsExportModal()" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors cursor-pointer">Cancelar</button>
                    <button type="submit" id="exportPaymentsSubmit" class="px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition-all cursor-pointer">
                        Descargar Excel
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function setPaymentsExportFormat(fmt) {
    const form = document.getElementById('exportPaymentsForm');
    const btnExcel = document.getElementById('pay-fmt-excel');
    const btnPdf = document.getElementById('pay-fmt-pdf');
    const submit = document.getElementById('exportPaymentsSubmit');
    const title = document.getElementById('exportPaymentsTitle');

    if (fmt === 'pdf') {
        form.action = "{{ route('payments.export.pdf') }}";
        title.textContent = 'Exportar Pagos a PDF';
        btnPdf.className = 'py-2 rounded-lg text-xs font-bold bg-red-600 text-white shadow-sm transition-all cursor-pointer';
        btnExcel.className = 'py-2 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-800 transition-all cursor-pointer';
        submit.className = 'px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition-all cursor-pointer';
        submit.textContent = 'Descargar PDF';
    } else {
        form.action = "{{ route('payments.export.excel') }}";
        title.textContent = 'Exportar Pagos a Excel';
        btnExcel.className = 'py-2 rounded-lg text-xs font-bold bg-green-600 text-white shadow-sm transition-all cursor-pointer';
        btnPdf.className = 'py-2 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-800 transition-all cursor-pointer';
        submit.className = 'px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition-all cursor-pointer';
        submit.textContent = 'Descargar Excel';
    }
}

function openPaymentsExportModal(fmt) {
    const srcForm = document.getElementById('filtros-form');
    if (srcForm) {
        const fd = new FormData(srcForm);
        const map = {
            search: 'exp-pay-search',
            mes: 'exp-pay-mes',
            metodo: 'exp-pay-metodo',
            concepto: 'exp-pay-concepto',
            category_id: 'exp-pay-category',
            estado_pago: 'exp-pay-estado'
        };
        Object.entries(map).forEach(([key, id]) => {
            const el = document.getElementById(id);
            if (el) el.value = fd.get(key) || '';
        });
    }
    setPaymentsExportFormat(fmt || 'excel');
    document.getElementById('exportPaymentsModal').classList.remove('hidden');
}

function closePaymentsExportModal() {
    document.getElementById('exportPaymentsModal').classList.add('hidden');
}

function resetPaymentsExportFilters() {
    ['exp-pay-search', 'exp-pay-mes', 'exp-pay-metodo', 'exp-pay-concepto', 'exp-pay-category', 'exp-pay-estado']
        .forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
}
</script>

<script>
(function() {
    function initPaymentsLiveSearch() {
        const form = document.getElementById('filtros-form');
        const searchInput = document.getElementById('payments-search-input');
        const clearBtn = document.getElementById('payments-search-clear');
        const spinner = document.getElementById('payments-search-spinner');
        const resultsBox = document.getElementById('payments-live-results');
        if (!form || !searchInput || !resultsBox || form.dataset.liveInit === 'true') return;
        form.dataset.liveInit = 'true';

        let debounceTimer = null;
        let controller = null;

        function toggleClearBtn() {
            if (!clearBtn) return;
            clearBtn.classList.toggle('hidden', searchInput.value.trim().length === 0);
        }

        function fetchLiveResults() {
            if (controller) controller.abort();
            controller = new AbortController();

            const params = new URLSearchParams(new FormData(form));
            const url = `${form.action}?${params.toString()}`;

            if (spinner) spinner.classList.remove('hidden');
            if (clearBtn) clearBtn.classList.add('hidden');
            resultsBox.classList.add('opacity-60');

            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                signal: controller.signal
            })
            .then(r => r.text())
            .then(html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.getElementById('payments-live-results');
                if (fresh) {
                    resultsBox.innerHTML = fresh.innerHTML;
                    window.history.replaceState({}, '', url);
                }
            })
            .catch(err => {
                if (err.name !== 'AbortError') console.error(err);
            })
            .finally(() => {
                if (spinner) spinner.classList.add('hidden');
                resultsBox.classList.remove('opacity-60');
                toggleClearBtn();
            });
        }

        searchInput.addEventListener('input', () => {
            toggleClearBtn();
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(fetchLiveResults, 250);
        });

        form.querySelectorAll('.payments-live-filter').forEach(el => {
            el.addEventListener('change', fetchLiveResults);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                searchInput.value = '';
                searchInput.focus();
                toggleClearBtn();
                fetchLiveResults();
            });
        }
    }

    initPaymentsLiveSearch();
    document.addEventListener('turbo:load', initPaymentsLiveSearch);
})();
</script>
@endsection
