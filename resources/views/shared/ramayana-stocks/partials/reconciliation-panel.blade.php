@php
    $showLocation = $showLocation ?? false;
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
        <div x-data="{ openAction: null, realQty: 0, note: '' }" class="bg-white dark:bg-slate-900 border border-amber-200/80 dark:border-amber-800/50 rounded-xl p-3.5 shadow-sm">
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
                    <button type="button" @click="openAction = openAction === 'opname' ? null : 'opname'"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors"
                        :class="openAction === 'opname' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100'">
                        Set Stok Riil Display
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

            <!-- Form Set Stok Riil Display -->
            <form x-show="openAction === 'opname'" x-cloak action="{{ route($routePrefix . '.reconciliations.resolve', $rec->id) }}" method="POST" class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row items-stretch sm:items-end gap-2.5">
                @csrf
                <input type="hidden" name="method" value="opname">
                <div class="w-full sm:w-40">
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Sisa Stok Riil Display</label>
                    <input type="number" name="real_stock_qty" min="0" x-model="realQty" required class="w-full px-3 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-800 dark:text-white font-bold">
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Catatan (opsional)</label>
                    <input type="text" name="resolution_note" placeholder="Contoh: Hitung fisik ulang di rak display" class="w-full px-3 py-1.5 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-800 dark:text-white">
                </div>
                <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition-colors shrink-0">
                    Simpan Stok Riil
                </button>
            </form>
        </div>
        @endforeach
    </div>
</div>
@endif
