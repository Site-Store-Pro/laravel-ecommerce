{{--
    Featured Items Widget — List View (Livewire-aware version)
    Copied 100% from Cross-Sell List Widget List display.
--}}
@php
    use App\Services\DiscountService;
    $user = auth()->user();
    $imgOrientation = \App\Models\CmsSetting::get('product_image_orientation', '16:9');
    $objectClass    = 'object-contain';
    $listSizeClass  = $imgOrientation === '1:1' ? 'w-24 sm:w-28 aspect-square' : 'w-32 sm:w-36 aspect-video';
@endphp

<div class="featured-items-plugin-section py-8" x-data>

    {{-- Section Header --}}
    @if(!empty($header))
        <div class="featured-items-header mb-8">
            <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 bg-gradient-to-r from-slate-900 to-indigo-950 bg-clip-text text-transparent">
                {{ $header }}
            </h2>
            <div class="mt-2 w-16 h-1 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500"></div>
        </div>
    @endif

    {{-- Product List --}}
    <div class="flex flex-col gap-3">
        @foreach($products as $product)
            @php
                $defaultVariant = $product->variants->first();
                $priceToShow    = 0;
                $originalPrice  = 0;

                if ($defaultVariant) {
                    $originalPrice = $defaultVariant->public_price ?? 0;
                    $priceToShow   = DiscountService::getDiscountedPriceForVariant($defaultVariant, $user, 1);
                }

                $priceRange = $product->getFormattedPriceRange($user ? ($user->user_type ?? 1) : 1);
            @endphp

            <div class="group bg-white dark:bg-slate-800 rounded-3xl border border-slate-150 dark:border-slate-700/60 p-4 sm:p-5 flex flex-col sm:flex-row items-center gap-6 hover:shadow-lg transition">

                {{-- Thumbnail --}}
                @php
                    $fiThumbUrl       = $product->primaryThumbnailUrl();
                    $fiPlaceholderSrc = \App\Models\CmsSetting::productPlaceholderSrc();
                @endphp
                <a href="{{ route('shop.product', $product->seo_slug) }}"
                   class="{{ $listSizeClass }} shrink-0 rounded-2xl overflow-hidden bg-slate-50 dark:bg-slate-900 flex items-center justify-center relative">
                    @if($fiThumbUrl)
                        <img src="{{ $fiThumbUrl }}"
                             alt="{{ $product->title }}"
                             onerror="this.onerror=null; this.src='{{ $fiPlaceholderSrc }}';"
                             class="w-full h-full {{ $objectClass }} group-hover:scale-105 transition-transform duration-500">
                    @else
                        <img src="{{ $fiPlaceholderSrc }}"
                             alt="{{ $product->title }}"
                             class="w-full h-full {{ $objectClass }}">
                    @endif
                    @if($defaultVariant && $defaultVariant->on_sale)
                        <span class="absolute top-1.5 left-1.5 px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-white bg-gradient-to-r from-rose-500 to-pink-500 rounded-full shadow-md">@label('plugin.sale', 'Sale')</span>
                    @endif
                </a>

                {{-- Info --}}
                <div class="flex-1 min-w-0 text-center sm:text-left">
                    @if($product->brand && !\App\Models\CmsSetting::isEnabled('hide_catalog_brand_name'))
                        <a href="{{ route('shop.brand', $product->brand->slug) }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline uppercase tracking-wider block mb-1 !no-underline" style="text-decoration: none !important;">{{ $product->brand->name }}</a>
                    @endif
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition truncate">
                        <a href="{{ route('shop.product', $product->seo_slug) }}" class="!no-underline no-underline text-inherit hover:text-indigo-600 dark:hover:text-indigo-400" style="text-decoration: none !important;">{{ $product->title }}</a>
                    </h3>
                    @if($product->catalog_short_description)
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2">{{ strip_tags($product->catalog_short_description) }}</p>
                    @endif
                    @include('livewire.partials.product-card-swatches', ['product' => $product, 'alignClass' => 'justify-center sm:justify-start'])
                </div>

                {{-- Price + Action --}}
                <div class="flex items-center gap-4 shrink-0">
                    <div class="text-right">
                        @if(!$product->is_donation_or_bill_pay && $defaultVariant)
                            @if($priceRange['has_range'])
                                <span class="block text-lg font-extrabold text-slate-900 dark:text-slate-200">
                                    {{ $priceRange['display'] }}
                                </span>
                            @elseif($defaultVariant->hasStripeTrial() && $defaultVariant->hasTrialLabel())
                                <span class="block text-lg font-extrabold text-indigo-600 dark:text-indigo-400">
                                    {{ $defaultVariant->getTrialLabel() }}
                                </span>
                            @elseif($defaultVariant->hasStripeTrial())
                                <span class="block text-lg font-extrabold text-slate-900 dark:text-slate-200">
                                    ${{ number_format($priceToShow, 2) }}
                                </span>
                            @else
                                <span class="block text-lg font-extrabold text-slate-900 dark:text-slate-200">
                                    ${{ number_format($priceToShow, 2) }}
                                </span>
                                @if($priceToShow < $originalPrice)
                                    <span class="block text-xs text-slate-400 line-through font-semibold">${{ number_format($originalPrice, 2) }}</span>
                                @endif
                            @endif
                        @elseif(!$product->is_donation_or_bill_pay)
                            <span class="text-xs font-bold text-slate-400 bg-slate-100 dark:bg-slate-700 px-2.5 py-1 rounded-lg">@label('plugin.out_of_stock', 'Out of Stock')</span>
                        @endif
                    </div>

                    @php $hasAllThreeButtons = $product->quick_shop_active && $product->view_details_active; @endphp
                    <div class="{{ $hasAllThreeButtons ? 'card-actions-stacked flex flex-col items-stretch sm:items-end gap-1.5 w-full sm:w-auto max-w-full min-w-0' : 'flex items-center gap-2 sm:gap-3 flex-wrap justify-end max-w-full min-w-0' }}">
                        @if($hasAllThreeButtons)
                            <div class="flex items-center gap-1.5 flex-wrap justify-center sm:justify-end">
                                <button type="button"
                                        x-on:click.prevent="Livewire.dispatch('open-quick-shop', { productId: {{ $product->id }} })"
                                        onclick="if(window.Livewire){ Livewire.dispatch('open-quick-shop', { productId: {{ $product->id }} }); return false; }"
                                        class="inline-flex items-center justify-center gap-1 px-3 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-slate-100 rounded-xl text-xs font-bold transition-all whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>{{ $product->quick_shop_button_label }}</span>
                                </button>
                                <a href="{{ route('shop.product', $product->seo_slug) }}"
                                   class="btn-view-details inline-flex items-center justify-center gap-1 px-3 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-slate-100 rounded-xl text-xs font-bold transition-all no-underline whitespace-nowrap"
                                   style="text-decoration: none;">
                                    <span>{{ $product->view_details_button_label }}</span>
                                </a>
                            </div>
                            <div class="w-full">
                                @if($product->requiresOptions())
                                    <a href="{{ route('shop.product', $product->seo_slug) }}"
                                       class="btn-primary w-full inline-flex items-center justify-center px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-500/20 transition-all no-underline">
                                        @label('plugin.view_options', 'View Options')
                                    </a>
                                @else
                                    @php
                                        $v     = $product->variants->first();
                                        $avail = ($v->inventory
                                            ? $v->inventory->quantity_available - $v->inventory->reserved_stock
                                            : 999);
                                    @endphp
                                    @if(!$v->download_item && $avail <= 0)
                                        <span class="w-full inline-flex items-center justify-center text-xs font-bold text-slate-400 bg-slate-100 dark:bg-slate-700 px-2.5 py-1.5 rounded-lg">
                                            @label('plugin.out_of_stock', 'Out of Stock')
                                        </span>
                                    @else
                                        <button wire:click="buyNow({{ $v->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="buyNow({{ $v->id }})"
                                                class="btn-primary w-full inline-flex items-center justify-center px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-500/20 transition-all">
                                            <span wire:loading.remove wire:target="buyNow({{ $v->id }})">@label('plugin.buy_now', 'Buy Now')</span>
                                            <span wire:loading wire:target="buyNow({{ $v->id }})">@label('plugin.adding', 'Adding...')</span>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        @else
                            @if($product->quick_shop_active)
                                <button type="button"
                                        x-on:click.prevent="Livewire.dispatch('open-quick-shop', { productId: {{ $product->id }} })"
                                        onclick="if(window.Livewire){ Livewire.dispatch('open-quick-shop', { productId: {{ $product->id }} }); return false; }"
                                        class="inline-flex items-center justify-center gap-1 px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-slate-100 rounded-xl text-xs font-bold transition-all shrink-0">
                                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>{{ $product->quick_shop_button_label }}</span>
                                </button>
                            @endif

                            @if($product->view_details_active)
                                <a href="{{ route('shop.product', $product->seo_slug) }}"
                                   class="btn-view-details inline-flex items-center justify-center gap-1 px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-slate-100 rounded-xl text-xs font-bold transition-all no-underline shrink-0"
                                   style="text-decoration: none;">
                                    <span>{{ $product->view_details_button_label }}</span>
                                </a>
                            @endif

                            @if($product->requiresOptions())
                                <a href="{{ route('shop.product', $product->seo_slug) }}"
                                   class="btn-primary inline-flex items-center justify-center px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-500/20 hover:scale-105 transition-all no-underline shrink-0">
                                    @label('plugin.view_options', 'View Options')
                                </a>
                            @else
                                @php
                                    $v     = $product->variants->first();
                                    $avail = ($v->inventory
                                        ? $v->inventory->quantity_available - $v->inventory->reserved_stock
                                        : 999);
                                @endphp
                                @if(!$v->download_item && $avail <= 0)
                                    <span class="text-xs font-bold text-slate-400 bg-slate-100 dark:bg-slate-700 px-2.5 py-1 rounded-lg">
                                        @label('plugin.out_of_stock', 'Out of Stock')
                                    </span>
                                @else
                                    <button wire:click="buyNow({{ $v->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="buyNow({{ $v->id }})"
                                            class="btn-primary inline-flex items-center justify-center px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-500/20 hover:scale-105 transition-all shrink-0">
                                        <span wire:loading.remove wire:target="buyNow({{ $v->id }})">@label('plugin.buy_now', 'Buy Now')</span>
                                        <span wire:loading wire:target="buyNow({{ $v->id }})">@label('plugin.adding', 'Adding...')</span>
                                    </button>
                                @endif
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
