<div class="olympic-surface rounded-2xl overflow-hidden transition-all">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-[#F8FAFC] border-b border-slate-200/80">
                <tr>
                    {{ $header }}
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-slate-100/80">
                {{ $slot }}
            </tbody>
        </table>
    </div>
    @if(isset($footer))
        <div class="px-6 py-4 bg-[#F8FAFC] border-t border-slate-200/80">
            {{ $footer }}
        </div>
    @endif
</div>
