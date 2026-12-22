<div>
    @section('page_title', 'Clients Management')
    <!-- Breadcrumbs -->
    @if ($selectedClientDetailId && $clientDetails)
        <x-admin.breadcrumbs :items="['Clients' => route('admin.clients'), $clientDetails->user->name ?? 'Detail' => null]" />
    @else
        <x-admin.breadcrumbs :items="['Clients' => null]" />
    @endif

    @if ($selectedClientDetailId && $clientDetails)
        @include('modules.crm.clients.partials.client-detail-body')

    @else
        {{-- ══════════════════════════════════════════════
             PAGE HEADER — Title + Add Client button
             ══════════════════════════════════════════════ --}}
        <div class="flex items-center justify-between gap-4 mb-5">
            <p class="text-xs text-slate-400 dark:text-slate-500 font-medium">
                Manage and track all your client accounts
            </p>

            <div class="flex items-center gap-2">
                <button type="button" wire:click="openBulkAssignStaffModal"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/50 dark:border-slate-800/50 hover:bg-slate-200/50 dark:hover:bg-slate-800/80 text-slate-700 dark:text-slate-300 text-sm font-semibold transition-all duration-150 active:scale-95 shrink-0 whitespace-nowrap">
                    <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    Assign Staff
                </button>

                <a href="{{ route('admin.settings', ['tab' => 'plans']) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/50 dark:border-slate-800/50 hover:bg-slate-200/50 dark:hover:bg-slate-800/80 text-slate-700 dark:text-slate-300 text-sm font-semibold transition-all duration-150 active:scale-95 shrink-0 whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Manage Plans
                </a>

                {{-- Add Client button --}}
                <button type="button" @click="$dispatch('open-modal', { name: 'add-client-modal' })"
        style="background: linear-gradient(90deg, #105166 0%, #529daa 100%);"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-white text-sm font-semibold shadow-lg transition-all duration-300">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
        </svg>
        Add Client
    </button>
            </div>
        </div>

        {{-- ══════════════════════════════════════════════
             STATISTICS SUMMARY GRID
             ══════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            {{-- Card 1: Total Clients --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800/60 rounded-2xl p-5 shadow-sm flex justify-between items-center">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Total Clients</p>
                    <h3 class="text-3xl font-medium text-[#135266] dark:text-white mt-1">{{ $totalClientsCount }}</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-semibold mt-1.5 flex items-center gap-1">
                        <span class="text-emerald-500 font-bold">{{ $activeClientsCount }} active</span>
                        <span>•</span>
                        <span class="text-slate-400 font-bold">{{ $inactiveClientsCount }} inactive</span>
                    </p>
                </div>
                <div class="p-3 bg-indigo-50 dark:bg-indigo-950/20 text-indigo-500 rounded-xl">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
            </div>

            {{-- Card 2: Active Clients --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800/60 rounded-2xl p-5 shadow-sm flex justify-between items-center">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Active Clients</p>
                    <h3 class="text-3xl font-medium text-[#135266] dark:text-white mt-1">{{ $activeClientsCount }}</h3>
                    <p class="text-[11px] text-emerald-500 dark:text-emerald-400 font-semibold mt-1.5">active accounts</p>
                </div>
                <div class="p-3 bg-emerald-50 dark:bg-emerald-950/20 text-emerald-500 rounded-xl">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>

            {{-- Card 3: Inactive Clients --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800/60 rounded-2xl p-5 shadow-sm flex justify-between items-center">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Inactive Clients</p>
                    <h3 class="text-3xl font-medium text-[#135266] dark:text-white mt-1">{{ $inactiveClientsCount }}</h3>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-semibold mt-1.5">inactive / paused</p>
                </div>
                <div class="p-3 bg-amber-50 dark:bg-amber-950/20 text-amber-500 rounded-xl">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                </div>
            </div>

            {{-- Card 4: Total Websites --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800/60 rounded-2xl p-5 shadow-sm flex justify-between items-center">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Total Websites</p>
                    <h3 class="text-3xl font-medium text-[#135266] dark:text-white mt-1">{{ $totalWebsitesCount }}</h3>
                    <p class="text-[11px] text-indigo-500 dark:text-indigo-400 font-semibold mt-1.5 flex items-center gap-1">
                        <span class="text-emerald-500 font-bold">{{ $activeWebsitesCount }} active</span>
                        <span>•</span>
                        <span class="text-slate-400 font-bold">{{ $inactiveWebsitesCount }} inactive</span>
                    </p>
                </div>
                <div class="p-3 bg-sky-50 dark:bg-sky-950/20 text-sky-500 rounded-xl">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- ══════════════════════════════════════════════
             FILTERS — Responsive grid
             ══════════════════════════════════════════════ --}}
        <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-4 mb-5 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">

                {{-- Search --}}
                <div class="relative flex items-center">
                    <svg wire:loading.remove wire:target="search" class="absolute left-3 w-4 h-4 text-slate-400 dark:text-slate-500 pointer-events-none shrink-0 z-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <div wire:loading wire:target="search" class="absolute left-3 pointer-events-none shrink-0 z-10 flex items-center">
                        <svg class="animate-spin w-4 h-4 text-indigo-600 dark:text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search"
                           type="text"
                           autocomplete="off"
                           placeholder="Search by name, email, or company..."
                           class="block w-full pl-9 pr-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/50 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-400 text-sm transition duration-150" />
                </div>

                {{-- Status Filter --}}
                <div class="relative flex items-center">
                    <svg class="absolute left-3 w-4 h-4 text-slate-400 dark:text-slate-500 pointer-events-none shrink-0 z-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z" />
                    </svg>
                    <select wire:model.live="statusFilter"
                            class="block w-full pl-9 pr-8 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/50 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-400 text-sm transition duration-150 appearance-none">
                        <option value="" class="dark:bg-slate-900">All Statuses</option>
                        <option value="active" class="dark:bg-slate-900">Active</option>
                        <option value="inactive" class="dark:bg-slate-900">Inactive</option>
                    </select>
                    <svg class="absolute right-3 w-4 h-4 text-slate-400 dark:text-slate-500 pointer-events-none shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>

                {{-- Plan Filter --}}
                <div class="relative flex items-center">
                    <svg class="absolute left-3 w-4 h-4 text-slate-400 dark:text-slate-500 pointer-events-none shrink-0 z-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <select wire:model.live="planFilter"
                            class="block w-full pl-9 pr-8 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/50 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-400 text-sm transition duration-150 appearance-none">
                        <option value="" class="dark:bg-slate-900">All Plans</option>
                        @foreach($plans as $planOpt)
                            @php
                                $pId = is_object($planOpt) ? $planOpt->id : (is_array($planOpt) ? ($planOpt['id'] ?? '') : $planOpt);
                                $pName = is_object($planOpt) ? $planOpt->name : (is_array($planOpt) ? ($planOpt['name'] ?? '') : $planOpt);
                            @endphp
                            <option value="{{ $pId }}" class="dark:bg-slate-900">{{ $pName }}</option>
                        @endforeach
                    </select>
                    <svg class="absolute right-3 w-4 h-4 text-slate-400 dark:text-slate-500 pointer-events-none shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>

                {{-- Per Page Filter --}}
                <div class="relative flex items-center">
                    <svg class="absolute left-3 w-4 h-4 text-slate-400 dark:text-slate-500 pointer-events-none shrink-0 z-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7" />
                    </svg>
                    <select wire:model.live="perPage"
                            class="block w-full pl-9 pr-8 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/50 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-400 text-sm transition duration-150 appearance-none">
                        <option value="20" class="dark:bg-slate-900">20 per page</option>
                        <option value="50" class="dark:bg-slate-900">50 per page</option>
                        <option value="100" class="dark:bg-slate-900">100 per page</option>
                    </select>
                    <svg class="absolute right-3 w-4 h-4 text-slate-400 dark:text-slate-500 pointer-events-none shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
            </div>

            {{-- Clear Filters row — only shown when a filter is active --}}
            @if($hasActiveFilters)
                <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800/60 flex items-center justify-between">
                    <span class="text-xs text-slate-400 dark:text-slate-500 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Filters active — showing filtered results
                    </span>
                    <button type="button" wire:click="clearFilters"
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 border border-red-200/60 dark:border-red-800/30 hover:bg-red-100 dark:hover:bg-red-500/20 text-xs font-bold transition-all duration-150 active:scale-95">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Clear Filters
                    </button>
                </div>
            @endif
        </div>

        <!-- Success Message Alert -->
        @if (session('success'))
            <x-admin.alert type="success" class="mb-6" :message="session('success')" />
        @endif

        <!-- Clients Table Card -->
        <x-admin.card class="w-full max-w-full overflow-hidden">

            {{-- Bulk Action Bar (visible only when items are selected) --}}
            @if(count($selectedClients) > 0)
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4 p-3 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200/60 dark:border-indigo-700/30">
                    <div class="flex items-center gap-2 pl-1">
                        <span class="text-xs font-bold text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                            Selected <span class="font-extrabold">{{ count($selectedClients) }}</span> client(s)
                        </span>
                        @if(!$selectAllAcrossPages && $clients->total() > count($selectedClients))
                            <span class="text-xs text-slate-400">|</span>
                            <button type="button" wire:click="selectAllClientsAcrossPages" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 underline transition">
                                Select all {{ $clients->total() }} clients
                            </button>
                        @elseif($selectAllAcrossPages)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 tracking-wider">
                                All {{ $clients->total() }} clients selected
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 pr-1">
                        {{-- Assign Staff Button --}}
                        <button type="button" wire:click="openBulkAssignStaffModal" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition active:scale-95 shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                            Assign Staff
                        </button>
                        <button type="button" wire:click="bulkActivate" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition active:scale-95">
                            Activate
                        </button>
                        <button type="button" wire:click="bulkDeactivate" class="px-3 py-1.5 bg-slate-600 hover:bg-slate-700 text-white text-xs font-bold rounded-lg transition active:scale-95">
                            Deactivate
                        </button>
                        <button type="button" wire:click="clearSelection" class="px-3 py-1.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-bold rounded-lg transition active:scale-95">
                            Cancel
                        </button>
                    </div>
                </div>
            @endif

            @if($clients->isEmpty())
                <div class="text-center py-12">
                    <svg class="w-12 h-12 text-slate-300 dark:text-slate-700 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-300 mb-1">No Clients Found</h3>
                    <p class="text-xs text-slate-400 dark:text-slate-500 max-w-xs mx-auto">Try refining your search keyword or create a new client profile above.</p>
                </div>
            @else
                {{-- Custom table with checkbox column --}}
                <div id="clientsListTableTop" class="overflow-x-auto custom-scrollbar w-full rounded-2xl border border-slate-200/50 dark:border-slate-800/50" x-data="{
                    init() {
                        Livewire.on('scroll-to-top', () => {
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        });
                    }
                }">
                    <table class="w-full text-left border-collapse bg-white/40 dark:bg-slate-900/10 backdrop-blur-md">
                        <thead>
                            <tr class="border-b border-slate-200/50 dark:border-slate-800/50 bg-slate-50/50 dark:bg-slate-950/20 text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                                {{-- Select All checkbox --}}
                                <th class="px-3 py-3.5 w-10 text-center">
                                    <input type="checkbox"
                                           wire:click="toggleSelectAllOnPage({{ json_encode($pageIds) }})"
                                           @checked(!empty($pageIds) && count(array_intersect(array_map('strval', $pageIds), array_map('strval', $selectedClients))) === count($pageIds))
                                           class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500/40 focus:ring-2 cursor-pointer transition" />
                                </th>
                                <th class="px-3 py-3.5">Client Details</th>
                                <th class="px-3 py-3.5">Company Name</th>
                                <th class="px-3 py-3.5">Plans</th>
                                <th class="px-3 py-3.5 text-center cursor-pointer select-none" wire:click="sortBy('websites_count')">
                                    <div class="inline-flex items-center gap-1 justify-center">
                                        <span>Websites</span>
                                        @if($sortField === 'websites_count')
                                            @if($sortDirection === 'asc')
                                                <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                            @else
                                                <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                            @endif
                                        @else
                                            <svg class="w-3 h-3 text-slate-300 hover:text-slate-400 dark:text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                        @endif
                                    </div>
                                </th>
                                <th class="px-3 py-3.5 hidden xl:table-cell">Phone Numbers</th>
                                <th class="px-3 py-3.5 text-center">Status</th>
                                <th class="px-3 py-3.5 text-center hidden lg:table-cell">Last Login</th>
                                <th class="px-3 py-3.5 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody wire:loading.class="hidden" wire:target="search, statusFilter, planFilter, perPage, sortBy, nextPage, previousPage, gotoPage" class="divide-y divide-slate-100 dark:divide-slate-900/50 text-sm">
                            @foreach($clients as $client)
                                <tr wire:key="client-{{ $client->id }}" class="hover:bg-slate-50/50 dark:hover:bg-slate-900/10 transition-colors {{ in_array($client->id, $selectedClients) ? 'bg-indigo-50/40 dark:bg-indigo-900/10' : '' }}">
                                    {{-- Row Checkbox --}}
                                    <td class="px-3 py-3.5 w-10 text-center">
                                        <input type="checkbox"
                                               wire:model.live="selectedClients"
                                               value="{{ $client->id }}"
                                               class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500/40 focus:ring-2 cursor-pointer transition" />
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <div class="shrink-0">
                                                @if($client->profile_image)
                                                    <img src="{{ asset('storage/' . $client->profile_image) }}" loading="lazy" decoding="async" alt="{{ $client->user->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-slate-800" onerror="this.outerHTML=`<div class='w-9 h-9 rounded-full bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/50 flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400'>{{ $client->getInitials() }}</div>`" />
                                                @else
                                                    <div class="w-9 h-9 rounded-full bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/50 flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400">
                                                        {{ $client->getInitials() }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <button type="button" wire:click="viewClientDetail({{ $client->id }})" class="font-medium font-momo text-[#135266] dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 truncate max-w-[160px] sm:max-w-[200px] lg:max-w-none lg:whitespace-normal block text-left transition-colors" title="{{ $client->user->name ?? 'Deleted User' }}">
                                                    {{ $client->user->name ?? 'Deleted User' }}
                                                </button>
                                                <div class="text-xs text-slate-400 dark:text-slate-500 truncate max-w-[160px] sm:max-w-[200px] lg:max-w-none lg:whitespace-normal" title="{{ $client->user->email ?? 'N/A' }}">{{ $client->user->email ?? 'N/A' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5 text-slate-700 dark:text-slate-350 font-semibold">
                                        <div class="truncate max-w-[150px] sm:max-w-none">
                                            {{ $client->company_name ?: '—' }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        @if($client->plans->isNotEmpty())
                                            <div class="flex flex-wrap gap-1">
                                                @foreach($client->plans as $pl)
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase bg-{{ $pl->color }}-500/10 text-{{ $pl->color }}-600 dark:text-{{ $pl->color }}-400 tracking-wider">
                                                        {{ $pl->name }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 text-center">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 dark:bg-indigo-950/30 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                                        </svg>
                                        {{ $client->websites_count }}
                                    </span>
                                </td>

                                <td class="px-3 py-3.5 hidden xl:table-cell text-slate-500 dark:text-slate-400 font-medium text-xs">
                                    @if($client->phones->isEmpty())
                                        {{ $client->phone ?: '—' }}
                                    @else
                                        <div class="space-y-1">
                                            @foreach($client->phones as $phoneRec)
                                                <div><span class="font-bold text-slate-400 dark:text-slate-600 uppercase tracking-widest text-[9px] mr-1">{{ $phoneRec->label }}:</span> {{ $phoneRec->phone }}</div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-center">
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-lg
                                          {{ $client->status === 'active'
                                              ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                                              : 'bg-slate-500/10 text-slate-500 dark:text-slate-400' }}">
                                        {{ ucfirst($client->status) }}
                                    </span>
                                </td>
                                <td class="px-3 py-3.5 text-center hidden lg:table-cell text-xs text-slate-500 dark:text-slate-400 font-semibold">
                                    {{ $client->last_login_at ? $client->last_login_at->diffForHumans() : 'Never' }}
                                </td>
                                <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                    @php
                                        $clientEditData = [
                                            'id' => $client->id,
                                            'user_id' => $client->user_id,
                                            'name' => $client->user->name ?? '',
                                            'email' => $client->user->email ?? '',
                                            'company_name' => $client->company_name ?? '',
                                            'profile_image' => $client->profile_image ?? '',
                                            'status' => $client->status ?? 'active',
                                            'notes' => $client->notes ?? '',
                                            'address' => $client->address ?? '',
                                            'landmark' => $client->landmark ?? '',
                                            'state' => $client->state ?? '',
                                            'country' => $client->country ?? '',
                                            'region' => $client->region ?? '',
                                            'zip_code' => $client->zip_code ?? '',
                                            'phones' => $client->phones->isNotEmpty() 
                                                ? $client->phones->map(fn($p) => ['phone' => $p->phone, 'label' => $p->label])->toArray() 
                                                : [['phone' => '', 'label' => 'Work']],
                                            'plan_ids' => $client->plans->pluck('id')->toArray(),
                                            'assigned_staff_id' => $client->assignedStaff->first()?->id,
                                            'assigned_staff_ids' => $client->assignedStaff->pluck('id')->toArray(),
                                        ];
                                    @endphp
                                    <div class="inline-flex items-center justify-center gap-1.5 shrink-0">
                                        @if($client->user_id)
                                            @php
                                                $clientInitials = $client->getInitials();
                                            @endphp
                                            <button type="button"
                                                    class="inline-flex items-center justify-center p-1.5 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800/50 transition-all duration-150 active:scale-90 shrink-0"
                                                    title="Login as {{ $client->user->name ?? 'this client' }}"
                                                    @click="$dispatch('open-switch-account-modal', {
                                                        name: '{{ addslashes($client->user->name ?? 'Client') }}',
                                                        email: '{{ addslashes($client->user->email ?? '') }}',
                                                        company: '{{ addslashes($client->company_name ?? '') }}',
                                                        initials: '{{ $clientInitials }}',
                                                        role: 'client',
                                                        hasClient: true,
                                                        hasStaff: {{ $client->user?->staff ? 'true' : 'false' }},
                                                        url: '{{ route('impersonate.start', $client->user_id) }}'
                                                    })">
                                                <img src="{{ asset('aspire-hub-staff-switch.svg') }}" class="w-6 h-6 shrink-0 opacity-80 hover:opacity-100 transition-opacity" alt="Switch Account" />
                                            </button>
                                        @endif

                                        <a href="{{ route('admin.clients.detail', ['id' => $client->id]) }}" wire:navigate.hover
                                           class="inline-flex items-center gap-1.5 p-2 rounded-xl text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 dark:bg-indigo-500/10 dark:hover:bg-indigo-500/20 dark:text-indigo-400 transition-all duration-150 active:scale-95 shrink-0"
                                           title="View Client Details">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </a>
                                        <button type="button" 
                                                @click="
                                                    const data = {{ Js::from($clientEditData) }};
                                                    $wire.editingClientId = data.id;
                                                    $wire.editingUserId = data.user_id;
                                                    $wire.name = data.name;
                                                    $wire.email = data.email;
                                                    $wire.password = '';
                                                    $wire.company_name = data.company_name;
                                                    $wire.existing_profile_image = data.profile_image;
                                                    $wire.profile_image = '';
                                                    $wire.status = data.status;
                                                    $wire.notes = data.notes;
                                                    $wire.address = data.address;
                                                    $wire.landmark = data.landmark;
                                                    $wire.state = data.state;
                                                    $wire.country = data.country;
                                                    $wire.region = data.region;
                                                    $wire.zip_code = data.zip_code;
                                                    $wire.phones = data.phones;
                                                    $wire.plan_ids = data.plan_ids;
                                                    $wire.assigned_staff_id = data.assigned_staff_id;
                                                    $wire.assigned_staff_ids = data.assigned_staff_ids || [];
                                                    $dispatch('open-modal', { name: 'edit-client-modal' });
                                                "
                                                class="inline-flex items-center gap-1.5 p-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition-all duration-150 active:scale-95 shrink-0"
                                                title="Edit Client Profile">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>
                                        @if($client->user && $client->user->email)
                                            <button type="button"
                                                    @click="$dispatch('open-client-access-modal', {
                                                        clientId: {{ $client->id }},
                                                        name: {{ Js::from($client->user->name ?? 'Client') }},
                                                        company: {{ Js::from($client->company_name ?? '') }},
                                                        email: {{ Js::from($client->user->email ?? '') }}
                                                    })"
                                                    class="inline-flex items-center gap-1.5 p-2 rounded-xl text-xs font-bold bg-teal-50 hover:bg-teal-100 text-teal-700 dark:bg-teal-500/10 dark:hover:bg-teal-500/20 dark:text-teal-300 transition-all duration-150 active:scale-95 shrink-0 cursor-pointer"
                                                    title="Send Login & 3-Day Password Reset Link">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tbody wire:loading.class.remove="hidden" wire:target="search, statusFilter, planFilter, perPage, sortBy, nextPage, previousPage, gotoPage" class="hidden divide-y divide-slate-100 dark:divide-slate-900/50 text-sm">
                        @for($i = 0; $i < $perPage; $i++)
                            <tr class="animate-pulse bg-white/20 dark:bg-slate-900/5">
                                <td class="px-3 py-4 w-10 text-center"><div class="w-4 h-4 rounded bg-slate-200 dark:bg-slate-700 mx-auto"></div></td>
                                <td class="px-3 py-4"><div class="flex items-center gap-3"><div class="w-9 h-9 rounded-full bg-slate-200 dark:bg-slate-700 shrink-0"></div><div class="space-y-2 flex-1"><div class="h-4 bg-slate-200 dark:bg-slate-700 rounded w-32"></div><div class="h-3 bg-slate-200 dark:bg-slate-700 rounded w-24"></div></div></div></td>
                                <td class="px-3 py-4"><div class="h-4 bg-slate-200 dark:bg-slate-700 rounded w-28"></div></td>
                                <td class="px-3 py-4"><div class="flex gap-1"><div class="h-5 bg-slate-200 dark:bg-slate-700 rounded w-16"></div><div class="h-5 bg-slate-200 dark:bg-slate-700 rounded w-16"></div></div></td>
                                <td class="px-3 py-4"><div class="h-6 bg-slate-200 dark:bg-slate-700 rounded-full w-12 mx-auto"></div></td>
                                <td class="px-3 py-4 hidden xl:table-cell"><div class="h-4 bg-slate-200 dark:bg-slate-700 rounded w-28"></div></td>
                                <td class="px-3 py-4"><div class="h-6 bg-slate-200 dark:bg-slate-700 rounded-lg w-16 mx-auto"></div></td>
                                <td class="px-3 py-4 hidden lg:table-cell"><div class="h-4 bg-slate-200 dark:bg-slate-700 rounded w-20 mx-auto"></div></td>
                                <td class="px-3 py-4"><div class="flex items-center justify-center gap-2"><div class="w-20 h-7 rounded-xl bg-slate-200 dark:bg-slate-700"></div><div class="w-8 h-7 rounded-xl bg-slate-200 dark:bg-slate-700"></div></div></td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $clients->links() }}
            </div>
        @endif
    </x-admin.card>
    @endif

    <!-- Add Client Modal -->
    <x-admin.modal name="add-client-modal" title="Add New Client" maxWidth="max-w-3xl">
        <form wire:submit.prevent="saveClient" class="space-y-6 mt-2">
            
            <!-- Section 1: Profile & Basic Details -->
            <div class="space-y-4">
                <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <h4 class="text-xs font-medium uppercase tracking-wider text-slate-700 dark:text-slate-300">Basic Profile</h4>
                </div>

                <!-- Profile Image -->
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Profile Image') }}</label>
                    <div class="flex items-center gap-3">
                        @if ($profile_image)
                            <img src="{{ Str::startsWith($profile_image, 'http') ? $profile_image : asset('storage/' . $profile_image) }}" class="w-12 h-12 rounded-full object-cover border-2 border-indigo-500/30 shadow-sm" onerror="this.outerHTML=`<div class='w-12 h-12 rounded-full bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold'>{{ strtoupper(substr($name ?? 'C', 0, 2)) }}</div>`" />
                        @else
                            <div class="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700/60 flex items-center justify-center text-slate-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                        @endif
                        
                        <button type="button" @click="Livewire.dispatch('open-media-picker', { field: 'profile_image' })" class="px-4 py-2 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:text-indigo-300 font-bold text-xs rounded-xl transition-colors border border-indigo-200/80 dark:border-indigo-800/60">
                            Choose from Media Library
                        </button>

                        @if ($profile_image)
                            <button type="button" wire:click="removeProfileImage" class="px-3 py-2 text-xs font-bold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/30 border border-red-200/60 dark:border-red-900/40 rounded-xl hover:bg-red-100 transition">
                                Remove
                            </button>
                        @endif
                    </div>
                    <x-input-error :messages="$errors->get('profile_image')" class="mt-1" />
                </div>

                <!-- 2-Column Grid: Name & Email -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="name" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Full Name') }}</label>
                        <input wire:model="name" id="name" type="text" required autocomplete="new-name" placeholder="e.g. John Doe"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>

                    <div>
                        <label for="client_email" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Email Address') }}</label>
                        <input wire:model="email" id="client_email" type="email" required autocomplete="new-email" placeholder="john.doe@example.com"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>
                </div>

                <!-- 2-Column Grid: Password & Company Name -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="client_password" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Password') }}</label>
                        <input wire:model="password" id="client_password" type="password" required autocomplete="new-password" placeholder="Min 8 characters"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>

                    <div>
                        <label for="company_name" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Company Name') }}</label>
                        <input wire:model="company_name" id="company_name" type="text" placeholder="e.g. Acme Corp"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('company_name')" class="mt-1" />
                    </div>
                </div>
            </div>

            <!-- Section 2: Contact Numbers -->
            <div x-data="{
                    phones: $wire.entangle('phones'),
                    addPhone() {
                        if (!this.phones) this.phones = [];
                        if (this.phones.length < 5) {
                            this.phones.push({ label: 'Work', phone: '' });
                        }
                    },
                    removePhone(index) {
                        if (this.phones.length > 1) {
                            this.phones.splice(index, 1);
                        }
                    }
                 }" class="space-y-3 pt-2">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                        <h4 class="text-xs font-medium uppercase tracking-wider text-slate-700 dark:text-slate-300">Phone Numbers</h4>
                    </div>
                    <template x-if="phones && phones.length < 5">
                        <button type="button" @click="addPhone()" class="text-xs font-bold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 transition flex items-center gap-1.5 active:scale-95">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                            Add Phone
                        </button>
                    </template>
                    <template x-if="phones && phones.length >= 5">
                        <span class="text-[10px] font-semibold text-amber-500 flex items-center gap-1">
                            Max 5 reached
                        </span>
                    </template>
                </div>
                
                <div class="space-y-3">
                    <template x-for="(phoneItem, index) in phones" :key="index">
                        <div class="flex items-start gap-3">
                            <div class="w-1/3">
                                <select x-model="phoneItem.label" class="block w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 transition duration-150">
                                    <option value="Work">Work</option>
                                    <option value="Mobile">Mobile</option>
                                    <option value="Home">Home</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="flex-1">
                                <input x-model="phoneItem.phone" type="tel" placeholder="e.g. +1 555-0199" max="20" maxlength="20"
                                       oninput="this.value = this.value.replace(/[^0-9+\-\s()]/g, '')"
                                       class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                            </div>
                            <template x-if="phones.length > 1">
                                <button type="button" @click="removePhone(index)" class="p-2.5 text-slate-400 hover:text-red-500 dark:hover:text-red-400 transition-colors duration-150 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 self-center">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Section 3: Account Assignment & Status -->
            <div class="space-y-4 pt-2">
                <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <h4 class="text-xs font-medium uppercase tracking-wider text-slate-700 dark:text-slate-300">Assignment & Plans</h4>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Assign Staff -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Assign Staff</label>
                            <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-semibold">Multiple allowed</span>
                        </div>
                        <div class="grid grid-cols-1 gap-2 p-2 rounded-xl bg-slate-50/50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-800 max-h-36 overflow-y-auto custom-scrollbar">
                            @foreach($staffMembers as $staffOpt)
                                <label class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60 hover:border-indigo-300 dark:hover:border-indigo-600 transition duration-150 cursor-pointer select-none">
                                    <input type="checkbox" wire:model="assigned_staff_ids" value="{{ $staffOpt['id'] }}"
                                           class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500/40">
                                    <div class="flex flex-col truncate">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate">{{ $staffOpt['name'] }}</span>
                                        <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 truncate">{{ $staffOpt['role'] ?: 'Staff Member' }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('assigned_staff_ids')" class="mt-1" />
                    </div>

                    <!-- Plans Selection -->
                    <div>
                        <label class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Subscribed Plans</label>
                        <div class="grid grid-cols-1 gap-2 p-2 rounded-xl bg-slate-50/50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-800 max-h-36 overflow-y-auto custom-scrollbar">
                            @foreach($plans as $planOpt)
                                @php
                                    $pId = is_object($planOpt) ? $planOpt->id : (is_array($planOpt) ? ($planOpt['id'] ?? '') : $planOpt);
                                    $pName = is_object($planOpt) ? $planOpt->name : (is_array($planOpt) ? ($planOpt['name'] ?? '') : $planOpt);
                                @endphp
                                <label class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60 hover:border-indigo-300 dark:hover:border-indigo-600 transition duration-150 cursor-pointer">
                                    <input type="checkbox" wire:model="plan_ids" value="{{ $pId }}"
                                           class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500/40">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate">{{ $pName }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('plan_ids')" class="mt-1" />
                    </div>
                </div>

                <!-- Status Select -->
                <div>
                    <label for="client_status" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Account Status') }}</label>
                    <select wire:model="status" id="client_status" 
                            class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 transition duration-150">
                        <option value="active" class="dark:bg-slate-900">Active</option>
                        <option value="inactive" class="dark:bg-slate-900">Inactive</option>
                    </select>
                    <x-input-error :messages="$errors->get('status')" class="mt-1" />
                </div>
            </div>

            <!-- Section 4: Address Details -->
            <div class="space-y-4 pt-2">
                <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <h4 class="text-xs font-medium uppercase tracking-wider text-slate-700 dark:text-slate-300">Address Details</h4>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="md:col-span-2">
                        <label for="address" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Street Address</label>
                        <textarea wire:model="address" id="address" rows="2" placeholder="Street Address"
                                  class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150"></textarea>
                        <x-input-error :messages="$errors->get('address')" class="mt-1" />
                    </div>
                    <div>
                        <label for="landmark" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Landmark</label>
                        <input wire:model="landmark" id="landmark" type="text" placeholder="Near Hospital, Mall etc."
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('landmark')" class="mt-1" />
                    </div>
                    <div>
                        <label for="state" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">State / Province</label>
                        <input wire:model="state" id="state" type="text" placeholder="State/Province"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('state')" class="mt-1" />
                    </div>
                    <div>
                        <label for="country" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Country</label>
                        <input wire:model="country" id="country" type="text" placeholder="Country"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('country')" class="mt-1" />
                    </div>
                    <div>
                        <label for="region" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Region</label>
                        <input wire:model="region" id="region" type="text" placeholder="Region"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('region')" class="mt-1" />
                    </div>
                    <div>
                        <label for="zip_code" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Zip / Postal Code</label>
                        <input wire:model="zip_code" id="zip_code" type="text" placeholder="Postal Code"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('zip_code')" class="mt-1" />
                    </div>
                </div>
            </div>

            <!-- Section 5: Notes -->
            <div class="space-y-2 pt-2">
                <label for="notes" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Notes') }}</label>
                <textarea wire:model="notes" id="notes" rows="3" placeholder="Enter any additional details about the client..."
                          class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150"></textarea>
                <x-input-error :messages="$errors->get('notes')" class="mt-1" />
            </div>

            <!-- Actions Footer -->
            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="$dispatch('close-modal', { name: 'add-client-modal' })" 
                        class="px-4 py-2.5 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs rounded-xl border border-slate-200 dark:border-slate-700 active:scale-95 transition-all duration-150">
                    Cancel
                </button>
                <x-admin.button type="submit" size="sm" variant="primary" wire:loading.attr="disabled" class="space-x-1.5">
                    <svg wire:loading wire:target="saveClient" class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Save Client</span>
                </x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <!-- Edit Client Modal -->
    <x-admin.modal name="edit-client-modal" title="Edit Client" maxWidth="max-w-3xl">
        <form wire:submit.prevent="updateClient" class="space-y-6 mt-2">
            
            <!-- Section 1: Profile & Basic Details -->
            <div class="space-y-4">
                <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <h4 class="text-xs font-medium uppercase tracking-wider text-slate-700 dark:text-slate-300">Basic Profile</h4>
                </div>

                <!-- Profile Image -->
                <div x-data="{
                    get imgUrl() {
                        const path = $wire.profile_image || $wire.existing_profile_image;
                        if (!path) return '';
                        if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/')) {
                            return path;
                        }
                        return '/storage/' + path;
                    }
                }">
                    <label class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Profile Image') }}</label>
                    <div class="flex items-center gap-3">
                        <template x-if="imgUrl">
                            <img :src="imgUrl" class="w-12 h-12 rounded-full object-cover border-2 border-indigo-500/30 shadow-sm" />
                        </template>
                        <template x-if="!imgUrl">
                            <div class="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700/60 flex items-center justify-center text-slate-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                        </template>
                        
                        <button type="button" @click="Livewire.dispatch('open-media-picker', { field: 'profile_image' })" class="px-4 py-2 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:text-indigo-300 font-bold text-xs rounded-xl transition-colors border border-indigo-200/80 dark:border-indigo-800/60">
                            Choose from Media Library
                        </button>

                        <template x-if="imgUrl">
                            <button type="button" @click="$wire.profile_image = ''; $wire.existing_profile_image = '';" class="px-3 py-2 text-xs font-bold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-950/30 border border-red-200/60 dark:border-red-900/40 rounded-xl hover:bg-red-100 transition">
                                Remove
                            </button>
                        </template>
                    </div>
                    <x-input-error :messages="$errors->get('profile_image')" class="mt-1" />
                </div>

                <!-- 2-Column Grid: Name & Email -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="edit_name" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Full Name') }}</label>
                        <input wire:model="name" id="edit_name" type="text" required placeholder="e.g. John Doe"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>

                    <div>
                        <label for="edit_client_email" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Email Address') }}</label>
                        <input wire:model="email" id="edit_client_email" type="email" required autocomplete="email" placeholder="john.doe@example.com"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>
                </div>

                <!-- 2-Column Grid: Password & Company Name -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="edit_client_password" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Password (Leave blank to keep current)') }}</label>
                        <input wire:model="password" id="edit_client_password" type="password" placeholder="Min 8 characters" autocomplete="new-password"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>

                    <div>
                        <label for="edit_company_name" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Company Name') }}</label>
                        <input wire:model="company_name" id="edit_company_name" type="text" placeholder="e.g. Acme Corp"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('company_name')" class="mt-1" />
                    </div>
                </div>
            </div>

            <!-- Section 2: Contact Numbers -->
            <div x-data="{
                    phones: $wire.entangle('phones'),
                    addPhone() {
                        if (!this.phones) this.phones = [];
                        if (this.phones.length < 5) {
                            this.phones.push({ label: 'Work', phone: '' });
                        }
                    },
                    removePhone(index) {
                        if (this.phones.length > 1) {
                            this.phones.splice(index, 1);
                        }
                    }
                 }" class="space-y-3 pt-2">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                        <h4 class="text-xs font-medium uppercase tracking-wider text-slate-700 dark:text-slate-300">Phone Numbers</h4>
                    </div>
                    <template x-if="phones && phones.length < 5">
                        <button type="button" @click="addPhone()" class="text-xs font-bold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 transition flex items-center gap-1.5 active:scale-95">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                            Add Phone
                        </button>
                    </template>
                    <template x-if="phones && phones.length >= 5">
                        <span class="text-[10px] font-semibold text-amber-500 flex items-center gap-1">
                            Max 5 reached
                        </span>
                    </template>
                </div>
                
                <div class="space-y-3">
                    <template x-for="(phoneItem, index) in phones" :key="index">
                        <div class="flex items-start gap-3">
                            <div class="w-1/3">
                                <select x-model="phoneItem.label" class="block w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 transition duration-150">
                                    <option value="Work">Work</option>
                                    <option value="Mobile">Mobile</option>
                                    <option value="Home">Home</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="flex-1">
                                <input x-model="phoneItem.phone" type="tel" placeholder="e.g. +1 555-0199" max="20" maxlength="20"
                                       oninput="this.value = this.value.replace(/[^0-9+\-\s()]/g, '')"
                                       class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                            </div>
                            <template x-if="phones.length > 1">
                                <button type="button" @click="removePhone(index)" class="p-2.5 text-slate-400 hover:text-red-500 dark:hover:text-red-400 transition-colors duration-150 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 self-center">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Section 3: Account Assignment & Status -->
            <div class="space-y-4 pt-2">
                <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <h4 class="text-xs font-medium uppercase tracking-wider text-slate-700 dark:text-slate-300">Assignment & Plans</h4>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Assign Staff -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Assign Staff</label>
                            <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-semibold">Multiple allowed</span>
                        </div>
                        <div class="grid grid-cols-1 gap-2 p-2 rounded-xl bg-slate-50/50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-800 max-h-36 overflow-y-auto custom-scrollbar">
                            @foreach($staffMembers as $staffOpt)
                                <label class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60 hover:border-indigo-300 dark:hover:border-indigo-600 transition duration-150 cursor-pointer select-none">
                                    <input type="checkbox" wire:model="assigned_staff_ids" value="{{ $staffOpt['id'] }}"
                                           class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500/40">
                                    <div class="flex flex-col truncate">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate">{{ $staffOpt['name'] }}</span>
                                        <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 truncate">{{ $staffOpt['role'] ?: 'Staff Member' }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('assigned_staff_ids')" class="mt-1" />
                    </div>

                    <!-- Plans Selection -->
                    <div>
                        <label class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Subscribed Plans</label>
                        <div class="grid grid-cols-1 gap-2 p-2 rounded-xl bg-slate-50/50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-800 max-h-36 overflow-y-auto custom-scrollbar">
                            @foreach($plans as $planOpt)
                                @php
                                    $pId = is_object($planOpt) ? $planOpt->id : (is_array($planOpt) ? ($planOpt['id'] ?? '') : $planOpt);
                                    $pName = is_object($planOpt) ? $planOpt->name : (is_array($planOpt) ? ($planOpt['name'] ?? '') : $planOpt);
                                @endphp
                                <label class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60 hover:border-indigo-300 dark:hover:border-indigo-600 transition duration-150 cursor-pointer">
                                    <input type="checkbox" wire:model="plan_ids" value="{{ $pId }}"
                                           class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500/40">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate">{{ $pName }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('plan_ids')" class="mt-1" />
                    </div>
                </div>

                <!-- Status Select -->
                <div>
                    <label for="edit_client_status" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Account Status') }}</label>
                    <select wire:model="status" id="edit_client_status" 
                            class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 transition duration-150">
                        <option value="active" class="dark:bg-slate-900">Active</option>
                        <option value="inactive" class="dark:bg-slate-900">Inactive</option>
                    </select>
                    <x-input-error :messages="$errors->get('status')" class="mt-1" />
                </div>
            </div>

            <!-- Section 4: Address Details -->
            <div class="space-y-4 pt-2">
                <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <h4 class="text-xs font-medium uppercase tracking-wider text-slate-700 dark:text-slate-300">Address Details</h4>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="md:col-span-2">
                        <label for="edit_address" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Street Address</label>
                        <textarea wire:model="address" id="edit_address" rows="2" placeholder="Street Address"
                                  class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150"></textarea>
                        <x-input-error :messages="$errors->get('address')" class="mt-1" />
                    </div>
                    <div>
                        <label for="edit_landmark" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Landmark</label>
                        <input wire:model="landmark" id="edit_landmark" type="text" placeholder="Near Hospital, Mall etc."
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('landmark')" class="mt-1" />
                    </div>
                    <div>
                        <label for="edit_state" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">State / Province</label>
                        <input wire:model="state" id="edit_state" type="text" placeholder="State/Province"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('state')" class="mt-1" />
                    </div>
                    <div>
                        <label for="edit_country" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Country</label>
                        <input wire:model="country" id="edit_country" type="text" placeholder="Country"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('country')" class="mt-1" />
                    </div>
                    <div>
                        <label for="edit_region" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Region</label>
                        <input wire:model="region" id="edit_region" type="text" placeholder="Region"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('region')" class="mt-1" />
                    </div>
                    <div>
                        <label for="edit_zip_code" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Zip / Postal Code</label>
                        <input wire:model="zip_code" id="edit_zip_code" type="text" placeholder="Postal Code"
                               class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150" />
                        <x-input-error :messages="$errors->get('zip_code')" class="mt-1" />
                    </div>
                </div>
            </div>

            <!-- Section 5: Notes -->
            <div class="space-y-2 pt-2">
                <label for="edit_notes" class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Notes') }}</label>
                <textarea wire:model="notes" id="edit_notes" rows="3" placeholder="Enter any additional details about the client..."
                          class="block w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm font-semibold transition duration-150"></textarea>
                <x-input-error :messages="$errors->get('notes')" class="mt-1" />
            </div>

            <!-- Actions Footer -->
            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="$dispatch('close-modal', { name: 'edit-client-modal' })" 
                        class="px-4 py-2.5 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs rounded-xl border border-slate-200 dark:border-slate-700 active:scale-95 transition-all duration-150">
                    Cancel
                </button>
                <x-admin.button type="submit" size="sm" variant="primary" wire:loading.attr="disabled" class="space-x-1.5">
                    <svg wire:loading wire:target="updateClient" class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Update Client</span>
                </x-admin.button>
            </div>
        </form>
    </x-admin.modal>

    <!-- ClickUp Folder Mapping Modal (Detail View Only) -->
    @if($clientDetails)
    @php
        $formattedFolders = $allClickUpFolders->map(function($f) {
            return is_array($f) ? $f : [
                'id' => (string) $f->id,
                'name' => $f->name,
                'clickup_space_id' => (string) $f->clickup_space_id,
                'client_id' => $f->client_id ? (string) $f->client_id : null,
                'client_name' => $f->client ? ($f->client->company_name ?: ($f->client->user->name ?? 'Client #'.$f->client_id)) : null,
            ];
        })->values()->toArray();

        $formattedSpaces = $clickUpSpaces->map(function($s) {
            return is_array($s) ? $s : [
                'id' => (string) $s->id,
                'name' => $s->name,
                'color' => $s->color ?: '#135266',
                'folders_count' => $s->folders_count ?? count($s->folders),
            ];
        })->values()->toArray();
    @endphp

    <x-admin.modal name="clickup-client-mapping-modal" title="Map ClickUp Folders to Client" maxWidth="max-w-3xl">
        <div x-data="{
                mappingClient: null,
                clickUpSpaceId: '',
                clickUpFolderSearch: '',
                selectedClickUpFolderIds: [],
                allFolders: {{ Js::from($formattedFolders) }},
                clickUpSpaces: {{ Js::from($formattedSpaces) }},

                get filteredFolders() {
                    if (!this.clickUpSpaceId) return [];
                    const search = this.clickUpFolderSearch.trim().toLowerCase();
                    return this.allFolders.filter(f => {
                        const spaceMatch = String(f.clickup_space_id) === String(this.clickUpSpaceId);
                        const searchMatch = !search || f.name.toLowerCase().includes(search);
                        return spaceMatch && searchMatch;
                    });
                },

                toggleFolder(folderId) {
                    const idStr = String(folderId);
                    const idx = this.selectedClickUpFolderIds.indexOf(idStr);
                    if (idx > -1) {
                        this.selectedClickUpFolderIds.splice(idx, 1);
                    } else {
                        this.selectedClickUpFolderIds.push(idStr);
                    }
                },

                saveMapping() {
                    if (!this.mappingClient) return;
                    $wire.saveClickUpMapping(this.mappingClient.id, this.selectedClickUpFolderIds);
                }
             }"
             @open-clickup-modal.window="
                mappingClient = $event.detail.client;
                selectedClickUpFolderIds = ($event.detail.folderIds || []).map(String);
                clickUpFolderSearch = '';

                let autoSpaceId = '';
                if (selectedClickUpFolderIds.length > 0) {
                    const assignedFolder = allFolders.find(f => selectedClickUpFolderIds.includes(String(f.id)));
                    if (assignedFolder && assignedFolder.clickup_space_id) {
                        autoSpaceId = String(assignedFolder.clickup_space_id);
                    }
                }
                if (!autoSpaceId && clickUpSpaces.length > 0) {
                    autoSpaceId = String(clickUpSpaces[0].id);
                }
                clickUpSpaceId = autoSpaceId;
             ">
            
            <template x-if="mappingClient">
                <div class="space-y-5">
                    <!-- Client Header Banner -->
                    <div class="bg-slate-50 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/50 rounded-2xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[#135266]/10 text-[#135266] dark:bg-[#135266]/30 dark:text-teal-300 flex items-center justify-center font-bold text-sm"
                                 x-text="mappingClient.initials || 'CL'">
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 dark:text-white text-base" x-text="mappingClient.company_name || mappingClient.name || 'Client'">
                                </h4>
                                <p class="text-xs text-slate-400 dark:text-slate-400">
                                    <span x-text="mappingClient.name"></span> (<span x-text="mappingClient.email"></span>)
                                </p>
                            </div>
                        </div>

                        <button type="button" wire:click="syncClickUpApi" wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 px-3.5 py-2 bg-slate-200/70 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-xs font-bold rounded-xl transition">
                            <svg wire:loading.class="animate-spin" wire:target="syncClickUpApi" class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span wire:loading.remove wire:target="syncClickUpApi">Sync ClickUp API</span>
                            <span wire:loading wire:target="syncClickUpApi">Syncing...</span>
                        </button>
                    </div>

                    <!-- ClickUp Spaces Selection Grid -->
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <label class="block text-[11px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                                Select ClickUp Space
                            </label>
                            <span class="text-[10px] font-extrabold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800/80 px-2.5 py-0.5 rounded-full border border-slate-200/60 dark:border-slate-700/60"
                                  x-text="(clickUpSpaces.length || 0) + ' Spaces'">
                            </span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 max-h-52 overflow-y-auto pr-1 custom-scrollbar">
                            <template x-for="space in clickUpSpaces" :key="space.id">
                                <button type="button" 
                                        @click="clickUpSpaceId = space.id"
                                        :class="clickUpSpaceId === space.id ? 'bg-gradient-to-br from-indigo-50/90 to-slate-50 dark:from-slate-800 dark:to-slate-850 border-indigo-500 dark:border-indigo-400 shadow-md ring-2 ring-indigo-500/20' : 'bg-white dark:bg-slate-800/70 border-slate-200/80 dark:border-slate-700/70 hover:border-indigo-300 dark:hover:border-indigo-600 hover:shadow-sm'"
                                        class="group relative text-left p-3 rounded-2xl border transition-all duration-200 flex flex-col justify-between gap-2.5 overflow-hidden">
                                    
                                    <div class="flex items-start justify-between gap-1.5">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="w-3 h-3 rounded-full shrink-0 shadow-sm border border-black/10" :style="'background-color: ' + space.color"></span>
                                            <h5 class="text-xs font-bold truncate transition-colors"
                                                :class="clickUpSpaceId === space.id ? 'text-slate-900 dark:text-white' : 'text-slate-700 dark:text-slate-200 group-hover:text-indigo-600 dark:group-hover:text-indigo-400'"
                                                x-text="space.name">
                                            </h5>
                                        </div>
                                        <template x-if="clickUpSpaceId === space.id">
                                            <span class="w-4 h-4 rounded-full bg-indigo-600 text-white text-[9px] font-black flex items-center justify-center shrink-0 shadow-sm">✓</span>
                                        </template>
                                    </div>

                                    <div class="flex items-center justify-between text-[10px] text-slate-400 dark:text-slate-400 font-medium pt-1.5 border-t border-slate-100 dark:border-slate-750/50">
                                        <span class="flex items-center gap-1 font-semibold">
                                            <svg class="w-3 h-3 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                            </svg>
                                            <span x-text="space.folders_count + ' folders'"></span>
                                        </span>
                                        <template x-if="clickUpSpaceId === space.id">
                                            <span class="text-indigo-600 dark:text-indigo-400 font-extrabold uppercase tracking-wider text-[9px]">Selected</span>
                                        </template>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Folders Live Search Input -->
                    <template x-if="clickUpSpaceId">
                        <div class="relative">
                            <svg class="absolute left-3.5 top-2.5 w-4 h-4 text-slate-400 dark:text-slate-500 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input x-model="clickUpFolderSearch"
                                   type="text"
                                   placeholder="Search ClickUp folder name in this space..."
                                   class="block w-full pl-10 pr-4 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 text-xs focus:outline-none focus:ring-2 focus:ring-[#135266]/40 focus:border-[#135266]" />
                        </div>
                    </template>

                    <!-- Folders List Container with Checkboxes -->
                    <div class="border border-slate-200/80 dark:border-slate-700/80 rounded-2xl overflow-hidden bg-white dark:bg-slate-900">
                        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/60 custom-scrollbar">
                            <template x-if="!clickUpSpaceId">
                                <div class="px-6 py-10 text-center">
                                    <svg class="w-10 h-10 text-[#135266]/40 dark:text-teal-500/40 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122" />
                                    </svg>
                                    <p class="text-xs font-bold text-slate-700 dark:text-slate-300">No Space Selected</p>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">Please click on a ClickUp Space tab above to view and assign folders.</p>
                                </div>
                            </template>
                            <template x-if="clickUpSpaceId">
                                <div>
                                    <template x-for="folder in filteredFolders" :key="folder.id">
                                        <label class="flex items-center justify-between px-4 py-3 hover:bg-slate-50/80 dark:hover:bg-slate-800/40 cursor-pointer transition"
                                               :class="selectedClickUpFolderIds.includes(String(folder.id)) ? 'bg-indigo-50/40 dark:bg-indigo-950/20' : ''">
                                            <div class="flex items-center gap-3">
                                                <input type="checkbox"
                                                       @change="toggleFolder(folder.id)"
                                                       :checked="selectedClickUpFolderIds.includes(String(folder.id))"
                                                       class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-[#135266] focus:ring-[#135266]/40 focus:ring-2 cursor-pointer" />
                                                
                                                <div>
                                                    <div class="font-bold text-sm text-slate-800 dark:text-slate-100 flex items-center gap-2">
                                                        <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                                        </svg>
                                                        <span x-text="folder.name"></span>
                                                    </div>
                                                    <div class="text-[11px] text-slate-400 font-mono" x-text="'ID: ' + folder.id"></div>
                                                </div>
                                            </div>

                                            <!-- Status Badge -->
                                            <div>
                                                <template x-if="selectedClickUpFolderIds.includes(String(folder.id))">
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        Assigned to this Client
                                                    </span>
                                                </template>
                                                <template x-if="mappingClient && !selectedClickUpFolderIds.includes(String(folder.id)) && folder.client_id && folder.client_id !== String(mappingClient.id)">
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400" :title="'Assigned to ' + folder.client_name">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                        <span x-text="'Assigned: ' + folder.client_name"></span>
                                                    </span>
                                                </template>
                                                <template x-if="mappingClient && !selectedClickUpFolderIds.includes(String(folder.id)) && (!folder.client_id || folder.client_id === String(mappingClient.id))">
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                                        Unassigned
                                                    </span>
                                                </template>
                                            </div>
                                        </label>
                                    </template>
                                    <template x-if="filteredFolders.length === 0">
                                        <div class="px-6 py-8 text-center text-slate-400 dark:text-slate-500 text-xs">
                                            No ClickUp folders found in this space matching your search.
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Footer Summary & Actions -->
                    <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-800">
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                            Selected <span class="font-extrabold text-[#135266] dark:text-teal-400" x-text="selectedClickUpFolderIds.length"></span> folder(s) for this client
                        </div>

                        <div class="flex items-center gap-3">
                            <template x-if="mappingClient && selectedClickUpFolderIds.length > 0">
                                <button type="button" 
                                        @click="if (confirm('Are you sure you want to disconnect ClickUp from ' + (mappingClient.company_name || mappingClient.name) + '?')) { $wire.disconnectClickUpMapping(mappingClient.id); }"
                                        class="px-4 py-2 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-800/40 hover:bg-rose-100 dark:hover:bg-rose-500/20 transition duration-150">
                                    Disconnect ClickUp
                                </button>
                            </template>

                            <button type="button" @click="$dispatch('close-modal', { name: 'clickup-client-mapping-modal' })"
                                    class="px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition duration-150">
                                Cancel
                            </button>

                            <button type="button" @click="saveMapping()"
                                    class="px-5 py-2 bg-[#135266] hover:bg-[#0f4152] text-white text-xs font-bold rounded-xl shadow transition duration-150">
                                Save ClickUp Mapping
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </x-admin.modal>
    @endif

    <!-- Bulk Assign Staff Modal -->
    <x-admin.modal name="bulk-assign-staff-modal" title="Bulk Assign Staff to Clients" maxWidth="max-w-2xl">
        <div class="space-y-5">
            <!-- Target Clients Scope -->
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                    1. Target Clients
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-3 rounded-xl border {{ $bulk_assign_scope === 'selected' ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/20 ring-1 ring-indigo-500/30' : 'border-slate-200 dark:border-slate-800' }} {{ empty($selectedClients) ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer' }} transition">
                        <input type="radio" wire:model.live="bulk_assign_scope" value="selected" {{ empty($selectedClients) ? 'disabled' : '' }} class="w-4 h-4 text-indigo-600 focus:ring-indigo-500/30 border-slate-300 dark:border-slate-600">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-slate-800 dark:text-slate-200">
                                Selected Clients ({{ count($selectedClients) }})
                            </span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                                {{ empty($selectedClients) ? 'No clients currently selected' : 'Apply only to checked clients' }}
                            </span>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-3 rounded-xl border {{ $bulk_assign_scope === 'all' ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/20 ring-1 ring-indigo-500/30' : 'border-slate-200 dark:border-slate-800' }} cursor-pointer transition">
                        <input type="radio" wire:model.live="bulk_assign_scope" value="all" class="w-4 h-4 text-indigo-600 focus:ring-indigo-500/30 border-slate-300 dark:border-slate-600">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-slate-800 dark:text-slate-200">
                                All Clients ({{ $totalClientsCount }})
                            </span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400">
                                Apply to all clients in the system
                            </span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Assignment Mode -->
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                    2. Assignment Mode
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-start gap-3 p-3 rounded-xl border {{ $bulk_assign_mode === 'append' ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/20 ring-1 ring-indigo-500/30' : 'border-slate-200 dark:border-slate-800' }} cursor-pointer transition">
                        <input type="radio" wire:model.live="bulk_assign_mode" value="append" class="w-4 h-4 mt-0.5 text-indigo-600 focus:ring-indigo-500/30 border-slate-300 dark:border-slate-600">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-slate-800 dark:text-slate-200">Add to Existing Staff</span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400">Keep already assigned staff and add the selected staff members.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border {{ $bulk_assign_mode === 'replace' ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/20 ring-1 ring-indigo-500/30' : 'border-slate-200 dark:border-slate-800' }} cursor-pointer transition">
                        <input type="radio" wire:model.live="bulk_assign_mode" value="replace" class="w-4 h-4 mt-0.5 text-indigo-600 focus:ring-indigo-500/30 border-slate-300 dark:border-slate-600">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-slate-800 dark:text-slate-200">Replace Existing Staff</span>
                            <span class="block text-[11px] text-slate-500 dark:text-slate-400">Remove currently assigned staff and assign only the selected staff.</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Staff Selection -->
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                        3. Select Staff Members <span class="text-indigo-600 dark:text-indigo-400 font-extrabold">({{ count($bulk_staff_ids) }} selected)</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="selectAllBulkStaff" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                            Select All
                        </button>
                        <span class="text-slate-300 dark:text-slate-700">•</span>
                        <button type="button" wire:click="deselectAllBulkStaff" class="text-xs font-semibold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 hover:underline">
                            Deselect All
                        </button>
                    </div>
                </div>

                <!-- Staff Search Input -->
                <div class="relative mb-3">
                    <input type="text"
                           wire:model.live="bulkStaffSearch"
                           placeholder="Search staff by name, role or email..."
                           class="w-full px-3 py-2 pl-9 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-200 focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition" />
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                <!-- Staff Cards List -->
                @php
                    $filteredStaff = $staffMembers;
                    if (!empty($bulkStaffSearch)) {
                        $searchLower = strtolower($bulkStaffSearch);
                        $filteredStaff = $staffMembers->filter(function($s) use ($searchLower) {
                            return str_contains(strtolower($s['name'] ?? ''), $searchLower)
                                || str_contains(strtolower($s['role'] ?? ''), $searchLower)
                                || str_contains(strtolower($s['email'] ?? ''), $searchLower);
                        });
                    }
                @endphp

                @if($filteredStaff->isEmpty())
                    <div class="p-6 text-center rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-slate-400 text-xs">
                        No active staff members found matching your search.
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-64 overflow-y-auto p-1 custom-scrollbar">
                        @foreach($filteredStaff as $staffOpt)
                            @php
                                $isStaffSelected = in_array($staffOpt['id'], $bulk_staff_ids);
                            @endphp
                            <label class="flex items-center gap-3 p-2.5 rounded-xl border {{ $isStaffSelected ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/30 ring-1 ring-indigo-500/20 shadow-sm' : 'border-slate-200/80 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/40' }} cursor-pointer transition select-none">
                                <input type="checkbox"
                                       wire:model.live="bulk_staff_ids"
                                       value="{{ $staffOpt['id'] }}"
                                       class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500/30 cursor-pointer">
                                <div class="shrink-0">
                                    @if(!empty($staffOpt['profile_image']))
                                        <img src="{{ Str::startsWith($staffOpt['profile_image'], 'http') ? $staffOpt['profile_image'] : asset('storage/' . $staffOpt['profile_image']) }}"
                                             loading="lazy"
                                             decoding="async"
                                             alt="{{ $staffOpt['name'] }}"
                                             class="w-8 h-8 rounded-full object-cover border border-slate-200 dark:border-slate-700"
                                             onerror="this.outerHTML=`<div class='w-8 h-8 rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 font-bold text-[10px] flex items-center justify-center'>{{ $staffOpt['initials'] ?? 'ST' }}</div>`" />
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 font-bold text-[10px] flex items-center justify-center">
                                            {{ $staffOpt['initials'] ?? 'ST' }}
                                        </div>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate">
                                        {{ $staffOpt['name'] }}
                                    </div>
                                    <div class="text-[10px] font-semibold text-indigo-600 dark:text-indigo-400 truncate">
                                        {{ $staffOpt['role'] ?: 'Staff Member' }}
                                    </div>
                                    @if(!empty($staffOpt['email']))
                                        <div class="text-[10px] text-slate-400 dark:text-slate-500 truncate">
                                            {{ $staffOpt['email'] }}
                                        </div>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                @endif
                <x-input-error :messages="$errors->get('bulk_staff_ids')" class="mt-1.5" />
            </div>

            <!-- Footer Actions -->
            <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-800">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Target: <span class="font-bold text-slate-800 dark:text-slate-200">{{ $bulk_assign_scope === 'all' ? $totalClientsCount : count($selectedClients) }}</span> client(s)
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" @click="$dispatch('close-modal', { name: 'bulk-assign-staff-modal' })" class="px-4 py-2 text-xs font-bold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition">
                        Cancel
                    </button>
                    <button type="button"
                            wire:click="applyBulkAssignStaff"
                            wire:loading.attr="disabled"
                            style="background: linear-gradient(90deg, #105166 0%, #529daa 100%);"
                            class="inline-flex items-center gap-2 px-5 py-2 text-white text-xs font-bold rounded-xl shadow-md transition-all duration-200 active:scale-95 disabled:opacity-50">
                        <span wire:loading wire:target="applyBulkAssignStaff" class="animate-spin inline-block w-3.5 h-3.5 border-2 border-current border-t-transparent rounded-full"></span>
                        <span>Assign Staff</span>
                    </button>
                </div>
            </div>
        </div>
    </x-admin.modal>

    <!-- Permanent Website Deletion Multi-Step Modal (Pure Alpine client-side wizard; single Livewire request only on final submit) -->
    @if ($selectedClientDetailId && $activeTab === 'websites')
        <div wire:key="website-delete-modal-{{ $selectedClientDetailId }}"
             x-data="{
                 summaries: {{ Js::from($websiteDeleteSummaries ?? []) }},
                 open: false,
                 step: 1,
                 submitting: false,
                 errorMessage: '',
                 site: null,
                 options: {
                     deleteMaintenanceReports: false,
                     deleteSupportTickets: false,
                     deleteDocuments: false,
                     deleteClickUpFolders: false,
                 },
                 acknowledge: false,
                 keyword: '',
                 siteCode: '',
                 openModal(id) {
                     const payload = this.summaries[id] ?? null;
                     if (!payload) return;
                     this.site = payload;
                     this.step = 1;
                     this.submitting = false;
                     this.errorMessage = '';
                     this.options = {
                         deleteMaintenanceReports: false,
                         deleteSupportTickets: false,
                         deleteDocuments: false,
                         deleteClickUpFolders: false,
                     };
                     this.acknowledge = false;
                     this.keyword = '';
                     this.siteCode = '';
                     this.open = true;
                 },
                 closeModal() {
                     if (this.submitting) return;
                     this.open = false;
                     this.errorMessage = '';
                 },
                 get expectedCode() {
                     return this.site ? this.site.code : '';
                 },
                 get canSubmit() {
                     return !this.submitting
                         && this.acknowledge
                         && this.keyword.trim() === 'DELETE'
                         && this.siteCode.trim() === this.expectedCode;
                 },
                 blockBeforeInput(e) {
                     if (e.inputType === 'insertFromPaste' || e.inputType === 'insertFromDrop') {
                         e.preventDefault();
                     }
                 },
                 blockPasteShortcut(e) {
                     if (((e.ctrlKey || e.metaKey) && e.key && e.key.toLowerCase() === 'v') || (e.shiftKey && e.key === 'Insert')) {
                         e.preventDefault();
                     }
                 },
                 async submitDelete() {
                     if (!this.canSubmit || !this.site) return;
                     this.submitting = true;
                     this.errorMessage = '';
                     try {
                         const res = await this.$wire.confirmDeleteWebsite(
                             this.site.id,
                             this.options,
                             this.acknowledge,
                             this.keyword,
                             this.siteCode
                         );
                         if (res && res.ok) {
                             this.open = false;
                         } else if (res && res.error) {
                             this.errorMessage = res.error;
                         }
                     } catch (err) {
                         this.errorMessage = 'Failed to delete website. Please try again.';
                     } finally {
                         this.submitting = false;
                     }
                 }
             }"
             x-show="open"
             x-on:open-website-delete-modal.window="openModal($event.detail.id)"
             x-on:close-website-delete-modal.window="open = false; submitting = false;"
             x-on:keydown.escape.window="if (open) closeModal()"
             style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6">

            <!-- Backdrop -->
            <div class="fixed inset-0 bg-[#0f172a]/80 backdrop-blur-[6px]" @click="closeModal()"></div>

            <!-- Dialog -->
            <div x-show="site !== null" class="relative w-full max-w-2xl max-h-[92vh] flex flex-col bg-white dark:bg-slate-900 rounded-2xl shadow-[0_25px_60px_-15px_rgba(0,0,0,0.35)] z-10 border border-gray-400 dark:border-slate-800/90 overflow-hidden">

                <!-- Brand Header (Matching Admin Modals) -->
                <div class="flex items-center justify-between px-6 pt-5 pb-4 border-b border-gray-400 dark:border-slate-800/60 shrink-0 text-white" style="background: linear-gradient(90deg, #105166 0%, #529daa 100%);">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-1.5 h-6 rounded bg-white shrink-0"></div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-base sm:text-lg font-medium tracking-tight text-white">Permanent Site Deletion</h3>
                                <span class="px-2 py-0.5 rounded-md bg-white/20 text-[11px] font-extrabold tracking-wide text-white" x-text="expectedCode"></span>
                            </div>
                            <p class="text-xs text-teal-50/90 truncate">
                                <span x-text="site?.site_name"></span>
                                <template x-if="site?.url">
                                    <span> &bull; <span x-text="site.url"></span></span>
                                </template>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="closeModal()" class="p-1.5 text-white hover:text-slate-600 dark:hover:text-slate-200 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors focus:outline-none">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Step Indicator -->
                <div class="px-6 py-3 bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200/70 dark:border-slate-800 flex items-center justify-between text-[11px] font-bold">
                    <div class="flex items-center gap-2" :class="step >= 1 ? 'text-[#105166] dark:text-[#529daa]' : 'text-slate-400'">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center" :class="step === 1 ? 'bg-[#105166] text-white' : 'bg-emerald-600 text-white'">1</span>
                        <span>Relations &amp; Checkboxes</span>
                    </div>
                    <div class="h-px flex-1 mx-3 bg-slate-200 dark:bg-slate-800"></div>
                    <div class="flex items-center gap-2" :class="step >= 2 ? 'text-[#105166] dark:text-[#529daa]' : 'text-slate-400'">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center" :class="step === 2 ? 'bg-[#105166] text-white' : (step > 2 ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-800 text-slate-500')">2</span>
                        <span>Confirm #1 (Impact)</span>
                    </div>
                    <div class="h-px flex-1 mx-3 bg-slate-200 dark:bg-slate-800"></div>
                    <div class="flex items-center gap-2" :class="step === 3 ? 'text-[#105166] dark:text-[#529daa]' : 'text-slate-400'">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center" :class="step === 3 ? 'bg-[#105166] text-white' : 'bg-slate-200 dark:bg-slate-800 text-slate-500'">3</span>
                        <span>Confirm #2 (Type ID)</span>
                    </div>
                </div>

                <!-- Scrollable Body -->
                <div class="p-6 overflow-y-auto flex-1 space-y-5">

                    <!-- Step 1: Full Relation Inspection & Checkboxes -->
                    <div x-show="step === 1" class="space-y-5">
                        <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/50 text-xs text-amber-900 dark:text-amber-200 flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                <span class="font-bold">Full Relation Inspection:</span> Everything linked to <strong x-text="site?.site_name"></strong> (<code class="font-mono font-bold" x-text="expectedCode"></code>). Check any optional records to permanently delete along with the site; unchecked items stay preserved and detached.
                            </div>
                        </div>

                        <!-- Integrations -->
                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/50 p-4">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-200">Connected Integrations</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                                          :class="(site?.integrations?.count ?? 0) > 0 ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'"
                                          x-text="site?.integrations?.count ?? 0"></span>
                                </div>
                                <span x-show="(site?.integrations?.count ?? 0) > 0" class="text-[11px] font-bold text-rose-600 dark:text-rose-400">Removed with site (required)</span>
                            </div>

                            <p x-show="(site?.integrations?.count ?? 0) === 0" class="text-xs text-slate-400">No integrations configured for this website.</p>
                            <div x-show="(site?.integrations?.count ?? 0) > 0" class="flex flex-wrap gap-2 mt-2">
                                <template x-for="item in (site?.integrations?.items ?? [])" :key="item.id">
                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 text-xs">
                                        <span class="w-2 h-2 rounded-full" :class="item.status === 'connected' ? 'bg-emerald-500' : (item.use_test_data ? 'bg-amber-500' : 'bg-slate-400')"></span>
                                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="item.label"></span>
                                        <span x-show="item.use_test_data && item.status !== 'connected'" class="text-[10px] font-semibold text-amber-600 dark:text-amber-400">(Sandbox)</span>
                                        <span x-show="!(item.use_test_data && item.status !== 'connected') && item.identifier" class="text-[10px] font-mono text-slate-500" x-text="item.identifier"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Selectable Relations -->
                        <div class="space-y-3">
                            <div class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Choose Relations to Remove Alongside Site
                            </div>

                            <!-- Maintenance Reports -->
                            <label class="block rounded-xl border p-4 transition"
                                   :class="[options.deleteMaintenanceReports ? 'border-rose-400 bg-rose-50/40 dark:bg-rose-950/20' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/50', (site?.maintenance_reports?.count ?? 0) > 0 ? 'cursor-pointer' : 'opacity-75']">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <input type="checkbox"
                                               x-model="options.deleteMaintenanceReports"
                                               :disabled="(site?.maintenance_reports?.count ?? 0) === 0"
                                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500/30">
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="text-sm font-bold text-slate-800 dark:text-slate-100">Maintenance Reports</span>
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                    <span x-text="site?.maintenance_reports?.count ?? 0"></span>
                                                    <span x-text="(site?.maintenance_reports?.count ?? 0) === 1 ? 'report' : 'reports'"></span>
                                                    <span x-show="(site?.maintenance_reports?.attachment_count ?? 0) > 0">
                                                        &bull; <span x-text="site?.maintenance_reports?.attachment_count"></span> attachment(s)
                                                    </span>
                                                </span>
                                            </div>
                                            <p x-show="(site?.maintenance_reports?.count ?? 0) === 0" class="text-xs text-slate-400 mt-0.5">No maintenance reports linked.</p>
                                            <div x-show="(site?.maintenance_reports?.count ?? 0) > 0" class="flex flex-wrap gap-1.5 mt-2">
                                                <template x-for="rep in (site?.maintenance_reports?.items ?? [])" :key="rep.id">
                                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[11px] text-slate-600 dark:text-slate-300">
                                                        #<span x-text="rep.id"></span> &bull; <span x-text="rep.month"></span>
                                                        <span x-show="rep.health_score !== null"> (<span x-text="rep.health_score"></span>%)</span>
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <span x-show="(site?.maintenance_reports?.count ?? 0) > 0"
                                          class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase"
                                          :class="options.deleteMaintenanceReports ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300'"
                                          x-text="options.deleteMaintenanceReports ? 'Delete' : 'Preserve'"></span>
                                </div>
                            </label>

                            <!-- Support Tickets -->
                            <label class="block rounded-xl border p-4 transition"
                                   :class="[options.deleteSupportTickets ? 'border-rose-400 bg-rose-50/40 dark:bg-rose-950/20' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/50', (site?.support_tickets?.count ?? 0) > 0 ? 'cursor-pointer' : 'opacity-75']">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <input type="checkbox"
                                               x-model="options.deleteSupportTickets"
                                               :disabled="(site?.support_tickets?.count ?? 0) === 0"
                                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500/30">
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="text-sm font-bold text-slate-800 dark:text-slate-100">Support Tickets</span>
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                    <span x-text="site?.support_tickets?.count ?? 0"></span>
                                                    <span x-text="(site?.support_tickets?.count ?? 0) === 1 ? 'ticket' : 'tickets'"></span>
                                                </span>
                                            </div>
                                            <p x-show="(site?.support_tickets?.count ?? 0) === 0" class="text-xs text-slate-400 mt-0.5">No support tickets linked.</p>
                                            <div x-show="(site?.support_tickets?.count ?? 0) > 0" class="flex flex-wrap gap-1.5 mt-2">
                                                <template x-for="tkt in (site?.support_tickets?.items ?? [])" :key="tkt.id">
                                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[11px] text-slate-600 dark:text-slate-300">
                                                        <span x-text="tkt.ticket_number"></span>: <span x-text="tkt.subject"></span>
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <span x-show="(site?.support_tickets?.count ?? 0) > 0"
                                          class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase"
                                          :class="options.deleteSupportTickets ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300'"
                                          x-text="options.deleteSupportTickets ? 'Delete' : 'Preserve'"></span>
                                </div>
                            </label>

                            <!-- Documents -->
                            <label class="block rounded-xl border p-4 transition"
                                   :class="[options.deleteDocuments ? 'border-rose-400 bg-rose-50/40 dark:bg-rose-950/20' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/50', (site?.documents?.count ?? 0) > 0 ? 'cursor-pointer' : 'opacity-75']">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <input type="checkbox"
                                               x-model="options.deleteDocuments"
                                               :disabled="(site?.documents?.count ?? 0) === 0"
                                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500/30">
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="text-sm font-bold text-slate-800 dark:text-slate-100">Documents &amp; Resources</span>
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                    <span x-text="site?.documents?.count ?? 0"></span>
                                                    <span x-text="(site?.documents?.count ?? 0) === 1 ? 'document' : 'documents'"></span>
                                                </span>
                                            </div>
                                            <p x-show="(site?.documents?.count ?? 0) === 0" class="text-xs text-slate-400 mt-0.5">No documents linked.</p>
                                            <div x-show="(site?.documents?.count ?? 0) > 0" class="flex flex-wrap gap-1.5 mt-2">
                                                <template x-for="doc in (site?.documents?.items ?? [])" :key="doc.id">
                                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[11px] text-slate-600 dark:text-slate-300" x-text="doc.title"></span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <span x-show="(site?.documents?.count ?? 0) > 0"
                                          class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase"
                                          :class="options.deleteDocuments ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300'"
                                          x-text="options.deleteDocuments ? 'Delete' : 'Preserve'"></span>
                                </div>
                            </label>

                            <!-- ClickUp Folders -->
                            <label class="block rounded-xl border p-4 transition"
                                   :class="[options.deleteClickUpFolders ? 'border-rose-400 bg-rose-50/40 dark:bg-rose-950/20' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/50', (site?.clickup_folders?.count ?? 0) > 0 ? 'cursor-pointer' : 'opacity-75']">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <input type="checkbox"
                                               x-model="options.deleteClickUpFolders"
                                               :disabled="(site?.clickup_folders?.count ?? 0) === 0"
                                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500/30">
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="text-sm font-bold text-slate-800 dark:text-slate-100">ClickUp Folder Mappings</span>
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                                    <span x-text="site?.clickup_folders?.count ?? 0"></span>
                                                    <span x-text="(site?.clickup_folders?.count ?? 0) === 1 ? 'folder' : 'folders'"></span>
                                                </span>
                                            </div>
                                            <p x-show="(site?.clickup_folders?.count ?? 0) === 0" class="text-xs text-slate-400 mt-0.5">No ClickUp folders mapped to this site.</p>
                                            <div x-show="(site?.clickup_folders?.count ?? 0) > 0" class="flex flex-wrap gap-1.5 mt-2">
                                                <template x-for="fld in (site?.clickup_folders?.items ?? [])" :key="fld.id">
                                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[11px] text-slate-600 dark:text-slate-300">
                                                        <span x-text="fld.name"></span> (<span x-text="fld.task_count"></span> tasks)
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <span x-show="(site?.clickup_folders?.count ?? 0) > 0"
                                          class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase"
                                          :class="options.deleteClickUpFolders ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300'"
                                          x-text="options.deleteClickUpFolders ? 'Delete' : 'Preserve'"></span>
                                </div>
                            </label>
                        </div>

                        <!-- Tags / Plans / Logs Overview -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-800">
                                <div class="font-bold text-slate-500 uppercase text-[10px] tracking-wider mb-1">
                                    Service Types (<span x-text="site?.service_types?.count ?? 0"></span>)
                                </div>
                                <div class="font-semibold text-slate-700 dark:text-slate-300"
                                     x-text="(site?.service_types?.count ?? 0) > 0 ? site.service_types.names.join(', ') : 'None'"></div>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-800">
                                <div class="font-bold text-slate-500 uppercase text-[10px] tracking-wider mb-1">
                                    Assigned Plans (<span x-text="site?.plans?.count ?? 0"></span>)
                                </div>
                                <div class="font-semibold text-slate-700 dark:text-slate-300"
                                     x-text="(site?.plans?.count ?? 0) > 0 ? site.plans.names.join(', ') : 'None'"></div>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-800">
                                <div class="font-bold text-slate-500 uppercase text-[10px] tracking-wider mb-1">Activity History</div>
                                <div class="font-semibold text-slate-700 dark:text-slate-300">
                                    <span x-text="site?.activity_logs_count ?? 0"></span> past logs + new delete log
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Confirmation #1 (Impact Summary) -->
                    <div x-show="step === 2" class="space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="rounded-xl border border-rose-200 dark:border-rose-900/60 bg-rose-50/50 dark:bg-rose-950/20 p-4">
                                <div class="text-xs font-extrabold uppercase tracking-wider text-rose-700 dark:text-rose-400 mb-3">
                                    Will Be Permanently Deleted
                                </div>
                                <ul class="space-y-2 text-xs text-rose-900 dark:text-rose-200">
                                    <li class="flex items-center gap-2 font-bold">
                                        <span>&times;</span>
                                        <span>Website: <span x-text="site?.site_name"></span> (<span x-text="expectedCode"></span>)</span>
                                    </li>
                                    <li class="flex items-center gap-2">
                                        <span>&times;</span>
                                        <span>Integrations: <span x-text="site?.integrations?.count ?? 0"></span></span>
                                    </li>
                                    <li class="flex items-center gap-2">
                                        <span>&times;</span>
                                        <span>Site-to-Plan / Service links (<span x-text="(site?.plans?.count ?? 0) + (site?.service_types?.count ?? 0)"></span>)</span>
                                    </li>
                                    <li x-show="options.deleteMaintenanceReports && (site?.maintenance_reports?.count ?? 0) > 0" class="flex items-center gap-2 font-semibold">
                                        <span>&times;</span>
                                        <span>Maintenance Reports: <span x-text="site?.maintenance_reports?.count"></span></span>
                                    </li>
                                    <li x-show="options.deleteSupportTickets && (site?.support_tickets?.count ?? 0) > 0" class="flex items-center gap-2 font-semibold">
                                        <span>&times;</span>
                                        <span>Support Tickets: <span x-text="site?.support_tickets?.count"></span></span>
                                    </li>
                                    <li x-show="options.deleteDocuments && (site?.documents?.count ?? 0) > 0" class="flex items-center gap-2 font-semibold">
                                        <span>&times;</span>
                                        <span>Documents: <span x-text="site?.documents?.count"></span></span>
                                    </li>
                                    <li x-show="options.deleteClickUpFolders && (site?.clickup_folders?.count ?? 0) > 0" class="flex items-center gap-2 font-semibold">
                                        <span>&times;</span>
                                        <span>ClickUp Folder Mappings: <span x-text="site?.clickup_folders?.count"></span></span>
                                    </li>
                                </ul>
                            </div>

                            <div class="rounded-xl border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/50 dark:bg-emerald-950/20 p-4">
                                <div class="text-xs font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-400 mb-3">
                                    Will Be Preserved Safely
                                </div>
                                <ul class="space-y-2 text-xs text-emerald-900 dark:text-emerald-200">
                                    <li x-show="!options.deleteMaintenanceReports && (site?.maintenance_reports?.count ?? 0) > 0" class="flex items-center gap-2">
                                        <span>&#10003;</span>
                                        <span>Maintenance Reports (<span x-text="site?.maintenance_reports?.count"></span>) &mdash; kept under client</span>
                                    </li>
                                    <li x-show="!options.deleteSupportTickets && (site?.support_tickets?.count ?? 0) > 0" class="flex items-center gap-2">
                                        <span>&#10003;</span>
                                        <span>Support Tickets (<span x-text="site?.support_tickets?.count"></span>) &mdash; kept under client</span>
                                    </li>
                                    <li x-show="!options.deleteDocuments && (site?.documents?.count ?? 0) > 0" class="flex items-center gap-2">
                                        <span>&#10003;</span>
                                        <span>Documents (<span x-text="site?.documents?.count"></span>) &mdash; kept under client</span>
                                    </li>
                                    <li x-show="!options.deleteClickUpFolders && (site?.clickup_folders?.count ?? 0) > 0" class="flex items-center gap-2">
                                        <span>&#10003;</span>
                                        <span>ClickUp Folders (<span x-text="site?.clickup_folders?.count"></span>) &mdash; kept under client</span>
                                    </li>
                                    <li class="flex items-center gap-2"><span>&#10003;</span><span>Master Plans &amp; Service Types</span></li>
                                    <li class="flex items-center gap-2"><span>&#10003;</span><span>Activity Log audit entry will be recorded</span></li>
                                </ul>
                            </div>
                        </div>

                        <label class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition"
                               :class="acknowledge ? 'border-rose-500 bg-rose-50/60 dark:bg-rose-950/30' : 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/40'">
                            <input type="checkbox"
                                   x-model="acknowledge"
                                   class="mt-0.5 w-4 h-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500/30">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200 leading-relaxed">
                                Confirmation #1: I have reviewed all relations and understand that permanently deleting
                                <span class="text-rose-600 dark:text-rose-400"><span x-text="site?.site_name"></span> (<span x-text="expectedCode"></span>)</span>
                                and checked items cannot be undone.
                            </span>
                        </label>
                    </div>

                    <!-- Step 3: Confirmation #2 (Strict No-Paste Typed Verification) -->
                    <div x-show="step === 3" class="space-y-4">
                        <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-800 text-xs text-rose-900 dark:text-rose-200 space-y-1">
                            <div class="font-extrabold uppercase tracking-wider text-rose-700 dark:text-rose-400">
                                Final Confirmation Required (Confirmation #2)
                            </div>
                            <p>
                                To permanently delete <strong x-text="site?.site_name"></strong> (<code class="font-mono font-bold" x-text="expectedCode"></code>), manually type both values below. <strong>Copy-paste and drag-drop are disabled.</strong>
                            </p>
                        </div>

                        <div x-show="errorMessage" class="p-3 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-300 dark:border-red-800 text-xs font-bold text-red-700 dark:text-red-300" x-text="errorMessage"></div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Type <code class="px-1.5 py-0.5 rounded bg-rose-100 dark:bg-rose-950 text-rose-700 dark:text-rose-300 font-mono font-extrabold">DELETE</code>
                                </label>
                                <span x-show="keyword.trim() === 'DELETE'" class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">&#10003; Matched</span>
                            </div>
                            <input type="text"
                                   x-model="keyword"
                                   placeholder="Type DELETE manually"
                                   autocomplete="off"
                                   autocorrect="off"
                                   autocapitalize="off"
                                   spellcheck="false"
                                   onpaste="return false;"
                                   ondrop="return false;"
                                   oncontextmenu="return false;"
                                   @paste.prevent
                                   @drop.prevent
                                   @beforeinput="blockBeforeInput($event)"
                                   @keydown="blockPasteShortcut($event)"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 font-mono text-sm font-bold text-slate-900 dark:text-white focus:ring-2 focus:ring-rose-500/30 focus:border-rose-500 transition" />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                    Type this Site ID: <code class="px-1.5 py-0.5 rounded bg-rose-100 dark:bg-rose-950 text-rose-700 dark:text-rose-300 font-mono font-extrabold" x-text="expectedCode"></code>
                                </label>
                                <span x-show="siteCode.trim() === expectedCode" class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">&#10003; Matched</span>
                            </div>
                            <input type="text"
                                   x-model="siteCode"
                                   :placeholder="'Type ' + expectedCode + ' manually'"
                                   autocomplete="off"
                                   autocorrect="off"
                                   autocapitalize="off"
                                   spellcheck="false"
                                   onpaste="return false;"
                                   ondrop="return false;"
                                   oncontextmenu="return false;"
                                   @paste.prevent
                                   @drop.prevent
                                   @beforeinput="blockBeforeInput($event)"
                                   @keydown="blockPasteShortcut($event)"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 font-mono text-sm font-bold text-slate-900 dark:text-white focus:ring-2 focus:ring-rose-500/30 focus:border-rose-500 transition" />
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-950/60 border-t border-slate-200/70 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0">
                    <div>
                        <button type="button"
                                x-show="step > 1"
                                @click="if (step === 3) { keyword = ''; siteCode = ''; errorMessage = ''; step = 2; } else if (step === 2) { acknowledge = false; step = 1; }"
                                :disabled="submitting"
                                class="px-4 py-2 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-slate-800 rounded-xl transition disabled:opacity-40">
                            &larr; Back
                        </button>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button type="button"
                                @click="closeModal()"
                                :disabled="submitting"
                                class="px-4 py-2 text-xs font-bold text-slate-600 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-slate-800 rounded-xl transition disabled:opacity-40">
                            Cancel
                        </button>

                        <button type="button"
                                x-show="step === 1"
                                @click="step = 2; acknowledge = false;"
                                style="background: linear-gradient(90deg, #105166 0%, #529daa 100%);"
                                class="px-5 py-2 text-white text-xs font-bold rounded-xl shadow-md transition active:scale-95">
                            Review Impact &rarr;
                        </button>

                        <button type="button"
                                x-show="step === 2"
                                @click="if (acknowledge) { keyword = ''; siteCode = ''; errorMessage = ''; step = 3; }"
                                :disabled="!acknowledge"
                                style="background: linear-gradient(90deg, #105166 0%, #529daa 100%);"
                                class="px-5 py-2 text-white text-xs font-bold rounded-xl shadow-md transition active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed">
                            Confirm &amp; Continue &rarr;
                        </button>

                        <button type="button"
                                x-show="step === 3"
                                @click="submitDelete()"
                                :disabled="!canSubmit"
                                class="inline-flex items-center gap-2 px-5 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl shadow-md transition active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed">
                            <span x-show="submitting" class="animate-spin inline-block w-3.5 h-3.5 border-2 border-current border-t-transparent rounded-full"></span>
                            <span x-text="submitting ? 'Deleting...' : 'Permanently Delete Site'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @include('partials.send-client-access-modal')
</div>
