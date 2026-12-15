<!-- Mobile Counter Card View -->
<div class="md:hidden space-y-3 mt-4">
    @forelse($counterStats as $counter)
    <div x-show="search === '' || {{ Illuminate\Support\Js::from(strtolower($counter['spg_name'] . ' ' . $counter['location'])) }}.includes(search.toLowerCase())"
         class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="text-sm font-bold text-slate-800 dark:text-white">{{ $counter['location'] }}</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">SPG: <strong class="text-slate-700 dark:text-slate-300">{{ $counter['spg_name'] }}</strong></div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-bold">
                    {{ $counter['total_sku'] }} SKU
                </span>
                @if(($counter['pending_count'] ?? 0) > 0)
                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[11px] font-bold">
                        {{ $counter['pending_count'] }} Selisih
                    </span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-4 gap-1.5 text-center">
            <div class="p-2 rounded-xl bg-indigo-50 dark:bg-indigo-900/30">
                <div class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400">Display</div>
                <div class="text-xs font-black text-indigo-800 dark:text-indigo-200">{{ number_format($counter['display_stock'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="p-2 rounded-xl bg-amber-50 dark:bg-amber-900/30">
                <div class="text-[10px] font-bold text-amber-600 dark:text-amber-400">Gudang Ramayana</div>
                <div class="text-xs font-black text-amber-800 dark:text-amber-200">{{ number_format($counter['gudang_stock'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="p-2 rounded-xl bg-emerald-50 dark:bg-emerald-900/30">
                <div class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">Counter</div>
                <div class="text-xs font-black text-emerald-800 dark:text-emerald-200">{{ number_format($counter['total_stock'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="p-2 rounded-xl bg-slate-100 dark:bg-slate-800">
                <div class="text-[10px] font-bold text-slate-500 dark:text-slate-400">Record</div>
                <div class="text-xs font-black text-slate-700 dark:text-slate-200">{{ number_format($counter['record_stock'] ?? 0, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="flex items-center gap-2 pt-1">
            <a href="{{ route($routePrefix . '.show', $counter['user_id']) }}?date={{ $filterDate }}"
               class="flex-1 inline-flex items-center justify-center px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition-colors">
                Detail Stok
            </a>
            @if(!empty($counter['location_id']))
            <a href="{{ route($routePrefix . '.scan', ['location_id' => $counter['location_id']]) }}"
               class="inline-flex items-center justify-center px-3 py-2 bg-indigo-50 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 rounded-xl text-xs font-bold transition-colors">
                Scan F4
            </a>
            @endif
        </div>
    </div>
    @empty
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-8 text-center text-slate-500 text-sm">
        Belum ada Karyawan Ramayana.
    </div>
    @endforelse
</div>
