@extends('layouts.admin')

@section('title', 'Atletas')

@section('content')
<div>
{{-- ENCABEZADO + ACCIONES PRINCIPALES --}}
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-3">
            <h1 class="font-display text-2xl sm:text-[32px] font-bold text-[#0F2C59] leading-tight">Atletas</h1>
            @isset($totalAthletesCount)
                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-[#0F2C59]/8 text-[#0F2C59] text-[11px] font-semibold uppercase tracking-[0.06em] border border-[#0F2C59]/15 tabular-kpi">
                    {{ $totalAthletesCount }} {{ $totalAthletesCount === 1 ? 'registrado' : 'registrados' }}
                </span>
            @endisset
        </div>
        <p class="text-sm text-slate-500 mt-1">Gestión completa de atletas del club por categoría</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <button id="btn-convocados" type="button" onclick="exportSelected()" style="display: none;"
                class="tactile-btn items-center justify-center gap-1.5 h-10 px-3.5 bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm whitespace-nowrap cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Convocatoria (<span id="selected-count">0</span>)
        </button>

        <button type="button" onclick="openAthleteExportModal('excel')"
                class="tactile-btn inline-flex items-center justify-center gap-1.5 h-10 px-3.5 bg-[#ECFDF5] hover:bg-emerald-100 text-[#065F46] border border-emerald-200/80 text-xs font-semibold rounded-lg whitespace-nowrap cursor-pointer">
            <svg class="w-4 h-4 text-[#10B981]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Excel
        </button>

        <button type="button" onclick="openAthleteExportModal('pdf')"
                class="tactile-btn inline-flex items-center justify-center gap-1.5 h-10 px-3.5 bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200/80 text-xs font-semibold rounded-lg whitespace-nowrap cursor-pointer">
            <svg class="w-4 h-4 text-[#DC2626]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
            </svg>
            PDF
        </button>

        <button type="button" onclick="document.getElementById('importModal').classList.remove('hidden')"
                class="tactile-btn inline-flex items-center justify-center gap-1.5 h-10 px-3.5 bg-white hover:bg-slate-50 text-[#0F2C59] border border-slate-200 text-xs font-semibold rounded-lg shadow-xs whitespace-nowrap cursor-pointer">
            <svg class="w-4 h-4 text-[#2563EB]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
            </svg>
            Importar
        </button>

        <a href="{{ route('athletes.create') }}"
           class="tactile-btn inline-flex items-center justify-center gap-1.5 h-10 px-4 bg-[#DC2626] hover:bg-red-700 text-white text-xs font-semibold rounded-lg shadow-sm shadow-red-600/20 whitespace-nowrap">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            Nuevo Atleta
        </a>
    </div>
</div>

{{-- BARRA UNIFICADA DE BÚSQUEDA Y FILTROS --}}
<form action="{{ route('athletes.index') }}" method="GET" id="filter-form" class="olympic-surface rounded-2xl p-4 mb-8">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="sm:col-span-2 lg:col-span-4">
            <label for="athlete-search-input" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em] mb-1.5">Buscar Atleta</label>
            <div class="flex gap-2">
                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input id="athlete-search-input" type="text" name="search" value="{{ request('search') }}"
                           class="olympic-input block w-full pl-9 pr-3 placeholder-slate-400 text-sm text-slate-800"
                           placeholder="Nombre, apellido o CI...">
                </div>
                <button type="submit" class="tactile-btn h-10 px-4 bg-[#0F2C59] hover:bg-[#1a3e78] text-white text-xs font-semibold rounded-lg shadow-xs cursor-pointer">
                    Buscar
                </button>
            </div>
        </div>

        <div class="lg:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em] mb-1.5">Categoría</label>
            <select name="category_id" onchange="this.form.submit()" class="olympic-input block w-full px-3 text-slate-700 text-sm font-medium cursor-pointer">
                <option value="">Todas</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em] mb-1.5">Mensualidad</label>
            <select name="deuda" onchange="this.form.submit()" class="olympic-input block w-full px-3 text-slate-700 text-sm font-medium cursor-pointer">
                <option value="">Todas</option>
                <option value="al_dia" {{ request('deuda') === 'al_dia' ? 'selected' : '' }}>Al día</option>
                <option value="debe" {{ request('deuda') === 'debe' ? 'selected' : '' }}>Con deuda</option>
            </select>
        </div>

        <div class="lg:col-span-1">
            <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em] mb-1.5">Género</label>
            <select name="genero" onchange="this.form.submit()" class="olympic-input block w-full px-2.5 text-slate-700 text-sm font-medium cursor-pointer">
                <option value="">Todos</option>
                <option value="Masculino" {{ request('genero') === 'Masculino' ? 'selected' : '' }}>Masc.</option>
                <option value="Femenino" {{ request('genero') === 'Femenino' ? 'selected' : '' }}>Fem.</option>
            </select>
        </div>

        <div class="lg:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em] mb-1.5">Seguro Médico</label>
            <select name="tiene_seguro" onchange="this.form.submit()" class="olympic-input block w-full px-3 text-slate-700 text-sm font-medium cursor-pointer">
                <option value="">Todos</option>
                <option value="1" {{ request('tiene_seguro') === '1' ? 'selected' : '' }}>Con Seguro</option>
                <option value="0" {{ request('tiene_seguro') === '0' ? 'selected' : '' }}>Sin Seguro</option>
            </select>
        </div>

        <div class="lg:col-span-1">
            <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em] mb-1.5">Estado</label>
            <select name="estado" onchange="this.form.submit()" class="olympic-input block w-full px-2.5 text-slate-700 text-sm font-medium cursor-pointer">
                <option value="">Todos</option>
                <option value="1" {{ request('estado') === '1' ? 'selected' : '' }}>Hab.</option>
                <option value="0" {{ request('estado') === '0' ? 'selected' : '' }}>Inhab.</option>
            </select>
        </div>
    </div>

    @if($hasFilters)
        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-500 font-medium">Mostrando resultados filtrados</span>
            <a href="{{ route('athletes.index') }}" class="font-semibold text-[#DC2626] hover:text-red-700 hover:underline">Limpiar filtros ✕</a>
        </div>
    @endif
</form>

{{-- MODAL DE EXPORTACIÓN CON FILTROS --}}
<div id="exportAthletesModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4" onclick="if(event.target === this) closeAthleteExportModal()">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <div>
                <h3 id="exportAthletesTitle" class="text-base font-black text-slate-800 uppercase tracking-tight">Exportar Atletas</h3>
                <p class="text-xs text-slate-500 mt-0.5">Elige qué atletas incluir antes de descargar</p>
            </div>
            <button type="button" onclick="closeAthleteExportModal()" class="text-slate-400 hover:text-slate-600 p-2 hover:bg-slate-100 rounded-full transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="exportAthletesForm" action="{{ route('athletes.export') }}" method="GET" data-turbo="false" onsubmit="setTimeout(closeAthleteExportModal, 250)" class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl">
                <button type="button" id="ath-fmt-excel" onclick="setAthleteExportFormat('excel')" class="py-2 rounded-lg text-xs font-bold transition-all cursor-pointer">📊 Excel (.xlsx)</button>
                <button type="button" id="ath-fmt-pdf" onclick="setAthleteExportFormat('pdf')" class="py-2 rounded-lg text-xs font-bold transition-all cursor-pointer">📄 PDF (Imprimible)</button>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Buscar (Nombre, Apellido o CI)</label>
                <input type="text" name="search" id="exp-ath-search" value="{{ request('search') }}" placeholder="Dejar vacío para todos..."
                       class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Categoría</label>
                    <select name="category_id" id="exp-ath-category" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Todas las categorías</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Estado de Pago</label>
                    <select name="deuda" id="exp-ath-deuda" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Todos</option>
                        <option value="al_dia" {{ request('deuda') === 'al_dia' ? 'selected' : '' }}>Al Día</option>
                        <option value="debe" {{ request('deuda') === 'debe' ? 'selected' : '' }}>Con Deuda</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Género</label>
                    <select name="genero" id="exp-ath-genero" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Todos</option>
                        <option value="Masculino" {{ request('genero') === 'Masculino' ? 'selected' : '' }}>Masculino</option>
                        <option value="Femenino" {{ request('genero') === 'Femenino' ? 'selected' : '' }}>Femenino</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Seguro Médico</label>
                    <select name="tiene_seguro" id="exp-ath-seguro" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Todos</option>
                        <option value="1" {{ request('tiene_seguro') === '1' ? 'selected' : '' }}>Con Seguro</option>
                        <option value="0" {{ request('tiene_seguro') === '0' ? 'selected' : '' }}>Sin Seguro</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Habilitación</label>
                <select name="estado" id="exp-ath-estado" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Todos</option>
                    <option value="1" {{ request('estado') === '1' ? 'selected' : '' }}>Solo Habilitados</option>
                    <option value="0" {{ request('estado') === '0' ? 'selected' : '' }}>Solo Inhabilitados</option>
                </select>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                <button type="button" onclick="resetAthleteExportFilters()" class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">Limpiar filtros (Todo)</button>
                <div class="flex gap-2">
                    <button type="button" onclick="closeAthleteExportModal()" class="px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors cursor-pointer">Cancelar</button>
                    <button type="submit" id="exportAthletesSubmit" class="px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition-all cursor-pointer">
                        Descargar Excel
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- MODAL DE IMPORTACIÓN --}}
<div id="importModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md overflow-hidden animate-in fade-in zoom-in duration-200">
        <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="text-lg font-black text-slate-800 uppercase tracking-tighter">Importar Atletas</h3>
            <button onclick="document.getElementById('importModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 p-2 hover:bg-slate-100 rounded-full transition-colors">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form action="{{ route('athletes.import') }}" method="POST" enctype="multipart/form-data" class="p-8 space-y-6">
            @csrf
            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Archivo Excel (.xlsx / .xls)</label>
                <input type="file" name="file" required class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-[10px] file:font-black file:bg-blue-600 file:text-white file:uppercase hover:file:bg-blue-700 cursor-pointer border border-slate-100 rounded-2xl p-2 bg-slate-50">
            </div>
            <div class="flex justify-end gap-3 mt-8">
                <button type="button" onclick="document.getElementById('importModal').classList.add('hidden')" class="px-6 py-2 text-xs font-bold text-slate-500 uppercase tracking-widest hover:text-slate-800 transition-colors">Cancelar</button>
                <button type="submit" class="px-8 py-3 bg-blue-600 text-white text-[10px] font-black uppercase tracking-widest rounded-xl hover:bg-blue-700 shadow-lg shadow-blue-200 transition-all">Importar Ahora</button>
            </div>
        </form>
    </div>
</div>



@if(session('success'))
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl text-emerald-700 text-sm font-medium flex items-center shadow-sm animate-in fade-in slide-in-from-top-4">
        <svg class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="mb-6 p-4 bg-rose-50 border border-rose-100 rounded-xl text-rose-700 text-sm font-medium flex items-center shadow-sm">
        <svg class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        {{ session('error') }}
    </div>
@endif

@if(!$hasFilters)
    {{-- MODO DASHBOARD / TARJETAS POR CATEGORÍA (SISTEMA DE DISEÑO OLYMPIC SC - STITCH) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 mb-10">
        @foreach($athletesByCategory as $group)
            @php
                $totalCat = max(1, (int) $group['total']);
                $habCat = (int) ($group['habilitados'] ?? 0);
                $inhabCat = max(0, (int) $group['total'] - $habCat);
                $pctHab = (int) round(($habCat / $totalCat) * 100);
            @endphp
            <a href="{{ route('athletes.index', ['category_id' => $group['category']->id]) }}"
               class="tactile-card olympic-surface group rounded-2xl flex flex-col justify-between">
                {{-- Franja ejecutiva superior --}}
                <div class="h-1 w-full bg-gradient-to-r from-[#0F2C59] via-[#2563EB] to-[#DC2626]"></div>

                <div class="p-6 flex-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-center gap-3.5">
                                <div class="w-11 h-11 rounded-xl bg-[#0F2C59] flex items-center justify-center text-white shadow-sm shrink-0 group-hover:bg-[#2563EB] transition-colors">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="font-display text-lg font-bold text-[#0F2C59] group-hover:text-[#2563EB] transition-colors leading-snug">
                                        {{ $group['category']->nombre }}
                                    </h3>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="w-3.5 h-0.5 bg-[#DC2626] rounded-full"></span>
                                        <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-[0.06em]">
                                            {{ $group['category']->edad_min }}–{{ $group['category']->edad_max }} años
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="text-right shrink-0">
                                <span class="tabular-kpi text-[32px] font-bold text-[#0F2C59] leading-none">{{ $group['total'] }}</span>
                                <span class="block text-[11px] font-semibold text-slate-400 uppercase tracking-[0.06em] mt-1">
                                    {{ $group['total'] === 1 ? 'Atleta' : 'Atletas' }}
                                </span>
                            </div>
                        </div>

                        {{-- Barra de habilitación + chips semánticos --}}
                        <div class="mt-5">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#ECFDF5] text-[#065F46] text-[11px] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>
                                        {{ $habCat }} {{ $habCat === 1 ? 'habilitado' : 'habilitados' }}
                                    </span>
                                    @if($inhabCat > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-semibold">
                                            {{ $inhabCat }} inhabilitado{{ $inhabCat === 1 ? '' : 's' }}
                                        </span>
                                    @endif
                                </div>
                                <span class="tabular-kpi text-[11px] font-semibold text-slate-400">{{ $pctHab }}%</span>
                            </div>
                            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-[#10B981] rounded-full transition-all duration-300" style="width: {{ $pctHab }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                        <div class="flex items-center -space-x-2">
                            @foreach($group['athletes'] as $athlete)
                                <div title="{{ trim($athlete->nombre . ' ' . $athlete->apellido_paterno) }}"
                                     class="inline-flex h-8 w-8 rounded-full ring-2 ring-white bg-[#0F2C59]/8 overflow-hidden items-center justify-center">
                                    @if($athlete->foto)
                                        <img src="{{ str_starts_with($athlete->foto, 'http') ? $athlete->foto : asset('storage/'.$athlete->foto) }}"
                                             alt="{{ $athlete->nombre }}"
                                             class="h-full w-full object-cover">
                                    @else
                                        <span class="text-[11px] font-bold text-[#0F2C59] uppercase">
                                            {{ mb_substr($athlete->nombre, 0, 1) }}{{ mb_substr($athlete->apellido_paterno ?? '', 0, 1) }}
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                            @if($group['total'] > $group['athletes']->count())
                                <div class="inline-flex h-8 w-8 rounded-full ring-2 ring-white bg-slate-100 items-center justify-center text-[11px] font-semibold text-slate-600 tabular-kpi">
                                    +{{ $group['total'] - $group['athletes']->count() }}
                                </div>
                            @endif
                        </div>

                        <span class="inline-flex items-center gap-1 text-[#2563EB] group-hover:text-[#0F2C59] text-xs font-semibold transition-colors">
                            Gestionar
                            <svg class="w-3.5 h-3.5 group-hover:translate-x-1 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    </div>
                </div>
            </a>
        @endforeach

        {{-- Tarjeta para registrar nuevo atleta --}}
        <a href="{{ route('athletes.create') }}"
           class="tactile-card group rounded-2xl border-2 border-dashed border-slate-200 hover:border-[#2563EB] bg-white/70 hover:bg-blue-50/30 p-6 flex flex-col items-center justify-center text-center min-h-[215px]">
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-[#0F2C59] flex items-center justify-center group-hover:bg-[#DC2626] group-hover:text-white transition-colors mb-3">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
            </div>
            <h4 class="font-display text-sm font-bold text-[#0F2C59]">Registrar Nuevo Atleta</h4>
            <p class="text-xs text-slate-500 mt-1">Agregar ficha y documentos al club</p>
        </a>
    </div>
@else
    {{-- MODO TABLA / GESTIÓN --}}
    <div class="mb-6 flex items-center gap-3 animate-in slide-in-from-left-4 duration-500">
        <a href="{{ route('athletes.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 rounded-xl text-xs font-black text-slate-500 hover:text-blue-600 hover:border-blue-600 transition-all shadow-sm">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Volver a Categorías
        </a>
        @if(isset($selectedCategory))
            <h2 class="text-lg font-black text-slate-800 uppercase tracking-tighter">
                Categoría: <span class="text-blue-600">{{ $selectedCategory->nombre }}</span>
            </h2>
        @else
            <h2 class="text-lg font-black text-slate-800 uppercase tracking-tighter">
                Resultados de <span class="text-blue-600">Búsqueda</span>
            </h2>
        @endif
    </div>

    <x-admin.table>
    <x-slot name="header">
        <th class="px-6 py-3 text-left">
            <input type="checkbox" id="select-all" class="h-4 w-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
        </th>
        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Atleta</th>
        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">C.I.</th>
        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Categoría</th>
        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Estado</th>
        <th class="px-6 py-3 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Mensualidad</th>
        <th class="px-6 py-3 text-right text-xs font-bold text-slate-500 uppercase tracking-wider">Acciones</th>
    </x-slot>

    @forelse($athletes as $athlete)
        <tr class="hover:bg-slate-50/50 transition-colors">
            <td class="px-6 py-4 whitespace-nowrap">
                <input type="checkbox" name="selected_athletes[]" value="{{ $athlete->id }}" class="athlete-checkbox h-4 w-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center">
                    <div class="flex-shrink-0 h-10 w-10">
                        @if($athlete->foto)
                            <img class="h-10 w-10 rounded-full object-cover shadow-sm bg-slate-100" 
                                 src="{{ str_starts_with($athlete->foto, 'http') ? $athlete->foto : asset('storage/' . $athlete->foto) }}" alt="">
                        @else
                            <div class="h-10 w-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 font-bold text-xs border border-slate-200">
                                {{ strtoupper(substr($athlete->nombre,0,1).substr($athlete->apellido_paterno??'',0,1)) }}
                            </div>
                        @endif
                    </div>
                    <div class="ml-4">
                        <div class="text-sm font-semibold text-slate-900">{{ $athlete->nombre }} {{ $athlete->apellido_paterno }} {{ $athlete->apellido_materno }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Nacimiento: {{ $athlete->fecha_nacimiento?->format('d/m/Y') ?? 'Sin fecha' }}</div>
                    </div>
                </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-medium">
                {{ $athlete->ci }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                <span class="px-2 py-1 text-xs font-bold rounded-full bg-slate-100 text-slate-700">
                    {{ $athlete->category?->nombre ?? 'N/A' }}
                </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                @if(auth()->user()->hasRole('Admin') || auth()->user()->hasRole('SuperAdmin'))
                <button onclick="toggleHabilitado({{ $athlete->id }}, this)"
                        data-habilitado="{{ $athlete->habilitado_booleano ? '1' : '0' }}"
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all
                               {{ $athlete->habilitado_booleano
                                   ? 'bg-emerald-50 text-emerald-600 hover:bg-emerald-100'
                                   : 'bg-red-50 text-red-600 hover:bg-red-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $athlete->habilitado_booleano ? 'bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.5)]' : 'bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.5)]' }}"></span>
                    {{ $athlete->habilitado_booleano ? 'Habilitado' : 'Inhabilitado' }}
                </button>
                @else
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider
                             {{ $athlete->habilitado_booleano ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $athlete->habilitado_booleano ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                    {{ $athlete->habilitado_booleano ? 'Habilitado' : 'Inhabilitado' }}
                </span>
                @endif
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                @if($athlete->pagado_mes_actual)
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider bg-blue-50 text-blue-600 border border-blue-100 shadow-sm">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        Al Día
                    </span>
                @else
                    @php
                        $rawPhone = $athlete->telefono_padre ?: ($athlete->telefono ?: $athlete->contacto_telefono);
                        $digits = preg_replace('/\D+/', '', (string) $rawPhone);
                        $waPhone = (strlen($digits) >= 7) ? (str_starts_with($digits, '591') ? $digits : '591' . $digits) : null;
                        $mesNombre = ucfirst(now()->translatedFormat('F Y'));
                        $saludo = $athlete->nombre_padre ? trim($athlete->nombre_padre) : trim($athlete->nombre);
                        $waMsg = "Hola {$saludo}, le saludamos de Olympic SC. Le recordamos amablemente que la mensualidad de {$athlete->nombre} {$athlete->apellido_paterno} correspondiente a {$mesNombre} se encuentra pendiente. ¡Muchas gracias!";
                    @endphp
                    <div class="inline-flex items-center gap-1.5">
                        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider bg-red-50 text-red-600 border border-red-100 shadow-sm">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                            Debe
                        </span>
                        @if($waPhone)
                            <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode($waMsg) }}"
                               target="_blank" rel="noopener noreferrer"
                               title="Enviar recordatorio de pago por WhatsApp"
                               class="inline-flex items-center justify-center p-1.5 rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white border border-emerald-200 transition-colors shadow-sm">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
                                    <path d="M12 0C5.373 0 0 5.373 0 12c0 2.123.554 4.118 1.528 5.855L.057 23.882l6.186-1.443A11.945 11.945 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.818a9.818 9.818 0 01-5.006-1.371l-.36-.214-3.724.868.936-3.42-.235-.372A9.818 9.818 0 1112 21.818z"/>
                                </svg>
                            </a>
                        @endif
                    </div>
                @endif
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                <div class="flex items-center justify-end space-x-2">
                    <a href="{{ route('athletes.show', $athlete) }}" class="inline-flex items-center px-4 py-2 bg-slate-50 text-blue-600 hover:bg-blue-600 hover:text-white rounded-xl text-[10px] font-black uppercase tracking-wider transition-all shadow-sm hover:shadow-md">
                        Ver Perfil
                    </a>
                    <a href="{{ route('athletes.edit', $athlete) }}" 
                       class="p-2 text-blue-600 hover:text-blue-900 transition-colors"
                       title="Editar atleta" aria-label="Editar">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </a>
                    <form action="{{ route('athletes.destroy', $athlete) }}" method="POST" 
                          onsubmit="return confirm('¿Estás seguro de que deseas eliminar a este atleta? Esta acción no se puede deshacer.')"
                          class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" 
                                class="p-2 text-red-600 hover:text-red-900 transition-colors cursor-pointer"
                                title="Eliminar atleta" aria-label="Eliminar">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </form>
                </div>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="6" class="px-6 py-12 text-center text-slate-400 italic">
                <div class="flex flex-col items-center">
                    <svg class="h-12 w-12 mb-3 opacity-20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                    No se encontraron atletas.
                </div>
            </td>
        </tr>
    @endforelse

    <x-slot name="footer">
        {{ $athletes->links() }}
    </x-slot>
</x-admin.table>
@endif
</div>

<script>
const selectAllEl = document.getElementById('select-all');
if (selectAllEl) {
    selectAllEl.addEventListener('change', function() {
        const checked = this.checked;
        document.querySelectorAll('.athlete-checkbox').forEach(cb => {
            cb.checked = checked;
        });
        updateSelectedCount();
    });
}

document.querySelectorAll('.athlete-checkbox').forEach(cb => {
    cb.addEventListener('change', updateSelectedCount);
});

function updateSelectedCount() {
    const selected = document.querySelectorAll('.athlete-checkbox:checked').length;
    const countEl = document.getElementById('selected-count');
    const btn = document.getElementById('btn-convocados');
    if (countEl) countEl.textContent = selected;
    if (btn) btn.style.display = selected === 0 ? 'none' : 'inline-flex';
}

function setAthleteExportFormat(fmt) {
    const form = document.getElementById('exportAthletesForm');
    const btnExcel = document.getElementById('ath-fmt-excel');
    const btnPdf = document.getElementById('ath-fmt-pdf');
    const submit = document.getElementById('exportAthletesSubmit');
    const title = document.getElementById('exportAthletesTitle');

    if (fmt === 'pdf') {
        form.action = "{{ route('athletes.export.pdf') }}";
        title.textContent = 'Exportar Atletas a PDF';
        btnPdf.className = 'py-2 rounded-lg text-xs font-bold bg-red-600 text-white shadow-sm transition-all cursor-pointer';
        btnExcel.className = 'py-2 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-800 transition-all cursor-pointer';
        submit.className = 'px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition-all cursor-pointer';
        submit.textContent = 'Descargar PDF';
    } else {
        form.action = "{{ route('athletes.export') }}";
        title.textContent = 'Exportar Atletas a Excel';
        btnExcel.className = 'py-2 rounded-lg text-xs font-bold bg-green-600 text-white shadow-sm transition-all cursor-pointer';
        btnPdf.className = 'py-2 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-800 transition-all cursor-pointer';
        submit.className = 'px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition-all cursor-pointer';
        submit.textContent = 'Descargar Excel';
    }
}

function openAthleteExportModal(fmt) {
    setAthleteExportFormat(fmt || 'excel');
    document.getElementById('exportAthletesModal').classList.remove('hidden');
}

function closeAthleteExportModal() {
    document.getElementById('exportAthletesModal').classList.add('hidden');
}

function resetAthleteExportFilters() {
    ['exp-ath-search', 'exp-ath-category', 'exp-ath-deuda', 'exp-ath-genero', 'exp-ath-seguro', 'exp-ath-estado']
        .forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
}

function exportSelected() {
    const ids = Array.from(document.querySelectorAll('.athlete-checkbox:checked')).map(cb => cb.value);
    if (ids.length === 0) return;
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = "{{ route('athletes.export.selected') }}";
    form.setAttribute('data-turbo', 'false');
    
    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = "{{ csrf_token() }}";
    form.appendChild(csrf);
    
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'ids';
    input.value = JSON.stringify(ids);
    form.appendChild(input);
    
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

@if(auth()->user()->hasRole('Admin') || auth()->user()->hasRole('SuperAdmin'))
function toggleHabilitado(id, btn) {
    fetch(`/admin/athletes/${id}/toggle-habilitado`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        }
    })
    .then(r => r.json())
    .then(data => {
        const habilitado = data.habilitado;
        btn.dataset.habilitado = habilitado ? '1' : '0';
        btn.className = `inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold transition-all ${
            habilitado ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'
                       : 'bg-red-100 text-red-600 hover:bg-red-200'
        }`;
        btn.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${habilitado ? 'bg-emerald-500' : 'bg-red-500'}"></span>
                         ${habilitado ? 'Habilitado' : 'Inhabilitado'}`;
    });
}
@endif
</script>
@endsection
