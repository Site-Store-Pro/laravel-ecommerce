<?php

namespace App\Models;

use App\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\ProductCrossSell;

class Product extends Model
{
    use HasFactory;
    use HasTranslations;

    protected $table = 'products';
    protected $fillable = [
        'active',
        'show_in_results',
        'title',
        'short_description',
        'long_description',
        'bullet_point_1',
        'bullet_point_2',
        'bullet_point_3',
        'bullet_point_4',
        'meta_title',
        'meta_description',
        'seo_slug',
        'download_item',
        'shipping',
        'brand_id',
        'max_qty',
        'checkout_redirect',
        'completion_redirect',
        'completion_redirect_label',
        'standalone_purchase',
        'dependent_variants',
        'hide_inventory_levels',
        'layout_type',
        'reviews_enabled',
        'reviews_rating',
        'featured_item',
        'product_search_index',
        'product_search_index_locked',
        'show_item_total',
        'variant_label',
        'product_video_embed',
        'is_donation_or_bill_pay',
        'allow_custom_amount',
        'custom_amount_min',
        'custom_amount_max',
        'custom_amount_options',
        'inventory_alert_id',
        'show_variant_selector_thumbnail',
        'hide_gallery_thumbnails',
        'lock_mobile_gallery',
        'hide_product_price',
        'quick_shop_active',
        'quick_shop_label',
        'view_details_active',
        'view_details_label',
        'search_results_description',
        'quick_shop_description',
        'show_sku_in_cart',
        'show_variant_in_cart',
        'show_part_number_in_cart',
        'enable_multi_variant_add',
        'multi_variant_layout',
    ];

    /** Fields automatically translated when translations relation is loaded. */
    protected array $translatable = [
        'title',
        'short_description',
        'search_results_description',
        'quick_shop_description',
        'long_description',
        'meta_title',
        'meta_description',
        'quick_shop_label',
        'view_details_label',
    ];

    protected $casts = [
        'active' => 'boolean',
        'show_in_results' => 'boolean',
        'max_qty' => 'integer',
        'checkout_redirect' => 'integer',
        'standalone_purchase' => 'integer',
        'dependent_variants' => 'integer',
        'hide_inventory_levels' => 'integer',
        'layout_type' => 'integer',
        'reviews_enabled' => 'integer',
        'reviews_rating' => 'float',
        'featured_item' => 'integer',
        'product_search_index_locked' => 'boolean',
        'show_item_total' => 'integer',
        'variant_label' => 'string',
        'product_video_embed' => 'string',
        'is_donation_or_bill_pay' => 'boolean',
        'allow_custom_amount' => 'boolean',
        'custom_amount_min' => 'float',
        'custom_amount_max' => 'float',
        'custom_amount_options' => 'string',
        'show_variant_selector_thumbnail' => 'integer',
        'hide_gallery_thumbnails' => 'integer',
        'lock_mobile_gallery' => 'integer',
        'hide_product_price' => 'integer',
        'enable_multi_variant_add' => 'integer',
        'multi_variant_layout' => 'string',
        'inventory_alert_id' => 'integer',
        'quick_shop_active' => 'boolean',
        'quick_shop_label' => 'string',
        'view_details_active' => 'boolean',
        'view_details_label' => 'string',
        'show_sku_in_cart' => 'integer',
        'show_variant_in_cart' => 'integer',
        'show_part_number_in_cart' => 'integer',
    ];

    /**
     * Get product variants organized by Group Name (A-Z) and inner sort_order.
     * Returns a Collection grouped by group name ('' representing ungrouped variants).
     *
     * @return \Illuminate\Support\Collection<string, \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProductVariant>>
     */
    public function groupedVariants(): \Illuminate\Support\Collection
    {
        $variants = $this->variants; // Ordered by sort_order ASC, id ASC
        
        $grouped = $variants->groupBy(function ($variant) {
            return trim((string) ($variant->variant_group_name ?? ''));
        });

        $ungrouped = $grouped->pull('', null);
        $sortedGroups = $grouped->sortKeys(SORT_NATURAL | SORT_FLAG_CASE);

        if ($ungrouped && $ungrouped->isNotEmpty()) {
            return collect(['' => $ungrouped])->merge($sortedGroups);
        }

        return $sortedGroups;
    }

    /**
     * Determine if the variant selector label should be displayed.
     * Returns false if variant_label is explicitly set to 'NONE' (case-insensitive) or empty.
     */
    public function showVariantLabel(): bool
    {
        $label = trim((string) ($this->variant_label ?? ''));
        if ($label === '' || strcasecmp($label, 'NONE') === 0) {
            return false;
        }

        return true;
    }

    /**
     * Get the resolved variant selector label, or null if hidden.
     */
    public function displayVariantLabel(string $default = 'Select Option:'): ?string
    {
        if (!$this->showVariantLabel()) {
            return null;
        }

        return trim((string) $this->variant_label) ?: $default;
    }

    /**
     * Get the display label for the Quick Shop button.
     * Uses the per-product custom label (or translation) if set,
     * otherwise falls back to the dynamic site label.
     */
    public function getQuickShopButtonLabelAttribute(): string
    {
        $custom = trim($this->getTranslated('quick_shop_label') ?: ($this->quick_shop_label ?? ''));
        if ($custom !== '') {
            return $custom;
        }
        return siteLabel('catalog.quick_shop', 'Quick Shop');
    }

    /**
     * Get the display label for the View Details button.
     * Uses the per-product custom label (or translation) if set,
     * otherwise falls back to the dynamic site label.
     */
    public function getViewDetailsButtonLabelAttribute(): string
    {
        $custom = trim((string) ($this->getTranslated('view_details_label') ?: ($this->view_details_label ?? '')));
        if ($custom !== '') {
            return $custom;
        }
        return siteLabel('catalog.view_details', 'View Details');
    }

    /**
     * Scope a query to only include active products.
     */
    public function scopeActive($query)
    {
        return $query->where('products.active', 1);
    }

    /**
     * Scope a query to only include products marked to show in search & catalog results.
     */
    public function scopeShowInResults($query)
    {
        return $query->where('products.show_in_results', 1);
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->rebuildSearchIndex();
        });

        static::saved(fn () => \App\Livewire\ShopCatalog::clearFilterCaches());
        static::deleted(fn () => \App\Livewire\ShopCatalog::clearFilterCaches());
    }

    /**
     * Resolve a raw completion_redirect value (URL or [page:ID] shortcode) to
     * an absolute URL string, or null if blank / unresolvable.
     *
     * This is the single source of truth used by email builders and OrderReview.
     */
    public static function resolveCompletionUrl(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        // [page:ID] or [page:ID label="..."] shortcode
        if (preg_match('/^\[page:(\d+)(?:\s[^\]]*)?\]$/i', $raw, $m)) {
            $page = \App\Models\CmsPage::find((int) $m[1]);
            if ($page && !empty($page->slug)) {
                return url('/' . ltrim($page->slug, '/'));
            }
            return null; // shortcode references a missing page
        }

        // Absolute URL or relative path — return as-is
        return $raw;
    }

    /**
     * Returns the button label for the completion redirect.
     * Falls back to 'View Content' if the DB value is empty.
     */
    public function completionRedirectLabel(): string
    {
        return trim((string) $this->completion_redirect_label) ?: 'View Content';
    }

    public static function stripShortcodesAndHtml(?string $text): string
    {
        if (empty($text)) {
            return '';
        }

        // Strip bracketed shortcodes e.g. [code-embed:12], [plugin:brands-2026], [plugin:live-search-2026]
        $text = preg_replace('/\[[^\]]+\]/', ' ', $text);

        // Strip HTML tags
        $text = strip_tags($text);

        // Normalize whitespace
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    public function rebuildSearchIndex(bool $force = false): string
    {
        if ($this->product_search_index_locked && !$force) {
            return (string) $this->product_search_index;
        }

        $parts = [];

        if (!empty($this->title)) {
            $parts[] = $this->title;
        }
        if (!empty($this->seo_slug)) {
            $parts[] = str_replace(['-', '_'], ' ', $this->seo_slug);
        }
        if (!empty($this->meta_title)) {
            $parts[] = $this->meta_title;
        }
        if (!empty($this->meta_description)) {
            $cleaned = static::stripShortcodesAndHtml($this->meta_description);
            if ($cleaned !== '') $parts[] = $cleaned;
        }
        if (!empty($this->short_description)) {
            $cleaned = static::stripShortcodesAndHtml($this->short_description);
            if ($cleaned !== '') $parts[] = $cleaned;
        }
        if (!empty($this->long_description)) {
            $cleaned = static::stripShortcodesAndHtml($this->long_description);
            if ($cleaned !== '') $parts[] = $cleaned;
        }

        // Keywords for Download & Event items
        if (!empty($this->download_item) || (int)$this->download_item === 1) {
            $parts[] = 'download downloads digital downloadable file files pdf ebook software';
        }
        $fullTextCheck = strtolower($this->title . ' ' . $this->short_description . ' ' . $this->long_description);
        if (str_contains($fullTextCheck, 'event') || str_contains($fullTextCheck, 'ticket') || str_contains($fullTextCheck, 'seminar') || str_contains($fullTextCheck, 'workshop')) {
            $parts[] = 'event events ticket tickets experience seminar workshop admission registration';
        }

        // Brand
        if ($this->brand_id) {
            $brandName = $this->relationLoaded('brand') && $this->brand ? $this->brand->name : Brand::where('id', $this->brand_id)->value('name');
            if ($brandName) {
                $parts[] = $brandName;
            }
        }

        // Categories
        if ($this->relationLoaded('categories') && $this->categories) {
            foreach ($this->categories as $cat) {
                $parts[] = $cat->name;
            }
        }

        // Variants (SKUs, title/name, attributes)
        if ($this->relationLoaded('variants') && $this->variants) {
            foreach ($this->variants as $variant) {
                if (!empty($variant->sku)) {
                    $parts[] = $variant->sku;
                }
                if (!empty($variant->variant_title)) {
                    $parts[] = $variant->variant_title;
                }
                if (!empty($variant->attributes) && is_array($variant->attributes)) {
                    foreach ($variant->attributes as $k => $v) {
                        $parts[] = "{$k}: {$v}";
                    }
                }
            }
        }

        $indexContent = implode(' ', array_filter(array_map('trim', $parts)));
        $this->product_search_index = $indexContent;

        return $indexContent;
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class, 'product_id');
    }

    /**
     * Recalculate and save reviews_rating in the products table if there are approved
     * reviews and the current reviews_rating is 0.0 / uncalculated.
     */
    public function recalculateRatingIfZero(): float
    {
        $approvedQuery = $this->reviews()->where('approved', true);
        $approvedCount = $approvedQuery->count();

        if ($approvedCount >= 1 && ($this->reviews_rating <= 0.0 || $this->reviews_rating == 0)) {
            $avgRating = round((float) $approvedQuery->avg('rating'), 1);
            $this->reviews_rating = $avgRating;
            $this->saveQuietly();
        }

        return (float) $this->reviews_rating;
    }
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id')->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }

    public function primaryThumbnailUrl(): ?string
    {
        foreach ($this->variants as $variant) {
            $img = $variant->images->where('active', 1)->where('search_image', 1)->first();
            if ($img) {
                $url = $img->thumbnailUrl() ?: $img->mainUrl();
                if ($url) {
                    return $url;
                }
            }
        }

        foreach ($this->variants as $variant) {
            $url = $variant->thumbnailImageUrl();
            if ($url) {
                return $url;
            }
        }

        return null;
    }

    /**
     * Extract deduplicated active color swatches from the already eager-loaded variants.
     * Executes entirely in memory with zero extra SQL queries and skips JSON parsing
     * for any variant that has no swatch image configured.
     *
     * @return array{items: array<int, array{label: string, url: string}>, overflow: int, total: int}
     */
    public function getUniqueSwatches(int $limit = 8): array
    {
        $seen = [];
        $items = [];

        foreach ($this->variants as $variant) {
            if (!$variant->hasSwatchImage()) {
                continue;
            }

            $url = $variant->swatchImageUrl();
            if (!$url) {
                continue;
            }

            $label = $variant->getColorAttributeLabel()
                ?: trim((string) ($variant->variant_custom_name ?? ''))
                ?: trim((string) ($variant->sku ?? ''));

            $dedupeKey = $label !== '' ? strtolower($label) : $url;
            if (isset($seen[$dedupeKey])) {
                continue;
            }

            $seen[$dedupeKey] = true;
            $items[] = [
                'label' => $label !== '' ? $label : 'Color',
                'url'   => $url,
            ];
        }

        $total = count($items);
        if ($limit > 0 && $total > $limit) {
            return [
                'items'    => array_slice($items, 0, $limit),
                'overflow' => $total - $limit,
                'total'    => $total,
            ];
        }

        return [
            'items'    => $items,
            'overflow' => 0,
            'total'    => $total,
        ];
    }

    /**
     * Build a lowercase color-name => swatch URL lookup map across this product's variants
     * for O(1) swatch rendering on dependent attribute color buttons (Item View / Quick Shop).
     *
     * @return array<string, string>
     */
    public function getColorSwatchMap(): array
    {
        $map = [];
        foreach ($this->variants as $variant) {
            if (!$variant->hasSwatchImage()) {
                continue;
            }
            $color = $variant->getColorAttributeLabel();
            if ($color === null) {
                continue;
            }
            $key = strtolower($color);
            if (!isset($map[$key])) {
                $url = $variant->swatchImageUrl();
                if ($url) {
                    $map[$key] = $url;
                }
            }
        }
        return $map;
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_categories_assignments', 'product_id', 'category_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(ProductField::class, 'product_id')->orderBy('sort_order')->orderBy('id');
    }

    public function crossSells(): HasMany
    {
        return $this->hasMany(ProductCrossSell::class, 'product_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The out-of-stock alert message assigned to this product.
     * Returns null when no alert is assigned OR when the assigned alert has been deleted
     * (nullOnDelete FK constraint ensures no orphan references).
     */
    public function inventoryAlert(): BelongsTo
    {
        return $this->belongsTo(ProductInventoryAlert::class, 'inventory_alert_id');
    }

    public function getParsedShortDescriptionAttribute(): string
    {
        return \App\Services\ContentParserService::parse($this->short_description ?? '');
    }

    /**
     * Get the short description to display in catalog results and plugin widgets.
     * If search_results_description is set (translated or native), it overrides the default short_description.
     */
    public function getCatalogShortDescriptionAttribute(): string
    {
        $translatedOverride = $this->getTranslated('search_results_description');
        if (!empty(trim(strip_tags($translatedOverride)))) {
            return $translatedOverride;
        }
        if (!empty(trim(strip_tags($this->search_results_description ?? '')))) {
            return (string) $this->search_results_description;
        }
        return (string) ($this->getTranslated('short_description') ?: ($this->short_description ?? ''));
    }

    public function getParsedCatalogDescriptionAttribute(): string
    {
        return \App\Services\ContentParserService::parse($this->catalog_short_description);
    }

    /**
     * Get the short description to display on the Quick Shop modal view.
     * If quick_shop_description is set (translated or native), it overrides the default short_description ONLY on the modal.
     */
    public function getQuickShopShortDescriptionAttribute(): string
    {
        $translatedOverride = $this->getTranslated('quick_shop_description');
        if (!empty(trim(strip_tags($translatedOverride)))) {
            return $translatedOverride;
        }
        if (!empty(trim(strip_tags($this->quick_shop_description ?? '')))) {
            return (string) $this->quick_shop_description;
        }
        return (string) ($this->getTranslated('short_description') ?: ($this->short_description ?? ''));
    }

    public function getParsedQuickShopDescriptionAttribute(): string
    {
        return \App\Services\ContentParserService::parse($this->quick_shop_short_description);
    }

    public function getParsedLongDescriptionAttribute(): string
    {
        return \App\Services\ContentParserService::parse($this->long_description ?? '');
    }

    /**
     * Parse the product video embed field through ContentParserService so that
     * CMS shortcodes (e.g. [code-embed:N]) are expanded AND raw <iframe> HTML
     * is passed through unchanged. Returns an empty string when not set.
     */
    public function getParsedVideoEmbedAttribute(): string
    {
        if (empty($this->product_video_embed)) {
            return '';
        }
        $parsed = \App\Services\ContentParserService::parse($this->product_video_embed);

        // If raw <iframe> was entered without shortcode, wrap it in responsive 16:9 container
        if (str_contains($parsed, '<iframe') && !str_contains($parsed, 'cms-embed-video-wrapper')) {
            $responsiveIframe = \App\Plugins\Support\ShortcodeProcessor::makeVideoSnippetResponsive($parsed);
            return '<div class="cms-embed-video-outer" style="width:100%;max-width:100%;margin:0 auto;display:block;">'
                .   '<div class="cms-embed-video-wrapper" style="position:relative;width:100%;height:0;padding-bottom:56.25%;overflow:hidden;display:block;">'
                .     $responsiveIframe
                .   '</div>'
                . '</div>';
        }

        return $parsed;
    }

    public function getFormattedPriceRange(?int $userType = 1, bool $vatInclusive = false, float $merchantVatRate = 0.0, ?string $currencySymbol = null): array
    {
        $hideZero = \App\Models\CmsSetting::isEnabled('hide_zero_price_variants');
        $variants = $this->relationLoaded('variants') ? $this->variants : $this->variants()->get();

        $prices = collect();
        $isWholesale = ($userType === 2);

        foreach ($variants as $v) {
            if ($isWholesale) {
                $p = (float) ($v->wholesale_price > 0 ? $v->wholesale_price : $v->public_price);
                $fee = (float) ($v->wholesale_variant_fee ?? 0);
            } else {
                $p = (float) ($v->on_sale && (float)$v->sale_price > 0 ? $v->sale_price : $v->public_price);
                $fee = (float) ($v->variant_fee ?? 0);
            }

            $effectivePrice = $p + $fee;

            if ($vatInclusive && $merchantVatRate > 0) {
                $effectivePrice = $effectivePrice * (1 + $merchantVatRate / 100);
            }

            if ($hideZero && $effectivePrice <= 0) {
                continue;
            }

            if ($effectivePrice > 0 || !$hideZero) {
                $prices->push($effectivePrice);
            }
        }

        $symbol = $currencySymbol ?? \App\Services\CurrencyService::symbol();

        if ($prices->isEmpty()) {
            return [
                'has_range'   => false,
                'min'         => 0.00,
                'max'         => 0.00,
                'display'     => 'N/A',
                'is_na'       => true,
            ];
        }

        $min = (float) $prices->min();
        $max = (float) $prices->max();
        $hasRange = ($min < $max);

        if ($hasRange) {
            $display = $symbol . number_format($min, 2) . ' - ' . $symbol . number_format($max, 2);
        } else {
            $display = $symbol . number_format($min, 2);
        }

        return [
            'has_range' => $hasRange,
            'min'       => $min,
            'max'       => $max,
            'display'   => $display,
            'is_na'     => false,
        ];
    }

    public function getPriceRangeAttribute(): string
    {
        return $this->getFormattedPriceRange()['display'];
    }

    /**
     * Check if a product requires selecting options or filling required customization fields
     * before adding to cart (e.g. multiple variants, required custom fields, or donation product).
     */
    public function requiresOptions(): bool
    {
        if ($this->is_donation_or_bill_pay) {
            return true;
        }

        if ($this->variants->count() > 1) {
            return true;
        }

        if ($this->relationLoaded('fields')) {
            if ($this->fields->where('is_required', 1)->isNotEmpty()) {
                return true;
            }
        } else {
            if ($this->fields()->where('is_required', 1)->exists()) {
                return true;
            }
        }

        return false;
    }
}
