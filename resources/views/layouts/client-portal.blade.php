<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" 
      x-data="{ 
          dark: localStorage.getItem('aspire-theme') === 'dark' || localStorage.getItem('client-theme') === 'dark', 
          mobileSidebar: false,
          toggleDark() {
              this.dark = !this.dark;
              localStorage.setItem('aspire-theme', this.dark ? 'dark' : 'light');
              localStorage.setItem('client-theme', this.dark ? 'dark' : 'light');
              if (this.dark) {
                  document.documentElement.classList.add('dark');
                  document.body.classList.add('dark');
              } else {
                  document.documentElement.classList.remove('dark');
                  document.body.classList.remove('dark');
              }
              this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
          },
          filterNav(q) {
              document.querySelectorAll('.portal-nav-item').forEach(b => {
                  const label = b.getAttribute('data-label') || '';
                  b.style.display = label.toLowerCase().includes(q.toLowerCase()) ? 'flex' : 'none';
              });
          }
      }" 
      x-init="
          if (dark) {
              document.documentElement.classList.add('dark');
              document.body.classList.add('dark');
          } else {
              document.documentElement.classList.remove('dark');
              document.body.classList.remove('dark');
          }
          $nextTick(() => { if (window.lucide) lucide.createIcons(); });
      " 
      :class="{ 'dark': dark }">
<head>
    <script>
        if (localStorage.getItem('aspire-theme') === 'dark' || localStorage.getItem('client-theme') === 'dark' || (!('aspire-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Dashboard' }} | Aspire Hub Client Portal</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('aspire-triangle.svg') }}">

    <!-- Tailwind / App Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Client Portal Stylesheet (Loaded after Vite to preserve exact typography and styles) -->
    <link rel="stylesheet" href="{{ asset('css/client-portal.css') }}?v={{ time() }}" />
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

    @livewireStyles
</head>
<body>

<div class="portal-layout">
    <!-- Sidebar -->
    <aside class="portal-sidebar" :class="mobileSidebar ? 'is-open' : ''" id="sidebar">
        <a href="/client/dashboard">    
            <div class="brand">
                <svg xmlns="http://www.w3.org/2000/svg" width="200" height="55" viewBox="0 0 200 55">
                    <image href="data:image/png;base64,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" width="200" height="55"/>
                    </svg>
                </div>
                <div class="brand-caption">CLIENT PORTAL</div>
        </a>
        <label class="quick-search">
            <i data-lucide="search" style="width:15px;height:15px"></i>
            <input id="quickSearch" placeholder="Quick search..." @input="filterNav($event.target.value)" />
            <span>⌘K</span>
        </label>

        <nav class="portal-nav" id="navList">
            @php
                $currentRoute = request()->route()?->getName();
            @endphp
            <a href="{{ route('client.dashboard') }}" class="portal-nav-item {{ $currentRoute === 'client.dashboard' ? 'active' : '' }}" data-label="Dashboard">
                <i data-lucide="layout-grid"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('client.websites') }}" class="portal-nav-item {{ str_starts_with($currentRoute ?? '', 'client.websites') ? 'active' : '' }}" data-label="My Websites">
                <i data-lucide="globe"></i>
                <span>My Websites</span>
            </a>
            @php
                $isMarketingActive = $currentRoute === 'client.marketing';
                $activeTab = request()->query('tab');
                $isGa4Active = $isMarketingActive && $activeTab === 'ga4';
                $isSeoActive = $isMarketingActive && in_array($activeTab, ['seo', 'gsc', 'keyword']);
                $isLocalGridActive = $isMarketingActive && $activeTab === 'local_grid';
                $isGadsActive = $isMarketingActive && $activeTab === 'gads';
                $isSocialActive = $isMarketingActive && in_array($activeTab, ['social', 'facebook', 'instagram', 'linkedin', 'youtube']);
                $isMetaAdsActive = $isMarketingActive && $activeTab === 'meta_ads';

                // Fetch connected integration types for client websites so only menus with at least 1 integration show
                $navUser = auth()->user();
                $navClient = $navUser?->client;
                if (!$navClient && ($navUser?->admin || $navUser?->staff)) {
                    // When Admin or Staff views client portal directly, resolve the client from available active clients
                    $navClient = \App\Modules\CRM\Clients\Models\Client::where('company_name', 'like', '%Aspire%')
                        ->orWhereHas('websites.integrations', function($q) {
                            $q->effective();
                        })->first();
                }

                $navConnectedTypes = [];
                if ($navClient) {
                    $navWebsiteIds = \Illuminate\Support\Facades\DB::table('adspv_websites')
                        ->where('client_id', $navClient->id)
                        ->where('status', 'active')
                        ->pluck('id');
                    if ($navWebsiteIds->isNotEmpty()) {
                        $navConnectedTypes = \App\Modules\CRM\Websites\Models\WebsiteIntegration::whereIn('website_id', $navWebsiteIds)
                            ->effective()
                            ->get()
                            ->filter(fn($item) => $item->hasValidPropertyOrTestMode())
                            ->pluck('integration_type')
                            ->unique()
                            ->toArray();
                    }
                }
                $hasGa4Integ = in_array('ga4', $navConnectedTypes);
                $hasSeoInteg = (bool) array_intersect(['gsc', 'keyword', 'gbp'], $navConnectedTypes);
                $hasLocalGridInteg = in_array('local_grid', $navConnectedTypes);
                $hasGadsInteg = in_array('gads', $navConnectedTypes);
                $hasSocialInteg = (bool) array_intersect(['facebook', 'instagram', 'linkedin', 'youtube'], $navConnectedTypes);
                // Meta Ads is only active if 'meta_ads' integration is explicitly connected, or if Facebook integration is connected
                $hasMetaAdsInteg = in_array('meta_ads', $navConnectedTypes) || in_array('facebook', $navConnectedTypes);
                $hasAnySubmenu = $hasGa4Integ || $hasSeoInteg || $hasLocalGridInteg || $hasGadsInteg || $hasSocialInteg || $hasMetaAdsInteg;
                $hasMarketingMenu = !empty($navConnectedTypes);
            @endphp
            @if($hasMarketingMenu)
            <div x-data="{ openMarketing: {{ $isMarketingActive ? 'true' : 'false' }} }" class="w-full">
                <div class="flex items-center justify-between w-full gap-1">
                    <a href="{{ route('client.marketing') }}" class="portal-nav-item flex-1 min-w-0 whitespace-nowrap {{ $isMarketingActive && !$activeTab ? 'active' : '' }}" data-label="Marketing Reports">
                        <i data-lucide="megaphone"></i>
                        <span>Marketing Reports</span>
                    </a>
                    @if($hasAnySubmenu)
                    <button type="button" @click.stop="openMarketing = !openMarketing" class="p-1.5 shrink-0 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-transform duration-200 cursor-pointer" :class="openMarketing ? 'rotate-180' : ''" title="Toggle sub menu">
                        <i data-lucide="chevron-down" style="width: 15px; height: 15px;"></i>
                    </button>
                    @endif
                </div>
                @if($hasAnySubmenu)
                <div x-show="openMarketing" x-transition.origin.top class="flex flex-col gap-1 pl-6 pr-1 pt-1 pb-1">
                    @if($hasGa4Integ)
                    <a href="{{ route('client.marketing') }}?tab=ga4" class="portal-nav-item text-xs h-8 pl-3.5 {{ $isGa4Active ? 'active' : '' }}" data-label="Google Analytics">
                        <i data-lucide="bar-chart-2" style="width:14px;height:14px"></i>
                        <span>Google Analytics</span>
                    </a>
                    @endif
                    @if($hasSeoInteg)
                    <a href="{{ route('client.marketing') }}?tab=seo" class="portal-nav-item text-xs h-8 pl-3.5 {{ $isSeoActive ? 'active' : '' }}" data-label="SEO Reports">
                        <i data-lucide="search" style="width:14px;height:14px"></i>
                        <span>SEO Reports</span>
                    </a>
                    @endif
                    @if($hasLocalGridInteg)
                    <a href="{{ route('client.marketing') }}?tab=local_grid" class="portal-nav-item text-xs h-8 pl-3.5 {{ $isLocalGridActive ? 'active' : '' }}" data-label="Local Map Grid">
                        <i data-lucide="map-pin" style="width:14px;height:14px"></i>
                        <span>Local Map Grid</span>
                    </a>
                    @endif
                    @if($hasGadsInteg)
                    <a href="{{ route('client.marketing') }}?tab=gads" class="portal-nav-item text-xs h-8 pl-3.5 {{ $isGadsActive ? 'active' : '' }}" data-label="Google Ads">
                        <i data-lucide="trending-up" style="width:14px;height:14px"></i>
                        <span>Google Ads</span>
                    </a>
                    @endif
                    @if($hasSocialInteg)
                    <a href="{{ route('client.marketing') }}?tab=social" class="portal-nav-item text-xs h-8 pl-3.5 {{ $isSocialActive ? 'active' : '' }}" data-label="Social Media">
                        <i data-lucide="share-2" style="width:14px;height:14px"></i>
                        <span>Social Media</span>
                    </a>
                    @endif
                    @if($hasMetaAdsInteg)
                    <a href="{{ route('client.marketing') }}?tab=meta_ads" class="portal-nav-item text-xs h-8 pl-3.5 {{ $isMetaAdsActive ? 'active' : '' }}" data-label="Meta Ads">
                        <i data-lucide="badge-percent" style="width:14px;height:14px"></i>
                        <span>Meta Ads</span>
                    </a>
                    @endif
                </div>
                @endif
            </div>
            @endif
            <a href="{{ route('client.maintenance') }}" class="portal-nav-item {{ str_starts_with($currentRoute ?? '', 'client.maintenance') ? 'active' : '' }}" data-label="Maintenance Reports">
                <i data-lucide="settings"></i>
                <span>Maintenance Reports</span>
            </a>
            <a href="{{ route('client.support') }}" class="portal-nav-item {{ str_starts_with($currentRoute ?? '', 'client.support') ? 'active' : '' }}" data-label="Support Center">
                <i data-lucide="life-buoy"></i>
                <span>Support Center</span>
            </a>
            <a href="{{ route('client.documents') }}" class="portal-nav-item {{ str_starts_with($currentRoute ?? '', 'client.documents') ? 'active' : '' }}" data-label="Resources">
                <i data-lucide="file-text"></i>
                <span>Resources</span>
            </a>
            <a href="{{ route('client.profile') }}" class="portal-nav-item {{ str_starts_with($currentRoute ?? '', 'client.profile') ? 'active' : '' }}" data-label="My Profile">
                <i data-lucide="user-round"></i>
                <span>My Profile</span>
            </a>
        </nav>

        <div class="portal-sidebar-footer">
            @if(session()->has('impersonator_id'))
            <div style="margin-bottom: 10px;">
                <a href="{{ route('impersonate.stop') }}" class="portal-nav-item" style="color: #d97706; background: rgba(245, 158, 11, 0.08); height: 32px; font-size: 11.5px; padding: 0 10px;" data-label="Switch Back to Admin">
                    <i data-lucide="log-out" style="width: 14px; height: 14px;"></i>
                    <span>Switch to Admin</span>
                </a>
            </div>
            @endif
            <div class="portal-profile">
                <div class="portal-avatar">
                    @if(auth()->user()->client?->profile_image)
                        <img src="{{ Str::startsWith(auth()->user()->client->profile_image, 'http') ? auth()->user()->client->profile_image : asset('storage/' . auth()->user()->client->profile_image) }}" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;" onerror="this.outerHTML=`{{ auth()->user()->getInitials() }}`" />
                    @else
                        {{ auth()->user()->getInitials() }}
                    @endif
                </div>
                <div class="portal-profile-info">
                    <div class="portal-profile-name">{{ auth()->user()->name }}</div>
                    <div class="portal-profile-sub">{{ $clientCompanyName ?? 'Aspire Hub' }}</div>
                </div>
            </div>
            <div class="portal-actions">
                <button type="button" class="portal-btn-theme" @click="toggleDark()">
                    <i :data-lucide="dark ? 'sun' : 'moon'" style="width: 14px; height: 14px;"></i>
                    <span x-text="dark ? 'Light' : 'Dark'">Dark</span>
                </button>
                <form method="POST" action="{{ route('logout') }}" style="flex: 1; display: flex; margin: 0;">
                    @csrf
                    <button type="submit" class="portal-btn-logout" style="width: 100%;">
                        <i data-lucide="log-out" style="width: 14px; height: 14px;"></i>
                        <span>Log Out</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <main class="portal-main {{ request()->routeIs('client.marketing*') ? 'is-marketing-report' : '' }}">
        @if(request()->routeIs('client.marketing*', 'client.dashboard*', 'client.websites*', 'client.maintenance*', 'client.support*', 'client.documents*', 'client.profile*') || request()->is('client/dashboard*', 'client/websites*', 'client/maintenance*', 'client/support*', 'client/documents*', 'client/profile*', 'client/marketing*') || request()->routeIs('client.*') || request()->is('client/*'))
            <!-- Giant Background Watermark Aspire Triangle Logo (Client Portal Pages) -->
            <div class="background-mark" aria-hidden="true">
                <svg viewBox="0 0 450 461" fill="currentColor">
                    <path d="M260.5 41.2c-12.1 19.8-22 36.6-22 37.2s4.5 8.5 9.9 17.6c9.1 15.2 14.6 24.1 36.9 60.5 4.4 7.1 10.6 17.3 13.7 22.5s9.2 15.1 13.5 22c6.7 10.8 23.6 38.4 36.8 60 2.2 3.6 8.6 13.9 14.2 23 24.1 38.9 83.5 136.7 83.5 137.6 0 .2-8.6.3-19.1.2l-19.1-.3-8.9-14.5c-4.8-8-10.4-17.1-12.4-20.2l-3.6-5.8H175.3l-2.5 3.7c-1.4 2.1-7.8 12.3-14.3 22.8-12 19.5-18.6 30.1-26 41.6l-4.3 6.5 3.2.2c11.1.5 393.2-.1 406.3-.6l16.2-.7-12.1-20c-6.6-11-18.5-30.6-26.3-43.5s-18.2-30-23-38c-4.9-8-13.2-21.7-18.5-30.5s-11.1-18.3-12.7-21c-1.7-2.8-10.4-17.2-19.3-32-9-14.9-19.3-32-23-38-3.7-6.1-12.3-20.5-19.2-32-6.9-11.6-13.9-23.3-15.5-26-6.4-10.5-21.3-35.7-31-52-13.2-22.5-12.1-20.6-26.2-44.2-6.8-11.5-16.9-28.2-22.3-37.3-15.7-26.3-21.1-35-21.7-35-.3.1-10.5 16.3-22.6 36.2"/>
                    <path d="M203.9 132.8c-15.1 24-17 27.1-48.3 77.7-10.9 17.6-25.5 41-32.4 52s-15.8 25.2-19.7 31.5c-4 6.3-17.9 28.6-31 49.5s-26.4 42.1-29.4 47c-3.1 5-10.8 17.3-17.1 27.4-6.3 10-14 22.5-17.1 27.6l-5.7 9.3 15.2.6c8.3.4 22.6.5 31.8.3 9.2-.1 16.9.1 17 .5.2.5 3.8.5 8 .2l7.6-.7 19.8-31.1c10.8-17.1 21.6-34 24-37.6 4-6.2 17.7-27.7 27.1-42.5 2.4-3.9 11.4-17.8 19.8-31 8.5-13.2 19.8-31 25.2-39.5 12.1-19.3 23.4-36.3 23.8-35.8.3.3 8 12.8 32.6 53.1 6 9.7 10.9 18 10.9 18.2 0 .3-11 .5-24.4.5h-24.4l-8 12.7c-12.8 20.6-18.2 29.7-18.2 30.5 0 1.1 172.2 1 173.9-.1 1.6-1 .7-2.6-17.9-33.1-6.2-10.2-15.8-26.2-21.5-35.5-5.6-9.4-15.7-26-22.5-37s-16.5-26.8-21.5-35c-5.1-8.3-12.1-19.7-15.7-25.5-3.5-5.8-13.2-21.5-21.5-35s-17.5-28.4-20.6-33.2l-5.5-8.8z"/>
                </svg>
            </div>
        @endif
{{--
        @if(!request()->routeIs('client.marketing*', 'client.dashboard*') && !request()->is('client/dashboard*'))
            <!-- Top Wave Vector SVG (Only for Non-Marketing Client Pages) -->
            <svg class="top-waves-container" viewBox="0 0 1000 250" preserveAspectRatio="none">
                <path d="M100 250C400 190 390 80 550 0H880C650 145 440 250 100 250Z" fill="#dcf1f7" opacity="0.6"/>
                <path d="M250 250C600 210 570 45 680 0H1000C780 135 590 245 250 250Z" fill="#edf7fa" opacity="0.85"/>
            </svg>
        @endif
--}}

        <div class="portal-inner">
            <!-- Topbar -->
            <header class="portal-topbar">
                <div class="portal-breadcrumbs">
                    <button type="button" class="mobile-menu-btn" @click="mobileSidebar = !mobileSidebar">
                        <i data-lucide="menu"></i>
                    </button>
                    <i data-lucide="house" style="width:15px;height:15px;opacity:0.7;"></i>
                    <!-- <span>Client</span>
                    <i data-lucide="chevron-right" style="width:13px;height:13px;opacity:0.5;"></i> -->
                    <strong>{{ $title ?? 'Dashboard' }}</strong>
                </div>
                <div class="portal-topbar-tools">
                    <a href="{{ route('client.notifications') }}" class="topbar-tool-btn notification" title="Notifications">
                        <i data-lucide="bell" style="width:16px;height:16px;"></i>
                    </a>
                    <a href="{{ route('client.profile') }}" class="topbar-tool-btn" title="Settings">
                        <i data-lucide="settings" style="width:16px;height:16px;"></i>
                    </a>
                </div>
            </header>

            <!-- Page Slot -->
            {{ $slot }}

            <!-- Footer -->
            <footer class="portal-footer">
                <div class="portal-footer-left">
                    <span>© 2026 <strong>Aspire Digital Solutions.</strong> All rights reserved.</span>
                    <span class="portal-footer-divider">Next-Gen Enterprise Management System.</span>
                </div>
                <div class="portal-footer-right">
                    <span>Developed with</span>
                    <i data-lucide="heart" class="heart-icon" style="width:14px;height:14px;"></i>
                    <span>by</span>
                    <span class="footer-brand-title">
                        <img src="{{ asset('aspire-favicon.png') }}" alt="Aspire Digital Solutions" style="width:19px;height:19px;object-fit:contain;flex-shrink:0;" />
                        Aspire Digital Solutions
                    </span>
                </div>
            </footer>
        </div>
    </main>
</div>

@livewireScripts

<script>
    function renderLucideIcons() {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    }
    document.addEventListener('DOMContentLoaded', renderLucideIcons);
    document.addEventListener('livewire:navigated', renderLucideIcons);
    document.addEventListener('livewire:load', renderLucideIcons);
    document.addEventListener('keydown', e => {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            document.getElementById('quickSearch')?.focus();
        }
    });
</script>
</body>
</html>
