<div x-data="{
        open: false,
        sending: false,
        sent: false,
        error: '',
        mode: 'reset_link',
        clientId: null,
        name: '',
        company: '',
        email: '',
        sharedPassword: '',
        copied: false,
        openModal(detail) {
            this.clientId = detail.clientId;
            this.name = detail.name || 'Client';
            this.company = detail.company || '';
            this.email = detail.email || '';
            this.mode = 'reset_link';
            this.sending = false;
            this.sent = false;
            this.error = '';
            this.sharedPassword = '';
            this.copied = false;
            this.open = true;
        },
        closeModal() {
            if (this.sending) return;
            this.open = false;
        },
        async submitInvite() {
            if (this.sending || !this.clientId) return;
            this.sending = true;
            this.error = '';
            try {
                const res = await $wire.sendClientAccessInvite(this.clientId, this.mode);
                if (res && res.ok) {
                    this.sent = true;
                    this.sharedPassword = res.shared_password || '';
                } else {
                    this.error = (res && res.error) ? res.error : 'Failed to send email.';
                }
            } catch (e) {
                this.error = 'Something went wrong while sending the email.';
            } finally {
                this.sending = false;
            }
        },
        copyPass() {
            if (!this.sharedPassword) return;
            navigator.clipboard?.writeText(this.sharedPassword);
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        }
    }"
    x-on:open-client-access-modal.window="openModal($event.detail)"
    x-on:keydown.escape.window="closeModal()"
    x-show="open"
    x-transition.opacity.duration.150ms
    style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.62); backdrop-filter: blur(4px); padding: 16px; overflow-y: auto;"
    class="flex items-center justify-center">

    <div x-on:click.outside="closeModal()"
         style="max-width: 500px; width: 100%; border-radius: 18px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);"
         class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">

        {{-- Header --}}
        <div style="background: linear-gradient(135deg, #0c4a60 0%, #135266 100%); padding: 18px 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.22); color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg style="width: 19px; height: 19px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                </div>
                <div style="min-width: 0;">
                    <div style="font-size: 15px; font-weight: 800; color: #ffffff; line-height: 1.25;">Send Portal Access Notification</div>
                    <div style="font-size: 12px; font-weight: 600; color: #bae6fd; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="company ? (name + ' • ' + company) : name"></div>
                </div>
            </div>
            <button type="button" x-on:click="closeModal()"
                    style="width: 30px; height: 30px; border-radius: 8px; background: rgba(255,255,255,0.12); color: #ffffff; border: none; font-size: 18px; font-weight: 700; line-height: 1; cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                &times;
            </button>
        </div>

        {{-- Body --}}
        <div style="padding: 20px 22px;">
            <template x-if="!sent">
                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <div style="padding: 11px 14px; border-radius: 12px; border: 1px solid #e2e8f0;" class="bg-slate-50 dark:bg-slate-800/60 dark:border-slate-700">
                        <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.7px; color: #64748b;">Recipient Email</div>
                        <div style="font-size: 13.5px; font-weight: 700; margin-top: 2px;" class="text-slate-900 dark:text-slate-100" x-text="email || 'No email found'"></div>
                    </div>

                    <div>
                        <div style="font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.7px; color: #64748b; margin-bottom: 10px;">Select Notification Type</div>
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <label x-on:click="mode = 'reset_link'"
                                   :style="'padding: 14px 15px; border-radius: 12px; cursor: pointer; display: flex; align-items: flex-start; gap: 12px; transition: all 150ms ease; ' + (mode === 'reset_link' ? 'border: 1.5px solid #135266; background-color: #f0fdfa; box-shadow: 0 0 0 3px rgba(19, 82, 102, 0.08);' : 'border: 1.5px solid #e2e8f0; background-color: #ffffff;')"
                                   class="dark:bg-slate-800/40 dark:border-slate-700">
                                <input type="radio" name="client_access_mode" value="reset_link" x-model="mode" style="position: absolute; opacity: 0; pointer-events: none;" />
                                <span :style="'width: 18px; height: 18px; border-radius: 9999px; margin-top: 2px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; transition: all 150ms ease; ' + (mode === 'reset_link' ? 'border: 2px solid #135266; background-color: #135266;' : 'border: 2px solid #cbd5e1; background-color: #ffffff;')">
                                    <span x-show="mode === 'reset_link'" style="width: 6px; height: 6px; border-radius: 9999px; background-color: #ffffff;"></span>
                                </span>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                                        <span style="font-size: 13.5px; font-weight: 800; color: #0f172a; line-height: 1.3;" class="dark:text-white">Send Reset Password Link</span>
                                        <span style="font-size: 10px; font-weight: 700; color: #135266; background-color: #ccfbf1; padding: 2px 8px; border-radius: 9999px; letter-spacing: 0.3px;">3 Days Valid</span>
                                    </div>
                                    <div style="font-size: 12px; color: #475569; margin-top: 4px; line-height: 1.45;" class="dark:text-slate-400">Emails a secure password reset link so the client can set their own password.</div>
                                </div>
                            </label>

                            <label x-on:click="mode = 'share_password'"
                                   :style="'padding: 14px 15px; border-radius: 12px; cursor: pointer; display: flex; align-items: flex-start; gap: 12px; transition: all 150ms ease; ' + (mode === 'share_password' ? 'border: 1.5px solid #135266; background-color: #f0f9ff; box-shadow: 0 0 0 3px rgba(19, 82, 102, 0.08);' : 'border: 1.5px solid #e2e8f0; background-color: #ffffff;')"
                                   class="dark:bg-slate-800/40 dark:border-slate-700">
                                <input type="radio" name="client_access_mode" value="share_password" x-model="mode" style="position: absolute; opacity: 0; pointer-events: none;" />
                                <span :style="'width: 18px; height: 18px; border-radius: 9999px; margin-top: 2px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; transition: all 150ms ease; ' + (mode === 'share_password' ? 'border: 2px solid #135266; background-color: #135266;' : 'border: 2px solid #cbd5e1; background-color: #ffffff;')">
                                    <span x-show="mode === 'share_password'" style="width: 6px; height: 6px; border-radius: 9999px; background-color: #ffffff;"></span>
                                </span>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                                        <span style="font-size: 13.5px; font-weight: 800; color: #0f172a; line-height: 1.3;" class="dark:text-white">Generate &amp; Share Password</span>
                                        <span style="font-size: 10px; font-weight: 700; color: #0369a1; background-color: #e0f2fe; padding: 2px 8px; border-radius: 9999px; letter-spacing: 0.3px;">Direct Login</span>
                                    </div>
                                    <div style="font-size: 12px; color: #475569; margin-top: 4px; line-height: 1.45;" class="dark:text-slate-400">Generates a new temporary password and emails the Portal URL, Email, and Password.</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <template x-if="error">
                        <div style="padding: 11px 14px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; font-size: 12px; font-weight: 600; color: #b91c1c;" x-text="error"></div>
                    </template>
                </div>
            </template>

            <template x-if="sent">
                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <div style="padding: 14px 16px; border-radius: 12px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46;">
                        <div style="font-size: 13px; font-weight: 800;" x-text="mode === 'share_password' ? 'Shared password email sent!' : '3-day password reset link sent!'"></div>
                        <div style="font-size: 12px; margin-top: 3px;">Email delivered to <strong x-text="email"></strong>.</div>
                    </div>

                    <template x-if="sharedPassword">
                        <div style="padding: 14px 16px; border-radius: 12px; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 12px;" class="bg-slate-50 dark:bg-slate-800/70 dark:border-slate-700">
                            <div style="min-width: 0;">
                                <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.7px; color: #64748b;">Generated Shared Password</div>
                                <div style="font-family: 'Courier New', Courier, monospace; font-size: 15px; font-weight: 800; color: #135266; margin-top: 3px;" class="dark:text-teal-300 select-all" x-text="sharedPassword"></div>
                            </div>
                            <button type="button" x-on:click="copyPass()"
                                    style="padding: 7px 14px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 12px; font-weight: 700; cursor: pointer; flex-shrink: 0;"
                                    class="bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-100 transition">
                                <span x-text="copied ? 'Copied!' : 'Copy'"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        {{-- Footer --}}
        <div style="padding: 14px 22px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: flex-end; gap: 10px;" class="bg-slate-50 dark:bg-slate-800/40 dark:border-slate-800">
            <button type="button" x-on:click="closeModal()"
                    style="padding: 9px 16px; border-radius: 10px; border: 1px solid #cbd5e1; font-size: 12px; font-weight: 700; cursor: pointer;"
                    class="bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 transition">
                <span x-text="sent ? 'Done' : 'Cancel'"></span>
            </button>
            <button type="button"
                    x-show="!sent"
                    x-on:click="submitInvite()"
                    :disabled="sending || !email"
                    style="background-color: #135266; color: #ffffff; padding: 9px 18px; border-radius: 10px; border: none; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;"
                    class="shadow-sm hover:opacity-95 disabled:opacity-50 transition">
                <span x-show="sending" class="animate-spin inline-block w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full"></span>
                <span x-text="sending ? 'Sending...' : (mode === 'share_password' ? 'Generate & Share Password' : 'Send Reset Password Link')"></span>
            </button>
        </div>
    </div>
</div>
