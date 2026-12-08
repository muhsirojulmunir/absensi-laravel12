@php
    $locationOptions = collect($locations)->map(fn($loc) => [
        'id'     => (string) $loc->id,
        'name'   => $loc->name,
        'radius' => (int) $loc->radius,
        'label'  => "{$loc->name} (Radius: {$loc->radius}m)",
    ])->values();
@endphp

<div x-data="{
        open: false,
        search: '',
        selectedId: @js((string) ($selectedLocationId ?? '')),
        options: @js($locationOptions),
        get selectedOption() {
            return this.options.find(o => o.id === this.selectedId) || null;
        },
        get filteredOptions() {
            const q = this.search.toLowerCase().trim();
            if (!q) return this.options;
            return this.options.filter(o => o.label.toLowerCase().includes(q));
        },
        selectOption(opt) {
            this.selectedId = opt ? opt.id : '';
            this.open = false;
            this.search = '';
        },
        toggleOpen() {
            this.open = !this.open;
            if (this.open) {
                this.$nextTick(() => this.$refs.locSearchInput?.focus());
            }
        }
     }"
     @reset-location-select.window="selectedId = ''; open = false; search = '';"
     @click.outside="open = false"
     @keydown.escape.window="open = false"
     class="relative">

    <input type="hidden" name="location_id" id="location_id" :value="selectedId">

    <button type="button"
            @click="toggleOpen()"
            class="w-full flex items-center justify-between gap-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-3 text-sm text-left outline-none transition-all focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:bg-white dark:focus:bg-slate-900 cursor-pointer">
        <span class="truncate"
              :class="selectedOption ? 'text-slate-900 dark:text-white font-medium' : 'text-slate-400 dark:text-slate-500'"
              x-text="selectedOption ? selectedOption.label : 'Pilih Lokasi Utama'"></span>
        <div class="flex items-center gap-1.5 flex-shrink-0">
            <span x-show="selectedId"
                  @click.stop="selectOption(null)"
                  title="Hapus pilihan"
                  class="text-slate-400 hover:text-rose-500 p-0.5 rounded cursor-pointer">&times;</span>
            <svg class="w-4 h-4 text-slate-400 transition-transform duration-150"
                 :class="open ? 'rotate-180' : ''"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </div>
    </button>

    {{-- Dropdown Panel: selalu membuka ke bawah dengan kolom pencarian --}}
    <div x-show="open" x-cloak
         class="absolute left-0 right-0 top-full mt-1.5 z-40 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl overflow-hidden">
        <div class="p-2 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-950">
            <input type="text"
                   x-ref="locSearchInput"
                   x-model="search"
                   @click.stop
                   placeholder="Cari nama toko / counter..."
                   class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="max-h-60 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/60">
            <button type="button"
                    @click="selectOption(null)"
                    class="w-full text-left px-3.5 py-2.5 text-xs text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer">
                -- Pilih Lokasi Utama --
            </button>
            <template x-for="opt in filteredOptions" :key="opt.id">
                <button type="button"
                        @click="selectOption(opt)"
                        :class="selectedId === opt.id ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800'"
                        class="w-full text-left px-3.5 py-2.5 text-xs flex items-center justify-between gap-2 transition-colors cursor-pointer">
                    <span class="truncate" x-text="opt.label"></span>
                    <svg x-show="selectedId === opt.id" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                    </svg>
                </button>
            </template>
            <div x-show="filteredOptions.length === 0" class="px-3.5 py-4 text-center text-xs text-slate-400 dark:text-slate-500 italic">
                Toko tidak ditemukan.
            </div>
        </div>
    </div>
</div>
