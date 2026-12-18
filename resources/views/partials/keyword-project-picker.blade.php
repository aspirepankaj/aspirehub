<div x-data="{
        open: false,
        search: '',
        selectedId: '',
        selectedLabel: 'Select Project...',
        selectedIsSub: false,
        panelStyle: '',
        items: @js($projects),
        get filteredItems() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.items;
            return this.items.filter(item => {
                const name = (item.name || '').toLowerCase();
                const parent = (item.parent_name || '').toLowerCase();
                const sub = (item.sub_name || '').toLowerCase();
                return name.includes(q) || parent.includes(q) || sub.includes(q);
            });
        },
        toggle() {
            if (this.open) {
                this.open = false;
                return;
            }
            this.updatePosition();
            this.open = true;
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },
        updatePosition() {
            const btn = this.$refs.triggerBtn;
            if (!btn) return;
            const rect = btn.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            const openUp = spaceBelow < 280 && rect.top > spaceBelow;
            const width = Math.max(rect.width, 280);
            const left = Math.min(rect.left, window.innerWidth - width - 12);
            if (openUp) {
                const bottom = window.innerHeight - rect.top + 6;
                this.panelStyle = `position: fixed; left: ${Math.max(8, left)}px; bottom: ${bottom}px; width: ${width}px; z-index: 9999;`;
            } else {
                const top = rect.bottom + 6;
                this.panelStyle = `position: fixed; left: ${Math.max(8, left)}px; top: ${top}px; width: ${width}px; z-index: 9999;`;
            }
        },
        pick(item) {
            this.selectedId = item.id;
            this.selectedIsSub = !!item.is_sub;
            this.selectedLabel = item.is_sub
                ? (item.parent_name + ' → ' + (item.sub_name || item.name))
                : item.name;
            $wire.set('keywordProjectId', item.id, false);
            this.open = false;
        }
    }"
    x-on:keydown.escape.window="open = false"
    x-on:scroll.window="if (open) updatePosition()"
    x-on:resize.window="if (open) updatePosition()"
    class="relative w-full"
    wire:key="keyword-picker-wrap-{{ $integrationKey }}"
>
    <div class="flex gap-2 items-center">
        <button type="button"
                x-ref="triggerBtn"
                x-on:click="toggle()"
                class="flex-1 min-w-0 flex items-center justify-between gap-2 py-2 px-3 text-[11px] rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:border-purple-400 focus:outline-none focus:ring-1 focus:ring-purple-500 shadow-sm text-left transition cursor-pointer">
            <span class="flex items-center gap-1.5 min-w-0 truncate">
                <template x-if="selectedIsSub">
                    <span class="px-1.5 py-0.5 rounded bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 text-[9px] font-extrabold uppercase shrink-0">Sub</span>
                </template>
                <span class="truncate font-semibold" x-text="selectedLabel"></span>
            </span>
            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <button type="button"
                x-show="selectedId !== ''"
                style="display: none;"
                wire:click="saveKeywordProject"
                wire:loading.attr="disabled"
                wire:target="saveKeywordProject"
                wire:key="save-btn-keyword-{{ $integrationKey }}"
                class="py-2 px-4 border border-transparent bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-[11px] rounded-lg transition-all shrink-0 active:scale-95 shadow-sm cursor-pointer">
            <span wire:loading.remove wire:target="saveKeywordProject">Save</span>
            <span wire:loading wire:target="saveKeywordProject">Saving...</span>
        </button>
    </div>

    {{-- Teleported Fixed Dropdown (never clipped by card overflow-hidden) --}}
    <template x-teleport="body">
        <div x-show="open"
             x-transition.opacity.duration.120ms
             x-on:click.outside="if (!$refs.triggerBtn.contains($event.target)) open = false"
             :style="panelStyle + ' display: flex; flex-direction: column; max-height: 300px; overflow: hidden;'"
             style="display: none;"
             class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-2xl">
            {{-- Search Input --}}
            <div style="flex-shrink: 0; padding: 8px; border-bottom: 1px solid #e2e8f0;" class="bg-slate-50 dark:bg-slate-800/80 dark:border-slate-700">
                <div style="position: relative; display: flex; align-items: center;">
                    <svg style="position: absolute; left: 10px; pointer-events: none; width: 14px; height: 14px;" class="text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="text"
                           x-ref="searchInput"
                           x-model="search"
                           placeholder="Search project or sub-account..."
                           style="padding-left: 30px; padding-right: 28px;"
                           class="w-full py-1.5 text-[11px] rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-1 focus:ring-purple-500" />
                    <button type="button"
                            x-show="search !== ''"
                            x-on:click="search = ''; $refs.searchInput?.focus()"
                            style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%);"
                            class="text-slate-400 hover:text-slate-600 text-sm font-bold leading-none cursor-pointer">
                        &times;
                    </button>
                </div>
            </div>

            {{-- Scrollable Hierarchical List --}}
            <div style="flex: 1 1 auto; overflow-y: auto; max-height: 244px; padding: 6px;" class="space-y-0.5">
                <template x-if="filteredItems.length === 0">
                    <div class="px-3 py-4 text-center text-[11px] text-slate-400">
                        No matching projects or sub-accounts found.
                    </div>
                </template>

                <template x-for="item in filteredItems" :key="item.id">
                    <button type="button"
                            x-on:click="pick(item)"
                            :style="item.is_sub ? 'padding-left: 24px;' : 'padding-left: 10px;'"
                            :class="selectedId === item.id ? 'bg-purple-50 dark:bg-purple-950/40 text-purple-800 dark:text-purple-200' : 'hover:bg-slate-50 dark:hover:bg-slate-800/70 text-slate-700 dark:text-slate-200'"
                            class="w-full flex items-center justify-between gap-2 py-1.5 pr-2.5 rounded-lg text-left transition cursor-pointer">
                        <div class="flex items-center gap-2 min-w-0">
                            <template x-if="item.is_sub">
                                <span style="display: inline-block; width: 10px; height: 10px; border-left: 2px solid #c084fc; border-bottom: 2px solid #c084fc; border-bottom-left-radius: 3px; margin-top: -4px; flex-shrink: 0;"></span>
                            </template>
                            <template x-if="!item.is_sub">
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                </svg>
                            </template>

                            <div class="min-w-0">
                                <div class="text-[11px] truncate" :class="item.is_sub ? 'font-semibold' : 'font-bold'" x-text="item.is_sub ? (item.sub_name || item.name) : item.name"></div>
                                <template x-if="item.is_sub && search.trim() !== ''">
                                    <div class="text-[9px] text-slate-400 truncate" x-text="'under ' + item.parent_name"></div>
                                </template>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <template x-if="item.is_connected">
                                <span :title="item.connected_site ? ('Connected to ' + item.connected_site) : 'Already connected'"
                                      style="background-color: #dcfce7; color: #15803d; padding: 2px 6px; border-radius: 6px; font-size: 9px; font-weight: 800; display: inline-flex; align-items: center; gap: 3px;">
                                    <span style="width: 5px; height: 5px; border-radius: 9999px; background-color: #16a34a; display: inline-block;"></span>
                                    Connected
                                </span>
                            </template>
                            <template x-if="item.keywords_count !== null && item.keywords_count !== undefined">
                                <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold"
                                      :class="item.is_sub ? 'bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
                                      x-text="item.keywords_count + ' kw'"></span>
                            </template>
                            <template x-if="!item.is_sub && item.has_subs">
                                <span class="px-1.5 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-300 text-[9px] font-bold">Main</span>
                            </template>
                        </div>
                    </button>
                </template>
            </div>
        </div>
    </template>
</div>
