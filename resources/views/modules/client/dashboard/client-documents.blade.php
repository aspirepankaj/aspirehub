<div x-data="{ addOpen: false }"
     x-on:close-client-resource-modal.window="addOpen = false"
     x-on:keydown.escape.window="addOpen = false">

    <div class="mb-6 sm:mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-extrabold uppercase tracking-[0.3em] text-[#135266]">
                Resources
            </div>
            <h1 class="mt-2 text-2xl font-medium tracking-tight text-[#135266] dark:text-white">
                Your files, always accessible.
            </h1>
            <p class="mt-2 sm:mt-3 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Reports, invoices, contracts, and guides — all in one place.
            </p>
        </div>

        <button type="button"
                x-on:click="addOpen = true"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#135266] hover:bg-[#0f4252] text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer self-start sm:self-auto shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span>Add New Resource</span>
        </button>
    </div>

    <!-- Alert Messages -->
    @if (session()->has('success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-xs sm:text-sm font-semibold flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            {{ session('success') }}
        </div>
    @endif
    @if (session()->has('error'))
        <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-600 dark:text-red-400 text-xs sm:text-sm font-semibold flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            {{ session('error') }}
        </div>
    @endif

    <!-- Search & Tabs -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <!-- Search -->
        <div class="relative flex items-center flex-1 max-w-md w-full">
            <svg class="absolute left-3 w-4 h-4 text-slate-450 dark:text-slate-500 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input type="text" wire:model.live.debounce.350ms="search" placeholder="Search resources..."
                class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/60 text-slate-900 dark:text-white text-xs sm:text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/40" />
        </div>
    </div>

    <!-- Documents Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse ($documents as $doc)
            @php
                $sizeInMb = number_format($doc->file_size / (1024 * 1024), 1);
                $formattedDate = \Carbon\Carbon::parse($doc->created_at)->format('M j, Y');
            @endphp
            <div class="bg-white dark:bg-slate-900/60 rounded-2xl border border-slate-200 dark:border-slate-800/60 p-4 flex items-center justify-between shadow-sm hover:border-slate-350 dark:hover:border-slate-750 transition duration-150 overflow-hidden">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <!-- Icon based on extension -->
                    <div class="w-10 h-10 sm:w-11 sm:h-11 shrink-0 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-750/30 flex items-center justify-center text-slate-500 dark:text-slate-400">
                        @if ($doc->resource_type === 'link')
                            <svg class="w-5 h-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                            </svg>
                        @elseif ($doc->file_type === 'pdf')
                            <svg class="w-5 h-5 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        @elseif (in_array($doc->file_type, ['xlsx', 'xls', 'csv']))
                            <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        @elseif (in_array($doc->file_type, ['zip', 'rar']))
                            <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                            </svg>
                        @else
                            <svg class="w-5 h-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <h4 class="text-xs sm:text-sm font-bold text-slate-850 dark:text-slate-200 truncate" title="{{ $doc->title }}">
                            {{ $doc->title }}
                        </h4>
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wide mt-1 truncate">
                            {{ $doc->category }} 
                            @if($doc->resource_type !== 'link')
                                &bull; {{ $sizeInMb }} MB 
                            @endif
                            &bull; {{ $formattedDate }}
                        </p>
                        @if ($doc->website_name)
                            <p class="text-[10px] text-indigo-500 dark:text-indigo-400 font-semibold mt-0.5 truncate">
                                Site: {{ $doc->website_name }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-1 shrink-0 ml-2">
                    @if ($doc->resource_type === 'link')
                        <a href="{{ $doc->url }}" target="_blank"
                            class="inline-flex items-center justify-center p-2 rounded-xl text-indigo-500 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 transition"
                            title="Open Link">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </a>
                    @else
                        <!-- Preview -->
                        @if ($doc->file_path)
                            <a href="{{ asset('storage/' . $doc->file_path) }}" target="_blank"
                                class="inline-flex items-center justify-center p-2 rounded-xl text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/60 transition"
                                title="Preview file">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </a>
                        @endif

                        <!-- Download -->
                        <button type="button" wire:click="downloadDocument({{ $doc->id }})"
                            class="inline-flex items-center justify-center p-2 rounded-xl text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800/60 transition"
                            title="Download file">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 260px;"
                 class="col-span-full rounded-2xl border border-dashed border-slate-300 dark:border-slate-800 bg-white dark:bg-slate-900/40 px-6 py-16 text-center">
                <button type="button"
                        x-on:click="addOpen = true"
                        title="Add New Resource"
                        style="display: inline-flex; align-items: center; justify-content: center; margin: 0 auto;"
                        class="text-slate-300 dark:text-slate-600 hover:text-[#135266] transition cursor-pointer">
                    <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 13h6m-3-3v6m-9 1V4a2 2 0 012-2h6l2 2h6a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                    </svg>
                </button>
                <h3 class="mt-4 text-sm font-medium text-slate-850 dark:text-slate-300">No Resources Found</h3>
                <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">There are currently no resources or links added for your account.</p>
            </div>
        @endforelse
    </div>

    {{-- Add Resource Modal (0ms Instant Open/Close, Teleported to Body) --}}
    <template x-teleport="body">
    <div style="display: none; position: fixed; top: 0; right: 0; bottom: 0; left: 0; width: 100vw; height: 100vh; z-index: 9990; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;"
         :style="'position: fixed; top: 0; right: 0; bottom: 0; left: 0; width: 100vw; height: 100vh; z-index: 9990; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); align-items: center; justify-content: center; padding: 16px; box-sizing: border-box; display: ' + (addOpen ? 'flex' : 'none') + ';'"
         x-on:click.self="addOpen = false">
        <div style="margin: auto;" class="w-full max-w-lg bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div style="background: linear-gradient(135deg, #135266 0%, #0f3f4f 100%);" class="px-6 py-4 flex items-center justify-between gap-4">
                <div>
                    <div style="color: #99f6e4;" class="text-[10.5px] font-bold uppercase tracking-wider">Client Resources</div>
                    <div class="text-sm font-bold text-white mt-0.5">Add New Resource</div>
                </div>
                <button type="button"
                        x-on:click="addOpen = false"
                        class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form wire:submit.prevent="saveResource" class="p-6 space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Resource Title</label>
                    <input type="text"
                           wire:model.defer="title"
                           placeholder="e.g. Brand Guidelines / Contract / Analytics Sheet"
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:border-[#135266] focus:bg-white dark:focus:bg-slate-900 focus:outline-none transition" />
                    @error('title') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </div>

                @if(!empty($clientWebsites) && count($clientWebsites) > 0)
                    <div x-data="{
                            ddOpen: false,
                            selectedId: $wire.entangle('website_id'),
                            sites: {{ \Illuminate\Support\Js::from($clientWebsites) }},
                            selectedLabel() {
                                if (!this.selectedId) return 'All / Account-Level Resource';
                                const found = this.sites.find(s => String(s.id) === String(this.selectedId));
                                return found ? found.site_name : 'All / Account-Level Resource';
                            }
                         }"
                         @click.outside="ddOpen = false"
                         class="relative">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Website (Optional)</label>
                        <button type="button"
                                x-on:click="ddOpen = !ddOpen"
                                class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 flex items-center justify-between gap-2 focus:border-[#135266] focus:outline-none transition cursor-pointer text-left">
                            <span class="truncate" x-text="selectedLabel()"></span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform" :class="ddOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="ddOpen"
                             style="display: none;"
                             class="absolute left-0 right-0 mt-1.5 z-50 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-xl py-1.5 max-h-52 overflow-y-auto">
                            <button type="button"
                                    x-on:click="selectedId = ''; ddOpen = false"
                                    :class="!selectedId ? 'bg-[#e8f4f7] text-[#135266] font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 font-medium'"
                                    class="w-full text-left px-3.5 py-2 text-xs sm:text-sm transition cursor-pointer flex items-center justify-between">
                                <span>All / Account-Level Resource</span>
                                <svg x-show="!selectedId" class="w-4 h-4 text-[#135266]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            </button>
                            <template x-for="cw in sites" :key="cw.id">
                                <button type="button"
                                        x-on:click="selectedId = String(cw.id); ddOpen = false"
                                        :class="String(selectedId) === String(cw.id) ? 'bg-[#e8f4f7] text-[#135266] font-bold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 font-medium'"
                                        class="w-full text-left px-3.5 py-2 text-xs sm:text-sm transition cursor-pointer flex items-center justify-between">
                                    <span x-text="cw.site_name"></span>
                                    <svg x-show="String(selectedId) === String(cw.id)" class="w-4 h-4 text-[#135266]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                </button>
                            </template>
                        </div>
                        @error('website_id') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div x-data="{ rtype: $wire.entangle('resource_type') }">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Resource Type</label>
                    <div class="grid grid-cols-2 gap-2.5 mb-3">
                        <button type="button"
                                x-on:click="rtype = 'file'"
                                :class="rtype === 'file' ? 'bg-[#e8f4f7] border-[#135266] text-[#135266]' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300'"
                                class="py-2 px-3 rounded-xl border text-xs font-bold transition cursor-pointer">
                            Upload File
                        </button>
                        <button type="button"
                                x-on:click="rtype = 'link'"
                                :class="rtype === 'link' ? 'bg-[#e8f4f7] border-[#135266] text-[#135266]' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300'"
                                class="py-2 px-3 rounded-xl border text-xs font-bold transition cursor-pointer">
                            External Link (URL)
                        </button>
                    </div>

                    <div x-show="rtype === 'file'">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Select File (Max 50MB)</label>
                        <input type="file"
                               wire:model="file"
                               class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#135266] file:text-white hover:file:bg-[#0f4252] cursor-pointer" />
                        <div wire:loading wire:target="file" class="mt-1.5 text-xs font-semibold text-[#135266]">Uploading file...</div>
                        @error('file') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="rtype === 'link'" style="display: none;">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Resource URL</label>
                        <input type="url"
                               wire:model.defer="url"
                               placeholder="https://docs.google.com/..."
                               class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-3.5 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:border-[#135266] focus:bg-white dark:focus:bg-slate-900 focus:outline-none transition" />
                        @error('url') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2.5">
                    <button type="button"
                            x-on:click="addOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="saveResource, file"
                            class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#135266] hover:bg-[#0f4252] text-white text-xs font-bold shadow-sm disabled:opacity-60 transition cursor-pointer">
                        <span wire:loading wire:target="saveResource" class="inline-block w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <span>Save Resource</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    </template>
</div>
