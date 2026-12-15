@php
    $showLocation = $showLocation ?? false;
    $displayTargetsByLoc = (isset($pendingReconciliations) && $pendingReconciliations->isNotEmpty())
        ? \App\Services\RamayanaStockService::getDisplayTargetsForLocations($pendingReconciliations->pluck('location_id')->all())
        : [];
@endphp

@if(isset($pendingReconciliations) && $pendingReconciliations->isNotEmpty())
<div x-data="{ expanded: false }" class="bg-amber-50/90 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 rounded-2xl p-4 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-amber-900 dark:text-amber-200">
                    Daftar Penyesuaian Stok Penjualan ({{ $pendingReconciliations->count() }} item)
                </h3>
                <p class="text-xs text-amber-800/80 dark:text-amber-300/80 mt-0.5 leading-relaxed">
                    Penjualan tetap tercatat ke omset saat stok Display kosong/kurang. Klik tombol di kanan untuk melihat atau menyesuaikan.
                </p>
            </div>
        </div>
        <button type="button" @click="expanded = !expanded"
            class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-sm transition-colors shrink-0">
            <span x-text="expanded ? 'Sembunyikan Daftar' : 'Lihat / Kelola ({{ $pendingReconciliations->count() }})'"></span>
        </button>
    </div>

    <div x-show="expanded" x-cloak class="space-y-2.5 mt-4 pt-3 border-t border-amber-200/70 dark:border-amber-800/40">
        @foreach($pendingReconciliations as $rec)
        @php
            $locTargets = $displayTargetsByLoc[(int) $rec->location_id] ?? [];
            $defaultSearch = trim(explode(' ', (string) $rec->sku)[0] ?? '');
        @endphp
        <div x-data="{
                openAction: null,
                targets: {{ Illuminate\Support\Js::from($locTargets) }},
                targetQuery: {{ Illuminate\Support\Js::from($defaultSearch) }},
                targetOpen: false,
                targetKey: '',
                targetLabel: '',
                get filteredTargets() {
                    const q = this.targetQuery.trim().toLowerCase();
                    if (!q) return this.targets.slice(0, 60);
                    return this.targets.filter(t => t.label.toLowerCase().includes(q)).slice(0, 60);
                },
                pickTarget(t) {
                    this.targetKey = t.key;
                    this.targetLabel = t.label;
                    this.targetQuery = t.label;
                    this.targetOpen = false;
                }
            }" class="bg-white dark:bg-slate-900 border border-amber-200/80 dark:border-amber-800/50 rounded-xl p-3.5 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($showLocation && $rec->location)
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-bold">
                                {{ $rec->location->name }}
                            </span>
                        @endif
                        <span class="text-sm font-bold text-slate-800 dark:text-white">{{ $rec->sku }}</span>
                        @if($rec->warna)
                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 text-[11px] font-semibold">
                                {{ $rec->warna }}
                            </span>
                        @endif
                        @if($rec->size)
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[11px] font-mono font-bold">
                                Size {{ $rec->size }}
                            </span>
                        @endif
                        <span class="px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300 text-[11px] font-bold">
                            Kurang {{ $rec->shortfall_qty }} {{ $rec->satuan }} (Terjual {{ $rec->sold_qty }})
                        </span>
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span>Tgl Jual: <strong class="text-slate-700 dark:text-slate-300">{{ optional($rec->sale_date)->format('d M Y') ?? '-' }}</strong></span>
                        <span>SPG: <strong class="text-slate-700 dark:text-slate-300">{{ $rec->user->name ?? '-' }}</strong></span>
                        @if($rec->nominal > 0)
                            <span>Nominal: <strong class="text-slate-700 dark:text-slate-300">Rp {{ number_format($rec->nominal, 0, ',', '.') }}</strong></span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" @click="openAction = openAction === 'warehouse' ? null : 'warehouse'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors"
                        :class="openAction === 'warehouse' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800 hover:bg-indigo-100'">
                        Potong Gudang
                    </button>
                    <button type="button" @click="openAction = openAction === 'display_target' ? null : 'display_target'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors"
                        :class="openAction === 'display_target' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100'">
                        Potong Stok Display
                    </button>
                    <form action="{{ route($routePrefix . '.reconciliations.resolve', $rec->id) }}" method="POST" class="inline" onsubmit="return confirm('Tandai item ini sudah selesai tanpa mengubah saldo Gudang/Display?');">
                        @csrf
                        <input type="hidden" name="method" value="dismiss">
                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 transition-colors">
                            Tandai Selesai
                        </button>
                    </form>
                </div>
            </div>

            <!-- Form Potong Gudang -->
            <form x-show="openAction === 'warehouse'" x-cloak action="{{ route($routePrefix . '.reconciliations.resolve', $rec->id) }}" method="POST" class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row items-stretch sm:items-end gap-2.5">
                @csrf
                <input type="hidden" name="method" value="warehouse">
                <div class="flex-1">
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">
                        Akan memotong <strong>{{ $rec->shortfall_qty }} {{ $rec->satuan }}</strong> dari stok Gudang item ini (jika stok Gudang cukup). Catatan opsional:
                    </label>
                    <input type="text" name="resolution_note" placeholder="Contoh: Barang langsung diambil dari stok gudang" class="w-full px-3 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-800 dark:text-white">
                </div>
                <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition-colors shrink-0">
                    Konfirmasi Potong Gudang
                </button>
            </form>

            <!-- Form Potong Stok Display (pilih item Display yang mau dipotong) -->
            <form x-show="openAction === 'display_target'" x-cloak action="{{ route($routePrefix . '.reconciliations.resolve', $rec->id) }}" method="POST" class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2.5">
                @csrf
                <input type="hidden" name="method" value="display_target">
                <input type="hidden" name="target_display_key" :value="targetKey">

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-end">
                    <div class="lg:col-span-6 relative" @click.outside="targetOpen = false">
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">
                            Pilih Barang di Display Counter yang Dipotong (<strong>{{ $rec->shortfall_qty }} {{ $rec->satuan }}</strong>)
                        </label>
                        <input type="text" x-model="targetQuery"
                            @focus="targetOpen = true"
                            @input="targetOpen = true; targetKey = ''"
                            placeholder="Ketik nama model / warna / size Display..."
                            autocomplete="off"
                            class="w-full px-3 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-800 dark:text-white font-medium">
                        <div x-show="targetOpen" x-cloak class="absolute left-0 top-full mt-1 z-30 w-full max-h-48 overflow-y-auto bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl divide-y divide-slate-100 dark:divide-slate-700">
                            <template x-for="t in filteredTargets" :key="t.key">
                                <button type="button" @click="pickTarget(t)" class="w-full text-left px-3 py-2 text-xs text-slate-700 dark:text-slate-200 hover:bg-emerald-50 dark:hover:bg-emerald-900/30" x-text="t.label"></button>
                            </template>
                            <div x-show="filteredTargets.length === 0" class="px-3 py-2.5 text-xs text-slate-400 italic">Tidak ada stok Display yang cocok di counter ini.</div>
                        </div>
                    </div>
                    <div class="lg:col-span-4">
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Catatan (opsional)</label>
                        <input type="text" name="resolution_note" placeholder="Contoh: Warna asli Hitam/Abu" class="w-full px-3 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-800 dark:text-white">
                    </div>
                    <div class="lg:col-span-2">
                        <button type="submit" :disabled="!targetKey" :class="targetKey ? 'bg-emerald-600 hover:bg-emerald-700 cursor-pointer' : 'bg-slate-300 dark:bg-slate-700 cursor-not-allowed'"
                            class="w-full px-4 py-1.5 text-white text-xs font-bold rounded-lg transition-colors">
                            Potong Display
                        </button>
                    </div>
                </div>
            </form>
        </div>
        @endforeach
    </div>
</div>
@endif
