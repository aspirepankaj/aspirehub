@props([
    'properties' => [],
])

<div {{ $attributes->merge(['class' => 'mt-4 p-3 bg-indigo-50/30 dark:bg-indigo-950/10 rounded-xl border border-indigo-100/30 dark:border-indigo-900/20 mb-4']) }}
     x-data="{
         properties: {{ Js::from(array_values($properties)) }},
         open: false,
         search: '',
         selectedId: '',
         selectedName: '',
         get filteredProperties() {
             const q = this.search.trim().toLowerCase();
             if (!q) return this.properties;
             return this.properties.filter(p =>
                 (p.name && p.name.toLowerCase().includes(q)) ||
                 (p.id && String(p.id).toLowerCase().includes(q))
             );
         },
         toggle() {
             this.open = !this.open;
             if (this.open) {
                 this.$nextTick(() => this.$refs.ga4SearchInput?.focus());
             }
         },
         selectProperty(prop) {
             this.selectedId = String(prop.id);
             this.selectedName = prop.name;
             this.$wire.selectedPropertyId = String(prop.id);
             this.open = false;
             this.search = '';
         },
         clearSelection() {
             this.selectedId = '';
             this.selectedName = '';
             this.$wire.selectedPropertyId = '';
             this.search = '';
             this.open = true;
             this.$nextTick(() => this.$refs.ga4SearchInput?.focus());
         }
     }"
     @click.outside="open = false">

    <div class="flex items-center justify-between gap-2 mb-1.5">
        <span class="text-[10px] font-bold text-indigo-650 dark:text-indigo-400 uppercase tracking-wider">Select GA4 Property</span>
        <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500" x-text="properties.length + ' available'"></span>
    </div>

    <div class="flex gap-2 items-center">
        <!-- Trigger Button -->
        <button type="button"
                @click="toggle()"
                class="flex-1 min-w-0 flex items-center justify-between gap-2 py-2 px-3 text-[11px] rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-left focus:outline-none focus:ring-1 focus:ring-indigo-500 shadow-sm transition">
            <span class="truncate"
                  :class="selectedName ? 'font-semibold text-slate-800 dark:text-slate-100' : 'text-slate-400 dark:text-slate-500'"
                  x-text="selectedName ? selectedName + ' (' + selectedId + ')' : 'Select Property...'"></span>
            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-150"
                 :class="open ? 'rotate-180' : ''"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <!-- Save Button -->
        <button type="button"
                x-show="selectedId !== ''"
                style="display: none;"
                wire:click="saveGA4Property"
                wire:loading.attr="disabled"
                wire:target="saveGA4Property"
                class="py-2 px-4 border border-transparent bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-[11px] rounded-lg transition-all shrink-0 active:scale-95 shadow-sm disabled:opacity-50">
            <span wire:loading.remove wire:target="saveGA4Property">Save</span>
            <span wire:loading wire:target="saveGA4Property">Saving...</span>
        </button>
    </div>

    <!-- In-Flow Searchable List (never clipped by overflow-hidden parent cards) -->
    <div x-show="open"
         x-transition
         style="display: none;"
         class="mt-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-lg overflow-hidden">

        <!-- Search Input -->
        <div class="p-2 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/50 flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input x-ref="ga4SearchInput"
                   type="text"
                   x-model="search"
                   @keydown.escape.stop="open = false"
                   placeholder="Search property name or ID..."
                   class="flex-1 min-w-0 bg-transparent text-[11px] text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none py-1 px-1" />
            <button type="button"
                    x-show="search !== ''"
                    @click="search = ''; $refs.ga4SearchInput?.focus()"
                    class="text-[10px] font-bold text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 px-1.5 py-0.5 rounded">
                Clear
            </button>
        </div>

        <!-- Results List -->
        <div class="max-h-56 overflow-y-auto divide-y divide-slate-100/80 dark:divide-slate-800/60">
            <template x-for="prop in filteredProperties" :key="prop.id">
                <button type="button"
                        @click="selectProperty(prop)"
                        class="w-full px-3 py-2 text-left flex items-center justify-between gap-2 text-[11px] hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 transition-colors"
                        :class="selectedId === String(prop.id) ? 'bg-indigo-50 dark:bg-indigo-950/50 font-bold text-indigo-700 dark:text-indigo-300' : 'text-slate-700 dark:text-slate-200'">
                    <span class="truncate" x-text="prop.name"></span>
                    <span class="text-[10px] font-mono text-slate-400 dark:text-slate-500 shrink-0" x-text="prop.id"></span>
                </button>
            </template>

            <div x-show="filteredProperties.length === 0" class="px-3 py-4 text-center text-[11px] text-slate-400 dark:text-slate-500">
                No matching GA4 properties found.
            </div>
        </div>
    </div>
</div>
