@extends('layouts.master')
@section('title', 'Dashboard Karyawan')
@section('content')
    <div x-data="attendanceHandler()" class="max-w-5xl mx-auto space-y-6 animate-fade-in">
        <!-- Top 3 Penjualan Ramayana Bulan Ini -->
        @php
            $rankMeta = [
                1 => ['color' => '#E87A10', 'bg' => 'rgba(232,122,16,0.10)'],
                2 => ['color' => '#6B7FA3', 'bg' => 'rgba(107,127,163,0.10)'],
                3 => ['color' => '#A0724A', 'bg' => 'rgba(160,114,74,0.10)'],
            ];
        @endphp
        <div class="bg-white dark:bg-dark-card border border-slate-200/50 dark:border-slate-800/80 rounded-2xl shadow-sm overflow-hidden">
            {{-- Header --}}
            <div style="display:flex; align-items:center; justify-content:space-between; padding: 10px 14px 8px 14px; border-bottom: 1px solid rgba(148,163,184,0.15);">
                <div style="display:flex; align-items:center; gap:7px;">
                    <span style="font-size:14px; line-height:1;">🏆</span>
                    <div>
                        <div style="font-size:10px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; line-height:1;" class="text-slate-800 dark:text-slate-100">
                            3 Penjualan Terbaik Bulan Ini
                        </div>
                        <div style="font-size:9px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; margin-top:2px; line-height:1;" class="text-slate-400 dark:text-slate-500">
                            Berdasarkan Qty &middot; {{ \Carbon\Carbon::now()->translatedFormat('F Y') }}
                        </div>
                    </div>
                </div>
                <span style="font-size:14px; opacity:0.8;" class="text-orange-400 dark:text-orange-300">📈</span>
            </div>

            {{-- 3 Persons Row --}}
            @if(isset($top3Sales) && $top3Sales->count() > 0)
                <div style="display:flex; align-items:center; padding: 10px 8px; width:100%;">
                    @foreach($top3Sales as $i => $sale)
                        @php
                            $rank     = $i + 1;
                            $user     = $sale->user;
                            $name     = $user ? explode(' ', $user->name)[0] : 'N/A';
                            $initials = $user ? strtoupper(substr($user->name, 0, 1)) : '?';
                            $meta     = $rankMeta[$rank] ?? ['color' => '#94a3b8', 'bg' => 'rgba(148,163,184,0.1)'];
                        @endphp

                        {{-- Divider between cards --}}
                        @if($i > 0)
                            <div style="width:1px; align-self:stretch; background:rgba(148,163,184,0.15); margin:0 4px; flex-shrink:0;"></div>
                        @endif

                        {{-- Person card --}}
                        <div style="flex:1 1 0%; min-width:0; display:flex; flex-direction:column; align-items:center; gap:5px; padding:6px 4px; border-radius:12px; background:{{ $meta['bg'] }};">
                            {{-- Avatar + rank badge --}}
                            <div style="position:relative; display:inline-flex; flex-shrink:0;">
                                <div style="padding:2px; border-radius:50%; background:{{ $meta['color'] }}; flex-shrink:0;">
                                    @if($user && $user->avatar)
                                        <img src="{{ asset('storage/' . $user->avatar) }}"
                                             alt="{{ $user->name }}"
                                             style="width:38px; height:38px; border-radius:50%; object-fit:cover; border:2px solid white; display:block;">
                                    @else
                                        <div style="width:38px; height:38px; border-radius:50%; background:{{ $meta['color'] }}; color:#fff; font-weight:800; font-size:15px; display:flex; align-items:center; justify-content:center; border:2px solid white;">
                                            {{ $initials }}
                                        </div>
                                    @endif
                                </div>
                                {{-- Rank number badge --}}
                                <span style="position:absolute; bottom:-3px; right:-3px; width:16px; height:16px; border-radius:50%; background:{{ $meta['color'] }}; color:#fff; font-size:9px; font-weight:900; display:flex; align-items:center; justify-content:center; border:2px solid white; box-shadow:0 1px 4px rgba(0,0,0,0.25);">
                                    {{ $rank }}
                                </span>
                            </div>

                            {{-- Name --}}
                            <span style="font-size:11px; font-weight:700; text-align:center; max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; display:block;" class="text-slate-800 dark:text-slate-100" title="{{ $user?->name ?? 'N/A' }}">
                                {{ $name }}
                            </span>

                            {{-- Nama Lokasi / Counter --}}
                            <span style="font-size:7px; font-weight:700; color:{{ $meta['color'] }}; line-height:1; letter-spacing:0.02em; text-align:center; max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; display:block;"
                                  title="{{ $user?->location?->name ?? 'Lokasi tidak diset' }}">
                                {{ $user?->location?->name ?? '-' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="display:flex; align-items:center; justify-content:center; gap:8px; padding:16px 14px;">
                    <span style="font-size:22px;">🏆</span>
                    <p class="text-xs text-slate-400 dark:text-slate-500" style="font-weight:500;">Belum ada data penjualan bulan ini.</p>
                </div>
            @endif
        </div>

        {{-- ── Pengingat: LUPA ABSEN PULANG ────────────────────────────────────
             Muncul di hari-hari berikutnya selama karyawan punya hari kerja yang
             sudah absen masuk tapi TIDAK ada absen pulang. Pengingat otomatis
             hilang begitu karyawan mengajukan Lupa Absen untuk tanggal tersebut.
             Khusus Karyawan Ramayana. --}}
        @php
            $lupaAbsenPulang = collect();

            if (Auth::user()->role->slug === 'karyawan_ramayana') {
                $belumPulang = Auth::user()->attendances()
                    ->whereNotNull('check_in')
                    ->whereNull('check_out')
                    ->whereDate('date', '<', \Carbon\Carbon::today())
                    ->orderByDesc('date')
                    ->limit(10)
                    ->get();

                if ($belumPulang->isNotEmpty()) {
                    // Tanggal yang SUDAH diajukan Lupa Absen tidak perlu diingatkan lagi
                    $sudahDiajukan = Auth::user()->leaveRequests()
                        ->where('type', 'Lupa Absen')
                        ->whereIn('status', ['pending', 'approved'])
                        ->whereIn('start_date', $belumPulang->pluck('date')->map(fn($d) => \Carbon\Carbon::parse($d)->toDateString()))
                        ->pluck('start_date')
                        ->map(fn($d) => \Carbon\Carbon::parse($d)->toDateString())
                        ->all();

                    $lupaAbsenPulang = $belumPulang->reject(function ($a) use ($sudahDiajukan) {
                        return in_array(\Carbon\Carbon::parse($a->date)->toDateString(), $sudahDiajukan, true);
                    })->values();
                }
            }

            $sisaJatahLupaAbsen = Auth::user()->role->slug === 'karyawan_ramayana'
                ? \App\Models\LeaveRequest::lupaAbsenRemainingInMonth(Auth::id(), now())
                : null;
        @endphp

        @if($lupaAbsenPulang->count() > 0)
            <div class="rounded-2xl border-2 border-amber-300 dark:border-amber-600/70 bg-amber-50 dark:bg-amber-950/40 p-4 md:p-5 shadow-lg shadow-amber-500/10">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 shrink-0 rounded-xl bg-amber-100 dark:bg-amber-500/25 border border-amber-300 dark:border-amber-600/60 flex items-center justify-center text-lg">
                        ⏰
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <p class="text-[11px] font-black uppercase tracking-widest text-amber-800 dark:text-amber-200">
                                Anda Lupa Absen Pulang
                            </p>
                            <span class="px-2 py-0.5 rounded-full bg-rose-500 text-white text-[8px] font-black uppercase tracking-widest">
                                {{ $lupaAbsenPulang->count() }} Hari
                            </span>
                        </div>

                        <p class="text-xs font-medium text-amber-900 dark:text-amber-100 leading-relaxed">
                            Tanggal berikut tercatat sudah absen masuk tetapi <span class="font-bold">tidak ada absen pulang</span>:
                        </p>

                        <div class="flex flex-wrap gap-1.5 mt-2">
                            @foreach($lupaAbsenPulang as $a)
                                <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900/70 border border-amber-300 dark:border-amber-700/60 text-[10px] font-black text-amber-800 dark:text-amber-200">
                                    {{ \Carbon\Carbon::parse($a->date)->translatedFormat('d M Y') }}
                                    <span class="font-medium opacity-70">· masuk {{ \Carbon\Carbon::parse($a->check_in)->format('H:i') }}</span>
                                </span>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center gap-3 mt-3">
                            <a href="{{ route(Auth::user()->role->slug . '.leave-requests.index') }}"
                               class="inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all active:scale-95 shadow-sm">
                                Ajukan Lupa Absen
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            @if(!is_null($sisaJatahLupaAbsen))
                                <span class="text-[10px] font-bold text-amber-700 dark:text-amber-300">
                                    Sisa jatah bulan ini: {{ $sisaJatahLupaAbsen }} dari {{ \App\Models\LeaveRequest::LUPA_ABSEN_QUOTA_PER_MONTH }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @php
            $upcomingHolidays = \App\Models\Holiday::whereDate('date', '>=', \Carbon\Carbon::today())
                ->where(function ($q) {
                    $q->whereNull('division_id')->orWhere('division_id', Auth::user()->division_id);
                })
                ->orderBy('date', 'asc')
                ->get();
        @endphp

        @if($upcomingHolidays->count() > 0)
            <!-- Holiday Announcement Banner -->
            <div class="space-y-3">
                @foreach($upcomingHolidays as $holiday)
                    @php
                        $isToday = \Carbon\Carbon::parse($holiday->date)->isToday();
                        $dateStr = \Carbon\Carbon::parse($holiday->date)->translatedFormat('d F Y');
                        $bgStyle = $isToday ? 'background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);' : 'background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);';
                        $shadowColor = $isToday ? 'rgba(99, 102, 241, 0.15)' : 'rgba(59, 130, 246, 0.15)';
                    @endphp
                    <div class="rounded-2xl p-4 md:p-5 text-white flex items-center justify-between shadow-lg"
                        style="{{ $bgStyle }} box-shadow: 0 10px 25px -5px {{ $shadowColor }}; animate: fadeIn 0.4s ease-out;">
                        <div class="flex items-center space-x-4">
                            <div class="bg-white/10 p-2.5 rounded-xl backdrop-blur-md shadow-inner border border-white/10">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z">
                                    </path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-widest text-white/90">Hari Libur</h3>
                                <p class="text-sm text-white font-medium mt-0.5">
                                    @if($isToday)
                                        Hari ini ditetapkan sebagai hari libur: <strong
                                            class="text-white font-bold">{{ $holiday->description }}</strong>
                                    @else
                                        Tanggal <strong class="text-white font-bold">{{ $dateStr }}</strong> ditetapkan sebagai <strong
                                            class="text-white font-bold">{{ $holiday->description }}</strong>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Main Grid -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

            <!-- Left: Attendance Card -->
            <div
                class="bg-white dark:bg-dark-card border border-slate-200/50 dark:border-slate-800/80 rounded-2xl p-6 md:p-8 shadow-sm relative overflow-hidden flex flex-col justify-between min-h-[360px]">
                <!-- Accent Decoration -->
                <div class="absolute -left-10 -top-10 w-24 h-24 bg-blue-50/50 dark:bg-blue-950/10 rounded-full blur-2xl">
                </div>

                <div class="text-center relative z-10">
                    <h2 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em] mb-3">Status
                        Kehadiran</h2>
                    <div class="inline-block px-4 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800 text-slate-700 dark:text-slate-300 rounded-full text-[10px] font-bold uppercase tracking-widest"
                        x-text="locationStatus">Mencari Lokasi...</div>
                </div>

                <!-- Clock In / Clock Out Buttons -->
                <div class="max-w-[320px] mx-auto my-6 w-full relative z-10"
                     :class="(modeHanyaPulang || !tampilkanKolomAbsenKeluar) ? 'grid grid-cols-1' : 'grid grid-cols-2 gap-4'">
                    <!-- Clock In (disembunyikan saat mode "pulang saja") -->
                    <button x-show="!modeHanyaPulang" @click="submitAttendance('in')" :disabled="!isWithinRange || isSubmitting || hasCheckedIn"
                        :class="{
                                        'bg-blue-600 text-white hover:bg-blue-700 shadow-md shadow-blue-500/10 active:scale-95': isWithinRange && !hasCheckedIn && !isSubmitting,
                                        'bg-slate-50 dark:bg-slate-900/60 text-slate-350 dark:text-slate-700 border border-slate-200/30 dark:border-slate-850 cursor-not-allowed': !isWithinRange || hasCheckedIn,
                                        'opacity-60 cursor-wait': isSubmitting
                                    }"
                        class="relative aspect-square rounded-2xl flex flex-col items-center justify-center gap-2 transition-all duration-350 group cursor-pointer">
                        <svg class="w-7 h-7 transition-transform group-hover:scale-110" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                        <span class="text-[10px] font-bold uppercase tracking-widest">Absen Masuk</span>
                        <div x-show="hasCheckedIn"
                            class="absolute inset-0 bg-emerald-500/5 backdrop-blur-[0.5px] rounded-2xl flex items-center justify-center">
                            <div class="bg-emerald-500 rounded-full p-2 shadow-md shadow-emerald-500/30">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                        d="M5 13l4 4L19 7"></path>
                                </svg>
                            </div>
                        </div>
                    </button>

                    <!-- Clock Out (disembunyikan saat aturan ketat wajib jam kerja aktif dan belum terpenuhi) -->
                    <button x-show="tampilkanKolomAbsenKeluar" @click="submitAttendance('out')"
                        :disabled="!isWithinRange || isSubmitting || !bisaAbsenKeluar" :class="{
                                        'bg-orange-500 text-white hover:bg-orange-600 shadow-md shadow-orange-500/10 active:scale-95': isWithinRange && bisaAbsenKeluar && !isSubmitting,
                                        'bg-slate-50 dark:bg-slate-900/60 text-slate-350 dark:text-slate-700 border border-slate-200/30 dark:border-slate-850 cursor-not-allowed': !isWithinRange || !bisaAbsenKeluar,
                                        'opacity-60 cursor-wait': isSubmitting,
                                        'aspect-square': !modeHanyaPulang,
                                        'py-8': modeHanyaPulang
                                    }"
                        class="relative rounded-2xl flex flex-col items-center justify-center gap-2 transition-all duration-350 group cursor-pointer">
                        <svg class="w-7 h-7 transition-transform group-hover:scale-110" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1">
                            </path>
                        </svg>
                        <span class="text-[10px] font-bold uppercase tracking-widest">Absen Keluar</span>
                        <span x-show="modeHanyaPulang" class="text-[9px] font-medium normal-case tracking-normal opacity-80">Anda belum absen masuk hari ini</span>
                        <div x-show="hasCheckedOut"
                            class="absolute inset-0 bg-emerald-500/5 backdrop-blur-[0.5px] rounded-2xl flex items-center justify-center">
                            <div class="bg-emerald-500 rounded-full p-2 shadow-md shadow-emerald-500/30">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                        d="M5 13l4 4L19 7"></path>
                                </svg>
                            </div>
                        </div>
                    </button>
                </div>

                <!-- Timer Pulang Cepat -->
                <div x-show="hasCheckedIn && !hasCheckedOut" style="display:none;"
                    class="text-center mb-4 px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800 flex flex-col items-center justify-center gap-1">
                    <div class="flex items-center justify-center gap-2">
                        <span class="w-2 h-2 rounded-full animate-pulse"
                            :class="isEarlyLeave ? 'bg-orange-500' : 'bg-emerald-500'"></span>
                        <span class="text-[10px] font-bold uppercase tracking-wider"
                            :class="isEarlyLeave ? 'text-orange-500' : 'text-emerald-500'" x-text="timeLeftText"></span>
                    </div>
                    <span class="text-[9px] font-semibold text-slate-450 uppercase tracking-widest" x-show="isEarlyLeave"
                        x-text="estimatedOutText"></span>
                    <span class="text-[10px] font-bold text-rose-500 dark:text-rose-400 tracking-wide mt-0.5"
                        x-show="strictLockAktif" x-cloak>
                        🔒 Wajib <span x-text="requiredHoursLabel"></span> jam kerja penuh — Kolom Absen Keluar muncul otomatis setelah terpenuhi.
                    </span>
                </div>

                <!-- Distance Info -->
                <div
                    class="bg-slate-50 dark:bg-slate-900 rounded-xl px-5 py-3.5 border border-slate-250/20 dark:border-slate-800/80 flex items-center justify-between mb-2 relative z-10">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                            </path>
                        </svg>
                        <span
                            class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Jarak
                            ke Kantor</span>
                    </div>
                    <span class="text-sm font-bold text-slate-800 dark:text-slate-200" x-text="distanceText">-- m</span>
                </div>
                @if(Auth::user()->role->slug == 'karyawan_ramayana')
                    <p class="text-[9px] text-slate-400 dark:text-slate-600 text-center font-medium tracking-wide">
                        * Radius jangkauan:
                        @forelse(Auth::user()->all_locations as $loc)
                            {{ $loc->name }} ({{ $loc->radius }}m){{ !$loop->last ? ',' : '' }}
                        @empty
                            Tidak ada lokasi ditugaskan
                        @endforelse
                    </p>
                @else
                    <p class="text-[9px] text-slate-400 dark:text-slate-600 text-center font-medium tracking-wide">* Radius
                        jangkauan maksimal {{ $settings['office_radius'] ?? 50 }}m.</p>
                @endif

                @if(Auth::user()->role->slug == 'karyawan_ramayana')
                    {{-- ── Absen Manual: alternatif bebas kapan saja, pakai foto + cap waktu ──
                         Selalu tersedia (tidak menunggu di luar radius dulu). Cocok dipakai
                         kalau GPS tidak akurat atau memang sedang di luar radius toko. Foto
                         otomatis dicap tanggal/jam/nama sehingga tidak bisa dimanipulasi, dan
                         absennya langsung tercatat SAH tanpa perlu approval. --}}
                    <div class="max-w-[320px] mx-auto w-full mt-3"
                         :class="(modeHanyaPulang || !tampilkanKolomAbsenKeluar) ? 'grid grid-cols-1' : 'grid grid-cols-2 gap-4'">
                        <button x-show="!modeHanyaPulang" type="button" @click="bukaKameraAbsenManual('in')"
                            :disabled="isSubmitting || hasCheckedIn"
                            :class="(hasCheckedIn || isSubmitting) ? 'opacity-40 cursor-not-allowed border-slate-200 dark:border-slate-800 text-slate-400' : 'border-blue-200 dark:border-blue-900 text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-950/30 active:scale-95 cursor-pointer'"
                            class="flex items-center justify-center gap-1.5 text-[9px] font-bold uppercase tracking-widest py-2.5 rounded-xl border transition-all">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Absen Manual Masuk
                        </button>
                        <button x-show="tampilkanKolomAbsenKeluar" type="button" @click="bukaKameraAbsenManual('out')"
                            :disabled="isSubmitting || !bisaAbsenKeluar"
                            :class="(!bisaAbsenKeluar || isSubmitting) ? 'opacity-40 cursor-not-allowed border-slate-200 dark:border-slate-800 text-slate-400' : 'border-orange-200 dark:border-orange-900 text-orange-600 dark:text-orange-400 hover:bg-orange-50 dark:hover:bg-orange-950/30 active:scale-95 cursor-pointer'"
                            class="flex items-center justify-center gap-1.5 text-[9px] font-bold uppercase tracking-widest py-2.5 rounded-xl border transition-all">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Absen Manual Pulang
                        </button>
                    </div>
                    <p class="text-[9px] text-slate-400 dark:text-slate-600 text-center font-medium tracking-wide mt-2">
                        Di luar jangkauan atau GPS tidak akurat? Pakai <span class="font-bold">Absen Manual Masuk/Pulang</span> — foto Anda otomatis diberi cap waktu &amp; tetap tercatat sah.
                    </p>

                    {{-- Input kamera HP langsung (tersembunyi, dipicu tombol di atas) --}}
                    <input type="file" accept="image/*" capture="environment" x-ref="absenManualCameraInput"
                           @change="prosesFotoAbsenManual($event)" class="hidden">

                    {{-- Indikator singkat saat mencari nama lokasi dari GPS setelah foto diambil --}}
                    <div x-show="sedangCariAlamat" x-cloak
                         class="fixed inset-0 z-[250] bg-black/80 flex flex-col items-center justify-center gap-3 p-4">
                        <svg class="w-8 h-8 text-white animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <p class="text-[11px] font-bold text-white uppercase tracking-widest">Mencari Nama Lokasi...</p>
                    </div>

                    {{-- Modal konfirmasi foto sebelum dikirim --}}
                    <div x-show="manualModalTerbuka" x-cloak
                         class="fixed inset-0 z-[250] bg-black/80 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                        <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-sm w-full overflow-hidden shadow-2xl">
                            <div class="p-5">
                                <h3 class="text-sm font-black text-slate-900 dark:text-white uppercase tracking-widest mb-1">
                                    Konfirmasi Foto Absen <span x-text="manualTipe === 'in' ? 'Masuk' : 'Pulang'"></span>
                                </h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-3">Pastikan wajah Anda dan area counter terlihat jelas.</p>
                                <img :src="manualFotoData" alt="Foto absen manual" class="w-full rounded-2xl border-2 border-emerald-400 dark:border-emerald-600 max-h-72 object-contain bg-slate-950">
                                <div x-show="manualTipe === 'out' && isRamayana && isEarlyLeave" x-cloak
                                     class="mt-3 rounded-xl border border-amber-300 dark:border-amber-700/60 bg-amber-50 dark:bg-amber-950/40 px-3 py-2 text-[11px] font-semibold text-amber-800 dark:text-amber-200">
                                    ⚠️ Absenmu belum 8 jam kerja. Jika dilanjutkan, akan tercatat pulang cepat.
                                </div>
                            </div>
                            <div class="px-5 pb-3 flex gap-3">
                                <button type="button" @click="manualFotoData = ''; manualModalTerbuka = false; $refs.absenManualCameraInput.click()"
                                    class="flex-1 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-black py-3 rounded-2xl text-[10px] uppercase tracking-widest active:scale-95 transition-all">
                                    Ambil Ulang
                                </button>
                                <button type="button" @click="kirimAbsenManual()"
                                    class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-black py-3 rounded-2xl text-[10px] uppercase tracking-widest active:scale-95 transition-all">
                                    Kirim Absen
                                </button>
                            </div>
                            <button type="button" @click="batalkanAbsenManual()"
                                class="w-full text-center text-[10px] text-slate-400 pb-4 font-bold uppercase tracking-widest">
                                Batal
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right: Stats + History -->
            <div class="space-y-6">
                <!-- Stats Grid -->
                <div
                    class="bg-white dark:bg-dark-card border border-slate-200/50 dark:border-slate-800/80 rounded-2xl p-6 md:p-8 shadow-sm relative overflow-hidden group">
                    <h3
                        class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-[0.25em] mb-6 text-center">
                        Ringkasan Bulan Ini</h3>

                    <div class="grid grid-cols-2 gap-4">
                        <!-- Hadir (Blue) -->
                        <div
                            class="bg-blue-50/40 dark:bg-blue-950/20 border border-blue-100/60 dark:border-blue-900/30 rounded-2xl p-4 flex flex-col items-center justify-center transition-all hover:scale-[1.02] shadow-sm">
                            <p
                                class="text-[10px] font-bold text-blue-500 dark:text-blue-400 uppercase tracking-wider mb-1.5">
                                Hadir</p>
                            <p class="text-2xl font-bold text-blue-600 dark:text-blue-300 leading-none">
                                {{ Auth::user()->attendances()->whereMonth('date', now()->month)->whereYear('date', now()->year)->where('status', 'Hadir')->count() }}
                            </p>
                        </div>

                        <!-- Izin (Purple) -->
                        <div
                            class="bg-purple-50/40 dark:bg-purple-950/20 border border-purple-100/60 dark:border-purple-900/30 rounded-2xl p-4 flex flex-col items-center justify-center transition-all hover:scale-[1.02] shadow-sm">
                            <p
                                class="text-[10px] font-bold text-purple-500 dark:text-purple-400 uppercase tracking-wider mb-1.5">
                                Izin</p>
                            <p class="text-2xl font-bold text-purple-600 dark:text-purple-300 leading-none">
                                {{ Auth::user()->leaveRequests()->where('status', 'approved')->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count() }}
                            </p>
                        </div>

                        <!-- Early (Yellow/Amber) -->
                        <div
                            class="bg-amber-50/40 dark:bg-amber-950/20 border border-amber-100/60 dark:border-amber-900/30 rounded-2xl p-4 flex flex-col items-center justify-center transition-all hover:scale-[1.02] shadow-sm">
                            <p
                                class="text-[10px] font-bold text-amber-500 dark:text-amber-400 uppercase tracking-wider mb-1.5">
                                Pulang Cepat</p>
                            <p class="text-2xl font-bold text-amber-600 dark:text-amber-300 leading-none">
                                {{ Auth::user()->attendances()->whereMonth('date', now()->month)->whereYear('date', now()->year)->where('is_pulang_cepat', true)->count() }}
                            </p>
                        </div>

                        <!-- Late (Red) -->
                        <div
                            class="bg-rose-50/40 dark:bg-rose-950/20 border border-rose-100/60 dark:border-rose-900/30 rounded-2xl p-4 flex flex-col items-center justify-center transition-all hover:scale-[1.02] shadow-sm">
                            <p
                                class="text-[10px] font-bold text-rose-500 dark:text-rose-400 uppercase tracking-wider mb-1.5">
                                Terlambat</p>
                            <p class="text-2xl font-bold text-rose-600 dark:text-rose-300 leading-none">
                                {{ Auth::user()->attendances()->whereMonth('date', now()->month)->whereYear('date', now()->year)->where('status', 'Terlambat')->count() }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div
                    class="bg-white dark:bg-dark-card border border-slate-200/50 dark:border-slate-800/80 rounded-2xl overflow-hidden shadow-sm">
                    <div
                        class="px-5 py-4 border-b border-slate-200/50 dark:border-slate-800/80 flex items-center justify-between bg-slate-50/50 dark:bg-slate-900/30">
                        <h2 class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">Log
                            Riwayat Terbaru</h2>
                        <a href="{{ route(Auth::user()->role->slug . '.attendance.index') }}"
                            class="text-[9px] font-bold text-blue-500 dark:text-blue-400 uppercase tracking-widest hover:text-blue-600 dark:hover:text-blue-300 transition-colors">Semua
                            Riwayat &rarr;</a>
                    </div>
                    <div class="overflow-hidden">
                        <table class="w-full text-left">
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-850">
                                @forelse(Auth::user()->attendances()->latest()->take(2)->get() as $attendance)
                                    <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-900/20 transition-colors">
                                        <td class="px-5 py-4 whitespace-nowrap">
                                            <div class="flex items-center gap-3">
                                                <div
                                                    class="w-8 h-8 rounded-xl flex items-center justify-center bg-slate-100 dark:bg-slate-900 text-xs">
                                                    📅
                                                </div>
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800 dark:text-white">
                                                        {{ \Carbon\Carbon::parse($attendance->date)->translatedFormat('d M Y') }}
                                                    </p>
                                                    <p class="text-[10px] text-slate-400 dark:text-slate-500 font-medium">
                                                        {{ substr($attendance->check_in, 0, 5) }} -
                                                        {{ $attendance->check_out ? substr($attendance->check_out, 0, 5) : '--:--' }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-5 py-4 whitespace-nowrap text-right">
                                            <span
                                                class="px-2.5 py-1 rounded-lg text-[9px] font-bold uppercase tracking-wider border
                                                                        @if($attendance->status == 'Hadir') bg-emerald-50 dark:bg-emerald-950/30 text-emerald-600 dark:text-emerald-450 border-emerald-100 dark:border-emerald-900/20
                                                                        @elseif($attendance->status == 'Terlambat') bg-rose-50 dark:bg-rose-950/30 text-rose-600 dark:text-rose-450 border-rose-100 dark:border-rose-900/20
                                                                        @else bg-blue-50 dark:bg-blue-950/30 text-blue-600 dark:text-blue-450 border-blue-100 dark:border-blue-900/20 @endif">
                                                {{ $attendance->status }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2"
                                            class="px-6 py-8 text-center text-slate-400 dark:text-slate-650 text-xs font-medium italic">
                                            Belum ada aktivitas baru
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <button type="button" @click="showLeaveModal = true"
                        class="group bg-blue-600 hover:bg-blue-700 text-white rounded-2xl py-4 px-6 flex items-center justify-between shadow-md shadow-blue-500/10 active:scale-95 transition-all cursor-pointer">
                        <div class="flex flex-col text-left">
                            <span class="text-xs font-bold uppercase tracking-wider">Pengajuan Cepat</span>
                            <span class="text-[9px] text-blue-200 font-medium tracking-wider mt-0.5">Izin & Lupa
                                Absen</span>
                        </div>
                        <div
                            class="w-8 h-8 bg-white/10 rounded-xl flex items-center justify-center transition-transform group-hover:rotate-12 border border-white/5">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4">
                                </path>
                            </svg>
                        </div>
                    </button>

                    <a href="{{ route(Auth::user()->role->slug . '.leave-requests.index') }}"
                        class="group bg-white dark:bg-dark-card border border-slate-200/60 dark:border-slate-800 rounded-2xl py-4 px-6 flex items-center justify-between hover:bg-slate-50 dark:hover:bg-slate-900/60 shadow-sm active:scale-95 transition-all">
                        <div class="flex flex-col text-left">
                            <span
                                class="text-xs font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">Riwayat
                                Pengajuan</span>
                            <span
                                class="text-[9px] text-slate-450 dark:text-slate-500 font-medium tracking-wider mt-0.5">Log
                                Pengajuan Izin</span>
                        </div>
                        <div
                            class="w-8 h-8 bg-slate-100 dark:bg-slate-900 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-400 transition-transform group-hover:rotate-12 border border-slate-250/20 dark:border-slate-850">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                </path>
                            </svg>
                        </div>
                    </a>
                </div>
            </div>

        </div>

        <!-- Redesigned Mini Modal -->
        <div x-show="showLeaveModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-0"
            style="display: none;">
            <div x-show="showLeaveModal" x-transition.opacity class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm"
                @click="showLeaveModal = false"></div>

            <div x-show="showLeaveModal" x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                class="bg-white dark:bg-dark-card rounded-2xl shadow-xl relative z-10 w-full max-w-md overflow-hidden border border-slate-200/60 dark:border-slate-800/80 max-h-[90vh] flex flex-col">

                <div
                    class="px-6 py-4.5 border-b border-slate-100 dark:border-slate-800/80 flex items-center justify-between bg-slate-50/50 dark:bg-slate-900/20">
                    <div>
                        <h3 class="font-bold text-slate-800 dark:text-white text-sm uppercase tracking-wider">Form Pengajuan
                            Cepat</h3>
                    </div>
                    <button @click="showLeaveModal = false"
                        class="text-slate-400 hover:text-slate-600 dark:hover:text-white bg-slate-100 dark:bg-slate-900 p-1.5 rounded-lg transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <form action="{{ route(Auth::user()->role->slug . '.leave-requests.store') }}" method="POST"
                    class="p-6 overflow-y-auto space-y-4">
                    @csrf
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label
                                class="block text-[10px] font-bold text-slate-400 dark:text-slate-550 uppercase tracking-widest">Pilih
                                Jenis Izin</label>
                            <div class="grid grid-cols-2 gap-2">
                                <template
                                    x-for="item in ['Sakit', 'Izin Tidak Masuk', 'Izin Masuk Siang', 'Libur', 'Lupa Absen']">
                                    <button type="button" @click="selectedLeaveType = item"
                                        :class="selectedLeaveType === item ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-250/20 dark:border-slate-850 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                        class="p-2.5 rounded-xl border text-[10px] font-bold uppercase transition-all tracking-wider text-center cursor-pointer">
                                        <span x-text="item"></span>
                                    </button>
                                </template>
                            </div>
                            <input type="hidden" name="type" x-model="selectedLeaveType" required>
                        </div>

                        <template x-if="selectedLeaveType === 'Lupa Absen'">
                            <div
                                class="space-y-3 p-4 bg-slate-50 dark:bg-slate-900/60 rounded-xl border border-slate-200/50 dark:border-slate-850">
                                <label
                                    class="block font-bold text-slate-400 dark:text-slate-500 text-[9px] uppercase tracking-wider">Jenis
                                    Lupa Absen</label>
                                <input type="hidden" name="sub_type" x-model="subType"
                                    :required="selectedLeaveType === 'Lupa Absen'">
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" @click="subType = 'Absen Masuk'"
                                        :class="subType === 'Absen Masuk' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white dark:bg-slate-800 text-slate-700 border border-slate-200 dark:border-slate-700'"
                                        class="p-2.5 rounded-xl text-[10px] font-bold cursor-pointer">Masuk</button>
                                    <button type="button" @click="subType = 'Absen Pulang'"
                                        :class="subType === 'Absen Pulang' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white dark:bg-slate-800 text-slate-700 border border-slate-200 dark:border-slate-700'"
                                        class="p-2.5 rounded-xl text-[10px] font-bold cursor-pointer">Pulang</button>
                                </div>
                                <div class="space-y-1 mt-2.5" x-show="subType">
                                    <label
                                        class="block font-bold text-slate-400 dark:text-slate-500 text-[9px] uppercase tracking-wider">Jam
                                        Kejadian</label>
                                    <input type="time" name="time_start" :required="selectedLeaveType === 'Lupa Absen'"
                                        class="focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500">
                                </div>
                            </div>
                        </template>

                        <template x-if="selectedLeaveType === 'Izin Masuk Siang'">
                            <div
                                class="grid grid-cols-2 gap-3 p-4 bg-slate-50 dark:bg-slate-900/60 rounded-xl border border-slate-200/50 dark:border-slate-850">
                                <div class="space-y-1">
                                    <label
                                        class="block font-bold text-slate-400 dark:text-slate-500 text-[9px] uppercase tracking-wider">Mulai
                                        Jam</label>
                                    <input type="time" name="time_start"
                                        :required="selectedLeaveType === 'Izin Masuk Siang'">
                                </div>
                                <div class="space-y-1">
                                    <label
                                        class="block font-bold text-slate-400 dark:text-slate-500 text-[9px] uppercase tracking-wider">Sampai
                                        Jam</label>
                                    <input type="time" name="time_end" :required="selectedLeaveType === 'Izin Masuk Siang'">
                                </div>
                            </div>
                        </template>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1.5">
                                <label
                                    class="block font-bold text-slate-400 dark:text-slate-550 text-[9px] uppercase tracking-wider">Tanggal
                                    Mulai</label>
                                <input type="date" name="start_date" required :min="minStartDate" :max="maxStartDate" x-model="startDate">
                            </div>
                            <div class="space-y-1.5">
                                <label
                                    class="block font-bold text-slate-400 dark:text-slate-550 text-[9px] uppercase tracking-wider">Tanggal
                                    Selesai</label>
                                <input type="date" name="end_date" required :min="minEndDate">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label
                                class="block font-bold text-slate-400 dark:text-slate-550 text-[9px] uppercase tracking-wider">Alasan
                                Pengajuan</label>
                            <textarea name="reason" rows="2.5" required placeholder="Tuliskan keterangan/alasan lengkap..."
                                class="rounded-xl"></textarea>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-xl shadow-md shadow-blue-500/10 transition-all active:scale-95 text-xs uppercase tracking-widest cursor-pointer">
                            Kirim Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function attendanceHandler() {
            return {
                locationStatus: 'Mencari Lokasi...',
                isWithinRange: false,
                distanceText: '-- m',
                isSubmitting: false,
                showLeaveModal: false,
                selectedLeaveType: '',
                subType: '',
                today: '{{ date('Y-m-d') }}',
                startOfMonth: '{{ date('Y-m-01') }}',
                isStaffKantor: {{ Auth::user()->role->slug === 'karyawan' ? 'true' : 'false' }},
                startDate: '',
                get minStartDate() { return this.selectedLeaveType === 'Lupa Absen' ? this.startOfMonth : (this.isStaffKantor ? this.startOfMonth : this.today); },
                get maxStartDate() { return this.selectedLeaveType === 'Lupa Absen' ? this.today : ''; },
                get minEndDate() { return this.startDate ? this.startDate : (this.isStaffKantor ? this.startOfMonth : this.today); },
                @php
                    $todayAttendance = Auth::user()->attendances()->whereDate('date', \Carbon\Carbon::today())->first();

                    $userDivision = Auth::user()->division ? strtolower(trim(Auth::user()->division->name)) : '';
                    if (str_contains($userDivision, 'live streaming')) {
                        if ((!$todayAttendance || !$todayAttendance->check_in) && \Carbon\Carbon::now()->format('H:i') <= '08:30') {
                            $overnightAttendance = Auth::user()->attendances()
                                ->whereDate('date', \Carbon\Carbon::yesterday())
                                ->whereNotNull('check_in')
                                ->whereNull('check_out')
                                ->first();
                            if ($overnightAttendance) {
                                $todayAttendance = $overnightAttendance;
                            }
                        }
                    }

                    $todayLupaAbsen = Auth::user()->leaveRequests()
                        ->where('type', 'Lupa Absen')
                        ->whereIn('status', ['pending', 'approved'])
                        ->whereDate('start_date', \Carbon\Carbon::today())
                        ->latest()
                        ->first();
                @endphp
                            {{-- hasCheckedIn kini berarti "check_in benar-benar terisi", bukan sekadar
                                 barisnya ada. Ini penting sejak absen pulang bisa dilakukan tanpa absen
                                 masuk (mode pulang saja), yang membuat baris absensi bisa ada tapi
                                 check_in-nya kosong. --}}
                @php
                    $isRamayanaUser = Auth::user()->role->slug === 'karyawan_ramayana';
                    $userRequiredHours = $isRamayanaUser ? Auth::user()->getRequiredWorkHours() : 8;
                    $strictHoursEnforced = Auth::user()->isStrictWorkHoursEnforced();
                    $initialEarlyLeave = false;
                    if ($todayAttendance && $todayAttendance->check_in && !$todayAttendance->check_out) {
                        $attDateStr = $todayAttendance->date instanceof \Carbon\Carbon
                            ? $todayAttendance->date->format('Y-m-d')
                            : explode(' ', (string) $todayAttendance->date)[0];
                        $workedMinutes = (int) \Carbon\Carbon::parse($attDateStr . ' ' . $todayAttendance->check_in)
                            ->diffInMinutes(\Carbon\Carbon::now(), false);
                        $initialEarlyLeave = $workedMinutes < (int) round($userRequiredHours * 60);
                    }
                @endphp
                hasCheckedIn: {{ ($todayAttendance && $todayAttendance->check_in) ? 'true' : 'false' }},
                hasCheckedOut: {{ ($todayAttendance && $todayAttendance->check_out) ? 'true' : 'false' }},
                checkInTime: '{{ $todayAttendance ? $todayAttendance->check_in : '' }}',
                requiredHours: {{ $userRequiredHours }},
                strictWorkHours: {{ $strictHoursEnforced ? 'true' : 'false' }},

                {{-- ── Mode "Pulang Saja" (khusus Karyawan Ramayana) ─────────────────
                     Kalau karyawan belum absen masuk dan jam sudah >= 16:00, maka yang
                     ditampilkan HANYA tombol Absen Keluar. Tujuannya supaya karyawan yang
                     lupa absen masuk tidak keliru tercatat sebagai "absen masuk" di sore/
                     malam hari. Staff kantor & live streamer TIDAK terkena aturan ini. --}}
                isRamayana: {{ $isRamayanaUser ? 'true' : 'false' }},
                jamPulangSaja: 16,
                jamSekarang: new Date().getHours(),
                get modeHanyaPulang() {
                    return this.isRamayana
                        && !this.hasCheckedIn
                        && !this.hasCheckedOut
                        && this.jamSekarang >= this.jamPulangSaja;
                },
                get bisaAbsenKeluar() {
                    return (this.hasCheckedIn || this.modeHanyaPulang) && !this.hasCheckedOut;
                },
                get requiredHoursLabel() {
                    return Number.isInteger(this.requiredHours)
                        ? String(this.requiredHours)
                        : String(this.requiredHours).replace('.', ',');
                },
                get strictLockAktif() {
                    return this.isRamayana
                        && this.strictWorkHours
                        && this.hasCheckedIn
                        && !this.hasCheckedOut
                        && this.isEarlyLeave;
                },
                get tampilkanKolomAbsenKeluar() {
                    return !this.strictLockAktif;
                },
                locations: [
                    @if(Auth::user()->role->slug == 'karyawan_ramayana')
                        @foreach(Auth::user()->all_locations as $loc)
                                                {
                            name: {!! json_encode($loc->name) !!},
                            lat: {{ $loc->latitude }},
                            long: {{ $loc->longitude }},
                            radius: {{ $loc->radius }}
                                                },
                        @endforeach
                    @else
                        {
                            name: 'Kantor Pusat',
                            lat: {{ $settings['office_latitude'] ?? -7.232539 }},
                            long: {{ $settings['office_longitude'] ?? 112.776228 }},
                            radius: {{ $settings['office_radius'] ?? 50 }}
                                                }
                    @endif
                            ],
                userLat: null,
                userLong: null,
                gpsAlertShown: false,

                isEarlyLeave: {{ $initialEarlyLeave ? 'true' : 'false' }},
                timeLeftText: '',
                estimatedOutText: '',

                // ── Absen Manual (foto + cap waktu) ─────────────────────────────
                manualTipe: null,        // 'in' atau 'out' yang sedang diproses
                manualFotoData: '',      // data URL foto yang sudah dicap waktu
                manualModalTerbuka: false,
                namaCounterAbsen: @json(Auth::user()->location->name ?? (Auth::user()->division->name ?? '-')),
                namaKaryawanAbsen: @json(Auth::user()->name),

                bukaKameraAbsenManual(tipe) {
                    if (this.isSubmitting) return;
                    if (tipe === 'in' && (this.hasCheckedIn || this.modeHanyaPulang)) return;
                    if (tipe === 'out' && (!this.bisaAbsenKeluar || this.strictLockAktif)) return;
                    this.manualTipe = tipe;
                    this.manualFotoData = '';
                    this.$refs.absenManualCameraInput.click();
                },

                sedangCariAlamat: false,

                async prosesFotoAbsenManual(event) {
                    const input = event.target;
                    const file = input.files && input.files[0];
                    if (!file) return;

                    let alamat = null;
                    this.sedangCariAlamat = true;
                    try {
                        // Cari nama alamat dari GPS dengan batas waktu ketat 3 detik
                        // agar spinner tidak pernah menggantung di jaringan lambat.
                        alamat = await this.ambilAlamatDariGps();
                    } finally {
                        this.sedangCariAlamat = false;
                    }

                    const renderToCanvas = (img, cleanupUrl = null) => {
                        try {
                            this.manualFotoData = this.capWatermarkAbsenManual(
                                img,
                                img.naturalWidth || img.width,
                                img.naturalHeight || img.height,
                                alamat
                            );
                            this.manualModalTerbuka = true;
                        } catch (err) {
                            console.error('Gagal memproses kanvas foto:', err);
                            Swal.fire('Gagal Memproses Foto', 'Ukuran atau format foto tidak dapat diproses. Coba ambil ulang dengan resolusi kamera lebih kecil.', 'error');
                        } finally {
                            if (cleanupUrl) URL.revokeObjectURL(cleanupUrl);
                            input.value = '';
                        }
                    };

                    // Prioritaskan ObjectURL (jauh lebih hemat memori HP daripada base64 10MB+)
                    if (typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function') {
                        const objectUrl = URL.createObjectURL(file);
                        const img = new Image();
                        img.onload = () => renderToCanvas(img, objectUrl);
                        img.onerror = () => {
                            URL.revokeObjectURL(objectUrl);
                            input.value = '';
                            Swal.fire('Format Foto Tidak Didukung', 'Foto dari kamera gagal dimuat (misal format HEIC). Ubah format kamera HP ke JPEG/JPG atau coba ambil ulang.', 'warning');
                        };
                        img.src = objectUrl;
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const img = new Image();
                        img.onload = () => renderToCanvas(img);
                        img.onerror = () => {
                            input.value = '';
                            Swal.fire('Format Foto Tidak Didukung', 'Foto gagal dimuat. Silakan ambil ulang.', 'warning');
                        };
                        img.src = e.target.result;
                    };
                    reader.onerror = () => {
                        input.value = '';
                        Swal.fire('Gagal Membaca Foto', 'Tidak dapat membaca file foto dari perangkat. Silakan coba lagi.', 'error');
                    };
                    reader.readAsDataURL(file);
                },

                /**
                 * Ubah koordinat GPS jadi nama lokasi yang bisa dibaca (mis. "Jl. Raya
                 * Gubeng, Surabaya"), memakai layanan reverse-geocoding gratis OpenStreetMap
                 * Nominatim (tanpa perlu API key). Timeout 3 detik mencakup seluruh
                 * request + pembacaan JSON agar spinner tidak pernah macet saat jaringan
                 * dalam gedung lambat.
                 */
                async ambilAlamatDariGps() {
                    if (this.userLat === null || this.userLong === null) {
                        return null;
                    }
                    const controller = new AbortController();
                    const timeoutId = setTimeout(() => controller.abort(), 3000);
                    try {
                        const resp = await fetch(
                            `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${this.userLat}&lon=${this.userLong}&zoom=17&addressdetails=1`,
                            { signal: controller.signal, headers: { 'Accept-Language': 'id' } }
                        );
                        if (!resp.ok) return null;

                        const data = await resp.json();
                        const a = data.address || {};
                        const jalan = a.road || a.pedestrian || a.footway || '';
                        const area = a.suburb || a.village || a.city_district || '';
                        const kota = a.city || a.town || a.regency || a.county || '';
                        const bagian = [jalan, area, kota].filter(Boolean);

                        if (bagian.length > 0) return bagian.join(', ');
                        if (data.display_name) return data.display_name.split(',').slice(0, 3).join(',').trim();
                        return null;
                    } catch (e) {
                        console.warn('Gagal mengambil nama lokasi dari GPS, memakai koordinat sebagai cadangan:', e);
                        return null;
                    } finally {
                        clearTimeout(timeoutId);
                    }
                },

                /**
                 * Cap tanggal, jam, nama counter, nama karyawan, dan LOKASI GPS langsung
                 * ke piksel foto (bukan metadata) supaya tidak bisa dimanipulasi. Lebar
                 * dibatasi 800px dan kualitas dikompres cukup agar ukuran file kecil
                 * (~100-200KB), mengurangi risiko diblokir firewall keamanan hosting.
                 *
                 * @param {string|null} alamat Nama lokasi hasil reverse-geocoding, atau
                 *                              null untuk memakai koordinat sebagai cadangan.
                 */
                capWatermarkAbsenManual(imageOrVideo, lebarAsli, tinggiAsli, alamat = null) {
                    const LEBAR_MAKSIMAL = 800;
                    const rasio = lebarAsli > LEBAR_MAKSIMAL ? LEBAR_MAKSIMAL / lebarAsli : 1;

                    const canvas = document.createElement('canvas');
                    canvas.width = Math.round(lebarAsli * rasio);
                    canvas.height = Math.round(tinggiAsli * rasio);
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(imageOrVideo, 0, 0, canvas.width, canvas.height);

                    const now = new Date();
                    const tanggal = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                    const jam = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

                    // Lokasi GPS pada saat foto diambil — memakai NAMA jalan/area hasil
                    // reverse-geocoding kalau berhasil didapat (mis. "Jl. Raya Gubeng,
                    // Surabaya"), kalau tidak berhasil dicari, koordinat mentah dipakai
                    // sebagai cadangan. Ini selalu berdasarkan GPS asli perangkat
                    // karyawan saat itu, BUKAN nama counter yang cuma teks tetap.
                    const adaGps = this.userLat !== null && this.userLong !== null;
                    const teksLokasi = alamat
                        ? alamat
                        : (adaGps ? this.userLat.toFixed(5) + ', ' + this.userLong.toFixed(5) : 'GPS tidak tersedia saat difoto');

                    const skala = canvas.width / 1000;
                    const pad = Math.round(18 * skala);
                    const fontBesar = Math.max(14, Math.round(30 * skala));
                    const fontKecil = Math.max(11, Math.round(22 * skala));
                    const tinggiBar = fontBesar + fontKecil * 4 + pad * 3.4;

                    const grad = ctx.createLinearGradient(0, canvas.height - tinggiBar, 0, canvas.height);
                    grad.addColorStop(0, 'rgba(0,0,0,0.30)');
                    grad.addColorStop(1, 'rgba(0,0,0,0.82)');
                    ctx.fillStyle = grad;
                    ctx.fillRect(0, canvas.height - tinggiBar, canvas.width, tinggiBar);

                    ctx.textBaseline = 'top';
                    ctx.shadowColor = 'rgba(0,0,0,0.9)';
                    ctx.shadowBlur = Math.round(4 * skala);
                    let y = canvas.height - tinggiBar + pad;

                    ctx.fillStyle = '#ffffff';
                    ctx.font = '700 ' + fontBesar + 'px sans-serif';
                    ctx.fillText(jam + ' WIB', pad, y);
                    y += fontBesar + Math.round(pad / 2);

                    ctx.fillStyle = '#e2e8f0';
                    ctx.font = '600 ' + fontKecil + 'px sans-serif';
                    ctx.fillText(tanggal, pad, y);
                    y += fontKecil + Math.round(pad / 4);

                    ctx.fillStyle = '#93c5fd';
                    ctx.font = '700 ' + fontKecil + 'px sans-serif';
                    ctx.fillText('📍 ' + this.namaCounterAbsen, pad, y);
                    y += fontKecil + Math.round(pad / 4);

                    // Nama alamat hasil pencarian bisa panjang — potong dengan "..." kalau
                    // lebarnya melebihi kanvas, supaya tidak terpotong tanggung di tepi foto.
                    ctx.fillStyle = adaGps ? '#86efac' : '#fca5a5';
                    ctx.font = '700 ' + fontKecil + 'px sans-serif';
                    let teksLokasiTampil = '🌐 ' + teksLokasi;
                    const lebarMaksTeks = canvas.width - pad * 2;
                    while (ctx.measureText(teksLokasiTampil).width > lebarMaksTeks && teksLokasiTampil.length > 10) {
                        teksLokasiTampil = teksLokasiTampil.slice(0, -4) + '...';
                    }
                    ctx.fillText(teksLokasiTampil, pad, y);
                    y += fontKecil + Math.round(pad / 4);

                    ctx.fillStyle = '#fcd34d';
                    ctx.font = '700 ' + fontKecil + 'px sans-serif';
                    ctx.fillText(this.namaKaryawanAbsen, pad, y);

                    ctx.shadowBlur = 0;

                    return canvas.toDataURL('image/jpeg', 0.6);
                },

                batalkanAbsenManual() {
                    this.manualModalTerbuka = false;
                    this.manualFotoData = '';
                    this.manualTipe = null;
                },

                belumMemenuhiJamKerja() {
                    if (this.checkInTime && !this.hasCheckedOut) {
                        const [h, m, s] = this.checkInTime.split(':');
                        const checkInDate = new Date();
                        checkInDate.setHours(h, m, s || 0, 0);
                        const requiredMs = this.requiredHours * 60 * 60 * 1000;
                        return (new Date() - checkInDate) < requiredMs;
                    }
                    return this.isEarlyLeave;
                },

                konfirmasiCheckoutJikaBelumPenuh(onConfirm) {
                    if (!this.belumMemenuhiJamKerja()) {
                        onConfirm();
                        return;
                    }

                    const isDark = document.documentElement.classList.contains('dark');
                    const swalOptions = this.isRamayana
                        ? {
                            title: `Belum ${this.requiredHoursLabel} Jam Kerja`,
                            text: `Absenmu belum ${this.requiredHoursLabel} jam kerja, apakah anda yakin untuk melakukan absen?`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#ef4444',
                            cancelButtonColor: '#94a3b8',
                            confirmButtonText: 'Ya, Yakin Absen',
                            cancelButtonText: 'Batal',
                            background: isDark ? '#1e293b' : '#ffffff',
                            color: isDark ? '#f1f5f9' : '#1e293b'
                        }
                        : {
                            title: 'Pulang Cepat?',
                            text: `Anda belum bekerja ${this.requiredHours} jam hari ini. Jika absen pulang sekarang, Anda akan tercatat "Pulang Cepat". Lanjutkan?`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#ef4444',
                            cancelButtonColor: '#94a3b8',
                            confirmButtonText: 'Ya, Pulang Cepat',
                            cancelButtonText: 'Batal',
                            background: isDark ? '#1e293b' : '#ffffff',
                            color: isDark ? '#f1f5f9' : '#1e293b'
                        };

                    Swal.fire(swalOptions).then((result) => {
                        if (result.isConfirmed) onConfirm();
                    });
                },

                kirimAbsenManual() {
                    if (!this.manualFotoData || !this.manualTipe || this.isSubmitting) return;

                    const tipe = this.manualTipe;
                    const proceedManual = () => {
                        if (!navigator.onLine) {
                            Swal.fire({
                                title: 'Tidak Ada Sinyal Internet',
                                text: 'Koneksi internet HP Anda sedang terputus. Nyalakan data/WiFi terlebih dahulu lalu coba kirim ulang.',
                                icon: 'warning',
                                confirmButtonColor: '#2563eb'
                            });
                            return;
                        }

                        this.isSubmitting = true;
                        this.manualModalTerbuka = false;

                        const isDark = document.documentElement.classList.contains('dark');
                        Swal.fire({
                            title: 'Mengirim Foto Absen...',
                            text: 'Mohon tunggu dan jangan tutup halaman sampai muncul keterangan berhasil.',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            background: isDark ? '#1e293b' : '#ffffff',
                            color: isDark ? '#f1f5f9' : '#1e293b',
                            didOpen: () => Swal.showLoading()
                        });

                        // Ubah data URL foto jadi FILE ASLI (multipart), bukan teks base64
                        // raksasa — supaya tidak berisiko diblokir firewall keamanan hosting.
                        const bagian = this.manualFotoData.split(',');
                        const mime = (bagian[0].match(/:(.*?);/) || [])[1] || 'image/jpeg';
                        const biner = atob(bagian[1]);
                        const bytes = new Uint8Array(biner.length);
                        for (let i = 0; i < biner.length; i++) bytes[i] = biner.charCodeAt(i);
                        const file = new File([bytes], 'absen-manual.jpg', { type: mime });

                        const fd = new FormData();
                        fd.append('method', 'manual');
                        fd.append('photo', file);
                        if (this.userLat !== null) fd.append('lat', this.userLat);
                        if (this.userLong !== null) fd.append('long', this.userLong);

                        const url = tipe === 'in'
                            ? "{{ route(Auth::user()->role->slug . '.attendance.store') }}"
                            : "{{ route(Auth::user()->role->slug . '.attendance.checkout') }}";

                        const uploadController = new AbortController();
                        const uploadTimeoutId = setTimeout(() => uploadController.abort(), 45000);

                        fetch(url, {
                            method: 'POST',
                            signal: uploadController.signal,
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: fd
                        })
                            .then(async response => {
                                if (!response.ok) {
                                    if (response.status === 419) {
                                        throw new Error('SESSION_EXPIRED');
                                    }
                                    if (response.status === 413) {
                                        throw new Error('FILE_TOO_LARGE');
                                    }
                                    const text = await response.text();
                                    let serverMsg = '';
                                    try {
                                        const parsed = JSON.parse(text);
                                        serverMsg = parsed.message || '';
                                    } catch (_) {
                                        serverMsg = text.substring(0, 120).replace(/(<([^>]+)>)/gi, '').trim();
                                    }
                                    throw new Error('HTTP ' + response.status + (serverMsg ? ' - ' + serverMsg : ''));
                                }
                                return response.json();
                            })
                            .then(data => {
                                if (data.success) {
                                    this.manualFotoData = '';
                                    this.manualTipe = null;
                                    Swal.fire({
                                        title: 'Absen Berhasil! ✨',
                                        text: data.message || 'Absen manual Anda berhasil dicatat.',
                                        icon: 'success',
                                        background: isDark ? '#1e293b' : '#ffffff',
                                        color: isDark ? '#f1f5f9' : '#1e293b',
                                        confirmButtonColor: '#16a34a',
                                        confirmButtonText: 'OK, Mengerti',
                                        customClass: { popup: 'rounded-2xl', confirmButton: 'rounded-lg px-6' }
                                    }).then(() => window.location.reload());
                                } else {
                                    this.manualFotoData = '';
                                    this.manualTipe = null;
                                    Swal.fire({
                                        title: 'Absen Gagal Dicatat',
                                        text: data.message || 'Gagal mencatat absen, silakan coba lagi.',
                                        icon: 'error',
                                        background: isDark ? '#1e293b' : '#ffffff',
                                        color: isDark ? '#f1f5f9' : '#1e293b',
                                        confirmButtonColor: '#2563eb',
                                        customClass: { popup: 'rounded-2xl', confirmButton: 'rounded-lg px-6' }
                                    });
                                }
                            })
                            .catch(err => {
                                console.error("Submit error:", err);
                                let title = 'Gagal Mengirim Absen';
                                let msg = 'Terjadi kendala: ' + err.message;
                                if (err.name === 'AbortError') {
                                    title = 'Sinyal Terlalu Lambat';
                                    msg = 'Upload foto terputus karena koneksi internet terlalu lambat (timeout 45 detik). Pindah ke tempat sinyal lebih kuat lalu buka lagi Absen Manual (foto Anda masih tersimpan).';
                                } else if (err.message === 'Failed to fetch' || !navigator.onLine) {
                                    title = 'Sinyal / Koneksi Terputus';
                                    msg = 'Gagal terhubung ke server karena sinyal internet terputus. Cek sinyal/WiFi Anda lalu coba kirim ulang.';
                                } else if (err.message === 'SESSION_EXPIRED') {
                                    title = 'Sesi Halaman Kedaluwarsa';
                                    msg = 'Halaman sudah terlalu lama terbuka. Silakan muat ulang (refresh) halaman lalu ulangi absen.';
                                } else if (err.message === 'FILE_TOO_LARGE') {
                                    title = 'Ukuran Foto Terlalu Besar';
                                    msg = 'Ukuran foto melebihi batas server. Silakan ambil ulang foto.';
                                }
                                Swal.fire({
                                    title: title,
                                    text: msg,
                                    icon: 'error',
                                    background: isDark ? '#1e293b' : '#ffffff',
                                    color: isDark ? '#f1f5f9' : '#1e293b',
                                    confirmButtonColor: '#2563eb'
                                });
                            })
                            .finally(() => {
                                clearTimeout(uploadTimeoutId);
                                this.isSubmitting = false;
                            });
                    };

                    if (tipe === 'out' && this.isRamayana) {
                        if (this.strictWorkHours && this.belumMemenuhiJamKerja()) {
                            Swal.fire({
                                title: `Belum ${this.requiredHoursLabel} Jam Kerja`,
                                text: `Aturan absen Anda mewajibkan minimal ${this.requiredHoursLabel} jam kerja sebelum dapat absen keluar.`,
                                icon: 'warning',
                                background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                color: document.documentElement.classList.contains('dark') ? '#f1f5f9' : '#1e293b',
                                confirmButtonColor: '#2563eb'
                            });
                            return;
                        }
                        this.konfirmasiCheckoutJikaBelumPenuh(proceedManual);
                    } else {
                        proceedManual();
                    }
                },

                init() {
                    this.trackLocation();
                    this.startTimer();
                },

                startTimer() {
                    if (!this.checkInTime || this.hasCheckedOut) return;

                    const [h, m, s] = this.checkInTime.split(':');
                    const checkInDate = new Date();
                    checkInDate.setHours(h, m, s || 0, 0);
                    const estDate = new Date(checkInDate.getTime() + (this.requiredHours * 60 * 60 * 1000));
                    const estH = String(estDate.getHours()).padStart(2, '0');
                    const estM = String(estDate.getMinutes()).padStart(2, '0');
                    this.estimatedOutText = `Estimasi jam pulang: ${estH}:${estM}`;

                    const updateTime = () => {
                        const now = new Date();
                        checkInDate.setHours(h, m, s || 0, 0);

                        const diffMs = now - checkInDate;
                        const requiredMs = this.requiredHours * 60 * 60 * 1000;
                        const remainingMs = requiredMs - diffMs;

                        if (remainingMs > 0) {
                            this.isEarlyLeave = true;
                            // Format remaining time
                            const remH = Math.floor(remainingMs / (1000 * 60 * 60));
                            const remM = Math.floor((remainingMs % (1000 * 60 * 60)) / (1000 * 60));
                            const remS = Math.floor((remainingMs % (1000 * 60)) / 1000);
                            this.timeLeftText = `Sisa ${remH} Jam ${remM} Menit ${remS} Detik Lagi`;
                        } else {
                            this.isEarlyLeave = false;
                            this.timeLeftText = `${this.requiredHours} Jam Terpenuhi ✨ (Luar Biasa, Tetap Semangat {{ explode(' ', Auth::user()->name)[0] }}! 💪)`;
                        }
                    };
                    updateTime();
                    setInterval(updateTime, 1000); // update every second
                },

                trackLocation() {
                    if (!navigator.geolocation) {
                        this.locationStatus = 'GPS Tidak Mendukung';
                        return;
                    }

                    navigator.geolocation.watchPosition(
                        (position) => {
                            this.userLat = position.coords.latitude;
                            this.userLong = position.coords.longitude;
                            this.gpsAlertShown = false; // Reset status alert saat berhasil mendapat lokasi
                            this.calculateDistance();
                        },
                        (err) => {
                            console.error("GPS error:", err);

                            let title = '';
                            let text = '';

                            if (err.code === 1) { // PERMISSION_DENIED
                                this.locationStatus = 'IZIN LOKASI DITOLAK';
                                title = 'Izin Lokasi Diblokir 🔒';
                                text = 'Harap Aktifkan Lokasi anda di atas bar HP anda, kalau memang belum bisa silahkan Buka Pengaturan HP -> Aplikasi -> Kelola Aplikasi -> Cari Chrome -> Izin Aplikasi -> Aktifkan izin Lokasi.';
                            } else if (err.code === 3) { // TIMEOUT
                                this.locationStatus = 'TIMEOUT PENCARIAN LOKASI';
                                title = 'Pencarian Lokasi Timeout ⏳';
                                text = 'Waktu pencarian lokasi habis. Pastikan koneksi internet stabil dan silakan berpindah ke tempat terbuka (tidak terhalang gedung tebal) agar sinyal GPS satelit bisa mendeteksi posisi Anda.';
                            } else { // POSITION_UNAVAILABLE or other errors
                                this.locationStatus = 'GPS MATI / TIDAK AKTIF';
                                title = 'Aktifkan GPS / Lokasi Di HP Anda 📍';
                                text = 'Layanan lokasi (GPS) pada HP Anda tidak aktif atau tidak dapat dideteksi. Harap aktifkan GPS (Layanan Lokasi) di menu bar atas HP Anda.';
                            }

                            if (!this.gpsAlertShown) {
                                this.gpsAlertShown = true;
                                Swal.fire({
                                    title: title,
                                    text: text,
                                    icon: 'warning',
                                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                    color: document.documentElement.classList.contains('dark') ? '#f1f5f9' : '#1e293b',
                                    confirmButtonColor: '#2563eb',
                                    customClass: {
                                        popup: 'rounded-2xl',
                                        confirmButton: 'rounded-lg px-6'
                                    }
                                });
                            }
                        },
                        {
                            enableHighAccuracy: true,
                            timeout: 10000, // Timeout 10 detik agar tidak menggantung selamanya
                            maximumAge: 5000 // Mengizinkan cache lokasi jika baru berumur maksimal 5 detik
                        }
                    );
                },

                calculateDistance() {
                    if (this.locations.length === 0) {
                        this.distanceText = '-- m';
                        this.isWithinRange = false;
                        this.locationStatus = 'Tidak ada lokasi absen ditugaskan';
                        return;
                    }

                    const R = 6371e3;
                    const p1 = this.userLat * Math.PI / 180;

                    let minDistance = null;
                    let isWithinAny = false;
                    let nearestRadius = 0;

                    this.locations.forEach(loc => {
                        const p2 = loc.lat * Math.PI / 180;
                        const dp = (loc.lat - this.userLat) * Math.PI / 180;
                        const dl = (loc.long - this.userLong) * Math.PI / 180;

                        const a = Math.sin(dp / 2) * Math.sin(dp / 2) +
                            Math.cos(p1) * Math.cos(p2) *
                            Math.sin(dl / 2) * Math.sin(dl / 2);
                        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                        const distance = Math.round(c * R);

                        if (minDistance === null || distance < minDistance) {
                            minDistance = distance;
                            nearestRadius = loc.radius;
                        }

                        if (distance <= loc.radius) {
                            isWithinAny = true;
                        }
                    });

                    this.distanceText = `${minDistance} m`;

                    if (isWithinAny) {
                        this.isWithinRange = true;
                        this.locationStatus = 'Siap Absen ✨';
                    } else {
                        this.isWithinRange = false;
                        this.locationStatus = `Di Luar Radius (Min ${nearestRadius}m)`;
                    }
                },

                submitAttendance(type) {

                    if (this.isSubmitting || !this.isWithinRange) return;
                    if (type === 'in' && (this.hasCheckedIn || this.modeHanyaPulang)) return;
                    // Absen keluar kini boleh dilakukan tanpa absen masuk saat mode
                    // "pulang saja" aktif (Karyawan Ramayana, jam >= 16:00).
                    if (type === 'out' && (!this.bisaAbsenKeluar || this.strictLockAktif)) return;

                    const proceed = () => {
                        this.isSubmitting = true;
                        const url = type === 'in' ? "{{ route(Auth::user()->role->slug . '.attendance.store') }}" : "{{ route(Auth::user()->role->slug . '.attendance.checkout') }}";

                        fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                lat: this.userLat,
                                long: this.userLong
                            })
                        })
                            .then(async response => {
                                if (!response.ok) {
                                    const text = await response.text();
                                    throw new Error('HTTP ' + response.status + ' - ' + (text.substring(0, 100).replace(/(<([^>]+)>)/gi, "")));
                                }
                                return response.json();
                            })
                            .then(data => {
                                if (data.success) {
                                    Swal.fire({
                                        title: 'Berhasil! ✨',
                                        text: data.message,
                                        icon: 'success',
                                        background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                        color: document.documentElement.classList.contains('dark') ? '#f1f5f9' : '#1e293b',
                                        confirmButtonColor: '#2563eb',
                                        customClass: {
                                            popup: 'rounded-2xl',
                                            confirmButton: 'rounded-lg px-6'
                                        }
                                    }).then(() => window.location.reload());
                                } else {
                                    Swal.fire({
                                        title: 'Gagal',
                                        text: data.message || 'Gagal, coba lagi.',
                                        icon: 'error',
                                        background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                        color: document.documentElement.classList.contains('dark') ? '#f1f5f9' : '#1e293b',
                                        confirmButtonColor: '#2563eb',
                                        customClass: {
                                            popup: 'rounded-2xl',
                                            confirmButton: 'rounded-lg px-6'
                                        }
                                    });
                                }
                            })
                            .catch(err => {
                                console.error("Submit error:", err);
                                Swal.fire('Error Detail', 'Gagal: ' + err.message, 'error');
                            })
                            .finally(() => {
                                this.isSubmitting = false;
                            });
                    };

                    if (type === 'out') {
                        this.konfirmasiCheckoutJikaBelumPenuh(proceed);
                    } else {
                        proceed();
                    }
                }
            }
        }
    </script>
@endsection