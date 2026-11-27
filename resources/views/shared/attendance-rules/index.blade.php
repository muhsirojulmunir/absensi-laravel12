@extends('layouts.master')

@section('title', 'Aturan Absen')

@section('content')
@php
    $initialRules = $employees->mapWithKeys(function ($emp) {
        $hours = $emp->min_work_hours !== null
            ? rtrim(rtrim(number_format((float) $emp->min_work_hours, 1, '.', ''), '0'), '.')
            : '8';
        return [
            $emp->id => [
                'id'       => $emp->id,
                'name'     => $emp->name,
                'location' => $emp->location->name ?? ($emp->division->name ?? '-'),
                'enforce'  => (bool) $emp->enforce_min_work_hours,
                'hours'    => $hours,
            ],
        ];
    });
@endphp

<div class="max-w-7xl mx-auto space-y-6" x-data="attendanceRulesManager({{ Js::from($initialRules) }})">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 bg-gradient-to-br from-fuchsia-600 to-indigo-600 rounded-2xl flex items-center justify-center shadow-lg shadow-fuchsia-500/20 flex-shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">Aturan Absen</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Atur karyawan Ramayana yang wajib memenuhi minimal jam kerja. Jika belum terpenuhi, kolom absen keluar tidak akan muncul.
                </p>
            </div>
        </div>

        <button type="submit" form="attendance-rules-form"
                class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider px-5 py-3 rounded-xl shadow-sm transition-all active:scale-95 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
            </svg>
            <span>Simpan Semua Perubahan</span>
        </button>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50 text-emerald-700 dark:text-emerald-300 px-5 py-3.5 rounded-xl text-sm font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-700 dark:text-rose-300 px-5 py-3.5 rounded-xl text-sm font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Summary Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Karyawan Ramayana</p>
                <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-0.5" x-text="totalCount"></p>
            </div>
            <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">Aktif</span>
        </div>
        <div class="bg-white dark:bg-slate-900/90 border border-fuchsia-200/70 dark:border-fuchsia-900/40 rounded-2xl p-4 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-fuchsia-600 dark:text-fuchsia-400 uppercase tracking-wider">Wajib Jam Kerja Penuh</p>
                <p class="text-2xl font-extrabold text-fuchsia-600 dark:text-fuchsia-400 mt-0.5" x-text="enforcedCount"></p>
            </div>
            <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-fuchsia-500/10 text-fuchsia-600 dark:text-fuchsia-400 border border-fuchsia-500/20">Ketat</span>
        </div>
        <div class="bg-white dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Mode Normal (Konfirmasi)</p>
                <p class="text-2xl font-extrabold text-slate-700 dark:text-slate-300 mt-0.5" x-text="totalCount - enforcedCount"></p>
            </div>
            <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500">Standar</span>
        </div>
    </div>

    {{-- Filter & Batch Action Bar --}}
    <div class="bg-white dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <div class="md:col-span-5">
                <input type="text" x-model="search" placeholder="Cari nama karyawan atau counter..."
                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-800 dark:text-slate-100 px-3.5 py-2.5 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none">
            </div>
            <div class="md:col-span-4">
                <select x-model="locationFilter"
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-800 dark:text-slate-100 px-3.5 py-2.5 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none">
                    <option value="">-- Semua Lokasi Counter --</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc }}">{{ $loc }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <select x-model="statusFilter"
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-800 dark:text-slate-100 px-3.5 py-2.5 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none">
                    <option value="all">Semua Status</option>
                    <option value="enforced">Wajib Penuhi Jam Kerja</option>
                    <option value="normal">Mode Normal</option>
                </select>
            </div>
        </div>

        {{-- Mass Apply Toolbar --}}
        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" @click="toggleSelectVisible()"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer">
                    <span x-text="areAllVisibleSelected() ? 'Batal Pilih Tampil' : 'Pilih Semua yang Tampil'"></span>
                </button>
                <span class="text-slate-500 dark:text-slate-400 font-medium" x-show="selectedIds.length > 0">
                    <strong class="text-blue-600 dark:text-blue-400" x-text="selectedIds.length"></strong> karyawan dipilih
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2" x-show="selectedIds.length > 0" x-cloak>
                <div class="flex items-center gap-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-2.5 py-1">
                    <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Jam:</span>
                    <input type="number" x-model="batchHours" min="1" max="24" step="0.5"
                           class="w-16 text-xs font-bold text-center bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg py-1 px-1.5 text-slate-800 dark:text-white">
                </div>
                <button type="button" @click="applyToSelected(true)"
                        class="px-3 py-1.5 rounded-xl bg-fuchsia-600 hover:bg-fuchsia-700 text-white text-xs font-bold transition-all cursor-pointer">
                    Terapkan Wajib
                </button>
                <button type="button" @click="applyToSelected(false)"
                        class="px-3 py-1.5 rounded-xl bg-slate-600 hover:bg-slate-700 text-white text-xs font-bold transition-all cursor-pointer">
                    Jadikan Normal
                </button>
            </div>
        </div>
    </div>

    {{-- Form Tabel Aturan --}}
    <form id="attendance-rules-form" method="POST" action="{{ route($routePrefix . '.update') }}"
          class="bg-white dark:bg-slate-900/90 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
        @csrf

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                        <th class="py-3.5 pl-5 pr-2 w-10 text-center">
                            <input type="checkbox" :checked="areAllVisibleSelected()" @change="toggleSelectVisible()"
                                   class="rounded border-slate-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500 cursor-pointer">
                        </th>
                        <th class="py-3.5 px-4 min-w-[220px]">Nama Karyawan</th>
                        <th class="py-3.5 px-4 min-w-[200px]">Aturan Absen Keluar</th>
                        <th class="py-3.5 px-4 w-[170px]">Minimal Jam Kerja</th>
                        <th class="py-3.5 pl-4 pr-6 text-right w-[130px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                    @forelse($employees as $emp)
                        <tr x-show="matchesFilter({{ $emp->id }})"
                            :class="rules[{{ $emp->id }}].enforce ? 'bg-fuchsia-50/30 dark:bg-fuchsia-950/15' : 'hover:bg-slate-50/60 dark:hover:bg-slate-800/40'"
                            class="transition-colors">

                            {{-- Checkbox --}}
                            <td class="py-3.5 pl-5 pr-2 text-center">
                                <input type="checkbox" value="{{ $emp->id }}" x-model.number="selectedIds"
                                       class="rounded border-slate-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500 cursor-pointer">
                            </td>

                            {{-- Nama & Counter --}}
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-fuchsia-500 to-pink-600 flex items-center justify-center text-white font-bold text-xs flex-shrink-0">
                                        {{ strtoupper(substr($emp->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ $emp->name }}</p>
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500 font-medium truncate">
                                            {{ $emp->location->name ?? ($emp->division->name ?? '-') }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- Toggle Wajib Penuhi Jam Kerja --}}
                            <td class="py-3.5 px-4">
                                <input type="hidden" name="rules[{{ $emp->id }}][enforce]" :value="rules[{{ $emp->id }}].enforce ? '1' : '0'">
                                <label class="inline-flex items-center gap-3 cursor-pointer select-none">
                                    <button type="button" role="switch" :aria-checked="rules[{{ $emp->id }}].enforce"
                                            @click="toggleEnforce({{ $emp->id }})"
                                            :class="rules[{{ $emp->id }}].enforce ? 'bg-fuchsia-600' : 'bg-slate-300 dark:bg-slate-700'"
                                            class="relative inline-flex h-6 w-11 flex-shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none cursor-pointer">
                                        <span :class="rules[{{ $emp->id }}].enforce ? 'translate-x-5' : 'translate-x-0'"
                                              class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition duration-200"></span>
                                    </button>
                                    <div>
                                        <span class="text-xs font-bold block"
                                              :class="rules[{{ $emp->id }}].enforce ? 'text-fuchsia-600 dark:text-fuchsia-400' : 'text-slate-600 dark:text-slate-400'"
                                              x-text="rules[{{ $emp->id }}].enforce ? 'Wajib Penuh (Kolom Terkunci)' : 'Normal (Konfirmasi Saja)'"></span>
                                        <span class="text-[10px] text-slate-400 dark:text-slate-500 block"
                                              x-text="rules[{{ $emp->id }}].enforce ? 'Absen keluar disembunyikan sebelum jam terpenuhi' : 'Tombol absen keluar selalu tampil'"></span>
                                    </div>
                                </label>
                            </td>

                            {{-- Kolom Jam Kerja --}}
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    <input type="number"
                                           name="rules[{{ $emp->id }}][min_work_hours]"
                                           x-model="rules[{{ $emp->id }}].hours"
                                           min="1" max="24" step="0.5" placeholder="8"
                                           class="w-20 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-bold text-center text-slate-900 dark:text-white py-2 px-2.5 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none">
                                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Jam</span>
                                </div>
                            </td>

                            {{-- Tombol Simpan Baris --}}
                            <td class="py-3.5 pl-4 pr-6 text-right">
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-blue-600 hover:text-white hover:border-blue-600 transition-all cursor-pointer">
                                    Simpan
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400 dark:text-slate-500 text-sm">
                                Belum ada data karyawan Ramayana aktif.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->count() > 0)
            <div class="px-6 py-4 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    💡 Perubahan aturan langsung berlaku pada tombol <strong>Absen Keluar</strong> &amp; <strong>Absen Manual Pulang</strong> karyawan terkait.
                </p>
                <button type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider px-5 py-2.5 rounded-xl shadow-sm transition-all active:scale-95 cursor-pointer">
                    Simpan Semua Perubahan
                </button>
            </div>
        @endif
    </form>
</div>

<script>
function attendanceRulesManager(initialRules) {
    return {
        rules: initialRules || {},
        search: '',
        locationFilter: '',
        statusFilter: 'all',
        selectedIds: [],
        batchHours: '8',

        get allList() {
            return Object.values(this.rules);
        },

        get totalCount() {
            return this.allList.length;
        },

        get enforcedCount() {
            return this.allList.filter(r => !!r.enforce).length;
        },

        matchesFilter(id) {
            const item = this.rules[id];
            if (!item) return false;

            if (this.statusFilter === 'enforced' && !item.enforce) return false;
            if (this.statusFilter === 'normal' && item.enforce) return false;

            if (this.locationFilter && item.location !== this.locationFilter) return false;

            if (this.search.trim() !== '') {
                const q = this.search.toLowerCase().trim();
                const inName = (item.name || '').toLowerCase().includes(q);
                const inLoc  = (item.location || '').toLowerCase().includes(q);
                if (!inName && !inLoc) return false;
            }

            return true;
        },

        visibleIds() {
            return this.allList.filter(r => this.matchesFilter(r.id)).map(r => r.id);
        },

        areAllVisibleSelected() {
            const vis = this.visibleIds();
            return vis.length > 0 && vis.every(id => this.selectedIds.includes(id));
        },

        toggleSelectVisible() {
            const vis = this.visibleIds();
            if (this.areAllVisibleSelected()) {
                this.selectedIds = this.selectedIds.filter(id => !vis.includes(id));
            } else {
                const set = new Set([...this.selectedIds, ...vis]);
                this.selectedIds = Array.from(set);
            }
        },

        toggleEnforce(id) {
            const item = this.rules[id];
            if (!item) return;
            item.enforce = !item.enforce;
            if (item.enforce && (!item.hours || Number(item.hours) <= 0)) {
                item.hours = '8';
            }
        },

        applyToSelected(enforceFlag) {
            const parsedHours = Number(this.batchHours);
            const safeHours = (!isNaN(parsedHours) && parsedHours >= 1 && parsedHours <= 24) ? String(parsedHours) : '8';
            this.selectedIds.forEach(id => {
                if (this.rules[id]) {
                    this.rules[id].enforce = enforceFlag;
                    if (enforceFlag) {
                        this.rules[id].hours = safeHours;
                    }
                }
            });
        }
    };
}
</script>
@endsection
