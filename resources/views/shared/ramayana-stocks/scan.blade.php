@extends('layouts.master')
@section('title', 'Scan Kertas Stok F4 (AI OCR)')

@section('content')
@php
    $backRoute = $isSpg
        ? route('karyawan_ramayana.stocks.index')
        : route($routePrefix . '.index');
@endphp

<div class="space-y-5 pb-40 lg:pb-24"
     x-data="f4Scanner({
        locations: {{ Illuminate\Support\Js::from($locations->map(fn($l) => ['id' => $l->id, 'name' => $l->name])->values()) }},
        selectedLocationId: {{ Illuminate\Support\Js::from($selectedLocationId ? (int) $selectedLocationId : '') }},
        isSpg: {{ $isSpg ? 'true' : 'false' }},
        defaultArea: {{ Illuminate\Support\Js::from($defaultArea) }},
        extractUrl: {{ Illuminate\Support\Js::from(route($routePrefix . '.scan.extract')) }},
        commitUrl: {{ Illuminate\Support\Js::from(route($routePrefix . '.scan.commit')) }},
        csrfToken: {{ Illuminate\Support\Js::from(csrf_token()) }}
     })">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ $backRoute }}" class="p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-white tracking-tight">Scan Kertas Stok F4 (Otomatis)</h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Foto beberapa lembar Laporan Stok Harian (10+ lembar didukung), cek silang matematika, lalu simpan ke Display atau Gudang.</p>
            </div>
        </div>
    </div>

    <!-- Step 1: Pengaturan Target Counter, Area & Mode -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <!-- Counter -->
            <div class="lg:col-span-4 relative" @click.outside="locOpen = false">
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">1. Counter Tujuan</label>
                <template x-if="isSpg">
                    <div class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-800 dark:text-white">
                        <span x-text="selectedLocationName || 'Counter Anda'"></span>
                    </div>
                </template>
                <template x-if="!isSpg">
                    <div class="relative">
                        <input type="text"
                            x-model="locQuery"
                            @focus="locOpen = true; $el.select()"
                            @input="locOpen = true; locationId = ''"
                            @keydown.escape="locOpen = false"
                            @keydown.enter.prevent="if (filteredLocations.length) selectLocation(filteredLocations[0])"
                            placeholder="Cari nama / kode counter..."
                            class="w-full px-3.5 py-2.5 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white font-medium focus:ring-2 focus:ring-indigo-500">
                        <div x-show="locOpen" x-cloak class="absolute left-0 top-full mt-1.5 z-30 w-full max-h-52 overflow-y-auto bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl divide-y divide-slate-100 dark:divide-slate-700">
                            <template x-for="loc in filteredLocations" :key="loc.id">
                                <button type="button" @click="selectLocation(loc)" class="w-full text-left px-3.5 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-indigo-50 dark:hover:bg-indigo-900/30" x-text="loc.name"></button>
                            </template>
                            <div x-show="filteredLocations.length === 0" class="px-3.5 py-2.5 text-xs text-slate-400 italic">Counter tidak ditemukan.</div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Area -->
            <div class="lg:col-span-3">
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">2. Area Stok Target</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="stockArea = 'display'"
                        :class="stockArea === 'display' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
                        class="px-3 py-2.5 rounded-xl border text-xs font-bold transition-all text-center">
                        Display / Rak
                    </button>
                    <button type="button" @click="stockArea = 'gudang'"
                        :class="stockArea === 'gudang' ? 'bg-amber-600 text-white border-amber-600 shadow-sm' : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
                        class="px-3 py-2.5 rounded-xl border text-xs font-bold transition-all text-center">
                        Gudang Ramayana
                    </button>
                </div>
            </div>

            <!-- Mode -->
            <div class="lg:col-span-3">
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">3. Cara Simpan</label>
                <select x-model="saveMode" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white font-semibold">
                    <option value="opname">Set Stok Riil (Opname — sesuaikan dgn kertas)</option>
                    <option value="add">Tambah Stok (akumulasi ke saldo)</option>
                </select>
            </div>

            <!-- Date -->
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">4. Tanggal</label>
                <input type="date" x-model="reportDate" class="w-full px-3.5 py-2.5 text-sm bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white font-medium">
            </div>
        </div>
    </div>

    <!-- Step 2: Upload Multi-Lembar Foto Kertas F4 -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-800 dark:text-white">Lembar Foto Kertas F4 (<span x-text="pages.length"></span> halaman)</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Tips: Foto tegak lurus & cukup terang supaya tulisan tangan dan coretan merah (/) terbaca akurat. Bisa tambah berkali-kali hingga 10+ lembar.
                </p>
            </div>
            <div class="grid grid-cols-2 sm:flex sm:flex-nowrap items-center gap-2.5 w-full lg:w-auto shrink-0">
                <button type="button" @click="openContinuousCamera()"
                    class="inline-flex items-center justify-center h-11 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm whitespace-nowrap transition-colors">
                    <svg class="w-4 h-4 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span>Kamera</span>
                </button>
                <input x-ref="nativeCameraInput" type="file" accept="image/*" capture="environment" class="hidden" @change="handleFiles($event)">
                <label class="cursor-pointer inline-flex items-center justify-center h-11 px-4 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-white text-xs font-bold border border-slate-200 dark:border-slate-700 whitespace-nowrap transition-colors">
                    <svg class="w-4 h-4 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                    <span>+ Pilih File</span>
                    <input type="file" accept="image/*" multiple class="hidden" @change="handleFiles($event)">
                </label>
                <button type="button"
                    @click="processAllPending()"
                    :disabled="isProcessing || pages.length === 0"
                    class="col-span-2 sm:col-span-1 inline-flex items-center justify-center h-11 px-5 rounded-xl bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 disabled:opacity-50 text-white text-xs font-bold shadow-md whitespace-nowrap transition-all">
                    <svg x-show="isProcessing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span x-text="isProcessing ? processingLabel : 'Baca Semua Kertas (AI OCR)'"></span>
                </button>
            </div>
        </div>

        <!-- Thumbnail Queue -->
        <div x-show="pages.length > 0" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-3">
            <template x-for="(p, idx) in pages" :key="p.uid">
                <div @click="activePageIndex = idx"
                     class="relative group rounded-xl overflow-hidden border-2 cursor-pointer transition-all bg-slate-100 dark:bg-slate-800"
                     :class="activePageIndex === idx ? 'border-indigo-600 ring-2 ring-indigo-500/30' : 'border-slate-200 dark:border-slate-700'">
                    <img :src="p.previewUrl" class="w-full h-24 object-cover">
                    <div class="p-1.5 bg-white/95 dark:bg-slate-900/95 flex items-center justify-between text-[10px] font-bold">
                        <span class="text-slate-700 dark:text-slate-200" x-text="'Hal ' + (idx + 1)"></span>
                        <span x-show="p.status === 'pending'" class="text-slate-400">Menunggu</span>
                        <span x-show="p.status === 'processing'" class="text-indigo-600 animate-pulse">Membaca...</span>
                        <span x-show="p.status === 'done'" class="text-emerald-600" x-text="p.rowCount + ' brs'"></span>
                        <span x-show="p.status === 'error'" class="text-rose-600">Gagal</span>
                    </div>
                    <button type="button" @click.stop="removePage(idx)" title="Hapus halaman"
                        class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-rose-600 text-white text-xs font-bold flex items-center justify-center shadow opacity-95 lg:opacity-0 lg:group-hover:opacity-100 transition-opacity">
                        &times;
                    </button>
                    <button x-show="p.status === 'error' || p.status === 'done'" type="button" @click.stop="processSinglePage(idx)" title="Scan ulang halaman ini"
                        class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded bg-slate-900/85 text-white text-[10px] font-bold shadow opacity-95 lg:opacity-0 lg:group-hover:opacity-100 transition-opacity">
                        Ulang
                    </button>
                </div>
            </template>
        </div>

        <div x-show="pages.length === 0" class="border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-2xl p-6 sm:p-8 text-center text-slate-400 dark:text-slate-500 text-xs sm:text-sm">
            Belum ada foto kertas yang dipilih. Gunakan tombol <strong>Kamera</strong> (foto langsung di HP) atau <strong>+ Pilih File</strong> (banyak foto sekaligus dari galeri).
        </div>
    </div>

    <!-- Step 3: Preview Hasil OCR & Cek Silang -->
    <div x-show="pages.length > 0 || rows.length > 0" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- Left: Photo Zoom Preview -->
        <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm lg:sticky lg:top-4">
            <div class="flex items-center justify-between gap-2 mb-3">
                <h4 class="text-sm font-bold text-slate-800 dark:text-white">
                    Foto Halaman <span x-text="activePageIndex + 1"></span>
                </h4>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="zoomScale = Math.max(1, zoomScale - 0.5)" class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-300">-</button>
                    <span class="text-xs font-mono text-slate-500" x-text="Math.round(zoomScale * 100) + '%'"></span>
                    <button type="button" @click="zoomScale = Math.min(3, zoomScale + 0.5)" class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-300">+</button>
                </div>
            </div>

            <template x-if="activePage">
                <div>
                    <div class="overflow-auto max-h-[540px] rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-950/5">
                        <img :src="activePage.previewUrl" :style="`transform: scale(${zoomScale}); transform-origin: top left;`" class="w-full h-auto transition-transform">
                    </div>
                    <div x-show="activePage.meta" class="mt-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-xs space-y-1 text-slate-600 dark:text-slate-300">
                        <div>Counter kertas: <strong x-text="activePage.meta?.counter || '-'"></strong></div>
                        <div>SPG kertas: <strong x-text="activePage.meta?.spg_name || '-'"></strong> | Periode: <strong x-text="activePage.meta?.period || '-'"></strong></div>
                        <div x-show="activePage.meta?.footer_stock_akhir !== null">Footer Stock Akhir kertas: <strong class="text-indigo-600 dark:text-indigo-400" x-text="activePage.meta?.footer_stock_akhir"></strong></div>
                    </div>
                    <div x-show="activePage.errorMessage" class="mt-2 p-2.5 rounded-lg bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300 text-xs font-medium" x-text="activePage.errorMessage"></div>
                </div>
            </template>
        </div>

        <!-- Right: Editable Extracted Table -->
        <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200">
                        <span x-text="rows.length"></span> Baris
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 text-xs font-bold text-indigo-700 dark:text-indigo-300">
                        Total Qty: <span x-text="totalQty"></span>
                    </span>
                    <span x-show="warningCount > 0" class="px-2.5 py-1 rounded-lg bg-amber-100 dark:bg-amber-900/40 text-xs font-bold text-amber-800 dark:text-amber-300">
                        <span x-text="warningCount"></span> Perlu Dicek
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="onlyNeedsCheck = !onlyNeedsCheck"
                        :class="onlyNeedsCheck ? 'bg-amber-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-colors">
                        <span x-text="onlyNeedsCheck ? 'Tampilkan Semua' : 'Filter Perlu Dicek'"></span>
                    </button>
                    <button type="button" @click="addManualRow()" class="px-3 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 text-xs font-bold border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100">
                        + Tambah Baris
                    </button>
                </div>
            </div>

            <!-- Mobile Card View (nyaman di layar HP tanpa geser kiri-kanan) -->
            <div class="md:hidden divide-y divide-slate-100 dark:divide-slate-800 max-h-[600px] overflow-y-auto">
                <template x-for="(r, rIdx) in rows" :key="'mob-' + r.uid">
                    <div x-show="!onlyNeedsCheck || r.needs_check"
                         class="p-3.5 space-y-2.5"
                         :class="r.needs_check ? 'bg-amber-50/70 dark:bg-amber-950/25' : ''">
                        <div class="flex items-center justify-between gap-2">
                            <button type="button" @click="jumpToPage(r.page); $el.closest('.space-y-5')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                                class="px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold">
                                Lihat Foto Hal <span x-text="r.page"></span>
                            </button>
                            <div class="flex items-center gap-2">
                                <template x-if="r.needs_check">
                                    <button type="button" @click="r.needs_check = false" class="px-2 py-0.5 rounded bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-bold">
                                        <span x-text="r.check_reason || 'Cek ulang'"></span> (OK?)
                                    </button>
                                </template>
                                <template x-if="!r.needs_check">
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">OK</span>
                                </template>
                                <button type="button" @click="removeRow(rIdx)" class="px-2 py-0.5 rounded bg-rose-50 dark:bg-rose-900/30 text-rose-600 text-xs font-bold">Hapus</button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-0.5">Model / Type</label>
                            <input type="text" x-model="r.sku" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white font-semibold text-xs">
                        </div>
                        <div class="grid grid-cols-12 gap-2">
                            <div class="col-span-5">
                                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-0.5">Warna</label>
                                <input type="text" x-model="r.warna" placeholder="-" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 text-xs">
                            </div>
                            <div class="col-span-3">
                                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-0.5">Size</label>
                                <input type="text" x-model="r.size" placeholder="-" class="w-full px-2 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-center font-mono text-slate-800 dark:text-white text-xs">
                            </div>
                            <div class="col-span-4">
                                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-0.5">Qty</label>
                                <input type="number" min="0" x-model.number="r.qty" class="w-full px-2 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-center font-bold text-indigo-700 dark:text-indigo-300 text-xs">
                            </div>
                        </div>
                    </div>
                </template>
                <div x-show="rows.length === 0" class="p-6 text-center text-slate-400 text-xs">
                    Klik <strong>Baca Semua Kertas (AI OCR)</strong> di atas untuk mengekstrak tabel dari foto kertas Anda.
                </div>
            </div>

            <!-- Desktop Table View -->
            <div class="hidden md:block overflow-x-auto max-h-[600px]">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 uppercase font-bold sticky top-0 z-10">
                        <tr>
                            <th class="p-2.5 w-12 text-center">Hal</th>
                            <th class="p-2.5">Model / Type</th>
                            <th class="p-2.5 w-28">Warna</th>
                            <th class="p-2.5 w-16 text-center">Size</th>
                            <th class="p-2.5 w-20 text-center">Qty</th>
                            <th class="p-2.5 w-36">Status Cek</th>
                            <th class="p-2.5 w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <template x-for="(r, rIdx) in rows" :key="r.uid">
                            <tr x-show="!onlyNeedsCheck || r.needs_check"
                                :class="r.needs_check ? 'bg-amber-50/70 dark:bg-amber-950/25' : 'hover:bg-slate-50/60 dark:hover:bg-slate-800/40'">
                                <td class="p-2 text-center font-mono text-slate-500">
                                    <button type="button" @click="jumpToPage(r.page)" class="underline hover:text-indigo-600" x-text="'H' + r.page"></button>
                                </td>
                                <td class="p-1.5">
                                    <input type="text" x-model="r.sku" class="w-full px-2 py-1 rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white font-semibold text-xs">
                                </td>
                                <td class="p-1.5">
                                    <input type="text" x-model="r.warna" placeholder="-" class="w-full px-2 py-1 rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 text-xs">
                                </td>
                                <td class="p-1.5">
                                    <input type="text" x-model="r.size" placeholder="-" class="w-full px-2 py-1 rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-center font-mono text-slate-800 dark:text-white text-xs">
                                </td>
                                <td class="p-1.5">
                                    <input type="number" min="0" x-model.number="r.qty" class="w-full px-2 py-1 rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-center font-bold text-indigo-700 dark:text-indigo-300 text-xs">
                                </td>
                                <td class="p-1.5">
                                    <template x-if="r.needs_check">
                                        <button type="button" @click="r.needs_check = false" title="Klik jika sudah sesuai foto kertas"
                                            class="w-full text-left px-2 py-1 rounded bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-semibold leading-tight hover:bg-emerald-100 hover:text-emerald-800">
                                            <span x-text="r.check_reason || 'Cek ulang'"></span>
                                        </button>
                                    </template>
                                    <template x-if="!r.needs_check">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">OK</span>
                                    </template>
                                </td>
                                <td class="p-1.5 text-center">
                                    <button type="button" @click="removeRow(rIdx)" class="text-rose-500 hover:text-rose-700 font-bold text-sm px-1">&times;</button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="rows.length === 0">
                            <td colspan="7" class="p-8 text-center text-slate-400 text-xs">
                                Klik <strong>Baca Semua Kertas (AI OCR)</strong> di atas untuk mengekstrak tabel dari foto kertas Anda.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Kamera Berkelanjutan (z-[9999] menutup penuh layar termasuk bottom navbar HP) -->
    <div x-show="cameraOpen" x-cloak class="fixed inset-0 h-[100dvh] z-[9999] bg-black flex flex-col justify-between">
        <!-- Top Bar -->
        <div class="flex items-center justify-between px-4 py-3 bg-black/80 text-white z-10 shrink-0">
            <div class="text-xs sm:text-sm font-bold">
                Kamera F4 &bull; <span class="text-emerald-400" x-text="pages.length + ' hal'"></span>
            </div>
            <div x-show="retakeIndex !== null" class="px-2.5 py-1 rounded-full bg-amber-500 text-black text-xs font-black">
                Mode Ulang Hal <span x-text="retakeIndex + 1"></span>
            </div>
            <button type="button" @click="closeContinuousCamera()" class="px-4 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold">
                Selesai (<span x-text="pages.length"></span>)
            </button>
        </div>

        <!-- Viewfinder + 2-second Shot Preview Overlay -->
        <div class="relative flex-1 overflow-hidden flex items-center justify-center bg-black">
            <video x-ref="cameraVideo" autoplay playsinline muted class="w-full h-full object-contain"></video>

            <!-- Preview Hasil Jepretan (tampil 2 detik lalu otomatis kembali ke kamera) -->
            <div x-show="lastCapturedPreview" x-transition.opacity.duration.150ms
                 class="absolute inset-0 bg-black/95 flex flex-col items-center justify-center p-4 z-20">
                <img :src="lastCapturedPreview" class="max-h-full max-w-full object-contain rounded-xl border-2 border-emerald-500 shadow-2xl">
                <div class="mt-3 flex items-center gap-3">
                    <span class="px-3 py-1 rounded-full bg-emerald-600 text-white text-xs font-bold">
                        Hal <span x-text="lastCapturedPageNum"></span> Tersimpan
                    </span>
                    <button type="button" @click="retakeLastShot()"
                        class="px-3 py-1 rounded-full bg-amber-500 hover:bg-amber-600 text-black text-xs font-black">
                        Foto Ulang
                    </button>
                </div>
            </div>
        </div>

        <!-- Bottom Control Dock (Thumbnails + Shutter nyaman di jempol) -->
        <div class="px-4 pt-3 pb-10 bg-black/90 border-t border-white/10 space-y-3 z-10 shrink-0">
            <!-- Strip Thumbnail untuk pilih ulang halaman mana saja (misal Hal 2 atau Hal 4) -->
            <div x-show="pages.length > 0" class="flex items-center gap-2 overflow-x-auto pb-1">
                <template x-for="(p, idx) in pages" :key="'cam-' + p.uid">
                    <button type="button" @click="retakeIndex = (retakeIndex === idx ? null : idx)"
                        class="relative shrink-0 w-12 h-14 rounded-lg overflow-hidden border-2 transition-all"
                        :class="retakeIndex === idx ? 'border-amber-400 ring-2 ring-amber-400/50 scale-105' : 'border-white/30 opacity-80'">
                        <img :src="p.previewUrl" class="w-full h-full object-cover">
                        <span class="absolute bottom-0 inset-x-0 bg-black/75 text-white text-[9px] font-bold text-center py-0.5"
                              x-text="'H' + (idx + 1)"></span>
                    </button>
                </template>
                <span class="text-[10px] text-white/60 shrink-0 pl-1">Tap foto untuk ulang</span>
            </div>

            <!-- Shutter Button Row -->
            <div class="flex items-center justify-center gap-3">
                <button x-show="retakeIndex !== null" type="button" @click="retakeIndex = null"
                    class="px-4 py-3 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-bold">
                    Batal Ulang
                </button>
                <button type="button" @click="captureCameraFrame()"
                    :class="retakeIndex !== null ? 'bg-amber-500 hover:bg-amber-600 text-black' : 'bg-emerald-500 hover:bg-emerald-600 text-white'"
                    class="inline-flex items-center justify-center px-7 py-3.5 rounded-full active:scale-95 text-sm font-black shadow-xl ring-4 ring-white/30 transition-all">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span x-text="retakeIndex !== null ? ('Ambil Ulang Hal ' + (retakeIndex + 1)) : ('Ambil Foto (Hal ' + (pages.length + 1) + ')')"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Sticky Commit Bar (terangkat di atas bottom navbar HP) -->
    <div x-show="rows.length > 0" x-cloak class="fixed bottom-[4.5rem] lg:bottom-4 left-3 right-3 lg:left-72 z-40">
        <div class="max-w-5xl mx-auto bg-slate-900 dark:bg-slate-800 text-white rounded-2xl p-3.5 sm:px-5 shadow-2xl border border-slate-700 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs sm:text-sm">
                Target: <strong class="text-indigo-300 uppercase" x-text="stockArea"></strong>
                &bull; Mode: <strong x-text="saveMode === 'opname' ? 'Set Stok Riil (Opname)' : 'Tambah Stok'"></strong>
                &bull; <strong x-text="rows.length"></strong> baris (<strong x-text="totalQty"></strong> pcs)
            </div>
            <button type="button" @click="commitToStock()" :disabled="isSaving || isProcessing"
                class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 disabled:opacity-50 text-white text-xs sm:text-sm font-bold shadow-lg transition-all">
                <span x-text="isSaving ? 'Menyimpan...' : 'Simpan ke Stok ' + (stockArea === 'gudang' ? 'Gudang' : 'Display')"></span>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function f4Scanner(config) {
    return {
        locations: config.locations || [],
        locationId: config.selectedLocationId || '',
        isSpg: config.isSpg,
        locQuery: '',
        locOpen: false,
        stockArea: config.defaultArea || 'display',
        saveMode: 'opname',
        reportDate: new Date().toISOString().slice(0, 10),
        pages: [],
        rows: [],
        activePageIndex: 0,
        zoomScale: 1,
        onlyNeedsCheck: false,
        isProcessing: false,
        processingLabel: '',
        isSaving: false,
        cameraOpen: false,
        cameraStream: null,
        cameraFlashMsg: '',
        retakeIndex: null,
        lastCapturedPreview: null,
        lastCapturedPageNum: null,
        previewTimer: null,

        init() {
            if (this.locationId) {
                const found = this.locations.find(l => Number(l.id) === Number(this.locationId));
                if (found) this.locQuery = found.name;
            }
        },
        get selectedLocationName() {
            const found = this.locations.find(l => Number(l.id) === Number(this.locationId));
            return found ? found.name : (this.locations[0]?.name || '');
        },
        get filteredLocations() {
            const q = this.locQuery.trim().toLowerCase();
            if (!q) return this.locations;
            return this.locations.filter(l => l.name.toLowerCase().includes(q));
        },
        selectLocation(loc) {
            this.locationId = loc.id;
            this.locQuery = loc.name;
            this.locOpen = false;
        },
        get activePage() {
            return this.pages[this.activePageIndex] || null;
        },
        get totalQty() {
            return this.rows.reduce((sum, r) => sum + (parseInt(r.qty, 10) || 0), 0);
        },
        get warningCount() {
            return this.rows.filter(r => r.needs_check).length;
        },
        async openContinuousCamera() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.$refs.nativeCameraInput.click();
                return;
            }
            try {
                this.cameraStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    audio: false
                });
                this.cameraOpen = true;
                document.body.style.overflow = 'hidden';
                document.querySelectorAll('nav.fixed').forEach(el => el.dataset.prevDisplay = el.style.display, );
                document.querySelectorAll('nav.fixed').forEach(el => el.style.display = 'none');
                this.$nextTick(() => {
                    if (this.$refs.cameraVideo) {
                        this.$refs.cameraVideo.srcObject = this.cameraStream;
                    }
                });
            } catch (e) {
                this.$refs.nativeCameraInput.click();
            }
        },
        captureCameraFrame() {
            const video = this.$refs.cameraVideo;
            if (!video || !video.videoWidth) return;
            const maxWidth = 1600;
            let w = video.videoWidth, h = video.videoHeight;
            if (w > maxWidth) {
                h = Math.round(h * (maxWidth / w));
                w = maxWidth;
            }
            const canvas = document.createElement('canvas');
            canvas.width = w;
            canvas.height = h;
            canvas.getContext('2d').drawImage(video, 0, 0, w, h);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.86);
            const pageObj = {
                uid: Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                previewUrl: dataUrl,
                base64: dataUrl.split(',')[1],
                mimeType: 'image/jpeg',
                status: 'pending',
                rowCount: 0,
                meta: null,
                errorMessage: ''
            };

            let targetNum;
            if (this.retakeIndex !== null && this.pages[this.retakeIndex]) {
                this.pages.splice(this.retakeIndex, 1, pageObj);
                targetNum = this.retakeIndex + 1;
                this.retakeIndex = null;
            } else {
                this.pages.push(pageObj);
                targetNum = this.pages.length;
            }

            this.lastCapturedPreview = dataUrl;
            this.lastCapturedPageNum = targetNum;
            if (this.previewTimer) clearTimeout(this.previewTimer);
            this.previewTimer = setTimeout(() => {
                this.lastCapturedPreview = null;
            }, 2000);
        },
        retakeLastShot() {
            if (this.previewTimer) clearTimeout(this.previewTimer);
            this.lastCapturedPreview = null;
            if (this.lastCapturedPageNum && this.pages[this.lastCapturedPageNum - 1]) {
                this.retakeIndex = this.lastCapturedPageNum - 1;
            }
        },
        closeContinuousCamera() {
            if (this.previewTimer) clearTimeout(this.previewTimer);
            this.lastCapturedPreview = null;
            this.retakeIndex = null;
            if (this.cameraStream) {
                this.cameraStream.getTracks().forEach(t => t.stop());
                this.cameraStream = null;
            }
            this.cameraOpen = false;
            document.body.style.overflow = '';
            document.querySelectorAll('nav.fixed').forEach(el => {
                el.style.display = el.dataset.prevDisplay || '';
            });
        },
        async handleFiles(event) {
            const files = Array.from(event.target.files || []);
            for (const file of files) {
                const compressed = await this.compressImage(file, 1600, 0.86);
                this.pages.push({
                    uid: Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                    previewUrl: compressed.dataUrl,
                    base64: compressed.base64,
                    mimeType: 'image/jpeg',
                    status: 'pending',
                    rowCount: 0,
                    meta: null,
                    errorMessage: ''
                });
            }
            event.target.value = '';
        },
        compressImage(file, maxWidth, quality) {
            return new Promise((resolve) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const img = new Image();
                    img.onload = () => {
                        let w = img.width, h = img.height;
                        if (w > maxWidth) {
                            h = Math.round(h * (maxWidth / w));
                            w = maxWidth;
                        }
                        const canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                        const dataUrl = canvas.toDataURL('image/jpeg', quality);
                        resolve({ dataUrl, base64: dataUrl.split(',')[1] });
                    };
                    img.src = e.target.result;
                };
                reader.readAsDataURL(file);
            });
        },
        removePage(idx) {
            const pageNum = idx + 1;
            this.pages.splice(idx, 1);
            this.rows = this.rows.filter(r => r.page !== pageNum).map(r => r.page > pageNum ? { ...r, page: r.page - 1 } : r);
            if (this.activePageIndex >= this.pages.length) {
                this.activePageIndex = Math.max(0, this.pages.length - 1);
            }
        },
        async processAllPending() {
            this.isProcessing = true;
            for (let i = 0; i < this.pages.length; i++) {
                if (this.pages[i].status === 'done') continue;
                this.processingLabel = `Membaca Hal ${i + 1} / ${this.pages.length}...`;
                this.activePageIndex = i;
                await this.processSinglePage(i);
            }
            this.isProcessing = false;
            this.processingLabel = '';
        },
        async processSinglePage(idx) {
            const pageObj = this.pages[idx];
            if (!pageObj) return;
            const pageNum = idx + 1;
            pageObj.status = 'processing';
            pageObj.errorMessage = '';

            try {
                const res = await fetch(config.extractUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        image_base64: pageObj.base64,
                        mime_type: pageObj.mimeType,
                        location_id: this.locationId || null,
                        page_number: pageNum
                    })
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Gagal memproses foto halaman ' + pageNum);
                }
                const data = json.data;
                pageObj.meta = {
                    counter: data.counter,
                    spg_name: data.spg_name,
                    period: data.period,
                    footer_stock_akhir: data.footer_stock_akhir
                };
                // Ganti baris lama untuk halaman ini jika scan ulang
                this.rows = this.rows.filter(r => r.page !== pageNum);
                const newRows = (data.rows || []).map(r => ({
                    ...r,
                    uid: pageNum + '-' + Math.random().toString(36).slice(2, 8)
                }));
                this.rows.push(...newRows);
                this.rows.sort((a, b) => a.page - b.page);
                pageObj.rowCount = newRows.length;
                pageObj.status = 'done';
            } catch (err) {
                pageObj.status = 'error';
                pageObj.errorMessage = err.message || 'Terjadi kesalahan koneksi';
            }
        },
        jumpToPage(pageNum) {
            const idx = Math.max(0, Math.min(this.pages.length - 1, pageNum - 1));
            this.activePageIndex = idx;
        },
        addManualRow() {
            this.rows.push({
                uid: 'm-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6),
                page: this.activePageIndex + 1,
                sku: '',
                warna: '',
                size: '',
                satuan: 'PSG',
                qty: 1,
                needs_check: false,
                check_reason: ''
            });
        },
        removeRow(idx) {
            this.rows.splice(idx, 1);
        },
        async commitToStock() {
            if (!this.isSpg && !this.locationId) {
                alert('Silakan pilih Counter Tujuan terlebih dahulu.');
                return;
            }
            const cleanItems = this.rows
                .filter(r => String(r.sku || '').trim() !== '')
                .map(r => ({
                    sku: String(r.sku).trim(),
                    warna: String(r.warna || '').trim(),
                    size: String(r.size || '').trim(),
                    satuan: String(r.satuan || 'PSG').trim() || 'PSG',
                    qty: Math.max(0, parseInt(r.qty, 10) || 0)
                }));

            if (cleanItems.length === 0) {
                alert('Tidak ada baris produk yang valid untuk disimpan.');
                return;
            }
            if (this.warningCount > 0 && !confirm(`Masih ada ${this.warningCount} baris bertanda "Perlu Dicek". Tetap simpan sekarang?`)) {
                return;
            }

            this.isSaving = true;
            try {
                const res = await fetch(config.commitUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        location_id: this.locationId,
                        stock_area: this.stockArea,
                        mode: this.saveMode,
                        date: this.reportDate,
                        items: cleanItems
                    })
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Gagal menyimpan stok.');
                }
                alert(json.message);
                window.location.href = json.redirect_url;
            } catch (err) {
                alert(err.message || 'Gagal menyimpan stok.');
            } finally {
                this.isSaving = false;
            }
        }
    };
}
</script>
@endpush
@endsection
