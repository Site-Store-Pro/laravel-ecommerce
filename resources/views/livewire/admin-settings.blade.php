<div
    x-data="{
        scrolled: false,
        hasUnsavedChanges: false,
        showWidgetLibrary: false,
        showPluginsPanel: false,
        showLinkGenerator: false,
        showShortcodeGenerator: false,
        checkScroll() {
            this.scrolled = window.scrollY >= 200;
        }
    }"
    x-init="
        checkScroll();
        window.addEventListener('scroll', () => checkScroll(), { passive: true });
        $el.addEventListener('change', () => { hasUnsavedChanges = true; });
        $el.addEventListener('input', () => { hasUnsavedChanges = true; });
    "
    @settings-saved.window="hasUnsavedChanges = false"
    class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10"
>
    <x-toast-alert />

    {{-- ── FLOATING SAVE BUTTON (FIXED RIGHT SIDE, 200px SCROLLED DOWN) ────────── --}}
    <div
        x-show="scrolled"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-x-12 scale-90"
        x-transition:enter-end="opacity-100 translate-x-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-x-0 scale-100"
        x-transition:leave-end="opacity-0 translate-x-12 scale-90"
        class="fixed top-36 right-6 sm:right-8 z-40 flex flex-col items-end gap-2 pointer-events-auto"
        style="display: none;"
    >
        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            wire:target="save"
            class="inline-flex items-center gap-2.5 rounded-2xl bg-gradient-to-r from-indigo-600 via-purple-600 to-violet-600 px-5 py-3 text-sm font-bold text-white shadow-xl shadow-indigo-500/30 hover:shadow-2xl hover:shadow-indigo-500/45 hover:scale-105 active:scale-95 transition-all duration-200 border border-white/20 backdrop-blur-sm cursor-pointer group"
            title="Save Settings"
        >
            <svg wire:loading.remove wire:target="save" class="w-4 h-4 group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
            </svg>
            <svg wire:loading wire:target="save" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
            </svg>
            <span wire:loading.remove wire:target="save">Save Settings</span>
            <span wire:loading wire:target="save">Saving…</span>

            {{-- Dot indicator for unsaved changes --}}
            <span x-show="hasUnsavedChanges" class="relative flex h-2.5 w-2.5 ml-0.5" style="display: none;">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-amber-400"></span>
            </span>
        </button>
    </div>

    {{-- ── UNSAVED SETTINGS ALERT BANNER ───────────────────────────────────────── --}}
    <div
        x-show="hasUnsavedChanges"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 -translate-y-4 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 -translate-y-4 scale-95"
        class="mb-6 p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/80 border-2 border-amber-300 dark:border-amber-700/80 shadow-lg shadow-amber-500/10 flex items-center justify-between gap-4"
        style="display: none;"
    >
        <div class="flex items-center gap-3">
            <div class="p-2 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-600 dark:text-amber-400 shrink-0">
                <svg class="w-5 h-5 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-900 dark:text-amber-200">Unsaved Setting Changes</h4>
                <p class="text-xs text-amber-700 dark:text-amber-400 mt-0.5">
                    You have toggled or modified settings on this page. Please click <strong>Save Settings</strong> for your changes to take effect.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <button
                type="button"
                wire:click="save"
                wire:loading.attr="disabled"
                wire:target="save"
                class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 active:bg-amber-800 text-white text-xs font-bold transition-all shadow-sm flex items-center gap-1.5 cursor-pointer"
            >
                <svg wire:loading.remove wire:target="save" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <svg wire:loading wire:target="save" class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                </svg>
                Save Settings
            </button>
        </div>
    </div>

    {{-- ── DEMO STORE CONTENT BANNER ─────────────────────────────────────────────── --}}
    {{-- Only visible when the database contains is_demo=1 records (DemoStoreSeeder was run) --}}
    @if($this->hasDemoContent)
    <div class="mb-8 rounded-2xl border border-amber-300 bg-amber-50 dark:bg-amber-900/20 dark:border-amber-600/50 overflow-hidden shadow-sm">
        <div class="px-6 py-4 flex items-start gap-4">
            {{-- Icon --}}
            <div class="shrink-0 mt-0.5">
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-800/50 text-amber-600 dark:text-amber-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.347.347a3.5 3.5 0 00-1.025 2.475V19a2 2 0 11-4 0v-.47a3.5 3.5 0 00-1.024-2.476l-.348-.347z"/>
                    </svg>
                </span>
            </div>
            {{-- Content --}}
            <div class="flex-1 min-w-0">
                <h3 class="text-sm font-bold text-amber-800 dark:text-amber-300">Demo Store Content is Active</h3>
                <p class="mt-1 text-xs text-amber-700 dark:text-amber-400 leading-relaxed">
                    Your store currently contains <strong>demo products, brands, categories, variants, and images</strong> seeded by the
                    <code class="px-1 py-0.5 bg-amber-100 dark:bg-amber-800/60 rounded text-amber-800 dark:text-amber-300 font-mono text-xs">DemoStoreSeeder</code>.
                    When you're ready to go live, use the button below to permanently remove all demo content in one click.
                </p>
                <p class="mt-2 text-xs text-amber-600 dark:text-amber-500">
                    ⚠️ If you have made edits to any demo products, those edits will also be deleted — the system cannot distinguish your modifications from the original demo data.
                </p>
            </div>
            {{-- Action --}}
            <div class="shrink-0">
                <button type="button"
                        wire:click="$set('confirmingDemoPurge', true)"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 active:bg-red-800 text-white text-xs font-bold transition-all shadow-sm whitespace-nowrap">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    Purge Demo Content
                </button>
            </div>
        </div>
    </div>

    {{-- Confirmation Modal --}}
    @if($confirmingDemoPurge)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
         x-data x-init="$el.focus()"
         @keydown.escape.window="$wire.set('confirmingDemoPurge', false)">
        <div class="relative w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 overflow-hidden"
             @click.stop>

            {{-- Modal Header --}}
            <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-red-100 dark:bg-red-900/40 text-red-600 dark:text-red-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Confirm Demo Content Deletion</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">This action cannot be undone</p>
                </div>
            </div>

            {{-- Modal Body --}}
            <div class="px-6 py-5 space-y-4">
                <p class="text-sm text-slate-700 dark:text-slate-300">
                    The following demo-seeded data will be <strong class="text-red-600 dark:text-red-400">permanently deleted</strong> from your database:
                </p>
                <ul class="text-sm text-slate-600 dark:text-slate-400 space-y-1.5 pl-1">
                    <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>All demo products and their metadata</li>
                    <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>All demo product variants and pricing</li>
                    <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>All demo product images (CDN URLs)</li>
                    <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>All demo brands and categories</li>
                    <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>All demo inventory records and events</li>
                    <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>All demo cross-selling relationships</li>
                    <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>All demo product attributes and options</li>
                </ul>
                <div class="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700/50 px-4 py-3">
                    <p class="text-xs text-amber-700 dark:text-amber-400 font-medium">
                        ⚠️ <strong>Important:</strong> If you have edited any demo products, those edits will be deleted too.
                        The system tags records at seed time — post-seed modifications are not tracked separately.
                    </p>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-700 flex items-center justify-end gap-3">
                <button type="button"
                        wire:click="$set('confirmingDemoPurge', false)"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                    Cancel
                </button>
                <button type="button"
                        wire:click="purgeDemoContent"
                        wire:loading.attr="disabled"
                        wire:target="purgeDemoContent"
                        class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-red-600 hover:bg-red-700 active:bg-red-800 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-bold transition-all shadow-sm">
                    <span wire:loading.remove wire:target="purgeDemoContent">
                        <svg class="w-4 h-4 inline-block -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Yes, Delete All Demo Content
                    </span>
                    <span wire:loading wire:target="purgeDemoContent" class="inline-flex items-center gap-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Deleting…
                    </span>
                </button>
            </div>
        </div>
    </div>
    @endif
    @endif

    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Global Settings</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Manage global site identity, theme customization, full-page background media, typography, appearance, and integrations.</p>
    </div>

    {{-- Standard Embedded Jump List --}}
    <div class="mb-8 p-4 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/80 rounded-2xl shadow-sm">
        <div class="text-3xs font-extrabold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-2.5 px-1">
            Quick Section Navigation
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2">
            <a href="#site-identity" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600/80 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all flex items-center justify-center gap-1.5 text-center">
                <svg class="w-3.5 h-3.5 text-violet-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Site Identity</span>
            </a>
            <a href="#invoice-header-settings" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600/80 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all flex items-center justify-center gap-1.5 text-center">
                <svg class="w-3.5 h-3.5 text-teal-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Invoice Header</span>
            </a>
            <a href="#theme-customization" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600/80 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all flex items-center justify-center gap-1.5 text-center">
                <svg class="w-3.5 h-3.5 text-pink-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
                <span>Theme &amp; Fonts</span>
            </a>
            <a href="#appearance" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600/80 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all flex items-center justify-center gap-1.5 text-center">
                <svg class="w-3.5 h-3.5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                <span>Appearance</span>
            </a>
            <a href="#loaders-integrations" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600/80 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all flex items-center justify-center gap-1.5 text-center">
                <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                <span>Scripts &amp; GA</span>
            </a>
            <a href="#visperity-ai-integration" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600/80 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all flex items-center justify-center gap-1.5 text-center">
                <svg class="w-3.5 h-3.5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span>Visperity AI</span>
            </a>
            <a href="#product-reviews" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600/80 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all flex items-center justify-center gap-1.5 text-center">
                <svg class="w-3.5 h-3.5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                <span>Reviews</span>
            </a>
            <a href="#knowledge-base-settings" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600/80 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all flex items-center justify-center gap-1.5 text-center">
                <svg class="w-3.5 h-3.5 text-teal-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                <span>Knowledge Base</span>
            </a>
            <a href="#general-settings" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600/80 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all flex items-center justify-center gap-1.5 text-center">
                <svg class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.572c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>General Settings</span>
            </a>
            <a href="#shop-settings" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600/80 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all flex items-center justify-center gap-1.5 text-center">
                <svg class="w-3.5 h-3.5 text-violet-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                <span>Shop Settings</span>
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-2xl border-2 border-rose-300 dark:border-rose-700 bg-rose-50 dark:bg-rose-950/60 p-4 shadow-sm">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="text-xs text-rose-800 dark:text-rose-200 space-y-1">
                    <p class="font-bold text-sm">Settings could not be saved — please fix the following error(s):</p>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form wire:submit="save" class="space-y-8">

        {{-- ── SITE IDENTITY ── --}}
        <div id="site-identity" class="scroll-mt-24 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center p-2 rounded-lg bg-violet-50 dark:bg-violet-900/40 text-violet-600 dark:text-violet-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Site Identity</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Override the site name and set a custom logo image or SVG.</p>
                </div>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-700 px-6 py-6 space-y-6">

                {{-- Site Name --}}
                <div>
                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-2">Site Name Override</label>
                    <input type="text" wire:model="site_name"
                           placeholder="{{ config('app.name', 'Support Tickets') }} (leave blank to use APP_NAME from .env)"
                           class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                    @error('site_name') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                    <p class="text-xs text-slate-400 mt-1.5">Overrides the site name shown in the navigation bar, title tags, and emails. Leave blank to use the APP_NAME .env value.</p>
                </div>

                {{-- Invoice / Receipt Header Information --}}
                <div id="invoice-header-settings" class="pt-6 scroll-mt-24 space-y-4">
                    <div>
                        <h3 class="text-xs font-extrabold text-slate-700 dark:text-slate-200 uppercase tracking-wider flex items-center gap-2">
                            <svg class="w-4 h-4 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Invoice / Receipt Header Information
                        </h3>
                        <p class="text-xs text-slate-400 dark:text-slate-400 mt-0.5">Configure the company header details displayed at the top of printer-friendly order receipts.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4">
                        <div>
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Company Name <span class="text-slate-400 font-normal normal-case">(Displayed as bold title on receipt)</span></label>
                            <input type="text" wire:model="invoice_company_name"
                                   placeholder="{{ \App\Models\CmsSetting::getSiteName() }} (leave blank to use Site Name)"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-bold focus:outline-none focus:border-indigo-400">
                            @error('invoice_company_name') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Company Address</label>
                            <textarea wire:model="invoice_company_address" rows="2"
                                      placeholder="100 Enterprise Parkway, Suite 400&#10;Austin, TX 78701"
                                      class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400"></textarea>
                            @error('invoice_company_address') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Company Phone Number &amp; Email</label>
                            <input type="text" wire:model="invoice_company_phone_email"
                                   placeholder="Phone: +1 (800) 555-0199 | Email: support@example.com"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                            @error('invoice_company_phone_email') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                {{-- Header Logo & Title Visibility Toggles --}}
                <div class="pt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600 rounded-2xl flex items-center justify-between">
                        <div class="pr-3">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Show Logo / Icon in Header</label>
                            <p class="text-[11px] text-slate-400 dark:text-slate-400 mt-0.5">Toggle display of the logo image or SVG icon in the public site header.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" wire:model="header_show_logo" class="sr-only peer">
                            <div class="w-10 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-slate-500 peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>

                    <div class="p-4 bg-slate-50 dark:bg-slate-700/50 border border-slate-200/80 dark:border-slate-600 rounded-2xl flex items-center justify-between">
                        <div class="pr-3">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Show Site Title in Header</label>
                            <p class="text-[11px] text-slate-400 dark:text-slate-400 mt-0.5">Toggle display of the text site title in the public site header.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" wire:model="header_show_site_title" class="sr-only peer">
                            <div class="w-10 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-600 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-slate-500 peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>
                </div>

                {{-- Logo Mode Selector --}}
                <div class="pt-4">
                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-3">Logo Type</label>
                    <div class="flex flex-wrap gap-2 mb-5">
                        @foreach([''=>'Default SVG', 'local'=>'Local Upload', 'url'=>'Direct URL', 'svg'=>'SVG Code', 's3'=>'S3 (App Config)', 'custom_s3'=>'Custom S3', 'cdn'=>'CDN + Path'] as $val=>$label)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model.live="logo_type" value="{{ $val }}" class="sr-only peer">
                                <span class="inline-block px-3 py-1.5 border-2 rounded-xl text-xs font-bold transition-all
                                    {{ $logo_type === $val
                                        ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                        : 'border-slate-200 bg-white text-slate-500 hover:border-indigo-300' }}">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>

                    {{-- Local Upload --}}
                    @if($logo_type === 'local')
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Upload Image File</label>
                            <input type="file" wire:model="logo_upload" accept="image/*"
                                   class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            @error('logo_upload') <span class="text-xs text-red-500 block">{{ $message }}</span> @enderror
                            @if($logo_path)
                                <p class="text-xs text-emerald-600">✓ Current path: <code>{{ $logo_path }}</code></p>
                            @endif
                        </div>
                    @endif

                    {{-- Direct URL --}}
                    @if($logo_type === 'url')
                        <div>
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Logo URL</label>
                            <input type="text" wire:model="logo_path" placeholder="https://example.com/logo.png"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                            @error('logo_path') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    {{-- SVG Code --}}
                    @if($logo_type === 'svg')
                        <div>
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">SVG HTML Code</label>
                            <textarea wire:model="logo_svg_html" rows="6" placeholder='<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" ...>...</svg>'
                                      class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700 border border-slate-200 rounded-xl text-slate-800 text-sm font-mono focus:outline-none focus:border-indigo-400"></textarea>
                            @error('logo_svg_html') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    {{-- S3 (app config) --}}
                    @if($logo_type === 's3')
                        <div class="space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">S3 Path / Key</label>
                                    <input type="text" wire:model="logo_path" placeholder="logos/my-logo.png"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Optional CDN URL Prefix</label>
                                    <input type="text" wire:model="logo_cdn_url" placeholder="https://cdn.example.com"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Direct S3 Bucket File Upload</label>
                                <input type="file" wire:model="logo_upload" accept="image/*"
                                       class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                <p class="text-xs text-slate-400 mt-1">Uploads file directly into your S3 bucket configured in <code>.env</code>.</p>
                            </div>
                        </div>
                    @endif

                    {{-- Custom S3 --}}
                    @if($logo_type === 'custom_s3')
                        <div class="space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Bucket Name</label>
                                    <input type="text" wire:model.live="logo_s3_bucket" placeholder="my-bucket"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Region</label>
                                    <input type="text" wire:model.live="logo_s3_region" placeholder="us-east-1"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">AWS Access Key ID</label>
                                    <input type="text" wire:model.live="logo_s3_key" placeholder="AKIA..."
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">AWS Secret Access Key</label>
                                    <input type="password" wire:model.live="logo_s3_secret" placeholder="Secret Key"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">S3 Path / Key</label>
                                    <input type="text" wire:model="logo_path" placeholder="logos/my-logo.png"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Optional CDN URL Prefix</label>
                                    <input type="text" wire:model="logo_cdn_url" placeholder="https://cdn.example.com"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Direct Custom S3 Bucket File Upload</label>
                                <input type="file" wire:model="logo_upload" accept="image/*"
                                       class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                <p class="text-xs text-slate-400 mt-1">Uploads file directly into your specified custom S3 bucket using these credentials.</p>
                            </div>
                        </div>
                    @endif

                    {{-- CDN + Path --}}
                    @if($logo_type === 'cdn')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">CDN Base URL</label>
                                <input type="text" wire:model="logo_cdn_url" placeholder="https://cdn.example.com"
                                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                @error('logo_cdn_url') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">File Path</label>
                                <input type="text" wire:model="logo_path" placeholder="logos/logo.png"
                                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                            </div>
                        </div>
                    @endif

                    {{-- Current logo preview --}}
                    @php
                        $currentLogo = \App\Models\CmsSetting::resolveLogoUrl();
                    @endphp
                    @if($currentLogo['type'] === 'url')
                        <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-2xl flex items-center gap-4">
                            <img src="{{ $currentLogo['value'] }}" alt="Current Logo" class="h-10 w-auto object-contain">
                            <div class="flex-1">
                                <p class="text-xs font-bold text-slate-600">Current Logo Preview</p>
                                <p class="text-xs text-slate-400 break-all">{{ $currentLogo['value'] }}</p>
                            </div>
                            <button type="button" wire:click="clearLogo" class="px-3 py-1.5 bg-red-50 border border-red-200 text-red-600 text-xs font-bold rounded-xl hover:bg-red-100 transition-all">
                                Clear
                            </button>
                        </div>
                    @elseif($currentLogo['type'] === 'svg')
                        <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-2xl flex items-center gap-4">
                            <div class="h-10 flex items-center">{!! $currentLogo['value'] !!}</div>
                            <div class="flex-1">
                                <p class="text-xs font-bold text-slate-600">Current Logo: Custom SVG</p>
                            </div>
                            <button type="button" wire:click="clearLogo" class="px-3 py-1.5 bg-red-50 border border-red-200 text-red-600 text-xs font-bold rounded-xl hover:bg-red-100 transition-all">
                                Clear
                            </button>
                        </div>
                    @else
                        <div class="mt-4 p-3 bg-slate-50 border border-dashed border-slate-300 rounded-2xl">
                            <p class="text-xs text-slate-400 text-center">No custom logo — default SVG icon is shown</p>
                        </div>
                    @endif
                </div>

                {{-- Favicon Mode Selector --}}
                <div class="pt-6 border-t border-slate-100 dark:border-slate-700">
                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-3">Site Favicon Settings</label>
                    <div class="flex flex-wrap gap-2 mb-5">
                        @foreach([''=>'Default (favicon.ico)', 'local'=>'Local Upload', 'url'=>'Direct URL', 'svg'=>'SVG Code', 's3'=>'S3 (.env)', 'custom_s3'=>'Custom S3', 'cdn'=>'CDN + Path'] as $val=>$label)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model.live="favicon_type" value="{{ $val }}" class="sr-only peer">
                                <span class="inline-block px-3 py-1.5 border-2 rounded-xl text-xs font-bold transition-all
                                    {{ $favicon_type === $val
                                        ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                        : 'border-slate-200 bg-white text-slate-500 hover:border-indigo-300' }}">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>

                    {{-- Local Upload --}}
                    @if($favicon_type === 'local')
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Upload Favicon File (.ico, .png, .svg, .jpg)</label>
                            <input type="file" wire:model="favicon_upload" accept="image/*,.ico,.svg"
                                   class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            @error('favicon_upload') <span class="text-xs text-red-500 block">{{ $message }}</span> @enderror
                            @if($favicon_path)
                                <p class="text-xs text-emerald-600">✓ Current favicon path: <code>{{ $favicon_path }}</code></p>
                            @endif
                        </div>
                    @endif

                    {{-- Direct URL --}}
                    @if($favicon_type === 'url')
                        <div>
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Favicon URL</label>
                            <input type="text" wire:model="favicon_path" placeholder="https://example.com/favicon.png"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                            @error('favicon_path') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    {{-- SVG Code --}}
                    @if($favicon_type === 'svg')
                        <div>
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Favicon SVG HTML Code</label>
                            <textarea wire:model="favicon_svg_html" rows="5" placeholder='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">...</svg>'
                                      class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-700 border border-slate-200 rounded-xl text-slate-800 text-sm font-mono focus:outline-none focus:border-indigo-400"></textarea>
                            @error('favicon_svg_html') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    {{-- S3 (.env) --}}
                    @if($favicon_type === 's3')
                        <div class="space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">S3 Path / Key</label>
                                    <input type="text" wire:model="favicon_path" placeholder="favicons/my-favicon.png"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Optional CDN / CloudFront URL Prefix</label>
                                    <input type="text" wire:model="favicon_cdn_url" placeholder="https://cdn.example.com"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Direct S3 Bucket Favicon Upload</label>
                                <input type="file" wire:model="favicon_upload" accept="image/*,.ico,.svg"
                                       class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                <p class="text-xs text-slate-400 mt-1">Uploads favicon directly into your S3 bucket configured in <code>.env</code>.</p>
                            </div>
                        </div>
                    @endif

                    {{-- Custom S3 --}}
                    @if($favicon_type === 'custom_s3')
                        <div class="space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Bucket Name</label>
                                    <input type="text" wire:model.live="favicon_s3_bucket" placeholder="my-bucket"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Region</label>
                                    <input type="text" wire:model.live="favicon_s3_region" placeholder="us-east-1"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">AWS Access Key ID</label>
                                    <input type="text" wire:model.live="favicon_s3_key" placeholder="AKIA..."
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">AWS Secret Access Key</label>
                                    <input type="password" wire:model.live="favicon_s3_secret" placeholder="Secret Key"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">S3 Path / Key</label>
                                    <input type="text" wire:model="favicon_path" placeholder="favicons/my-favicon.png"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Optional CDN / CloudFront URL Prefix</label>
                                    <input type="text" wire:model="favicon_cdn_url" placeholder="https://cdn.example.com"
                                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">Direct Custom S3 Bucket Favicon Upload</label>
                                <input type="file" wire:model="favicon_upload" accept="image/*,.ico,.svg"
                                       class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                <p class="text-xs text-slate-400 mt-1">Uploads favicon file directly into your specified custom S3 bucket using these credentials.</p>
                            </div>
                        </div>
                    @endif

                    {{-- CDN + Path --}}
                    @if($favicon_type === 'cdn')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">CDN / CloudFront Base URL</label>
                                <input type="text" wire:model="favicon_cdn_url" placeholder="https://cdn.example.com"
                                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                @error('favicon_cdn_url') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1.5">File Path</label>
                                <input type="text" wire:model="favicon_path" placeholder="favicons/favicon.png"
                                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-medium focus:outline-none focus:border-indigo-400">
                            </div>
                        </div>
                    @endif

                    {{-- Current Favicon preview --}}
                    @php
                        $currentFavicon = \App\Models\CmsSetting::resolveFaviconUrl();
                    @endphp
                    @if($currentFavicon['type'] === 'url')
                        <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-2xl flex items-center gap-4">
                            <img src="{{ $currentFavicon['value'] }}" alt="Current Favicon" class="h-8 w-8 object-contain rounded-md border border-slate-200 bg-white p-1">
                            <div class="flex-1">
                                <p class="text-xs font-bold text-slate-600">Current Favicon Preview</p>
                                <p class="text-xs text-slate-400 break-all">{{ $currentFavicon['value'] }}</p>
                            </div>
                            <button type="button" wire:click="clearFavicon" class="px-3 py-1.5 bg-red-50 border border-red-200 text-red-600 text-xs font-bold rounded-xl hover:bg-red-100 transition-all">
                                Clear
                            </button>
                        </div>
                    @elseif($currentFavicon['type'] === 'svg')
                        <div class="mt-4 p-4 bg-slate-50 border border-slate-200 rounded-2xl flex items-center gap-4">
                            <div class="h-8 w-8 flex items-center justify-center rounded-md border border-slate-200 bg-white p-1">{!! $currentFavicon['value'] !!}</div>
                            <div class="flex-1">
                                <p class="text-xs font-bold text-slate-600">Current Favicon: Custom SVG Code</p>
                            </div>
                            <button type="button" wire:click="clearFavicon" class="px-3 py-1.5 bg-red-50 border border-red-200 text-red-600 text-xs font-bold rounded-xl hover:bg-red-100 transition-all">
                                Clear
                            </button>
                        </div>
                    @else
                        <div class="mt-4 p-3 bg-slate-50 border border-dashed border-slate-300 rounded-2xl">
                            <p class="text-xs text-slate-400 text-center">No custom favicon configured — default <code>favicon.ico</code> file is used</p>
                        </div>
                    @endif
                </div>

            </div>
        </div>

        {{-- ── SITE THEME CUSTOMIZATION ── --}}
        <div id="theme-customization" class="scroll-mt-24 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center p-2 rounded-lg bg-pink-50 dark:bg-pink-900/40 text-pink-600 dark:text-pink-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Site Theme Customization</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Configure full-page background color/image/video, independent element font families &amp; sizes, and content card borders/shading for public pages.</p>
                </div>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-slate-700 px-6 py-6 space-y-8">

                {{-- STICKY HEADER NAVIGATION TOGGLE & OFFSET --}}
                <div class="p-4 bg-indigo-50/60 dark:bg-indigo-950/40 rounded-2xl border border-indigo-100 dark:border-indigo-800 space-y-4">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h4 class="text-xs font-bold text-indigo-900 dark:text-indigo-200 uppercase tracking-wider">Sticky Header Navigation</h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">When enabled, the primary site header and top navigation bar remain fixed at the top of the browser window as visitors scroll down.</p>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer shrink-0">
                            <input type="checkbox" wire:model="top_nav_sticky" class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs font-bold text-indigo-700 dark:text-indigo-300">Sticky Header Active</span>
                        </label>
                    </div>

                    <div class="pt-3 border-t border-indigo-100 dark:border-indigo-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-200 block">Sticky Header Content Offset (Top Padding)</label>
                            <p class="text-2xs text-slate-500 dark:text-slate-400">Adds top padding to the main page content area so content doesn't slide under the fixed header (e.g. <code>80px</code>, <code>120px</code>, <code>5rem</code>, or <code>0px</code> for none).</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <input type="text" wire:model="sticky_body_offset" placeholder="0px" class="w-32 px-3 py-1.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-mono rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-400">
                        </div>
                    </div>
                </div>

                {{-- 1. FULL PAGE BACKGROUND MEDIA --}}
                <div class="space-y-4">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">1. Full Page Background Media Customization</p>
                    <p class="text-xs text-slate-400">Choose how the full-page public background renders. Setting a custom background color, image, or video will override default page backgrounds.</p>

                    {{-- Background Mode Radio Switcher --}}
                    <div class="flex flex-wrap gap-2">
                        @foreach(['default'=>'Default Theme', 'color'=>'Custom Background Color', 'image'=>'Full Page Background Image', 'video'=>'Full Page Background Video'] as $modeVal => $modeLabel)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model.live="page_bg_mode" value="{{ $modeVal }}" class="sr-only peer">
                                <span class="inline-block px-3.5 py-2 border-2 rounded-xl text-xs font-bold transition-all
                                    {{ $page_bg_mode === $modeVal
                                        ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300'
                                        : 'border-slate-200 bg-white dark:bg-slate-800 text-slate-500 hover:border-indigo-300' }}">
                                    {{ $modeLabel }}
                                </span>
                            </label>
                        @endforeach
                    </div>

                    {{-- Custom Background Color --}}
                    @if($page_bg_mode === 'color')
                        <div class="p-4 bg-slate-50 dark:bg-slate-700/50 rounded-2xl border border-slate-200 dark:border-slate-600">
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Page Background Color Picker</label>
                            <div class="flex items-center gap-3">
                                <input type="color" wire:model.live="page_bg_color" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                <input type="text" wire:model.live="page_bg_color" placeholder="#f8fafc" class="max-w-xs px-3 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-xl text-xs font-mono uppercase focus:outline-none">
                            </div>
                        </div>
                    @endif

                    {{-- Full Page Background Image Options --}}
                    @if($page_bg_mode === 'image')
                        <div class="p-4 bg-slate-50 dark:bg-slate-700/50 rounded-2xl border border-slate-200 dark:border-slate-600 space-y-4">
                            {{-- Direct URL Override --}}
                            <div class="p-3 bg-violet-50/50 dark:bg-violet-950/30 rounded-xl border border-violet-200 dark:border-violet-800 space-y-1.5">
                                <label class="block text-[11px] font-bold text-violet-700 dark:text-violet-300 uppercase tracking-wider">Direct Image URL Override (Highest Priority)</label>
                                <input type="text" wire:model="page_bg_image_url" placeholder="https://cdn.example.com/background.jpg" class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-violet-300 dark:border-violet-700 rounded-xl text-xs font-medium focus:outline-none focus:border-violet-500">
                                <p class="text-[11px] text-violet-600 dark:text-violet-400">Entering a direct URL here overrides all other file upload sources below.</p>
                            </div>

                            <p class="text-xs font-bold text-slate-600 dark:text-slate-300">File Storage &amp; Upload Source</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach(['local'=>'Local Upload', 's3'=>'S3 (.env Config)', 'custom_s3'=>'Custom S3 Bucket'] as $imgTypeVal => $imgTypeLabel)
                                    <label class="cursor-pointer">
                                        <input type="radio" wire:model.live="page_bg_image_type" value="{{ $imgTypeVal }}" class="sr-only peer">
                                        <span class="inline-block px-3 py-1.5 border rounded-xl text-xs font-bold transition-all {{ $page_bg_image_type === $imgTypeVal ? 'border-indigo-500 bg-indigo-100 text-indigo-800' : 'border-slate-200 bg-white text-slate-600' }}">
                                            {{ $imgTypeLabel }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="space-y-3">
                                @if($page_bg_image_type === 'custom_s3')
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        <div><label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Bucket Name</label><input type="text" wire:model.live="page_bg_image_s3_bucket" placeholder="Bucket Name" class="w-full px-3 py-2 bg-white border rounded-xl text-xs"></div>
                                        <div><label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Region (us-east-1)</label><input type="text" wire:model.live="page_bg_image_s3_region" placeholder="Region (us-east-1)" class="w-full px-3 py-2 bg-white border rounded-xl text-xs"></div>
                                        <div><label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">AWS Access Key ID</label><input type="text" wire:model.live="page_bg_image_s3_key" placeholder="AKIA..." class="w-full px-3 py-2 bg-white border rounded-xl text-xs"></div>
                                        <div><label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">AWS Secret Access Key</label><input type="password" wire:model.live="page_bg_image_s3_secret" placeholder="Secret Key" class="w-full px-3 py-2 bg-white border rounded-xl text-xs"></div>
                                    </div>
                                @endif

                                @if($page_bg_image_type === 's3' || $page_bg_image_type === 'custom_s3')
                                    <div><input type="text" wire:model.live="page_bg_image_path" placeholder="Image S3 Key/Path (backgrounds/hero.jpg)" class="w-full px-3 py-2 bg-white border rounded-xl text-xs"></div>
                                    <div>
                                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">CDN / CloudFront Base URL <span class="font-normal text-slate-300">(Optional)</span></label>
                                        <input type="text" wire:model.live="page_bg_image_s3_cdn_url" placeholder="https://d1234abcd.cloudfront.net" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs">
                                        <p class="text-[10px] text-slate-400 mt-0.5">If set, files are served via this CDN instead of the raw S3 URL.</p>
                                    </div>
                                @endif

                                <div>
                                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Upload File (Local or S3 Bucket)</label>
                                    <input type="file" wire:model="page_bg_image_upload" accept="image/*" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700">
                                    @if($page_bg_image_path)
                                        <p class="text-xs text-emerald-600 mt-1">✓ Active path: <code>{{ $page_bg_image_path }}</code></p>
                                    @endif
                                </div>
                            </div>

                            @php $resolvedBgImg = \App\Models\CmsSetting::resolvePageBgImageUrl(); @endphp
                            @if($resolvedBgImg)
                                <div class="mt-2 p-3 bg-white dark:bg-slate-800 rounded-xl border flex items-center gap-3">
                                    <img src="{{ $resolvedBgImg }}" alt="Preview" class="h-12 w-20 object-cover rounded-lg">
                                    <span class="text-xs text-slate-500 break-all flex-1">{{ $resolvedBgImg }}</span>
                                    <button type="button" wire:click="clearBgImage" class="px-3 py-1.5 bg-red-50 border border-red-200 text-red-600 text-xs font-bold rounded-xl hover:bg-red-100 transition-all">
                                        Clear
                                    </button>
                                </div>
                            @else
                                <div class="pt-2 flex justify-end">
                                    <button type="button" wire:click="clearBgImage" class="px-3 py-1.5 bg-red-50 border border-red-200 text-red-600 text-xs font-bold rounded-xl hover:bg-red-100 transition-all flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        Reset / Clear Background Image
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Full Page Background Video Options --}}
                    @if($page_bg_mode === 'video')
                        <div class="p-4 bg-slate-50 dark:bg-slate-700/50 rounded-2xl border border-slate-200 dark:border-slate-600 space-y-4">
                            {{-- Direct URL Override --}}
                            <div class="p-3 bg-violet-50/50 dark:bg-violet-950/30 rounded-xl border border-violet-200 dark:border-violet-800 space-y-1.5">
                                <label class="block text-[11px] font-bold text-violet-700 dark:text-violet-300 uppercase tracking-wider">Direct Video URL Override (Highest Priority)</label>
                                <input type="text" wire:model="page_bg_video_url" placeholder="https://cdn.example.com/background.mp4" class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-violet-300 dark:border-violet-700 rounded-xl text-xs font-medium focus:outline-none focus:border-violet-500">
                                <p class="text-[11px] text-violet-600 dark:text-violet-400">Entering a direct URL here overrides all other video upload sources below.</p>
                            </div>

                            <p class="text-xs font-bold text-slate-600 dark:text-slate-300">File Storage &amp; Upload Source (MP4 / WebM)</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach(['local'=>'Local Upload', 's3'=>'S3 (.env Config)', 'custom_s3'=>'Custom S3 Bucket'] as $vidTypeVal => $vidTypeLabel)
                                    <label class="cursor-pointer">
                                        <input type="radio" wire:model.live="page_bg_video_type" value="{{ $vidTypeVal }}" class="sr-only peer">
                                        <span class="inline-block px-3 py-1.5 border rounded-xl text-xs font-bold transition-all {{ $page_bg_video_type === $vidTypeVal ? 'border-indigo-500 bg-indigo-100 text-indigo-800' : 'border-slate-200 bg-white text-slate-600' }}">
                                            {{ $vidTypeLabel }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="space-y-3">
                                @if($page_bg_video_type === 'custom_s3')
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        <div><label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Bucket Name</label><input type="text" wire:model.live="page_bg_video_s3_bucket" placeholder="Bucket Name" class="w-full px-3 py-2 bg-white border rounded-xl text-xs"></div>
                                        <div><label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Region (us-east-1)</label><input type="text" wire:model.live="page_bg_video_s3_region" placeholder="Region (us-east-1)" class="w-full px-3 py-2 bg-white border rounded-xl text-xs"></div>
                                        <div><label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">AWS Access Key ID</label><input type="text" wire:model.live="page_bg_video_s3_key" placeholder="AKIA..." class="w-full px-3 py-2 bg-white border rounded-xl text-xs"></div>
                                        <div><label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">AWS Secret Access Key</label><input type="password" wire:model.live="page_bg_video_s3_secret" placeholder="Secret Key" class="w-full px-3 py-2 bg-white border rounded-xl text-xs"></div>
                                    </div>
                                @endif

                                @if($page_bg_video_type === 's3' || $page_bg_video_type === 'custom_s3')
                                    <div><input type="text" wire:model.live="page_bg_video_path" placeholder="Video S3 Key/Path (backgrounds/hero.mp4)" class="w-full px-3 py-2 bg-white border rounded-xl text-xs"></div>
                                    <div>
                                        <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">CDN / CloudFront Base URL <span class="font-normal text-slate-300">(Optional)</span></label>
                                        <input type="text" wire:model.live="page_bg_video_s3_cdn_url" placeholder="https://d1234abcd.cloudfront.net" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs">
                                        <p class="text-[10px] text-slate-400 mt-0.5">If set, files are served via this CDN instead of the raw S3 URL.</p>
                                    </div>
                                @endif

                                <div>
                                    <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Upload Video File (Local or S3 Bucket)</label>
                                    <input type="file" wire:model="page_bg_video_upload" accept="video/mp4,video/webm" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700">
                                    @if($page_bg_video_path)
                                        <p class="text-xs text-emerald-600 mt-1">✓ Active path: <code>{{ $page_bg_video_path }}</code></p>
                                    @endif
                                </div>
                            </div>

                            @php $resolvedBgVid = \App\Models\CmsSetting::resolvePageBgVideoUrl(); @endphp
                            @if($resolvedBgVid)
                                <div class="mt-2 p-3 bg-white dark:bg-slate-800 rounded-xl border flex items-center gap-3">
                                    <video src="{{ $resolvedBgVid }}" class="h-14 w-24 object-cover rounded-lg" autoplay loop muted playsinline></video>
                                    <span class="text-xs text-slate-500 break-all flex-1">{{ $resolvedBgVid }}</span>
                                    <button type="button" wire:click="clearBgVideo" class="px-3 py-1.5 bg-red-50 border border-red-200 text-red-600 text-xs font-bold rounded-xl hover:bg-red-100 transition-all">
                                        Clear
                                    </button>
                                </div>
                            @else
                                <div class="pt-2 flex justify-end">
                                    <button type="button" wire:click="clearBgVideo" class="px-3 py-1.5 bg-red-50 border border-red-200 text-red-600 text-xs font-bold rounded-xl hover:bg-red-100 transition-all flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        Reset / Clear Background Video
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Background Overlay Tint --}}
                    @if($page_bg_mode === 'image' || $page_bg_mode === 'video')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Background Overlay Tint Color</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="page_bg_overlay_color" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="page_bg_overlay_color" placeholder="#000000" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 rounded-xl text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Overlay Opacity (0.0 to 0.9)</label>
                                <input type="number" step="0.05" min="0" max="0.95" wire:model.live="page_bg_overlay_opacity" placeholder="0.2" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 rounded-xl text-xs font-mono focus:outline-none">
                            </div>
                        </div>
                    @endif
                </div>

                {{-- 2. SITE TYPOGRAPHY & FONT PROPERTIES --}}
                <div class="space-y-4 pt-4 border-t border-slate-100 dark:border-slate-700">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">2. Site Typography &amp; Font Customization</p>
                    <p class="text-xs text-slate-400">Configure independent font families, font sizes, and text colors for Body, Paragraphs, H1, H2, and H3.</p>

                    {{-- Font Sizes & Colors Grid --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 pt-2">
                        {{-- Body --}}
                        <div class="p-3.5 bg-slate-50 dark:bg-slate-700/40 rounded-xl border border-slate-200 dark:border-slate-600 space-y-2.5">
                            <p class="text-xs font-bold text-slate-700 dark:text-slate-200 border-b pb-1">Body Text</p>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Font Family</label>
                                <input type="text" wire:model="theme_body_font_family" placeholder="'Plus Jakarta Sans', sans-serif" class="w-full px-2 py-1.5 bg-white dark:bg-slate-800 border rounded-lg text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Font Size</label>
                                <input type="text" wire:model="theme_body_font_size" placeholder="1rem / 16px" class="w-full px-2 py-1.5 bg-white dark:bg-slate-800 border rounded-lg text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Text Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="theme_body_font_color" class="w-7 h-7 border rounded-lg cursor-pointer p-0 bg-transparent">
                                    <input type="text" wire:model.live="theme_body_font_color" placeholder="#334155" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border rounded-lg text-xs font-mono">
                                </div>
                            </div>
                        </div>

                        {{-- Paragraph --}}
                        <div class="p-3.5 bg-slate-50 dark:bg-slate-700/40 rounded-xl border border-slate-200 dark:border-slate-600 space-y-2.5">
                            <p class="text-xs font-bold text-slate-700 dark:text-slate-200 border-b pb-1">Paragraph Text (&lt;p&gt;)</p>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Font Family</label>
                                <input type="text" wire:model="theme_paragraph_font_family" placeholder="inherit" class="w-full px-2 py-1.5 bg-white dark:bg-slate-800 border rounded-lg text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Font Size</label>
                                <input type="text" wire:model="theme_paragraph_font_size" placeholder="0.875rem / 14px" class="w-full px-2 py-1.5 bg-white dark:bg-slate-800 border rounded-lg text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Text Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="theme_paragraph_font_color" class="w-7 h-7 border rounded-lg cursor-pointer p-0 bg-transparent">
                                    <input type="text" wire:model.live="theme_paragraph_font_color" placeholder="#475569" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border rounded-lg text-xs font-mono">
                                </div>
                            </div>
                        </div>

                        {{-- Heading H1 --}}
                        <div class="p-3.5 bg-slate-50 dark:bg-slate-700/40 rounded-xl border border-slate-200 dark:border-slate-600 space-y-2.5">
                            <p class="text-xs font-bold text-slate-700 dark:text-slate-200 border-b pb-1">Heading 1 (&lt;h1&gt;)</p>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Font Family</label>
                                <input type="text" wire:model="theme_h1_font_family" placeholder="'Outfit', sans-serif" class="w-full px-2 py-1.5 bg-white dark:bg-slate-800 border rounded-lg text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Font Size</label>
                                <input type="text" wire:model="theme_h1_font_size" placeholder="2.25rem / 36px" class="w-full px-2 py-1.5 bg-white dark:bg-slate-800 border rounded-lg text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">H1 Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="theme_h1_font_color" class="w-7 h-7 border rounded-lg cursor-pointer p-0 bg-transparent">
                                    <input type="text" wire:model.live="theme_h1_font_color" placeholder="#0f172a" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border rounded-lg text-xs font-mono">
                                </div>
                            </div>
                        </div>

                        {{-- Heading H2 --}}
                        <div class="p-3.5 bg-slate-50 dark:bg-slate-700/40 rounded-xl border border-slate-200 dark:border-slate-600 space-y-2.5">
                            <p class="text-xs font-bold text-slate-700 dark:text-slate-200 border-b pb-1">Heading 2 (&lt;h2&gt;)</p>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Font Family</label>
                                <input type="text" wire:model="theme_h2_font_family" placeholder="'Outfit', sans-serif" class="w-full px-2 py-1.5 bg-white dark:bg-slate-800 border rounded-lg text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Font Size</label>
                                <input type="text" wire:model="theme_h2_font_size" placeholder="1.75rem / 28px" class="w-full px-2 py-1.5 bg-white dark:bg-slate-800 border rounded-lg text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">H2 Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="theme_h2_font_color" class="w-7 h-7 border rounded-lg cursor-pointer p-0 bg-transparent">
                                    <input type="text" wire:model.live="theme_h2_font_color" placeholder="#0f172a" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border rounded-lg text-xs font-mono">
                                </div>
                            </div>
                        </div>

                        {{-- Heading H3 --}}
                        <div class="p-3.5 bg-slate-50 dark:bg-slate-700/40 rounded-xl border border-slate-200 dark:border-slate-600 space-y-2.5">
                            <p class="text-xs font-bold text-slate-700 dark:text-slate-200 border-b pb-1">Heading 3 (&lt;h3&gt;)</p>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Font Family</label>
                                <input type="text" wire:model="theme_h3_font_family" placeholder="'Outfit', sans-serif" class="w-full px-2 py-1.5 bg-white dark:bg-slate-800 border rounded-lg text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">Font Size</label>
                                <input type="text" wire:model="theme_h3_font_size" placeholder="1.25rem / 20px" class="w-full px-2 py-1.5 bg-white dark:bg-slate-800 border rounded-lg text-xs">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase mb-1">H3 Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="theme_h3_font_color" class="w-7 h-7 border rounded-lg cursor-pointer p-0 bg-transparent">
                                    <input type="text" wire:model.live="theme_h3_font_color" placeholder="#1e293b" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border rounded-lg text-xs font-mono">
                                </div>
                            </div>
                        </div>

                        {{-- Site Link Colors --}}
                        <div class="p-3.5 bg-indigo-50/40 dark:bg-slate-700/40 rounded-xl border border-indigo-100 dark:border-slate-600 space-y-2.5 col-span-1 md:col-span-2 lg:col-span-3">
                            <div class="flex items-center justify-between border-b pb-1">
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-200">Site Hyperlink Customization (&lt;a&gt; tags)</p>
                                <span class="text-[10px] text-slate-400">Override default body link, hover link, and active link colors</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[10px] text-slate-400 uppercase mb-1">Site Link Color</label>
                                    <div class="flex items-center gap-1.5">
                                        <input type="color" wire:model.live="theme_link_color" class="w-7 h-7 border rounded-lg cursor-pointer p-0 bg-transparent">
                                        <input type="text" wire:model.live="theme_link_color" placeholder="#4f46e5 (default)" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border rounded-lg text-xs font-mono">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 uppercase mb-1">Link Hover Color</label>
                                    <div class="flex items-center gap-1.5">
                                        <input type="color" wire:model.live="theme_link_hover_color" class="w-7 h-7 border rounded-lg cursor-pointer p-0 bg-transparent">
                                        <input type="text" wire:model.live="theme_link_hover_color" placeholder="#4338ca (default)" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border rounded-lg text-xs font-mono">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 uppercase mb-1">Link Active Color</label>
                                    <div class="flex items-center gap-1.5">
                                        <input type="color" wire:model.live="theme_link_active_color" class="w-7 h-7 border rounded-lg cursor-pointer p-0 bg-transparent">
                                        <input type="text" wire:model.live="theme_link_active_color" placeholder="#3730a3 (default)" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border rounded-lg text-xs font-mono">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. CONTENT AREA & CARD STYLING --}}
                <div class="space-y-4 pt-4 border-t border-slate-100 dark:border-slate-700">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">3. Content Area &amp; Card Border/Shading Customization</p>
                    <p class="text-xs text-slate-400">Configure content area background colors and content card borders/box-shadows for public pages.</p>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Content Area BG</label>
                            <div class="flex items-center gap-2">
                                <input type="color" wire:model.live="theme_content_bg_color" class="w-9 h-9 border rounded-xl cursor-pointer p-0 bg-transparent">
                                <input type="text" wire:model.live="theme_content_bg_color" placeholder="#ffffff" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border rounded-xl text-xs font-mono uppercase focus:outline-none">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Content Card BG</label>
                            <div class="flex items-center gap-2">
                                <input type="color" wire:model.live="theme_card_bg_color" class="w-9 h-9 border rounded-xl cursor-pointer p-0 bg-transparent">
                                <input type="text" wire:model.live="theme_card_bg_color" placeholder="#ffffff" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border rounded-xl text-xs font-mono uppercase focus:outline-none">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Card Border Color</label>
                            <div class="flex items-center gap-2">
                                <input type="color" wire:model.live="theme_card_border_color" class="w-9 h-9 border rounded-xl cursor-pointer p-0 bg-transparent">
                                <input type="text" wire:model.live="theme_card_border_color" placeholder="#e2e8f0" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border rounded-xl text-xs font-mono uppercase focus:outline-none">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Card Shading (Box Shadow)</label>
                            <select wire:model="theme_card_shadow" class="w-full px-3 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 rounded-xl text-xs font-medium focus:outline-none">
                                <option value="">Default Shadow</option>
                                <option value="none">No Shadow (Flat)</option>
                                <option value="sm">Small Shadow (sm)</option>
                                <option value="md">Medium Shadow (md)</option>
                                <option value="lg">Large Shadow (lg)</option>
                                <option value="xl">Extra Large Shadow (xl)</option>
                                <option value="2xl">Deep Shadow (2xl)</option>
                            </select>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- ── APPEARANCE ── --}}

        <div id="appearance" class="scroll-mt-24 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center p-2 rounded-lg bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Appearance</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Control light/dark mode for frontend and admin panels.</p>
                </div>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-700">

                {{-- Frontend Dark Mode --}}
                <div class="flex items-center justify-between px-6 py-5">
                    <div>
                        <p class="text-sm font-medium text-slate-800 dark:text-slate-100">Frontend Dark Mode</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Applies dark theme to all public-facing pages (homepage, shop, CMS pages).</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input
                            type="checkbox"
                            wire:model="frontend_dark_mode"
                            id="toggle-frontend-dark"
                            class="sr-only peer"
                        >
                        <div class="w-11 h-6 bg-slate-200 dark:bg-slate-700 rounded-full peer peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-indigo-500 transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 dark:after:border-slate-600 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Admin Dark Mode --}}
                <div class="flex items-center justify-between px-6 py-5">
                    <div>
                        <p class="text-sm font-medium text-slate-800 dark:text-slate-100">Admin Dark Mode</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Applies dark theme to all admin/dashboard pages. Changes take effect on next page load.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input
                            type="checkbox"
                            wire:model="admin_dark_mode"
                            id="toggle-admin-dark"
                            class="sr-only peer"
                        >
                        <div class="w-11 h-6 bg-slate-200 dark:bg-slate-700 rounded-full peer peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-indigo-500 transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 dark:after:border-slate-600 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full peer-checked:bg-indigo-600"></div>
                    </label>
                    @error('admin_dark_mode') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                {{-- Front-End Dark Mode Switcher --}}
                <div class="flex items-center justify-between px-6 py-5">
                    <div>
                        <p class="text-sm font-medium text-slate-800 dark:text-slate-100">Front-End Dark Mode Switcher</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Show a sun/moon icon toggle button in the public navigation cart area so visitors can switch between light and dark mode themselves.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-6">
                        <input
                            type="checkbox"
                            wire:model="show_frontend_dark_mode_switcher"
                            id="toggle-show-frontend-switcher"
                            class="sr-only peer"
                        >
                        <div class="w-11 h-6 bg-slate-200 dark:bg-slate-700 rounded-full peer peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-indigo-500 transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 dark:after:border-slate-600 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Admin Dark Mode Switcher --}}
                <div class="flex items-center justify-between px-6 py-5">
                    <div>
                        <p class="text-sm font-medium text-slate-800 dark:text-slate-100">Admin Dark Mode Switcher</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Show a sun/moon icon toggle button in the admin navigation header so admins can instantly switch the panel between light and dark mode.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-6">
                        <input
                            type="checkbox"
                            wire:model="show_admin_dark_mode_switcher"
                            id="toggle-show-admin-switcher"
                            class="sr-only peer"
                        >
                        <div class="w-11 h-6 bg-slate-200 dark:bg-slate-700 rounded-full peer peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-indigo-500 transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 dark:after:border-slate-600 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Button Color Picker & Border Radius Theme Customizer --}}
                <div class="px-6 py-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Primary Button Styling Manager</p>
                            <p class="text-xs text-slate-400">Configure primary call-to-action buttons. Fields left blank default to your active brand primary navy color (#1e3a8a).</p>
                        </div>
                        <button type="button"
                                class="btn-theme-primary !text-xs inline-flex items-center justify-center px-5 py-2.5 font-bold border transition"
                                style="background-color: {{ $theme_primary_color ?: '#1e3a8a' }}; color: {{ $theme_text_color ?: '#ffffff' }}; border-color: {{ $theme_primary_border_color ?: ($theme_primary_color ?: '#1e3a8a') }}; border-radius: {{ $theme_border_radius }};">
                            Preview Primary Button
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3">
                        {{-- Button Text Color --}}
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Text Color</label>
                            <div class="flex items-center gap-1.5">
                                <input type="color" wire:model.live="theme_text_color"
                                       class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                <input type="text" wire:model.live="theme_text_color"
                                       placeholder="#ffffff"
                                       class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                            </div>
                        </div>

                        {{-- Primary Background Color --}}
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Background Color</label>
                            <div class="flex items-center gap-1.5">
                                <input type="color" wire:model.live="theme_primary_color"
                                       class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                <input type="text" wire:model.live="theme_primary_color"
                                       placeholder="#1e3a8a"
                                       class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                            </div>
                        </div>

                        {{-- Primary Border Color --}}
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Border Color</label>
                            <div class="flex items-center gap-1.5">
                                <input type="color" wire:model.live="theme_primary_border_color"
                                       class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                <input type="text" wire:model.live="theme_primary_border_color"
                                       placeholder="#1e3a8a"
                                       class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                            </div>
                        </div>

                        {{-- Hover Background Color --}}
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Hover Background</label>
                            <div class="flex items-center gap-1.5">
                                <input type="color" wire:model.live="theme_hover_color"
                                       class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                <input type="text" wire:model.live="theme_hover_color"
                                       placeholder="#172554"
                                       class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                            </div>
                        </div>

                        {{-- Hover Text Color --}}
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Hover Text Color</label>
                            <div class="flex items-center gap-1.5">
                                <input type="color" wire:model.live="theme_primary_hover_text_color"
                                       class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                <input type="text" wire:model.live="theme_primary_hover_text_color"
                                       placeholder="#ffffff"
                                       class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                            </div>
                        </div>

                        {{-- Button Border Radius --}}
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Button Shape</label>
                            <select wire:model.live="theme_border_radius"
                                    class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-medium focus:outline-none focus:border-indigo-400">
                                <option value="0px">Sharp (0px)</option>
                                <option value="0.25rem">Rounded SM (4px)</option>
                                <option value="0.375rem">Rounded MD (6px)</option>
                                <option value="0.5rem">Rounded LG (8px)</option>
                                <option value="0.75rem">Rounded XL (12px)</option>
                                <option value="1rem">Rounded 2XL (16px)</option>
                                <option value="1.5rem">Rounded 3XL (24px)</option>
                                <option value="9999px">Pill / Full (9999px)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-700 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Secondary Button Styling Manager</p>
                                <p class="text-xs text-slate-400">Configure secondary buttons (e.g. catalog list/grid display view toggles). Defaults to transparent background with text color matching the primary button.</p>
                            </div>
                            <button type="button"
                                    class="btn-secondary !text-xs inline-flex items-center justify-center px-4 py-2 font-bold border rounded-xl transition"
                                    style="background-color: {{ $theme_secondary_bg_color }}; color: {{ $theme_secondary_text_color }}; border-color: {{ $theme_secondary_border_color }};">
                                Preview Secondary Button
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3">
                            {{-- Secondary Text Color --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Text Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="theme_secondary_text_color"
                                           class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="theme_secondary_text_color"
                                           placeholder="#1e3a8a"
                                           class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>

                            {{-- Secondary Background Color --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Background</label>
                                <input type="text" wire:model.live="theme_secondary_bg_color"
                                       placeholder="transparent"
                                       class="w-full min-w-0 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono focus:outline-none">
                            </div>

                            {{-- Secondary Border Color --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Border Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="theme_secondary_border_color"
                                           class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="theme_secondary_border_color"
                                           placeholder="#1e3a8a"
                                           class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>

                            {{-- Secondary Hover BG Color --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Hover Background</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="theme_secondary_hover_bg_color"
                                           class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="theme_secondary_hover_bg_color"
                                           placeholder="#1e3a8a"
                                           class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>

                            {{-- Secondary Hover Text Color --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Hover Text Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="theme_secondary_hover_text_color"
                                           class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="theme_secondary_hover_text_color"
                                           placeholder="#ffffff"
                                           class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Go to Top Button Styling Manager --}}
                    <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-700 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Go to Top Button Colors</p>
                                <p class="text-xs text-slate-400">Configure background, hover, and icon colors for the floating return-to-top button on all pages.</p>
                            </div>
                            <div class="shrink-0 flex items-center gap-2">
                                <button type="button" 
                                        class="px-4 py-2 text-xs font-bold rounded-xl shadow-sm transition-all flex items-center gap-1.5"
                                        style="background-color: {{ !empty($backtop_bg_color) ? $backtop_bg_color : 'var(--theme-primary, #4f46e5)' }}; color: {{ !empty($backtop_icon_color) ? $backtop_icon_color : '#ffffff' }};">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
                                    <span>Preview Button</span>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            {{-- Go to Top Background Color --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Background Color</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="backtop_bg_color"
                                           class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="backtop_bg_color"
                                           placeholder="#4f46e5 (theme default)"
                                           class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>

                            {{-- Go to Top Hover Background Color --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Hover Background Color</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="backtop_hover_bg_color"
                                           class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="backtop_hover_bg_color"
                                           placeholder="#4338ca (theme default)"
                                           class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>

                            {{-- Go to Top Icon Color --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Icon Color</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="backtop_icon_color"
                                           class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="backtop_icon_color"
                                           placeholder="#ffffff"
                                           class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Admin Area Button Styling Manager --}}
                    <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-700 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Admin Area Button Styling Manager</p>
                                <p class="text-xs text-slate-400">Configure the primary action buttons used inside the admin panel (Save, Update, Add, etc.). These colours are <strong class="text-slate-500">completely isolated</strong> from the front-end button theme — changing the storefront button colour will never affect admin buttons.</p>
                            </div>
                            <button type="button"
                                    class="shrink-0 text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition-all"
                                    style="background-color: {{ $admin_btn_primary_bg ?? '#4f46e5' }}; color: {{ $admin_btn_primary_text ?? '#ffffff' }}; border: 1px solid {{ $admin_btn_primary_border ?? '#4f46e5' }};">
                                Preview Admin Button
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            {{-- Admin Button Background --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Background Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="admin_btn_primary_bg"
                                           class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="admin_btn_primary_bg"
                                           placeholder="#4f46e5"
                                           class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>

                            {{-- Admin Button Text --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Text Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="admin_btn_primary_text"
                                           class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="admin_btn_primary_text"
                                           placeholder="#ffffff"
                                           class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>

                            {{-- Admin Button Hover Background --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Hover Background</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="admin_btn_primary_hover_bg"
                                           class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="admin_btn_primary_hover_bg"
                                           placeholder="#4338ca"
                                           class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>

                            {{-- Admin Button Border --}}
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Border Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="admin_btn_primary_border"
                                           class="w-7 h-7 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="admin_btn_primary_border"
                                           placeholder="#4f46e5"
                                           class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Shop Catalog Grid & List View Toggle Button Colors --}}
                    <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-700 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Shop View Mode Toggle Colors (Grid / List Icons)</p>
                                <p class="text-xs text-slate-400">Configure active and inactive state colors for the search results grid & list view toggle buttons on /shop.</p>
                            </div>
                            <div class="shrink-0 flex items-center gap-1.5">
                                <button type="button" class="p-2 rounded-xl text-xs font-bold transition" style="background-color: {{ $shop_view_mode_active_bg }}; color: {{ $shop_view_mode_active_text }};">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                </button>
                                <button type="button" class="p-2 rounded-xl text-xs font-bold transition" style="background-color: {{ $shop_view_mode_inactive_bg }}; color: {{ $shop_view_mode_inactive_text }};">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Active Background</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="shop_view_mode_active_bg" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="shop_view_mode_active_bg" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Active Icon Color</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="shop_view_mode_active_text" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="shop_view_mode_active_text" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Inactive Background</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="shop_view_mode_inactive_bg" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="shop_view_mode_inactive_bg" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Inactive Icon Color</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="shop_view_mode_inactive_text" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="shop_view_mode_inactive_text" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Category, Brand & Subcategory Filter Pills Colors --}}
                    <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-700 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Category, Brand &amp; Subcategory Filter Pill Colors (/shop)</p>
                                <p class="text-xs text-slate-400">Configure normal and hover background, text/font, and border colors for Category, Brand, and Subcategory filter pills on /shop.</p>
                            </div>
                            <div class="shrink-0 flex items-center gap-2">
                                <span class="px-3 py-1 text-xs font-bold rounded-xl border transition" style="background-color: {{ $shop_category_pill_bg }}; color: {{ $shop_category_pill_text }}; border-color: {{ $shop_category_pill_border }};">Category</span>
                                <span class="px-3 py-1 text-xs font-bold rounded-xl border transition" style="background-color: {{ $shop_brand_pill_bg }}; color: {{ $shop_brand_pill_text }}; border-color: {{ $shop_brand_pill_border }};">Brand</span>
                                <span class="px-3 py-1 text-xs font-bold rounded-xl border transition" style="background-color: {{ $shop_subcat_pill_bg }}; color: {{ $shop_subcat_pill_text }}; border-color: {{ $shop_subcat_pill_border }};">Subcategory</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            {{-- Category Pills --}}
                            <div class="p-4 bg-slate-50 dark:bg-slate-700/40 rounded-2xl border border-slate-200 dark:border-slate-600 space-y-3">
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-200 border-b pb-1">Category Filter Pills</p>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Background</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_category_pill_bg" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_category_pill_bg" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Text Color</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_category_pill_text" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_category_pill_text" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div class="col-span-2">
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Border Color</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_category_pill_border" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_category_pill_border" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Hover BG</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_category_pill_hover_bg" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_category_pill_hover_bg" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Hover Text</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_category_pill_hover_text" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_category_pill_hover_text" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div class="col-span-2">
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Hover Border</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_category_pill_hover_border" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_category_pill_hover_border" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Brand Pills --}}
                            <div class="p-4 bg-slate-50 dark:bg-slate-700/40 rounded-2xl border border-slate-200 dark:border-slate-600 space-y-3">
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-200 border-b pb-1">Brand Filter Pills</p>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Background</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_brand_pill_bg" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_brand_pill_bg" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Text Color</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_brand_pill_text" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_brand_pill_text" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div class="col-span-2">
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Border Color</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_brand_pill_border" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_brand_pill_border" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Hover BG</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_brand_pill_hover_bg" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_brand_pill_hover_bg" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Hover Text</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_brand_pill_hover_text" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_brand_pill_hover_text" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div class="col-span-2">
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Hover Border</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_brand_pill_hover_border" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_brand_pill_hover_border" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Subcategory Pills --}}
                            <div class="p-4 bg-slate-50 dark:bg-slate-700/40 rounded-2xl border border-slate-200 dark:border-slate-600 space-y-3">
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-200 border-b pb-1">Subcategory Filter Pills</p>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Background</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_subcat_pill_bg" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_subcat_pill_bg" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Text Color</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_subcat_pill_text" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_subcat_pill_text" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div class="col-span-2">
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Border Color</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_subcat_pill_border" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_subcat_pill_border" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Hover BG</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_subcat_pill_hover_bg" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_subcat_pill_hover_bg" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Hover Text</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_subcat_pill_hover_text" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_subcat_pill_hover_text" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                    <div class="col-span-2">
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Hover Border</label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="color" wire:model.live="shop_subcat_pill_hover_border" class="w-7 h-7 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                            <input type="text" wire:model.live="shop_subcat_pill_hover_border" class="flex-1 px-2 py-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Active Filter Pills & Clear Filters Link Styling (/shop) --}}
                    <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-700 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Active Filter Pills &amp; Clear Filters Link Styling (/shop)</p>
                                <p class="text-xs text-slate-400">Override the default Tailwind colors for the Active Filters pills and the &ldquo;Clear All / Clear Filters&rdquo; link on /shop, or add custom CSS rules below. Leave any field blank to keep the default styling.</p>
                            </div>
                            <div class="shrink-0 flex items-center gap-3 px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border transition"
                                      style="background-color: {{ $shop_active_filter_pill_bg ?: '#e0e7ff' }}; color: {{ $shop_active_filter_pill_text ?: '#4338ca' }}; border-color: {{ $shop_active_filter_pill_border ?: '#c7d2fe' }};">
                                    Category: Sample <span class="font-black text-sm ml-0.5">&times;</span>
                                </span>
                                <span class="text-xs font-bold underline"
                                      style="color: {{ $shop_clear_filters_color ?: '#e11d48' }};">
                                    Clear All
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Active Pill Background</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="shop_active_filter_pill_bg" class="w-8 h-8 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="shop_active_filter_pill_bg" placeholder="Default (Tailwind)" class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Active Pill Text Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="shop_active_filter_pill_text" class="w-8 h-8 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="shop_active_filter_pill_text" placeholder="Default (Tailwind)" class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Active Pill Border Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="shop_active_filter_pill_border" class="w-8 h-8 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="shop_active_filter_pill_border" placeholder="Default (Tailwind)" class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Remove (&times;) Hover Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="shop_active_filter_pill_remove_hover" class="w-8 h-8 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="shop_active_filter_pill_remove_hover" placeholder="#e11d48" class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Clear Filters Link Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="shop_clear_filters_color" class="w-8 h-8 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="shop_clear_filters_color" placeholder="#e11d48" class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Clear Filters Hover Color</label>
                                <div class="flex items-center gap-1.5">
                                    <input type="color" wire:model.live="shop_clear_filters_hover_color" class="w-8 h-8 shrink-0 border border-slate-200 rounded-lg cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="shop_clear_filters_hover_color" placeholder="#be123c" class="min-w-0 flex-1 px-2.5 py-1.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg text-slate-800 dark:text-slate-100 text-xs font-mono focus:outline-none">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Active Filter Pills Custom CSS Overrides</label>
                            <textarea wire:model.defer="shop_active_filter_custom_css"
                                      rows="4"
                                      spellcheck="false"
                                      placeholder=".shop-active-filter-pill { border-radius: 0.5rem !important; }&#10;.shop-clear-filters-link { color: #0f766e !important; }"
                                      class="w-full px-3.5 py-2.5 bg-slate-900 dark:bg-slate-950 text-emerald-300 border border-slate-700 rounded-xl text-xs font-mono leading-relaxed focus:outline-none focus:border-indigo-500 resize-y"></textarea>
                            <p class="mt-1 text-[11px] text-slate-400">Target selectors: <code class="px-1 py-0.5 bg-slate-100 dark:bg-slate-700 rounded text-slate-600 dark:text-slate-200">.shop-active-filters-bar</code>, <code class="px-1 py-0.5 bg-slate-100 dark:bg-slate-700 rounded text-slate-600 dark:text-slate-200">.shop-active-filter-pill</code>, <code class="px-1 py-0.5 bg-slate-100 dark:bg-slate-700 rounded text-slate-600 dark:text-slate-200">.shop-active-filter-pill-remove</code>, and <code class="px-1 py-0.5 bg-slate-100 dark:bg-slate-700 rounded text-slate-600 dark:text-slate-200">.shop-clear-filters-link</code>.</p>
                        </div>
                    </div>

                    {{-- Sitewide Pagination Control Colors --}}
                    <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-700 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Sitewide Pagination Button Box Colors</p>
                                <p class="text-xs text-slate-400">Configure background, number, and hover colors for pagination controls across all catalog & list pages.</p>
                            </div>
                            <div class="shrink-0 flex items-center gap-1">
                                <span class="w-7 h-7 flex items-center justify-center text-xs font-bold rounded-lg shadow-sm" style="background-color: {{ $pagination_active_bg }}; color: {{ $pagination_active_text }};">1</span>
                                <span class="w-7 h-7 flex items-center justify-center text-xs font-bold rounded-lg border border-slate-200" style="background-color: {{ $pagination_inactive_bg }}; color: {{ $pagination_inactive_text }};">2</span>
                                <span class="w-7 h-7 flex items-center justify-center text-xs font-bold rounded-lg" style="background-color: {{ $pagination_hover_bg }}; color: {{ $pagination_active_bg }};">3</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Active Box BG</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="pagination_active_bg" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="pagination_active_bg" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Active Box Text</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="pagination_active_text" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="pagination_active_text" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Inactive Box BG</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="pagination_inactive_bg" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="pagination_inactive_bg" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Inactive Box Text</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="pagination_inactive_text" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="pagination_inactive_text" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Box Hover BG</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" wire:model.live="pagination_hover_bg" class="w-10 h-10 border border-slate-200 rounded-xl cursor-pointer bg-transparent p-0">
                                    <input type="text" wire:model.live="pagination_hover_bg" class="flex-1 px-3 py-2 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:outline-none">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- ── LOADERS & INTEGRATIONS ── --}}
        <div id="loaders-integrations" class="scroll-mt-24 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center p-2 rounded-lg bg-violet-50 dark:bg-violet-900/40 text-violet-600 dark:text-violet-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Loaders &amp; Integrations</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Google Fonts, Analytics tracking, and sitewide third-party scripts.</p>
                </div>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-700">

                {{-- Google Fonts URL / HTML --}}
                <div class="px-6 py-5 space-y-2">
                    <label for="google_fonts_url" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Google Fonts Stylesheet Link(s)
                    </label>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Paste complete `<link>` tags (preconnect &amp; stylesheet links) from <a href="https://fonts.google.com" target="_blank" class="text-indigo-500 hover:underline">fonts.google.com</a>, or a full stylesheet URL.
                    </p>
                    <textarea
                        id="google_fonts_url"
                        wire:model="google_fonts_url"
                        rows="4"
                        placeholder="&lt;link rel=&quot;preconnect&quot; href=&quot;https://fonts.googleapis.com&quot;&gt;&#10;&lt;link rel=&quot;preconnect&quot; href=&quot;https://fonts.gstatic.com&quot; crossorigin&gt;&#10;&lt;link href=&quot;https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap&quot; rel=&quot;stylesheet&quot;&gt;"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm font-mono placeholder:text-slate-400 dark:placeholder:text-slate-500 transition resize-y"
                    ></textarea>
                    @error('google_fonts_url')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Google Analytics ID --}}
                <div class="px-6 py-5 space-y-2">
                    <label for="google_analytics_id" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Google Analytics Measurement ID
                    </label>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Your GA4 Measurement ID (format: <code class="bg-slate-100 dark:bg-slate-700 px-1 rounded">G-XXXXXXXXXX</code>).
                        The full gtag.js snippet is injected automatically. Leave blank to disable.
                    </p>
                    <input
                        type="text"
                        id="google_analytics_id"
                        wire:model="google_analytics_id"
                        placeholder="G-XXXXXXXXXX"
                        maxlength="50"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 transition"
                    >
                    @error('google_analytics_id')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Custom JS Loader --}}
                <div class="px-6 py-5 space-y-2">
                    <label for="custom_js_loader" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Custom JS / Third-Party Scripts
                    </label>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Paste complete <code class="bg-slate-100 dark:bg-slate-700 px-1 rounded">&lt;script&gt;</code> tags or external script loader snippets.
                        These are injected sitewide just before <code class="bg-slate-100 dark:bg-slate-700 px-1 rounded">&lt;/body&gt;</code> on all public pages.
                    </p>
                    <textarea
                        id="custom_js_loader"
                        wire:model="custom_js_loader"
                        rows="6"
                        placeholder="<!-- e.g. Intercom, HubSpot, Hotjar, custom analytics -->"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm font-mono placeholder:text-slate-400 dark:placeholder:text-slate-500 transition resize-y"
                    ></textarea>
                    @error('custom_js_loader')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Site-Wide Plugin Shortcode --}}
                <div class="px-6 py-5 space-y-4"
                     x-data="{
                         swEnabled: @js((bool) $sitewide_plugin_shortcode_enabled),
                         swHasCode: @js(trim((string) $sitewide_plugin_shortcode) !== '')
                     }">
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2.5">
                                <label for="sitewide_plugin_shortcode" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                                    Site-Wide Plugin Shortcode
                                </label>
                                <span x-show="swEnabled" x-cloak class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300">
                                    Enabled
                                </span>
                                <span x-show="!swEnabled" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300">
                                    Disabled
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-2xl">
                                Enable the toggle on the right and enter a plugin shortcode (for example <code class="bg-slate-100 dark:bg-slate-700 px-1.5 py-0.5 rounded font-mono text-[11px]">[plugin:modal id=1]</code>) to render it automatically across your storefront without pasting it onto each page individually.
                            </p>
                            <div class="mt-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-900/50 px-3.5 py-2.5 text-xs text-slate-600 dark:text-slate-300 space-y-1 max-w-2xl">
                                <p>
                                    <span class="font-bold text-emerald-700 dark:text-emerald-400">Loads on:</span>
                                    Home page (<code class="font-mono text-[11px]">/</code>), CMS pages (including category &amp; tag pages), Shop (<code class="font-mono text-[11px]">/shop/</code>, category &amp; brand listings), Item view pages (<code class="font-mono text-[11px]">/items/*</code>), Knowledge Base landing &amp; article views (<code class="font-mono text-[11px]">/kb</code>), Login &amp; Register pages, Cart, and Checkout (<code class="font-mono text-[11px]">/checkout/</code>).
                                </p>
                                <p>
                                    <span class="font-bold text-rose-600 dark:text-rose-400">Does NOT load on:</span>
                                    Order Confirmation page (<code class="font-mono text-[11px]">/checkout/success/*</code>), Customer Account Dashboard (<code class="font-mono text-[11px]">/dashboard</code>, <code class="font-mono text-[11px]">/profile</code>, account &amp; ticket pages), or Admin pages.
                                </p>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-0.5">
                            <input
                                type="checkbox"
                                wire:model="sitewide_plugin_shortcode_enabled"
                                @change="swEnabled = $event.target.checked"
                                class="sr-only peer"
                            >
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                        </label>
                    </div>

                    <div>
                        <input
                            type="text"
                            id="sitewide_plugin_shortcode"
                            wire:model="sitewide_plugin_shortcode"
                            @input="swHasCode = $event.target.value.trim().length > 0"
                            placeholder="e.g. [plugin:modal id=1]"
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm font-mono placeholder:text-slate-400 dark:placeholder:text-slate-500 transition"
                        />
                        <p x-show="swHasCode && !swEnabled" x-cloak class="mt-2 text-xs font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 rounded-lg px-3 py-2">
                            Shortcode entered, but the Site-Wide Plugin Shortcode toggle above is currently <strong>Disabled</strong>. Turn the toggle ON and click <strong>Save Settings</strong> to display it across the storefront.
                        </p>
                        @error('sitewide_plugin_shortcode')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Store Maintenance Mode (Under Construction) --}}
                <div id="store-maintenance-mode" class="px-6 py-5 space-y-4 scroll-mt-24"
                     x-data="{ maintEnabled: @js((bool) $store_maintenance_mode) }">
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2.5">
                                <label for="store_maintenance_message" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                                    Disable Store (Under Construction / Maintenance Mode)
                                </label>
                                <span x-show="maintEnabled" x-cloak class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300">
                                    Maintenance Active
                                </span>
                                <span x-show="!maintEnabled" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300">
                                    Store Live
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-2xl">
                                When enabled, all public storefront pages, CMS pages, shop listings, and checkout return HTTP 503 with only the message below. The <code class="bg-slate-100 dark:bg-slate-700 px-1.5 py-0.5 rounded font-mono text-[11px]">/login</code> page remains accessible, and logged-in <strong>Administrators (Role ID 3)</strong> can still view the entire site normally.
                            </p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-0.5">
                            <input
                                type="checkbox"
                                wire:model="store_maintenance_mode"
                                @change="maintEnabled = $event.target.checked"
                                class="sr-only peer"
                            >
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-amber-500"></div>
                        </label>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label for="store_maintenance_heading" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">
                                Maintenance Page Heading
                            </label>
                            <input
                                type="text"
                                id="store_maintenance_heading"
                                wire:model="store_maintenance_heading"
                                placeholder="We'll Be Back Soon"
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition"
                            />
                            @error('store_maintenance_heading')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="store_maintenance_message" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">
                                Maintenance / Under Construction Message <span class="font-normal text-slate-400">(Plain text or safe HTML)</span>
                            </label>
                            <textarea
                                id="store_maintenance_message"
                                wire:model="store_maintenance_message"
                                rows="4"
                                placeholder="Our store is currently undergoing scheduled maintenance. Please check back soon."
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition resize-y"
                            ></textarea>
                            @error('store_maintenance_message')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- ── VISPERITY AI TOOLS INTEGRATION ── --}}
        <div id="visperity-ai-integration" class="scroll-mt-24 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center justify-center p-2 rounded-lg bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Visperity AI Tools Integration (API v4)</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Sync CMS pages, posts, and products directly to your Visperity AI dataset without web scraping, and configure Live Search, AI Assistant Chat, and Embedded Search.</p>
                    </div>
                </div>
                @if ($this->visperityConfigured)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Credentials Configured
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                        Credentials Required
                    </span>
                @endif
            </div>

            <div class="divide-y divide-slate-100 dark:divide-slate-700">
                {{-- 1. API v4 Credentials --}}
                <div class="px-6 py-5 space-y-4">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">1. Visperity Dataset Credentials</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Enter both your <strong>Dataset API Key</strong> and private <strong>API Secret Key</strong> from your Visperity Dashboard &rarr; <strong>API Credentials</strong> drawer before enabling automatic syncing.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="visperity_dataset_api_key" class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Dataset API Key
                            </label>
                            <input type="text"
                                   id="visperity_dataset_api_key"
                                   wire:model.live="visperity_dataset_api_key"
                                   autocomplete="off"
                                   placeholder="e.g. SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2 font-mono focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" />
                            @error('visperity_dataset_api_key')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-data="{ showSecret: false }">
                            <label for="visperity_api_secret_key" class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                API Secret Key
                            </label>
                            <div class="flex items-center gap-2">
                                <input :type="showSecret ? 'text' : 'password'"
                                       id="visperity_api_secret_key"
                                       wire:model.live="visperity_api_secret_key"
                                       autocomplete="new-password"
                                       placeholder="Paste your private 32-character API Secret Key"
                                       class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2 font-mono focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" />
                                <button type="button"
                                        @click="showSecret = !showSecret"
                                        class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-600 cursor-pointer shrink-0"
                                        x-text="showSecret ? 'Hide' : 'Show'">Show</button>
                            </div>
                            @error('visperity_api_secret_key')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                        <div>
                            <label for="visperity_api_base_url" class="block text-xs font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                API Base URL
                            </label>
                            <input type="url"
                                   id="visperity_api_base_url"
                                   wire:model="visperity_api_base_url"
                                   placeholder="https://api.visperity.com"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2 font-mono focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" />
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Default: <code class="font-mono">https://api.visperity.com</code></p>
                            @error('visperity_api_base_url')
                                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pb-1">
                            <button type="button"
                                    wire:click="testVisperityConnection"
                                    wire:loading.attr="disabled"
                                    wire:target="testVisperityConnection"
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 dark:bg-indigo-600 dark:hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition cursor-pointer disabled:opacity-60">
                                <span wire:loading.remove wire:target="testVisperityConnection">Test API Connection</span>
                                <span wire:loading wire:target="testVisperityConnection">Testing…</span>
                            </button>

                            <button type="button"
                                    wire:click="openVisperityBulkSyncModal"
                                    wire:loading.attr="disabled"
                                    wire:target="openVisperityBulkSyncModal,confirmVisperityBulkSync"
                                    @disabled(!$this->visperityConfigured)
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 dark:bg-emerald-600 dark:hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                <span wire:loading.remove wire:target="openVisperityBulkSyncModal">Index All Content</span>
                                <span wire:loading wire:target="openVisperityBulkSyncModal">Preparing…</span>
                            </button>

                            @if ($visperityTestMessage)
                                <span class="text-xs font-semibold {{ $visperityTestSuccess ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ $visperityTestMessage }}
                                </span>
                            @endif
                        </div>
                    </div>

                    @if ($visperityBulkSyncMessage)
                        <div class="rounded-xl border px-4 py-3 text-xs leading-relaxed {{ $visperityBulkSyncSuccess ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200' : 'bg-red-50 dark:bg-red-950/40 border-red-200 dark:border-red-800 text-red-800 dark:text-red-200' }}">
                            <p class="font-semibold">{{ $visperityBulkSyncMessage }}</p>
                            @if (!empty($visperityBulkSyncErrors))
                                <ul class="mt-2 list-disc list-inside space-y-0.5 text-[11px] opacity-90">
                                    @foreach ($visperityBulkSyncErrors as $errLine)
                                        <li>{{ $errLine }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- 2. Automatic Content Indexing & Patching Checkboxes --}}
                <div class="px-6 py-5 space-y-4 {{ $this->visperityConfigured ? '' : 'opacity-60' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">2. Automatic Indexing &amp; Patching (POST / PATCH)</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Sends clean CMS content, KB articles (<code class="font-mono">/kb/{slug}</code>), and products directly without scraping, and submits Brands (<code class="font-mono">/brands/{slug}</code>) and Categories (<code class="font-mono">/section/{slug}</code>) to Visperity&rsquo;s API scraper so dynamic product listings &amp; pricing are captured automatically, using <code class="font-mono">cms-{id}</code>, <code class="font-mono">kb-{id}</code>, <code class="font-mono">product-{id}</code>, <code class="font-mono">brand-{id}</code>, and <code class="font-mono">category-{id}</code> as <code class="font-mono">external_id</code>.
                            </p>
                        </div>
                        @if (!$this->visperityConfigured)
                            <span class="text-[11px] font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 px-2.5 py-0.5 rounded-full">
                                Enter credentials above to unlock
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 p-4 space-y-3">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 uppercase tracking-wider">Index New Content (POST)</h4>
                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-0.5">POST /v4/datasets/{dataset-api-key}</p>
                            </div>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_index_new_posts" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Index New Posts</span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_index_new_pages" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Index New Pages</span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_index_new_products" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Index New Products</span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_index_new_brands" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Index New Brands <span class="text-xs text-slate-500 dark:text-slate-400">(Visible in Menus &amp; Shop Filters)</span></span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_index_new_categories" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Index New Categories &amp; Subcategories <span class="text-xs text-slate-500 dark:text-slate-400">(Show in Public Nav Menu)</span></span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_index_new_kb_articles" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Index New KB Articles <span class="text-xs text-slate-500 dark:text-slate-400">(individual <code class="font-mono">/kb/{slug}</code> records)</span></span>
                            </label>
                        </div>

                        <div class="rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 p-4 space-y-3">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100 uppercase tracking-wider">Update Existing Content (PATCH)</h4>
                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-0.5">PATCH /v4/datasets/{dataset-api-key}/{external-id}</p>
                            </div>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_patch_posts" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Update (PATCH) Posts</span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_patch_pages" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Update (PATCH) Pages</span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_patch_products" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Update (PATCH) Products</span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_patch_brands" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Update (PATCH) Brands</span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_patch_categories" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Update (PATCH) Categories &amp; Subcategories</span>
                            </label>
                            <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" wire:model="visperity_patch_kb_articles" @disabled(!$this->visperityConfigured) class="rounded border-slate-300 dark:border-slate-600 text-indigo-600 focus:ring-indigo-500" />
                                <span>Update (PATCH) KB Articles</span>
                            </label>
                        </div>
                    </div>

                    <div class="rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/80 dark:border-indigo-800/60 px-4 py-3 text-xs text-indigo-900 dark:text-indigo-200 leading-relaxed">
                        <strong>Automatic Exclusions &amp; Default Category Tags:</strong> CMS pages/posts that are inactive, gated (access code or required product purchase), expired, or marked <em>Exclude from Search</em> are automatically skipped. Products that are inactive or have <em>Show in Results</em> disabled, brands hidden from <em>Menus &amp; Shop Filters</em>, categories/subcategories hidden from the <em>Public Nav Menu</em>, and inactive Knowledge Base articles are also automatically excluded. Newly indexed records are tagged as <code class="font-mono">Product</code> (products), <code class="font-mono">Brand</code> (brands), <code class="font-mono">Category</code> (categories/subcategories), <code class="font-mono">Site Page</code> (CMS pages &amp; posts), and <code class="font-mono">KB Article</code> (Knowledge Base articles).
                    </div>
                </div>

                {{-- 3. Frontend Widget Setup Instructions --}}
                <div class="px-6 py-5 space-y-4">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">3. Frontend Widget Setup Instructions</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Connect your Visperity Live Search, AI Assistant Chat Agent, and Embedded Search Results page using SiteStorePro&rsquo;s built-in script fields:
                        </p>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                        {{-- Live Search --}}
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100">A. Live Search Autocomplete</span>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-sky-100 dark:bg-sky-900/50 text-sky-700 dark:text-sky-300">Plugin</span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                Open <a href="{{ route('admin.plugins.index') }}" class="text-indigo-600 dark:text-indigo-400 font-semibold hover:underline">Admin &rarr; Plugins</a>, select the <strong>Live Search 2026</strong> display plugin, and paste your Visperity <strong>Live Search JS widget code</strong> into its <strong>Custom JS</strong> field. SiteStorePro automatically disables the built-in dropdown and attaches Visperity Live Search to your search form.
                            </p>
                        </div>

                        {{-- Sitewide Assistant Chat --}}
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100">B. Whole-Site AI Chat Agent</span>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-violet-100 dark:bg-violet-900/50 text-violet-700 dark:text-violet-300">Same Page</span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                Copy your Visperity <strong>Virtual Assistant Chat JS</strong> <code class="font-mono">&lt;script&gt;</code> tag and paste it into <a href="#custom_js_loader" class="text-indigo-600 dark:text-indigo-400 font-semibold hover:underline">Loaders &amp; Integrations &rarr; Custom JS / Third-Party Scripts</a> directly above on this settings page to load the AI Chat Agent sitewide before <code class="font-mono">&lt;/body&gt;</code>.
                            </p>
                        </div>

                        {{-- Embedded Search Results Page --}}
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100">C. Embedded Search (<code class="font-mono">/search</code>)</span>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300">CMS Page</span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                Open <a href="{{ route('admin.cms-pages.index') }}" class="text-indigo-600 dark:text-indigo-400 font-semibold hover:underline">Admin &rarr; CMS Pages</a>, edit the <strong>Search Results</strong> (<code class="font-mono">/search</code>) page (which already includes <code class="font-mono">.sbpro-embedded-container</code>), and paste your Visperity <strong>Embedded Search JS widget</strong> into the page&rsquo;s <strong>Custom JS</strong> field. <strong>Important:</strong> When adding the Visperity Embedded Search JS script to <code class="font-mono">/search/</code>, you must switch to <strong>Code View</strong> in the page editor and remove the default search plugin shortcode (<code class="font-mono">[plugin:live-search-2026 mode=results]</code>) from the page HTML.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- 4. Recent Sync Activity Log --}}
                @if ($this->visperityConfigured)
                    <div x-data="{ openLog: false }" class="px-6 py-4 bg-slate-50/50 dark:bg-slate-900/30">
                        <div class="flex items-center justify-between gap-2">
                            <button type="button" @click="openLog = !openLog" class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                <svg class="w-3.5 h-3.5 transition-transform" :class="{ 'rotate-90': openLog }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                <span>Recent Visperity Sync Activity ({{ $this->visperitySyncLog->count() }})</span>
                            </button>
                            @if ($this->visperitySyncLog->isNotEmpty())
                                <button type="button" wire:click="clearVisperitySyncLog" class="text-xs font-semibold text-slate-500 hover:text-red-600 dark:text-slate-400 dark:hover:text-red-400 cursor-pointer">
                                    Clear Log
                                </button>
                            @endif
                        </div>

                        <div x-show="openLog" style="display: none;" class="mt-3 overflow-x-auto">
                            @if ($this->visperitySyncLog->isEmpty())
                                <p class="text-xs text-slate-500 dark:text-slate-400">No sync requests recorded yet. Create or update an eligible CMS page, post, or product to see activity here.</p>
                            @else
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-xs text-left">
                                    <thead class="text-[11px] uppercase text-slate-500 dark:text-slate-400">
                                        <tr>
                                            <th class="py-2 pr-3">Synced</th>
                                            <th class="py-2 pr-3">External ID</th>
                                            <th class="py-2 pr-3">Title</th>
                                            <th class="py-2 pr-3">Method</th>
                                            <th class="py-2 pr-3">HTTP</th>
                                            <th class="py-2">Status / Error</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                                        @foreach ($this->visperitySyncLog as $logRow)
                                            <tr>
                                                <td class="py-2 pr-3 whitespace-nowrap text-slate-500 dark:text-slate-400">{{ $logRow->last_synced_at?->format('Y-m-d H:i:s') }}</td>
                                                <td class="py-2 pr-3 font-mono">{{ $logRow->external_id }}</td>
                                                <td class="py-2 pr-3 max-w-[220px] truncate">{{ $logRow->title }}</td>
                                                <td class="py-2 pr-3 font-mono">{{ $logRow->last_method }}</td>
                                                <td class="py-2 pr-3">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $logRow->last_success ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' : 'bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-300' }}">
                                                        {{ $logRow->last_status }}
                                                    </span>
                                                </td>
                                                <td class="py-2 text-slate-500 dark:text-slate-400">{{ $logRow->last_success ? 'OK' : ($logRow->last_error ?: 'Failed') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- ── PRODUCT REVIEWS ── --}}
        <div id="product-reviews" class="scroll-mt-24 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center p-2 rounded-lg bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Product Reviews & Ratings</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Enable site-wide user comments and ratings on items, or embed a third-party review script.</p>
                </div>
            </div>
            <div class="px-6 py-5 space-y-6">
                {{-- Global Toggle --}}
                <div class="flex items-center justify-between">
                    <div class="flex flex-col">
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Enable Product Reviews</label>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Allow users to leave ratings and comments on products globally.</span>
                    </div>
                    <button type="button" 
                            wire:click="$toggle('enable_reviews')" 
                            class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2 {{ $enable_reviews ? 'bg-indigo-600' : 'bg-slate-200 dark:bg-slate-700' }}"
                            role="switch">
                        <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out {{ $enable_reviews ? 'translate-x-5' : 'translate-x-0' }}"></span>
                    </button>
                </div>

                {{-- Third Party Review Script --}}
                <div class="space-y-2">
                    <label for="third_party_reviews_js" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Third-Party Review Embed Snippet (JavaScript)
                    </label>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Paste third-party review widgets (e.g., Trustpilot, Yotpo, or Google Customer Reviews code). 
                        <strong>Including any code here automatically disables the Laravel native reviews form.</strong>
                    </p>
                    <textarea
                        id="third_party_reviews_js"
                        wire:model="third_party_reviews_js"
                        rows="4"
                        placeholder="&lt;script src=&quot;https://example.com/widget.js&quot;&gt;&lt;/script&gt;"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition font-mono"
                    ></textarea>
                    @error('third_party_reviews_js')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- ── KNOWLEDGE BASE ── --}}
        <div id="knowledge-base-settings" class="scroll-mt-24 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center p-2 rounded-lg bg-teal-50 dark:bg-teal-900/40 text-teal-600 dark:text-teal-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Knowledge Base</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Customize the Knowledge Base search form or embed a third-party search script.</p>
                </div>
            </div>
            <div class="px-6 py-5 space-y-6">
                {{-- Custom Knowledge Base Search Script --}}
                <div class="space-y-2">
                    <label for="kb_custom_search_js" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                        Custom Knowledge Base Search Script (JavaScript)
                    </label>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Paste a third-party search embed script (e.g., an AI search service like Visperity).
                        <strong>When any script is entered here, the default Knowledge Base keyword search form is disabled (hidden) and replaced with a <code class="bg-slate-100 dark:bg-slate-700 px-1 rounded">&lt;div class="kb-search-form"&gt;</code> container, and default search results are hidden when a search query is active.</strong>
                    </p>
                    <textarea
                        id="kb_custom_search_js"
                        wire:model="kb_custom_search_js"
                        rows="5"
                        placeholder="&lt;script src=&quot;https://example.com/kb-search.js&quot;&gt;&lt;/script&gt;"
                        class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition font-mono resize-y"
                    ></textarea>
                    @error('kb_custom_search_js')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- ── GENERAL / TIMEZONE ── --}}
        <div id="general-settings" class="scroll-mt-24 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center p-2 rounded-lg bg-emerald-50 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100">General</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Site-wide timezone that controls all displayed dates and times.</p>
                </div>
            </div>
            <div class="px-6 py-5 space-y-2">
                <label for="timezone" class="block text-sm font-medium text-slate-700 dark:text-slate-300">
                    Site Timezone
                </label>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    All order dates, timestamps, and scheduled jobs will display in this timezone.
                    Changes take effect immediately after saving.
                </p>
                <select
                    id="timezone"
                    wire:model="timezone"
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 text-sm px-3 py-2.5 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition"
                >
                    @foreach($timezoneGroups as $groupLabel => $zones)
                        <optgroup label="{{ $groupLabel }}">
                            @foreach($zones as $tzId => $tzName)
                                <option value="{{ $tzId }}" @selected($timezone === $tzId)>{{ $tzName }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('timezone')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- ── CMS DOWNLOADS ── --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center p-2 rounded-lg bg-teal-50 dark:bg-teal-900/40 text-teal-600 dark:text-teal-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                        CMS Downloads
                        <a href="{{ route('admin.cms-downloads.index') }}" wire:navigate
                           class="text-teal-500 hover:text-teal-700 dark:hover:text-teal-300 transition-colors"
                           title="Go to Downloads Manager">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </a>
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        File type icon style used by the
                        <a href="{{ route('admin.cms-downloads.index') }}" wire:navigate class="text-teal-600 dark:text-teal-400 hover:underline font-medium">Downloads Manager</a>
                        when a download link shortcode has an icon position set. The selected pack applies globally to all CMS download links on both admin and public pages.
                    </p>
                </div>
            </div>
            <div class="px-6 py-6">
                <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-4">File Icon Pack</label>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach([
                        ['vivid',   'Vivid',   'file-icon-vivid',    'Bold, colourful filled icons. Best for light backgrounds.'],
                        ['classic', 'Classic', 'file-icon-classic',  'Clean monochrome style. Timeless and professional.'],
                        ['square',  'Square',  'file-icon-square-o', 'Square outline style. Modern and minimal.'],
                    ] as [$val, $name, $cssClass, $desc])
                        <label class="cursor-pointer group">
                            <input type="radio" wire:model.live="file_icon_pack" value="{{ $val }}" class="sr-only peer">
                            <div class="border-2 rounded-2xl p-5 transition-all
                                peer-checked:border-teal-500 peer-checked:bg-teal-50 dark:peer-checked:bg-teal-950/30
                                border-slate-200 dark:border-slate-600
                                hover:border-teal-300 dark:hover:border-teal-700">

                                {{-- Pack name + selected indicator --}}
                                <div class="flex items-center justify-between mb-3">
                                    <span class="text-sm font-bold text-slate-700 dark:text-slate-300 group-hover:text-teal-700 dark:group-hover:text-teal-400 transition-colors peer-checked:text-teal-700">
                                        {{ $name }}
                                    </span>
                                    <span class="hidden peer-checked:flex items-center justify-center w-5 h-5 rounded-full bg-teal-500">
                                        <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                    @if($file_icon_pack === $val)
                                        <span class="flex items-center justify-center w-5 h-5 rounded-full bg-teal-500">
                                            <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </span>
                                    @endif
                                </div>

                                {{-- Live icon previews using each pack's own CSS class --}}
                                <div class="flex items-center gap-2 mb-3 flex-wrap">
                                    @foreach(['pdf','docx','mp4','zip','mp3','jpg'] as $previewExt)
                                        <span class="fiv-cla {{ $cssClass }} fiv-icon-{{ $previewExt }}" style="font-size:1.8em; line-height:1;"></span>
                                    @endforeach
                                </div>

                                <p class="text-xs text-slate-400 dark:text-slate-500 leading-relaxed">{{ $desc }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>

                <p class="text-xs text-slate-400 dark:text-slate-500 mt-4 flex items-start gap-1.5">
                    <svg class="w-3.5 h-3.5 shrink-0 mt-0.5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    All three packs use the
                    <a href="https://github.com/dmhendricks/file-icon-vectors" target="_blank" rel="noopener" class="text-teal-500 hover:underline">file-icon-vectors</a>
                    library at v1.0.0 via jsDelivr CDN — no additional installation needed.
                    The icon is only shown when a download's icon position is set to anything other than "None" in the Downloads Manager.
                </p>
            </div>
        </div>

        {{-- Product Breadcrumbs --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700 rounded-2xl shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Product Breadcrumbs</h3>
                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Control visibility of category breadcrumb navigation paths on product detail and shop catalog pages.</p>
                </div>
            </div>
            <div class="p-6 space-y-5">
                {{-- Product Details Page Breadcrumbs Toggle --}}
                <div class="flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Show Breadcrumbs on Product Details Page</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, displays full ancestor category hierarchy trail (e.g. <code class="px-1 py-0.5 bg-slate-100 dark:bg-slate-700 rounded font-mono text-[11px]">Shop &gt; Category &gt; Sub-Category &gt; Product Title</code>) on the product details page.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="show_product_details_breadcrumbs" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Shop Page Breadcrumbs Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Show Breadcrumbs on Shop / Catalog Page</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, displays breadcrumbs navigation bar on the main shop catalog page (<code class="px-1 py-0.5 bg-slate-100 dark:bg-slate-700 rounded font-mono text-[11px]">/shop</code>).
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="show_shop_breadcrumbs" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Return to Search Results Link Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Show "Return to Search Results" Link on Product Details Page</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, displays a "Return to search results" backlink on product item pages if the customer previously navigated from a search or filtered catalog query. (Default: On)
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="show_return_to_search_results" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>
            </div>
        </div>

        {{-- Shop Display --}}
        <div id="shop-settings" class="scroll-mt-24 bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Shop Settings & Display</h3>
                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Configure product listing behaviors, filter visibility, custom header content, and image ratios.</p>
                </div>
            </div>
            <div class="p-6 space-y-5">

                {{-- Image Orientation --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Product Image Orientation</label>
                    <p class="text-xs text-slate-400 dark:text-slate-500 mb-3">
                        Select the aspect ratio that matches your product source images. This affects the shop listing pages, product detail gallery, and all display plugins.
                        Choose <strong>16:9 Widescreen</strong> for landscape/banner-style images, or <strong>1:1 Square</strong> for square product photos.
                        Images will be displayed without cropping when the correct orientation is selected.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                        {{-- 16:9 option --}}
                        <label for="orientation-16-9"
                               class="relative flex items-start gap-4 p-4 rounded-xl border-2 cursor-pointer transition-all duration-150
                                      {{ $product_image_orientation === '16:9'
                                            ? 'border-violet-500 bg-violet-50 dark:bg-violet-900/20 shadow-sm'
                                            : 'border-slate-200 dark:border-slate-600 hover:border-violet-300 dark:hover:border-violet-500 bg-white dark:bg-slate-700/40' }}">
                            <input type="radio" id="orientation-16-9" wire:model="product_image_orientation"
                                   value="16:9" class="sr-only">
                            {{-- 16:9 icon preview --}}
                            <span class="shrink-0 mt-0.5 flex flex-col items-center justify-center w-14 h-9 rounded-lg border-2
                                         {{ $product_image_orientation === '16:9' ? 'border-violet-400 bg-violet-100 dark:bg-violet-800/40' : 'border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700' }}">
                                <svg class="w-5 h-3 {{ $product_image_orientation === '16:9' ? 'text-violet-500' : 'text-slate-400 dark:text-slate-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 14">
                                    <rect x="1" y="1" width="22" height="12" rx="2" stroke-width="2"/>
                                    <circle cx="12" cy="7" r="3" stroke-width="1.5"/>
                                </svg>
                            </span>
                            <div class="flex-1">
                                <p class="text-sm font-bold {{ $product_image_orientation === '16:9' ? 'text-violet-700 dark:text-violet-300' : 'text-slate-700 dark:text-slate-200' }}">
                                    16:9 Widescreen
                                    @if($product_image_orientation === '16:9')
                                        <span class="ml-1.5 text-[10px] font-semibold text-violet-500 bg-violet-100 dark:bg-violet-900/50 px-1.5 py-0.5 rounded-full">Active</span>
                                    @endif
                                </p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 leading-relaxed">Landscape/banner images. Container fills a 16:9 frame — images are cover-cropped to fill width.</p>
                            </div>
                            @if($product_image_orientation === '16:9')
                                <span class="absolute top-3 right-3 inline-flex items-center justify-center w-5 h-5 rounded-full bg-violet-500 text-white shadow-sm">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                </span>
                            @endif
                        </label>

                        {{-- 1:1 option --}}
                        <label for="orientation-1-1"
                               class="relative flex items-start gap-4 p-4 rounded-xl border-2 cursor-pointer transition-all duration-150
                                      {{ $product_image_orientation === '1:1'
                                            ? 'border-violet-500 bg-violet-50 dark:bg-violet-900/20 shadow-sm'
                                            : 'border-slate-200 dark:border-slate-600 hover:border-violet-300 dark:hover:border-violet-500 bg-white dark:bg-slate-700/40' }}">
                            <input type="radio" id="orientation-1-1" wire:model="product_image_orientation"
                                   value="1:1" class="sr-only">
                            {{-- 1:1 icon preview --}}
                            <span class="shrink-0 mt-0.5 flex flex-col items-center justify-center w-10 h-10 rounded-lg border-2
                                         {{ $product_image_orientation === '1:1' ? 'border-violet-400 bg-violet-100 dark:bg-violet-800/40' : 'border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700' }}">
                                <svg class="w-5 h-5 {{ $product_image_orientation === '1:1' ? 'text-violet-500' : 'text-slate-400 dark:text-slate-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <rect x="2" y="2" width="20" height="20" rx="2" stroke-width="2"/>
                                    <circle cx="12" cy="12" r="4" stroke-width="1.5"/>
                                </svg>
                            </span>
                            <div class="flex-1">
                                <p class="text-sm font-bold {{ $product_image_orientation === '1:1' ? 'text-violet-700 dark:text-violet-300' : 'text-slate-700 dark:text-slate-200' }}">
                                    1:1 Square
                                    @if($product_image_orientation === '1:1')
                                        <span class="ml-1.5 text-[10px] font-semibold text-violet-500 bg-violet-100 dark:bg-violet-900/50 px-1.5 py-0.5 rounded-full">Active</span>
                                    @endif
                                </p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 leading-relaxed">Square product photos. Container is a perfect square — images are contained without cropping.</p>
                            </div>
                            @if($product_image_orientation === '1:1')
                                <span class="absolute top-3 right-3 inline-flex items-center justify-center w-5 h-5 rounded-full bg-violet-500 text-white shadow-sm">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                </span>
                            @endif
                        </label>
                    </div>
                </div>

                {{-- Default Product Placeholder Image --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Default Product Placeholder Image (No Image Available)</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 max-w-2xl">
                            Displayed automatically across the Shop catalog, Product Details gallery, Quick Shop modal, Featured Items, Cross-Sell lists, and Recommendations whenever a product has no active image or its image fails to load. Replaces the built-in default placeholder when configured.
                        </p>
                    </div>

                    {{-- Source type selector --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
                        @foreach([
                            'local'     => 'Local Upload',
                            'url'       => 'Direct URL',
                            'svg'       => 'Inline SVG',
                            's3'        => 'S3 (.env)',
                            'custom_s3' => 'Custom S3',
                            'cdn'       => 'CDN + Path',
                        ] as $val => $label)
                            <label class="flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border text-xs font-bold cursor-pointer transition-all
                                          {{ $product_placeholder_type === $val
                                                ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 shadow-sm'
                                                : 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700/40 text-slate-600 dark:text-slate-300 hover:border-indigo-300' }}">
                                <input type="radio" wire:model.live="product_placeholder_type" value="{{ $val }}" class="sr-only">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>

                    {{-- Local Upload --}}
                    @if($product_placeholder_type === 'local')
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block">Upload Placeholder Image (SVG, PNG, JPG, WebP)</label>
                            <input type="file" wire:model="product_placeholder_upload" accept="image/*,.svg"
                                   class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            @error('product_placeholder_upload') <span class="text-xs text-red-500 block">{{ $message }}</span> @enderror
                            @if($product_placeholder_path)
                                <p class="text-xs text-slate-400 font-mono">Saved path: {{ $product_placeholder_path }}</p>
                            @endif
                        </div>
                    @endif

                    {{-- Direct URL or Site Path --}}
                    @if($product_placeholder_type === 'url')
                        <div>
                            <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">Image URL or Relative Path</label>
                            <input type="text" wire:model="product_placeholder_path" placeholder="https://cdn.example.com/no-image.svg or /images/default-product-no-image.svg"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                            @error('product_placeholder_path') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    {{-- Inline SVG Markup --}}
                    @if($product_placeholder_type === 'svg')
                        <div>
                            <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">Inline SVG Markup</label>
                            <textarea wire:model="product_placeholder_svg_html" rows="6" placeholder='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 450">...</svg>'
                                      class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-xs font-mono focus:outline-none focus:border-indigo-400 resize-y"></textarea>
                            @error('product_placeholder_svg_html') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    {{-- S3 (.env) --}}
                    @if($product_placeholder_type === 's3')
                        <div class="space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">S3 Path / Key</label>
                                    <input type="text" wire:model="product_placeholder_path" placeholder="placeholders/no-image.svg"
                                           class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">Optional CDN URL Prefix</label>
                                    <input type="text" wire:model="product_placeholder_cdn_url" placeholder="https://cdn.example.com"
                                           class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">Direct S3 File Upload</label>
                                <input type="file" wire:model="product_placeholder_upload" accept="image/*,.svg"
                                       class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            </div>
                        </div>
                    @endif

                    {{-- Custom S3 --}}
                    @if($product_placeholder_type === 'custom_s3')
                        <div class="space-y-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">S3 Bucket Name</label>
                                    <input type="text" wire:model.live="product_placeholder_s3_bucket" placeholder="my-bucket"
                                           class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">AWS Region</label>
                                    <input type="text" wire:model.live="product_placeholder_s3_region" placeholder="us-east-1"
                                           class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">AWS Access Key ID</label>
                                    <input type="text" wire:model.live="product_placeholder_s3_key" placeholder="AKIA..."
                                           class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">AWS Secret Access Key</label>
                                    <input type="password" wire:model.live="product_placeholder_s3_secret" placeholder="Secret Key"
                                           class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">S3 Path / Key</label>
                                    <input type="text" wire:model="product_placeholder_path" placeholder="placeholders/no-image.svg"
                                           class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                                <div>
                                    <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">Optional CDN URL Prefix</label>
                                    <input type="text" wire:model="product_placeholder_cdn_url" placeholder="https://cdn.example.com"
                                           class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">Direct Custom S3 File Upload</label>
                                <input type="file" wire:model="product_placeholder_upload" accept="image/*,.svg"
                                       class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            </div>
                        </div>
                    @endif

                    {{-- CDN + Path --}}
                    @if($product_placeholder_type === 'cdn')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">CDN Base URL</label>
                                <input type="text" wire:model="product_placeholder_cdn_url" placeholder="https://cdn.example.com"
                                       class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                                @error('product_placeholder_cdn_url') <span class="text-xs text-red-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1.5">File Path</label>
                                <input type="text" wire:model="product_placeholder_path" placeholder="images/no-image.svg"
                                       class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl text-slate-800 dark:text-slate-100 text-sm font-medium focus:outline-none focus:border-indigo-400">
                            </div>
                        </div>
                    @endif

                    {{-- Current Default Product Placeholder Preview --}}
                    @php
                        $currentPlaceholder = \App\Models\CmsSetting::resolveProductPlaceholderImage();
                        $currentPlaceholderSrc = \App\Models\CmsSetting::productPlaceholderSrc();
                    @endphp
                    @if($currentPlaceholder['type'] !== null)
                        <div class="mt-3 p-4 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-2xl flex items-center gap-4">
                            <img src="{{ $currentPlaceholderSrc }}" alt="Default Product Placeholder Preview"
                                 class="h-16 w-28 object-contain rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shrink-0">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-200">
                                    Active Custom Placeholder ({{ strtoupper($currentPlaceholder['type']) }})
                                </p>
                                @if($currentPlaceholder['type'] === 'url')
                                    <p class="text-xs text-slate-400 break-all mt-0.5">{{ $currentPlaceholder['value'] }}</p>
                                @else
                                    <p class="text-xs text-slate-400 mt-0.5">Custom inline SVG active across all product listings &amp; galleries.</p>
                                @endif
                            </div>
                            <button type="button" wire:click="clearProductPlaceholder"
                                    class="px-3 py-1.5 bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 text-xs font-bold rounded-xl hover:bg-red-100 dark:hover:bg-red-900/50 transition-all shrink-0 cursor-pointer">
                                Clear
                            </button>
                        </div>
                    @else
                        <div class="mt-3 p-3.5 bg-slate-50 dark:bg-slate-900/40 border border-dashed border-slate-300 dark:border-slate-600 rounded-2xl flex items-center gap-4">
                            <img src="{{ $currentPlaceholderSrc }}" alt="Built-in Default Placeholder"
                                 class="h-12 w-16 object-contain rounded-lg border border-slate-200 dark:border-slate-700 bg-white shrink-0">
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                No custom placeholder configured — the built-in default <strong>"Image Not Available"</strong> placeholder is currently shown.
                            </p>
                        </div>
                    @endif
                </div>

                {{-- Disable Shop Landing Page Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Disable Shop Landing Page (Redirect to Home)</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, visitors navigating to the main shop landing page (<code class="px-1 py-0.5 bg-slate-100 dark:bg-slate-700 rounded text-slate-600 dark:text-slate-300 font-mono text-[11px]">/shop</code>) without any active category, brand, or search filters will automatically be redirected to the home page.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="disable_shop_landing" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-violet-600"></div>
                    </label>
                </div>

                {{-- Disable Default Product Listing on Shop Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Disable Default Product Listing on Shop Page</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, no products will appear on the main <code class="px-1 py-0.5 bg-slate-100 dark:bg-slate-700 rounded text-slate-600 dark:text-slate-300 font-mono text-[11px]">/shop</code> page when viewed directly until the customer applies a search term or filter (category, brand, price slider, etc.).
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="shop_disable_default_product_listing" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Hide All Filters Until Filter Applied Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Hide All Filters Until Filter Applied</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, hides the filter sidebars and the advanced search filter toggle button on the shop page until a filter or search is active.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="shop_hide_filters_until_applied" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Hide Brand Name Above Product Title Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Hide Brand Name Above Product Title</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, the brand name displayed above product titles on catalog search results, featured items, and cross-selling product cards/lists will be hidden.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="hide_catalog_brand_name" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Hide Variants with 0.00 Pricing Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Hide Variants with 0.00 Pricing</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, all pricing displays (catalog, featured items, cross-selling items, and product item views) will not show or include variants in price ranges if the variant price is $0.00. Also excludes $0.00 variants from Amazon and eBay product exports.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="hide_zero_price_variants" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Display Stock Levels Over 25 as 25+ Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Display Stock Levels Over 25 as "25+"</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, if an item or variant has more than 25 units in stock, the storefront item view and quick shop modals will display "25+ in stock" instead of the exact number (e.g. 150 becomes 25+). If stock is 25 or lower (e.g. 13), the exact number is displayed.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="display_stock_25_plus" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Enable Advanced Search Filtering Panel Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Enable Advanced Search Filtering Panel</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, a slideout drawer and collapsible filter panel will appear on the shop page allowing multi-select filtering by Brands, Categories, Subcategories, Price Slider, and Dynamic JSON Variant Attributes (Size, Color, etc.). (OFF by default).
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="enable_advanced_shop_search" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Enable Variant & Option Filters on Advanced Search Slideout Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Enable Variant(s) &amp; Option(s) Filters on Advanced Search Slideout</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, dynamic product variant options (such as Color, Size, Style, etc.) appear as filter options in the advanced search slideout. If turned off, no variants or options will show up as filter options on the slideout (only Categories, Brands, and Price filters will be shown).
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="enable_advanced_shop_search_attributes" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Show SKU After Item Name In Cart | Order Details --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Show SKU After Item Name In Cart | Order Details <span class="font-normal text-slate-400 dark:text-slate-500">(e.g. Name (SKU))</span></label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, appends the variant SKU to the product title in the shopping cart, checkout, order review, customer invoices, and admin order details.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="cart_show_sku" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Show Model / Part No After Item Name In Cart | Order Details --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Show Model / Part No After Item Name In Cart | Order Details <span class="font-normal text-slate-400 dark:text-slate-500">(e.g. Name (Part No))</span></label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, appends the variant Model / Part Number (if set on the variant) to the product title in the shopping cart, checkout, order review, customer invoices, and admin order details.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="cart_show_part_number" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Show Variant(s) Name After Item Name In Cart | Order Details --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Show Variant(s) Name After Item Name In Cart | Order Details <span class="font-normal text-slate-400 dark:text-slate-500">(e.g. Name (Variant(s)))</span></label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, appends the selected variant attribute values (e.g. <code class="px-1 py-0.5 bg-slate-100 dark:bg-slate-700 rounded text-slate-600 dark:text-slate-300 font-mono text-[11px]">Blue</code> or <code class="px-1 py-0.5 bg-slate-100 dark:bg-slate-700 rounded text-slate-600 dark:text-slate-300 font-mono text-[11px]">XL &gt; Blue</code>) to the product title in the shopping cart and order details.
                        </p>
                        <p class="text-[11px] text-indigo-600 dark:text-indigo-400 font-medium mt-1">
                            ℹ️ Note: If SKU, Part No, and Variant(s) options are turned on, the format will be: <code class="px-1.5 py-0.5 bg-indigo-50 dark:bg-slate-700 rounded font-semibold text-indigo-700 dark:text-indigo-300 font-mono text-xs">Name (SKU) (Part No) (Variant(s))</code>
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="cart_show_variant_name" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Abandoned Cart 24-Hour Reminder Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Enable 24-Hour Abandoned Cart Reminder Emails</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            Automatically sends the 1st abandoned cart email notification to customers 24 hours after their cart is abandoned without checkout.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="enable_abandoned_cart_reminder_1" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Abandoned Cart 7-Day Reminder Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Enable 7-Day Abandoned Cart Reminder Emails</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            Automatically sends the 2nd abandoned cart email notification to customers 1 week (7 days) after their cart is abandoned.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="enable_abandoned_cart_reminder_2" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Retail Registration Confirmation Email Toggle --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Send Retail Registration Confirmation Email</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, automatically sends the active <strong>Customer Registration (Retail)</strong> template from <a href="{{ route('admin.email-templates.index') }}" wire:navigate class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold">Email Templates</a> whenever a new retail customer registers an account. Wholesale confirmation emails can be sent manually from the customer's profile/edit page when assigning the Wholesale role.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="send_retail_registration_email" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- ─── Account Dashboard ─────────────────────────────────── --}}
                {{-- Disable Downloads Tab --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Disable Downloads Tab on Account Dashboard</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, the Downloads tab will be hidden from the user account dashboard. Use this for installs that do not sell digital / downloadable products.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="disable_account_downloads_tab" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Disable Support Tickets Tab --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Disable Support Tickets Tab on Account Dashboard</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, the Support Tickets tab and the "New Ticket" quick-action button will be hidden from the user account dashboard. Use this for installs that do not use the support ticket system.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="disable_account_tickets_tab" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Hide Company Name at Checkout --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Hide Company Name Field at Checkout</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, the optional Company Name input will not be displayed on the checkout form. The field will simply be left blank on new orders.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="checkout_hide_company_field" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Show Subtotal Row --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Show Subtotal Row at Checkout &amp; Confirmation</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, the Subtotal row is displayed in checkout summary, checkout review, order confirmation, and order/reminder emails. Disable to hide the subtotal line entirely.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="checkout_show_subtotal" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Show Shipping Row --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Show Shipping Row at Checkout &amp; Confirmation</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, the Shipping fee row is displayed in checkout summary, checkout review, order confirmation, and order/reminder emails. Disable to hide the shipping line.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="checkout_show_shipping" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Show Sales Tax / VAT Row --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Show Sales Tax / VAT Row at Checkout &amp; Confirmation</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, the Sales Tax / VAT row is displayed in checkout summary, checkout review, order confirmation, and order/reminder emails. Disable to hide the tax line.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="checkout_show_tax" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Disable Guest Checkout (Require Account Password) --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Disable Guest Checkout (Force Account Creation)</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, guest checkout without an account password is removed. All unauthenticated customers must provide and confirm a password (minimum 8 characters) to create an account when placing an order.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="disable_guest_checkout" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Coupon / Discount Code Entry Location --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Coupon / Discount Code Entry Location</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            Select which page(s) display the discount/coupon code entry form. You can display it on the initial checkout page, the order review/billing page, both pages, or disable it.
                        </p>
                    </div>
                    <div class="shrink-0 w-full sm:w-64">
                        <select wire:model="coupon_entry_position" class="w-full text-xs font-medium bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl px-3 py-2 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-500">
                            <option value="checkout">Checkout Page Only</option>
                            <option value="billing">Billing / Review Page Only</option>
                            <option value="both">Both Pages (Checkout &amp; Billing)</option>
                            <option value="none">Disabled (No Entry Form)</option>
                        </select>
                    </div>
                </div>

                {{-- ─── Two-Factor Authentication (2FA) & Security ─────────── --}}
                {{-- Enable 2FA at Checkout --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Enable 2FA Email Verification at Checkout</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, non-social customers must verify a 6-digit numeric code sent to their email before completing their purchase. Returning customers who placed an order within the last 30 days are automatically exempt.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="enable_checkout_2fa" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Enable 2FA on Login --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Enable 2FA Email Verification on Login</label>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 max-w-xl">
                            When enabled, non-social users (including administrators) returning to log in after 30+ days of inactivity must verify a 6-digit numeric code sent to their email to access their account or admin portal.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-4">
                        <input type="checkbox" wire:model="enable_login_2fa" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-slate-600 peer-checked:bg-indigo-600"></div>
                    </label>
                </div>

                {{-- Shop Header Custom HTML (TinyMCE) --}}
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Shop Header Custom HTML Content</label>
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    @click.stop="showWidgetLibrary = !showWidgetLibrary; showPluginsPanel = false; showShortcodeGenerator = false; showLinkGenerator = false"
                                    class="px-2.5 py-1 text-xs font-bold rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 transition border border-indigo-200/60 flex items-center gap-1 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                <span>Widgets</span>
                            </button>
                            <button type="button"
                                    @click.stop="showPluginsPanel = !showPluginsPanel; showWidgetLibrary = false; showShortcodeGenerator = false; showLinkGenerator = false"
                                    class="px-2.5 py-1 text-xs font-bold rounded-lg bg-violet-50 dark:bg-violet-950/60 text-violet-600 dark:text-violet-400 hover:bg-violet-100 transition border border-violet-200/60 flex items-center gap-1 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                <span>Plugins</span>
                            </button>
                            <button type="button"
                                    @click.stop="showShortcodeGenerator = !showShortcodeGenerator; showWidgetLibrary = false; showPluginsPanel = false; showLinkGenerator = false"
                                    class="px-2.5 py-1 text-xs font-bold rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-100 transition border border-emerald-200/60 flex items-center gap-1 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                                <span>Shortcodes</span>
                            </button>
                            <button type="button"
                                    @click.stop="showLinkGenerator = !showLinkGenerator; showWidgetLibrary = false; showPluginsPanel = false; showShortcodeGenerator = false"
                                    class="px-2.5 py-1 text-xs font-bold rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 hover:bg-amber-100 transition border border-amber-200/60 flex items-center gap-1 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                <span>Links</span>
                            </button>
                        </div>
                    </div>
                    <div wire:ignore x-data="{
                        content: @entangle('shop_header_custom_html'),
                        initEditor() {
                            if (typeof tinymce === 'undefined') return;
                            tinymce.remove('#shop_header_custom_html_editor');
                            tinymce.init({
                                selector: '#shop_header_custom_html_editor',
                                license_key: 'gpl',
                                promotion: false,
                                height: 380,
                                menubar: 'insert format tools table',
                                content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px; padding: 1rem; } .prose, .prose-slate { max-width: none !important; }',
                                content_css: [
                                    'https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css',
                                    '/css/prose.css'
                                ],
                                plugins: 'advlist autolink lists link image charmap preview anchor searchreplace wordcount visualblocks supercode fullscreen insertdatetime media table help emoticons pagebreak directionality',
                                toolbar: [
                                    'supercode fullscreen | undo redo | styles blocks | bold italic underline strikethrough | forecolor backcolor',
                                    'fontfamily fontsize lineheight | alignleft aligncenter alignright alignjustify | outdent indent | removeformat | numlist bullist | pagebreak | charmap emoticons | link image media anchor | ltr rtl | preview'
                                ],
                                toolbar_mode: 'wrap',
                                supercode: { theme: 'monokai', fontSize: 14, autocomplete: true, dark: true },
                                branding: false,
                                contextmenu: 'link image imagetools',
                                style_formats: [
                                    { title: 'Callout (Yellow/Warning)', block: 'div', classes: 'p-4 bg-amber-50 dark:bg-amber-950/20 border-l-4 border-amber-500 text-amber-900 dark:text-amber-200 rounded-r-lg my-4' },
                                    { title: 'Callout (Blue/Info)', block: 'div', classes: 'p-4 bg-blue-50 dark:bg-blue-950/20 border-l-4 border-blue-500 text-blue-900 dark:text-blue-200 rounded-r-lg my-4' },
                                    { title: 'Callout (Green/Success)', block: 'div', classes: 'p-4 bg-emerald-50 dark:bg-emerald-950/20 border-l-4 border-emerald-500 text-emerald-900 dark:text-emerald-200 rounded-r-lg my-4' },
                                    { title: 'Callout (Red/Danger)', block: 'div', classes: 'p-4 bg-rose-50 dark:bg-rose-950/20 border-l-4 border-rose-500 text-rose-900 dark:text-rose-200 rounded-r-lg my-4' },
                                    { title: 'Feature Card', block: 'div', classes: 'p-6 bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700/50 rounded-2xl shadow-sm my-6' },
                                    { title: 'Premium Button (Primary)', selector: 'a', classes: 'inline-block px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-xl transition-colors no-underline' },
                                    { title: 'Premium Button (Outline)', selector: 'a', classes: 'inline-block px-5 py-2.5 border border-indigo-600 text-indigo-600 hover:bg-indigo-50 font-medium rounded-xl transition-colors no-underline' },
                                    { title: 'Badge Primary', inline: 'span', classes: 'inline-block px-2.5 py-0.5 text-xs font-semibold bg-indigo-100 text-indigo-800 rounded-full' },
                                    { title: 'Badge Success', inline: 'span', classes: 'inline-block px-2.5 py-0.5 text-xs font-semibold bg-emerald-100 text-emerald-800 rounded-full' },
                                    { title: 'Lead Paragraph', block: 'p', classes: 'text-lg text-slate-600 dark:text-slate-400 font-medium leading-relaxed' },
                                    { title: 'Highlight Text', inline: 'span', styles: { color: '#ff0000', textDecoration: 'underline' } }
                                ],
                                extended_valid_elements: '*[class|style|id|name|open],svg[*],path[*],circle[*],rect[*],g[*],line[*],polyline[*],polygon[*],button[*]',
                                convert_urls: false,
                                relative_urls: false,
                                remove_script_host: false,
                                valid_children: '+a[button]',
                                setup: (editor) => {
                                    editor.on('init', () => {
                                        editor.setContent(this.content || '');
                                    });
                                    editor.on('change blur keyup NodeChange SetContent Undo Redo', () => {
                                        this.content = editor.getContent();
                                    });
                                }
                            });
                        }
                    }" x-init="initEditor()">
                        <textarea id="shop_header_custom_html_editor" wire:model="shop_header_custom_html" class="w-full h-64 border rounded-xl p-3"></textarea>
                    </div>
                </div>

            </div>
        </div>

        {{-- Save Button --}}

        <div class="flex items-center justify-end gap-4 pt-2">
            <div wire:loading wire:target="save" class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                </svg>
                Saving…
            </div>
            <button
                type="submit"
                id="save-settings-btn"
                class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-600 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-indigo-100 hover:opacity-90 transition focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:scale-95"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                Save Settings
            </button>
        </div>

    </form>

    {{-- Visperity Bulk "Index All Content" Confirmation Modal --}}
    @if ($showVisperityBulkSyncModal)
        <div class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-xs"
             x-data
             @keydown.escape.window="$wire.closeVisperityBulkSyncModal()">
            <div class="w-full max-w-xl rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden"
                 @click.stop>
                {{-- Header --}}
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center justify-center p-2 rounded-xl bg-indigo-50 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Confirm Visperity Full Content Index</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Choose how to sync all eligible site content to your Visperity AI dataset.</p>
                        </div>
                    </div>
                    <button type="button"
                            wire:click="closeVisperityBulkSyncModal"
                            wire:loading.attr="disabled"
                            wire:target="confirmVisperityBulkSync"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Body --}}
                <div class="px-6 py-5 space-y-5">
                    {{-- Eligible Content Summary --}}
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                            Eligible Content Ready to Sync ({{ $visperityEligibleCounts['total'] ?? 0 }} Total)
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 p-3 text-center">
                                <div class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $visperityEligibleCounts['pages'] ?? 0 }}</div>
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">CMS Pages</div>
                                <div class="text-[10px] font-mono text-indigo-600 dark:text-indigo-400 mt-0.5">Site Page</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 p-3 text-center">
                                <div class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $visperityEligibleCounts['posts'] ?? 0 }}</div>
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">CMS Posts</div>
                                <div class="text-[10px] font-mono text-indigo-600 dark:text-indigo-400 mt-0.5">Site Page</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 p-3 text-center">
                                <div class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $visperityEligibleCounts['products'] ?? 0 }}</div>
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Products</div>
                                <div class="text-[10px] font-mono text-indigo-600 dark:text-indigo-400 mt-0.5">Product</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 p-3 text-center">
                                <div class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $visperityEligibleCounts['brands'] ?? 0 }}</div>
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Brands</div>
                                <div class="text-[10px] font-mono text-indigo-600 dark:text-indigo-400 mt-0.5">Brand</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 p-3 text-center">
                                <div class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $visperityEligibleCounts['categories'] ?? 0 }}</div>
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Categories</div>
                                <div class="text-[10px] font-mono text-indigo-600 dark:text-indigo-400 mt-0.5">Category</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 p-3 text-center">
                                <div class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $visperityEligibleCounts['kb_articles'] ?? 0 }}</div>
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">KB Articles</div>
                                <div class="text-[10px] font-mono text-indigo-600 dark:text-indigo-400 mt-0.5">KB Article</div>
                            </div>
                        </div>
                    </div>

                    {{-- Sync Mode Options --}}
                    <div class="space-y-3">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Indexing Mode
                        </div>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition {{ $visperityBulkSyncMode === 'sync' ? 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/40 dark:border-indigo-500' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900/40 hover:border-slate-300 dark:hover:border-slate-600' }}">
                            <input type="radio"
                                   wire:model.live="visperityBulkSyncMode"
                                   value="sync"
                                   class="mt-1 text-indigo-600 focus:ring-indigo-500 border-slate-300 dark:border-slate-600" />
                            <div class="space-y-0.5">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Fresh Sync (POST New / PATCH Existing)</div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                    Sends <code class="font-mono">POST</code> for items not yet indexed and <code class="font-mono">PATCH</code> for previously synced items. Leaves any other manually added records in your Visperity dataset untouched.
                                </p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition {{ $visperityBulkSyncMode === 'replace' ? 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/40 dark:border-amber-500' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900/40 hover:border-slate-300 dark:hover:border-slate-600' }}">
                            <input type="radio"
                                   wire:model.live="visperityBulkSyncMode"
                                   value="replace"
                                   class="mt-1 text-amber-600 focus:ring-amber-500 border-slate-300 dark:border-slate-600" />
                            <div class="space-y-0.5">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Replace All Existing Content (Wipe &amp; Re-Index via POST)</div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                    Removes all existing records from the connected Visperity dataset first, then performs a fresh <code class="font-mono">POST</code> for every eligible page, post, product, and KB article with default category tags.
                                </p>
                            </div>
                        </label>
                    </div>

                    @if ($visperityBulkSyncMode === 'replace')
                        <div class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-800 px-4 py-3 text-xs text-amber-900 dark:text-amber-200 leading-relaxed">
                            <strong>Warning:</strong> Replacing all content will permanently delete existing records in the connected Visperity dataset (including any manually indexed external URLs or custom edits) before re-indexing the {{ $visperityEligibleCounts['total'] ?? 0 }} eligible item(s) listed above.
                        </div>
                    @else
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 px-4 py-3 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                            Depending on catalog size, indexing all {{ $visperityEligibleCounts['total'] ?? 0 }} eligible item(s) may take a moment while Visperity generates vector embeddings. Please keep this page open until the sync completes.
                        </div>
                    @endif
                </div>

                {{-- Footer --}}
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-700 flex items-center justify-end gap-3">
                    <button type="button"
                            wire:click="closeVisperityBulkSyncModal"
                            wire:loading.attr="disabled"
                            wire:target="confirmVisperityBulkSync"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs font-bold transition cursor-pointer disabled:opacity-50">
                        Cancel
                    </button>

                    <button type="button"
                            wire:click="confirmVisperityBulkSync"
                            wire:loading.attr="disabled"
                            wire:target="confirmVisperityBulkSync"
                            class="inline-flex items-center gap-2 px-5 py-2 rounded-xl text-white text-xs font-bold shadow-sm transition cursor-pointer disabled:opacity-60 {{ $visperityBulkSyncMode === 'replace' ? 'bg-amber-600 hover:bg-amber-700' : 'bg-indigo-600 hover:bg-indigo-700' }}">
                        <svg wire:loading wire:target="confirmVisperityBulkSync" class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="confirmVisperityBulkSync">
                            {{ $visperityBulkSyncMode === 'replace' ? 'Yes, Replace & Index All Content' : 'Confirm & Index All Content' }}
                        </span>
                        <span wire:loading wire:target="confirmVisperityBulkSync">
                            Indexing Content…
                        </span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Slide-Out Drawers for Widgets, Plugins, Shortcodes, Links --}}
    @include('partials.html-widgets-drawer')
    @include('partials.display-plugins-drawer')
    @include('partials.link-generator-drawer')
    @include('partials.shortcodes-generator-drawer')

    <script src="{{ asset('build/node_modules/tinymce/tinymce.min.js') }}"></script>
    <script>
        window.insertHtmlWidget = function(htmlString) {
            let editor = tinymce.activeEditor || tinymce.get('shop_header_custom_html_editor');
            if (editor) {
                editor.undoManager.transact(() => {
                    let body = editor.getBody();
                    let tempDiv = editor.dom.create('div', {}, htmlString);
                    while (tempDiv.firstChild) {
                        body.appendChild(tempDiv.firstChild);
                    }
                    let trailingSpacer = editor.dom.create('p', {}, '<br data-mce-bogus="1">');
                    body.appendChild(trailingSpacer);
                });
                editor.focus();
                editor.selection.select(editor.getBody(), true);
                editor.selection.collapse(false);
                editor.selection.scrollIntoView();
                editor.nodeChanged();
                editor.dispatch('change');
            } else {
                alert('TinyMCE editor is not initialized.');
            }
        };

        window.insertPluginShortcode = function(shortcodeString) {
            let editor = tinymce.activeEditor || tinymce.get('shop_header_custom_html_editor');
            if (editor) {
                editor.undoManager.transact(() => {
                    let body = editor.getBody();
                    let shortcodeParagraph = editor.dom.create('p', {}, shortcodeString);
                    body.appendChild(shortcodeParagraph);
                    let trailingSpacer = editor.dom.create('p', {}, '<br data-mce-bogus="1">');
                    body.appendChild(trailingSpacer);
                });
                editor.focus();
                editor.selection.select(editor.getBody(), true);
                editor.selection.collapse(false);
                editor.selection.scrollIntoView();
                editor.nodeChanged();
                editor.dispatch('change');
            } else {
                alert('TinyMCE editor is not initialized.');
            }
        };
    </script>

</div>

