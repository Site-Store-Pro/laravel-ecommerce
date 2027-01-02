<div>
@php
    $outOfStockMessage = $outOfStockMessage ?? null;
    $isQuickShop = $isQuickShop ?? false;
    $shortDesc = $isQuickShop ? $product->parsed_quick_shop_description : $product->parsed_short_description;
    $placeholderSvg = "data:image/svg+xml;charset=UTF-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20400%20300%22%20width%3D%22100%25%22%20height%3D%22100%25%22%20fill%3D%22none%22%3E%3Crect%20width%3D%22400%22%20height%3D%22300%22%20fill%3D%22%23f8fafc%22%2F%3E%3Cg%20transform%3D%22translate(200%2C%20115)%22%20text-anchor%3D%22middle%22%3E%3Crect%20x%3D%22-40%22%20y%3D%22-30%22%20width%3D%2280%22%20height%3D%2260%22%20rx%3D%228%22%20stroke%3D%22%23cbd5e1%22%20stroke-width%3D%222.5%22%20fill%3D%22%23f1f5f9%22%2F%3E%3Ccircle%20cx%3D%22-15%22%20cy%3D%22-10%22%20r%3D%226%22%20fill%3D%22%2394a3b8%22%2F%3E%3Cpath%20d%3D%22M-30%2020%20L-5%20-5%20L15%2015%20L25%205%20L35%2020%20Z%22%20fill%3D%22%23e2e8f0%22%20stroke%3D%22%2394a3b8%22%20stroke-width%3D%222%22%2F%3E%3Cline%20x1%3D%22-48%22%20y1%3D%22-38%22%20x2%3D%2248%22%20y2%3D%2238%22%20stroke%3D%22%23cbd5e1%22%20stroke-width%3D%223%22%20stroke-linecap%3D%22round%22%2F%3E%3C%2Fg%3E%3Ctext%20x%3D%22200%22%20y%3D%22185%22%20text-anchor%3D%22middle%22%20font-family%3D%22system-ui%2C%20-apple-system%2C%20sans-serif%22%20font-size%3D%2212%22%20font-weight%3D%22700%22%20fill%3D%22%2394a3b8%22%20letter-spacing%3D%220.06em%22%3EIMAGE%20NOT%20AVAILABLE%3C%2Ftext%3E%3C%2Fsvg%3E";
@endphp
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $product->title }}</h1>
    @if(!empty(trim(strip_tags($shortDesc))))
        <div class="mt-4 text-slate-500 leading-relaxed prose prose-slate max-w-none">{!! $shortDesc !!}</div>
    @endif

    @if(!empty($product->bullet_point_1) || !empty($product->bullet_point_2) || !empty($product->bullet_point_3) || !empty($product->bullet_point_4))
        <ul class="mt-4 space-y-1.5 text-sm text-slate-700 dark:text-slate-300 list-disc list-inside font-medium bg-slate-50/70 border border-slate-200/60 rounded-2xl p-4">
            @if(!empty($product->bullet_point_1)) <li>{{ $product->bullet_point_1 }}</li> @endif
            @if(!empty($product->bullet_point_2)) <li>{{ $product->bullet_point_2 }}</li> @endif
            @if(!empty($product->bullet_point_3)) <li>{{ $product->bullet_point_3 }}</li> @endif
            @if(!empty($product->bullet_point_4)) <li>{{ $product->bullet_point_4 }}</li> @endif
        </ul>
    @endif

    <!-- Active Discounts Custom Promo Info -->
    @php
        $promoTexts = \App\Services\DiscountService::getPromotionalTextsForProduct($product);
    @endphp
    @if(count($promoTexts) > 0)
        <div class="mt-4 space-y-3">
            @foreach($promoTexts as $text)
                <div class="p-4 bg-emerald-50/50 border border-emerald-100 rounded-2xl text-emerald-950 text-sm font-medium leading-relaxed prose prose-emerald max-w-none">
                    {!! $text !!}
                </div>
            @endforeach
        </div>
    @endif

    <!-- Price / Donation & Bill Pay Section -->
    @if($product->is_donation_or_bill_pay)
        <div class="mt-6 p-6 bg-slate-50 rounded-3xl border border-slate-200 space-y-4 shadow-sm">
            @if($product->allow_custom_amount)
                <div class="space-y-2">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-lg font-bold text-slate-500 z-10 pointer-events-none">{{ $currencySymbol }}</span>
                        <input type="number" step="0.01" min="0.01" wire:model.live="custom_amount"
                               placeholder="0.00"
                               class="w-full pl-11 pr-4 py-3 bg-white border border-slate-300 rounded-2xl text-2xl font-extrabold text-slate-900 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                    </div>
                    @if($product->custom_amount_min || $product->custom_amount_max)
                        <p class="text-xs text-slate-600 font-semibold flex items-center gap-2">
                            @if($product->custom_amount_min)
                                <span>Min: {{ $currencySymbol }}{{ number_format($product->custom_amount_min, 2) }}</span>
                            @endif
                            @if($product->custom_amount_min && $product->custom_amount_max)
                                <span>•</span>
                            @endif
                            @if($product->custom_amount_max)
                                <span>Max: {{ $currencySymbol }}{{ number_format($product->custom_amount_max, 2) }}</span>
                            @endif
                        </p>
                    @endif
                </div>
            @else
                @php $presetOptions = $this->parsed_custom_amount_options; @endphp
                @if(!empty($presetOptions))
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        @foreach($presetOptions as $optVal)
                            <button type="button"
                                    wire:click="$set('custom_amount', '{{ $optVal }}')"
                                    class="py-3 px-4 rounded-2xl text-sm font-extrabold border transition-all duration-150 text-center
                                        {{ (float)$custom_amount === (float)$optVal ? 'bg-indigo-600 text-white border-indigo-600 shadow-md shadow-indigo-600/20 scale-[1.02]' : 'bg-white text-slate-800 border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30' }}">
                                {{ $currencySymbol }}{{ number_format($optVal, 2) }}
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-lg font-bold text-slate-500 z-10 pointer-events-none">{{ $currencySymbol }}</span>
                        <input type="number" step="0.01" min="0.01" wire:model.live="custom_amount"
                               placeholder="0.00"
                               class="w-full pl-11 pr-4 py-3 bg-white border border-slate-300 rounded-2xl text-2xl font-extrabold text-slate-900 focus:outline-none focus:border-indigo-500">
                    </div>
                @endif
            @endif
        </div>
    @else
        @if(!$product->hide_product_price)
        <!-- Price -->
        <div class="mt-6 p-4 bg-slate-50 rounded-2xl border border-slate-100 flex items-center justify-between">
            <div>
                <span class="text-xs text-slate-400 font-semibold block uppercase tracking-wider">@label('product.price', 'Price')</span>
                @if($product->enable_multi_variant_add && isset($priceRange) && $priceRange['has_range'])
                    <div class="flex items-center gap-2 mt-1 flex-wrap">
                        <span class="text-3xl font-extrabold text-slate-900">{{ $priceRange['display'] }}</span>
                    </div>
                @elseif($selectedVariant)
                    @php
                        $displayCalcPrice = $vatInclusive && $merchantVatRate > 0
                            ? $this->calculatedPrice * (1 + $merchantVatRate / 100)
                            : $this->calculatedPrice;
                        $displayRegPrice  = $vatInclusive && $merchantVatRate > 0
                            ? $this->regularPrice * (1 + $merchantVatRate / 100)
                            : $this->regularPrice;
                        $hideZero = \App\Models\CmsSetting::isEnabled('hide_zero_price_variants');
                    @endphp
                    @if($hideZero && $displayCalcPrice <= 0)
                        <span class="text-sm text-slate-500 font-bold mt-1 block">N/A</span>
                    @else
                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                            @if($selectedVariant->hasStripeTrial())
                                @if($selectedVariant->hasTrialLabel())
                                    <span class="text-3xl font-extrabold text-slate-900">{{ $selectedVariant->getTrialLabel() }}</span>
                                    <span class="text-xs text-slate-500 font-semibold">
                                        ({{ $selectedVariant->stripe_trial_days }} @label('product.days', 'Days') &bull; @label('product.then_recurring', 'then') {{ $currencySymbol }}{{ number_format($displayRegPrice, 2) }}/{{ $selectedVariant->stripe_billing_interval ?: 'month' }})
                                    </span>
                                @else
                                    <span class="text-3xl font-extrabold text-slate-900">{{ $currencySymbol }}{{ number_format($displayCalcPrice, 2) }}</span>
                                    <span class="text-xs text-slate-500 font-semibold">
                                        ({{ $selectedVariant->stripe_trial_days }} @label('product.trial_days', 'Day Trial') &bull; @label('product.then_recurring', 'then') {{ $currencySymbol }}{{ number_format($displayRegPrice, 2) }}/{{ $selectedVariant->stripe_billing_interval ?: 'month' }})
                                    </span>
                                @endif
                            @elseif($displayCalcPrice < $displayRegPrice)
                                <span class="text-3xl font-extrabold text-slate-900">{{ $currencySymbol }}{{ number_format($displayCalcPrice, 2) }}</span>
                                @if($this->hasQtyDiscount)
                                    <span class="text-sm font-semibold text-slate-500">@label('product.each', '/each')</span>
                                @endif
                                <span class="text-lg text-slate-400 line-through font-medium">{{ $currencySymbol }}{{ number_format($displayRegPrice, 2) }}</span>
                                <span class="text-xs font-bold text-red-500 bg-red-50 border border-red-100 rounded-lg px-2 py-0.5 whitespace-nowrap">
                                    @label('product.save', 'Save') {{ $currencySymbol }}{{ number_format($displayRegPrice - $displayCalcPrice, 2) }}!
                                </span>
                            @else
                                <span class="text-3xl font-extrabold text-slate-900">{{ $currencySymbol }}{{ number_format($displayCalcPrice, 2) }}</span>
                                @if($this->hasQtyDiscount)
                                    <span class="text-sm font-semibold text-slate-500">@label('product.each', '/each')</span>
                                @endif
                            @endif
                            @php
                                $variantFee = $userType == 2 ? $selectedVariant->wholesale_variant_fee : $selectedVariant->variant_fee;
                                $displayVarFee = $vatInclusive && $merchantVatRate > 0
                                    ? $variantFee * (1 + $merchantVatRate / 100)
                                    : $variantFee;
                            @endphp
                            @if($displayVarFee > 0)
                                <span class="text-[10px] text-indigo-600 bg-indigo-50 border border-indigo-100 rounded-lg px-2 py-0.5 font-bold whitespace-nowrap">
                                    + {{ $currencySymbol }}{{ number_format($displayVarFee, 2) }} @label('product.selection_fee', 'selection fee included')
                                </span>
                            @endif
                        </div>
                    @endif
                @elseif(isset($priceRange) && !$priceRange['is_na'])
                    <div class="flex items-center gap-2 mt-1 flex-wrap">
                        <span class="text-3xl font-extrabold text-slate-900">{{ $priceRange['display'] }}</span>
                    </div>
                @else
                    <span class="text-sm text-slate-500 font-bold mt-1 block">N/A</span>
                @endif
            </div>

            @if($userType == 2)
                <span class="px-2.5 py-1 text-xs font-bold text-emerald-700 bg-emerald-50 rounded-full border border-emerald-100">@label('product.wholesale_rate', 'Wholesale Rate')</span>
            @endif
        </div>
        @endif

        <!-- Variant Selection -->
        @if($product->enable_multi_variant_add)
            {{-- MULTI-VARIANT DIRECT ORDER (Line Items Table or Card Grid) --}}
            <div class="mt-8 space-y-6">
                @if($product->showVariantLabel())
                    <div class="border-b border-slate-200 pb-3">
                        <h3 class="text-base font-extrabold text-slate-900">{{ $product->displayVariantLabel('Available Options & Pricing') }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">@label('product.select_quantities_direct_order', 'Select quantities and add items directly to your cart.')</p>
                    </div>
                @endif

                @foreach($product->groupedVariants() as $groupKey => $groupVariants)
                    <div class="space-y-3">
                        @if($groupKey !== '')
                            <div class="flex items-center gap-2 pt-2">
                                <span class="inline-flex items-center px-3 py-1 rounded-xl bg-slate-100 text-slate-800 text-xs font-bold uppercase tracking-wider">
                                    {{ $groupKey }}
                                </span>
                            </div>
                        @endif

                        @if($product->multi_variant_layout === 'grid')
                            {{-- Card Grid Layout --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach($groupVariants as $v)
                                    @php
                                        $vAttrs = json_decode($v->attributes, true) ?: [];
                                        $vFlatTransMap = $variantAttributeTranslations[$v->id] ?? [];
                                        $vAttrStr = collect($vAttrs)->map(function($val, $k) use ($vFlatTransMap) {
                                            $displayKey = ($vFlatTransMap[$k] ?? '') ?: $k;
                                            $displayVal = ($vFlatTransMap[$val] ?? '') ?: $val;
                                            return "$displayKey: $displayVal";
                                        })->implode(' · ');

                                        $vBasePrice = $userType == 2 ? $v->wholesale_price : ($v->on_sale && $v->sale_price > 0 ? $v->sale_price : $v->public_price);
                                        $vTotalPrice = $vBasePrice + $v->variant_fee;
                                        if ($vatInclusive && $merchantVatRate > 0) {
                                            $vTotalPrice = $vTotalPrice * (1 + $merchantVatRate / 100);
                                        }
                                        $vStock = $v->inventory ? $v->inventory->available_stock : 0;
                                        $vDisplayStock = (\App\Models\CmsSetting::isEnabled('display_stock_25_plus') && $vStock > 25) ? '25+' : $vStock;
                                        $vIsOos = !$v->download_item && $vStock <= 0;
                                        $vThumb = $v->thumbnailImageUrl();
                                    @endphp
                                    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs flex flex-col justify-between hover:border-indigo-300 transition">
                                        <div class="flex items-start gap-3 mb-3">
                                            <button type="button"
                                                    @click="$dispatch('gallery:variant-changed', { variantId: {{ $v->id }}, color: '{{ addslashes(method_exists($this, 'getVariantColor') ? ($this->getVariantColor($v) ?? '') : '') }}', force: true }); $wire.set('selectedVariantId', {{ $v->id }}, false)"
                                                    class="group/thumb relative shrink-0 text-left focus:outline-none focus:ring-2 focus:ring-indigo-500 rounded-xl cursor-pointer"
                                                    title="View in main gallery">
                                                @if($vThumb)
                                                    <img src="{{ $vThumb }}"
                                                         alt="{{ $v->sku }}"
                                                         loading="lazy"
                                                         onerror="this.onerror=null; this.src='{{ $placeholderSvg }}'; this.classList.remove('object-cover'); this.classList.add('object-contain', 'p-1', 'opacity-80');"
                                                         class="w-14 h-14 rounded-xl object-cover border border-slate-100 shadow-2xs group-hover/thumb:border-indigo-400 group-hover/thumb:shadow-md transition">
                                                    <div class="absolute inset-0 bg-indigo-900/15 rounded-xl opacity-0 group-hover/thumb:opacity-100 transition flex items-center justify-center pointer-events-none">
                                                        <svg class="w-4 h-4 text-white drop-shadow" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                    </div>
                                                @else
                                                    <img src="{{ $placeholderSvg }}"
                                                         alt="{{ $v->sku }}"
                                                         class="w-14 h-14 rounded-xl object-contain p-1 opacity-80 border border-slate-200/60 group-hover/thumb:border-indigo-300 transition">
                                                @endif
                                            </button>
                                            <div class="flex-1 min-w-0">
                                                <h4 class="font-bold text-slate-900 text-sm leading-snug break-words">
                                                    {{ $v->variant_custom_name ?: $v->sku }}
                                                </h4>
                                                @if($v->variant_custom_name && $v->sku)
                                                    <div class="text-[11px] text-slate-400 font-medium break-words">SKU: {{ $v->sku }}</div>
                                                @endif
                                                @if($v->part_number)
                                                    <div class="text-[11px] text-slate-400 font-medium break-words">MPN: {{ $v->part_number }}</div>
                                                @endif
                                                @if($vAttrStr)
                                                    <div class="text-[11px] text-indigo-600 font-medium mt-0.5 break-words leading-relaxed">{{ $vAttrStr }}</div>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between mt-auto">
                                            <div>
                                                <div class="font-extrabold text-slate-900 text-base">
                                                    {{ $currencySymbol }}{{ number_format($vTotalPrice, 2) }}
                                                </div>
                                                @if(!$product->hide_inventory_levels)
                                                    @if($v->download_item)
                                                        <span class="text-[10px] text-indigo-600 font-bold block">Instant Download</span>
                                                    @elseif($vStock > 0)
                                                        <span class="text-[10px] text-emerald-600 font-bold block">{{ $vDisplayStock }} in stock</span>
                                                    @else
                                                        <span class="text-[10px] text-rose-500 font-bold block">Out of stock</span>
                                                    @endif
                                                @endif
                                            </div>

                                            @if($vIsOos)
                                                <button disabled class="px-3 py-2 bg-slate-100 text-slate-400 font-bold text-xs rounded-xl cursor-not-allowed">
                                                    Unavailable
                                                </button>
                                            @else
                                                <div class="flex items-center gap-2">
                                                    @if($product->max_qty != 1 && !$product->is_donation_or_bill_pay)
                                                        @php
                                                            $vMaxAllowed = 10000;
                                                            if (!$v->download_item && $v->inventory && !$product->is_donation_or_bill_pay) {
                                                                $vStockAvail = (int) ($v->inventory->available_stock ?? 0);
                                                                $vMaxAllowed = ($product->max_qty > 0) ? min($vStockAvail, (int) $product->max_qty) : $vStockAvail;
                                                            } elseif ($product->max_qty > 0) {
                                                                $vMaxAllowed = (int) $product->max_qty;
                                                            }
                                                            $vMaxAllowed = max(1, $vMaxAllowed);
                                                        @endphp
                                                        <input type="number" min="1" max="{{ $vMaxAllowed }}" step="1"
                                                               wire:model.live="multiVariantQuantities.{{ $v->id }}"
                                                               placeholder="1"
                                                               class="w-14 text-center py-2 px-1 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-indigo-500">
                                                    @endif
                                                    <button type="button"
                                                            wire:click="addVariantToCart({{ $v->id }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="addVariantToCart({{ $v->id }})"
                                                            class="py-2 px-3.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold rounded-xl shadow-xs hover:scale-[1.02] transition duration-150 flex items-center gap-1.5 cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                                        Add
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            {{-- Line Items Table Layout --}}
                            <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-xs">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                            <th class="py-2.5 px-2.5 w-14">@label('product.item', 'Item')</th>
                                            <th class="py-2.5 px-2.5">@label('product.options_details', 'Option / Details')</th>
                                            <th class="py-2.5 px-2.5">@label('product.price', 'Price')</th>
                                            @if(!$product->hide_inventory_levels)
                                                <th class="py-2.5 px-2.5">@label('product.stock', 'Stock')</th>
                                            @endif
                                            <th class="py-2.5 px-2.5 text-right">@label('product.order', 'Order')</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-xs">
                                        @foreach($groupVariants as $v)
                                            @php
                                                $vAttrs = json_decode($v->attributes, true) ?: [];
                                                $vFlatTransMap = $variantAttributeTranslations[$v->id] ?? [];
                                                $vAttrStr = collect($vAttrs)->map(function($val, $k) use ($vFlatTransMap) {
                                                    $displayKey = ($vFlatTransMap[$k] ?? '') ?: $k;
                                                    $displayVal = ($vFlatTransMap[$val] ?? '') ?: $val;
                                                    return "$displayKey: $displayVal";
                                                })->implode(' · ');

                                                $vBasePrice = $userType == 2 ? $v->wholesale_price : ($v->on_sale && $v->sale_price > 0 ? $v->sale_price : $v->public_price);
                                                $vTotalPrice = $vBasePrice + $v->variant_fee;
                                                if ($vatInclusive && $merchantVatRate > 0) {
                                                    $vTotalPrice = $vTotalPrice * (1 + $merchantVatRate / 100);
                                                }
                                                $vStock = $v->inventory ? $v->inventory->available_stock : 0;
                                                $vDisplayStock = (\App\Models\CmsSetting::isEnabled('display_stock_25_plus') && $vStock > 25) ? '25+' : $vStock;
                                                $vIsOos = !$v->download_item && $vStock <= 0;
                                                $vThumb = $v->thumbnailImageUrl();
                                            @endphp
                                            <tr class="hover:bg-slate-50/60 transition">
                                                <td class="py-2.5 px-2.5 w-14 align-top">
                                                    <button type="button"
                                                            @click="$dispatch('gallery:variant-changed', { variantId: {{ $v->id }}, color: '{{ addslashes(method_exists($this, 'getVariantColor') ? ($this->getVariantColor($v) ?? '') : '') }}', force: true }); $wire.set('selectedVariantId', {{ $v->id }}, false)"
                                                            class="group/thumb relative shrink-0 text-left focus:outline-none focus:ring-2 focus:ring-indigo-500 rounded-xl block cursor-pointer"
                                                            title="View in main gallery">
                                                        @if($vThumb)
                                                            <img src="{{ $vThumb }}"
                                                                 alt="{{ $v->sku }}"
                                                                 loading="lazy"
                                                                 onerror="this.onerror=null; this.src='{{ $placeholderSvg }}'; this.classList.remove('object-cover'); this.classList.add('object-contain', 'p-1', 'opacity-80');"
                                                                 class="w-12 h-12 rounded-xl object-cover border border-slate-100 shadow-2xs group-hover/thumb:border-indigo-400 group-hover/thumb:shadow-md transition">
                                                            <div class="absolute inset-0 bg-indigo-900/15 rounded-xl opacity-0 group-hover/thumb:opacity-100 transition flex items-center justify-center pointer-events-none">
                                                                <svg class="w-3.5 h-3.5 text-white drop-shadow" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                            </div>
                                                        @else
                                                            <img src="{{ $placeholderSvg }}"
                                                                 alt="{{ $v->sku }}"
                                                                 class="w-12 h-12 rounded-xl object-contain p-1 opacity-80 border border-slate-200/60 group-hover/thumb:border-indigo-300 transition">
                                                        @endif
                                                    </button>
                                                </td>
                                                <td class="py-2.5 px-2.5 align-top">
                                                    <div class="font-bold text-slate-900 text-sm leading-snug break-words">
                                                        {{ $v->variant_custom_name ?: $v->sku }}
                                                    </div>
                                                    @if($v->variant_custom_name && $v->sku)
                                                        <div class="text-[11px] text-slate-400 font-medium break-words">SKU: {{ $v->sku }}</div>
                                                    @endif
                                                    @if($v->part_number)
                                                        <div class="text-[11px] text-slate-400 font-medium break-words">MPN: {{ $v->part_number }}</div>
                                                    @endif
                                                    @if($vAttrStr)
                                                        <div class="text-[11px] text-indigo-600 font-medium mt-0.5 break-words leading-relaxed">{{ $vAttrStr }}</div>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-2.5 whitespace-nowrap align-top">
                                                    <div class="font-extrabold text-slate-900 text-sm">
                                                        {{ $currencySymbol }}{{ number_format($vTotalPrice, 2) }}
                                                    </div>
                                                    @if($v->on_sale && $v->sale_price > 0)
                                                        <span class="text-[10px] text-red-500 font-bold bg-red-50 px-1.5 py-0.5 rounded border border-red-100">Sale</span>
                                                    @endif
                                                </td>
                                                @if(!$product->hide_inventory_levels)
                                                    <td class="py-2.5 px-2.5 whitespace-nowrap align-top">
                                                        @if($v->download_item)
                                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full border border-indigo-100">
                                                                <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span> Digital
                                                            </span>
                                                        @elseif($vStock > 0)
                                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100">
                                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> {{ $vDisplayStock }} in stock
                                                            </span>
                                                        @else
                                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full border border-rose-100">
                                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Out of stock
                                                            </span>
                                                        @endif
                                                    </td>
                                                @endif
                                                <td class="py-2.5 px-2.5 text-right align-top">
                                                    @if($vIsOos)
                                                        <button disabled class="px-2.5 py-1.5 bg-slate-100 text-slate-400 font-bold text-xs rounded-xl cursor-not-allowed whitespace-nowrap">
                                                            Out of Stock
                                                        </button>
                                                    @else
                                                        <div class="flex flex-col items-end gap-1.5">
                                                            @if($product->max_qty != 1 && !$product->is_donation_or_bill_pay)
                                                                @php
                                                                    $vMaxAllowed = 10000;
                                                                    if (!$v->download_item && $v->inventory && !$product->is_donation_or_bill_pay) {
                                                                        $vStockAvail = (int) ($v->inventory->available_stock ?? 0);
                                                                        $vMaxAllowed = ($product->max_qty > 0) ? min($vStockAvail, (int) $product->max_qty) : $vStockAvail;
                                                                    } elseif ($product->max_qty > 0) {
                                                                        $vMaxAllowed = (int) $product->max_qty;
                                                                    }
                                                                    $vMaxAllowed = max(1, $vMaxAllowed);
                                                                @endphp
                                                                <input type="number" min="1" max="{{ $vMaxAllowed }}" step="1"
                                                                       wire:model.live="multiVariantQuantities.{{ $v->id }}"
                                                                       placeholder="1"
                                                                       class="w-14 text-center py-1.5 px-1 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-indigo-500">
                                                            @endif
                                                            <button type="button"
                                                                    wire:click="addVariantToCart({{ $v->id }})"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="addVariantToCart({{ $v->id }})"
                                                                    class="py-1.5 px-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold rounded-xl shadow-xs hover:scale-[1.02] transition duration-150 flex items-center justify-center gap-1 cursor-pointer whitespace-nowrap">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                                                Add
                                                            </button>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @elseif($product->variants->count() > 1)
            @if($product->dependent_variants == 1)
                {{-- Dynamic Drill-Down & Dependent Selectors --}}
                @php
                    $groupedAttributes = [];
                    foreach ($product->variants as $var) {
                        $attrs = json_decode($var->attributes, true) ?: [];
                        foreach ($attrs as $k => $v) {
                            $groupedAttributes[$k][] = $v;
                        }
                    }
                    foreach ($groupedAttributes as $k => $vals) {
                        $groupedAttributes[$k] = array_unique($vals);
                    }

                    // Build a merged flat translation map across all variants.
                    $attrTransMap = [];
                    if (!($isDefaultLanguage ?? true) && !empty($variantAttributeTranslations)) {
                        foreach ($variantAttributeTranslations as $transMap) {
                            foreach ($transMap as $raw => $translated) {
                                if ($translated !== '') {
                                    $attrTransMap[$raw] = $translated;
                                }
                            }
                        }
                    }

                    // Build O(1) color-value => swatch URL lookup map across variants
                    $colorSwatchMap = $product->getColorSwatchMap();
                @endphp

                @if(!empty($groupedAttributes))
                    <div class="mt-8 space-y-6 bg-slate-50/50 dark:bg-slate-800/80 border border-slate-100 dark:border-slate-700/60 rounded-3xl p-6">
                        @if($product->showVariantLabel())
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider border-b border-slate-200/60 dark:border-slate-700/60 pb-2">{{ $product->displayVariantLabel('Select Option:') }}</h3>
                        @endif
                        
                        <div class="space-y-5">
                            @foreach($groupedAttributes as $key => $values)
                                <div>
                                    {{-- Display translated key label; wire:click always uses raw key --}}
                                    <span class="text-xs font-bold text-slate-400 dark:text-slate-400 block mb-2 uppercase tracking-wider">
                                        {{ $attrTransMap[$key] ?? $key }}
                                    </span>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($values as $value)
                                            @php
                                                // Check if this option is available under current selections of other keys
                                                $isSelectable = false;
                                                foreach ($product->variants as $var) {
                                                    $attrs = json_decode($var->attributes, true) ?: [];
                                                    if (!isset($attrs[$key]) || $attrs[$key] !== $value) {
                                                        continue;
                                                    }
                                                    $matchesOthers = true;
                                                    foreach ($selectedAttributes as $otherKey => $otherValue) {
                                                        if ($otherKey === $key || $otherValue === null) {
                                                            continue;
                                                        }
                                                        if (!isset($attrs[$otherKey]) || $attrs[$otherKey] !== $otherValue) {
                                                            $matchesOthers = false;
                                                            break;
                                                        }
                                                    }
                                                    if ($matchesOthers) {
                                                        $isSelectable = true;
                                                        break;
                                                    }
                                                }
                                                $isSelected = isset($selectedAttributes[$key]) && $selectedAttributes[$key] === $value;
                                                $displayValue = $attrTransMap[$value] ?? $value;
                                                $isColorAttr = in_array(strtolower(trim((string) $key)), ['color', 'colour', 'shade', 'tint'], true);
                                                $swatchUrl = $isColorAttr ? ($colorSwatchMap[strtolower(trim((string) $value))] ?? null) : null;
                                            @endphp
                                            <button 
                                                type="button"
                                                wire:click="selectAttribute('{{ addslashes($key) }}', '{{ addslashes($value) }}')"
                                                @click="if ({{ json_encode($isColorAttr) }}) { $dispatch('gallery:variant-changed', { color: '{{ addslashes($value) }}', force: true }); }"
                                                @disabled(!$isSelectable)
                                                class="ssp-variant-btn {{ $isColorAttr ? 'ssp-color-btn' : '' }} {{ $swatchUrl ? 'ssp-has-swatch' : '' }} inline-flex items-center gap-1.5 px-4 py-2.5 text-xs font-bold border rounded-2xl transition duration-150 focus:outline-none 
                                                    {{ $isSelected ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : '' }}
                                                    {{ !$isSelected && $isSelectable ? 'bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-100 border-slate-200 dark:border-slate-600 hover:border-indigo-300 dark:hover:border-indigo-500' : '' }}
                                                    {{ !$isSelectable ? 'bg-slate-100 dark:bg-slate-700/50 text-slate-400 dark:text-slate-500 border-slate-200 dark:border-slate-600/50 cursor-not-allowed opacity-50' : '' }}"
                                            >
                                                @if($swatchUrl)
                                                    <span class="ssp-btn-swatch" aria-hidden="true">
                                                        <img src="{{ $swatchUrl }}"
                                                             alt=""
                                                             width="16"
                                                             height="16"
                                                             loading="lazy"
                                                             decoding="async"
                                                             class="ssp-btn-swatch-img"
                                                             onerror="this.closest('.ssp-btn-swatch').style.display='none'">
                                                    </span>
                                                @endif
                                                <span class="ssp-btn-swatch-label">{{ $displayValue }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                {{-- Flat options list showing each price / SKU (Grouped by Group Name) --}}
                <div class="mt-8">
                    @if($product->showVariantLabel())
                        <label class="text-sm font-bold text-slate-900 block mb-3">{{ $product->displayVariantLabel('Select Option:') }}</label>
                    @endif
                    <div class="space-y-4">
                        @foreach($product->groupedVariants() as $groupKey => $groupVariants)
                            @if($groupKey !== '')
                                <div class="font-bold text-xs text-slate-600 uppercase tracking-wider pt-2 border-t border-slate-100">
                                    {{ $groupKey }}
                                </div>
                            @endif
                            <div class="space-y-3">
                                @foreach($groupVariants as $variant)
                                    @php
                                        $attrs = json_decode($variant->attributes, true) ?: [];
                                        $flatTransMap = $variantAttributeTranslations[$variant->id] ?? [];
                                        $attrStr = collect($attrs)->map(function($v, $k) use ($flatTransMap) {
                                            $displayKey = ($flatTransMap[$k] ?? '') ?: $k;
                                            $displayVal = ($flatTransMap[$v] ?? '') ?: $v;
                                            return "$displayKey: $displayVal";
                                        })->implode(', ');
                                    @endphp
                                    <label @click="$dispatch('gallery:variant-changed', { variantId: {{ $variant->id }}, color: '{{ addslashes(method_exists($this, 'getVariantColor') ? ($this->getVariantColor($variant) ?? '') : '') }}', force: true })"
                                           class="flex items-center justify-between p-4 bg-white border {{ $selectedVariantId == $variant->id ? 'border-indigo-500 ring-2 ring-indigo-500/10 bg-indigo-50/10' : 'border-slate-200' }} rounded-2xl cursor-pointer hover:border-indigo-300 transition duration-150">
                                        <div class="flex items-center gap-3">
                                            <input type="radio" wire:model.live="selectedVariantId" name="variant" value="{{ $variant->id }}" class="text-indigo-600 focus:ring-indigo-500 h-4 w-4 shrink-0">
                                            @if($product->show_variant_selector_thumbnail)
                                                @php $varThumbUrl = $variant->thumbnailImageUrl(); @endphp
                                                @if($varThumbUrl)
                                                    <img src="{{ $varThumbUrl }}"
                                                         alt="{{ $variant->sku }}"
                                                         loading="lazy"
                                                         onerror="this.onerror=null; this.src='{{ $placeholderSvg }}'; this.classList.remove('object-cover'); this.classList.add('object-contain', 'p-1', 'opacity-80');"
                                                         class="w-12 h-12 rounded-xl object-cover shrink-0 border border-slate-100 shadow-sm">
                                                @else
                                                    <img src="{{ $placeholderSvg }}"
                                                         alt="{{ $variant->sku }}"
                                                         class="w-12 h-12 rounded-xl object-contain p-1 opacity-80 border border-slate-100 shadow-sm shrink-0">
                                                @endif
                                            @endif
                                            @php $flatSwatchUrl = $variant->hasSwatchImage() ? $variant->swatchImageUrl() : null; @endphp
                                            @if($flatSwatchUrl)
                                                <span class="ssp-btn-swatch" aria-hidden="true">
                                                    <img src="{{ $flatSwatchUrl }}"
                                                         alt=""
                                                         width="16"
                                                         height="16"
                                                         loading="lazy"
                                                         decoding="async"
                                                         class="ssp-btn-swatch-img"
                                                         onerror="this.closest('.ssp-btn-swatch').style.display='none'">
                                                </span>
                                            @endif
                                            <div>
                                                <span class="text-sm font-bold text-slate-800">{{ $variant->variant_custom_name ?: $variant->sku }}</span>
                                                @if($variant->variant_custom_name && $variant->sku)
                                                    <span class="text-xs text-slate-400 block">SKU: {{ $variant->sku }}</span>
                                                @endif
                                                @if($attrStr)
                                                    <span class="text-xs text-slate-400 block">{{ $attrStr }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <span class="text-sm font-extrabold text-slate-900 text-right">
                                            @php
                                                $varBasePrice = $userType == 2 ? $variant->wholesale_price : ($variant->on_sale && $variant->sale_price > 0 ? $variant->sale_price : $variant->public_price);
                                                $varTotalPrice = $varBasePrice + $variant->variant_fee;
                                                if ($vatInclusive && $merchantVatRate > 0) {
                                                    $varTotalPrice = $varTotalPrice * (1 + $merchantVatRate / 100);
                                                }
                                                $hideZero = \App\Models\CmsSetting::isEnabled('hide_zero_price_variants');
                                            @endphp
                                            @if($hideZero && $varTotalPrice <= 0)
                                                <span class="text-slate-400 font-medium">N/A</span>
                                            @else
                                                {{ $currencySymbol }}{{ number_format($varTotalPrice, 2) }}
                                                @if($variant->variant_fee > 0)
                                                    <span class="text-[10px] font-bold text-indigo-500 block">+{{ $currencySymbol }}{{ number_format($variant->variant_fee * (1 + ($vatInclusive ? $merchantVatRate / 100 : 0)), 2) }} @label('product.selection_fee', 'selection fee')</span>
                                                @endif
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        <!-- Stock Levels -->
        @if(!$product->enable_multi_variant_add)
            @if($selectedVariant && !$selectedVariant->download_item && !$product->hide_inventory_levels)
                <div class="mt-6 flex items-center gap-2">
                    @php
                        $stock = $selectedVariant->inventory ? $selectedVariant->inventory->available_stock : 0;
                        $displayStock = (\App\Models\CmsSetting::isEnabled('display_stock_25_plus') && $stock > 25) ? '25+' : $stock;
                    @endphp
                    @if($stock > 0)
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span class="text-xs text-slate-500 font-semibold">{{ $displayStock }} @label('product.in_stock', 'in stock')</span>
                    @elseif(!$outOfStockMessage)
                        {{-- Only show the generic red OOS dot when no custom message is assigned --}}
                        <span class="h-2 w-2 rounded-full bg-red-500"></span>
                        <span class="text-xs text-red-500 font-bold">@label('product.out_of_stock', 'Out of stock')</span>
                    @endif
                </div>
            @elseif($selectedVariant && $selectedVariant->download_item)
                <div class="mt-6 flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-indigo-500"></span>
                    <span class="text-xs text-indigo-600 font-bold">{{ $selectedVariant->download_label ?: siteLabel('product.digital_item', 'Digital Item (Instant Download)') }}</span>
                </div>
            @endif
        @endif
    @endif
</div>

{{-- Storefront Dynamic Customization Fields --}}
@if($product->fields->isNotEmpty())
    <div class="mt-8 pt-8 border-t border-slate-100 space-y-6">
        <div>
            <h3 class="text-sm font-bold text-slate-900">@label('product.customize_heading', 'Customize Product')</h3>
            <p class="text-xs text-slate-500 mt-0.5">@label('product.customize_message', 'Please customize your selection below before adding to cart.')</p>
        </div>

        <div class="space-y-4">
            @foreach($product->fields as $field)
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <span>{{ $field->label }}</span>
                        @if($field->is_required)
                            <span class="text-red-500 font-bold text-[10px]">*</span>
                            <span class="text-[9px] text-slate-400 font-normal">@label('product.field_required', '(Required)')</span>
                        @endif
                    </label>

                    @if($field->field_type === 'text')
                        <input type="text"
                               wire:model.live="customizations.{{ $field->id }}"
                               placeholder="@label('product.field_enter_details', 'Enter details...')"
                               class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 text-slate-800 rounded-xl focus:outline-none focus:border-indigo-500 text-xs shadow-sm">

                    @elseif($field->field_type === 'textarea')
                        <textarea wire:model.live="customizations.{{ $field->id }}"
                                  placeholder="@label('product.field_enter_details', 'Enter details...')"
                                  rows="3"
                                  class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 text-slate-800 rounded-xl focus:outline-none focus:border-indigo-500 text-xs shadow-sm"></textarea>

                    @elseif($field->field_type === 'select')
                        <select wire:model.live="customizations.{{ $field->id }}"
                                class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 text-slate-800 rounded-xl focus:outline-none focus:border-indigo-500 text-xs shadow-sm cursor-pointer">
                            <option value="">@label('product.field_select_option', '-- Select option --')</option>
                            @foreach($field->options as $opt)
                                @php
                                    $surcharge = $userType == 2 ? $opt->option_wholesale_price_modifier : $opt->option_price_modifier;
                                    $feeText = $surcharge > 0 ? " (+\$" . number_format($surcharge, 2) . ")" : "";
                                @endphp
                                <option value="{{ $opt->id }}">{{ $opt->option_value }}{{ $feeText }}</option>
                            @endforeach
                        </select>

                    @elseif($field->field_type === 'radio')
                        <div class="flex flex-col gap-2">
                            @foreach($field->options as $opt)
                                @php
                                    $surcharge = $userType == 2 ? $opt->option_wholesale_price_modifier : $opt->option_price_modifier;
                                    $feeText = $surcharge > 0 ? " (+\$" . number_format($surcharge, 2) . ")" : "";
                                @endphp
                                <label class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-100/50 transition duration-150 text-xs text-slate-700">
                                    <input type="radio"
                                           wire:model.live="customizations.{{ $field->id }}"
                                           name="custom_field_{{ $field->id }}"
                                           value="{{ $opt->id }}"
                                           class="text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                                    <span class="font-medium">{{ $opt->option_value }}</span>
                                    @if($surcharge > 0)
                                        <span class="text-indigo-600 font-bold ml-auto">{{ $feeText }}</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>

                    @elseif($field->field_type === 'checkbox')
                        @php
                            $opt = $field->options->first();
                            $surcharge = $opt ? ($userType == 2 ? $opt->option_wholesale_price_modifier : $opt->option_price_modifier) : 0;
                            $feeText = $surcharge > 0 ? " (+\$" . number_format($surcharge, 2) . ")" : "";
                        @endphp
                        <label class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-100/50 transition duration-150 text-xs text-slate-700">
                            <input type="checkbox"
                                   wire:model.live="customizations.{{ $field->id }}"
                                   class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                            <span class="font-medium">{{ $opt->option_value ?? 'Enable' }}</span>
                            @if($surcharge > 0)
                                <span class="text-indigo-600 font-bold ml-auto">{{ $feeText }}</span>
                            @endif
                        </label>

                    @elseif($field->field_type === 'multiselect_checkbox')
                        <div class="flex flex-col gap-2">
                            @foreach($field->options as $opt)
                                @php
                                    $surcharge = $userType == 2 ? $opt->option_wholesale_price_modifier : $opt->option_price_modifier;
                                    $feeText = $surcharge > 0 ? " (+\$" . number_format($surcharge, 2) . ")" : "";
                                @endphp
                                <label class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-100/50 transition duration-150 text-xs text-slate-700">
                                    <input type="checkbox"
                                           wire:model.live="customizations.{{ $field->id }}.{{ $opt->id }}"
                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                                    <span class="font-medium">{{ $opt->option_value }}</span>
                                    @if($surcharge > 0)
                                        <span class="text-indigo-600 font-bold ml-auto">{{ $feeText }}</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Variant Personalization / Gift Wrap Option --}}
@if($selectedVariant && $selectedVariant->personalization_active)
    <div class="mt-8 pt-8 border-t border-slate-100 space-y-4">
        <label class="flex items-center gap-3 p-4 bg-slate-50 border border-slate-200 rounded-2xl cursor-pointer hover:bg-slate-100/50 transition duration-150 text-sm text-slate-700">
            <input type="checkbox"
                   wire:model.live="personalization_selected"
                   class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-5 w-5">
            <div class="flex-1">
                <span class="font-bold text-slate-800">{{ $selectedVariant->personalization_label ?: siteLabel('product.gift_wrapping', 'Add Gift Wrapping / Personalization') }}</span>
                @if($selectedVariant->personalization_fee > 0)
                    <span class="text-indigo-600 font-extrabold ml-1.5">(+{{ $currencySymbol }}{{ number_format($selectedVariant->personalization_fee, 2) }})</span>
                @endif
            </div>
        </label>

        @if($personalization_selected)
            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-400 block uppercase tracking-wider">{{ $selectedVariant->personalization_details_label ?: siteLabel('product.personalization', 'Personalization Details / Gift Message') }}</label>
                <textarea wire:model.live="personalization_text"
                          placeholder="{{ $selectedVariant->personalization_placeholder ?: siteLabel('product.personalization_placeholder', 'Enter names for engraving, personalization details, or a custom gift message here...') }}"
                          rows="3"
                          class="w-full px-4 py-3 bg-slate-50 border border-slate-200 text-slate-800 rounded-2xl focus:outline-none focus:border-indigo-500 text-sm font-medium"></textarea>
            </div>
        @endif
    </div>
@endif

<!-- Quantity & Add to Cart -->
@if($product->enable_multi_variant_add)
    @if(session()->has('error') || !empty($cartError))
        <div class="mt-4 flex items-start gap-2.5 p-3.5 bg-rose-50 border border-rose-100 rounded-2xl text-rose-700 text-sm font-medium">
            <svg class="w-4 h-4 text-rose-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="flex-1">
                <span class="font-bold block text-rose-800 mb-0.5">@label('product.cart_error', 'Could not add item to cart:')</span>
                <span>{{ session('error') ?: $cartError }}</span>
            </div>
        </div>
    @endif
@elseif($product->is_donation_or_bill_pay || ($selectedVariant && ($selectedVariant->download_item || ($selectedVariant->inventory && $selectedVariant->inventory->available_stock > 0))))
    <div id="add-to-cart" class="mt-6 pt-6 border-t border-slate-100 flex flex-col gap-3">
        <div class="flex items-center gap-4">
            @if($product->max_qty != 1 && !$product->is_donation_or_bill_pay)
                @php
                    $maxAllowed = 10000;
                    if ($selectedVariant && !$selectedVariant->download_item && $selectedVariant->inventory && !$product->is_donation_or_bill_pay) {
                        $stockAvail = (int) ($selectedVariant->inventory->available_stock ?? 0);
                        $maxAllowed = ($product->max_qty > 0) ? min($stockAvail, (int) $product->max_qty) : $stockAvail;
                    } elseif ($product->max_qty > 0) {
                        $maxAllowed = (int) $product->max_qty;
                    }
                    $maxAllowed = max(1, $maxAllowed);
                @endphp
                <div class="flex flex-col w-28 shrink-0">
                    <label class="sr-only">@label('product.quantity', 'Quantity')</label>
                    <input type="number" min="1" max="{{ $maxAllowed }}" step="1" wire:model.live="quantity" class="w-full text-center py-3 bg-slate-50 border @error('quantity') border-red-500 @else border-slate-200 @enderror rounded-2xl focus:outline-none focus:border-indigo-500 text-slate-800 font-bold">
                    @error('quantity')
                        <span class="text-red-500 text-[10px] mt-1 text-center font-semibold">{{ $message }}</span>
                    @enderror
                </div>
            @endif
            <button wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart"
                    class="flex-1 py-3.5 px-6 bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold rounded-2xl shadow-md hover:scale-[1.01] transition duration-150 flex items-center justify-center gap-2">
                <svg wire:loading.remove wire:target="addToCart" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <svg wire:loading wire:target="addToCart" class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span wire:loading.remove wire:target="addToCart">
                    @label('product.add_to_cart', 'Add to Cart')
                </span>
                <span wire:loading wire:target="addToCart">@label('product.adding', 'Adding...')</span>
            </button>
        </div>

        {{-- Inline Add to Cart error --}}
        @if(session()->has('error') || !empty($cartError))
            <div class="flex items-start gap-2.5 p-3.5 bg-rose-50 border border-rose-100 rounded-2xl text-rose-700 text-sm font-medium">
                <svg class="w-4 h-4 text-rose-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="flex-1">
                    <span class="font-bold block text-rose-800 mb-0.5">@label('product.cart_error', 'Could not add item to cart:')</span>
                    <span>{{ session('error') ?: $cartError }}</span>
                </div>
            </div>
        @endif

        {{-- Live Item Total --}}
        @if($product->show_item_total && $selectedVariant && $quantity >= 1)
            @php
                $qty = max(1, (int) filter_var($quantity, FILTER_VALIDATE_INT));
                $itemTotalUnit = $vatInclusive && $merchantVatRate > 0
                    ? $this->calculatedPrice * (1 + $merchantVatRate / 100)
                    : $this->calculatedPrice;
                $itemTotal = $itemTotalUnit * $qty;
                $hideZero = \App\Models\CmsSetting::isEnabled('hide_zero_price_variants');
            @endphp
            @if(!$hideZero || $itemTotalUnit > 0)
                <div class="flex items-center justify-between px-4 py-3 bg-indigo-50 border border-indigo-100 rounded-2xl mt-1">
                    <span class="text-xs font-bold text-indigo-500 uppercase tracking-wider flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M12 17h.01M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
                        @label('product.item_total', 'Item Total')
                    </span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs text-indigo-400 font-medium">{{ $qty }} × {{ $currencySymbol }}{{ number_format($itemTotalUnit, 2) }}</span>
                        <span class="text-slate-300">=</span>
                        <span class="text-lg font-extrabold text-indigo-700">{{ $currencySymbol }}{{ number_format($itemTotal, 2) }}</span>
                    </div>
                </div>
            @endif
        @endif
    </div>
@else
    {{-- Inline Add to Cart error for disabled/unavailable state --}}
    @if(session()->has('error') || !empty($cartError))
        <div class="mt-4 flex items-start gap-2.5 p-3.5 bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 rounded-2xl text-rose-700 dark:text-rose-300 text-xs font-semibold shadow-sm">
            <svg class="w-4 h-4 text-rose-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div class="flex-1">
                <span class="font-bold block text-rose-800 dark:text-rose-200 mb-0.5">@label('product.cart_error', 'Could not add item to cart:')</span>
                <span>{{ session('error') ?: $cartError }}</span>
            </div>
        </div>
    @endif
    <div class="mt-8 pt-8 border-t border-slate-100 space-y-3">
        {{-- $outOfStockMessage is resolved reactively in ProductDetails::getOutOfStockMessageProperty()
             and re-evaluated on every variant selection change. --}}
        @if($outOfStockMessage)
            <div class="flex items-center gap-2.5 px-4 py-3 bg-amber-50 border border-amber-200 rounded-2xl">
                <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="text-sm font-bold text-amber-800">{{ $outOfStockMessage }}</span>
            </div>
        @endif
        {{-- Only show the generic disabled button when no custom message is shown --}}
        @if(!$outOfStockMessage)
            <button disabled class="w-full py-3 px-6 bg-slate-100 text-slate-400 font-bold rounded-2xl cursor-not-allowed text-center">
                @label('product.unavailable', 'Currently Unavailable')
            </button>
        @endif
    </div>
@endif
