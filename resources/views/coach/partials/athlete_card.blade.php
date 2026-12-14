<div onclick="toggleAthlete({{ $atleta->id }}, this)" 
     class="tactile-card olympic-surface group rounded-2xl border-2 border-slate-200/80 p-4 cursor-pointer flex flex-col items-center text-center">
    
    {{-- Hidden Checkbox for data --}}
    <input type="checkbox" class="athlete-checkbox-data hidden" value="{{ $atleta->id }}">
    
    {{-- Checkbox Indicator --}}
    <div class="absolute top-3 right-3 w-5 h-5 rounded-full border-2 border-slate-200 transition-all flex items-center justify-center group-[.border-blue-600]:bg-[#2563EB] group-[.border-blue-600]:border-[#2563EB]">
        <svg class="h-3 w-3 text-white opacity-0 group-[.border-blue-600]:opacity-100" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7" />
        </svg>
    </div>

    {{-- Imagen --}}
    <div class="relative w-20 h-20 mb-3">
        <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-[#0F2C59] to-[#DC2626] flex items-center justify-center text-white font-display font-bold text-2xl flex-shrink-0 overflow-hidden shadow-sm">
            @if($atleta->foto)
                <img src="{{ str_starts_with($atleta->foto, 'http') ? $atleta->foto : asset('storage/' . $atleta->foto) }}" 
                     class="w-full h-full object-cover" loading="lazy">
            @else
                {{ strtoupper(mb_substr($atleta->nombre,0,1).mb_substr($atleta->apellido_paterno??'',0,1)) }}
            @endif
        </div>
        
        {{-- Badge de Habilitado/Inhabilitado --}}
        <div class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full border-2 border-white shadow-sm {{ $atleta->habilitado_booleano ? 'bg-[#10B981]' : 'bg-[#DC2626]' }}" 
             title="{{ $atleta->habilitado_booleano ? 'Habilitado' : 'Inhabilitado' }}">
        </div>
    </div>

    {{-- Info Core --}}
    <h4 class="font-display text-sm font-bold text-[#0F2C59] leading-tight mb-0.5">
        {{ $atleta->nombre }} {{ $atleta->apellido_paterno }}
    </h4>
    <p class="tabular-kpi text-[11px] font-semibold text-slate-400 uppercase tracking-[0.06em] mb-3">
        CI: {{ $atleta->ci }}
    </p>

    {{-- Metadata --}}
    <div class="flex flex-wrap justify-center gap-1.5 mb-4">
        @if($atleta->fecha_nacimiento)
            <span class="tabular-kpi text-[10px] font-semibold bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">{{ \Carbon\Carbon::parse($atleta->fecha_nacimiento)->age }} años</span>
        @endif
        <span class="text-[10px] font-semibold bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">{{ $atleta->genero ?? 'N/A' }}</span>
        
        @if(isset($atleta->pagado_mes_actual))
            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full border {{ $atleta->pagado_mes_actual ? 'bg-[#ECFDF5] text-[#065F46] border-emerald-200/70' : 'bg-rose-50 text-rose-800 border-rose-200/70' }}">
                {{ $atleta->pagado_mes_actual ? 'Al Día' : 'Debe' }}
            </span>
        @endif
    </div>

    <div class="mt-auto pt-2.5 w-full border-t border-slate-100">
        <a href="{{ route('athletes.show', $atleta) }}" onclick="event.stopPropagation()" 
           class="text-xs font-semibold text-[#2563EB] hover:text-[#0F2C59] transition-colors flex items-center justify-center gap-1">
            Ver Perfil Completo
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
        </a>
    </div>
</div>
