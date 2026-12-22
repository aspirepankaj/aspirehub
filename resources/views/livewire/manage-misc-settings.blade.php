<div class="max-w-3xl">
    <form wire:submit.prevent="save"
          class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800">
            <h2 class="text-base font-bold text-[#135266] dark:text-slate-100">Misc Settings</h2>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mt-1">
                Configure admin alert recipients and notification preferences.
            </p>
        </div>

        <div class="p-6 space-y-6">
            @if ($saved)
                <div class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    Misc settings saved successfully.
                </div>
            @endif

            {{-- Admin Email --}}
            <div>
                <label for="misc-admin-email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                    Admin Email
                </label>
                <input id="misc-admin-email"
                       type="email"
                       wire:model.defer="adminEmail"
                       placeholder="alerts@aspiredigitalsolutions.com"
                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-4 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#135266] focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-[#135266]/15 transition" />
                @error('adminEmail')
                    <p class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                    Notification emails for system and integration alerts will be sent to this address.
                </p>
            </div>

            {{-- Service Disconnect Notification --}}
            <div x-data="{ enabled: $wire.entangle('enableServiceDisconnectNotification') }"
                 class="flex items-start justify-between gap-4 p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <label for="enable-service-disconnect-notification"
                               x-on:click="enabled = !enabled"
                               class="block text-sm font-bold text-slate-800 dark:text-slate-100 cursor-pointer">
                            Service Disconnect Notification
                        </label>
                        <span x-show="enabled"
                              style="display: none; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; padding: 2px 8px; border-radius: 9999px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">
                            Enabled
                        </span>
                        <span x-show="!enabled"
                              style="display: none; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; padding: 2px 8px; border-radius: 9999px; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                            Disabled
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Send alert notifications when a connected client integration disconnects or loses access.
                    </p>
                </div>

                <button id="enable-service-disconnect-notification"
                        type="button"
                        role="switch"
                        :aria-checked="enabled ? 'true' : 'false'"
                        x-on:click="enabled = !enabled"
                        :style="'position: relative; width: 46px; height: 26px; border-radius: 9999px; border: none; padding: 3px; cursor: pointer; flex-shrink: 0; transition: background-color 180ms ease; display: inline-flex; align-items: center; background-color: ' + (enabled ? '#135266' : '#cbd5e1') + ';'">
                    <span :style="'width: 20px; height: 20px; border-radius: 9999px; background-color: #ffffff; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.25); transition: transform 180ms ease; display: block; transform: translateX(' + (enabled ? '20px' : '0px') + ');'"></span>
                </button>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end">
            <button type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#135266] hover:bg-[#0f4252] text-white text-xs font-bold shadow-sm disabled:opacity-60 transition cursor-pointer">
                <span wire:loading wire:target="save" class="inline-block w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                <span wire:loading.remove wire:target="save">Save Settings</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    </form>
</div>
