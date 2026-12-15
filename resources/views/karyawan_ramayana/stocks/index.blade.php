@extends('layouts.master')
@section('title', 'Stok Counter Ramayana')
@section('content')
<div class="space-y-6" x-data="{
    search: '',
    areaFilter: 'counter',
    showTransferModal: false,
    transferSku: '',
    transferWarna: '',
    transferSize: '',
    transferSatuan: 'PSG',
    transferQty: 1,
    transferFrom: 'gudang',
    transferTo: 'display',
    openTransfer(sku, warna, size, satuan, maxGudang, maxDisplay) {
        this.transferSku = sku;
        this.transferWarna = warna || '';
        this.transferSize = size || '';
        this.transferSatuan = satuan || 'PSG';
        this.transferFrom = maxGudang > 0 ? 'gudang' : 'display';
        this.transferTo = this.transferFrom === 'gudang' ? 'display' : 'gudang';
        this.transferQty = 1;
        this.showTransferModal = true;
    },
    swapAreas() {
        const tmp = this.transferFrom;
        this.transferFrom = this.transferTo;
        this.transferTo = tmp;
    }
}">
    <!-- Header & Quick Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 dark:text-white tracking-tight">Stok Counter Anda</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Lokasi: <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $user->location->name ?? 'Belum diatur' }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('karyawan_ramayana.stocks.scan') }}"
               class="inline-flex items-center px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/25 transition-all">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                Scan Kertas F4
            </a>
            <a href="{{ route('karyawan_ramayana.sales.create') }}"
               class="inline-flex items-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition-all">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Input Penjualan
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 rounded-xl border border-emerald-200 dark:border-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300 rounded-xl border border-rose-200 dark:border-rose-800 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    <!-- Panel Penyesuaian Stok (Anti-Minus) -->
    @include('shared.ramayana-stocks.partials.reconciliation-panel', [
        'pendingReconciliations' => $pendingReconciliations,
        'routePrefix' => 'karyawan_ramayana.stocks',
        'showLocation' => false
    ])

    <!-- Summary Cards: Display vs Gudang vs Total -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-900/60 rounded-2xl p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Stok Display / Rak</p>
            <p class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-white mt-1">
                {{ number_format($totalDisplayStock ?? 0, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-400">PSG</span>
            </p>
            <p class="text-[11px] text-slate-400 mt-1">Otomatis berkurang saat input penjualan</p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-900/60 rounded-2xl p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Gudang Ramayana</p>
            <p class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-white mt-1">
                {{ number_format($totalGudangStock ?? 0, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-400">PSG</span>
            </p>
            <p class="text-[11px] text-slate-400 mt-1">Cadangan toko (pindahkan ke Display saat pajang)</p>
        </div>
        <div class="bg-gradient-to-br from-slate-800 to-slate-900 dark:from-slate-800 dark:to-slate-950 text-white rounded-2xl p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-300">Total Stok Counter</p>
            <p class="text-2xl sm:text-3xl font-black mt-1">
                {{ number_format($totalOverallStock ?? 0, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-300">PSG</span>
            </p>
            <p class="text-[11px] text-slate-300/80 mt-1">Display + Gudang</p>
        </div>
    </div>

    <!-- Search & Filter Area -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
        <div class="flex-1 relative">
            <input type="text" x-model="search" placeholder="Cari model sepatu, warna, atau kode barang..."
                class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white rounded-xl px-4 py-2.5 text-sm font-medium focus:ring-2 focus:ring-indigo-500">
        </div>
        <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl shrink-0">
            <button type="button" @click="areaFilter = 'counter'"
                :class="areaFilter === 'counter' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-500 dark:text-slate-400'"
                class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">Counter (D+G)</button>
            <button type="button" @click="areaFilter = 'display'"
                :class="areaFilter === 'display' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 dark:text-slate-400'"
                class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">Display</button>
            <button type="button" @click="areaFilter = 'gudang'"
                :class="areaFilter === 'gudang' ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-500 dark:text-slate-400'"
                class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">Gudang Ramayana</button>
            @if(($totalRecordStock ?? 0) != 0)
            <button type="button" @click="areaFilter = 'record'"
                :class="areaFilter === 'record' ? 'bg-slate-700 text-white shadow-sm' : 'text-slate-500 dark:text-slate-400'"
                class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">Stok Record ({{ number_format($totalRecordStock, 0, ',', '.') }})</button>
            @endif
        </div>
    </div>

    <!-- List Produk per Model + Warna -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($groupedStocks as $item)
            @php
                $displayQty = (int) ($item['total_display'] ?? 0);
                $gudangQty  = (int) ($item['total_gudang'] ?? 0);
                $recordQty  = (int) ($item['total_record'] ?? 0);
                $searchHaystack = strtolower(($item['sku'] ?? '') . ' ' . ($item['warna'] ?? '') . ' ' . ($item['kode_barang'] ?? ''));
            @endphp
            <div x-show="(search === '' || {{ Illuminate\Support\Js::from($searchHaystack) }}.includes(search.toLowerCase())) && ((areaFilter === 'counter' && ({{ $displayQty }} != 0 || {{ $gudangQty }} != 0)) || (areaFilter === 'display' && {{ $displayQty }} > 0) || (areaFilter === 'gudang' && {{ $gudangQty }} > 0) || (areaFilter === 'record' && {{ $recordQty }} != 0))"
                 class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-slate-800 dark:text-white">{{ $item['sku'] }}</h3>
                            @if(!empty($item['warna']))
                                <span class="px-2 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 text-xs font-semibold">
                                    {{ $item['warna'] }}
                                </span>
                            @endif
                        </div>
                        @if(!empty($item['kode_barang']))
                            <p class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $item['kode_barang'] }}</p>
                        @endif
                    </div>
                    <div class="text-right shrink-0 space-y-1">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 text-xs font-bold">
                            Display: {{ $displayQty }}
                        </div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300 text-xs font-bold">
                            Gudang Ramayana: {{ $gudangQty }}
                        </div>
                        @if($recordQty != 0)
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[11px] font-bold">
                            Record: {{ $recordQty }}
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Ukuran -->
                <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                    @foreach($item['sizes'] as $size => $detail)
                        @php
                            $dQty = (int) ($detail['display_qty'] ?? 0);
                            $gQty = (int) ($detail['gudang_qty'] ?? 0);
                            $rQty = (int) ($detail['record_qty'] ?? 0);
                        @endphp
                        <button type="button"
                            x-show="(areaFilter === 'counter' && ({{ $dQty }} != 0 || {{ $gQty }} != 0)) || (areaFilter === 'display' && {{ $dQty }} > 0) || (areaFilter === 'gudang' && {{ $gQty }} > 0) || (areaFilter === 'record' && {{ $rQty }} != 0)"
                            @click="openTransfer({{ Illuminate\Support\Js::from($item['sku']) }}, {{ Illuminate\Support\Js::from($item['warna'] ?? '') }}, {{ Illuminate\Support\Js::from((string) $size) }}, {{ Illuminate\Support\Js::from($detail['satuan'] ?? 'PSG') }}, {{ $gQty }}, {{ $dQty }})"
                            title="Klik untuk pindah Gudang ↔ Display"
                            class="px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 hover:border-indigo-400 text-left transition-colors">
                            <div class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                {{ $size !== '' ? 'Size ' . $size : 'All Size' }}
                            </div>
                            <div class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">
                                <span class="text-indigo-600 dark:text-indigo-400 font-bold">D:{{ $dQty }}</span>
                                &bull;
                                <span class="text-amber-600 dark:text-amber-400 font-bold">G:{{ $gQty }}</span>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-10 text-center text-slate-400 text-sm">
                Belum ada stok di counter Anda. Gunakan tombol <strong>Scan Kertas F4</strong> untuk mengisi stok dari Laporan Stok Harian.
            </div>
        @endforelse
    </div>

    <!-- Modal Transfer Gudang <-> Display -->
    <div x-show="showTransferModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70">
        <div @click.outside="showTransferModal = false" class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-5 border border-slate-200 dark:border-slate-800 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Pindah Stok Display ↔ Gudang</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                <strong x-text="transferSku"></strong>
                <span x-show="transferWarna" x-text="'[' + transferWarna + ']'"></span>
                <span x-show="transferSize" x-text="'Size ' + transferSize"></span>
            </p>

            <form action="{{ route('karyawan_ramayana.stocks.transfer') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <input type="hidden" name="sku" :value="transferSku">
                <input type="hidden" name="warna" :value="transferWarna">
                <input type="hidden" name="size" :value="transferSize">
                <input type="hidden" name="satuan" :value="transferSatuan">
                <input type="hidden" name="from_area" :value="transferFrom">
                <input type="hidden" name="to_area" :value="transferTo">

                <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                    <div>
                        Dari: <span class="uppercase text-indigo-600 dark:text-indigo-400" x-text="transferFrom"></span>
                    </div>
                    <button type="button" @click="swapAreas()" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                        ⇄ Tukar Arah
                    </button>
                    <div>
                        Ke: <span class="uppercase text-emerald-600 dark:text-emerald-400" x-text="transferTo"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">Jumlah (<span x-text="transferSatuan"></span>)</label>
                    <input type="number" name="qty" min="1" x-model="transferQty" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white font-bold">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showTransferModal = false" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">Pindahkan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
