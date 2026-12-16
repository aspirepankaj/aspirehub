<div>
    @section('page_title', 'Marketing Reports')
    <x-admin.breadcrumbs :items="['Marketing Reports' => null]" />
    {{-- Page Header --}}
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="p-2.5 rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-medium text-[#135266] dark:text-white tracking-tight">Marketing Reports</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-0.5">Select a client and website to view integration reports.</p>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-6 mb-6 shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Client Select --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">Select Client</label>
                <div x-data="{
                        open: false,
                        search: ''
                    }"
                    class="relative"
                    @click.away="open = false"
                >
                    <button type="button" @click="open = !open; if(open) setTimeout(() => $refs.searchInput.focus(), 50)" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-xl px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition-all cursor-pointer flex items-center justify-between">
                        <span class="truncate">
                            @if($clientId)
                                @php
                                    $selectedClient = collect($clients)->firstWhere('id', $clientId) ?? \App\Modules\CRM\Clients\Models\Client::with('user')->find($clientId);
                                @endphp
                                {{ $selectedClient?->user?->name ?? 'Choose a Client' }} {{ $selectedClient?->company_name ? '('.$selectedClient->company_name.')' : '' }}
                            @else
                                -- Choose a Client --
                            @endif
                        </span>
                        <svg class="h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    
                    <div x-show="open" x-transition class="absolute z-50 w-full mt-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl overflow-hidden" style="display: none;">
                        <div class="p-2 border-b border-slate-100 dark:border-slate-800">
                            <input type="text" x-model="search" x-ref="searchInput" placeholder="Search client..." class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-indigo-500">
                        </div>
                        <div class="max-h-60 overflow-y-auto p-1">
                            @foreach($clients as $client)
                                @php
                                    $clientName = ($client->user->name ?? 'Deleted User') . ($client->company_name ? ' ('.$client->company_name.')' : '');
                                    $clientEmail = $client->user->email ?? '';
                                    
                                    // Build a hidden search string containing name, email, and websites
                                    $searchString = $clientName . ' ' . $clientEmail;
                                    if ($client->websites) {
                                        foreach ($client->websites as $ws) {
                                            $searchString .= ' ' . ($ws->site_name ?? '') . ' ' . ($ws->url ?? '');
                                        }
                                    }
                                    $searchString = strtolower(addslashes($searchString));
                                @endphp
                                <div wire:key="client-opt-{{ $client->id }}"
                                     x-show="search === '' || '{{ $searchString }}'.includes(search.toLowerCase())"
                                     @click="$wire.selectClient({{ $client->id }}); open = false; search = '';" 
                                     class="px-3 py-2.5 rounded-lg text-sm cursor-pointer hover:bg-indigo-50 dark:hover:bg-indigo-500/10 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors block w-full text-left {{ $clientId == $client->id ? 'bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-700 dark:text-slate-300' }}">
                                    <span class="truncate block w-full">{{ $clientName }}</span>
                                    @if($clientEmail)
                                        <span class="text-[11px] text-slate-400 font-medium block w-full truncate">({{ $clientEmail }})</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Website Select --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">Select Website</label>
                <div x-data="{
                        open: false,
                        search: ''
                    }"
                    class="relative"
                    @click.away="open = false"
                >
                    <button type="button" @click="@if($clientId) open = !open; if(open) setTimeout(() => $refs.searchInput.focus(), 50) @endif" class="w-full appearance-none bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-xl px-4 py-3 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/50 transition-all flex items-center justify-between {{ !$clientId ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                        <span class="truncate">
                            @if(count($selectedWebsiteIds ?? []) > 1 && collect($websites)->isNotEmpty())
                                {{ collect($websites)->filter(fn($s) => in_array((int) $s->id, array_map('intval', $selectedWebsiteIds ?? []), true))->pluck('site_name')->implode(', ') }}
                            @elseif(!empty($selectedWebsiteIds) && collect($websites)->isNotEmpty())
                                @php $activeSite = collect($websites)->firstWhere('id', (int) $selectedWebsiteIds[0]); @endphp
                                {{ $activeSite ? $activeSite->site_name . ' (' . (parse_url($activeSite->url, PHP_URL_HOST) ?: $activeSite->url) . ')' : '-- Choose a Website --' }}
                            @elseif($websiteId && collect($websites)->isNotEmpty())
                                @php $activeSite = collect($websites)->firstWhere('id', $websiteId); @endphp
                                {{ $activeSite ? $activeSite->site_name . ' (' . (parse_url($activeSite->url, PHP_URL_HOST) ?: $activeSite->url) . ')' : '-- Choose a Website --' }}
                            @else
                                -- Choose a Website --
                            @endif
                        </span>
                        <svg class="h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    
                    <div x-show="open" x-transition class="absolute z-50 w-full mt-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl overflow-hidden" style="display: none;">
                        <div class="p-2 border-b border-slate-100 dark:border-slate-800">
                            <input type="text" x-model="search" x-ref="searchInput" placeholder="Search website..." class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-indigo-500">
                        </div>
                        <div class="max-h-60 overflow-y-auto p-1">
                            @php
                                $isMultiMode = !in_array($activeTab ?? 'overview', ['overview', 'local_grid']) && !empty($connectedWebsitesForActiveIntegration) && count($connectedWebsitesForActiveIntegration) > 1;
                                $selectedIdsInt = array_map('intval', $selectedWebsiteIds ?? []);
                            @endphp
                            @forelse($websites as $site)
                                @php
                                    $siteName = $site->site_name . ' (' . (parse_url($site->url, PHP_URL_HOST) ?: $site->url) . ')';
                                    $isSelectedOpt = $isMultiMode
                                        ? in_array((int) $site->id, $selectedIdsInt, true)
                                        : ($websiteId == $site->id);
                                @endphp
                                <div wire:key="website-opt-{{ $site->id }}-{{ $isSelectedOpt ? '1' : '0' }}"
                                     x-show="search === '' || '{{ strtolower(addslashes($siteName)) }}'.includes(search.toLowerCase())"
                                     @if($isMultiMode)
                                         @click="$wire.toggleWebsiteSelection({{ $site->id }})"
                                     @else
                                         @click="$wire.selectWebsite({{ $site->id }}); open = false; search = '';"
                                     @endif
                                     class="px-3 py-2.5 rounded-lg text-sm cursor-pointer hover:bg-indigo-50 dark:hover:bg-indigo-500/10 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors flex items-center gap-2.5 w-full text-left {{ $isSelectedOpt ? 'bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-700 dark:text-slate-300' }}">
                                    @if($isMultiMode)
                                        <input wire:loading.remove wire:target="toggleWebsiteSelection({{ $site->id }})" type="checkbox" @checked($isSelectedOpt) class="w-4 h-4 rounded border-slate-300 text-[#135266] focus:ring-[#135266] pointer-events-none shrink-0" />
                                        <svg wire:loading wire:target="toggleWebsiteSelection({{ $site->id }})" class="w-4 h-4 animate-spin text-[#135266] shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    @endif
                                    <span class="truncate block w-full">{{ $siteName }}</span>
                                </div>
                            @empty
                                <div class="px-3 py-2.5 text-sm text-slate-500 text-center">No websites found</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- AI Marketing Reports (Hidden by default, enable via $showAiMarketingReport = true in component) --}}
    @if($showAiMarketingReport)
    {{-- AI Marketing Prompt Bar --}}
    {{-- AI Marketing Filter Bar --}}
    <div class="mb-6 bg-white/70 dark:bg-slate-900/60 backdrop-blur-md border border-slate-200/70 dark:border-slate-800/70 rounded-2xl p-5 shadow-xs relative transition-all">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-3.5">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-100 dark:border-indigo-500/20 shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight">AI Executive Marketing Report</h2>
                        <span class="px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider rounded-md bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-500/20">OpenAI Telemetry</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Ask AI to generate a complete visual HTML marketing report for any client, website, platform, and date range (e.g. "90-days Google Ads for Christine").</p>
                </div>
            </div>

            @if($clientId && $websiteId)
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" wire:click="resetSelection()" title="Reset Filters" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/20 border border-transparent hover:border-rose-200/50 dark:hover:border-rose-900/30 transition-all cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Reset All</span>
                    </button>
                </div>
            @endif
        </div>

        {{-- Prompt Input Form --}}
        <form wire:submit.prevent="generateAiReport" class="relative">
            <div class="flex items-center bg-white dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700 rounded-2xl p-1.5 shadow-xs focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition-all">
                <div class="pl-3 pr-1 text-slate-400 dark:text-slate-500 shrink-0">
                    <svg class="w-5 h-5 text-indigo-500 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                    </svg>
                </div>
                <input 
                    type="text" 
                    wire:model="aiPrompt" 
                    placeholder="e.g. Create a 90-days Google Ads report for Christine or last 30 days GA4..." 
                    class="w-full py-2 px-3 bg-transparent text-sm font-semibold text-slate-800 dark:text-slate-100 placeholder:text-slate-400 placeholder:font-normal border-0 focus:border-0 outline-none focus:outline-none ring-0 focus:ring-0 focus:ring-offset-0 shadow-none focus:shadow-none"
                    style="outline: none !important; box-shadow: none !important; border: none !important;"
                    :disabled="$isGeneratingAiReport"
                />
                @if(!empty($aiPrompt))
                    <button type="button" wire:click="$set('aiPrompt', '')" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 mr-1 transition-colors cursor-pointer shrink-0" title="Clear prompt">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                @endif
                <div class="shrink-0">
                    <button 
                        type="submit" 
                        wire:loading.attr="disabled"
                        class="h-10 min-w-[150px] px-5 bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white rounded-xl text-xs font-bold transition-all shadow-xs hover:shadow active:scale-95 disabled:cursor-wait disabled:bg-indigo-600 dark:disabled:bg-indigo-500 cursor-pointer inline-flex items-center justify-center gap-2"
                    >
                        <span wire:loading.remove wire:target="generateAiReport" class="inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                            <span>Generate Report</span>
                        </span>
                        <span wire:loading wire:target="generateAiReport" class="inline-flex items-center gap-2">
                            <svg class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span>Generating...</span>
                        </span>
                    </button>
                </div>
            </div>
        </form>

        {{-- Error Banner --}}
        @if($aiError)
            <div class="mt-3 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200/80 dark:border-rose-900/40 text-rose-700 dark:text-rose-300 text-xs font-semibold flex items-start justify-between gap-3 shadow-2xs">
                <div class="flex items-start gap-2.5 min-w-0">
                    <div class="w-6 h-6 rounded-lg bg-rose-100 dark:bg-rose-900/50 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <span class="leading-relaxed break-words">{{ $aiError }}</span>
                </div>
                <button type="button" wire:click="$set('aiError', '')" class="text-rose-400 hover:text-rose-600 transition-colors p-1 cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        {{-- Active Filter Pills --}}
        @if(!$aiError && $clientId && $websiteId && $activeTab && $dateFrom && $dateTo)
            <div class="mt-3.5 pt-3 border-t border-slate-200/60 dark:border-slate-800/60 flex items-center gap-2 flex-wrap text-xs">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-slate-500 mr-1">Active View:</span>
                
                {{-- Client Pill --}}
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold text-xs border border-slate-200/80 dark:border-slate-700">
                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                    {{ collect($clients)->firstWhere('id', $clientId)?->user?->name ?? 'Client' }}
                </span>

                {{-- Website Pill --}}
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold text-xs border border-slate-200/80 dark:border-slate-700">
                    <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>
                    {{ collect($websites)->firstWhere('id', $websiteId)?->site_name ?? 'Website' }}
                </span>

                {{-- Platform Pill --}}
                @php
                    $platformPills = [
                        'overview' => ['name' => 'Overview Dashboard', 'class' => 'bg-indigo-50 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-300 border-indigo-200/60 dark:border-indigo-800/40'],
                        'gads'     => ['name' => 'Google Ads', 'class' => 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 border-emerald-200/60 dark:border-emerald-800/40'],
                        'ga4'      => ['name' => 'Google Analytics 4', 'class' => 'bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-300 border-amber-200/60 dark:border-amber-800/40'],
                        'gsc'       => ['name' => 'Search Console', 'class' => 'bg-blue-50 dark:bg-blue-950/30 text-blue-700 dark:text-blue-300 border-blue-200/60 dark:border-blue-800/40'],
                        'facebook'  => ['name' => 'Facebook', 'class' => 'bg-indigo-50 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-300 border-indigo-200/60 dark:border-indigo-800/40'],
                        'instagram' => ['name' => 'Instagram', 'class' => 'bg-pink-50 dark:bg-pink-950/30 text-pink-700 dark:text-pink-300 border-pink-200/60 dark:border-pink-800/40'],
                        'linkedin' => ['name' => 'LinkedIn', 'class' => 'bg-sky-50 dark:bg-sky-950/30 text-sky-700 dark:text-sky-300 border-sky-200/60 dark:border-sky-800/40'],
                        'youtube'  => ['name' => 'YouTube', 'class' => 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 border-rose-200/60 dark:border-rose-800/40'],
                        'keyword'  => ['name' => 'Keyword.com', 'class' => 'bg-violet-50 dark:bg-violet-950/30 text-violet-700 dark:text-violet-300 border-violet-200/60 dark:border-violet-800/40'],
                        'gbp'      => ['name' => 'Business Profile', 'class' => 'bg-blue-50 dark:bg-blue-950/30 text-blue-700 dark:text-blue-300 border-blue-200/60 dark:border-blue-800/40'],
                        'gtm'      => ['name' => 'Tag Manager', 'class' => 'bg-teal-50 dark:bg-teal-950/30 text-teal-700 dark:text-teal-300 border-teal-200/60 dark:border-teal-800/40'],
                    ];
                    $currentPill = $platformPills[$activeTab] ?? ['name' => strtoupper($activeTab), 'class' => 'bg-indigo-50 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-300 border-indigo-200/60 dark:border-indigo-800/40'];
                @endphp
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg {{ $currentPill['class'] }} font-extrabold uppercase text-xs border">
                    {{ $currentPill['name'] }}
                </span>

                {{-- Date Range Pill --}}
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-indigo-50/70 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-300 font-bold text-xs border border-indigo-200/60 dark:border-indigo-800/40">
                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    {{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} – {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }} ({{ \Carbon\Carbon::parse($dateFrom)->diffInDays(\Carbon\Carbon::parse($dateTo)) + 1 }} Days)
                </span>
            </div>
        @endif
    </div>    {{-- Print Styles --}}
    <style>
        @media print {
            nav, header, .no-print, button, form, .breadcrumbs, [role="navigation"] {
                display: none !important;
            }
            body, main {
                background: #fff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .ai-report-content {
                width: 100% !important;
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>

    {{-- AI GENERATED HTML REPORT SECTION --}}
    {{-- 1. Loading Skeleton for AI Report Generation --}}
    <div wire:loading wire:target="generateAiReport" class="mb-6 w-full">
        <div class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-md border border-indigo-100 dark:border-indigo-900/40 rounded-2xl p-6 sm:p-8 shadow-sm">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-12 h-12 rounded-2xl bg-indigo-600/10 dark:bg-indigo-400/10 flex items-center justify-center text-indigo-600 dark:text-indigo-400 animate-pulse shrink-0">
                    <svg class="w-6 h-6 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <span>AI Intelligence Engine is Generating Report...</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border border-indigo-200/60 dark:border-indigo-800/40">OpenAI Telemetry</span>
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Reading JSON metrics, analyzing channel performance, and composing custom executive HTML...</p>
                </div>
            </div>

            <div class="space-y-4 animate-pulse">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @for($i = 0; $i < 4; $i++)
                        <div class="p-5 rounded-xl bg-slate-50/80 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 space-y-2">
                            <div class="h-3 bg-slate-200 dark:bg-slate-700 rounded w-1/3"></div>
                            <div class="h-7 bg-slate-200 dark:bg-slate-700 rounded w-2/3"></div>
                            <div class="h-2 bg-slate-100 dark:bg-slate-800 rounded w-1/2"></div>
                        </div>
                    @endfor
                </div>
                <div class="h-32 rounded-xl bg-slate-50/80 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800"></div>
            </div>
        </div>
    </div>

    {{-- 2. Display Generated AI HTML Report --}}
    @if($showAiHtmlReport && (!empty($aiGeneratedHtml) || !empty($aiReportsByPlatform[$activeAiTab])))
        <div wire:loading.remove wire:target="generateAiReport" class="mb-8 space-y-3">
            
            {{-- Multiple AI Platform Tabs --}}
            @if(count($aiTabs) > 1)
                @php
                    $platformMeta = [
                        'gads'     => ['title' => 'Google Ads', 'color' => 'emerald'],
                        'ga4'      => ['title' => 'Google Analytics 4', 'color' => 'amber'],
                        'gsc'      => ['title' => 'Search Console', 'color' => 'blue'],
                        'facebook' => ['title' => 'Facebook', 'color' => 'indigo'],
                        'linkedin' => ['title' => 'LinkedIn', 'color' => 'sky'],
                        'youtube'  => ['title' => 'YouTube', 'color' => 'rose'],
                        'keyword'  => ['title' => 'Keyword.com', 'color' => 'purple'],
                        'gbp'      => ['title' => 'Business Profile', 'color' => 'blue'],
                        'gtm'      => ['title' => 'Tag Manager', 'color' => 'teal'],
                    ];
                @endphp
                <div class="no-print bg-white/70 dark:bg-slate-900/60 backdrop-blur-md border border-slate-200/70 dark:border-slate-800/70 rounded-2xl p-2.5 shadow-2xs">
                    <div class="flex items-center justify-between gap-3 px-2 pt-0.5 pb-2 border-b border-slate-100 dark:border-slate-800/60 mb-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                AI Channel Reports ({{ count($aiTabs) }} Platforms)
                            </span>
                        </div>
                        <span class="text-[11px] text-slate-400 font-medium hidden sm:inline">
                            Click any platform tab to view its dedicated AI analysis
                        </span>
                    </div>

                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                        @foreach($aiTabs as $tabKey)
                            @php
                                $isActive = ($activeAiTab === $tabKey);
                                $isCached = !empty($aiReportsByPlatform[$tabKey]);
                                $meta = $platformMeta[$tabKey] ?? ['title' => strtoupper($tabKey), 'color' => 'indigo'];
                            @endphp
                            <button 
                                type="button" 
                                wire:click="switchAiTab('{{ $tabKey }}')" 
                                wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer shrink-0 border {{ $isActive ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25 border-indigo-600 font-black' : 'bg-slate-50/80 hover:bg-slate-100 dark:bg-slate-800/60 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200/70 dark:border-slate-700/70 hover:border-slate-300' }}"
                            >
                                {{-- Tab Platform Icon --}}
                                @if($tabKey === 'gads')
                                    <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-emerald-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" /><path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" /></svg>
                                @elseif($tabKey === 'ga4')
                                    <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-amber-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                                @elseif($tabKey === 'gsc')
                                    <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-blue-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                @elseif($tabKey === 'facebook')
                                    <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-blue-600' }} fill-current shrink-0" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                @elseif($tabKey === 'linkedin')
                                    <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-sky-500' }} fill-current shrink-0" viewBox="0 0 24 24"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg>
                                @elseif($tabKey === 'youtube')
                                    <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-rose-500' }} fill-current shrink-0" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                                @elseif($tabKey === 'keyword')
                                    <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-purple-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>
                                @elseif($tabKey === 'gbp')
                                    <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-blue-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 012 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                @elseif($tabKey === 'gtm')
                                    <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-teal-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" /></svg>
                                @else
                                    <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-indigo-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                                @endif

                                <span>{{ $meta['title'] }}</span>

                                {{-- Cached Status Indicator --}}
                                @if($isCached)
                                    <span class="w-2 h-2 rounded-full {{ $isActive ? 'bg-emerald-300' : 'bg-emerald-500' }}" title="Report ready"></span>
                                @else
                                    <span class="w-2 h-2 rounded-full {{ $isActive ? 'bg-indigo-300' : 'bg-slate-300 dark:bg-slate-600' }}" title="Click to generate"></span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Action & Control Toolbar --}}
            <div class="no-print flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white/70 dark:bg-slate-900/60 backdrop-blur-md border border-slate-200/70 dark:border-slate-800/70 rounded-2xl px-5 py-3 shadow-2xs">
                @php
                    $platformTitles = [
                        'gads'     => 'Google Ads',
                        'ga4'      => 'Google Analytics 4',
                        'gsc'      => 'Search Console',
                        'facebook' => 'Facebook',
                        'linkedin' => 'LinkedIn',
                        'youtube'  => 'YouTube',
                        'keyword'  => 'Keyword.com',
                        'gbp'      => 'Business Profile',
                        'gtm'      => 'Tag Manager',
                    ];
                    $currentPlatformName = $platformTitles[$activeAiTab] ?? strtoupper($activeAiTab ?? 'Executive');
                @endphp
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-xs font-black tracking-tight text-slate-800 dark:text-slate-200 uppercase">
                        AI-Generated {{ $currentPlatformName }} Executive Report
                    </span>
                    <span class="text-slate-300 dark:text-slate-700">•</span>
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Built from raw JSON telemetry files</span>
                </div>
                
                <div class="flex items-center gap-2 flex-wrap w-full sm:w-auto justify-end">
                    {{-- Print / Export PDF --}}
                    <button 
                        type="button" 
                        onclick="window.print()" 
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/40 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 border border-indigo-200/60 dark:border-indigo-800/40 transition-all cursor-pointer shadow-2xs"
                        title="Print or save as PDF"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Print Report</span>
                    </button>

                    {{-- Close / Dismiss AI Report --}}
                    <button 
                        type="button" 
                        wire:click="closeAiHtmlReport" 
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-500 hover:text-rose-600 dark:text-slate-400 dark:hover:text-rose-400 bg-slate-50 hover:bg-rose-50 dark:bg-slate-800 dark:hover:bg-rose-950/20 border border-slate-200 dark:border-slate-700 hover:border-rose-200 dark:hover:border-rose-900/30 transition-all cursor-pointer shadow-2xs"
                        title="Dismiss AI report"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span>Dismiss</span>
                    </button>
                </div>
            </div>

            {{-- Dedicated Tab Switch Loading Skeleton --}}
            <div wire:loading wire:target="switchAiTab" class="w-full">
                <div class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-md border border-indigo-100 dark:border-indigo-900/40 rounded-2xl p-6 sm:p-8 shadow-sm">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-10 h-10 rounded-xl bg-indigo-600/10 dark:bg-indigo-400/10 flex items-center justify-center text-indigo-600 dark:text-indigo-400 animate-pulse shrink-0">
                            <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                <span>Generating Dedicated AI Report for this Platform...</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border border-indigo-200/60 dark:border-indigo-800/40">OpenAI Telemetry</span>
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Fetching platform metrics from JSON telemetry and creating custom visual charts...</p>
                        </div>
                    </div>
                    <div class="space-y-3 animate-pulse">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="h-20 rounded-xl bg-slate-100 dark:bg-slate-800"></div>
                            <div class="h-20 rounded-xl bg-slate-100 dark:bg-slate-800"></div>
                            <div class="h-20 rounded-xl bg-slate-100 dark:bg-slate-800"></div>
                            <div class="h-20 rounded-xl bg-slate-100 dark:bg-slate-800"></div>
                        </div>
                        <div class="h-40 rounded-xl bg-slate-100 dark:bg-slate-800"></div>
                    </div>
                </div>
            </div>

            {{-- Pure AI Generated HTML Output --}}
            <div wire:loading.remove wire:target="switchAiTab" class="ai-report-content">
                {!! $aiReportsByPlatform[$activeAiTab] ?? $aiGeneratedHtml !!}
            </div>
        </div>
    @elseif(!$isGeneratingAiReport)
        {{-- When No AI Report is Active Yet --}}
        @if($websiteId)
            @php 
                $activeSite = collect($websites)->firstWhere('id', $websiteId);
                $activeClient = collect($clients)->firstWhere('id', $clientId);
            @endphp
            <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-10 text-center shadow-xs">
                <div class="w-14 h-14 bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-indigo-100 dark:border-indigo-900/30">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-1">
                    {{ $activeSite->site_name ?? 'Website' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto mb-5">
                    Client: <strong class="text-slate-700 dark:text-slate-300">{{ $activeClient?->user?->name ?? 'Client' }}</strong> • Telemetry is ready. Click below or enter a custom prompt above to generate the full AI HTML executive report.
                </p>
                <button 
                    type="button" 
                    wire:click="generateAiReport" 
                    class="inline-flex items-center gap-2 px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition-all shadow-xs hover:shadow active:scale-95 cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    <span>Generate AI Executive Report</span>
                </button>
            </div>
        @elseif($clientId)
            <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-12 text-center shadow-xs">
                <div class="w-16 h-16 bg-slate-100 dark:bg-slate-800 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                    </svg>
                </div>
                <h3 class="text-base font-medium text-slate-900 dark:text-white mb-2">Select a Website</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Choose a website from the dropdown above or enter any prompt to generate the AI report.</p>
            </div>
        @else
            <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-12 text-center shadow-xs">
                <div class="w-16 h-16 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-2">Ready to Generate AI Marketing Report</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">Select a client and website above, or type any prompt (e.g. "Create a 90-days Google Ads report for Christine") to instantly generate the AI report.</p>
            </div>
        @endif
    @endif
    @else
        {{-- Skeleton Loader when selecting Client or Website before website reports load --}}
        <div wire:loading wire:target="selectClient, selectWebsite, clientId, websiteId" class="w-full font-sans pb-8 animate-pulse mt-2 relative">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5 gap-5 mb-6 relative">
                @for($i = 0; $i < 5; $i++)
                    <div class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-sm rounded-2xl border border-slate-100 dark:border-slate-800 p-5 shadow-sm h-32 flex flex-col justify-center">
                        <div class="flex items-start gap-4 mb-2">
                            <div class="w-12 h-12 rounded-full bg-slate-200/60 dark:bg-slate-800/60 shrink-0"></div>
                            <div class="flex-1 space-y-2 py-1">
                                <div class="h-3 bg-slate-200/80 dark:bg-slate-700/80 rounded w-1/2"></div>
                                <div class="h-8 bg-slate-200/80 dark:bg-slate-700/80 rounded w-3/4"></div>
                            </div>
                        </div>
                        <div class="mt-2 h-3 bg-slate-100 dark:bg-slate-800/50 rounded w-2/3"></div>
                    </div>
                @endfor
            </div>
            <div class="bg-white/80 dark:bg-slate-900/80 rounded-2xl border border-slate-100 dark:border-slate-800 p-6 shadow-sm h-64 flex flex-col justify-center items-center">
                <div class="w-10 h-10 rounded-full border-2 border-indigo-600 border-t-transparent animate-spin mb-3"></div>
                <div class="h-3.5 bg-slate-200/80 dark:bg-slate-700/80 rounded w-48 mb-2"></div>
                <div class="h-3 bg-slate-100 dark:bg-slate-800/60 rounded w-64"></div>
            </div>
        </div>

        <div wire:loading.remove wire:target="selectClient, selectWebsite, clientId, websiteId">
        {{-- Standard Marketing Integration Tabs & Reports --}}
        @if($websiteId)
            @if($integrations->isEmpty())
                <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-12 text-center shadow-sm">
                    <div class="w-16 h-16 bg-slate-100 dark:bg-slate-800 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-medium text-slate-900 dark:text-white mb-2">No Integrations Connected</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400">This website doesn't have any connected marketing integrations yet.</p>
                </div>
            @else
                {{-- Integrations Tabs (Flat List) --}}
                @php
                    $connectedTypes = $integrations->pluck('integration_type')->toArray();
                    $allTabs = [
                        'ga4' => ['connected' => in_array('ga4', $connectedTypes), 'label' => 'Google Analytics 4'],
                        'gsc' => ['connected' => in_array('gsc', $connectedTypes), 'label' => 'Search Console'],
                        'keyword' => ['connected' => in_array('keyword', $connectedTypes), 'label' => 'Keyword.com'],
                        'gads' => ['connected' => in_array('gads', $connectedTypes), 'label' => 'Google Ads'],
                        'meta_ads' => ['connected' => in_array('meta_ads', $connectedTypes), 'label' => 'Meta Ads'],
                        'facebook' => ['connected' => in_array('facebook', $connectedTypes), 'label' => 'Facebook'],
                        'instagram' => ['connected' => in_array('instagram', $connectedTypes), 'label' => 'Instagram'],
                        'linkedin' => ['connected' => in_array('linkedin', $connectedTypes), 'label' => 'LinkedIn'],
                        'youtube' => ['connected' => in_array('youtube', $connectedTypes), 'label' => 'YouTube'],
                        'gbp' => ['connected' => in_array('gbp', $connectedTypes), 'label' => 'Business Profile'],
                        'gtm' => ['connected' => in_array('gtm', $connectedTypes), 'label' => 'Tag Manager'],
                    ];
                    $connectedTabs = array_filter($allTabs, fn($t) => !empty($t['connected']));
                @endphp

                <div class="mb-6 bg-slate-100/80 dark:bg-slate-900/50 p-2 rounded-2xl overflow-x-auto no-scrollbar border border-slate-200/50 dark:border-slate-800/50">
                    <nav x-data class="flex items-center gap-2 min-w-max py-0.5" aria-label="Tabs">
                        {{-- 1. Overview Dashboard Tab (Always first) --}}
                        <button type="button" 
                           x-on:click="
                               $wire.activeTab = 'overview';
                               let u = new URL(window.location.href); 
                               u.searchParams.delete('compareDateFrom'); 
                               u.searchParams.delete('compareDateTo'); 
                               window.history.replaceState({}, '', u.toString());
                               $wire.switchTab('overview');
                           "
                           :class="$wire.activeTab === 'overview' ? 'bg-[#135266] text-white border-[#135266] shadow-sm font-extrabold cursor-default pointer-events-none' : 'bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border-slate-200/80 dark:border-slate-700 cursor-pointer'"
                           class="py-2 px-3.5 rounded-xl font-bold text-xs sm:text-sm whitespace-nowrap transition-all duration-150 flex items-center gap-2 shrink-0 border">
                            <svg class="w-4 h-4" :class="$wire.activeTab === 'overview' ? 'text-white' : 'text-indigo-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                            <span>Overview Dashboard</span>
                        </button>

                        {{-- Flat Connected Integration Tabs --}}
                        @foreach($connectedTabs as $intgId => $tItem)
                            <button type="button" 
                               x-on:click="
                                   $wire.activeTab = '{{ $intgId }}';
                                   let u = new URL(window.location.href); 
                                   u.searchParams.delete('compareDateFrom'); 
                                   u.searchParams.delete('compareDateTo'); 
                                   window.history.replaceState({}, '', u.toString());
                                   $wire.switchTab('{{ $intgId }}');
                               "
                               :class="$wire.activeTab === '{{ $intgId }}' ? 'bg-[#135266] text-white border-[#135266] shadow-sm font-extrabold cursor-default pointer-events-none' : 'bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border-slate-200/80 dark:border-slate-700 cursor-pointer'"
                               class="py-2 px-3.5 rounded-xl font-bold text-xs sm:text-sm whitespace-nowrap transition-all duration-150 flex items-center gap-2 shrink-0 border">
                                
                                {{-- Icon mapping --}}
                                @if($intgId === 'ga4')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'text-white' : 'text-amber-500'" viewBox="0 0 24 24" fill="currentColor"><path d="M22 20.5H2v-2h20v2zM5.5 17.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm6-5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm6-5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z"/><path d="M5.5 16V4M11.5 16V9M17.5 16V13" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                                @elseif($intgId === 'gsc')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'text-white' : 'text-blue-500'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                                @elseif($intgId === 'gads')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'text-white' : 'text-teal-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                @elseif($intgId === 'facebook')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'fill-white' : 'fill-blue-600'" viewBox="0 0 24 24"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/></svg>
                                @elseif($intgId === 'instagram')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'fill-white' : 'fill-pink-600'" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                @elseif($intgId === 'meta_ads')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'text-white' : 'text-blue-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" /></svg>
                                @elseif($intgId === 'linkedin')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'fill-white' : 'fill-sky-600'" viewBox="0 0 24 24"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                                @elseif($intgId === 'youtube')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'fill-white' : 'fill-red-500'" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                                @elseif($intgId === 'keyword')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'text-white' : 'text-purple-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>
                                @elseif($intgId === 'gbp')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'text-white' : 'text-blue-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                @elseif($intgId === 'gtm')
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'text-white' : 'text-indigo-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" /></svg>
                                @else
                                    <svg class="w-4 h-4 shrink-0" :class="$wire.activeTab === '{{ $intgId }}' ? 'text-white' : 'text-indigo-500'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                                @endif
                                <span>{{ $tItem['label'] }}</span>
                            </button>
                        @endforeach
                    </nav>
                </div>

                {{-- Multi-Site Checkboxes (shown only when 2+ client websites have this integration connected) --}}
                @if(!in_array($activeTab, ['overview', 'seo', 'social', 'local_grid']) && !empty($connectedWebsitesForActiveIntegration) && count($connectedWebsitesForActiveIntegration) > 1)
                    @php
                        $selectedCount = count($selectedWebsiteIds ?? []);
                        $totalConnectedCount = count($connectedWebsitesForActiveIntegration);
                        $allChecked = $selectedCount === $totalConnectedCount;
                    @endphp
                    <div class="mb-4 p-3 rounded-2xl bg-white/95 dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-xs flex flex-wrap items-center gap-2">
                        <div class="flex items-center gap-2 mr-1">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                Properties ({{ $selectedCount }}/{{ $totalConnectedCount }})
                            </span>
                            <button type="button"
                                    wire:click="selectAllConnectedWebsites"
                                    wire:loading.attr="disabled"
                                    wire:target="selectAllConnectedWebsites"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[10px] font-bold border transition cursor-pointer {{ $allChecked ? 'bg-[#135266] text-white border-[#135266]' : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100' }}">
                                <svg wire:loading wire:target="selectAllConnectedWebsites" class="w-3 h-3 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                <span>{{ $allChecked ? 'Single Site' : 'Select All' }}</span>
                            </button>
                        </div>
                        @foreach($connectedWebsitesForActiveIntegration as $cw)
                            @php
                                $isChecked = in_array((int) $cw->id, array_map('intval', $selectedWebsiteIds ?? []), true);
                                $isLastChecked = $isChecked && $selectedCount <= 1;
                            @endphp
                            <label wire:key="ms-crm-site-chk-{{ $cw->id }}-{{ $isChecked ? '1' : '0' }}-{{ $isLastChecked ? 'locked' : 'free' }}"
                                   @if($isLastChecked) title="At least one property must remain selected" @endif
                                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold transition select-none {{ $isLastChecked ? 'cursor-not-allowed' : 'cursor-pointer' }} {{ $isChecked ? 'bg-[#135266]/10 dark:bg-teal-950/40 border-[#135266]/40 text-[#135266] dark:text-[#5eead4]' : 'bg-slate-50/70 dark:bg-slate-800/40 border-slate-200/80 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-slate-300' }}">
                                <input wire:loading.remove wire:target="toggleWebsiteSelection({{ $cw->id }})" type="checkbox"
                                       @if(!$isLastChecked) wire:click="toggleWebsiteSelection({{ $cw->id }})" @endif
                                       @checked($isChecked)
                                       @disabled($isLastChecked)
                                       class="w-3.5 h-3.5 rounded border-slate-300 text-[#135266] focus:ring-[#135266] {{ $isLastChecked ? 'cursor-not-allowed opacity-80' : 'cursor-pointer' }}" />
                                <svg wire:loading wire:target="toggleWebsiteSelection({{ $cw->id }})" class="w-3.5 h-3.5 animate-spin text-[#135266] shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                <span>{{ $cw->site_name }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif
                {{-- Selected Integration Report / Overview Body --}}
                <div class="relative min-h-[400px]">
                    {{-- Skeleton Loader --}}
                    <div wire:loading wire:target="selectClient, selectWebsite, switchTab, resetSelection, clientId, websiteId" class="w-full font-sans pb-8 animate-pulse mt-2 relative">
                        <div class="w-full h-full p-6">
                            <!-- Skeleton cards -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5 gap-5 mb-6 relative" style="z-index: 10;">
                                @for($i = 0; $i < 5; $i++)
                                    <div class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-sm rounded-2xl border border-slate-100 dark:border-slate-800 p-5 shadow-sm h-32 flex flex-col justify-center">
                                        <div class="flex items-start gap-4 mb-2">
                                            <div class="w-12 h-12 rounded-full bg-slate-200/60 dark:bg-slate-800/60 shrink-0"></div>
                                            <div class="flex-1 space-y-2 py-1">
                                                <div class="h-3 bg-slate-200/80 dark:bg-slate-700/80 rounded w-1/2"></div>
                                                <div class="h-8 bg-slate-200/80 dark:bg-slate-700/80 rounded w-3/4"></div>
                                            </div>
                                        </div>
                                        <div class="mt-2 h-3 bg-slate-100 dark:bg-slate-800/50 rounded w-2/3"></div>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>

                    <div wire:loading.remove wire:target="selectClient, selectWebsite, switchTab, resetSelection, clientId, websiteId" class="animate-fadeIn" wire:key="tab-container-{{ $activeTab }}">
                        @if($activeTab === 'overview')
                            @php
                                $connectedTypes = $integrations->pluck('integration_type')->toArray();
                                $isGa4Connected = in_array('ga4', $connectedTypes);
                                $isGscConnected = in_array('gsc', $connectedTypes);
                                $isYoutubeConnected = in_array('youtube', $connectedTypes);
                                $isKeywordConnected = in_array('keyword', $connectedTypes);
                                $isGbpConnected = in_array('gbp', $connectedTypes);
                                $isGadsConnected = in_array('gads', $connectedTypes);
                                $isGtmConnected = in_array('gtm', $connectedTypes);
                                $isFacebookConnected = in_array('facebook', $connectedTypes);
                                $isInstagramConnected = in_array('instagram', $connectedTypes);
                                $isMetaAdsConnected = in_array('meta_ads', $connectedTypes);
                                $isLinkedinConnected = in_array('linkedin', $connectedTypes);

                                $daysDiff = 30;
                                if (!empty($dateFrom) && !empty($dateTo)) {
                                    try {
                                        $d1 = \Carbon\Carbon::parse($dateFrom);
                                        $d2 = \Carbon\Carbon::parse($dateTo);
                                        $daysDiff = $d1->diffInDays($d2) + 1;
                                    } catch (\Exception $e) {}
                                }

                                $getDelta = function($curr, $prev) {
                                    $c = (float)$curr;
                                    $p = (float)$prev;
                                    if ($p == 0) return ['val' => ($c > 0 ? '100%' : '0%'), 'trend' => ($c > 0 ? 'up' : 'flat')];
                                    $diff = $c - $p;
                                    if ($diff == 0) return ['val' => '0%', 'trend' => 'flat'];
                                    $trend = $diff > 0 ? 'up' : 'down';
                                    $pct = round((abs($diff) / $p) * 100);
                                    return ['val' => $pct . '%', 'trend' => $trend];
                                };
                            @endphp

                            <div class="space-y-6" wire:key="overview-dashboard-container-{{ $websiteId }}">
                                {{-- Overview Toolbar: Preview & Send Full Report only (no calendar) --}}
                                @php
                                    $currClient = collect($clients)->firstWhere('id', $clientId) ?? \App\Modules\CRM\Clients\Models\Client::with('user')->find($clientId);
                                    $currWebsite = collect($websites)->firstWhere('id', $websiteId) ?? \App\Modules\CRM\Websites\Models\Website::find($websiteId);
                                @endphp
                                <div class="flex items-center justify-end gap-3 mb-2" wire:key="overview-toolbar-{{ $websiteId }}">
                                    @include('partials.marketing-report-send-modal', ['client' => $currClient, 'website' => $currWebsite, 'integration' => 'overview'])
                                </div>

                                {{-- 1. Google Analytics 4 --}}
                                @if($isGa4Connected)
                                    @php
                                        $ga4Base = $ga4Data ?? [];
                                        $ga4Summary = $ga4Base['overall_summary'] ?? [];
                                        $ga4ActiveUsers = $ga4Summary['active_users'] ?? 0;
                                        $ga4NewUsers = $ga4Summary['new_users'] ?? round($ga4ActiveUsers * 0.71);
                                        $ga4ReturningUsers = $ga4Summary['returning_users'] ?? ($ga4ActiveUsers - $ga4NewUsers);
                                        $ga4AvgDuration = $ga4Summary['avg_session_duration'] ?? '0m 0s';
                                        
                                        $ga4EventsCount = 0;
                                        if (!empty($ga4Base['events_report'])) {
                                            foreach ($ga4Base['events_report'] as $eventName => $channels) {
                                                $ga4EventsCount += array_sum(array_column($channels, 'count'));
                                            }
                                        } elseif (!empty($ga4Base['key_events'])) {
                                            $ga4EventsCount = array_sum(array_column($ga4Base['key_events'], 'event_count'));
                                        }

                                        $ga4Comp = $ga4Base['compare_data'] ?? $ga4Base['default_compare_data'] ?? [];
                                        $ga4CompSummary = $ga4Comp['overall_summary'] ?? [];
                                        $hasGa4Comp = !empty($ga4CompSummary);
                                        $compGa4Users = $ga4CompSummary['active_users'] ?? 0;
                                        $compGa4New = $ga4CompSummary['new_users'] ?? round($compGa4Users * 0.71);
                                        $compGa4Ret = $compGa4Users - $compGa4New;
                                        
                                        $durParts = explode('m', str_replace('s', '', $ga4AvgDuration));
                                        $currDurSecs = (isset($durParts[1])) ? ((int)$durParts[0]*60 + (int)trim($durParts[1])) : 0;
                                        $compDurParts = explode('m', str_replace('s', '', $ga4CompSummary['avg_session_duration'] ?? '0m 0s'));
                                        $compDurSecs = (isset($compDurParts[1])) ? ((int)$compDurParts[0]*60 + (int)trim($compDurParts[1])) : 0;

                                        $compGa4Events = 0;
                                        if (!empty($ga4Comp['events_report'])) {
                                            foreach ($ga4Comp['events_report'] as $eventName => $channels) {
                                                $compGa4Events += array_sum(array_column($channels, 'count'));
                                            }
                                        }
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-ga4">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                                                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M22 20.5H2v-2h20v2zM5.5 17.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm6-5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm6-5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z"/><path d="M5.5 16V4M11.5 16V9M17.5 16V13" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">Google Analytics 4</h3>
                                                    <span class="text-xs text-slate-400">Website Traffic & Engagement</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('ga4')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Users</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($ga4ActiveUsers) }}</div>
                                                @if($hasGa4Comp)
                                                    @php $d = $getDelta($ga4ActiveUsers, $compGa4Users); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">New Users</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($ga4NewUsers) }}</div>
                                                @if($hasGa4Comp)
                                                    @php $d = $getDelta($ga4NewUsers, $compGa4New); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Returning Users</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($ga4ReturningUsers) }}</div>
                                                @if($hasGa4Comp)
                                                    @php $d = $getDelta($ga4ReturningUsers, $compGa4Ret); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Engagement Time</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ $ga4AvgDuration }}</div>
                                                @if($hasGa4Comp)
                                                    @php $d = $getDelta($currDurSecs, $compDurSecs); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Key Events</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($ga4EventsCount) }}</div>
                                                @if($hasGa4Comp)
                                                    @php $d = $getDelta($ga4EventsCount, $compGa4Events); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 2. Google Search Console --}}
                                @if($isGscConnected)
                                    @php
                                        $gscBase = $gscData ?? [];
                                        $gscSum = $gscBase['summary'] ?? [];
                                        $gscClicks = $gscSum['clicks'] ?? 0;
                                        $gscImpr = $gscSum['impressions'] ?? 0;
                                        $gscCtr = $gscSum['ctr'] ?? 0;
                                        $gscPos = $gscSum['position'] ?? 0;

                                        $gscComp = $gscBase['compare_data'] ?? [];
                                        $gscCompSum = $gscComp['summary'] ?? [];
                                        $hasGscComp = !empty($gscCompSum);
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-gsc">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                                                    <svg class="w-5 h-5 fill-none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">Search Console</h3>
                                                    <span class="text-xs text-slate-400">Organic Search Performance</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('gsc')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Clicks</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gscClicks) }}</div>
                                                @if($hasGscComp)
                                                    @php $d = $getDelta($gscClicks, $gscCompSum['clicks'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Impressions</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gscImpr) }}</div>
                                                @if($hasGscComp)
                                                    @php $d = $getDelta($gscImpr, $gscCompSum['impressions'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Avg. CTR</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ $gscCtr }}%</div>
                                                @if($hasGscComp)
                                                    @php $d = $getDelta($gscCtr, $gscCompSum['ctr'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Avg. Position</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ $gscPos }}</div>
                                                @if($hasGscComp)
                                                    @php 
                                                        $pDiff = (float)$gscPos - (float)($gscCompSum['position'] ?? 0);
                                                        $pTrend = $pDiff < 0 ? 'up' : ($pDiff > 0 ? 'down' : 'flat');
                                                        $pPct = ($gscCompSum['position'] ?? 0) > 0 ? round((abs($pDiff) / $gscCompSum['position']) * 100) : 0;
                                                    @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $pTrend === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($pTrend === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $pTrend === 'up' ? '↑' : ($pTrend === 'down' ? '↓' : '•') }} {{ $pPct }}%</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 3. Google Ads --}}
                                @if($isGadsConnected)
                                    @php
                                        $gadsBase = $gadsData ?? [];
                                        $gadsTraffic = $gadsBase['daily_traffic'] ?? [];
                                        $gadsClicks = 0; $gadsImpr = 0; $gadsCost = 0; $gadsConv = 0;
                                        foreach ($gadsTraffic as $gd) {
                                            $gadsClicks += (int)($gd['clicks'] ?? 0);
                                            $gadsImpr += (int)($gd['impressions'] ?? 0);
                                            $gadsCost += (float)($gd['cost'] ?? 0);
                                            $gadsConv += (float)($gd['conversions'] ?? 0);
                                        }
                                        $costPerConv = ($gadsConv > 0) ? ($gadsCost / $gadsConv) : 0;

                                        $gadsComp = $gadsBase['compare_data'] ?? [];
                                        $gadsCompTraffic = $gadsComp['daily_traffic'] ?? [];
                                        $hasGadsComp = !empty($gadsCompTraffic);
                                        $compGadsCost = 0; $compGadsClicks = 0; $compGadsConv = 0;
                                        foreach ($gadsCompTraffic as $gcd) {
                                            $compGadsClicks += (int)($gcd['clicks'] ?? 0);
                                            $compGadsCost += (float)($gcd['cost'] ?? 0);
                                            $compGadsConv += (float)($gcd['conversions'] ?? 0);
                                        }
                                        $compCostPerConv = ($compGadsConv > 0) ? ($compGadsCost / $compGadsConv) : 0;
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-gads">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-teal-50 dark:bg-teal-950/40 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">Google Ads</h3>
                                                    <span class="text-xs text-slate-400">Paid Campaigns & ROI</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('gads')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Spend</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">${{ number_format($gadsCost) }}</div>
                                                @if($hasGadsComp)
                                                    @php $d = $getDelta($gadsCost, $compGadsCost); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Clicks</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gadsClicks) }}</div>
                                                @if($hasGadsComp)
                                                    @php $d = $getDelta($gadsClicks, $compGadsClicks); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Conversions</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gadsConv) }}</div>
                                                @if($hasGadsComp)
                                                    @php $d = $getDelta($gadsConv, $compGadsConv); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Cost per conv.</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">${{ number_format($costPerConv, 2) }}</div>
                                                @if($hasGadsComp)
                                                    @php 
                                                        $cpcDiff = $costPerConv - $compCostPerConv;
                                                        $cpcTrend = $cpcDiff < 0 ? 'up' : ($cpcDiff > 0 ? 'down' : 'flat');
                                                        $cpcPct = $compCostPerConv > 0 ? round((abs($cpcDiff) / $compCostPerConv) * 100) : 0;
                                                    @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $cpcTrend === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($cpcTrend === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $cpcTrend === 'up' ? '↑' : ($cpcTrend === 'down' ? '↓' : '•') }} {{ $cpcPct }}%</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 4. Facebook --}}
                                @if($isFacebookConnected)
                                    @php
                                        $fbBase = $facebookData ?? [];
                                        $fbSum = $fbBase['summary'] ?? [];
                                        $fbFollowers = $fbSum['followers'] ?? 0;
                                        $fbReach = $fbSum['reach'] ?? 0;
                                        $fbViews = $fbSum['views'] ?? 0;
                                        $fbEngaged = $fbSum['engaged'] ?? 0;

                                        $fbComp = $fbBase['compare_data'] ?? [];
                                        $fbCompSum = $fbComp['summary'] ?? [];
                                        $hasFbComp = !empty($fbCompSum);
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-facebook">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-500 flex items-center justify-center">
                                                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">Facebook</h3>
                                                    <span class="text-xs text-slate-400">Page Reach &amp; Engagement</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('facebook')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Page Followers</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($fbFollowers) }}</div>
                                                @if($hasFbComp)
                                                    @php $d = $getDelta($fbFollowers, $fbCompSum['followers'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Reach</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($fbReach) }}</div>
                                                @if($hasFbComp)
                                                    @php $d = $getDelta($fbReach, $fbCompSum['reach'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Views</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($fbViews) }}</div>
                                                @if($hasFbComp)
                                                    @php $d = $getDelta($fbViews, $fbCompSum['views'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Engaged</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($fbEngaged) }}</div>
                                                @if($hasFbComp)
                                                    @php $d = $getDelta($fbEngaged, $fbCompSum['engaged'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 4a. Instagram --}}
                                @if($isInstagramConnected)
                                    @php
                                        $igBase = $instagramData ?? [];
                                        $igSum = $igBase['summary'] ?? [];
                                        $igFollowers = $igSum['followers'] ?? 0;
                                        $igReach = $igSum['reach'] ?? 0;
                                        $igViews = $igSum['views'] ?? 0;
                                        $igEngaged = $igSum['engaged'] ?? 0;
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-instagram">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-pink-50 dark:bg-pink-950/40 text-pink-600 dark:text-pink-400 flex items-center justify-center">
                                                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">Instagram</h3>
                                                    <span class="text-xs text-slate-400">Profile Reach &amp; Reels Engagement</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('instagram')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Followers</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($igFollowers) }}</div>
                                            </div>
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Reach</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($igReach) }}</div>
                                            </div>
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Views</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($igViews) }}</div>
                                            </div>
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Engaged</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($igEngaged) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 4b. Meta Ads --}}
                                @if($isMetaAdsConnected)
                                    @php
                                        $mBase = $metaAdsData ?? [];
                                        $mSum = $mBase['summary'] ?? [];
                                        $mSpend = $mSum['spend'] ?? $mSum['cost'] ?? 0;
                                        $mClicks = $mSum['clicks'] ?? 0;
                                        $mImpr = $mSum['impressions'] ?? 0;
                                        $mConv = $mSum['conversions'] ?? 0;

                                        $mComp = $mBase['compare_data'] ?? [];
                                        $mCompSum = $mComp['summary'] ?? [];
                                        $hasMComp = !empty($mCompSum);
                                        $compMSpend = $mCompSum['spend'] ?? $mCompSum['cost'] ?? 0;
                                        $compMClicks = $mCompSum['clicks'] ?? 0;
                                        $compMImpr = $mCompSum['impressions'] ?? 0;
                                        $compMConv = $mCompSum['conversions'] ?? 0;
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-meta-ads">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-500 flex items-center justify-center">
                                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" /></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">Meta Ads</h3>
                                                    <span class="text-xs text-slate-400">Paid Campaigns Performance</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('meta_ads')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Amount Spent</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">${{ number_format($mSpend, 2) }}</div>
                                                @if($hasMComp)
                                                    @php $d = $getDelta($mSpend, $compMSpend); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Link Clicks</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($mClicks) }}</div>
                                                @if($hasMComp)
                                                    @php $d = $getDelta($mClicks, $compMClicks); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Impressions</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($mImpr) }}</div>
                                                @if($hasMComp)
                                                    @php $d = $getDelta($mImpr, $compMImpr); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Conversions</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($mConv) }}</div>
                                                @if($hasMComp)
                                                    @php $d = $getDelta($mConv, $compMConv); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 5. Google Business Profile --}}
                                @if($isGbpConnected)
                                    @php
                                        $gbpBase = $gbpData ?? [];
                                        $gbpSum = $gbpBase['summary'] ?? [];
                                        $gbpViews = $gbpSum['views'] ?? 0;
                                        $gbpSearches = $gbpSum['searches'] ?? 0;
                                        $gbpInteractions = $gbpSum['interactions'] ?? 0;
                                        $gbpCalls = $gbpSum['calls'] ?? 0;

                                        $gbpComp = $gbpBase['compare_data'] ?? [];
                                        $gbpCompSum = $gbpComp['summary'] ?? [];
                                        $hasGbpComp = !empty($gbpCompSum);
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-gbp">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                                                    <svg class="w-5 h-5 fill-none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 012 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">Google Business Profile</h3>
                                                    <span class="text-xs text-slate-400">Local Listing & Customer Actions</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('gbp')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Views</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gbpViews) }}</div>
                                                @if($hasGbpComp)
                                                    @php $d = $getDelta($gbpViews, $gbpCompSum['views'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Searches</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gbpSearches) }}</div>
                                                @if($hasGbpComp)
                                                    @php $d = $getDelta($gbpSearches, $gbpCompSum['searches'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Interactions</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gbpInteractions) }}</div>
                                                @if($hasGbpComp)
                                                    @php $d = $getDelta($gbpInteractions, $gbpCompSum['interactions'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Calls</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gbpCalls) }}</div>
                                                @if($hasGbpComp)
                                                    @php $d = $getDelta($gbpCalls, $gbpCompSum['calls'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 6. Keyword.com --}}
                                @if($isKeywordConnected)
                                    @php
                                        $kwBase = $keywordData ?? [];
                                        $kwSummary = $kwBase['summary'] ?? [];
                                        $kwAvgPos = $kwSummary['avg_position'] ?? '0.0';
                                        $kwTop3 = $kwSummary['top_3'] ?? 0;
                                        $kwTop10 = $kwSummary['top_10'] ?? 0;
                                        $kwTop100 = $kwSummary['top_100'] ?? 0;

                                        $kwComp = $kwBase['compare_data'] ?? [];
                                        $kwCompSum = $kwComp['summary'] ?? [];
                                        $hasKwComp = !empty($kwCompSum);
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-keyword">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">Keyword.com</h3>
                                                    <span class="text-xs text-slate-400">Keyword Ranking Tracking</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('keyword')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Avg. Position</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ $kwAvgPos }}</div>
                                                @if($hasKwComp)
                                                    @php 
                                                        $pDiff = (float)$kwAvgPos - (float)($kwCompSum['avg_position'] ?? 0);
                                                        $pTrend = $pDiff < 0 ? 'up' : ($pDiff > 0 ? 'down' : 'flat');
                                                        $pPct = ($kwCompSum['avg_position'] ?? 0) > 0 ? round((abs($pDiff) / $kwCompSum['avg_position']) * 100) : 0;
                                                    @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $pTrend === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($pTrend === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $pTrend === 'up' ? '↑' : ($pTrend === 'down' ? '↓' : '•') }} {{ $pPct }}%</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Top 3 Rank</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($kwTop3) }}</div>
                                                @if($hasKwComp)
                                                    @php $d = $getDelta($kwTop3, $kwCompSum['top_3'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Top 10 Rank</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($kwTop10) }}</div>
                                                @if($hasKwComp)
                                                    @php $d = $getDelta($kwTop10, $kwCompSum['top_10'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Top 100 Rank</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($kwTop100) }}</div>
                                                @if($hasKwComp)
                                                    @php $d = $getDelta($kwTop100, $kwCompSum['top_100'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 7. YouTube --}}
                                @if($isYoutubeConnected)
                                    @php
                                        $ytBase = $youtubeData ?? [];
                                        $ytSummary = $ytBase['summary'] ?? [];
                                        $ytViews = $ytSummary['views'] ?? 0;
                                        $ytWatchTime = $ytSummary['watch_time_hours'] ?? ($ytSummary['watch_time_minutes'] ?? 0);
                                        $ytSubs = $ytSummary['subscribers'] ?? ($ytSummary['subscribers_gained'] ?? 0);
                                        $ytVideos = count($ytBase['top_videos'] ?? []);

                                        $ytComp = $ytBase['compare_data'] ?? [];
                                        $ytCompSum = $ytComp['summary'] ?? [];
                                        $hasYtComp = !empty($ytCompSum);
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-youtube">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center">
                                                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">YouTube</h3>
                                                    <span class="text-xs text-slate-400">Video Views & Subscribers</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('youtube')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Views</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($ytViews) }}</div>
                                                @if($hasYtComp)
                                                    @php $d = $getDelta($ytViews, $ytCompSum['views'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Watch Time</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ is_numeric($ytWatchTime) ? number_format($ytWatchTime, 1) . ' hrs' : $ytWatchTime }}</div>
                                                @if($hasYtComp)
                                                    @php $d = $getDelta((float)$ytWatchTime, (float)($ytCompSum['watch_time_hours'] ?? ($ytCompSum['watch_time_minutes'] ?? 0))); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Subscribers</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($ytSubs) }}</div>
                                                @if($hasYtComp)
                                                    @php $d = $getDelta($ytSubs, $ytCompSum['subscribers'] ?? ($ytCompSum['subscribers_gained'] ?? 0)); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Top Videos Tracked</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($ytVideos) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 8. LinkedIn --}}
                                @if($isLinkedinConnected)
                                    @php
                                        $liBase = $linkedinData ?? [];
                                        $liSum = $liBase['summary'] ?? [];
                                        $liFollowers = $liSum['followers'] ?? 0;
                                        $liImpressions = $liSum['impressions'] ?? 0;
                                        $liClicks = $liSum['clicks'] ?? 0;
                                        $liEngagementRate = $liSum['engagement_rate'] ?? '0%';

                                        $liComp = $liBase['compare_data'] ?? [];
                                        $liCompSum = $liComp['summary'] ?? [];
                                        $hasLiComp = !empty($liCompSum);
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-linkedin">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                                                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">LinkedIn</h3>
                                                    <span class="text-xs text-slate-400">Professional Network Growth</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('linkedin')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Followers</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($liFollowers) }}</div>
                                                @if($hasLiComp)
                                                    @php $d = $getDelta($liFollowers, $liCompSum['followers'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Impressions</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($liImpressions) }}</div>
                                                @if($hasLiComp)
                                                    @php $d = $getDelta($liImpressions, $liCompSum['impressions'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Clicks</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($liClicks) }}</div>
                                                @if($hasLiComp)
                                                    @php $d = $getDelta($liClicks, $liCompSum['clicks'] ?? 0); @endphp
                                                    <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                        <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                        <span class="text-slate-400 font-normal">vs. prev</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Engagement Rate</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ $liEngagementRate }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- 9. Google Tag Manager --}}
                                @if($isGtmConnected)
                                    @php
                                        $gtmBase = $gtmData ?? [];
                                        $gtmSum = $gtmBase['summary'] ?? [];
                                        $gtmTags = $gtmSum['tags_count'] ?? 0;
                                        $gtmTriggers = $gtmSum['triggers_count'] ?? 0;
                                        $gtmVariables = $gtmSum['variables_count'] ?? 0;
                                        $gtmFolders = $gtmSum['folders_count'] ?? 0;
                                    @endphp
                                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-gtm">
                                        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                                    <svg class="w-5 h-5 fill-none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" /></svg>
                                                </div>
                                                <div>
                                                    <h3 class="text-base font-medium text-[#135266] dark:text-white">Tag Manager</h3>
                                                    <span class="text-xs text-slate-400">Container Overview & Assets</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="switchTab('gtm')" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                                <span>View Details</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Tags</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gtmTags) }}</div>
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Triggers</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gtmTriggers) }}</div>
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Variables</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gtmVariables) }}</div>
                                            </div>

                                            <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Folders</div>
                                                <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($gtmFolders) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @elseif($activeTab)
                            @livewire('admin-client-report', [
                                'id' => $clientId, 
                                'integration' => $activeTab, 
                                'websiteId' => $websiteId, 
                                'hideHeader' => true,
                                'dateFrom' => $dateFrom,
                                'dateTo' => $dateTo,
                                'compareDateFrom' => $compareDateFrom,
                                'compareDateTo' => $compareDateTo,
                                'selectedWebsiteIds' => $selectedWebsiteIds ?? []
                            ], key('report-'.$clientId.'-'.$websiteId.'-'.implode(',', $selectedWebsiteIds ?? []).'-'.$activeTab.'-'.$dateFrom.'-'.$dateTo.'-'.$compareDateFrom.'-'.$compareDateTo))
                        @endif
                    </div>
                </div>
            @endif
        @elseif($clientId)
            <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-12 text-center shadow-sm">
                <div class="w-16 h-16 bg-slate-100 dark:bg-slate-800 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                    </svg>
                </div>
                <h3 class="text-base font-medium text-slate-900 dark:text-white mb-2">Select a Website</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Choose a website from the dropdown above to view its marketing reports.</p>
            </div>
        @else
            <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-12 text-center shadow-sm">
                <div class="w-16 h-16 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <h3 class="text-base font-medium text-slate-900 dark:text-white mb-2">Select Client & Website</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">Choose a client and website from the dropdown above to view its marketing reports.</p>
            </div>
        @endif
        </div>
    @endif
</div>

