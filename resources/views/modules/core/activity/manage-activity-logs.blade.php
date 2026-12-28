@section('page_title', 'Activity Logs')

<div>
    <!-- Breadcrumbs -->
    <x-admin.breadcrumbs :items="['Activity Logs' => null]" />

    {{-- ═══════════════════════════════════════════════
         FILTERS CARD
    ═══════════════════════════════════════════════ --}}
    <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-4 mb-5 shadow-sm">
        <div class="flex flex-col gap-3">

            {{-- Row 1: Search + Action Type + Performed By (Admin/Staff/System) + PerPage --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                {{-- Search --}}
                <div class="lg:col-span-2 relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input wire:model.live.debounce.300ms="search"
                           type="text"
                           autocomplete="off"
                           placeholder="Search by description or user..."
                           class="block w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/40 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm transition duration-150" />
                </div>

                {{-- Action Type --}}
                <div>
                    <select wire:model.live="actionFilter"
                            class="block w-full px-3 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/40 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm transition duration-150">
                        <option value="" class="dark:bg-slate-900">All Action Types</option>
                        <option value="login" class="dark:bg-slate-900">Login</option>
                        <option value="failed_login" class="dark:bg-slate-900">Failed Login</option>
                        <option value="access_denied" class="dark:bg-slate-900">Access Denied</option>
                        <option value="created" class="dark:bg-slate-900">Created</option>
                        <option value="updated" class="dark:bg-slate-900">Updated</option>
                        <option value="deleted" class="dark:bg-slate-900">Deleted</option>
                        <option value="refresh_integration_report" class="dark:bg-slate-900">Refresh Integration Report</option>
                    </select>
                </div>

                {{-- Performed By (Admin / Staff / Individual / System) --}}
                <div>
                    <select wire:model.live="userFilter"
                            class="block w-full px-3 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/40 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm transition duration-150">
                        <option value="" class="dark:bg-slate-900">All Performers (Admin &amp; Staff)</option>
                        <optgroup label="By Role" class="dark:bg-slate-900">
                            <option value="role:admin">All Admins</option>
                            <option value="role:staff">All Staff</option>
                            <option value="role:client">All Clients</option>
                            <option value="system">System / By Server</option>
                        </optgroup>
                        @if($adminUsers->isNotEmpty())
                            <optgroup label="Admins" class="dark:bg-slate-900">
                                @foreach($adminUsers as $adm)
                                    <option value="user:{{ $adm->id }}">{{ $adm->name }} (Admin)</option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($staffUsers->isNotEmpty())
                            <optgroup label="Staff Members" class="dark:bg-slate-900">
                                @foreach($staffUsers as $stf)
                                    <option value="user:{{ $stf->id }}">{{ $stf->name }} (Staff)</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>

                {{-- Per Page --}}
                <div class="relative flex items-center">
                    <svg class="absolute left-3 w-4 h-4 text-slate-400 dark:text-slate-500 pointer-events-none shrink-0 z-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7" />
                    </svg>
                    <select wire:model.live="perPage"
                            class="block w-full pl-9 pr-8 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/40 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm transition duration-150 appearance-none cursor-pointer">
                        <option value="20" class="dark:bg-slate-900">20 per page</option>
                        <option value="50" class="dark:bg-slate-900">50 per page</option>
                        <option value="100" class="dark:bg-slate-900">100 per page</option>
                    </select>
                    <svg class="absolute right-3 w-4 h-4 text-slate-400 dark:text-slate-500 pointer-events-none shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
            </div>

            {{-- Divider --}}
            <div class="border-t border-slate-100 dark:border-slate-800/60"></div>

            {{-- Row 2: Date Range + Clear --}}
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">

                {{-- Date Range label --}}
                <span class="text-[11px] font-extrabold uppercase tracking-widest text-slate-400 dark:text-slate-500 hidden sm:flex items-center whitespace-nowrap gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    Date Range
                </span>

                {{-- From date --}}
                <div class="flex-1">
                    <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500 mb-1 sm:hidden">From</label>
                    <input wire:model.live="dateFrom"
                           type="date"
                           class="block w-full px-3 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/40 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm transition duration-150" />
                </div>

                <span class="text-slate-300 dark:text-slate-600 text-lg font-thin hidden sm:block">—</span>

                {{-- To date --}}
                <div class="flex-1">
                    <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500 mb-1 sm:hidden">To</label>
                    <input wire:model.live="dateTo"
                           type="date"
                           class="block w-full px-3 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/40 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm transition duration-150" />
                </div>

                {{-- Clear Filters --}}
                @if($hasActiveFilters)
                    <button type="button" wire:click="clearFilters"
                            class="sm:ml-2 shrink-0 flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 border border-red-200/60 dark:border-red-800/30 hover:bg-red-100 dark:hover:bg-red-500/20 text-xs font-bold transition-all duration-150 active:scale-95 whitespace-nowrap">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Clear All
                    </button>
                @endif
            </div>

        </div>
    </div>

    {{-- ═══════════════════════════════════════════════
         DATA TABLE
    ═══════════════════════════════════════════════ --}}
    <x-admin.card>
        @if($logs->isEmpty())
            <div class="text-center py-16">
                <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-slate-100 dark:bg-slate-800/60 flex items-center justify-center">
                    <svg class="w-8 h-8 text-slate-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-300 mb-1">No Activity Logs Found</h3>
                <p class="text-xs text-slate-400 dark:text-slate-500 max-w-xs mx-auto">
                    @if($hasActiveFilters)
                        No records match your current filters.
                        <button wire:click="clearFilters" class="text-indigo-500 hover:underline ml-1">Clear filters</button>
                    @else
                        No system activity has been recorded yet.
                    @endif
                </p>
            </div>
        @else
            <div class="overflow-x-auto rounded-2xl border border-slate-200/50 dark:border-slate-800/50">
                <table class="w-full text-left border-collapse bg-white/40 dark:bg-slate-900/10 backdrop-blur-md">
                    <thead>
                        <tr class="border-b border-slate-200/50 dark:border-slate-800/50 bg-slate-50/50 dark:bg-slate-950/20 text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">
                            <th class="px-6 py-4 font-semibold text-left">Event Description</th>
                            <th class="px-6 py-4 font-semibold text-left">Action</th>
                            <th class="px-6 py-4 font-semibold text-left">Performed By</th>
                            <th class="px-6 py-4 font-semibold text-left">IP Address</th>
                            <th class="px-6 py-4 font-semibold text-left">Recorded</th>
                        </tr>
                    </thead>
                    <tbody wire:loading.class="hidden"
                           wire:target="search, actionFilter, userFilter, perPage, dateFrom, dateTo, clearFilters, nextPage, previousPage, gotoPage"
                           class="divide-y divide-slate-100 dark:divide-slate-900/50 text-sm">
                        @foreach($logs as $log)
                            @php
                                $actionMeta = [
                                    'login'         => ['class' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',  'icon' => '🔓'],
                                    'failed_login'  => ['class' => 'bg-amber-500/10 text-amber-700 dark:text-amber-400',        'icon' => '🚫'],
                                    'access_denied' => ['class' => 'bg-red-500/10 text-red-700 dark:text-red-400',              'icon' => '⛔'],
                                    'created'       => ['class' => 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-400',     'icon' => '✅'],
                                    'updated'       => ['class' => 'bg-sky-500/10 text-sky-700 dark:text-sky-400',              'icon' => '✏️'],
                                    'deleted'       => ['class' => 'bg-rose-500/10 text-rose-700 dark:text-rose-400',           'icon' => '🗑️'],
                                ];
                                $meta = $actionMeta[$log->action] ?? ['class' => 'bg-slate-500/10 text-slate-600 dark:text-slate-400', 'icon' => '•'];
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/10 transition-colors">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-sm text-slate-800 dark:text-slate-200 leading-snug">{{ $log->description }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold rounded-lg capitalize {{ $meta['class'] }}">
                                        {{ str_replace('_', ' ', $log->action) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $performerRole = 'System';
                                        $roleBadgeClass = 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300';
                                        if ($log->user) {
                                            if ($log->user->admin) {
                                                $performerRole = 'Admin';
                                                $roleBadgeClass = 'bg-[#e8f4f7] text-[#135266] dark:bg-teal-950/50 dark:text-teal-300';
                                            } elseif ($log->user->staff) {
                                                $performerRole = 'Staff';
                                                $roleBadgeClass = 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300';
                                            } elseif ($log->user->client) {
                                                $performerRole = 'Client';
                                                $roleBadgeClass = 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300';
                                            } else {
                                                $performerRole = 'User';
                                            }
                                        }
                                    @endphp
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-full bg-indigo-500/10 flex items-center justify-center shrink-0">
                                            <span class="text-[10px] font-extrabold text-indigo-600 dark:text-indigo-400">
                                                {{ strtoupper(substr($log->user->name ?? 'S', 0, 1)) }}
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">{{ $log->user->name ?? 'System' }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide {{ $roleBadgeClass }}">{{ $performerRole }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-500 dark:text-slate-400">
                                    @php
                                        $ipDisplay = $log->meta['ip'] ?? ($log->user_id === null ? 'By Server' : '—');
                                    @endphp
                                    @if($ipDisplay === 'By Server')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-sans font-semibold text-[11px]">By Server</span>
                                    @else
                                        {{ $ipDisplay }}
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-xs text-slate-400 dark:text-slate-500 font-medium">{{ $log->created_at->diffForHumans() }}</span>
                                    <p class="text-[10px] text-slate-300 dark:text-slate-600 mt-0.5">{{ $log->created_at->format('d M Y, h:i A') }}</p>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tbody wire:loading.class.remove="hidden"
                           wire:target="search, actionFilter, userFilter, perPage, dateFrom, dateTo, clearFilters, nextPage, previousPage, gotoPage"
                           class="hidden divide-y divide-slate-100 dark:divide-slate-900/50 text-sm">
                        @for($i = 0; $i < 8; $i++)
                            <tr class="animate-pulse bg-white/20 dark:bg-slate-900/5">
                                <td class="px-6 py-4"><div class="h-3.5 bg-slate-200 dark:bg-slate-700 rounded w-72"></div></td>
                                <td class="px-6 py-4"><div class="h-6 bg-slate-200 dark:bg-slate-700 rounded-lg w-20"></div></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-full bg-slate-200 dark:bg-slate-700 shrink-0"></div>
                                        <div class="h-3.5 bg-slate-200 dark:bg-slate-700 rounded w-28"></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4"><div class="h-3.5 bg-slate-200 dark:bg-slate-700 rounded w-24"></div></td>
                                <td class="px-6 py-4">
                                    <div class="space-y-1.5">
                                        <div class="h-3 bg-slate-200 dark:bg-slate-700 rounded w-20"></div>
                                        <div class="h-2.5 bg-slate-200 dark:bg-slate-700 rounded w-28"></div>
                                    </div>
                                </td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $logs->links() }}
            </div>
        @endif
    </x-admin.card>
</div>
