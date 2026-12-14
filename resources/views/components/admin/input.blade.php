@props(['disabled' => false, 'label' => '', 'name' => '', 'type' => 'text', 'value' => '', 'placeholder' => ''])

<div>
    @if($label)
        <label for="{{ $name }}" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-[0.06em] mb-1.5">
            {{ $label }}
        </label>
    @endif
    <div class="relative group">
        <input 
            type="{{ $type }}" 
            name="{{ $name }}" 
            id="{{ $name }}" 
            value="{{ old($name, $value) }}"
            {{ $disabled ? 'disabled' : '' }}
            {!! $attributes->merge(['class' => 'olympic-input appearance-none block w-full px-3.5 placeholder-slate-400 text-sm text-slate-800 disabled:bg-slate-50 disabled:text-slate-500 group-hover:border-slate-300']) !!}
            placeholder="{{ $placeholder }}"
        >
    </div>
    @error($name)
        <p class="mt-1.5 text-xs text-[#DC2626] font-semibold flex items-center">
            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
            {{ $message }}
        </p>
    @enderror
</div>
