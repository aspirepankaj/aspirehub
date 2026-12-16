<div class="space-y-6">
    {{-- Header Website Selector Card (hidden when multi-site checkboxes bar is shown) --}}
    @if(in_array($activeTab, ['overview', 'local_grid']) || empty($connectedWebsitesForActiveIntegration) || count($connectedWebsitesForActiveIntegration) <= 1)
    <div class="relative z-20 bg-white/70 dark:bg-slate-900/60 backdrop-blur-md border border-slate-100 dark:border-slate-800/80 rounded-2xl p-4 sm:p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="w-full sm:w-auto">
                <div class="flex items-center gap-2 mb-2">
                    <label class="block text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Select Website</label>
                    <svg wire:loading wire:target="selectedWebsiteId" class="w-3.5 h-3.5 animate-spin text-indigo-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
                @if($websites->isNotEmpty())
                    <x-crm.website-selector
                        :websites="$websites"
                        :selected-id="$selectedWebsiteId"
                        class="sm:w-72"
                        wire:key="marketing-website-selector-{{ $clientId }}-{{ $selectedWebsiteId ?? 0 }}" />
                @else
                    <span class="text-xs text-slate-400">No active websites registered for this client.</span>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- Tabs & Report Body --}}
    @if($selectedWebsiteId)
        @if($integrations->isEmpty())
            <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-12 text-center shadow-sm">
                <div class="w-16 h-16 bg-slate-100 dark:bg-slate-800 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-2">No Integrations Connected</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">This website doesn't have any connected marketing integrations yet.</p>
            </div>
        @else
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
                $isLocalGridConnected = in_array('local_grid', $connectedTypes);
            @endphp

            {{-- Integrations Tabs (Flat List) --}}
            @php
                $allTabs = [
                    'ga4' => ['connected' => $isGa4Connected, 'label' => 'Google Analytics 4'],
                    'gsc' => ['connected' => $isGscConnected, 'label' => 'Search Console'],
                    'local_grid' => ['connected' => $isLocalGridConnected, 'label' => 'Local Map Grid'],
                    'keyword' => ['connected' => $isKeywordConnected, 'label' => 'Keyword.com'],
                    'gads' => ['connected' => $isGadsConnected, 'label' => 'Google Ads'],
                    'meta_ads' => ['connected' => $isMetaAdsConnected, 'label' => 'Meta Ads'],
                    'facebook' => ['connected' => $isFacebookConnected, 'label' => 'Facebook'],
                    'instagram' => ['connected' => $isInstagramConnected, 'label' => 'Instagram'],
                    'linkedin' => ['connected' => $isLinkedinConnected, 'label' => 'LinkedIn'],
                    'youtube' => ['connected' => $isYoutubeConnected, 'label' => 'YouTube'],
                    'gbp' => ['connected' => $isGbpConnected, 'label' => 'Business Profile'],
                    'gtm' => ['connected' => $isGtmConnected, 'label' => 'Tag Manager'],
                ];
                $connectedTabs = array_filter($allTabs, fn($t) => !empty($t['connected']));
            @endphp

            <div class="bg-slate-100/80 dark:bg-slate-900/50 p-2 rounded-2xl overflow-x-auto no-scrollbar border border-slate-200/50 dark:border-slate-800/50">
                <nav class="flex items-center gap-2 min-w-max py-0.5" aria-label="Marketing Tabs">
                    {{-- 1. Overview Dashboard Tab (Always first) --}}
                    <button type="button"
                       wire:click="switchTab('overview')"
                       class="py-2 px-3.5 rounded-xl font-bold text-xs sm:text-sm whitespace-nowrap transition-all duration-150 flex items-center gap-2 shrink-0 border {{ $activeTab === 'overview' ? 'bg-[#135266] text-white border-[#135266] shadow-sm font-extrabold cursor-default pointer-events-none' : 'bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border-slate-200/80 dark:border-slate-700 cursor-pointer' }}">
                        <svg class="w-4 h-4 {{ $activeTab === 'overview' ? 'text-white' : 'text-indigo-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                        <span>Overview</span>
                    </button>

                    {{-- Flat Connected Integration Tabs --}}
                    @foreach($connectedTabs as $intgId => $tItem)
                        @php $isActive = ($activeTab === $intgId); @endphp
                        <button type="button"
                           wire:click="switchTab('{{ $intgId }}')"
                           class="py-2 px-3.5 rounded-xl font-bold text-xs sm:text-sm whitespace-nowrap transition-all duration-150 flex items-center gap-2 shrink-0 border {{ $isActive ? 'bg-[#135266] text-white border-[#135266] shadow-sm font-extrabold cursor-default pointer-events-none' : 'bg-white hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border-slate-200/80 dark:border-slate-700 cursor-pointer' }}">
                            
                            {{-- Icon mapping --}}
                            @if($intgId === 'ga4')
                                <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-amber-500' }} shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M22 20.5H2v-2h20v2zM5.5 17.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm6-5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm6-5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z"/><path d="M5.5 16V4M11.5 16V9M17.5 16V13" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                            @elseif($intgId === 'gsc')
                                <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-blue-500' }} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                            @elseif($intgId === 'gads')
                                <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-teal-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            @elseif($intgId === 'facebook')
                                <svg class="w-4 h-4 {{ $isActive ? 'fill-white' : 'fill-blue-600' }} shrink-0" viewBox="0 0 24 24"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/></svg>
                            @elseif($intgId === 'instagram')
                                <svg class="w-4 h-4 {{ $isActive ? 'fill-white' : 'fill-pink-600' }} shrink-0" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                            @elseif($intgId === 'meta_ads')
                                <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-blue-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" /></svg>
                            @elseif($intgId === 'linkedin')
                                <svg class="w-4 h-4 {{ $isActive ? 'fill-white' : 'fill-sky-600' }} shrink-0" viewBox="0 0 24 24"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                            @elseif($intgId === 'youtube')
                                <svg class="w-4 h-4 {{ $isActive ? 'fill-white' : 'fill-red-500' }} shrink-0" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                            @elseif($intgId === 'keyword')
                                <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-purple-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>
                            @elseif($intgId === 'gbp')
                                <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-blue-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            @elseif($intgId === 'gtm')
                                <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-indigo-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" /></svg>
                            @elseif($intgId === 'local_grid')
                                <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-teal-600' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            @else
                                <svg class="w-4 h-4 {{ $isActive ? 'text-white' : 'text-indigo-500' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                            @endif
                            <span>{{ $tItem['label'] }}</span>
                        </button>
                    @endforeach
                </nav>
            </div>

            {{-- Multi-Site Checkboxes (shown only when 2+ client websites have this integration connected) --}}
            @if(!in_array($activeTab, ['overview', 'local_grid']) && !empty($connectedWebsitesForActiveIntegration) && count($connectedWebsitesForActiveIntegration) > 1)
                @php
                    $selectedCount = count($selectedWebsiteIds ?? []);
                    $totalConnectedCount = count($connectedWebsitesForActiveIntegration);
                    $allChecked = $selectedCount === $totalConnectedCount;
                @endphp
                <div class="p-3 rounded-2xl bg-white/95 dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-xs flex flex-wrap items-center gap-2">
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
                        <label wire:key="admin-ms-site-chk-{{ $cw->id }}-{{ $isChecked ? '1' : '0' }}-{{ $isLastChecked ? 'locked' : 'free' }}"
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
                <div wire:loading wire:target="switchTab, selectedWebsiteId, toggleWebsiteSelection, selectAllConnectedWebsites" class="w-full font-sans pb-8 animate-pulse mt-2">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                        @for($i = 0; $i < 4; $i++)
                            <div class="bg-white/80 dark:bg-slate-900/80 rounded-2xl border border-slate-100 dark:border-slate-800 p-5 shadow-sm h-28 flex flex-col justify-center">
                                <div class="h-3 bg-slate-200/80 dark:bg-slate-700/80 rounded w-1/2 mb-2"></div>
                                <div class="h-7 bg-slate-200/80 dark:bg-slate-700/80 rounded w-3/4"></div>
                            </div>
                        @endfor
                    </div>
                </div>

                <div wire:loading.remove wire:target="switchTab, selectedWebsiteId" class="animate-fadeIn" wire:key="admin-client-tab-{{ $clientId }}-{{ $selectedWebsiteId }}-{{ $activeTab }}">
                    @if($activeTab === 'overview')
                        {{-- Overview Toolbar: Preview & Send Full Report only (no calendar) --}}
                        @php
                            $currClient = \App\Modules\CRM\Clients\Models\Client::with('user')->find($clientId);
                            $currWebsite = collect($websites)->firstWhere('id', $selectedWebsiteId) ?? \App\Modules\CRM\Websites\Models\Website::find($selectedWebsiteId);
                        @endphp
                        <div class="flex items-center justify-end gap-3 mb-2" wire:key="overview-toolbar-{{ $selectedWebsiteId }}">
                            @include('partials.marketing-report-send-modal', ['client' => $currClient, 'website' => $currWebsite, 'integration' => 'overview'])
                        </div>

                        {{-- Render Overview Cards (deferred via wire:init so single-client page opens instantly) --}}
                        <div class="space-y-6" wire:key="overview-dashboard-container" wire:init="loadOverview">
                            @if(!$this->overviewReady)
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 animate-pulse">
                                    @for($sk = 0; $sk < 4; $sk++)
                                        <div class="bg-white/80 dark:bg-slate-900/80 rounded-2xl border border-slate-100 dark:border-slate-800 p-5 shadow-sm h-28 flex flex-col justify-center">
                                            <div class="h-3 bg-slate-200/80 dark:bg-slate-700/80 rounded w-1/2 mb-2"></div>
                                            <div class="h-7 bg-slate-200/80 dark:bg-slate-700/80 rounded w-3/4"></div>
                                        </div>
                                    @endfor
                                </div>
                            @else
                            @php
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
                                    $kwSum = $kwBase['summary'] ?? [];
                                    $kwTotal = $kwSum['total_keywords'] ?? 0;
                                    $kwTop3 = $kwSum['top_3'] ?? 0;
                                    $kwTop10 = $kwSum['top_10'] ?? 0;
                                    $kwTop15 = $kwSum['top_15'] ?? 0;
                                    $kwPages = $kwSum['top_10_pages'] ?? 0;

                                    $kwComp = $kwBase['compare_data'] ?? [];
                                    $kwCompSum = $kwComp['summary'] ?? [];
                                    $hasKwComp = !empty($kwCompSum);
                                @endphp
                                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-keyword">
                                    <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                                                <svg class="w-5 h-5 fill-none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>
                                            </div>
                                            <div>
                                                <h3 class="text-base font-medium text-[#135266] dark:text-white">Keyword.com</h3>
                                                <span class="text-xs text-slate-400">SEO Keyword Rank Tracking</span>
                                            </div>
                                        </div>
                                        <button type="button" wire:click="switchTab('keyword')" 
                                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 transition-all shadow-sm">
                                            <span>View Details</span>
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                                        <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Keywords</div>
                                            <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($kwTotal) }}</div>
                                            @if($hasKwComp)
                                                @php $d = $getDelta($kwTotal, $kwCompSum['total_keywords'] ?? 0); @endphp
                                                <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                    <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                    <span class="text-slate-400 font-normal">vs. prev</span>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Top 3 Keywords</div>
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
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Top 10 Keywords</div>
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
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Top 15 Keywords</div>
                                            <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($kwTop15) }}</div>
                                            @if($hasKwComp)
                                                @php $d = $getDelta($kwTop15, $kwCompSum['top_15'] ?? 0); @endphp
                                                <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                    <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                    <span class="text-slate-400 font-normal">vs. prev</span>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Top 10 Pages</div>
                                            <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($kwPages) }}</div>
                                            @if($hasKwComp)
                                                @php $d = $getDelta($kwPages, $kwCompSum['top_10_pages'] ?? 0); @endphp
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
                                    $ytSum = $ytBase['summary'] ?? [];
                                    $ytViews = $ytSum['views'] ?? 0;
                                    $ytWatchTime = $ytSum['watch_time'] ?? 0;
                                    $ytSubs = $ytSum['subscribers'] ?? 0;
                                    $ytAvgDuration = $ytSum['avg_view_duration'] ?? '0s';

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
                                                <span class="text-xs text-slate-400">Video Views & Channel Growth</span>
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
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Watch Time (hrs)</div>
                                            <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($ytWatchTime, 1) }}</div>
                                            @if($hasYtComp)
                                                @php $d = $getDelta($ytWatchTime, $ytCompSum['watch_time'] ?? 0); @endphp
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
                                                @php $d = $getDelta($ytSubs, $ytCompSum['subscribers'] ?? 0); @endphp
                                                <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                    <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                    <span class="text-slate-400 font-normal">vs. prev</span>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Avg Duration</div>
                                            <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ $ytAvgDuration }}</div>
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
                                    $liImpr = $liSum['impressions'] ?? 0;
                                    $liClicks = $liSum['clicks'] ?? 0;
                                    $liEngagements = $liSum['engagements'] ?? 0;

                                    $liComp = $liBase['compare_data'] ?? [];
                                    $liCompSum = $liComp['summary'] ?? [];
                                    $hasLiComp = !empty($liCompSum);
                                @endphp
                                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow duration-200" wire:key="overview-card-linkedin">
                                    <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100 dark:border-slate-800">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-500 flex items-center justify-center">
                                                <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                                            </div>
                                            <div>
                                                <h3 class="text-base font-medium text-[#135266] dark:text-white">LinkedIn</h3>
                                                <span class="text-xs text-slate-400">Professional Network Engagement</span>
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
                                            <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($liImpr) }}</div>
                                            @if($hasLiComp)
                                                @php $d = $getDelta($liImpr, $liCompSum['impressions'] ?? 0); @endphp
                                                <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                    <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                    <span class="text-slate-400 font-normal">vs. prev</span>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4 flex flex-col justify-between">
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Total Clicks</div>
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
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Engagements</div>
                                            <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ number_format($liEngagements) }}</div>
                                            @if($hasLiComp)
                                                @php $d = $getDelta($liEngagements, $liCompSum['engagements'] ?? 0); @endphp
                                                <div class="mt-2 text-[11px] font-bold flex items-center gap-1 {{ $d['trend'] === 'up' ? 'text-emerald-600 dark:text-emerald-400' : ($d['trend'] === 'down' ? 'text-rose-500' : 'text-slate-400') }}">
                                                    <span>{{ $d['trend'] === 'up' ? '↑' : ($d['trend'] === 'down' ? '↓' : '•') }} {{ $d['val'] }}</span>
                                                    <span class="text-slate-400 font-normal">vs. prev</span>
                                                </div>
                                            @endif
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

                            {{-- Local Map Grid Summary Card in Overview --}}
                            @if($isLocalGridConnected)
                                @php
                                    $ovGridConfigs = \App\Modules\CRM\LocalGrid\Models\LocalGridConfig::where('website_id', $selectedWebsiteId)
                                        ->where('is_active', true)
                                        ->with('latestCompletedRun')
                                        ->orderBy('title')
                                        ->get();
                                    $ovCompletedRuns = $ovGridConfigs->pluck('latestCompletedRun')->filter();
                                    $ovAvgSolv = $ovCompletedRuns->isNotEmpty() ? round((float) $ovCompletedRuns->avg('solv_pct'), 1) : null;
                                    $ovAvgAtrp = $ovCompletedRuns->isNotEmpty() ? round((float) $ovCompletedRuns->avg('atrp'), 2) : null;
                                    $ovTop3Pins = (int) $ovCompletedRuns->sum('top3_count');
                                    $ovTotalPins = (int) $ovCompletedRuns->sum('total_pins');
                                @endphp
                                <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-teal-50 dark:bg-teal-900/20 text-teal-600 flex items-center justify-center shrink-0">
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            </div>
                                            <div>
                                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Local Map Grid</h3>
                                                <p class="text-xs text-slate-500 dark:text-slate-400">Google Maps Local Pack &amp; Geo-Grid Rankings</p>
                                            </div>
                                        </div>
                                        <button type="button" wire:click="switchTab('local_grid')" class="px-4 py-2 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold rounded-xl transition border border-slate-200/80 dark:border-slate-700 self-start sm:self-auto shrink-0 cursor-pointer">
                                            View Details &rarr;
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                        <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4">
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Active Grid Views</div>
                                            <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ $ovGridConfigs->count() }}</div>
                                        </div>
                                        <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4">
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Avg SoLV % (Top 3)</div>
                                            <div class="text-2xl font-momo font-medium text-emerald-600 dark:text-emerald-400 tracking-tight">{{ $ovAvgSolv !== null ? number_format($ovAvgSolv, 1) . '%' : '—' }}</div>
                                        </div>
                                        <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4">
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Avg Rank (ATRP)</div>
                                            <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ $ovAvgAtrp !== null ? number_format($ovAvgAtrp, 2) : '—' }}</div>
                                        </div>
                                        <div class="bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 rounded-xl p-4">
                                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Top 3 Pins</div>
                                            <div class="text-2xl font-momo font-medium text-[#135266] dark:text-white tracking-tight">{{ $ovTotalPins > 0 ? "{$ovTop3Pins} / {$ovTotalPins}" : '—' }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @endif
                        </div>
                    @elseif($activeTab === 'local_grid')
                        @php
                            $lgClient = \App\Modules\CRM\Clients\Models\Client::with('user')->find($clientId);
                            $lgWebsite = collect($websites)->firstWhere('id', $selectedWebsiteId) ?? \App\Modules\CRM\Websites\Models\Website::find($selectedWebsiteId);
                        @endphp
                        <div class="flex items-center justify-end gap-3 mb-3" wire:key="local-grid-toolbar-{{ $selectedWebsiteId }}">
                            @include('partials.marketing-report-send-modal', ['client' => $lgClient, 'website' => $lgWebsite, 'integration' => 'local_grid'])
                        </div>
                        @livewire('local-grid-manager', [
                            'websiteId' => $selectedWebsiteId,
                            'clientId' => $clientId,
                        ], key('local-grid-mgr-'.$clientId.'-'.$selectedWebsiteId))
                    @else
                        {{-- Render Selected Single Integration Report --}}
                        @livewire('admin-client-report', [
                            'id' => $clientId, 
                            'integration' => $activeTab, 
                            'websiteId' => $selectedWebsiteId, 
                            'selectedWebsiteIds' => $selectedWebsiteIds ?? [],
                            'hideHeader' => true,
                            'dateFrom' => $dateFrom,
                            'dateTo' => $dateTo,
                            'compareDateFrom' => $compareDateFrom,
                            'compareDateTo' => $compareDateTo
                        ], key('admin-report-view-'.$clientId.'-'.$selectedWebsiteId.'-'.implode(',', $selectedWebsiteIds ?? []).'-'.$activeTab.'-'.$dateFrom.'-'.$dateTo.'-'.$compareDateFrom.'-'.$compareDateTo))
                    @endif
                </div>
            </div>
        @endif
    @endif
</div>
