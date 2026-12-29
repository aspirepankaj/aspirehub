<div
    x-data="{
        modalOpen: false,
        openCreate() {
            this.resetFields();
            this.modalOpen = true;
        },
        resetFields() {
            $wire.editingConfigId = null;
            $wire.title = '';
            $wire.shortName = '';
            $wire.location = '';
            $wire.region = '';
            $wire.address = '';
            $wire.keyword = '';
            $wire.centerLat = '';
            $wire.centerLng = '';
            $wire.targetCid = '';
            $wire.targetDomain = '';
            $wire.siteType = 'clinic';
            $wire.viewBy = 'location';
            $wire.category = '';
            $wire.rating = '';
            $wire.votes = '';
            $wire.rows = 5;
            $wire.cols = 5;
            $wire.spacingMi = 1.0;
            $wire.zoom = 14;
            $wire.lookupQuery = '';
            $wire.lookupCoords = '';
            $wire.lookupResults = [];
            $wire.lookupError = null;
        },
        openEdit(cfg) {
            $wire.editingConfigId = cfg.id;
            $wire.title = cfg.title || '';
            $wire.shortName = cfg.short_name || cfg.title || '';
            $wire.location = cfg.location || '';
            $wire.region = cfg.region || cfg.location || '';
            $wire.address = cfg.address || '';
            $wire.keyword = cfg.keyword || '';
            $wire.centerLat = String(cfg.center_lat ?? '');
            $wire.centerLng = String(cfg.center_lng ?? '');
            $wire.targetCid = cfg.target_cid || '';
            $wire.targetDomain = cfg.target_domain || '';
            $wire.siteType = cfg.site_type || 'clinic';
            $wire.viewBy = cfg.view_by || 'location';
            $wire.category = cfg.category || '';
            $wire.rating = cfg.rating !== null && cfg.rating !== undefined ? String(cfg.rating) : '';
            $wire.votes = cfg.votes !== null && cfg.votes !== undefined ? String(cfg.votes) : '';
            $wire.rows = cfg.rows || 5;
            $wire.cols = cfg.cols || 5;
            $wire.spacingMi = cfg.spacing_mi || 1.0;
            $wire.zoom = cfg.zoom || 14;
            $wire.lookupQuery = cfg.title || '';
            $wire.lookupCoords = (cfg.center_lat ?? '') + ',' + (cfg.center_lng ?? '');
            $wire.lookupResults = [];
            $wire.lookupError = null;
            this.modalOpen = true;
        },
        closeModal() {
            this.modalOpen = false;
        },
        selectLookup(res) {
            if (!$wire.title) $wire.title = res.title || '';
            if (!$wire.shortName) $wire.shortName = res.title || '';
            $wire.address = res.address || '';
            if (!$wire.location && res.address) {
                const parts = res.address.split(',').map(s => s.trim());
                $wire.location = parts.length >= 2 ? (parts[parts.length - 2] || res.address) : res.address;
                if (!$wire.region) $wire.region = $wire.location;
            }
            $wire.centerLat = String(res.lat ?? '');
            $wire.centerLng = String(res.lng ?? '');
            $wire.targetCid = String(res.cid ?? '');
            $wire.targetDomain = String(res.domain ?? '');
            $wire.category = String(res.category ?? '');
            $wire.rating = res.rating !== null && res.rating !== undefined ? String(res.rating) : '';
            $wire.votes = res.votes !== null && res.votes !== undefined ? String(res.votes) : '';
        }
    }"
    x-on:local-grid-modal-close.window="modalOpen = false"
    class="space-y-6 w-full min-w-0 max-w-full"
>
    {{-- Flash Messages --}}
    @if (session()->has('success'))
        <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 text-xs font-semibold flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="p-3.5 rounded-2xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/60 text-red-700 dark:text-red-300 text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    {{-- Top Bar: Predetermined Grid Views + Add Grid Button --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-teal-50 dark:bg-teal-950/30 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    </span>
                    Local Map Grid Views
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Predetermined location & keyword grids saved for month-to-month tracking.</p>
            </div>
            @if(!$readOnly)
            <button type="button" x-on:click="openCreate()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#135266] hover:bg-[#0e3f4f] text-white text-xs font-bold shadow-sm transition active:scale-95 shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                Add Grid View
            </button>
            @endif
        </div>

        @if($configs->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-200 dark:border-slate-700 p-8 text-center">
                <p class="text-sm font-bold text-slate-700 dark:text-slate-300">No predetermined grid views yet</p>
                @if(!$readOnly)
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-4">Add one or more keyword + location grids (e.g. different cities or search terms) to start tracking monthly rankings.</p>
                <button type="button" x-on:click="openCreate()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition">
                    + Create First Grid View
                </button>
                @else
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Your team hasn't configured any map grid views for this website yet.</p>
                @endif
            </div>
        @else
            {{-- Location Dropdown + Search Terms Clickable Cards --}}
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-3.5 border-b border-slate-100 dark:border-slate-800">
                    <div class="relative w-full sm:max-w-sm" x-data="{ locOpen: false }" @click.outside="locOpen = false">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                            Location
                        </label>
                        <button type="button"
                                @click="locOpen = !locOpen"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-left flex items-center justify-between gap-2 hover:border-[#135266]/50 focus:outline-none focus:ring-2 focus:ring-[#135266]/30 transition">
                            <span class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-[#135266] dark:text-teal-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span class="font-bold text-slate-800 dark:text-slate-100 truncate">Location: {{ $activeLocation }}</span>
                                <span class="text-[11px] text-slate-400 shrink-0">({{ $locationConfigs->count() }} {{ Str::plural('term', $locationConfigs->count()) }})</span>
                            </span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-150" :class="locOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="locOpen"
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             style="display: none;"
                             class="absolute left-0 right-0 mt-1.5 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 z-40 py-1.5 max-h-60 overflow-y-auto custom-scrollbar">
                            @foreach($locations as $locName => $locItems)
                                <button type="button"
                                        wire:click="selectLocation({{ Js::from($locName) }})"
                                        @click="locOpen = false"
                                        class="w-full px-3.5 py-2 text-left text-xs flex items-center justify-between gap-2 transition {{ $activeLocation === $locName ? 'bg-[#135266]/10 dark:bg-teal-900/30 text-[#135266] dark:text-teal-300 font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/50' }}">
                                    <span class="truncate">{{ $locName }}</span>
                                    <span class="text-[11px] text-slate-400 shrink-0">{{ $locItems->count() }} {{ Str::plural('term', $locItems->count()) }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700/60 text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap shrink-0 self-start sm:self-end">
                        Showing <span class="font-bold text-slate-700 dark:text-slate-200">{{ $locationConfigs->count() }}</span> {{ Str::plural('Search Term', $locationConfigs->count()) }} for <span class="font-bold text-slate-700 dark:text-slate-200">{{ $activeLocation }}</span>
                    </div>
                </div>

                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                        Search Terms
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($locationConfigs as $cfg)
                            @php
                                $isSel = $selectedConfig && $selectedConfig->id === $cfg->id;
                                $latest = $cfg->latestCompletedRun;
                            @endphp
                            <button type="button" wire:click="selectConfig({{ $cfg->id }})"
                                    class="text-left p-3.5 rounded-2xl border transition-all {{ $isSel ? 'border-[#135266] bg-[#135266]/5 dark:bg-teal-950/20 ring-1 ring-[#135266]/30' : 'border-slate-200/80 dark:border-slate-800 hover:border-teal-400/50 bg-slate-50/50 dark:bg-slate-800/30' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 truncate">
                                            Location: <span class="font-bold text-slate-700 dark:text-slate-200">{{ $cfg->location }}</span>
                                        </div>
                                        <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate">
                                            Search Term: {{ $cfg->keyword }}
                                        </div>
                                    </div>
                                    @if($latest)
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-extrabold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 shrink-0">
                                            {{ number_format((float) $latest->solv_pct, 1) }}% SoLV
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-200/70 dark:bg-slate-700 text-slate-600 dark:text-slate-300 shrink-0">
                                            No Scans
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-2 flex items-center gap-3 text-[10px] text-slate-400 dark:text-slate-500 font-semibold">
                                    <span>{{ $cfg->rows }}x{{ $cfg->cols }} ({{ $cfg->spacing_mi }} mi)</span>
                                    @if($latest)
                                        @php $latestTime = $latest->completed_at ?? $latest->started_at ?? $latest->created_at; @endphp
                                        <span>Last: {{ $latestTime?->timezone(config('app.timezone'))->format('M d, Y · h:i A') }}</span>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Selected Grid Controls & Report --}}
    @if($selectedConfig)
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                        <h4 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                            Location: {{ $selectedConfig->location }}
                        </h4>
                        <div class="text-sm sm:text-base font-bold text-[#135266] dark:text-teal-300">
                            <span class="text-slate-500 dark:text-slate-400 font-semibold">Search Term:</span> {{ $selectedConfig->keyword }}
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ $selectedConfig->address ?: $selectedConfig->location }} • CID: <span class="font-mono">{{ $selectedConfig->target_cid }}</span> • {{ $selectedConfig->rows }}x{{ $selectedConfig->cols }} ({{ $selectedConfig->spacing_mi }} mi spacing)
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($runs->isNotEmpty())
                        <div style="position: relative;">
                            <select wire:model.live="selectedRunId"
                                    style="background-image: none; padding-left: 0.875rem; padding-right: 2.25rem;"
                                    class="appearance-none py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-[#135266]/30 cursor-pointer">
                                @foreach($runs as $r)
                                    @php $runTime = $r->completed_at ?? $r->started_at ?? $r->created_at; @endphp
                                    <option value="{{ $r->id }}">
                                        {{ $runTime?->timezone(config('app.timezone'))->format('M d, Y · h:i A') }} — {{ ucfirst($r->status) }}
                                    </option>
                                @endforeach
                            </select>
                            <svg style="position: absolute; right: 0.625rem; top: 50%; transform: translateY(-50%);" class="w-4 h-4 text-slate-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>

                        @if($runs->where('status', 'completed')->count() > 1)
                            <div style="position: relative;">
                                <select wire:model.live="compareRunId"
                                        style="background-image: none; padding-left: 0.875rem; padding-right: 2.25rem;"
                                        class="appearance-none py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-[#135266]/30 cursor-pointer">
                                    <option value="">Compare with...</option>
                                    @foreach($runs->where('status', 'completed') as $r)
                                        @if(!$activeRun || $r->id !== $activeRun->id)
                                            @php $cmpTime = $r->completed_at ?? $r->started_at ?? $r->created_at; @endphp
                                            <option value="{{ $r->id }}">vs {{ $cmpTime?->timezone(config('app.timezone'))->format('M d, Y · h:i A') }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <svg style="position: absolute; right: 0.625rem; top: 50%; transform: translateY(-50%);" class="w-4 h-4 text-slate-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        @endif
                    @endif

                    @if(!$readOnly)
                    <button type="button" wire:click="runScan" wire:loading.attr="disabled" wire:target="runScan"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition active:scale-95">
                        <svg wire:loading.class="animate-spin" wire:target="runScan" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        Run Monthly Scan
                    </button>

                    <button type="button"
                            x-on:click="openEdit(@js($selectedConfig->only(['id', 'title', 'short_name', 'location', 'region', 'address', 'keyword', 'center_lat', 'center_lng', 'target_cid', 'target_domain', 'site_type', 'view_by', 'category', 'rating', 'votes', 'rows', 'cols', 'spacing_mi', 'zoom'])))"
                            class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-300 transition">
                        Edit
                    </button>

                    <button type="button" wire:click="deleteConfig({{ $selectedConfig->id }})"
                            wire:confirm="Delete this grid view and all its historical scan runs?"
                            class="px-3 py-2 rounded-xl border border-red-200/80 dark:border-red-900/40 hover:bg-red-50 dark:hover:bg-red-950/30 text-xs font-bold text-red-600 dark:text-red-400 transition">
                        Delete
                    </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Active Run Status / Report --}}
        @if(!$activeRun)
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-10 text-center">
                <p class="text-sm font-bold text-slate-700 dark:text-slate-300">No scans recorded for "{{ $selectedConfig->title }}" yet.</p>
                @if(!$readOnly)
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-4">Click <strong>Run Monthly Scan</strong> above to capture this month's {{ $selectedConfig->rows }}x{{ $selectedConfig->cols }} Google Maps grid.</p>
                @endif
            </div>
        @elseif($activeRun->status !== 'completed')
            @php
                $totalPins = max(1, (int) $activeRun->total_pins);
                $collectedPins = (int) $activeRun->collected_pins;
                $progressPct = $activeRun->status === 'failed' ? 0 : max(8, min(100, (int) round(($collectedPins / $totalPins) * 100)));
                $startedEpoch = ($activeRun->started_at ?? $activeRun->created_at)?->timestamp ?? time();
            @endphp
            <div @if(in_array($activeRun->status, ['pending', 'posting', 'collecting'])) wire:poll.3s="pollActiveRun" @endif
                 x-data="{
                     startedAt: {{ $startedEpoch }},
                     elapsed: Math.max(0, Math.floor(Date.now() / 1000) - {{ $startedEpoch }}),
                     timer: null,
                     init() {
                         this.timer = setInterval(() => {
                             this.elapsed = Math.max(0, Math.floor(Date.now() / 1000) - this.startedAt);
                         }, 1000);
                     },
                     destroy() {
                         if (this.timer) clearInterval(this.timer);
                     },
                     formatElapsed() {
                         const m = Math.floor(this.elapsed / 60);
                         const s = this.elapsed % 60;
                         return m > 0 ? `${m}m ${s}s` : `${s}s`;
                     }
                 }"
                 class="bg-white dark:bg-slate-900 border border-teal-200/80 dark:border-teal-800/50 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 {{ $activeRun->status === 'failed' ? 'bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-400' : 'bg-teal-50 text-teal-600 dark:bg-teal-950/40 dark:text-teal-400' }}">
                            @if($activeRun->status === 'failed')
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /></svg>
                            @else
                                <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                </svg>
                            @endif
                        </div>
                        <div>
                            <div class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2 flex-wrap">
                                @if($activeRun->status === 'failed')
                                    <span>Scan Failed</span>
                                @else
                                    <span>Scanning Live Google Maps Rankings...</span>
                                @endif
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-teal-500/10 text-teal-700 dark:text-teal-300">
                                    {{ $collectedPins }} / {{ $totalPins }} pins ({{ $progressPct }}%)
                                </span>
                                @if($activeRun->status !== 'failed')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-mono" x-text="'Elapsed: ' + formatElapsed()"></span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ $activeRun->error_message ?: 'DataForSEO is processing map grid pins. Results auto-update every 3 seconds.' }}
                            </p>
                        </div>
                    </div>

                    <button type="button"
                            wire:click="collectPending({{ $activeRun->id }})"
                            wire:loading.attr="disabled"
                            wire:target="collectPending({{ $activeRun->id }})"
                            style="background-color: #135266; color: #ffffff;"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold shadow-sm hover:opacity-90 disabled:opacity-60 transition shrink-0">
                        <svg wire:loading wire:target="collectPending({{ $activeRun->id }})" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="collectPending({{ $activeRun->id }})">Check Now</span>
                        <span wire:loading wire:target="collectPending({{ $activeRun->id }})">Checking...</span>
                    </button>
                </div>

                @if($activeRun->status !== 'failed')
                    {{-- Smooth Progress Bar --}}
                    <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-500 ease-out"
                             style="width: {{ $progressPct }}%; background: linear-gradient(90deg, #135266 0%, #10b981 100%);"></div>
                    </div>

                    {{-- Shimmer Skeleton Preview --}}
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 pt-1 animate-pulse">
                        @for($s = 0; $s < 5; $s++)
                            <div class="h-16 rounded-xl bg-slate-100 dark:bg-slate-800/70"></div>
                        @endfor
                    </div>
                @endif
            </div>
        @else
            {{-- KPI Cards --}}
            @php
                $solvDelta = $compareRun ? round((float) $activeRun->solv_pct - (float) $compareRun->solv_pct, 1) : null;
                $arpDelta = ($compareRun && $activeRun->arp !== null && $compareRun->arp !== null) ? round((float) $activeRun->arp - (float) $compareRun->arp, 2) : null;
                $atrpDelta = $compareRun ? round((float) $activeRun->atrp - (float) $compareRun->atrp, 2) : null;
                $top3Delta = $compareRun ? ($activeRun->top3_count - $compareRun->top3_count) : null;
                $top1Delta = $compareRun ? ($activeRun->top1_count - $compareRun->top1_count) : null;
            @endphp
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">SoLV % (Top 3)</div>
                    <div class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format((float) $activeRun->solv_pct, 1) }}%</div>
                    @if($solvDelta !== null)
                        <div class="text-[11px] font-bold mt-1 {{ $solvDelta >= 0 ? 'text-emerald-600' : 'text-red-500' }}">
                            {{ $solvDelta >= 0 ? '+' : '' }}{{ $solvDelta }}% vs prev
                        </div>
                    @endif
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">ARP (Avg Rank)</div>
                    <div class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $activeRun->arp !== null ? number_format((float) $activeRun->arp, 2) : '—' }}</div>
                    @if($arpDelta !== null)
                        <div class="text-[11px] font-bold mt-1 {{ $arpDelta <= 0 ? 'text-emerald-600' : 'text-red-500' }}">
                            {{ $arpDelta > 0 ? '+' : '' }}{{ $arpDelta }} vs prev
                        </div>
                    @endif
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">ATRP (All Pins)</div>
                    <div class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format((float) $activeRun->atrp, 2) }}</div>
                    @if($atrpDelta !== null)
                        <div class="text-[11px] font-bold mt-1 {{ $atrpDelta <= 0 ? 'text-emerald-600' : 'text-red-500' }}">
                            {{ $atrpDelta > 0 ? '+' : '' }}{{ $atrpDelta }} vs prev
                        </div>
                    @endif
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Top 3 Pins</div>
                    <div class="text-2xl font-extrabold text-teal-600 dark:text-teal-400 mt-1">{{ $activeRun->top3_count }} / {{ $activeRun->total_pins }}</div>
                    @if($top3Delta !== null)
                        <div class="text-[11px] font-bold mt-1 {{ $top3Delta >= 0 ? 'text-emerald-600' : 'text-red-500' }}">
                            {{ $top3Delta >= 0 ? '+' : '' }}{{ $top3Delta }} pins
                        </div>
                    @endif
                </div>
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">#1 Rankings</div>
                    <div class="text-2xl font-extrabold text-indigo-600 dark:text-indigo-400 mt-1">{{ $activeRun->top1_count }} / {{ $activeRun->total_pins }}</div>
                    @if($top1Delta !== null)
                        <div class="text-[11px] font-bold mt-1 {{ $top1Delta >= 0 ? 'text-emerald-600' : 'text-red-500' }}">
                            {{ $top1Delta >= 0 ? '+' : '' }}{{ $top1Delta }} pins
                        </div>
                    @endif
                </div>
            </div>

            {{-- Map Grid + Selected Pin Inspector --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                {{-- Visual Map Grid --}}
                <div x-data="{ showCompetitors: false }" class="lg:col-span-5 min-w-0 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5">
                    <div class="flex items-center justify-between gap-2 mb-3 flex-wrap">
                        <div class="flex items-center gap-2 min-w-0">
                            <h5 class="text-sm font-bold text-slate-900 dark:text-white">Map Rank Grid</h5>
                            @if($viewedCompetitor)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold truncate max-w-[180px]" style="background-color: #135266; color: #ffffff;" title="{{ $viewedCompetitor['name'] }}">
                                    Viewing: {{ $viewedCompetitor['name'] }}
                                </span>
                                <button type="button" wire:click="selectCompetitor('')" class="text-[11px] font-bold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 underline">
                                    Reset
                                </button>
                            @endif
                        </div>
                        <div class="flex items-center gap-1.5 text-[10px] font-bold">
                            <span class="px-2 py-0.5 rounded text-white" style="background-color: #10b981;">1–3</span>
                            <span class="px-2 py-0.5 rounded text-white" style="background-color: #f59e0b;">4–10</span>
                            <span class="px-2 py-0.5 rounded text-white" style="background-color: #f97316;">11–20</span>
                            <span class="px-2 py-0.5 rounded text-white" style="background-color: #e11d48;">20+</span>
                        </div>
                    </div>

                    <div class="relative w-full aspect-square rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800">
                        @if($activeRun->map_image_path)
                            <img src="{{ asset('storage/' . $activeRun->map_image_path) }}" alt="Map Grid" class="w-full h-full object-cover select-none">
                        @else
                            <div class="w-full h-full bg-gradient-to-br from-slate-100 to-slate-200 dark:from-slate-800 dark:to-slate-900 opacity-80"></div>
                        @endif

                        {{-- Optional Competitor Location Markers --}}
                        @foreach($projectedCompetitors ?? [] as $compPt)
                            @php
                                $cLeftPct = max(3, min(97, ($compPt['px'] / 640) * 100));
                                $cTopPct = max(3, min(97, ($compPt['py'] / 640) * 100));
                            @endphp
                            <div x-show="showCompetitors"
                                 x-transition.opacity.duration.150ms
                                 style="left: {{ $cLeftPct }}%; top: {{ $cTopPct }}%; display: none; background-color: #1e293b;"
                                 title="{{ $compPt['name'] }} (ATRP: {{ $compPt['atrp'] ?? '—' }}, SoLV: {{ $compPt['solv'] ?? 0 }}%)"
                                 class="absolute -translate-x-1/2 -translate-y-1/2 w-5 h-5 rounded-md border-2 border-white text-white text-[9px] font-extrabold flex items-center justify-center shadow-lg z-30 pointer-events-auto cursor-help">
                                {{ strtoupper(substr(trim($compPt['name']), 0, 1)) }}
                            </div>
                        @endforeach

                        @foreach($projectedPins as $pin)
                            @php
                                $rank = $pin['display_rank'] ?? $pin['rank'] ?? null;
                                $pinBg = match (true) {
                                    $rank !== null && $rank <= 3 => '#10b981',
                                    $rank !== null && $rank <= 10 => '#f59e0b',
                                    $rank !== null && $rank <= 20 => '#f97316',
                                    default => '#e11d48',
                                };
                                $isSelectedPin = $selectedPin && $selectedPin['id'] === $pin['id'];
                                $leftPct = max(4, min(96, ($pin['px'] / 640) * 100));
                                $topPct = max(4, min(96, ($pin['py'] / 640) * 100));
                                $activeStyle = $isSelectedPin
                                    ? 'box-shadow: 0 0 0 3px #ffffff, 0 0 0 6px #135266, 0 6px 14px rgba(0,0,0,0.35); transform: translate(-50%, -50%) scale(1.22); z-index: 25;'
                                    : 'transform: translate(-50%, -50%); z-index: 10;';
                            @endphp
                            <button type="button"
                                    wire:click="selectPin('{{ $pin['id'] }}')"
                                    style="left: {{ $leftPct }}%; top: {{ $topPct }}%; background-color: {{ $pinBg }}; color: #ffffff; {{ $activeStyle }}"
                                    title="Pin {{ $pin['id'] }} ({{ $pin['lat'] }}, {{ $pin['lng'] }}) — Rank {{ $rank ?? '20+' }}"
                                    class="absolute w-6 h-6 sm:w-7 sm:h-7 rounded-full font-extrabold text-[10px] flex items-center justify-center shadow-md transition-transform hover:scale-110 {{ $pin['is_center'] ? 'border-2 border-white' : '' }}">
                                {{ $rank ?? '20+' }}
                            </button>
                        @endforeach
                    </div>

                    {{-- Map Footer Legend + Competitor Locations Toggle --}}
                    <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600 dark:text-slate-400">
                        <div class="flex flex-wrap items-center gap-3.5">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full" style="background-color: #10b981;"></span> 1–3</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full" style="background-color: #f59e0b;"></span> 4–10</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full" style="background-color: #f97316;"></span> 11–20</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full" style="background-color: #e11d48;"></span> Not in top 20</span>
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none font-semibold text-slate-700 dark:text-slate-300">
                            <input type="checkbox" x-model="showCompetitors" class="rounded border-slate-300 text-[#135266] focus:ring-[#135266]">
                            <span>Show competitor locations</span>
                        </label>
                    </div>
                </div>

                {{-- Pin Inspector --}}
                <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h5 class="text-sm font-bold text-slate-900 dark:text-white">
                                Pin Results @if($selectedPin) ({{ strtoupper($selectedPin['id']) }}) @endif
                            </h5>
                            @if($selectedPin)
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    GPS: {{ $selectedPin['lat'] }}, {{ $selectedPin['lng'] }} • Target Rank:
                                    <strong class="text-slate-800 dark:text-slate-200">{{ $selectedPin['rank'] ?? '20+' }}</strong>
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="overflow-y-auto max-h-[420px] space-y-2 pr-1">
                        @forelse($selectedPin['top'] ?? [] as $row)
                            @php $isTarget = (string) ($row['c'] ?? '') === (string) $selectedConfig->target_cid; @endphp
                            <div class="p-2.5 rounded-xl border text-xs {{ $isTarget ? 'border-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/30' : 'border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/30' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-start gap-2 min-w-0">
                                        <span class="w-6 h-6 rounded-lg font-extrabold text-[11px] flex items-center justify-center shrink-0"
                                              style="{{ $isTarget ? 'background-color: #059669; color: #ffffff;' : 'background-color: #e2e8f0; color: #334155;' }}">
                                            {{ $row['r'] }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 dark:text-white truncate">{{ $row['n'] }}</div>
                                            <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ $row['cat'] ?? '' }} {{ !empty($row['a']) ? '• ' . $row['a'] : '' }}</div>
                                        </div>
                                    </div>
                                    @if(!empty($row['s']))
                                        <span class="text-[10px] font-bold text-amber-600 dark:text-amber-400 shrink-0">★ {{ $row['s'] }} ({{ $row['v'] ?? 0 }})</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-200 dark:border-slate-700 p-5 text-center space-y-1">
                                @if($selectedPin)
                                    <div class="text-xs font-bold text-slate-700 dark:text-slate-300">0 Google Maps listings returned at {{ strtoupper($selectedPin['id']) }}</div>
                                    <div class="text-[11px] text-slate-400">Google Maps returned no results for "{{ $selectedConfig->keyword }}" at this GPS spot (e.g. unpopulated/water area or no nearby matches).</div>
                                @else
                                    <div class="text-xs text-slate-400">Select a pin on the map to inspect local pack rankings.</div>
                                @endif
                            </div>
                        @endforelse
                    </div>

                    @if($selectedPin)
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-1.5">
                            @php
                                $mapsUrl = !empty($selectedPin['url'])
                                    ? $selectedPin['url']
                                    : 'https://www.google.com/maps/search/' . rawurlencode($selectedConfig->keyword) . '/@' . $selectedPin['lat'] . ',' . $selectedPin['lng'] . ',' . ($selectedConfig->zoom ?: 14) . 'z';
                            @endphp
                            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 text-xs font-bold text-[#135266] dark:text-teal-400 underline hover:opacity-80">
                                <span>Open this search in Google Maps</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                            </a>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 leading-relaxed">
                                Click any pin on the map to see what Google showed from that spot. Your own results in the link may differ a little, since Google personalizes Maps.
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Competitors Leaderboard --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                    <div>
                        <h5 class="text-sm font-bold text-slate-900 dark:text-white">Top Local Competitors</h5>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Sorted by ATRP (Average Total Rank Position across all grid pins).</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="downloadCsv('pins')" class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                            Export Pins CSV
                        </button>
                        <button type="button" wire:click="downloadCsv('competitors')" class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                            Export Competitors CSV
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 text-[10px] uppercase tracking-wider text-slate-400">
                                <th class="py-2.5 px-3">Business</th>
                                <th class="py-2.5 px-3 text-right">Avg Rank</th>
                                <th class="py-2.5 px-3 text-right">3-Pack Pins</th>
                                <th class="py-2.5 px-3 text-right">#1 Pins</th>
                                <th class="py-2.5 px-3 text-right">Rating</th>
                                <th class="py-2.5 px-3 text-right">Miles From {{ strtoupper($selectedConfig->title) }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            @foreach($activeCompetitors ?? [] as $comp)
                                @php
                                    $compCid = (string) ($comp['cid'] ?? '');
                                    $isViewing = ($viewedCompetitor && (string) ($viewedCompetitor['cid'] ?? '') === $compCid)
                                        || (!$viewedCompetitor && !empty($comp['target']));
                                    $totalPinsCount = max(1, (int) ($activeRun->total_pins ?: 25));
                                    $threePackPins = isset($comp['top3'])
                                        ? (int) $comp['top3']
                                        : (int) round(((float) ($comp['solv'] ?? 0) / 100) * $totalPinsCount);
                                    $threePackBarPct = max(0, min(100, round(($threePackPins / $totalPinsCount) * 100)));
                                    $miles = !empty($comp['target']) ? 0 : round((float) ($comp['dist'] ?? 0), 1);
                                @endphp
                                <tr wire:click="selectCompetitor('{{ $compCid }}')"
                                    title="Click to view {{ $comp['name'] }} on the map grid"
                                    class="cursor-pointer transition-colors {{ $isViewing ? 'bg-teal-50/90 dark:bg-teal-950/30 font-semibold' : (!empty($comp['target']) ? 'bg-emerald-50/50 dark:bg-emerald-950/15' : 'hover:bg-slate-50 dark:hover:bg-slate-800/40') }}">
                                    <td class="py-2.5 px-3">
                                        <div class="font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                            <span>{{ $comp['name'] }}</span>
                                            @if(!empty($comp['target']))
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold" style="background-color: #059669; color: #ffffff;">TARGET</span>
                                            @endif
                                            @if($viewedCompetitor && (string) ($viewedCompetitor['cid'] ?? '') === $compCid)
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold" style="background-color: #135266; color: #ffffff;">ON MAP</span>
                                            @endif
                                        </div>
                                        <div class="text-[10px] text-slate-400 truncate max-w-xs">{{ $comp['address'] ?? $comp['domain'] ?? '' }}</div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-bold text-slate-800 dark:text-slate-200">{{ number_format((float) ($comp['atrp'] ?? 0), 2) }}</td>
                                    <td class="py-2.5 px-3 text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ $threePackPins }}</span>
                                            <span class="w-12 h-2 rounded-sm bg-slate-100 dark:bg-slate-800 overflow-hidden inline-block">
                                                <span class="block h-full rounded-sm" style="width: {{ $threePackBarPct }}%; background-color: #16a34a;"></span>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-bold text-slate-800 dark:text-slate-200">{{ $comp['top1'] ?? 0 }}</td>
                                    <td class="py-2.5 px-3 text-right">{{ !empty($comp['rating']) ? $comp['rating'] . ' (' . ($comp['votes'] ?? 0) . ')' : '—' }}</td>
                                    <td class="py-2.5 px-3 text-right font-semibold text-slate-700 dark:text-slate-300">{{ $miles }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    {{-- Add / Edit Predetermined Grid Modal (Pure Alpine open/close = zero network roundtrip) --}}
    @if(!$readOnly)
    <div x-show="modalOpen"
         x-transition.opacity.duration.150ms
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 backdrop-blur-sm p-4">
        <style>
            .lgm-lookup-row { display: grid; grid-template-columns: 1fr; gap: 8px; }
            .lgm-details-grid { display: grid; grid-template-columns: 1fr; gap: 10px 12px; }
            .lgm-settings-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 12px; }
            @media (min-width: 640px) {
                .lgm-lookup-row { grid-template-columns: 1.5fr 1.3fr 78px auto; align-items: center; }
                .lgm-details-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
                .lgm-col-span-2 { grid-column: span 2 / span 2; }
                .lgm-settings-grid { grid-template-columns: 1.1fr 1.1fr repeat(4, minmax(0, 1fr)); }
            }
        </style>
        <div style="max-width: 840px; width: 100%;"
             class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-2xl overflow-hidden"
             x-on:click.outside="closeModal()">
            <div class="flex items-center justify-between px-6 py-3.5 bg-[#135266] text-white">
                <h3 class="text-sm font-bold" x-text="$wire.editingConfigId ? 'Edit Grid View' : 'Add Predetermined Grid View'"></h3>
                <button type="button" x-on:click="closeModal()" class="text-white/80 hover:text-white text-lg font-bold leading-none">&times;</button>
            </div>

            <form wire:submit.prevent="saveConfig" class="p-5 space-y-4 max-h-[85vh] overflow-y-auto">
                {{-- DataForSEO Business Lookup Helper --}}
                <div class="p-3.5 rounded-2xl bg-teal-50/70 dark:bg-teal-950/20 border border-teal-200/70 dark:border-teal-800/40 space-y-2.5">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <div class="text-xs font-bold text-teal-800 dark:text-teal-300">Quick Business Lookup (Auto-fill CID & Coordinates)</div>
                        <select wire:model.live="lookupMode" style="padding-right: 28px;" class="px-3 py-1 rounded-lg border border-teal-200 dark:border-teal-800 bg-white dark:bg-slate-900 text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                            <option value="listings">Business Listings (Radius km)</option>
                            <option value="maps">Google Maps Search</option>
                        </select>
                    </div>
                    <div class="lgm-lookup-row">
                        <input type="text" wire:model="lookupQuery" placeholder="Enter business name (e.g. Acme Clinic)"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        <input type="text" wire:model="lookupCoords" placeholder="Near lat,lng (e.g. 30.267,-97.743)"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        @if($lookupMode === 'listings')
                            <input type="number" wire:model="lookupRadiusKm" min="1" max="500" title="Radius (km)" placeholder="km"
                                   class="w-full px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center">
                        @else
                            <div class="text-[11px] text-slate-400 text-center">Zoom 12</div>
                        @endif
                        <button type="button" wire:click="lookupBusiness" wire:loading.attr="disabled" wire:target="lookupBusiness"
                                style="background-color: #135266; color: #ffffff;"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl hover:opacity-90 disabled:opacity-70 text-xs font-bold transition whitespace-nowrap">
                            <svg wire:loading wire:target="lookupBusiness" class="w-3.5 h-3.5 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="lookupBusiness">Find</span>
                            <span wire:loading wire:target="lookupBusiness">Searching...</span>
                        </button>
                    </div>
                    @if($lookupError)
                        <p class="text-xs text-red-600 font-semibold">{{ $lookupError }}</p>
                    @endif
                    @if(!empty($lookupResults))
                        <div class="max-h-36 overflow-y-auto space-y-1.5">
                            @foreach($lookupResults as $idx => $res)
                                <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold truncate">{{ $res['title'] }}</div>
                                        <div class="text-[10px] text-slate-500 truncate">{{ $res['address'] }} • CID: {{ $res['cid'] }}</div>
                                    </div>
                                    <button type="button" x-on:click="selectLookup(@js($res))"
                                            style="background-color: #059669; color: #ffffff;"
                                            class="px-2.5 py-1 rounded-lg hover:opacity-90 text-[11px] font-bold shrink-0">
                                        Select
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Business & Location Details --}}
                <div class="space-y-2.5">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Business & Location Details</div>
                    <div class="lgm-details-grid">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Client Name *</label>
                            <input type="text" wire:model="title" placeholder="e.g. Acme Medical Clinic" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                            @error('title') <span class="text-red-500 text-[11px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Short Name</label>
                            <input type="text" wire:model="shortName" placeholder="e.g. Acme Clinic" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Keyword *</label>
                            <input type="text" wire:model="keyword" placeholder="e.g. medical clinic near me" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                            @error('keyword') <span class="text-red-500 text-[11px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Location (City, ST) *</label>
                            <input type="text" wire:model="location" placeholder="e.g. Austin, TX" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                            @error('location') <span class="text-red-500 text-[11px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Region</label>
                            <input type="text" wire:model="region" placeholder="e.g. Central Texas" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Target Domain</label>
                            <input type="text" wire:model="targetDomain" placeholder="e.g. example.com" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        </div>
                        <div class="lgm-col-span-2">
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Street Address</label>
                            <input type="text" wire:model="address" placeholder="e.g. 123 Main St, Austin, TX 78701" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Target CID *</label>
                            <input type="text" wire:model="targetCid" placeholder="e.g. 1234567890123456789" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono">
                            @error('targetCid') <span class="text-red-500 text-[11px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Center Latitude *</label>
                            <input type="text" wire:model="centerLat" placeholder="e.g. 30.2671530" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono">
                            @error('centerLat') <span class="text-red-500 text-[11px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Center Longitude *</label>
                            <input type="text" wire:model="centerLng" placeholder="e.g. -97.7430608" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono">
                            @error('centerLng') <span class="text-red-500 text-[11px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Scan Date</label>
                            <input type="date" wire:model="scanDate" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        </div>
                    </div>
                </div>

                {{-- Grid & View Settings --}}
                <div class="space-y-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Grid & View Settings</div>
                    <div class="lgm-settings-grid">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Site Word</label>
                            <input type="text" wire:model="siteType" placeholder="clinic" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">View Mode</label>
                            <select wire:model="viewBy" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                                <option value="location">location</option>
                                <option value="keyword">keyword</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Rows</label>
                            <input type="number" wire:model="rows" min="3" max="9" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Cols</label>
                            <input type="number" wire:model="cols" min="3" max="9" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Spacing (mi)</label>
                            <input type="number" step="0.1" wire:model="spacingMi" min="0.2" max="25" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">Maps Zoom</label>
                            <input type="number" wire:model="zoom" min="8" max="18" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" x-on:click="closeModal()" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveConfig"
                            class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#135266] hover:bg-[#0e3f4f] disabled:opacity-70 text-white text-xs font-bold shadow-sm transition">
                        <svg wire:loading wire:target="saveConfig" class="w-3.5 h-3.5 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="saveConfig" x-text="$wire.editingConfigId ? 'Save Changes' : 'Save Grid View'"></span>
                        <span wire:loading wire:target="saveConfig">Saving...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
