@php
    $metaTitle = $page?->meta_title ?: ($page?->alternate_page_title ?: $page?->title);
    $metaDescription = $page?->meta_description;
    $frontendDark = \App\Services\ThemePreferenceService::isFrontendDarkMode();

    $alignment = $page?->page_title_alignment ?: 'middle-center';
    $alignMap = [
        'top-left'      => ['text' => 'justify-start items-start text-left', 'horizontal' => 'text-left items-start', 'author_justify' => 'justify-start'],
        'middle-left'   => ['text' => 'justify-center items-start text-left', 'horizontal' => 'text-left items-start', 'author_justify' => 'justify-start'],
        'bottom-left'   => ['text' => 'justify-end items-start text-left', 'horizontal' => 'text-left items-start', 'author_justify' => 'justify-start'],
        'top-center'    => ['text' => 'justify-start items-center text-center', 'horizontal' => 'text-center items-center', 'author_justify' => 'justify-center'],
        'middle-center' => ['text' => 'justify-center items-center text-center', 'horizontal' => 'text-center items-center', 'author_justify' => 'justify-center'],
        'bottom-center' => ['text' => 'justify-end items-center text-center', 'horizontal' => 'text-center items-center', 'author_justify' => 'justify-center'],
        'top-right'     => ['text' => 'justify-start items-end text-right', 'horizontal' => 'text-right items-end', 'author_justify' => 'justify-end'],
        'middle-right'  => ['text' => 'justify-center items-end text-right', 'horizontal' => 'text-right items-end', 'author_justify' => 'justify-end'],
        'bottom-right'  => ['text' => 'justify-end items-end text-right', 'horizontal' => 'text-right items-end', 'author_justify' => 'justify-end'],
    ];
    $classes = $alignMap[$alignment] ?? $alignMap['middle-center'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth {{ $frontendDark ? 'dark' : '' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#f8fafc">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Instant client-side theme gating to prevent FOUC / theme flash --}}
        <script>(function(){var m=document.cookie.match(/(?:^|;\s*)(?:frontend_theme|theme_mode|sspro_store_theme|theme)=([^;]+)/),c=m?decodeURIComponent(m[1]):null,l=null;try{l=localStorage.getItem('frontend_theme')||localStorage.getItem('theme_mode')}catch(e){}var t=l||c,d=t?(t==='dark'):{{ $frontendDark ? 'true' : 'false' }};d?document.documentElement.classList.add('dark'):document.documentElement.classList.remove('dark')})();</script>
        <title>{{ $metaTitle }}</title>
        @if($metaDescription)
            <meta name="description" content="{{ $metaDescription }}">
        @endif

        @if($page && $page->custom_css)
            @if(str_contains($page->custom_css, '<style') || str_contains($page->custom_css, '<link'))
                {!! \App\Services\CssMinifierService::minify($page->custom_css) !!}
            @else
                <style>
                    {!! \App\Services\CssMinifierService::minify($page->custom_css) !!}
                </style>
            @endif
        @endif

        @if($page && $page->page_title_css)
            <style>
                {!! \App\Services\CssMinifierService::minify($page->page_title_css) !!}
            </style>
        @endif

        <!-- Google Fonts (DB-driven) -->
        <x-site-google-fonts-loader />

        <!-- Google Analytics (DB-driven) -->
        <x-site-google-analytics-loader />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
         @php
            $fileIconPack = App\Models\CmsSetting::get('file_icon_pack', 'vivid');
            $fileIconCssMap = [
                'vivid'   => 'https://cdn.jsdelivr.net/npm/file-icon-vectors@1.0.0/dist/file-icon-vivid.min.css',
                'classic' => 'https://cdn.jsdelivr.net/npm/file-icon-vectors@1.0.0/dist/file-icon-classic.min.css',
                'square'  => 'https://cdn.jsdelivr.net/npm/file-icon-vectors@1.0.0/dist/file-icon-square-o.min.css',
            ];
        @endphp
        {{-- file-icon-vectors: active pack driven by CMS setting --}}
        <link rel="stylesheet" href="{{ $fileIconCssMap[$fileIconPack] ?? $fileIconCssMap['vivid'] }}">
        {{-- Swiper 11 Bundle (Global Slider Engine for Display Plugins) --}}
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
        <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
        {{-- flag-icons: CSS-based flag rendering for language switcher --}}
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flag-icons@7.2.3/css/flag-icons.min.css">
        {{-- AOS (Animate On Scroll) 2.3.4 --}}
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css">
        @stack('styles')
        @livewireStyles
        <x-site-theme-styles />
        <x-header-footer-styles />
        <link rel="stylesheet" href="{{ asset('css/prose.css') }}">
    </head>
    @php
        $cmsPageVidUrl    = $page?->resolveBackgroundVideoUrl();
        $cmsPageBgImgUrl  = $page?->backgroundImageUrl();
        $cmsPageHdrImgUrl = $page?->headerImageUrl();
        $globalBgVidUrl   = \App\Models\CmsSetting::resolvePageBgVideoUrl();
        $globalBgMode     = \App\Models\CmsSetting::get('page_bg_mode', 'default');
        $overlayColor     = \App\Models\CmsSetting::get('page_bg_overlay_color', '#000000');
        $overlayOpacity   = \App\Models\CmsSetting::get('page_bg_overlay_opacity', '0');

        $activeVidUrl = $cmsPageVidUrl ?: ($globalBgMode === 'video' ? $globalBgVidUrl : null);
        $activeMode   = $activeVidUrl ? 'video' : ($cmsPageBgImgUrl ? 'image' : $globalBgMode);
    @endphp
    <body class="antialiased font-sans {{ $activeMode === 'default' ? 'bg-slate-50 dark:bg-slate-900' : 'bg-transparent' }} text-slate-800 dark:text-slate-100 selection:bg-indigo-500 selection:text-white p-0 m-0 overflow-x-clip max-w-full">
        <!-- Background Video / Background Glows / Background Image support -->
        @if($activeVidUrl)
            <div class="fixed inset-0 overflow-hidden -z-20 pointer-events-none">
                <video src="{{ $activeVidUrl }}" autoplay loop muted playsinline class="w-full h-full object-cover">
                    <source src="{{ $activeVidUrl }}" type="video/mp4">
                    <source src="{{ $activeVidUrl }}" type="video/webm">
                </video>
            </div>
            @if(floatval($overlayOpacity) > 0)
                <div class="fixed inset-0 -z-10 pointer-events-none" style="background-color: {{ $overlayColor }}; opacity: {{ $overlayOpacity }};"></div>
            @endif
        @elseif($cmsPageBgImgUrl)
            <div class="fixed inset-0 overflow-hidden pointer-events-none bg-fixed bg-cover bg-center"
                 style="background-image: url('{{ $cmsPageBgImgUrl }}');"></div>
            @if(floatval($overlayOpacity) > 0)
                <div class="fixed inset-0 -z-10 pointer-events-none" style="background-color: {{ $overlayColor }}; opacity: {{ $overlayOpacity }};"></div>
            @endif
        @else
            <div class="fixed inset-0 overflow-hidden pointer-events-none dark:hidden">
                <div class="absolute top-[-20%] left-[-10%] w-[60vw] h-[60vw] rounded-full bg-gradient-to-tr from-indigo-200/30 to-violet-200/20 blur-3xl opacity-60"></div>
                <div class="absolute top-[40%] right-[-15%] w-[50vw] h-[50vw] rounded-full bg-gradient-to-br from-indigo-100/30 to-purple-100/20 blur-3xl opacity-50"></div>
            </div>
        @endif

        @php
            $stickySetting    = \App\Models\CmsSetting::get('css_var_top_nav_sticky') ?? \App\Models\CmsSetting::get('top_nav_sticky', '1');
            $isStickyNav      = in_array($stickySetting, ['1', 1, true, 'true'], true);
            $stickyBodyOffset = \App\Models\CmsSetting::get('css_var_sticky_body_offset') ?? \App\Models\CmsSetting::get('sticky_body_offset', '0px');
            $stickyStyle      = ($isStickyNav && !empty($stickyBodyOffset) && $stickyBodyOffset !== '0px') ? 'padding-top: ' . $stickyBodyOffset . ';' : '';
        @endphp
        <div class="min-h-screen flex flex-col p-0 m-0 w-full relative">
            @if(auth()->check() && auth()->user()->isAdmin() && \App\Models\CmsSetting::isEnabled('store_maintenance_mode', false))
                <div x-data="{ open: true }" x-show="open"
                     class="w-full bg-amber-500 text-slate-950 text-xs font-semibold px-4 py-2 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 relative z-[9999] shadow-sm">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-slate-950 animate-pulse" aria-hidden="true"></span>
                        <span><strong>Maintenance Mode is active</strong> &mdash; storefront content is currently hidden from non-admin visitors.</span>
                    </span>
                    <a href="{{ route('admin.settings') }}#store-maintenance-mode"
                       class="underline font-extrabold text-slate-950 hover:text-slate-800 whitespace-nowrap">
                        Manage Settings &rarr;
                    </a>
                    <button type="button" @click="open = false"
                            class="ml-1 px-1.5 py-0.5 rounded hover:bg-amber-600/30 text-slate-950 font-bold leading-none cursor-pointer"
                            title="Dismiss for this page view" aria-label="Dismiss maintenance reminder">
                        &times;
                    </button>
                </div>
            @endif
            <livewire:public-header />

            <div class="flex-1 flex flex-col p-0 m-0 w-full main-sticky-offset site-main-content" style="{{ $stickyStyle }}">

            <!-- Slideshow Plugin full width block -->
            @if($page && !empty($page->include_slideshow))
                <div class="w-full p-0 m-0 leading-none">
                    {!! \App\Services\ContentParserService::parse($page->include_slideshow) !!}
                </div>
            @endif

            <!-- Header Image / Clean Title section -->
            @if($cmsPageHdrImgUrl)
                <div class="w-full relative flex bg-cover bg-center text-white mb-12 shadow-inner" 
                     style="min-height: {{ $page->min_header_height ?: '320px' }}; background-image: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.5)), url('{{ $cmsPageHdrImgUrl }}');">
                    <div class="max-w-5xl w-full mx-auto px-6 relative z-10 flex flex-col flex-1 py-12 {{ $classes['text'] }}">
                        @if($page->show_title)
                            <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight mb-4 drop-shadow-md">
                                {{ $page->alternate_page_title ?: $page->title }}
                            </h1>
                        @endif
                        @if($page->show_author || $page->show_date)
                            <div class="flex items-center gap-3 text-sm text-slate-300 font-medium {{ $classes['author_justify'] }}">
                                @if($page->show_author)
                                    <span class="bg-indigo-600/80 px-2.5 py-1 rounded-full text-xs text-white uppercase tracking-wider">@label('cms.author', 'Author')</span>
                                    <span>{{ $page->custom_author ?: ($page->author ? $page->author->name : 'System') }}</span>
                                @endif
                                @if($page->show_author && $page->show_date)
                                    <span>•</span>
                                @endif
                                @if($page->show_date)
                                    <span>{{ $page->created_at->format('M d, Y') }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @else
                @if($page && ($page->show_title || $page->show_author || $page->show_date))
                    <div class="max-w-5xl mx-auto px-6 pt-8 pb-0 w-full flex flex-col {{ $classes['horizontal'] }}">
                        <div class="border-b border-slate-200/80 pb-0 mb-6 w-full flex flex-col {{ $classes['horizontal'] }} {{ $classes['text'] }}">
                            @if($page->show_title)
                                <style>html.dark .cms-page-title{background:none!important;-webkit-background-clip:unset!important;background-clip:unset!important;color:rgb(241 245 249)!important}</style>
                                <h1 class="cms-page-title text-4xl font-extrabold tracking-tight text-slate-900 leading-snug pb-2 bg-gradient-to-r from-slate-900 to-indigo-950 bg-clip-text text-transparent mb-4">
                                    {{ $page->alternate_page_title ?: $page->title }}
                                </h1>
                            @endif
                            @if($page->show_author || $page->show_date)
                                <div class="flex items-center justify-center md:justify-start gap-3 text-sm text-slate-500">
                                    @if($page->show_author)
                                        <span class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded text-xs font-semibold uppercase tracking-wider">@label('cms.published_by', 'Published By')</span>
                                        <span class="font-semibold text-slate-700">{{ $page->custom_author ?: ($page->author ? $page->author->name : 'System') }}</span>
                                    @endif
                                    @if($page->show_author && $page->show_date)
                                        <span>•</span>
                                    @endif
                                    @if($page->show_date)
                                        <span>{{ $page->created_at->format('M d, Y') }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            @endif

            <!-- Main Layout -->
            <main class="flex-1 p-0 m-0 w-full">
                @php
                    $hasSidebars = $page && (
                        (in_array($page->layout_type, [2, 4]) && !empty($page->left_col)) ||
                        (in_array($page->layout_type, [3, 4]) && !empty($page->right_col))
                    );
                @endphp

                @if($hasSidebars)
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 w-full">
                        <div class="flex flex-col lg:flex-row gap-8 items-start">
                            @if($page && in_array($page->layout_type, [2, 4]) && !empty($page->left_col))
                                <!-- Left Sidebar -->
                                <div class="w-full lg:w-1/4 space-y-6">
                                    <div class="bg-white/95 backdrop-blur-md border border-slate-100 rounded-3xl p-6 shadow-xl shadow-slate-100/40">
                                        {!! $page->parsed_left_col !!}
                                    </div>
                                </div>
                            @endif

                            <!-- Main Column -->
                            <div class="w-full lg:flex-1 space-y-6">
                                <div class="cms-card-wrapper card bg-white/95 dark:bg-slate-800/95 backdrop-blur-md border border-slate-150 dark:border-slate-700/60 rounded-3xl p-6 sm:p-8 md:p-10 shadow-xl shadow-slate-100/40 dark:shadow-none">
                                    @if($page)
                                        {!! $page->parsed_content !!}

                                        @if($page->tags->count() > 0)
                                            <div class="mt-8 pt-6 border-t border-slate-100/60 flex flex-wrap gap-2 items-center">
                                                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider mr-2">@label('cms.tags', 'Tags:')</span>
                                                @foreach($page->tags as $tag)
                                                    <a href="{{ route('cms.tag', $tag->slug) }}" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition-all cursor-pointer">
                                                        #{{ $tag->name }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif

                                        @if(!$page->hide_page_ranking)
                                            <div class="mt-6">
                                                <livewire:cms-page-rating :pageId="$page->id" />
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            @if($page && in_array($page->layout_type, [3, 4]) && !empty($page->right_col))
                                <!-- Right Sidebar -->
                                <div class="w-full lg:w-1/4 space-y-6">
                                    <div class="bg-white/95 dark:bg-slate-800/95 backdrop-blur-md border border-slate-100 rounded-3xl p-6 shadow-xl shadow-slate-100/40">
                                        {!! $page->parsed_right_col !!}
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @else
                    {{-- Standard full-width page without sidebars --}}
                    @if($page)
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 w-full">
                            <div class="cms-card-wrapper card bg-white/95 dark:bg-slate-800/95 backdrop-blur-md border border-slate-150 dark:border-slate-700/60 rounded-3xl p-6 sm:p-8 md:p-10 shadow-xl shadow-slate-100/40 dark:shadow-none">
                                {!! $page->parsed_content !!}

                                @if($page->tags->count() > 0)
                                    <div class="mt-8 pt-6 border-t border-slate-100/60 flex flex-wrap gap-2 items-center">
                                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider mr-2">@label('cms.tags', 'Tags:')</span>
                                        @foreach($page->tags as $tag)
                                            <a href="{{ route('cms.tag', $tag->slug) }}" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition-all cursor-pointer">
                                                #{{ $tag->name }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif

                                @if(!$page->hide_page_ranking)
                                    <div class="mt-6">
                                        <livewire:cms-page-rating :pageId="$page->id" />
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                @endif
            </main>

            </div>{{-- end flex-1 content --}}

            <!-- Footer -->
            <livewire:public-footer />
        </div>{{-- end min-h-screen outer wrapper --}}

        @if(auth()->check() && auth()->user()->isAdmin())
            <!-- Floating Admin Edit Button -->
            <div class="fixed bottom-6 right-6 z-50">
                <a href="{{ route('admin.cms-pages.edit', $page->id) }}" 
                   target="cms_edit_{{ $page->id }}"
                   onclick="let w = window.open('', this.target); if(w) { try { if(w.location.href === 'about:blank' || w.location.href === '') { w.location.href = this.href; } } catch(e) { w.location.href = this.href; } w.focus(); } return false;"
                   class="inline-flex items-center gap-2 px-5 py-3 bg-slate-900 hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-700 text-white font-extrabold rounded-full shadow-2xl hover:shadow-indigo-500/20 hover:scale-105 transition-all group duration-200 border border-slate-800 dark:border-indigo-500">
                    <svg class="w-4 h-4 text-indigo-400 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>@label('cms.edit_page', 'Edit Page')</span>
                </a>
            </div>
        @endif

        <livewire:slide-cart />

        <livewire:quick-shop-modal />

        <x-cart-confirmation-modal />

        <x-toast-alert />

        <!-- Custom JS / Third-party scripts (DB-driven) -->
        <x-site-custom-js-loader />
        <!-- Site-Wide Plugin Shortcode (DB-driven) -->
        <x-sitewide-plugin-shortcode />

        @if($page && $page->custom_js)
            @if(str_contains(strtolower($page->custom_js), '<script'))
                {!! $page->custom_js !!}
            @else
                <script>
                    {!! $page->custom_js !!}
                </script>
            @endif
        @endif

        {{-- AOS: Animate On Scroll — mobile-aware init --}}
        <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
        <script>
            if (window.innerWidth < 768) {
                document.querySelectorAll('[data-aos]').forEach(function(el) {
                    if (el.getAttribute('data-aos-mobile') !== 'true') {
                        el.removeAttribute('data-aos');
                    }
                });
            }
            AOS.init({
                once:     true,
                offset:   80,
                duration: 600,
                easing:   'ease-out-cubic'
            });
        </script>
        @livewireScripts
    </body>
</html>
