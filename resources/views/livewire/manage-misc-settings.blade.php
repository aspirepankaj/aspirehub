<div class="max-w-3xl">
    <form wire:submit.prevent="save"
          autocomplete="off"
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

            {{-- Admin Email & CC Email (Multi-Email Comma-Separated Tag Inputs) --}}
            @foreach ([
                [
                    'id' => 'misc-admin-email',
                    'prop' => 'adminEmail',
                    'label' => 'Admin Email(s)',
                    'placeholder' => 'admin1@domain.com, admin2@domain.com',
                    'help' => 'Separate multiple email addresses with commas (,) or press Enter. Primary alert emails will be sent to all listed addresses.',
                ],
                [
                    'id' => 'misc-admin-cc-email',
                    'prop' => 'adminCcEmail',
                    'label' => 'CC Email(s)',
                    'placeholder' => 'cc1@domain.com, cc2@domain.com',
                    'help' => 'Optional comma-separated CC recipients for admin alert emails.',
                ],
            ] as $emailField)
                <div wire:key="{{ $emailField['id'] }}"
                     x-data="{
                        rawValue: $wire.entangle('{{ $emailField['prop'] }}'),
                        draft: '',
                        focused: false,
                        emails: [],
                        init() {
                            this.syncFromRaw(this.rawValue);
                            this.$watch('rawValue', (val) => this.syncFromRaw(val));
                        },
                        syncFromRaw(val) {
                            const parsed = String(val || '')
                                .split(',')
                                .map(e => e.trim())
                                .filter(e => e.length > 0);
                            this.emails = parsed.filter((e, idx, arr) => arr.findIndex(x => x.toLowerCase() === e.toLowerCase()) === idx);
                        },
                        commitDraft() {
                            const parts = String(this.draft || '')
                                .split(',')
                                .map(e => e.trim())
                                .filter(e => e.length > 0);
                            if (parts.length > 0) {
                                parts.forEach(p => {
                                    if (!this.emails.some(x => x.toLowerCase() === p.toLowerCase())) {
                                        this.emails.push(p);
                                    }
                                });
                                this.rawValue = this.emails.join(', ');
                            }
                            this.draft = '';
                        },
                        removeEmail(idx) {
                            this.emails.splice(idx, 1);
                            this.rawValue = this.emails.join(', ');
                        },
                        isValidEmail(email) {
                            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
                        },
                        handleKeydown(e) {
                            if (e.key === 'Enter' || e.key === ',') {
                                e.preventDefault();
                                this.commitDraft();
                            } else if (e.key === 'Backspace' && this.draft === '' && this.emails.length > 0) {
                                this.removeEmail(this.emails.length - 1);
                            }
                        }
                     }">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <label for="{{ $emailField['id'] }}" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            {{ $emailField['label'] }}
                        </label>
                        <span x-show="emails.length > 0"
                              style="display: none; font-size: 11px; font-weight: 700; padding: 2px 9px; border-radius: 9999px; background: #f0f7f9; color: #135266; border: 1px solid #cce5ec;"
                              x-text="emails.length + (emails.length === 1 ? ' Recipient' : ' Recipients')"></span>
                    </div>

                    <div x-on:click="$refs.emailInput.focus()"
                         :style="'min-height: 46px; display: flex; flex-wrap: wrap; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 12px; cursor: text; transition: all 150ms ease; border: 1px solid ' + (focused ? '#135266' : '#cbd5e1') + '; background: ' + (focused ? '#ffffff' : '#f8fafc') + '; box-shadow: ' + (focused ? '0 0 0 3px rgba(19, 82, 102, 0.12)' : 'none') + ';'"
                         class="dark:bg-slate-800/60 dark:border-slate-700">
                        <template x-for="(email, idx) in emails" :key="email + '-' + idx">
                            <span :style="'display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 8px; font-size: 12.5px; font-weight: 600; line-height: 1.2; border: 1px solid ' + (isValidEmail(email) ? '#bfe0ea' : '#fecaca') + '; background: ' + (isValidEmail(email) ? '#e8f4f7' : '#fef2f2') + '; color: ' + (isValidEmail(email) ? '#135266' : '#b91c1c') + ';'">
                                <span x-text="email"></span>
                                <button type="button"
                                        x-on:click.stop="removeEmail(idx)"
                                        title="Remove email"
                                        style="display: inline-flex; align-items: center; justify-content: center; width: 16px; height: 16px; border-radius: 9999px; border: none; background: rgba(19, 82, 102, 0.12); color: inherit; cursor: pointer; padding: 0; font-size: 12px; line-height: 1;">
                                    &times;
                                </button>
                            </span>
                        </template>

                        <input id="{{ $emailField['id'] }}"
                               name="tag_input_{{ $loop->index }}"
                               x-ref="emailInput"
                               type="text"
                               autocomplete="one-time-code"
                               data-lpignore="true"
                               data-1p-ignore="true"
                               x-model="draft"
                               x-on:focus="focused = true"
                               x-on:blur="focused = false; commitDraft()"
                               x-on:keydown="handleKeydown($event)"
                               x-on:paste.prevent="
                                   const pasted = (($event.clipboardData || window.clipboardData).getData('text') || '');
                                   const el = $refs.emailInput;
                                   const start = el.selectionStart ?? draft.length;
                                   const end = el.selectionEnd ?? draft.length;
                                   draft = draft.slice(0, start) + pasted + draft.slice(end);
                                   if (/[,\n\r;]/.test(pasted)) {
                                       draft = draft.replace(/[\n\r;]+/g, ',');
                                       commitDraft();
                                   }
                               "
                               :placeholder="emails.length === 0 ? '{{ $emailField['placeholder'] }}' : 'Add another email...'"
                               style="flex: 1; min-width: 190px; border: none; outline: none; box-shadow: none; background: transparent; font-size: 13.5px; font-weight: 500; padding: 4px 2px; color: inherit;"
                               class="text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-0" />
                    </div>

                    @error($emailField['prop'])
                        <p class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                    <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                        {{ $emailField['help'] }}
                    </p>
                </div>
            @endforeach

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
