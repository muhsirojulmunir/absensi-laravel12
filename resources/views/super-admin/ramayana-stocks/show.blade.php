@extends('layouts.master')
@section('title', 'Kartu Stock - ' . ($user->location->name ?? $user->name))
@section('content')

<!-- SheetJS untuk Export Excel | JSZip untuk ZIP -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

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
    openTransfer(sku, warna, size, satuan, maxGudang) {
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
    },
    showEditModal: false,
    editSku: '',
    editWarna: '',
    editSize: '',
    editSatuan: 'PSG',
    editArea: 'display',
    editQty: 0,
    editSaving: false,
    openEdit(sku, warna, size, satuan, dQty, gQty) {
        this.editSku = sku;
        this.editWarna = warna || '';
        this.editSize = size || '';
        this.editSatuan = satuan || 'PSG';
        this.editArea = 'display';
        this.editQty = dQty;
        this._dQty = dQty;
        this._gQty = gQty;
        this.showEditModal = true;
    },
    async saveEditStock() {
        this.editSaving = true;
        try {
            const res = await fetch('{{ route('super-admin.ramayana-stocks.scan.commit') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: JSON.stringify({
                    location_id: {{ (int) ($user->location_id ?? 0) }},
                    stock_area: this.editArea,
                    mode: 'opname',
                    items: [{ sku: this.editSku, warna: this.editWarna, size: this.editSize, satuan: this.editSatuan, qty: Math.max(0, parseInt(this.editQty, 10) || 0) }]
                })
            });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.message || 'Gagal menyimpan');
            window.location.reload();
        } catch (e) {
            alert(e.message || 'Gagal menyimpan perubahan stok');
        } finally {
            this.editSaving = false;
        }
    },
    showAddManualModal: false,
    manualSku: '',
    manualWarna: '',
    manualSize: '',
    manualSatuan: 'PSG',
    manualArea: 'display',
    manualMode: 'add',
    manualQty: 1,
    manualSaving: false,
    openAddManual() {
        this.manualSku = '';
        this.manualWarna = '';
        this.manualSize = '';
        this.manualSatuan = 'PSG';
        this.manualArea = 'display';
        this.manualMode = 'add';
        this.manualQty = 1;
        this.showAddManualModal = true;
    },
    async saveAddManual() {
        if (!this.manualSku.trim()) {
            alert('Nama Barang / Model wajib diisi.');
            return;
        }
        this.manualSaving = true;
        try {
            const res = await fetch('{{ route('super-admin.ramayana-stocks.scan.commit') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: JSON.stringify({
                    location_id: {{ (int) ($user->location_id ?? 0) }},
                    stock_area: this.manualArea,
                    mode: this.manualMode,
                    items: [{
                        sku: this.manualSku.trim(),
                        warna: this.manualWarna.trim(),
                        size: this.manualSize.trim(),
                        satuan: this.manualSatuan.trim() || 'PSG',
                        qty: Math.max(0, parseInt(this.manualQty, 10) || 0)
                    }]
                })
            });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.message || 'Gagal menyimpan');
            window.location.reload();
        } catch (e) {
            alert(e.message || 'Gagal menambah stok manual');
        } finally {
            this.manualSaving = false;
        }
    }
}">
    <!-- Header & Actions -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <a href="{{ route('super-admin.ramayana-stocks.index') }}?date={{ $filterDate }}" class="inline-flex items-center text-sm font-medium text-slate-500 hover:text-blue-600 mb-2 transition-colors">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Kembali ke Daftar Counter
            </a>
            <h2 class="text-2xl font-bold text-slate-800 dark:text-white tracking-tight">Kartu Stock</h2>
            <p class="text-sm font-semibold text-blue-600 dark:text-blue-400 mt-1">
                {{ $user->name }} - {{ $user->location->name ?? 'Belum Ada Lokasi' }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2 mt-4 sm:mt-0">
            <button type="button" @click="openAddManual()" class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white hover:bg-emerald-700 rounded-xl text-sm font-bold shadow-sm transition-all">
                + Tambah Stok Manual
            </button>
            <a href="{{ route('super-admin.ramayana-stocks.scan', ['location_id' => $user->location_id]) }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white hover:bg-indigo-700 rounded-xl text-sm font-bold shadow-sm transition-all">
                Scan Kertas F4
            </a>
            <a href="{{ route('super-admin.ramayana-stocks.incoming.create', $user->id) }}" class="inline-flex items-center px-4 py-2 bg-blue-100 text-blue-700 hover:bg-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-800/50 rounded-xl text-sm font-bold shadow-sm transition-all">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Barang Masuk
            </a>
            <a href="{{ route('super-admin.ramayana-stocks.incoming.history', $user->id) }}" class="inline-flex items-center px-4 py-2 bg-purple-100 text-purple-700 hover:bg-purple-200 dark:bg-purple-900/30 dark:text-purple-400 dark:hover:bg-purple-800/50 rounded-xl text-sm font-bold shadow-sm transition-all">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                Riwayat Barang Masuk
            </a>
            <button id="btn-zip" onclick="exportToZipA4(this)" class="inline-flex items-center px-4 py-2 bg-emerald-100 text-emerald-700 hover:bg-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-400 dark:hover:bg-emerald-800/50 rounded-xl text-sm font-bold shadow-sm transition-all">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                Download ZIP (A4)
            </button>
            <button onclick="exportToExcel()" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-green-500/30 transition-all transform hover:-translate-y-0.5">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                Export Excel
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 rounded-xl border border-emerald-200 dark:border-emerald-800 text-sm font-medium">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300 rounded-xl border border-rose-200 dark:border-rose-800 text-sm font-medium">{{ session('error') }}</div>
    @endif

    @include('shared.ramayana-stocks.partials.reconciliation-panel', [
        'pendingReconciliations' => $pendingReconciliations ?? collect(),
        'routePrefix' => 'super-admin.ramayana-stocks',
        'showLocation' => false
    ])

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-900/60 rounded-2xl p-4 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Display Counter</p>
            <p class="text-2xl font-black text-slate-800 dark:text-white mt-1">{{ number_format($totalDisplay ?? 0, 0, ',', '.') }} <span class="text-xs text-slate-400">PSG</span></p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-900/60 rounded-2xl p-4 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Gudang Ramayana</p>
            <p class="text-2xl font-black text-slate-800 dark:text-white mt-1">{{ number_format($totalGudang ?? 0, 0, ',', '.') }} <span class="text-xs text-slate-400">PSG</span></p>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-900/60 rounded-2xl p-4 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Total Riil Counter</p>
            <p class="text-2xl font-black text-slate-800 dark:text-white mt-1">{{ number_format($totalOverallStock, 0, ',', '.') }} <span class="text-xs text-slate-400">PSG</span></p>
        </div>
        <div class="bg-slate-50 dark:bg-slate-800/70 border border-slate-300 dark:border-slate-700 rounded-2xl p-4 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-300">Stok Internal Record (Ref)</p>
            <p class="text-2xl font-black text-slate-700 dark:text-white mt-1">{{ number_format($totalRecord ?? 0, 0, ',', '.') }} <span class="text-xs text-slate-400">ITEMS</span></p>
        </div>
    </div>

    <!-- Filter Bar: Search + Tanggal -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <form action="{{ route('super-admin.ramayana-stocks.show', $user->id) }}" method="GET" class="flex flex-col sm:flex-row items-end gap-3">
            <div class="flex-1 w-full">
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Cari di Kartu Stock</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </span>
                    <input type="text" x-model="search" placeholder="Ketik nama atau kode barang..." style="padding-left: 2.5rem;" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white rounded-xl focus:ring-2 focus:ring-blue-500 p-2.5 transition-colors font-medium">
                </div>
            </div>
            <div class="w-full sm:w-auto">
                <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">
                    <svg class="w-3.5 h-3.5 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    Tanggal
                </label>
                <input type="date" name="date" value="{{ $filterDate }}" onchange="this.form.submit()" class="w-full sm:w-48 bg-slate-50 dark:bg-slate-800/50 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white rounded-xl focus:ring-2 focus:ring-blue-500 p-2.5 transition-colors font-medium">
            </div>
        </form>
        <div class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400 mt-4 pt-3 border-t border-slate-100 dark:border-slate-800">
            <svg class="w-4 h-4 text-blue-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            Menampilkan stok per tanggal: <span class="font-bold text-slate-700 dark:text-slate-300">{{ \Carbon\Carbon::parse($filterDate)->translatedFormat('d F Y') }}</span>
            @if($filterDate !== \Carbon\Carbon::today()->toDateString())
                <a href="{{ route('super-admin.ramayana-stocks.show', $user->id) }}" class="ml-2 text-blue-500 hover:text-blue-700 font-semibold underline">Reset ke Hari Ini</a>
            @endif
            <div class="ml-auto flex flex-wrap items-center gap-1 bg-slate-100 dark:bg-slate-800 p-1 rounded-lg">
                <button type="button" @click="areaFilter = 'counter'" :class="areaFilter === 'counter' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-sm' : 'text-slate-500'" class="px-2.5 py-1 rounded text-xs font-bold">Counter (D+G)</button>
                <button type="button" @click="areaFilter = 'display'" :class="areaFilter === 'display' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500'" class="px-2.5 py-1 rounded text-xs font-bold">Display</button>
                <button type="button" @click="areaFilter = 'gudang'" :class="areaFilter === 'gudang' ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-500'" class="px-2.5 py-1 rounded text-xs font-bold">Gudang Ramayana</button>
                <button type="button" @click="areaFilter = 'record'" :class="areaFilter === 'record' ? 'bg-slate-700 text-white shadow-sm' : 'text-slate-500'" class="px-2.5 py-1 rounded text-xs font-bold">Stok Record (Ref)</button>
                <button type="button" @click="areaFilter = 'all'" :class="areaFilter === 'all' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-500'" class="px-2.5 py-1 rounded text-xs font-bold">Semua</button>
            </div>
        </div>
    </div>

    <!-- Kartu Stock Area -->
    <div id="kartu-stock-area" class="bg-white overflow-hidden" style="padding: 20px; font-family: Arial, sans-serif; color: #000; border: 1px solid #d1d5db; min-height: 500px;">

        <!-- Header Laporan -->
        <div class="text-center mb-6">
            <h1 style="font-size: 24px; font-weight: bold; margin: 0; text-transform: uppercase;">JAYA MANDIRI</h1>
            <h2 style="font-size: 20px; font-weight: bold; margin: 5px 0 0 0;">Laporan Posisi Persediaan (Qty) ({{ $user->location->name ?? 'RAMAYANA' }})</h2>
            <p style="font-size: 16px; font-weight: bold; margin: 5px 0 0 0;">Per Tanggal : {{ \Carbon\Carbon::parse($filterDate)->format('d-m-Y') }}</p>
        </div>

        <!-- Tabel (responsive scroll di HP) -->
        <div class="overflow-x-auto -mx-2 px-2">
        <table id="stock-table" style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <thead>
                <tr>
                    <th style="border: 1px solid #000; padding: 10px; background-color: #1e3a5f; color: #fff; width: 5%; text-align: center; font-weight: bold;">No</th>
                    <th style="border: 1px solid #000; padding: 10px; background-color: #1e3a5f; color: #fff; width: 15%; text-align: left; font-weight: bold;">Kode Barang</th>
                    <th onclick="sortTable('name')" style="border: 1px solid #000; padding: 10px; background-color: #1e3a5f; color: #fff; width: 32%; text-align: left; font-weight: bold; cursor: pointer; user-select: none;">
                        Nama Barang <span id="sort-name-icon" style="font-size: 11px; margin-left: 4px; opacity: 0.9;">↑</span>
                    </th>
                    <th style="border: 1px solid #000; padding: 10px; background-color: #1e3a5f; color: #fff; width: 14%; text-align: left; font-weight: bold;">Warna</th>
                    <th onclick="sortTable('qty')" style="border: 1px solid #000; padding: 10px; background-color: #1e3a5f; color: #fff; width: 14%; text-align: center; font-weight: bold; cursor: pointer; user-select: none;">
                        Total Quantity <span id="sort-qty-icon" style="font-size: 11px; margin-left: 4px; opacity: 0.8;">⇅</span>
                    </th>
                    <th style="border: 1px solid #000; padding: 10px; background-color: #1e3a5f; color: #fff; width: 22%; text-align: left; font-weight: bold;">Display / Gudang Ramayana / Record</th>
                </tr>
            </thead>
            <tbody>
                @php $rowNo = 1; @endphp
                @forelse($flatStocks as $stock)
                @php
                    $isEven = $rowNo % 2 === 0;
                    $dQty = (int) ($stock['display_qty'] ?? $stock['qty'] ?? 0);
                    $gQty = (int) ($stock['gudang_qty'] ?? 0);
                    $rQty = (int) ($stock['record_qty'] ?? 0);
                    $hay = strtolower(($stock['sku'] ?? '') . ' ' . ($stock['warna'] ?? '') . ' ' . ($stock['kode_barang'] ?? ''));
                @endphp
                <tr x-show="(search === '' || {{ Illuminate\Support\Js::from($hay) }}.includes(search.toLowerCase())) && (areaFilter === 'all' || (areaFilter === 'counter' && ({{ $dQty }} != 0 || {{ $gQty }} != 0)) || (areaFilter === 'display' && {{ $dQty }} > 0) || (areaFilter === 'gudang' && {{ $gQty }} > 0) || (areaFilter === 'record' && {{ $rQty }} != 0))"
                    data-orig-index="{{ $rowNo - 1 }}"
                    data-name="{{ strtolower($stock['sku'] ?? '') }}@if(!empty($stock['warna'])) [{{ strtolower($stock['warna']) }}]@endif @if(!empty($stock['size'])) {{ strtolower($stock['size']) }}@endif"
                    data-qty="{{ $stock['qty'] }}"
                    style="background-color: {{ $isEven ? '#eef2ff' : '#ffffff' }};">
                    <td style="border: 1px solid #c0c0c0; padding: 8px; text-align: center; color: #666;">{{ $rowNo++ }}</td>
                    <td style="border: 1px solid #c0c0c0; padding: 8px; font-family: monospace; font-weight: bold;">{{ $stock['kode_barang'] ?: '-' }}</td>
                    <td style="border: 1px solid #c0c0c0; padding: 8px;">{{ $stock['sku'] }}@if(!empty($stock['size'])) {{ $stock['size'] }} @endif</td>
                    <td style="border: 1px solid #c0c0c0; padding: 8px; color: #334155;">{{ $stock['warna'] ?: '-' }}</td>
                    <td style="border: 1px solid #c0c0c0; padding: 8px; text-align: center; font-weight: bold; color: {{ $stock['qty'] < 0 ? '#dc2626' : ($stock['qty'] == 0 ? '#d97706' : '#059669') }};">{{ number_format($stock['qty'], 2, '.', '') }} {{ $stock['satuan'] }}</td>
                    <td style="border: 1px solid #c0c0c0; padding: 8px; font-size: 12px;">
                        <div class="flex items-center justify-between gap-2">
                            <span><strong>D:</strong> {{ $dQty }} | <strong>G:</strong> {{ $gQty }} @if($rQty != 0) | <span style="color:#475569;"><strong>Rec:</strong> {{ $rQty }}</span>@endif</span>
                            @if($dQty > 0 || $gQty > 0)
                            <div class="flex items-center gap-1">
                                <button type="button"
                                    @click="openEdit({{ Illuminate\Support\Js::from($stock['sku']) }}, {{ Illuminate\Support\Js::from($stock['warna'] ?? '') }}, {{ Illuminate\Support\Js::from((string) ($stock['size'] ?? '')) }}, {{ Illuminate\Support\Js::from($stock['satuan'] ?? 'PSG') }}, {{ $dQty }}, {{ $gQty }})"
                                    class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-[11px] font-bold">
                                    Edit
                                </button>
                                <button type="button"
                                    @click="openTransfer({{ Illuminate\Support\Js::from($stock['sku']) }}, {{ Illuminate\Support\Js::from($stock['warna'] ?? '') }}, {{ Illuminate\Support\Js::from((string) ($stock['size'] ?? '')) }}, {{ Illuminate\Support\Js::from($stock['satuan'] ?? 'PSG') }}, {{ $gQty }})"
                                    class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-[11px] font-bold">
                                    Pindah
                                </button>
                            </div>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="border: 1px solid #000; padding: 20px; text-align: center;">
                        Belum ada data persediaan.
                    </td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background-color: #1e3a5f;">
                    <td colspan="4" style="border: 1px solid #000; padding: 10px; font-weight: bold; text-align: right; color: #fff;">TOTAL :</td>
                    <td style="border: 1px solid #000; padding: 10px; font-weight: bold; text-align: center; color: #fff;">{{ number_format($totalOverallStock, 2, '.', '') }}</td>
                    <td style="border: 1px solid #000; padding: 10px; color: #fff;"></td>
                </tr>
            </tfoot>
        </table>
        </div>
    </div>

    <!-- Modal Tambah Stok Manual -->
    <div x-show="showAddManualModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70">
        <div @click.outside="showAddManualModal = false" class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-5 border border-slate-200 dark:border-slate-800 shadow-2xl space-y-3">
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Tambah Stok Manual</h3>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">Area Tujuan</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="manualArea = 'display'" :class="manualArea === 'display' ? 'bg-indigo-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'" class="py-2 rounded-xl text-xs font-bold">Display Counter</button>
                    <button type="button" @click="manualArea = 'gudang'" :class="manualArea === 'gudang' ? 'bg-amber-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'" class="py-2 rounded-xl text-xs font-bold">Gudang Ramayana</button>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">Mode Input</label>
                <select x-model="manualMode" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-white">
                    <option value="add">Tambah ke Stok yang Ada</option>
                    <option value="opname">Set Stok Riil (Timpa angka item ini)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">Nama Barang / Model <span class="text-rose-500">*</span></label>
                <input type="text" x-model="manualSku" placeholder="cth: BlackHawk (S) 0325" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white font-semibold">
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">Warna</label>
                    <input type="text" x-model="manualWarna" placeholder="Htm/Pth" class="w-full px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">Size</label>
                    <input type="text" x-model="manualSize" placeholder="38" class="w-full px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs text-center font-mono text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">Qty</label>
                    <input type="number" min="0" x-model.number="manualQty" class="w-full px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs text-center font-bold text-slate-900 dark:text-white">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="showAddManualModal = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold">Batal</button>
                <button type="button" @click="saveAddManual()" :disabled="manualSaving" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold" x-text="manualSaving ? 'Menyimpan...' : 'Simpan Stok'"></button>
            </div>
        </div>
    </div>

    <!-- Modal Edit Stok Riil -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70">
        <div @click.outside="showEditModal = false" class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-5 border border-slate-200 dark:border-slate-800 shadow-2xl space-y-3">
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Edit Stok Riil</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                <strong x-text="editSku"></strong>
                <span x-show="editWarna" x-text="'[' + editWarna + ']'"></span>
                <span x-show="editSize" x-text="'Size ' + editSize"></span>
            </p>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">Area Stok</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="editArea = 'display'; editQty = _dQty" :class="editArea === 'display' ? 'bg-indigo-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'" class="py-2 rounded-xl text-xs font-bold">Display</button>
                    <button type="button" @click="editArea = 'gudang'; editQty = _gQty" :class="editArea === 'gudang' ? 'bg-amber-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'" class="py-2 rounded-xl text-xs font-bold">Gudang Ramayana</button>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1">Jumlah Stok Riil (<span x-text="editSatuan"></span>)</label>
                <input type="number" min="0" x-model.number="editQty" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white font-bold">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold">Batal</button>
                <button type="button" @click="saveEditStock()" :disabled="editSaving" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold" x-text="editSaving ? 'Menyimpan...' : 'Simpan Stok'"></button>
            </div>
        </div>
    </div>

    <!-- Modal Transfer Gudang <-> Display -->
    <div x-show="showTransferModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70">
        <div @click.outside="showTransferModal = false" class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-5 border border-slate-200 dark:border-slate-800 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Pindah Stok Display ↔ Gudang Ramayana</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                <strong x-text="transferSku"></strong>
                <span x-show="transferWarna" x-text="'[' + transferWarna + ']'"></span>
                <span x-show="transferSize" x-text="'Size ' + transferSize"></span>
            </p>
            <form action="{{ route('super-admin.ramayana-stocks.transfer') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                <input type="hidden" name="location_id" value="{{ $user->location_id }}">
                <input type="hidden" name="store_user_id" value="{{ $user->id }}">
                <input type="hidden" name="sku" :value="transferSku">
                <input type="hidden" name="warna" :value="transferWarna">
                <input type="hidden" name="size" :value="transferSize">
                <input type="hidden" name="satuan" :value="transferSatuan">
                <input type="hidden" name="from_area" :value="transferFrom">
                <input type="hidden" name="to_area" :value="transferTo">
                <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                    <div>Dari: <span class="uppercase text-indigo-600" x-text="transferFrom"></span></div>
                    <button type="button" @click="swapAreas()" class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">⇄ Tukar Arah</button>
                    <div>Ke: <span class="uppercase text-emerald-600" x-text="transferTo"></span></div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1">Jumlah (<span x-text="transferSatuan"></span>)</label>
                    <input type="number" name="qty" min="1" x-model="transferQty" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white font-bold">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showTransferModal = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">Pindahkan</button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
// ── SORTING ──────────────────────────────────────────────────────────────────
// Default: Nama Barang A→Z (dir=1) saat halaman pertama load
const sortState = { col: 'name', dir: 1 };

function applySort() {
    const tbody = document.querySelector('#stock-table tbody');
    const rows  = Array.from(tbody.querySelectorAll('tr[data-orig-index]'));

    const icons = { 1: '↑', 2: '↓', 0: '⇅' };
    document.getElementById('sort-name-icon').textContent = sortState.col === 'name' ? icons[sortState.dir] : '⇅';
    document.getElementById('sort-qty-icon').textContent  = sortState.col === 'qty'  ? icons[sortState.dir] : '⇅';

    if (sortState.dir === 0) {
        rows.sort((a, b) => parseInt(a.dataset.origIndex) - parseInt(b.dataset.origIndex));
    } else {
        rows.sort((a, b) => {
            if (sortState.col === 'name') {
                const va = a.dataset.name || '';
                const vb = b.dataset.name || '';
                return sortState.dir === 1 ? va.localeCompare(vb) : vb.localeCompare(va);
            } else {
                const va = parseFloat(a.dataset.qty) || 0;
                const vb = parseFloat(b.dataset.qty) || 0;
                return sortState.dir === 1 ? va - vb : vb - va;
            }
        });
    }

    rows.forEach((row, i) => {
        tbody.appendChild(row);
        row.cells[0].textContent    = i + 1;
        row.style.backgroundColor   = (i % 2 !== 0) ? '#eef2ff' : '#ffffff';
    });
}

function sortTable(col) {
    if (sortState.col === col) {
        // name: 1(A-Z) → 2(Z-A) → 1(A-Z) — tidak ada default/reset untuk name
        // qty : 1(kecil-besar) → 2(besar-kecil) → 0(default) → 1 dst
        if (col === 'name') {
            sortState.dir = sortState.dir === 1 ? 2 : 1;
        } else {
            sortState.dir = (sortState.dir + 1) % 3;
        }
    } else {
        sortState.col = col;
        sortState.dir = 1;
    }
    applySort();
}

// Jalankan default sort A→Z saat halaman selesai load
document.addEventListener('DOMContentLoaded', () => applySort());

// ── EXPORT ZIP A4 (Canvas API — tanpa html2canvas, jauh lebih cepat) ─────────
async function exportToZipA4(btn) {
    const originalHTML  = btn.innerHTML;
    btn.disabled        = true;

    const ROWS_PER_PAGE = 30;
    const PW = 1123, PH = 794; // landscape A4 px @96dpi — lebih lebar untuk tabel

    const allRows     = Array.from(document.querySelectorAll('#stock-table tbody tr[data-orig-index]'));
    const visibleRows = allRows.filter(r => r.style.display !== 'none');
    const totalPages  = Math.max(1, Math.ceil(visibleRows.length / ROWS_PER_PAGE));

    const locationName  = '{{ Str::slug($user->location->name ?? "RAMAYANA") }}';
    const filterDateStr = '{{ \Carbon\Carbon::parse($filterDate)->format("d-m-Y") }}';
    const locationLabel = '{{ $user->location->name ?? "RAMAYANA" }}';
    const totalStock    = '{{ number_format($totalOverallStock, 2, ".", "") }}';

    const zip = new JSZip();

    // Warna
    const C_HEADER = '#1e3a5f';
    const C_EVEN   = '#eef2ff';
    const C_WHITE  = '#ffffff';
    const C_BORDER = '#c0c0c0';
    const C_DARK   = '#000000';

    // Helper: wrap text dalam lebar tertentu (canvas measureText)
    function wrapText(ctx, text, maxWidth) {
        const words = String(text).split(' ');
        const lines = [];
        let line    = '';
        for (const word of words) {
            const test = line ? line + ' ' + word : word;
            if (ctx.measureText(test).width > maxWidth && line) {
                lines.push(line);
                line = word;
            } else {
                line = test;
            }
        }
        if (line) lines.push(line);
        return lines.length ? lines : [''];
    }

    for (let page = 0; page < totalPages; page++) {
        btn.innerHTML = `Memproses halaman ${page + 1}/${totalPages}...`;

        const pageRows = visibleRows.slice(page * ROWS_PER_PAGE, (page + 1) * ROWS_PER_PAGE);

        const canvas  = document.createElement('canvas');
        canvas.width  = PW * 2; // retina 2x
        canvas.height = PH * 2;
        const ctx     = canvas.getContext('2d');
        ctx.scale(2, 2); // scale up untuk ketajaman

        // Background putih
        ctx.fillStyle = C_WHITE;
        ctx.fillRect(0, 0, PW, PH);

        // ── Header laporan ──
        ctx.fillStyle = C_DARK;
        ctx.textAlign = 'center';

        ctx.font = 'bold 18px Arial';
        ctx.fillText('JAYA MANDIRI', PW / 2, 36);

        ctx.font = 'bold 13px Arial';
        ctx.fillText(`Laporan Posisi Persediaan (Qty) (${locationLabel})`, PW / 2, 56);

        ctx.font = 'bold 11px Arial';
        ctx.fillText(`Per Tanggal : ${filterDateStr.replace(/-/g, '/')}`, PW / 2, 74);

        ctx.font = '10px Arial';
        ctx.fillStyle = '#666';
        ctx.fillText(`Halaman ${page + 1} / ${totalPages}`, PW / 2, 90);

        // ── Tabel ──
        const tableX      = 20;
        const tableWidth  = PW - 40;
        const colWidths   = [
            tableWidth * 0.04,  // No
            tableWidth * 0.12,  // Kode Barang
            tableWidth * 0.34,  // Nama Barang
            tableWidth * 0.14,  // Warna
            tableWidth * 0.17,  // Qty
            tableWidth * 0.19,  // Keterangan
        ];
        const rowH        = 26;
        const headerH     = 30;
        let   curY        = 104;

        // Header tabel
        ctx.fillStyle = C_HEADER;
        ctx.fillRect(tableX, curY, tableWidth, headerH);

        ctx.fillStyle = C_WHITE;
        ctx.font      = 'bold 10px Arial';
        ctx.textAlign = 'center';

        const headers = ['No', 'Kode Barang', 'Nama Barang', 'Warna', 'Total Quantity', 'Keterangan'];
        let xOff = tableX;
        headers.forEach((h, i) => {
            ctx.fillText(h, xOff + colWidths[i] / 2, curY + 19);
            xOff += colWidths[i];
        });

        // Border header
        ctx.strokeStyle = C_DARK;
        ctx.lineWidth   = 0.8;
        xOff = tableX;
        headers.forEach((_, i) => {
            ctx.strokeRect(xOff, curY, colWidths[i], headerH);
            xOff += colWidths[i];
        });
        curY += headerH;

        // Baris data
        pageRows.forEach((row, idx) => {
            const globalNo = page * ROWS_PER_PAGE + idx + 1;
            const isEven   = globalNo % 2 === 0;
            const cells    = row.cells;

            const namaText = cells[2].textContent.trim();
            const namaLines = wrapText(
                Object.assign(document.createElement('canvas').getContext('2d'), { font: '10px Arial' }),
                namaText,
                colWidths[2] - 8
            );
            const rowHeight = Math.max(rowH, namaLines.length * 14 + 8);

            // Background baris
            ctx.fillStyle = isEven ? C_EVEN : C_WHITE;
            ctx.fillRect(tableX, curY, tableWidth, rowHeight);

            // Teks tiap sel
            ctx.fillStyle   = '#444';
            ctx.font        = '10px Arial';
            ctx.textAlign   = 'center';

            // No
            ctx.fillText(String(globalNo), tableX + colWidths[0] / 2, curY + rowHeight / 2 + 4);

            // Kode Barang
            ctx.font      = 'bold 9px monospace';
            ctx.textAlign = 'left';
            ctx.fillText(cells[1].textContent.trim(), tableX + colWidths[0] + 4, curY + rowHeight / 2 + 4);

            // Nama Barang (multi-line)
            ctx.font = '10px Arial';
            const namaCtx = canvas.getContext('2d');
            namaCtx.scale(1, 1);
            namaLines.forEach((line, li) => {
                ctx.fillText(
                    line,
                    tableX + colWidths[0] + colWidths[1] + 4,
                    curY + 14 + li * 14
                );
            });

            // Warna
            ctx.fillStyle = '#334155';
            ctx.font      = '10px Arial';
            ctx.textAlign = 'left';
            const warnaX  = tableX + colWidths[0] + colWidths[1] + colWidths[2];
            ctx.fillText(cells[3].textContent.trim(), warnaX + 4, curY + rowHeight / 2 + 4);

            // Qty — warna sesuai nilai
            const qtyVal   = parseFloat(row.dataset.qty) || 0;
            ctx.fillStyle  = qtyVal < 0 ? '#dc2626' : (qtyVal === 0 ? '#d97706' : '#059669');
            ctx.font       = 'bold 10px Arial';
            ctx.textAlign  = 'center';
            const qtyX     = warnaX + colWidths[3];
            ctx.fillText(cells[4].textContent.trim(), qtyX + colWidths[4] / 2, curY + rowHeight / 2 + 4);

            // Border baris
            ctx.strokeStyle = C_BORDER;
            ctx.lineWidth   = 0.5;
            xOff = tableX;
            colWidths.forEach(w => {
                ctx.strokeRect(xOff, curY, w, rowHeight);
                xOff += w;
            });

            curY += rowHeight;
        });

        // Footer TOTAL (hanya halaman terakhir)
        if (page === totalPages - 1) {
            ctx.fillStyle = C_HEADER;
            ctx.fillRect(tableX, curY, tableWidth, rowH);

            ctx.fillStyle = C_WHITE;
            ctx.font      = 'bold 10px Arial';
            ctx.textAlign = 'right';
            const totalLabelX = tableX + colWidths[0] + colWidths[1] + colWidths[2] + colWidths[3] - 6;
            ctx.fillText('TOTAL :', totalLabelX, curY + 18);

            ctx.textAlign = 'center';
            const totalQtyX = tableX + colWidths[0] + colWidths[1] + colWidths[2] + colWidths[3];
            ctx.fillText(totalStock, totalQtyX + colWidths[4] / 2, curY + 18);

            ctx.strokeStyle = C_DARK;
            ctx.lineWidth   = 0.8;
            xOff = tableX;
            colWidths.forEach(w => {
                ctx.strokeRect(xOff, curY, w, rowH);
                xOff += w;
            });
        }

        // Canvas → PNG base64 → masuk ZIP
        const imgData = canvas.toDataURL('image/png').split(',')[1];
        zip.file(`Halaman_${String(page + 1).padStart(2, '0')}_dari_${totalPages}.png`, imgData, { base64: true });
    }

    btn.innerHTML = 'Membuat ZIP...';
    const blob   = await zip.generateAsync({ type: 'blob', compression: 'DEFLATE', compressionOptions: { level: 3 } });
    const link   = document.createElement('a');
    link.href     = URL.createObjectURL(blob);
    link.download = `Kartu_Stock_${locationName}_${filterDateStr}.zip`;
    link.click();

    btn.disabled  = false;
    btn.innerHTML = originalHTML;
}

// ── EXPORT EXCEL ──────────────────────────────────────────────────────────────
function exportToExcel() {
    const wb   = XLSX.utils.book_new();
    const data = [];

    data.push(["JAYA MANDIRI"]);
    data.push(["Laporan Posisi Persediaan (Qty) ({{ $user->location->name ?? 'RAMAYANA' }})"]);
    data.push(["Per Tanggal : {{ \Carbon\Carbon::parse($filterDate)->format('d-m-Y') }}"]);
    data.push(["SPG: {{ $user->name }}"]);
    data.push([]);
    data.push(["No", "Kode Barang", "Nama Barang", "Warna", "Total Quantity", "Satuan", "Keterangan"]);

    @php $excelNo = 1; @endphp
    @foreach($flatStocks as $stock)
    data.push([{{ $excelNo++ }}, "{{ $stock['kode_barang'] ?: '-' }}", "{{ addslashes($stock['sku'] ?? '') }}@if(!empty($stock['size'])) {{ $stock['size'] }}@endif", "{{ addslashes($stock['warna'] ?? '') }}", {{ $stock['qty'] }}, "{{ $stock['satuan'] }}", "Display: {{ $stock['display_qty'] ?? 0 }} | Gudang Ramayana: {{ $stock['gudang_qty'] ?? 0 }}"]);
    @endforeach

    data.push(["", "", "TOTAL", "", {{ $totalOverallStock }}, "", ""]);

    const ws = XLSX.utils.aoa_to_sheet(data);
    ws['!cols'] = [{ wch:5 }, { wch:15 }, { wch:38 }, { wch:16 }, { wch:18 }, { wch:10 }, { wch:25 }];
    ws['!merges'] = [
        { s:{r:0,c:0}, e:{r:0,c:6} },
        { s:{r:1,c:0}, e:{r:1,c:6} },
        { s:{r:2,c:0}, e:{r:2,c:6} },
        { s:{r:3,c:0}, e:{r:3,c:6} },
    ];

    const dataStartRow = 6;
    for (let i = dataStartRow; i < data.length; i++) {
        const cellRef = XLSX.utils.encode_cell({ r: i, c: 4 });
        if (ws[cellRef] && typeof ws[cellRef].v === 'number') {
            ws[cellRef].t = 'n';
            ws[cellRef].z = '#,##0.00';
        }
    }

    XLSX.utils.book_append_sheet(wb, ws, "Laporan Persediaan");
    XLSX.writeFile(wb, 'Kartu_Stock_{{ Str::slug($user->location->name ?? "RAMAYANA") }}_{{ \Carbon\Carbon::parse($filterDate)->format("d-m-Y") }}.xlsx');
}
</script>

@endsection