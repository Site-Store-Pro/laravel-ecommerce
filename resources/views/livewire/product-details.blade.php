<div x-data="{}" 
     x-init="@if(!empty($gaEcommerceData)) if(typeof window.trackGaEvent === 'function') { window.trackGaEvent('view_item', {{ json_encode($gaEcommerceData) }}); } @endif" 
     class="pt-4 pb-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(\App\Models\CmsSetting::isEnabled('show_return_to_search_results', true) && !empty($returnToSearchResultsUrl))
            <div class="mb-4">
                <a href="{{ $returnToSearchResultsUrl }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-800 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    @label('catalog.return_to_search_results', 'Return to search results')
                </a>
            </div>
        @endif

        <!-- Breadcrumbs -->
        @if(\App\Models\CmsSetting::isEnabled('show_product_details_breadcrumbs', true))
            <div class="product-breadcrumbs-bar mb-8 flex flex-wrap items-center justify-between gap-4 bg-white dark:bg-slate-800 border border-slate-200/90 dark:border-slate-700/80 px-4 py-2.5 rounded-2xl shadow-sm hover:shadow transition-shadow">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-400">
                    <a href="{{ route('shop.index') }}" wire:navigate class="text-slate-500 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400 transition-colors flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        @label('product.breadcrumb_shop', 'Shop')
                    </a>
                    @foreach($breadcrumbs as $bc)
                        <svg class="w-3 h-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                        </svg>
                        <a href="{{ route('shop.category', ['category_slug' => $bc->slug]) }}" wire:navigate class="text-slate-500 hover:text-indigo-600 transition-colors">
                            {{ $bc->name }}
                        </a>
                    @endforeach
                    @if($activeBrand)
                        <svg class="w-3 h-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                        </svg>
                        <a href="{{ route('shop.brand', ['brand_slug' => $activeBrand->slug]) }}" wire:navigate class="text-slate-500 hover:text-indigo-600 transition-colors">
                            {{ $activeBrand->name }}
                        </a>
                    @endif
                    <svg class="w-3 h-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                    </svg>
                    <span class="text-slate-800 font-bold truncate max-w-[200px] sm:max-w-xs">
                        {{ $product->title }}
                    </span>
                </div>
                @if(auth()->check() && auth()->user()->isAdmin())
                    <a href="{{ route('admin.ecommerce.product-edit', ['id' => $product->id]) }}" target="admin_product_edit"
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm hover:shadow-md transition duration-150">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        @label('product.admin_edit_button', 'Edit Product (Admin)')
                    </a>
                @endif
            </div>
        @endif

        <!-- Alerts -->
        @if(session()->has('status'))
            <div class="mb-8 p-4 bg-emerald-50 rounded-2xl border border-emerald-100 flex items-center gap-3 text-emerald-800 text-sm font-semibold">
                <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('status') }}
            </div>
        @endif

        @if(session()->has('error'))
            <div class="mb-8 p-4 bg-red-50 rounded-2xl border border-red-100 flex items-center gap-3 text-red-800 text-sm font-semibold">
                <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('error') }}
            </div>
        @endif

        @if(!empty($product->lock_mobile_gallery))
        <style>
            @media (max-width: 550px) {
                .mobile-locked-gallery-container {
                    position: -webkit-sticky !important;
                    position: sticky !important;
                    top: var(--mobile-gallery-sticky-top, 0px) !important;
                    z-index: 35 !important;
                    background-color: #ffffff !important;
                    padding-top: 0.5rem !important;
                    padding-bottom: 0.5rem !important;
                    border-radius: 1.25rem !important;
                    box-shadow: 0 4px 14px -2px rgba(0, 0, 0, 0.08) !important;
                }
                .dark .mobile-locked-gallery-container {
                    background-color: #0f172a !important;
                    box-shadow: 0 4px 14px -2px rgba(0, 0, 0, 0.4) !important;
                }
            }
        </style>
        <script>
            (function() {
                function updateMobileGalleryOffset() {
                    if (window.innerWidth <= 550) {
                        var headerOffset = 0;
                        var stickyElements = document.querySelectorAll('.public-header, header.sticky, div.sticky.top-0, nav.sticky, .header_container, [class*="sticky top-0"]');
                        for (var i = 0; i < stickyElements.length; i++) {
                            var el = stickyElements[i];
                            var style = window.getComputedStyle(el);
                            if (style.position === 'sticky' || style.position === 'fixed') {
                                var rect = el.getBoundingClientRect();
                                if (rect.top <= 5 && rect.bottom > 0) {
                                    headerOffset = Math.max(headerOffset, Math.round(rect.bottom));
                                }
                            }
                        }
                        document.documentElement.style.setProperty('--mobile-gallery-sticky-top', headerOffset + 'px');
                    } else {
                        document.documentElement.style.removeProperty('--mobile-gallery-sticky-top');
                    }
                }
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', updateMobileGalleryOffset);
                } else {
                    updateMobileGalleryOffset();
                }
                window.addEventListener('resize', updateMobileGalleryOffset, { passive: true });
                window.addEventListener('scroll', updateMobileGalleryOffset, { passive: true });
                setTimeout(updateMobileGalleryOffset, 150);
                setTimeout(updateMobileGalleryOffset, 600);
            })();
        </script>
        @endif

        <!-- Main Product Section -->
        @switch($product->layout_type)
            @case(2)
                {{-- Left Side Images, description full-width below --}}
                <div class="space-y-8">
                    <div class="flex flex-col lg:grid lg:grid-cols-12 gap-12 bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm items-start">
                        <!-- Left Side: Visual / Gallery -->
                        <div class="lg:col-span-7 flex flex-col lg:sticky lg:top-24 {{ $product->lock_mobile_gallery ? 'mobile-locked-gallery-container' : '' }}">
                            @include('livewire.partials.product-gallery')
                            @include('livewire.partials.product-video-player')
                        </div>
                        <!-- Right Side: Configuration & Buy -->
                        <div class="lg:col-span-5 flex flex-col justify-start">
                            @include('livewire.partials.product-buy-box')
                        </div>
                    </div>
                    {{-- Full-width description below --}}
                    <div class="bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm">
                        @include('livewire.partials.product-description')
                    </div>
                </div>
                @break

            @case(3)
                {{-- Right Side Images With Large Video Player Space Below, description full-width below --}}
                <div class="space-y-8">
                    <div class="flex flex-col lg:grid lg:grid-cols-12 gap-12 bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm items-start">
                        <!-- Left Side: Configuration & Buy -->
                        <div class="lg:col-span-5 flex flex-col justify-start order-2 lg:order-1">
                            @include('livewire.partials.product-buy-box')
                        </div>
                        <!-- Right Side: Visual / Info -->
                        <div class="lg:col-span-7 flex flex-col order-1 lg:order-2 lg:sticky lg:top-24 {{ $product->lock_mobile_gallery ? 'mobile-locked-gallery-container' : '' }}">
                            @include('livewire.partials.product-gallery')
                        </div>
                    </div>
                    @if($product->product_video_embed || ($selectedVariant && $selectedVariant->video_preview))
                        <div class="bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm space-y-8">
                            @if($product->product_video_embed)
                                <div class="w-full">
                                    {!! $product->parsed_video_embed !!}
                                </div>
                            @endif
                            @if($selectedVariant && $selectedVariant->video_preview)
                                @include('livewire.partials.product-video-player')
                            @endif
                        </div>
                    @endif
                    {{-- Full-width description below --}}
                    <div class="bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm">
                        @include('livewire.partials.product-description')
                    </div>
                </div>
                @break

            @case(4)
                {{-- Centered Layout With Images On Top, description full-width below --}}
                <div class="space-y-8">
                    <div class="bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm space-y-12">
                        <div class="max-w-3xl mx-auto flex flex-col items-stretch {{ $product->lock_mobile_gallery ? 'mobile-locked-gallery-container' : '' }}">
                            @include('livewire.partials.product-gallery')
                        </div>
                        <div class="max-w-2xl mx-auto flex flex-col items-stretch">
                            @include('livewire.partials.product-buy-box')
                            @include('livewire.partials.product-video-player')
                        </div>
                    </div>
                    {{-- Full-width description below --}}
                    <div class="bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm">
                        @include('livewire.partials.product-description')
                    </div>
                </div>
                @break

            @case(5)
                {{-- Centered Layout With Large Video Player On Top, description full-width below --}}
                <div class="space-y-8">
                    <div class="bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm space-y-12">
                        @if($product->product_video_embed || ($selectedVariant && $selectedVariant->video_preview))
                            <div class="max-w-4xl mx-auto space-y-6">
                                @if($product->product_video_embed)
                                    <div class="w-full">
                                        {!! $product->parsed_video_embed !!}
                                    </div>
                                @endif
                                @if($selectedVariant && $selectedVariant->video_preview)
                                    @include('livewire.partials.product-video-player')
                                @endif
                            </div>
                        @endif
                        <div class="max-w-3xl mx-auto flex flex-col items-stretch {{ $product->lock_mobile_gallery ? 'mobile-locked-gallery-container' : '' }}">
                            @include('livewire.partials.product-gallery')
                        </div>
                        <div class="max-w-2xl mx-auto flex flex-col items-stretch">
                            @include('livewire.partials.product-buy-box')
                        </div>
                    </div>
                    {{-- Full-width description below --}}
                    <div class="bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm">
                        @include('livewire.partials.product-description')
                    </div>
                </div>
                @break

            @case(6)
                {{-- Layout 6: No Images | Video On Page — Centered layout without top gallery --}}
                <div class="space-y-8">
                    <div class="bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm space-y-8">
                        @if($product->product_video_embed)
                            <div class="max-w-4xl mx-auto w-full">
                                {!! $product->parsed_video_embed !!}
                            </div>
                        @endif
                        <div class="max-w-2xl mx-auto flex flex-col items-stretch">
                            @include('livewire.partials.product-buy-box')
                            @include('livewire.partials.product-video-player')
                        </div>
                    </div>
                    {{-- Full-width description below --}}
                    <div class="bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm">
                        @include('livewire.partials.product-description')
                    </div>
                </div>
                @break

            @default
                {{-- Right Side Images (Default) — description full-width below --}}
                <div class="space-y-8">
                    <div class="flex flex-col lg:grid lg:grid-cols-12 gap-12 bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm items-start">
                        <!-- Left Side: Configuration & Buy -->
                        <div class="lg:col-span-5 flex flex-col justify-start order-2 lg:order-1">
                            @include('livewire.partials.product-buy-box')
                        </div>
                        <!-- Right Side: Visual / Info -->
                        <div class="lg:col-span-7 flex flex-col order-1 lg:order-2 lg:sticky lg:top-24 {{ $product->lock_mobile_gallery ? 'mobile-locked-gallery-container' : '' }}">
                            @include('livewire.partials.product-gallery')
                            @include('livewire.partials.product-video-player')
                        </div>
                    </div>
                    {{-- Full-width description below --}}
                    <div class="bg-white border border-slate-100 rounded-3xl p-8 lg:p-12 shadow-sm">
                        @include('livewire.partials.product-description')
                    </div>
                </div>
        @endswitch

    {{-- ══════════════════════════════════════════════════════════════════
         YOU MAY ALSO LIKE — Alpine.js scrollable carousel
         ══════════════════════════════════════════════════════════════════ --}}
    @if($relatedProducts->isNotEmpty())
        @php
            $recCards = $relatedProducts->map(function ($rp) use ($userType) {
                $rv       = $rp->variants->first();
                $img      = $rv ? $rv->images->first() : null;
                $thumbUrl = ($img ? $img->thumbnailUrl() : null)
                    ?: (\App\Models\CmsSetting::hasCustomProductPlaceholder() ? \App\Models\CmsSetting::productPlaceholderSrc() : null);
                $priceRange = $rp->getFormattedPriceRange($userType);
                $price = $priceRange['display'];
                return [
                    'brand_name'  => ($rp->brand && !\App\Models\CmsSetting::isEnabled('hide_catalog_brand_name')) ? $rp->brand->name : null,
                    'brand_url'   => ($rp->brand && !\App\Models\CmsSetting::isEnabled('hide_catalog_brand_name')) ? route('shop.brand', $rp->brand->slug) : null,
                    'title'       => $rp->title,
                    'desc'        => $rp->parsed_short_description,
                    'thumb'       => $thumbUrl,
                    'price'       => $price,
                    'url'         => route('shop.product', $rp->seo_slug),
                    'digital'     => $rv ? (bool) $rv->download_item : false,
                    'is_donation' => (bool) $rp->is_donation_or_bill_pay,
                ];
            })->values()->toJson(JSON_HEX_APOS | JSON_HEX_QUOT);

            // Image orientation
            $imgOrientation  = \App\Models\CmsSetting::get('product_image_orientation', '16:9');
            $carouselAspect  = $imgOrientation === '1:1' ? 'aspect-square' : 'aspect-video';
            $carouselObject  = $imgOrientation === '1:1' ? 'object-contain' : 'object-cover';
        @endphp

        <div class="mt-16"
             x-data="{
                 cards: {{ $recCards }},
                 track: null,
                 canPrev: false,
                 canNext: true,
                 init() {
                     this.track = this.$refs.track;
                     this.track.addEventListener('scroll', () => this.updateNav(), { passive: true });
                     this.$nextTick(() => this.updateNav());
                 },
                 updateNav() {
                     this.canPrev = this.track.scrollLeft > 8;
                     this.canNext = this.track.scrollLeft + this.track.clientWidth < this.track.scrollWidth - 8;
                 },
                 scroll(dir) {
                     const step = this.track.clientWidth * 0.75;
                     this.track.scrollBy({ left: dir * step, behavior: 'smooth' });
                 },
             }"
        >
            {{-- Section header --}}
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">@label('product.recommendations', 'Product recommendations for you')</h2>
                    
                </div>
                {{-- Prev / Next arrows --}}
                <div class="flex items-center gap-2">
                    <button
                        @click="scroll(-1)"
                        :disabled="!canPrev"
                        :class="canPrev ? 'bg-white border-slate-200 text-slate-700 hover:border-indigo-300 hover:text-indigo-600 shadow-sm' : 'bg-slate-50 border-slate-100 text-slate-300 cursor-not-allowed'"
                        class="p-2.5 rounded-xl border transition duration-150 focus:outline-none"
                        aria-label="Scroll left"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>
                    <button
                        @click="scroll(1)"
                        :disabled="!canNext"
                        :class="canNext ? 'bg-white border-slate-200 text-slate-700 hover:border-indigo-300 hover:text-indigo-600 shadow-sm' : 'bg-slate-50 border-slate-100 text-slate-300 cursor-not-allowed'"
                        class="p-2.5 rounded-xl border transition duration-150 focus:outline-none"
                        aria-label="Scroll right"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Scrollable track --}}
            <div
                x-ref="track"
                class="flex gap-5 overflow-x-auto pb-3 scroll-smooth snap-x snap-mandatory"
                style="scrollbar-width: none; -ms-overflow-style: none;"
            >
                <template x-for="(card, i) in cards" :key="i">
                    <a
                        :href="card.url"
                        wire:navigate
                        class="group flex-shrink-0 w-56 snap-start bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md hover:border-indigo-200 transition-all duration-200 flex flex-col"
                    >
                        {{-- Thumbnail --}}
                        <div class="{{ $carouselAspect }} bg-gradient-to-br from-indigo-50/60 to-violet-50/60 flex items-center justify-center overflow-hidden relative">
                            <template x-if="card.thumb">
                                <img :src="card.thumb" :alt="card.title"
                                     class="w-full h-full {{ $carouselObject }} group-hover:scale-105 transition-transform duration-300">
                            </template>
                            <template x-if="!card.thumb">
                                <span class="text-indigo-300">
                                    <template x-if="card.digital">
                                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </template>
                                    <template x-if="!card.digital">
                                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    </template>
                                </span>
                            </template>
                        </div>

                        {{-- Info --}}
                        <div class="p-4 flex flex-col flex-1">
                            <template x-if="card.brand_name">
                                <a :href="card.brand_url" class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 hover:underline mb-1 block" x-text="card.brand_name"></a>
                            </template>
                            <h3 class="text-sm font-bold text-slate-900 group-hover:text-indigo-600 transition-colors line-clamp-2 leading-snug" x-text="card.title"></h3>
                            <p class="text-xs text-slate-400 mt-1.5 line-clamp-2 flex-1" x-text="card.desc"></p>
                            <div class="mt-3 pt-3 border-t border-slate-50 flex items-center justify-between">
                                <template x-if="!card.is_donation">
                                    <span class="text-sm font-extrabold text-slate-900" x-text="card.price"></span>
                                </template>
                                <span class="text-[11px] font-bold text-indigo-600 group-hover:text-indigo-700 flex items-center gap-0.5 ml-auto">
                                    @label('product.view', 'View')
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                </span>
                            </div>
                        </div>
                    </a>
                </template>
            </div>
        </div>
    @endif

    {{-- Product Reviews Section --}}
    @if (\App\Models\CmsSetting::isEnabled('enable_reviews') && $product->reviews_enabled)
        <div class="mt-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 border-t border-slate-100 dark:border-slate-800 pt-10 pb-16">
            @if (\App\Models\CmsSetting::get('third_party_reviews_js'))
                <div class="w-full">
                    {!! \App\Models\CmsSetting::get('third_party_reviews_js') !!}
                </div>
            @else
                <livewire:product-reviews-list :product-id="$product->id" />
            @endif
        </div>
    @endif
</div>
