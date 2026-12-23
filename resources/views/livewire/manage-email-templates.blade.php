<div x-data="{
         templates: {{ Js::from($templatesList) }},
         previewShells: {{ Js::from($previewShells) }},
         customPreviewShell: {{ Js::from($customPreviewShell) }},
         sampleVars: {{ Js::from($sampleVars) }},
         drawerOpen: false,
         createMode: false,
         previewOpen: false,
         placeholdersCsv: '',
         saving: false,
         resetting: false,
         sendingTest: false,
         testEmail: {{ Js::from($defaultTestEmail) }},
         testStatus: '',
         testError: '',
         statusMessage: '',
         statusType: 'success',
         errorMessage: '',
         active: {
             key: '',
             name: '',
             description: '',
             subject: '',
             heading: '',
             subheading: '',
             body: '',
             button_text: '',
             placeholders: []
         },
         previewSubject: '',
         previewHtml: '',
         joditEditor: null,

         initJodit() {
             const textarea = this.$refs.bodyTextarea;
             if (!textarea || this.joditEditor) return;

             const boot = () => {
                 if (typeof window.Jodit === 'undefined' || this.joditEditor) return;
                 this.joditEditor = window.Jodit.make(textarea, {
                     height: 360,
                     minHeight: 260,
                     defaultMode: window.Jodit.MODE_WYSIWYG,
                     toolbarAdaptive: false,
                     statusbar: true,
                     buttons: [
                         'bold', 'italic', 'underline', 'strikethrough', '|',
                         'ul', 'ol', '|',
                         'fontsize', 'brush', 'paragraph', '|',
                         'link', 'table', 'align', '|',
                         'undo', 'redo', '|',
                         'source'
                     ],
                     askBeforePasteHTML: false,
                     askBeforePasteFromWord: false,
                     defaultActionOnPaste: 'insert_clear_html',
                 });
                 this.joditEditor.value = this.active.body || '';
                 this.joditEditor.events.on('change', (val) => {
                     this.active.body = val;
                 });
             };

             if (typeof window.Jodit !== 'undefined') {
                 boot();
                 return;
             }

             if (!document.getElementById('jodit-cdn-css')) {
                 const link = document.createElement('link');
                 link.id = 'jodit-cdn-css';
                 link.rel = 'stylesheet';
                 link.href = 'https://cdn.jsdelivr.net/npm/jodit@4.2.47/es2021/jodit.min.css';
                 document.head.appendChild(link);
             }

             if (!document.getElementById('jodit-cdn-js')) {
                 const script = document.createElement('script');
                 script.id = 'jodit-cdn-js';
                 script.src = 'https://cdn.jsdelivr.net/npm/jodit@4.2.47/es2021/jodit.min.js';
                 script.onload = () => boot();
                 document.head.appendChild(script);
             } else {
                 const timer = setInterval(() => {
                     if (typeof window.Jodit !== 'undefined') {
                         clearInterval(timer);
                         boot();
                     }
                 }, 80);
             }
         },

         openEdit(key) {
             const found = this.templates.find(t => t.key === key);
             if (!found) return;
             this.createMode = false;
             this.active = JSON.parse(JSON.stringify(found));
             this.statusMessage = '';
             this.errorMessage = '';
             this.testStatus = '';
             this.testError = '';
             this.drawerOpen = true;
             this.$nextTick(() => {
                 this.initJodit();
                 if (this.joditEditor) {
                     this.joditEditor.value = this.active.body || '';
                 }
             });
         },

         openCreate() {
             this.createMode = true;
             const openBr = String.fromCharCode(123, 123);
             const closeBr = String.fromCharCode(125, 125);
             const allVars = Object.keys(this.sampleVars || {});
             this.placeholdersCsv = allVars.join(', ');
             this.active = {
                 key: '',
                 name: '',
                 description: '',
                 subject: 'AspireHub Notification',
                 heading: 'AspireHub Update',
                 subheading: 'Important update regarding your AspireHub account.',
                 body: '<p style=&quot;margin: 0 0 14px; font-size: 15px; font-weight: 700; color: #135266;&quot;>Hi ' + openBr + 'client_name' + closeBr + ',</p><p style=&quot;margin: 0 0 20px; font-size: 14.5px; line-height: 1.65; color: #475569;&quot;>Write your email message here.</p><div style=&quot;text-align: center; margin-top: 18px;&quot;><a href=&quot;' + openBr + 'login_url' + closeBr + '&quot; style=&quot;display: inline-block; background-color: #135266; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 700; padding: 12px 26px; border-radius: 9px;&quot;>' + openBr + 'button_text' + closeBr + '</a></div>',
                 button_text: 'Open Portal →',
                 placeholders: allVars
             };
             this.statusMessage = '';
             this.errorMessage = '';
             this.testStatus = '';
             this.testError = '';
             this.drawerOpen = true;
             this.$nextTick(() => {
                 this.initJodit();
                 if (this.joditEditor) {
                     this.joditEditor.value = this.active.body || '';
                 }
             });
         },

         syncKeyFromName() {
             if (!this.createMode) return;
             this.active.key = (this.active.name || '')
                 .toLowerCase()
                 .replace(/[^a-z0-9]+/g, '_')
                 .replace(/^_+|_+$/g, '');
         },

         closeDrawer() {
             if (this.saving || this.resetting) return;
             this.previewOpen = false;
             this.drawerOpen = false;
         },

         insertPlaceholder(token) {
             if (this.joditEditor) {
                 this.joditEditor.s.focus();
                 this.joditEditor.s.insertHTML(token);
                 this.active.body = this.joditEditor.value;
             } else if (this.$refs.bodyTextarea) {
                 const el = this.$refs.bodyTextarea;
                 const start = el.selectionStart || 0;
                 const end = el.selectionEnd || 0;
                 el.value = el.value.slice(0, start) + token + el.value.slice(end);
                 this.active.body = el.value;
             }
         },

         interpolate(text, extra = {}) {
             if (!text) return '';
             const openBr = String.fromCharCode(123, 123);
             const closeBr = String.fromCharCode(125, 125);
             const vars = { ...this.sampleVars, ...extra };
             let out = String(text);
             for (const [k, v] of Object.entries(vars)) {
                 out = out.split(openBr + k + closeBr).join(String(v ?? ''));
             }
             return out;
         },

         openPreview() {
             if (this.joditEditor) {
                 this.active.body = this.joditEditor.value;
             }
             const btnText = this.active.button_text || this.sampleVars.button_text || '';
             const extra = { button_text: btnText };

             this.previewSubject = this.interpolate(this.active.subject, extra);
             const heading = this.interpolate(this.active.heading, extra);
             const subheading = this.interpolate(this.active.subheading, extra);
             const bodyHtml = this.interpolate(this.active.body, extra);

             let shell = this.previewShells[this.active.key] || this.customPreviewShell || '<div>__TPL_BODY_HTML__</div>';
             shell = shell.split('__TPL_HEADING__').join(heading);
             shell = shell.split('__TPL_SUBHEADING__').join(subheading);
             shell = shell.split('__TPL_BODY_HTML__').join(bodyHtml);
             shell = shell.split('__TPL_BUTTON_TEXT__').join(btnText);

             this.previewHtml = shell;
             this.previewOpen = true;
         },

         closePreview() {
             this.previewOpen = false;
         },

         async sendTest() {
             if (this.sendingTest || !this.testEmail) return;
             if (this.joditEditor) {
                 this.active.body = this.joditEditor.value;
             }
             this.sendingTest = true;
             this.testStatus = '';
             this.testError = '';
             try {
                 const res = await $wire.sendTestEmail(
                     this.testEmail,
                     this.active.key,
                     this.active.subject,
                     this.active.heading,
                     this.active.subheading,
                     this.active.body,
                     this.active.button_text
                 );
                 if (res && res.ok) {
                     this.testStatus = res.message || 'Test email sent!';
                     if (this._testTimer) clearTimeout(this._testTimer);
                     this._testTimer = setTimeout(() => { this.testStatus = ''; }, 2000);
                 } else {
                     this.testError = (res && res.error) ? res.error : 'Failed to send test email.';
                 }
             } catch (e) {
                 this.testError = 'Could not send test email.';
             } finally {
                 this.sendingTest = false;
             }
         },

         async saveActive() {
             if (this.saving) return;
             if (this.joditEditor) {
                 this.active.body = this.joditEditor.value;
             }
             this.saving = true;
             this.statusMessage = '';
             this.errorMessage = '';
             try {
                 if (this.createMode) {
                     const res = await $wire.createTemplateData(
                         this.active.name,
                         this.active.key,
                         this.active.description,
                         this.active.subject,
                         this.active.heading,
                         this.active.subheading,
                         this.active.body,
                         this.active.button_text,
                         this.placeholdersCsv
                     );
                     if (res && res.ok && res.template) {
                         this.templates.push(res.template);
                         if (res.previewShell) {
                             this.previewShells[res.template.key] = res.previewShell;
                         }
                         this.createMode = false;
                         this.active = JSON.parse(JSON.stringify(res.template));
                         this.statusType = 'success';
                         this.statusMessage = 'New email template created successfully!';
                     } else {
                         this.errorMessage = (res && res.error) ? res.error : 'Failed to create email template.';
                     }
                     return;
                 }

                 const res = await $wire.saveTemplateData(
                     this.active.key,
                     this.active.subject,
                     this.active.heading,
                     this.active.subheading,
                     this.active.body,
                     this.active.button_text
                 );
                 if (res && res.ok && res.template) {
                     const idx = this.templates.findIndex(t => t.key === res.template.key);
                     if (idx !== -1) this.templates[idx] = res.template;
                     this.active = JSON.parse(JSON.stringify(res.template));
                     this.statusType = 'success';
                     this.statusMessage = 'Email template saved successfully!';
                 } else {
                     this.errorMessage = 'Failed to save email template.';
                 }
             } catch (e) {
                 this.errorMessage = 'Please check all required fields (Subject, Header Title, Body).';
             } finally {
                 this.saving = false;
             }
         },

         async resetActive() {
             if (this.resetting || !confirm('Reset this email template back to its original default content?')) return;
             this.resetting = true;
             this.statusMessage = '';
             this.errorMessage = '';
             try {
                 const res = await $wire.resetTemplateToDefault(this.active.key);
                 if (res && res.ok && res.template) {
                     const idx = this.templates.findIndex(t => t.key === res.template.key);
                     if (idx !== -1) this.templates[idx] = res.template;
                     this.active = JSON.parse(JSON.stringify(res.template));
                     if (this.joditEditor) {
                         this.joditEditor.value = this.active.body || '';
                     }
                     this.statusType = 'info';
                     this.statusMessage = 'Template restored to default content.';
                 }
             } catch (e) {
                 this.errorMessage = 'Failed to reset template.';
             } finally {
                 this.resetting = false;
             }
         }
     }"
     x-on:keydown.escape.window="if (previewOpen) { closePreview(); } else if (drawerOpen) { closeDrawer(); }">

    {{-- Main Full-Width Templates List --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-[#135266] dark:text-slate-100">Email Templates</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Click Edit on any email template to customize its subject, HTML body, and preview it instantly.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300"
                      x-text="templates.length + ' Templates'"></span>
                <button type="button"
                        x-on:click="openCreate()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#135266] hover:bg-[#0f4252] text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Add New Template
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/30 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="px-6 py-3.5">Template</th>
                        <th class="px-6 py-3.5">Subject</th>
                        <th class="px-6 py-3.5 hidden md:table-cell">Trigger / Usage</th>
                        <th class="px-6 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70 text-sm">
                    <template x-for="tpl in templates" :key="tpl.key">
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-800 dark:text-slate-100 text-xs sm:text-sm" x-text="tpl.name"></div>
                                <div class="text-[11px] font-mono text-slate-400 mt-0.5" x-text="tpl.key"></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-xs font-semibold text-slate-700 dark:text-slate-300 max-w-xs truncate" x-text="tpl.subject"></div>
                            </td>
                            <td class="px-6 py-4 hidden md:table-cell">
                                <div class="text-xs text-slate-500 dark:text-slate-400 max-w-md" x-text="tpl.description"></div>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <button type="button"
                                        x-on:click="openEdit(tpl.key)"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#135266] hover:bg-[#0f4252] text-white text-xs font-bold shadow-sm transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                    Edit
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Right Slide-Over Edit Drawer + Side-by-Side Slide-Out Preview Panel (Zero FOUC, 0ms Network) --}}
    <div style="position: fixed; inset: 0; z-index: 9990; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); opacity: 0; pointer-events: none; transition: opacity 240ms ease;"
         :style="'position: fixed; inset: 0; z-index: 9990; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); transition: opacity 240ms ease; ' + (drawerOpen ? 'opacity: 1; pointer-events: auto;' : 'opacity: 0; pointer-events: none;')"
         x-on:click.self="closeDrawer()">

        {{-- Side-by-Side Preview Slide Panel (slides out to the left of the Edit Drawer) --}}
        <div style="position: fixed; top: 0; bottom: 0; right: min(640px, 100vw); height: 100vh; width: min(680px, calc(100vw - 640px)); min-width: 340px; z-index: 9991; display: flex; flex-direction: column; box-shadow: -20px 0 50px rgba(15, 23, 42, 0.25); transform: translateX(100%); opacity: 0; pointer-events: none; transition: transform 320ms cubic-bezier(0.16, 1, 0.3, 1), opacity 220ms ease;"
             :style="'position: fixed; top: 0; bottom: 0; right: min(640px, 100vw); height: 100vh; width: min(680px, calc(100vw - 640px)); min-width: 340px; z-index: 9991; display: flex; flex-direction: column; box-shadow: -20px 0 50px rgba(15, 23, 42, 0.25); transition: transform 320ms cubic-bezier(0.16, 1, 0.3, 1), opacity 220ms ease; ' + ((drawerOpen && previewOpen) ? 'transform: translateX(0%); opacity: 1; pointer-events: auto;' : 'transform: translateX(100%); opacity: 0; pointer-events: none;')"
             class="bg-white dark:bg-slate-900 border-l border-slate-200 dark:border-slate-800">
            <div style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); height: 68px; padding: 0 22px; box-sizing: border-box; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-shrink: 0;">
                <div style="min-width: 0;">
                    <div style="font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #7dd3fc;">Live Email Preview</div>
                    <div style="font-size: 13.5px; font-weight: 700; color: #ffffff; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"
                         x-text="'Subject: ' + previewSubject"></div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                    <button type="button"
                            x-on:click="openPreview()"
                            style="padding: 6px 12px; border-radius: 8px; background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); color: #e2e8f0; font-size: 11.5px; font-weight: 700; cursor: pointer;">
                        Refresh
                    </button>
                    <button type="button"
                            x-on:click="closePreview()"
                            style="width: 32px; height: 32px; border-radius: 8px; background: rgba(255,255,255,0.14); color: #ffffff; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; padding: 0;">
                        <svg style="width: 16px; height: 16px; display: block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div style="flex: 1; overflow: hidden; background: #eef3f7;">
                <iframe :srcdoc="previewHtml"
                        style="width: 100%; height: 100%; border: 0; display: block; background: #eef3f7;"></iframe>
            </div>

            {{-- Send Test Email Bar (pinned at bottom of Preview Panel) --}}
            <div style="padding: 12px 18px; border-top: 1px solid #e2e8f0; flex-shrink: 0;"
                 class="bg-slate-50 dark:bg-slate-800/60 dark:border-slate-800">
                <div style="display: none;"
                     :style="testStatus ? 'margin-bottom: 10px; padding: 9px 12px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 12px; font-weight: 700; display: flex; align-items: center; gap: 8px;' : 'display: none;'">
                    <span style="width: 20px; height: 20px; border-radius: 9999px; background: #10b981; color: #ffffff; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg style="width: 12px; height: 12px; display: block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    <span style="line-height: 1.35;" x-text="testStatus"></span>
                </div>
                <div style="display: none;"
                     :style="testError ? 'margin-bottom: 10px; padding: 9px 12px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 12px; font-weight: 700; display: block;' : 'display: none;'"
                     x-text="testError"></div>

                <div style="display: flex; align-items: center; gap: 8px;">
                    <input type="email"
                           x-model="testEmail"
                           placeholder="Enter test recipient email..."
                           style="flex: 1; min-width: 0; padding: 8px 12px; border-radius: 9px; border: 1px solid #cbd5e1; font-size: 12.5px; font-weight: 600;"
                           class="bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 dark:border-slate-700 focus:outline-none" />
                    <button type="button"
                            x-on:click="sendTest()"
                            :disabled="sendingTest || !testEmail"
                            style="background-color: #135266; color: #ffffff; padding: 8px 16px; border-radius: 9px; border: none; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; flex-shrink: 0;"
                            class="hover:opacity-95 disabled:opacity-50 transition">
                        <span x-show="sendingTest" class="animate-spin inline-block w-3 h-3 border-2 border-white border-t-transparent rounded-full"></span>
                        <span x-text="sendingTest ? 'Sending...' : 'Send Test Email'"></span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Right Edit Drawer --}}
        <div style="position: fixed; top: 0; right: 0; bottom: 0; height: 100vh; width: min(640px, 100vw); z-index: 9993; display: flex; flex-direction: column; box-shadow: -20px 0 50px rgba(15, 23, 42, 0.28); transform: translateX(100%); transition: transform 300ms cubic-bezier(0.16, 1, 0.3, 1);"
             :style="'position: fixed; top: 0; right: 0; bottom: 0; height: 100vh; width: min(640px, 100vw); z-index: 9993; display: flex; flex-direction: column; box-shadow: -20px 0 50px rgba(15, 23, 42, 0.28); transition: transform 300ms cubic-bezier(0.16, 1, 0.3, 1); ' + (drawerOpen ? 'transform: translateX(0%);' : 'transform: translateX(100%);')"
             class="bg-white dark:bg-slate-900 border-l border-slate-200 dark:border-slate-800">

            {{-- Drawer Header (exact 68px height matching Preview Header) --}}
            <div style="background: linear-gradient(135deg, #0c4a60 0%, #135266 100%); height: 68px; padding: 0 22px; box-sizing: border-box; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-shrink: 0;">
                <div style="min-width: 0;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #bae6fd;"
                         x-text="createMode ? 'Create Email Template' : 'Edit Email Template'"></div>
                    <div style="font-size: 16px; font-weight: 800; color: #ffffff; margin-top: 2px;"
                         x-text="active.name || 'New Template'"></div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                    <button type="button"
                            x-on:click="previewOpen ? closePreview() : openPreview()"
                            style="padding: 8px 14px; border-radius: 9px; background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.25); color: #ffffff; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                        <span x-text="previewOpen ? 'Hide Preview' : 'Preview Email'"></span>
                    </button>
                    <button type="button"
                            x-on:click="closeDrawer()"
                            style="width: 32px; height: 32px; border-radius: 8px; background: rgba(255,255,255,0.14); color: #ffffff; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; padding: 0;">
                        <svg style="width: 16px; height: 16px; display: block;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Drawer Scrollable Body --}}
            <div style="flex: 1; overflow-y: auto; padding: 22px 24px;" class="space-y-5">
                <template x-if="statusMessage">
                    <div :class="statusType === 'info' ? 'bg-sky-50 border-sky-200 text-sky-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700'"
                         class="px-4 py-3 rounded-xl border text-xs font-semibold"
                         x-text="statusMessage"></div>
                </template>

                <template x-if="errorMessage">
                    <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold"
                         x-text="errorMessage"></div>
                </template>

                {{-- Name + Key + Description (shown when creating a new template) --}}
                <div x-show="createMode" class="space-y-4 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Template Name</label>
                            <input type="text"
                                   x-model="active.name"
                                   x-on:input="syncKeyFromName()"
                                   placeholder="e.g. Welcome Onboarding Email"
                                   class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-medium text-slate-900 dark:text-slate-100 focus:border-[#135266] focus:outline-none transition" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Template Key (Slug)</label>
                            <input type="text"
                                   x-model="active.key"
                                   placeholder="e.g. welcome_onboarding_email"
                                   class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-mono font-medium text-slate-900 dark:text-slate-100 focus:border-[#135266] focus:outline-none transition" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Trigger / Description</label>
                        <input type="text"
                               x-model="active.description"
                               placeholder="When is this email sent?"
                               class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-medium text-slate-900 dark:text-slate-100 focus:border-[#135266] focus:outline-none transition" />
                    </div>
                </div>

                {{-- Subject --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Email Subject</label>
                    <input type="text"
                           x-model="active.subject"
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-4 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:border-[#135266] focus:bg-white dark:focus:bg-slate-900 focus:outline-none transition" />
                </div>

                {{-- Heading + Subheading --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Header Title</label>
                        <input type="text"
                               x-model="active.heading"
                               class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-4 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:border-[#135266] focus:bg-white dark:focus:bg-slate-900 focus:outline-none transition" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Header Subtitle</label>
                        <input type="text"
                               x-model="active.subheading"
                               class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-4 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:border-[#135266] focus:bg-white dark:focus:bg-slate-900 focus:outline-none transition" />
                    </div>
                </div>

                {{-- Placeholders --}}
                <div x-show="Object.keys(sampleVars || {}).length > 0"
                     class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                        Available Variables (click to insert into Jodit Editor)
                    </div>
                    <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto pr-1">
                        <template x-for="ph in Object.keys(sampleVars || {})" :key="ph">
                            <button type="button"
                                    x-on:click="insertPlaceholder(String.fromCharCode(123,123) + ph + String.fromCharCode(125,125))"
                                    class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[11px] font-mono font-bold text-[#135266] dark:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-950/40 transition cursor-pointer"
                                    x-text="String.fromCharCode(123,123) + ph + String.fromCharCode(125,125)"></button>
                        </template>
                    </div>
                </div>

                {{-- Jodit Body Editor --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Email Body Content</label>
                    <div wire:ignore class="rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700">
                        <textarea x-ref="bodyTextarea" rows="8"></textarea>
                    </div>
                </div>

                {{-- CTA Button Text --}}
                <div x-show="active.button_text !== '' || ['client_access_reset_link', 'client_access_share_password', 'forgot_password', 'maintenance_report', 'critical_maintenance_alert', 'service_disconnect_alert'].includes(active.key)">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">CTA Button Text</label>
                    <input type="text"
                           x-model="active.button_text"
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 px-4 py-2.5 text-sm font-medium text-slate-900 dark:text-slate-100 focus:border-[#135266] focus:bg-white dark:focus:bg-slate-900 focus:outline-none transition" />
                </div>
            </div>

            {{-- Drawer Footer --}}
            <div style="padding: 14px 24px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-shrink: 0;"
                 class="bg-slate-50 dark:bg-slate-800/40 dark:border-slate-800">
                <button type="button"
                        x-show="!createMode"
                        x-on:click="resetActive()"
                        :disabled="resetting || saving"
                        class="px-3.5 py-2 rounded-xl border border-rose-200 dark:border-rose-800/50 bg-rose-50 dark:bg-rose-950/30 text-xs font-bold text-rose-700 dark:text-rose-300 hover:bg-rose-100 disabled:opacity-50 transition cursor-pointer">
                    <span x-text="resetting ? 'Resetting...' : 'Reset to Default'"></span>
                </button>
                <span x-show="createMode" class="text-[11px] font-semibold text-slate-400">New custom template</span>

                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button"
                            x-on:click="closeDrawer()"
                            class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 transition cursor-pointer">
                        Close
                    </button>
                    <button type="button"
                            x-on:click="saveActive()"
                            :disabled="saving || resetting"
                            style="background-color: #135266; color: #ffffff; padding: 9px 20px; border-radius: 10px; border: none; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;"
                            class="shadow-sm hover:opacity-95 disabled:opacity-50 transition">
                        <span x-show="saving" class="animate-spin inline-block w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full"></span>
                        <span x-text="saving ? 'Saving...' : (createMode ? 'Create Template' : 'Save Template')"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
