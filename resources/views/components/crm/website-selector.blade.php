@props([
    'websites' => collect(),
    'selectedId' => null,
])

@php
    $websiteCollection = collect($websites);
    $websiteIds = $websiteCollection->pluck('id')->filter()->values()->all();
    $integrationCounts = !empty($websiteIds)
        ? \App\Modules\CRM\Websites\Models\WebsiteIntegration::whereIn('website_id', $websiteIds)
            ->effective()
            ->selectRaw('website_id, COUNT(*) as total')
            ->groupBy('website_id')
            ->pluck('total', 'website_id')
            ->all()
        : [];

    $options = $websiteCollection->map(function ($site) use ($integrationCounts) {
        $host = parse_url($site->url ?? '', PHP_URL_HOST) ?: ($site->url ?? '');
        $count = (int) ($integrationCounts[$site->id] ?? 0);

        return [
            'id' => (int) $site->id,
            'name' => (string) $site->site_name,
            'host' => (string) $host,
            'integrations_count' => $count,
        ];
    })->values()->all();
@endphp

<div {{ $attributes->merge(['class' => 'relative w-full sm:w-64 shrink-0']) }}
     x-data="{
         options: {{ Js::from($options) }},
         selectedId: {{ $selectedId ? (int) $selectedId : 'null' }},
         open: false,
         search: '',
         get current() {
             return this.options.find(o => o.id === Number(this.selectedId)) || null;
         },
         get filtered() {
             const q = this.search.trim().toLowerCase();
             if (!q) return this.options;
             return this.options.filter(o =>
                 o.name.toLowerCase().includes(q) || o.host.toLowerCase().includes(q)
             );
         },
         choose(id) {
             if (Number(this.selectedId) === Number(id)) {
                 this.open = false;
                 return;
             }
             this.selectedId = Number(id);
             this.open = false;
             this.search = '';
             this.$wire.set('selectedWebsiteId', Number(id));
         }
     }"
     @click.outside="open = false">

    @if (empty($options))
        <div class="w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-400">
            <span>No websites registered</span>
        </div>
    @else
        <!-- Trigger Button -->
        <button type="button"
                @click="open = !open; if (open && options.length > 5) $nextTick(() => $refs.wsSearch?.focus())"
                :title="current ? (current.name + (current.host ? ' (' + current.host + ')' : '')) : 'Select Website'"
                class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-900 hover:border-indigo-300 dark:hover:border-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 shadow-sm transition text-left">
            <div class="flex items-center gap-2 min-w-0 flex-1">
                <span class="w-2 h-2 rounded-full shrink-0"
                      :class="(current?.integrations_count ?? 0) > 0 ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"></span>
                <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate"
                      x-text="current ? current.name : 'Select Website...'"></span>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <span x-show="(current?.integrations_count ?? 0) > 0"
                      class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                      x-text="current?.integrations_count + ' Active'"></span>
                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150"
                     :class="open ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </div>
        </button>

        <!-- Dropdown Menu -->
        <div x-show="open"
             x-transition
             style="display: none;"
             class="absolute right-0 mt-2 w-full rounded-2xl border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-900 shadow-xl z-30 overflow-hidden">

            <template x-if="options.length > 5">
                <div class="p-2 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/50">
                    <input x-ref="wsSearch"
                           type="text"
                           x-model="search"
                           @keydown.escape.stop="open = false"
                           placeholder="Search website..."
                           class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500" />
                </div>
            </template>

            <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/70">
                <template x-for="site in filtered" :key="site.id">
                    <button type="button"
                            @click="choose(site.id)"
                            class="w-full px-3.5 py-2.5 flex items-center justify-between gap-3 text-left hover:bg-indigo-50/60 dark:hover:bg-indigo-950/40 transition-colors"
                            :class="Number(selectedId) === site.id ? 'bg-indigo-50/80 dark:bg-indigo-950/50' : ''">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <span class="w-2 h-2 rounded-full shrink-0"
                                  :class="site.integrations_count > 0 ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"></span>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-bold truncate"
                                     :class="Number(selectedId) === site.id ? 'text-indigo-700 dark:text-indigo-300' : 'text-slate-800 dark:text-slate-100'"
                                     x-text="site.name"></div>
                                <div x-show="site.host"
                                     class="text-[10px] font-medium text-slate-400 dark:text-slate-500 truncate"
                                     x-text="site.host"></div>
                            </div>
                        </div>

                        <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold"
                              :class="site.integrations_count > 0 ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500'"
                              x-text="site.integrations_count > 0 ? (site.integrations_count + ' Connected') : 'None'"></span>
                    </button>
                </template>

                <div x-show="filtered.length === 0" class="px-3.5 py-4 text-center text-xs text-slate-400">
                    No websites match your search.
                </div>
            </div>
        </div>
    @endif
</div>
