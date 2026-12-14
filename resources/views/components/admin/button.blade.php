@props(['variant' => 'primary'])

@php
    $baseClasses = 'tactile-btn inline-flex items-center justify-center h-10 px-4 border rounded-lg shadow-xs text-xs font-semibold outline-none focus:ring-2 focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer whitespace-nowrap';
    $variants = [
        'primary' => 'border-transparent text-white bg-[#0F2C59] hover:bg-[#1a3e78] focus:ring-[#2563EB] shadow-[#0F2C59]/15',
        'danger' => 'border-transparent text-white bg-[#DC2626] hover:bg-red-700 focus:ring-red-500 shadow-red-600/20',
        'secondary' => 'border-slate-200 text-[#0F2C59] bg-white hover:bg-slate-50 focus:ring-[#2563EB] hover:border-slate-300',
        'success' => 'border-transparent text-white bg-[#10B981] hover:bg-emerald-600 focus:ring-emerald-500 shadow-emerald-600/20',
    ];
    $classes = $baseClasses . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

<button {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</button>
