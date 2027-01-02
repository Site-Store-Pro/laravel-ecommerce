{{--
    Cross-Sell List Widget — Grid View (Livewire-aware version)
    Used by CrossSellListWidget Livewire component.
    Buy Now calls wire:click="buyNow()" so the modal can fire in-place.
--}}
@php
    use App\Services\DiscountService;
    $colMap = [
        2 => 'sm:grid-cols-2',
        3 => 'sm:grid-cols-2 lg:grid-cols-3',
        4 => 'sm:grid-cols-2 lg:grid-cols-4',
        5 => 'sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5',
        6 => 'sm:grid-cols-3 lg:grid-cols-6',
    ];
    $colClass = $colMap[$cols] ?? 'sm:grid-cols-2 lg:grid-cols-4';
    $user = auth()->user();
    $imgOrientation = \App\Models\CmsSetting::get('product_image_orientation', '16:9');
    $aspectClass    = $imgOrientation === '1:1' ? 'aspect-square' : 'aspect-video';
    $objectClass    = $imgOrientation === '1:1' ? 'object-contain' : 'object-cover';
@endphp

<div class="cross-sell-list-plugin-section py-8" x-data>

    {{-- Section Header --}}
    @if(!empty($header))
        <div class="cross-sell-list-header mb-8 text-center">
            <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 bg-gradient-to-r from-slate-900 to-indigo-950 bg-clip-text text-transparent dark:bg-none dark:text-slate-200">
                {{ $header }}
            </h2>
            <div class="mt-2 mx-auto w-16 h-1 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500"></div>
        </div>
    @endif

    {{-- Product Grid --}}
    <div class="grid grid-cols-1 {{ $colClass }} gap-6">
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

            <div class="group bg-white dark:bg-slate-800 rounded-3xl border border-slate-150 dark:border-slate-700/60 overflow-hidden hover:shadow-xl hover:shadow-indigo-500/5 hover:-translate-y-1 transition duration-300 flex flex-col justify-between">
                <div>
                    {{-- Product Image --}}
                    @php
                        $csThumbUrl       = $product->primaryThumbnailUrl();
                        $csPlaceholderSrc = \App\Models\CmsSetting::productPlaceholderSrc();
                    @endphp
                    <a href="{{ route('shop.product', $product->seo_slug) }}"
                       class="block relative overflow-hidden bg-slate-50 dark:bg-slate-900/50 {{ $aspectClass }}">
                        @if($csThumbUrl)
                            <img src="{{ $csThumbUrl }}"
                                 alt="{{ $product->title }}"
                                 onerror="this.onerror=null; this.src='{{ $csPlaceholderSrc }}';"
                                 class="w-full h-full {{ $objectClass }} group-hover:scale-105 transition duration-500">
                        @else
                            <img src="{{ $csPlaceholderSrc }}"
                                 alt="{{ $product->title }}"
                                 class="w-full h-full {{ $objectClass }}">
                        @endif

                        @if($defaultVariant && $defaultVariant->on_sale)
                            <span class="absolute top-3 left-3 bg-gradient-to-r from-rose-500 to-pink-500 text-white text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full shadow-md">@label('plugin.sale', 'Sale')</span>
                        @endif
                    </a>

                    {{-- Product Info --}}
                    <div class="p-5 pb-4">
                        @if($product->brand && !\App\Models\CmsSetting::isEnabled('hide_catalog_brand_name'))
                            <a href="{{ route('shop.brand', $product->brand->slug) }}" class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 hover:underline mb-1 block !no-underline" style="font-size: 11px; text-decoration: none !important;">{{ $product->brand->name }}</a>
                        @endif
                        <h3 class="text-base font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition line-clamp-2">
                            <a href="{{ route('shop.product', $product->seo_slug) }}" class="!no-underline no-underline text-inherit hover:text-indigo-600 dark:hover:text-indigo-400" style="text-decoration: none !important;">{{ $product->title }}</a>
                        </h3>
                        @if($product->catalog_short_description)
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 line-clamp-2">
                                {{ strip_tags($product->catalog_short_description) }}
                            </p>
                        @endif
                        @include('livewire.partials.product-card-swatches', ['product' => $product])
                    </div>
                </div>

                {{-- Price + Button --}}
                <div class="p-5 pt-4 border-t border-slate-100 dark:border-slate-700/80 mt-auto flex flex-wrap items-center justify-between gap-2.5 sm:gap-3 dark:pt-4">
                    <div class="min-w-0">
                        @if(!$product->is_donation_or_bill_pay && $defaultVariant)
                            @if($priceRange['has_range'])
                                <span class="text-lg font-extrabold text-slate-900 dark:text-slate-200">
                                    {{ $priceRange['display'] }}
                                </span>
                            @elseif($defaultVariant->hasStripeTrial() && $defaultVariant->hasTrialLabel())
                                <span class="text-lg font-extrabold text-indigo-600 dark:text-indigo-400">
                                    {{ $defaultVariant->getTrialLabel() }}
                                </span>
                            @elseif($defaultVariant->hasStripeTrial())
                                <span class="text-lg font-extrabold text-slate-900 dark:text-slate-200">
                                    ${{ number_format($priceToShow, 2) }}
                                </span>
                            @else
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-lg font-extrabold text-slate-900 dark:text-slate-200">
                                        ${{ number_format($priceToShow, 2) }}
                                    </span>
                                    @if($priceToShow < $originalPrice)
                                        <span class="text-xs text-slate-400 line-through font-semibold">${{ number_format($originalPrice, 2) }}</span>
                                    @endif
                                </div>
                            @endif
                        @elseif(!$product->is_donation_or_bill_pay)
                            <span class="text-xs font-bold text-slate-400 bg-slate-100 dark:bg-slate-700 px-2.5 py-1 rounded-lg">@label('plugin.out_of_stock', 'Out of Stock')</span>
                        @endif
                    </div>

                    @php $hasAllThreeButtons = $product->quick_shop_active && $product->view_details_active; @endphp
                    <div class="{{ $hasAllThreeButtons ? 'card-actions-stacked w-full flex flex-col gap-1.5 min-w-0' : 'flex items-center gap-1.5 flex-wrap justify-end max-w-full min-w-0' }}">
                        @if($hasAllThreeButtons)
                            <div class="w-full flex items-center gap-1.5 flex-wrap">
                                <button type="button"
                                        x-on:click.prevent="Livewire.dispatch('open-quick-shop', { productId: {{ $product->id }} })"
                                        onclick="if(window.Livewire){ Livewire.dispatch('open-quick-shop', { productId: {{ $product->id }} }); return false; }"
                                        class="flex-1 min-w-0 inline-flex items-center justify-center gap-1 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-slate-100 rounded-xl text-xs font-bold transition-all whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span class="truncate">{{ $product->quick_shop_button_label }}</span>
                                </button>
                                <a href="{{ route('shop.product', $product->seo_slug) }}"
                                   class="btn-view-details flex-1 min-w-0 inline-flex items-center justify-center gap-1 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-slate-100 rounded-xl text-xs font-bold transition-all no-underline whitespace-nowrap"
                                   style="text-decoration: none;">
                                    <span class="truncate">{{ $product->view_details_button_label }}</span>
                                </a>
                            </div>
                            <div class="w-full">
                                @if($product->requiresOptions())
                                    <a href="{{ route('shop.product', $product->seo_slug) }}"
                                       class="btn-primary w-full inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-500/20 transition-all no-underline">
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
                                        <button disabled class="w-full inline-flex items-center justify-center gap-1 px-3 py-1.5 text-xs font-bold text-slate-400 dark:text-slate-500 bg-slate-100 dark:bg-slate-700 rounded-xl cursor-not-allowed whitespace-nowrap">
                                            @label('plugin.out_of_stock', 'Out of Stock')
                                        </button>
                                    @else
                                        <button wire:click="buyNow({{ $v->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="buyNow({{ $v->id }})"
                                                class="btn-primary w-full inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-500/20 transition-all">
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
                                        class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-slate-100 rounded-xl text-xs font-bold transition-all shrink-0">
                                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>{{ $product->quick_shop_button_label }}</span>
                                </button>
                            @endif

                            @if($product->view_details_active)
                                <a href="{{ route('shop.product', $product->seo_slug) }}"
                                   class="btn-view-details inline-flex items-center justify-center gap-1 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-slate-100 rounded-xl text-xs font-bold transition-all no-underline shrink-0"
                                   style="text-decoration: none;">
                                    <span>{{ $product->view_details_button_label }}</span>
                                </a>
                            @endif

                            @if($product->requiresOptions())
                                <a href="{{ route('shop.product', $product->seo_slug) }}"
                                   class="btn-primary inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-500/20 hover:scale-105 transition-all no-underline shrink-0">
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
                                    <button disabled class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-slate-400 dark:text-slate-500 bg-slate-100 dark:bg-slate-700 rounded-xl cursor-not-allowed whitespace-nowrap shrink-0">
                                        @label('plugin.out_of_stock', 'Out of Stock')
                                    </button>
                                @else
                                    <button wire:click="buyNow({{ $v->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="buyNow({{ $v->id }})"
                                            class="btn-primary inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-500/20 hover:scale-105 transition-all shrink-0">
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
