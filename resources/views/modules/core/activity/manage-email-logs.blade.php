@section('page_title', 'Email Dispatch Logs')

<div>
    <!-- Breadcrumbs -->
    <x-admin.breadcrumbs :items="['Email Logs' => null]" />

    {{-- Filters Card --}}
    <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-800/40 rounded-2xl p-4 mb-5 shadow-sm">
        <div class="flex flex-col gap-3">

            {{-- Row 1: Search + Status + PerPage --}}
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                {{-- Search --}}
                <div class="sm:col-span-2 relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input wire:model.live.debounce.300ms="search"
                           type="text"
                           autocomplete="off"
                           placeholder="Search by recipient email, subject or sender..."
                           class="block w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/40 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm transition duration-150" />
                </div>

                {{-- Status --}}
                <div>
                    <select wire:model.live="statusFilter"
                            class="block w-full px-3 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/40 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm transition duration-150">
                        <option value="" class="dark:bg-slate-900">All Statuses</option>
                        <option value="sent" class="dark:bg-slate-900">Sent</option>
                        <option value="failed" class="dark:bg-slate-900">Failed</option>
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

                <span class="text-[11px] font-extrabold uppercase tracking-widest text-slate-400 dark:text-slate-500 hidden sm:flex items-center whitespace-nowrap gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    Date Range
                </span>

                <div class="flex-1">
                    <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500 mb-1 sm:hidden">From</label>
                    <input wire:model.live="dateFrom"
                           type="date"
                           class="block w-full px-3 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/40 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm transition duration-150" />
                </div>

                <span class="text-slate-300 dark:text-slate-600 text-lg font-thin hidden sm:block">—</span>

                <div class="flex-1">
                    <label class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500 mb-1 sm:hidden">To</label>
                    <input wire:model.live="dateTo"
                           type="date"
                           class="block w-full px-3 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-700/40 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500 text-sm transition duration-150" />
                </div>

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

    {{-- Data Table --}}
    <x-admin.card>
        {{-- Skeleton Loader while filtering / searching / paginating --}}
        <div wire:loading wire:target="search, statusFilter, perPage, dateFrom, dateTo, clearFilters, nextPage, previousPage, gotoPage" class="w-full">
            <x-admin.table :headers="['Recipient & Website', 'Subject / Report ID', 'Status', 'Sender', 'Sent At', 'Actions']">
                @for($i = 0; $i < min(8, (int) ($perPage ?? 20)); $i++)
                    <tr class="animate-pulse">
                        <td class="px-6 py-4">
                            <div class="h-4 bg-slate-200 dark:bg-slate-700 rounded w-44"></div>
                            <div class="h-3 bg-slate-100 dark:bg-slate-800 rounded w-28 mt-1.5"></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="h-3.5 bg-slate-200 dark:bg-slate-700 rounded w-64"></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="h-5 bg-slate-200 dark:bg-slate-700 rounded-lg w-14"></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full bg-slate-200 dark:bg-slate-700 shrink-0"></div>
                                <div class="h-3.5 bg-slate-200 dark:bg-slate-700 rounded w-20"></div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="h-3 bg-slate-200 dark:bg-slate-700 rounded w-20"></div>
                            <div class="h-2.5 bg-slate-100 dark:bg-slate-800 rounded w-28 mt-1.5"></div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="h-7 w-7 bg-slate-200 dark:bg-slate-700 rounded-lg mx-auto"></div>
                        </td>
                    </tr>
                @endfor
            </x-admin.table>
        </div>

        <div wire:loading.remove wire:target="search, statusFilter, perPage, dateFrom, dateTo, clearFilters, nextPage, previousPage, gotoPage">
        @if($logs->isEmpty())
            <div class="text-center py-16">
                <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-slate-100 dark:bg-slate-800/60 flex items-center justify-center">
                    <svg class="w-8 h-8 text-slate-300 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-300 mb-1">No Email Logs Found</h3>
                <p class="text-xs text-slate-400 dark:text-slate-500 max-w-xs mx-auto">
                    @if($hasActiveFilters)
                        No records match your current filters.
                        <button wire:click="clearFilters" class="text-indigo-500 hover:underline ml-1">Clear filters</button>
                    @else
                        No email activities have been recorded yet.
                    @endif
                </p>
            </div>
        @else
            <x-admin.table :headers="['Recipient & Website', 'Subject / Report ID', 'Status', 'Sender', 'Sent At', 'Actions']">
                @foreach($logs as $log)
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/10 transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-slate-800 dark:text-slate-200 text-sm">
                                {{ $log->recipient_email }}
                            </div>
                            @if($log->report?->website)
                                <div class="text-xs text-indigo-500 font-medium">
                                    {{ $log->report->website->site_name }}
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                {{ $log->subject }}
                            </div>
                            @if($log->report_id)
                                <div class="text-[10px] text-slate-400 dark:text-slate-500 mt-0.5">
                                    Report: <a href="{{ route('admin.maintenance.view', $log->report_id) }}" class="underline hover:text-indigo-500">#{{ $log->report_id }}</a>
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($log->status === 'sent')
                                <span class="px-2.5 py-1 text-[10px] font-extrabold rounded-lg uppercase tracking-wider bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                    Sent
                                </span>
                            @else
                                <span class="px-2.5 py-1 text-[10px] font-extrabold rounded-lg uppercase tracking-wider bg-rose-500/10 text-rose-600 dark:text-rose-400 block w-fit" title="{{ $log->error_message }}">
                                    Failed
                                </span>
                                @if($log->error_message)
                                    <p class="text-[10px] text-rose-500 mt-1 max-w-xs truncate" title="{{ $log->error_message }}">
                                        {{ $log->error_message }}
                                    </p>
                                @endif
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full bg-indigo-500/10 flex items-center justify-center shrink-0">
                                    <span class="text-[10px] font-extrabold text-indigo-600 dark:text-indigo-400">
                                        {{ strtoupper(substr($log->sender->name ?? 'S', 0, 1)) }}
                                    </span>
                                </div>
                                <span class="text-sm font-medium text-slate-700 dark:text-slate-300">{{ $log->sender->name ?? 'System' }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-xs text-slate-400 dark:text-slate-500 font-medium">{{ $log->created_at->diffForHumans() }}</span>
                            <p class="text-[10px] text-slate-300 dark:text-slate-600 mt-0.5">{{ $log->created_at->format('d M Y, h:i A') }}</p>
                        </td>
                        <td class="px-6 py-4 text-center">
                            @php
                                $previewBody = (string) ($log->body ?? '');
                                if ($previewBody !== '' && str_contains($previewBody, 'cid:')) {
                                    $previewBody = preg_replace('/cid:[^"\'\s)]*Aspire_Logo-01-White-2\.png[^"\'\s)]*/i', asset('Aspire_Logo-01-White-2.png'), $previewBody);
                                    $previewBody = preg_replace('/cid:[^"\'\s)]*aspire-triangle-watermark\.png[^"\'\s)]*/i', asset('aspire-triangle-watermark.png'), $previewBody);
                                }
                            @endphp
                            <button type="button"
                                    @click="$dispatch('open-email-log-modal', {
                                        recipient: {{ Js::from($log->recipient_email) }},
                                        website: {{ Js::from($log->report?->website?->site_name ?? '') }},
                                        subject: {{ Js::from($log->subject) }},
                                        status: {{ Js::from($log->status) }},
                                        sender: {{ Js::from($log->sender->name ?? 'System') }},
                                        sentAt: {{ Js::from($log->created_at->format('d M Y, h:i A')) }},
                                        errorMessage: {{ Js::from($log->error_message ?? '') }},
                                        body: {{ Js::from($previewBody) }}
                                    })"
                                    class="inline-flex items-center justify-center p-2 rounded-xl text-slate-500 hover:text-[#135266] hover:bg-slate-100 dark:text-slate-400 dark:hover:text-teal-300 dark:hover:bg-slate-800/60 transition cursor-pointer"
                                    title="View Email Log">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>

            <div class="mt-6">
                {{ $logs->links() }}
            </div>
        @endif
        </div>
    </x-admin.card>

    {{-- View Email Log Modal --}}
    <div x-data="{
            open: false,
            recipient: '',
            website: '',
            subject: '',
            status: '',
            sender: '',
            sentAt: '',
            errorMessage: '',
            body: '',
            openModal(d) {
                this.recipient = d.recipient || '';
                this.website = d.website || '';
                this.subject = d.subject || '';
                this.status = d.status || '';
                this.sender = d.sender || 'System';
                this.sentAt = d.sentAt || '';
                this.errorMessage = d.errorMessage || '';
                this.body = d.body || '';
                this.open = true;
            }
        }"
        x-on:open-email-log-modal.window="openModal($event.detail)"
        x-on:keydown.escape.window="open = false"
        x-show="open"
        x-transition.opacity.duration.150ms
        style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.62); backdrop-filter: blur(4px); padding: 16px; overflow-y: auto;"
        class="flex items-center justify-center">

        <div x-on:click.outside="open = false"
             style="max-width: 780px; width: 100%; max-height: 90vh; display: flex; flex-direction: column; border-radius: 18px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);"
             class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">

            <div style="background: linear-gradient(135deg, #0c4a60 0%, #135266 100%); padding: 16px 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-shrink: 0;">
                <div style="min-width: 0;">
                    <div style="font-size: 15px; font-weight: 800; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="subject || 'Email Log Details'"></div>
                    <div style="font-size: 12px; color: #bae6fd; margin-top: 2px;" x-text="recipient + (website ? (' • ' + website) : '')"></div>
                </div>
                <button type="button" x-on:click="open = false"
                        style="width: 30px; height: 30px; border-radius: 8px; background: rgba(255,255,255,0.12); color: #ffffff; border: none; font-size: 18px; font-weight: 700; cursor: pointer; flex-shrink: 0;">
                    &times;
                </button>
            </div>

            <div style="padding: 16px 22px; overflow-y: auto; flex: 1 1 auto;" class="space-y-4">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px;">
                    <div style="padding: 10px 12px; border-radius: 10px; border: 1px solid #e2e8f0;" class="bg-slate-50 dark:bg-slate-800/60 dark:border-slate-700">
                        <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: #64748b;">Sender</div>
                        <div style="font-size: 12.5px; font-weight: 700; margin-top: 2px;" class="text-slate-800 dark:text-slate-100" x-text="sender"></div>
                    </div>
                    <div style="padding: 10px 12px; border-radius: 10px; border: 1px solid #e2e8f0;" class="bg-slate-50 dark:bg-slate-800/60 dark:border-slate-700">
                        <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: #64748b;">Status</div>
                        <div style="font-size: 12.5px; font-weight: 800; margin-top: 2px; text-transform: uppercase;" :style="status === 'sent' ? 'color: #059669;' : 'color: #e11d48;'" x-text="status"></div>
                    </div>
                    <div style="padding: 10px 12px; border-radius: 10px; border: 1px solid #e2e8f0;" class="bg-slate-50 dark:bg-slate-800/60 dark:border-slate-700">
                        <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; color: #64748b;">Sent At</div>
                        <div style="font-size: 12.5px; font-weight: 700; margin-top: 2px;" class="text-slate-800 dark:text-slate-100" x-text="sentAt"></div>
                    </div>
                </div>

                <template x-if="errorMessage">
                    <div style="padding: 12px 14px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 12px; font-weight: 600;" x-text="errorMessage"></div>
                </template>

                <div>
                    <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; color: #64748b; margin-bottom: 8px;">Email Body Preview</div>
                    <template x-if="body">
                        <iframe :srcdoc="'<base target=&quot;_blank&quot;>' + (body || '')" sandbox="allow-popups allow-popups-to-escape-sandbox" style="width: 100%; height: 420px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;"></iframe>
                    </template>
                    <template x-if="!body">
                        <div style="padding: 28px; border-radius: 12px; border: 1px dashed #cbd5e1; text-align: center; font-size: 12.5px; color: #64748b;">
                            Email body was not recorded for this older log entry. All newly sent emails will display their full HTML preview here.
                        </div>
                    </template>
                </div>
            </div>

            <div style="padding: 12px 22px; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; flex-shrink: 0;" class="bg-slate-50 dark:bg-slate-800/40 dark:border-slate-800">
                <button type="button" x-on:click="open = false"
                        style="padding: 8px 18px; border-radius: 10px; background: #135266; color: #ffffff; border: none; font-size: 12px; font-weight: 700; cursor: pointer;">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>
