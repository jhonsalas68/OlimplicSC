@extends('layouts.admin')

@section('title', 'Papelera de Recuperación')

@section('content')
<div x-data="{ tab: 'athletes' }">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl sm:text-[32px] font-bold text-[#0F2C59] leading-tight">Papelera de Recuperación</h1>
            <p class="text-sm text-slate-500 mt-1">Restaura atletas o pagos eliminados por error, o bórralos definitivamente.</p>
        </div>
        <div class="olympic-surface inline-flex p-1 rounded-xl self-start">
            <button type="button" @click="tab = 'athletes'"
                    :class="tab === 'athletes' ? 'bg-[#0F2C59] text-white shadow-xs' : 'text-slate-600 hover:text-[#0F2C59]'"
                    class="tactile-btn px-4 py-2 rounded-lg text-xs font-semibold cursor-pointer">
                Atletas ({{ $athletes->count() }})
            </button>
            <button type="button" @click="tab = 'payments'"
                    :class="tab === 'payments' ? 'bg-[#0F2C59] text-white shadow-xs' : 'text-slate-600 hover:text-[#0F2C59]'"
                    class="tactile-btn px-4 py-2 rounded-lg text-xs font-semibold cursor-pointer">
                Pagos ({{ $payments->count() }})
            </button>
        </div>
    </div>

    {{-- Pestaña Atletas Eliminados --}}
    <div x-show="tab === 'athletes'" class="olympic-surface rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-3">Atleta</th>
                        <th class="px-6 py-3">C.I.</th>
                        <th class="px-6 py-3">Categoría</th>
                        <th class="px-6 py-3">Eliminado el</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($athletes as $a)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 font-bold text-slate-800">{{ trim("{$a->nombre} {$a->apellido_paterno} {$a->apellido_materno}") }}</td>
                            <td class="px-6 py-3.5 text-slate-600 font-medium">{{ $a->ci }}</td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $a->category->nombre ?? '—' }}</td>
                            <td class="px-6 py-3.5 text-slate-500 text-xs">{{ $a->deleted_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <form action="{{ route('superadmin.papelera.athletes.restore', $a->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 rounded-lg text-xs font-bold transition-colors cursor-pointer">
                                            Restaurar
                                        </button>
                                    </form>
                                    @role('SuperAdmin')
                                    <form action="{{ route('superadmin.papelera.athletes.force-delete', $a->id) }}" method="POST"
                                          onsubmit="return confirm('¿Eliminar definitivamente a este atleta y sus fotos en R2? Esta acción NO se puede deshacer.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 rounded-lg text-xs font-bold transition-colors cursor-pointer">
                                            Borrar definitivo
                                        </button>
                                    </form>
                                    @endrole
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400 italic">No hay atletas en la papelera.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pestaña Pagos Eliminados --}}
    <div x-show="tab === 'payments'" x-cloak class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-3">Atleta</th>
                        <th class="px-6 py-3">Concepto</th>
                        <th class="px-6 py-3">Monto</th>
                        <th class="px-6 py-3">Eliminado el</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($payments as $p)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 font-bold text-slate-800">
                                {{ $p->athlete ? trim("{$p->athlete->nombre} {$p->athlete->apellido_paterno}") : 'Atleta eliminado' }}
                            </td>
                            <td class="px-6 py-3.5 text-slate-600">
                                {{ ucfirst(str_replace('_', ' ', $p->concepto)) }}
                                @if($p->mes_correspondiente) <span class="text-xs text-slate-400">({{ $p->mes_correspondiente }})</span> @endif
                            </td>
                            <td class="px-6 py-3.5 font-bold text-slate-900">Bs. {{ number_format($p->monto, 2) }}</td>
                            <td class="px-6 py-3.5 text-slate-500 text-xs">{{ $p->deleted_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <form action="{{ route('superadmin.papelera.payments.restore', $p->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 rounded-lg text-xs font-bold transition-colors cursor-pointer">
                                            Restaurar
                                        </button>
                                    </form>
                                    @role('SuperAdmin')
                                    <form action="{{ route('superadmin.papelera.payments.force-delete', $p->id) }}" method="POST"
                                          onsubmit="return confirm('¿Eliminar definitivamente este pago? Esta acción NO se puede deshacer.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 rounded-lg text-xs font-bold transition-colors cursor-pointer">
                                            Borrar definitivo
                                        </button>
                                    </form>
                                    @endrole
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400 italic">No hay pagos en la papelera.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
