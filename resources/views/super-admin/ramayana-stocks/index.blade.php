@extends('layouts.master')
@section('title', 'Manajemen Stok Ramayana')
@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4" x-data="{
                    showImportModal: false,
                    locations: {{ Illuminate\Support\Js::from($locations->map(fn($l) => ['id' => $l->id, 'name' => $l->name])->values()) }},
                    locQuery: '',
                    locOpen: false,
                    locSelectedId: '',
                    get filteredLocations() {
                        if (this.locQuery.trim() === '') return this.locations;
                        const q = this.locQuery.toLowerCase();
                        return this.locations.filter(l => l.name.toLowerCase().includes(q));
                    },
                    selectLocation(loc) {
                        this.locSelectedId = loc.id;
                        this.locQuery = loc.name;
                        this.locOpen = false;
                    },
                    resetLocation() {
                        this.locQuery = '';
                        this.locSelectedId = '';
                        this.locOpen = false;
                    }
                }">
            <div>
                <h2 class="text-2xl font-bold text-slate-800 dark:text-white tracking-tight">Manajemen Stok Ramayana</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Pantau dan Kelola Stok Real-time Counter</p>
            </div>
            <div class="flex items-center gap-3">
                <button @click="showImportModal = true"
                    class="inline-flex items-center justify-center px-5 py-2.5 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-sm font-bold rounded-xl transition-all shadow-lg shadow-emerald-500/30 hover:shadow-emerald-500/50 transform hover:-translate-y-0.5">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Import Excel
                </button>
            </div>

            <!-- Import Modal -->
            <div x-show="showImportModal" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title"
                role="dialog" aria-modal="true" x-cloak>
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="showImportModal" x-transition.opacity
                        class="fixed inset-0 bg-slate-900/75 transition-opacity" aria-hidden="true"
                        @click="showImportModal = false"></div>
                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                    <div x-show="showImportModal" x-transition.scale.origin.bottom
                        class="relative z-10 inline-block align-bottom bg-white dark:bg-slate-900 rounded-3xl text-left shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full border border-slate-200 dark:border-slate-800">
                        <form action="{{ route('super-admin.ramayana-stocks.import') }}" method="POST"
                            enctype="multipart/form-data">
                            @csrf
                            <div class="bg-white dark:bg-slate-900 rounded-t-3xl px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                                <div class="sm:flex sm:items-start">
                                    <div
                                        class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-green-100 dark:bg-green-900/30 sm:mx-0 sm:h-10 sm:w-10">
                                        <svg class="h-6 w-6 text-green-600 dark:text-green-400" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                        </svg>
                                    </div>
                                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                        <h3 class="text-lg leading-6 font-bold text-slate-900 dark:text-white"
                                            id="modal-title">Import Data Stok Internal</h3>
                                        <div class="mt-2 text-left">
                                            <label
                                                class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">1.
                                                Pilih Counter Tujuan</label>
                                            <div class="relative mb-4" @click.outside="locOpen = false">
                                                <div class="relative">
                                                    <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"
                                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                                    </svg>
                                                    <input type="text" x-model="locQuery"
                                                        @focus="locOpen = true; $el.select()"
                                                        @input="locOpen = true; locSelectedId = ''"
                                                        @keydown.escape="locOpen = false"
                                                        @keydown.enter.prevent="if (filteredLocations.length) selectLocation(filteredLocations[0])"
                                                        placeholder="Cari nama / kode counter…" autocomplete="off"
                                                        class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 pl-10 pr-9 py-3 transition-colors font-medium placeholder:font-normal placeholder:text-slate-400">
                                                    <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 cursor-pointer"
                                                        :class="{ 'rotate-180': locOpen }" @click="locOpen = !locOpen"
                                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                    </svg>
                                                </div>
                                                <input type="hidden" name="import_location_id" :value="locSelectedId">

                                                <div x-show="locOpen" x-transition.opacity.duration.150ms
                                                    class="absolute left-0 top-full mt-2 z-30 w-full max-h-44 overflow-y-auto overscroll-contain bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-2xl divide-y divide-slate-100 dark:divide-slate-700/60 py-1 [&::-webkit-scrollbar]:w-2 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:bg-slate-300 dark:[&::-webkit-scrollbar-thumb]:bg-slate-600 [&::-webkit-scrollbar-thumb]:rounded-full">
                                                    <template x-for="loc in filteredLocations" :key="loc.id">
                                                        <button type="button" @click="selectLocation(loc)"
                                                            class="w-full text-left px-4 py-2.5 text-sm text-slate-700 dark:text-slate-200 hover:bg-emerald-50 dark:hover:bg-emerald-900/30 hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors"
                                                            :class="{ 'bg-emerald-50 dark:bg-emerald-900/40 font-semibold text-emerald-700 dark:text-emerald-300': loc.id === locSelectedId }"
                                                            x-text="loc.name">
                                                        </button>
                                                    </template>
                                                    <div x-show="filteredLocations.length === 0"
                                                        class="px-4 py-3 text-sm text-slate-400 italic">Counter tidak
                                                        ditemukan.</div>
                                                </div>
                                            </div>
                                            <p x-show="!locSelectedId"
                                                class="-mt-3 mb-4 text-xs text-amber-600 dark:text-amber-400">Silakan pilih
                                                counter dari daftar sebelum upload.</p>

                                            <label
                                                class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">2.
                                                Area Stok Tujuan</label>
                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-4">
                                                <label class="flex items-center p-2.5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl cursor-pointer hover:border-slate-500">
                                                    <input type="radio" name="import_stock_area" value="record" checked class="text-slate-700 focus:ring-slate-500">
                                                    <span class="ml-2 text-xs font-bold text-slate-800 dark:text-white">Internal Record (Ref)</span>
                                                </label>
                                                <label class="flex items-center p-2.5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl cursor-pointer hover:border-indigo-500">
                                                    <input type="radio" name="import_stock_area" value="display" class="text-indigo-600 focus:ring-indigo-500">
                                                    <span class="ml-2 text-xs font-bold text-slate-800 dark:text-white">Display / Counter</span>
                                                </label>
                                                <label class="flex items-center p-2.5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl cursor-pointer hover:border-amber-500">
                                                    <input type="radio" name="import_stock_area" value="gudang" class="text-amber-600 focus:ring-amber-500">
                                                    <span class="ml-2 text-xs font-bold text-slate-800 dark:text-white">Gudang Ramayana</span>
                                                </label>
                                            </div>

                                            <label
                                                class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">3.
                                                Mode Import / Jenis Transaksi</label>
                                            <div class="space-y-2 mb-4">
                                                <label
                                                    class="flex items-start p-3 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl cursor-pointer hover:border-emerald-500 transition-colors">
                                                    <input type="radio" name="import_mode" value="add" checked
                                                        class="mt-1 text-emerald-600 focus:ring-emerald-500">
                                                    <div class="ml-3">
                                                        <span
                                                            class="block text-sm font-bold text-slate-900 dark:text-white">➕
                                                            Tambah Stok (Barang Datang)</span>
                                                        <span
                                                            class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">Menambahkan
                                                            kuantitas barang dari Excel ke stok yang sudah ada. Barang belum
                                                            ada akan otomatis dibuat.</span>
                                                    </div>
                                                </label>
                                                <label
                                                    class="flex items-start p-3 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl cursor-pointer hover:border-red-500 transition-colors">
                                                    <input type="radio" name="import_mode" value="replace"
                                                        class="mt-1 text-red-600 focus:ring-red-500">
                                                    <div class="ml-3">
                                                        <span
                                                            class="block text-sm font-bold text-slate-900 dark:text-white">🔄
                                                            Ganti / Timpa Total Stok</span>
                                                        <span
                                                            class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">Menghapus
                                                            stok lama di toko ini dan menggantikannya secara menyeluruh
                                                            dengan data Excel baru.</span>
                                                    </div>
                                                </label>
                                            </div>

                                            <label
                                                class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">4.
                                                Upload File Excel (.xlsx / .csv)</label>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-2">Mendukung export internal (JAYA MANDIRI) maupun format sederhana F4 (<strong>Model, Warna, Size, Qty</strong>).
                                                <a href="{{ route('super-admin.ramayana-stocks.download-template') }}" class="text-indigo-600 dark:text-indigo-400 font-bold underline">Download Template F4 (.csv)</a>
                                            </p>
                                            <div
                                                class="border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl p-4 text-center hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                                                <input type="file" name="file" id="file" accept=".xlsx, .xls, .ods, .csv"
                                                    required
                                                    class="block w-full text-sm text-slate-500 dark:text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 dark:file:bg-blue-900/30 dark:file:text-blue-400 cursor-pointer">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div
                                class="bg-slate-50 dark:bg-slate-800/50 rounded-b-3xl px-4 py-4 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-200 dark:border-slate-800">
                                <button type="submit" :disabled="!locSelectedId"
                                    :class="locSelectedId ? 'bg-green-600 hover:bg-green-700 cursor-pointer' : 'bg-slate-300 dark:bg-slate-700 cursor-not-allowed'"
                                    class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-4 py-2.5 text-base font-medium text-white focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                    Upload & Import
                                </button>
                                <button type="button" @click="showImportModal = false; resetLocation()"
                                    class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-300 dark:border-slate-700 shadow-sm px-4 py-2.5 bg-white dark:bg-slate-900 text-base font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 8000)" x-show="show" x-transition.duration.500ms
                class="p-4 bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-xl border border-green-200 dark:border-green-800 flex items-start shadow-sm">
                <svg class="w-5 h-5 mr-3 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-sm font-medium">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div x-data="{ show: true }" x-show="show" x-transition.duration.500ms
                class="p-4 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-xl border border-red-200 dark:border-red-800 flex items-start shadow-sm">
                <svg class="w-5 h-5 mr-3 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-sm font-medium">{{ session('error') }}</p>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-end gap-2 mb-4">
            <a href="{{ route('super-admin.ramayana-stocks.scan') }}"
                class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-md transition-all">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                Scan Kertas F4 (Otomatis)
            </a>
        </div>

        @include('shared.ramayana-stocks.partials.reconciliation-panel', [
            'pendingReconciliations' => $pendingReconciliations ?? collect(),
            'routePrefix' => 'super-admin.ramayana-stocks',
            'showLocation' => true
        ])

        <!-- Filter: Search + Tanggal -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 md:p-6 shadow-sm mb-6"
            x-data="{ search: '' }">
            <div class="flex flex-col sm:flex-row items-end gap-3 mb-4">
                <div class="flex-1 w-full">
                    <label
                        class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Pencarian
                        Counter / SPG</label>
                    <input type="text" x-model="search" placeholder="Ketik nama counter atau SPG..."
                        class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white rounded-xl focus:ring-2 focus:ring-blue-500 p-2.5 transition-colors font-medium">
                </div>
                <div class="w-full sm:w-auto">
                    <form action="{{ route('super-admin.ramayana-stocks.index') }}" method="GET"
                        class="flex flex-col sm:flex-row items-end gap-3">
                        <div class="w-full sm:w-auto">
                            <label
                                class="block text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">
                                <svg class="w-3.5 h-3.5 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                    </path>
                                </svg>
                                Tanggal
                            </label>
                            <input type="date" name="date" value="{{ $filterDate }}" onchange="this.form.submit()"
                                class="w-full sm:w-48 bg-slate-50 dark:bg-slate-800/50 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white rounded-xl focus:ring-2 focus:ring-blue-500 p-2.5 transition-colors font-medium cursor-pointer [color-scheme:light_dark]">
                        </div>
                    </form>
                </div>
            </div>

            <!-- Info tanggal yang aktif -->
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mt-2">
                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Menampilkan data stok per tanggal: <span
                    class="font-bold text-slate-700 dark:text-slate-300">{{ \Carbon\Carbon::parse($filterDate)->translatedFormat('d F Y') }}</span>
                @if($filterDate !== \Carbon\Carbon::today()->toDateString())
                    <a href="{{ route('super-admin.ramayana-stocks.index') }}"
                        class="ml-2 text-blue-500 hover:text-blue-700 font-semibold underline">Reset ke Hari Ini</a>
                @endif
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mt-6">
                <div class="rounded-2xl p-5 text-white shadow-lg flex items-center justify-between"
                    style="background: linear-gradient(135deg, #2563eb, #4f46e5);">
                    <div>
                        <p class="text-xs font-black uppercase tracking-widest mb-1 opacity-80 text-blue-100">Total Counter
                        </p>
                        <p class="text-2xl font-black drop-shadow-md">{{ count($counterStats) }} <span
                                class="text-xs opacity-80 font-medium">Counter</span></p>
                    </div>
                </div>

                <div class="rounded-2xl p-5 text-white shadow-lg flex items-center justify-between"
                    style="background: linear-gradient(135deg, #0284c7, #0369a1);">
                    <div>
                        <p class="text-xs font-black uppercase tracking-widest mb-1 opacity-80 text-sky-100">Display Counter</p>
                        <p class="text-2xl font-black drop-shadow-md">{{ number_format($totalDisplay ?? 0, 0, ',', '.') }} <span class="text-xs opacity-80 font-medium">PSG</span></p>
                    </div>
                </div>

                <div class="rounded-2xl p-5 text-white shadow-lg flex items-center justify-between"
                    style="background: linear-gradient(135deg, #d97706, #b45309);">
                    <div>
                        <p class="text-xs font-black uppercase tracking-widest mb-1 opacity-80 text-amber-100">Gudang Ramayana</p>
                        <p class="text-2xl font-black drop-shadow-md">{{ number_format($totalGudang ?? 0, 0, ',', '.') }} <span class="text-xs opacity-80 font-medium">PSG</span></p>
                    </div>
                </div>

                <div class="rounded-2xl p-5 text-white shadow-lg flex items-center justify-between"
                    style="background: linear-gradient(135deg, #059669, #047857);">
                    <div>
                        <p class="text-xs font-black uppercase tracking-widest mb-1 opacity-80 text-emerald-100">Total Riil Counter</p>
                        <p class="text-2xl font-black drop-shadow-md">{{ number_format($totalOverallStock, 0, ',', '.') }} <span class="text-xs opacity-80 font-medium">PSG</span></p>
                    </div>
                </div>

                <div class="rounded-2xl p-5 text-white shadow-lg flex items-center justify-between"
                    style="background: linear-gradient(135deg, #475569, #334155);">
                    <div>
                        <p class="text-xs font-black uppercase tracking-widest mb-1 opacity-80 text-slate-200">Internal Record (Ref)</p>
                        <p class="text-2xl font-black drop-shadow-md">{{ number_format($totalRecord ?? 0, 0, ',', '.') }} <span class="text-xs opacity-80 font-medium">ITEMS</span></p>
                    </div>
                </div>
            </div>

            @include('shared.ramayana-stocks.partials.mobile-counter-cards', ['routePrefix' => 'super-admin.ramayana-stocks'])

            <!-- Data Table inside the x-data scope (Desktop) -->
            <div
                class="hidden md:block bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden mt-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse whitespace-nowrap">
                        <thead>
                            <tr
                                class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-800 text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-semibold">
                                <th class="p-4 w-12 text-center">No</th>
                                <th class="p-4">Nama SPG</th>
                                <th class="p-4">Counter</th>
                                <th class="p-4 text-center">Jumlah SKU</th>
                                <th class="p-4 text-center">Display</th>
                                <th class="p-4 text-center">Gudang Ramayana</th>
                                <th class="p-4 text-center">Total Counter</th>
                                <th class="p-4 text-center">Stok Record (Ref)</th>
                                <th class="p-4 text-center">Terakhir Import Excel</th>
                                <th class="p-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @php $no = 1; @endphp
                            @forelse($counterStats as $counter)
                                @php
                                    // Cari user untuk dapat location_id
                                    $counterUser = \App\Models\User::find($counter['user_id']);
                                    $counterLocId = $counterUser ? ($counterUser->location_id ?: $counterUser->id) : null;
                                    $lastImportRaw = $counterLocId ? ($importTimestamps[$counterLocId] ?? null) : null;
                                    $lastImportStr = $lastImportRaw
                                        ? \Carbon\Carbon::parse($lastImportRaw)->translatedFormat('d M Y, H:i')
                                        : null;
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors"
                                    x-show="search === '' || '{{ strtolower($counter['spg_name'] . ' ' . $counter['location']) }}'.includes(search.toLowerCase())">
                                    <td class="p-4 text-sm font-medium text-slate-400 text-center">{{ $no++ }}</td>
                                    <td class="p-4">
                                        <div class="text-sm font-bold text-slate-800 dark:text-slate-200">
                                            {{ $counter['spg_name'] }}
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800">
                                            {{ $counter['location'] }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-center">
                                        <span
                                            class="inline-flex items-center justify-center min-w-[32px] px-2 py-1 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold border border-slate-200 dark:border-slate-700">
                                            {{ $counter['total_sku'] }} SKU
                                        </span>
                                        @if(($counter['pending_count'] ?? 0) > 0)
                                            <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                                {{ $counter['pending_count'] }} Selisih
                                            </span>
                                        @endif
                                    </td>
                                    <td class="p-4 text-center">
                                        <span class="inline-flex items-center justify-center min-w-[48px] px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">
                                            {{ number_format($counter['display_stock'] ?? 0, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-center">
                                        <span class="inline-flex items-center justify-center min-w-[48px] px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">
                                            {{ number_format($counter['gudang_stock'] ?? 0, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-center">
                                        <span class="inline-flex items-center justify-center min-w-[64px] px-3 py-1.5 rounded-lg text-sm font-black
                                                @if($counter['total_stock'] == 0) bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400
                                                @else bg-teal-100 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400
                                                @endif">
                                            {{ number_format($counter['total_stock'], 0, ',', '.') }} PSG
                                        </span>
                                    </td>
                                    <td class="p-4 text-center">
                                        <span class="inline-flex items-center justify-center min-w-[48px] px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            {{ number_format($counter['record_stock'] ?? 0, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-center">
                                        @if($lastImportStr)
                                            <div class="flex flex-col items-center gap-0.5">
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12">
                                                        </path>
                                                    </svg>
                                                    {{ $lastImportStr }}
                                                </span>
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400 dark:text-slate-500 italic">Belum pernah
                                                import</span>
                                        @endif
                                    </td>
                                    <td class="p-4 text-center">
                                        <a href="{{ route('super-admin.ramayana-stocks.show', $counter['user_id']) }}?date={{ $filterDate }}"
                                            class="inline-flex items-center justify-center px-4 py-2 bg-blue-100 text-blue-700 hover:bg-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-800/50 rounded-xl text-xs font-bold transition-colors">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                                </path>
                                            </svg>
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-12 text-center">
                                        <div class="flex flex-col items-center">
                                            <svg class="w-16 h-16 text-slate-300 dark:text-slate-700 mb-4" fill="none"
                                                stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                                                </path>
                                            </svg>
                                            <p class="text-slate-500 dark:text-slate-400 font-medium">Belum ada Karyawan
                                                Ramayana.</p>
                                            <p class="text-slate-400 dark:text-slate-500 text-sm mt-1">Tambahkan akun Karyawan
                                                terlebih dahulu.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div> <!-- Close the x-data div -->
    </div>
@endsection