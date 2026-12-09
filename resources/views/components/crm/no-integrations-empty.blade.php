<div x-show="!showAllIntegrations"
     class="border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl p-10 text-center bg-white/60 dark:bg-slate-900/40 shadow-sm animate-fadeIn">
    <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-500 dark:text-indigo-400 flex items-center justify-center mx-auto mb-3 border border-indigo-100 dark:border-indigo-900/50">
        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
        </svg>
    </div>
    <h4 class="font-bold text-slate-800 dark:text-slate-100 text-sm mb-1">No Integrations Connected Yet</h4>
    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto mb-4">
        This website doesn't have any active integrations configured. Click below to connect Google Analytics 4, Search Console, Google Ads, Meta, or other platforms.
    </p>
    <button type="button"
            x-on:click="showAllIntegrations = true"
            class="inline-flex items-center gap-1.5 py-2 px-4 rounded-xl font-bold text-xs bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path>
        </svg>
        Add New Integration
    </button>
</div>
