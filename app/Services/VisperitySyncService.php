<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\KbArticle;
use App\Models\Product;
use App\Models\VisperitySyncRecord;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Synchronizes SiteStorePro CMS Pages, CMS Posts, and Products directly to Visperity API v4
 * without external web scraping.
 *
 * External IDs are namespaced as `cms-{id}` and `product-{id}` to prevent collisions across tables.
 */
class VisperitySyncService
{
    public const DEFAULT_API_BASE_URL = 'https://api.visperity.com';
    public const REQUEST_TIMEOUT      = 15;

    /**
     * Per-request deferred queue: ['cms:12' => ['type' => 'cms', 'id' => 12, 'action' => 'post'|'patch'|'deactivate'|'delete', 'title' => '...']]
     *
     * @var array<string, array{type: string, id: int, action: string, title?: string}>
     */
    protected array $pendingQueue = [];

    protected bool $terminatingRegistered = false;

    /**
     * Check whether both Dataset API Key and API Secret Key are configured in cms_settings.
     */
    public function isConfigured(): bool
    {
        $datasetKey = trim((string) CmsSetting::get('visperity_dataset_api_key', ''));
        $secretKey  = trim((string) CmsSetting::get('visperity_api_secret_key', ''));

        return $datasetKey !== '' && $secretKey !== '';
    }

    /**
     * Resolve the Visperity API base URL (without trailing slash or /v4 suffix).
     */
    public function getApiBaseUrl(?string $override = null): string
    {
        $base = trim((string) ($override !== null && $override !== '' ? $override : CmsSetting::get('visperity_api_base_url', self::DEFAULT_API_BASE_URL)));
        if ($base === '') {
            $base = self::DEFAULT_API_BASE_URL;
        }

        $base = preg_replace('#/v4/?$#i', '', rtrim($base, '/'));

        return rtrim((string) $base, '/');
    }

    /**
     * Check whether a specific Visperity indexing/patching option is enabled (Default ON).
     */
    public function isOptionEnabled(string $key): bool
    {
        return CmsSetting::isEnabled($key, true);
    }

    /**
     * Test credentials against GET /v4/datasets and confirm the Dataset API Key exists in the account.
     *
     * @return array{success: bool, status_code: int, message: string, dataset_name?: string, record_count?: string}
     */
    public function testConnection(?string $secretKey = null, ?string $datasetKey = null, ?string $baseUrl = null): array
    {
        $resolvedSecret  = trim((string) ($secretKey !== null ? $secretKey : CmsSetting::get('visperity_api_secret_key', '')));
        $resolvedDataset = trim((string) ($datasetKey !== null ? $datasetKey : CmsSetting::get('visperity_dataset_api_key', '')));

        if ($resolvedSecret === '' || $resolvedDataset === '') {
            return [
                'success'     => false,
                'status_code' => 0,
                'message'     => 'Please enter both your Dataset API Key and API Secret Key.',
            ];
        }

        $url = $this->getApiBaseUrl($baseUrl) . '/v4/datasets';

        try {
            $response = Http::timeout(self::REQUEST_TIMEOUT)
                ->acceptJson()
                ->withHeaders([
                    'accountid' => $resolvedSecret,
                ])
                ->get($url);
        } catch (\Throwable $e) {
            return [
                'success'     => false,
                'status_code' => 0,
                'message'     => 'Connection error: ' . $e->getMessage(),
            ];
        }

        $status  = $response->status();
        $decoded = $response->json();

        if (!$response->successful()) {
            $errorMsg = is_array($decoded)
                ? ($decoded['api-error'] ?? $decoded['error'] ?? $decoded['message'] ?? "Visperity API returned HTTP {$status}.")
                : "Visperity API returned HTTP {$status}.";

            return [
                'success'     => false,
                'status_code' => $status,
                'message'     => (string) $errorMsg,
            ];
        }

        $datasets = is_array($decoded) ? $decoded : [];
        foreach ($datasets as $ds) {
            if (is_array($ds) && isset($ds['api-key']) && hash_equals((string) $ds['api-key'], $resolvedDataset)) {
                $name  = (string) ($ds['dataset-name'] ?? 'Dataset');
                $count = (string) ($ds['dataset-urls'] ?? '0');

                return [
                    'success'      => true,
                    'status_code'  => $status,
                    'dataset_name' => $name,
                    'record_count' => $count,
                    'message'      => "Connected to dataset \"{$name}\" ({$count} indexed records).",
                ];
            }
        }

        return [
            'success'     => false,
            'status_code' => $status,
            'message'     => 'API Secret Key authenticated, but the Dataset API Key was not found in this account.',
        ];
    }

    /**
     * Queue a CMS page/post for deferred sync at the end of the request.
     */
    public function queueCmsPage(CmsPage $page, string $action = 'auto'): void
    {
        if (!$this->isConfigured() || !$page->id) {
            return;
        }

        if (!$this->isCmsPageEligible($page)) {
            return;
        }

        $this->enqueue('cms', (int) $page->id, $action);
    }

    /**
     * Queue a Product for deferred sync at the end of the request.
     * Deferring ensures variant prices, sale prices, and SKUs saved in the same request are included.
     */
    public function queueProduct(Product $product, string $action = 'auto'): void
    {
        if (!$this->isConfigured() || !$product->id) {
            return;
        }

        if (!$this->isProductEligible($product)) {
            return;
        }

        $this->enqueue('product', (int) $product->id, $action);
    }

    /**
     * Queue a Product by ID (used when a ProductVariant price/SKU is saved).
     */
    public function queueProductById(int $productId, string $action = 'patch'): void
    {
        if (!$this->isConfigured() || $productId <= 0) {
            return;
        }

        $this->enqueue('product', $productId, $action);
    }

    /**
     * Queue an individual Knowledge Base article for deferred sync at the end of the request.
     */
    public function queueKbArticle(KbArticle $article, string $action = 'auto'): void
    {
        if (!$this->isConfigured() || !$article->id) {
            return;
        }

        if (!$this->isKbArticleEligible($article)) {
            return;
        }

        $this->enqueue('kb', (int) $article->id, $action);
    }

    /**
     * Queue a Brand for deferred sync at the end of the request.
     */
    public function queueBrand(Brand $brand, string $action = 'auto'): void
    {
        if (!$this->isConfigured() || !$brand->id) {
            return;
        }

        if (!$this->isBrandEligible($brand)) {
            return;
        }

        $this->enqueue('brand', (int) $brand->id, $action);
    }

    /**
     * Queue a Product Category / Subcategory for deferred sync at the end of the request.
     */
    public function queueCategory(Category $category, string $action = 'auto'): void
    {
        if (!$this->isConfigured() || !$category->id) {
            return;
        }

        if (!$this->isCategoryEligible($category)) {
            return;
        }

        $this->enqueue('category', (int) $category->id, $action);
    }

    /**
     * Queue a remote deactivation (PATCH is_active = 0) when a CMS page, product, or KB article is set to inactive.
     */
    public function queueDeactivate(string $type, int $id, string $title = ''): void
    {
        if (!$this->isConfigured() || $id <= 0) {
            return;
        }

        $this->enqueue($type, $id, 'deactivate', $title);
    }

    /**
     * Queue a remote deletion (DELETE /v4/datasets/{key}/{external-id}) when a CMS page, product, or KB article is deleted.
     */
    public function queueDelete(string $type, int $id, string $title = ''): void
    {
        if (!$this->isConfigured() || $id <= 0) {
            return;
        }

        $this->enqueue($type, $id, 'delete', $title);
    }

    /**
     * Add an item to the per-request queue and register the terminating callback once.
     */
    protected function enqueue(string $type, int $id, string $action, string $title = ''): void
    {
        $key = "{$type}:{$id}";

        if (isset($this->pendingQueue[$key])) {
            $existingAction = $this->pendingQueue[$key]['action'];
            // 'delete' always wins over any earlier action in the same request.
            if ($existingAction === 'delete' && $action !== 'delete') {
                return;
            }
            // Preserve 'post' over routine 'patch'/'auto' updates in the same request, unless deactivated or deleted.
            if ($existingAction === 'post' && !in_array($action, ['deactivate', 'delete'], true)) {
                return;
            }
        }

        $this->pendingQueue[$key] = [
            'type'   => $type,
            'id'     => $id,
            'action' => $action,
            'title'  => $title,
        ];

        if (!$this->terminatingRegistered) {
            $this->terminatingRegistered = true;
            app()->terminating(function () {
                $this->flushPending();
            });
        }
    }

    /**
     * Flush all queued items immediately (invoked automatically on app terminating, or manually in tests/CLI).
     */
    public function flushPending(): void
    {
        if (empty($this->pendingQueue) || !$this->isConfigured()) {
            $this->pendingQueue = [];
            return;
        }

        $batch = $this->pendingQueue;
        $this->pendingQueue = [];

        foreach ($batch as $item) {
            try {
                if ($item['action'] === 'delete') {
                    $this->deleteRemoteRecord($item['type'], (int) $item['id'], (string) ($item['title'] ?? ''));
                    continue;
                }

                if ($item['action'] === 'deactivate') {
                    $this->deactivateRemoteRecord($item['type'], (int) $item['id'], (string) ($item['title'] ?? ''));
                    continue;
                }

                if ($item['type'] === 'cms') {
                    $page = CmsPage::with(['categories'])->find($item['id']);
                    if ($page) {
                        $this->syncCmsPage($page, $item['action']);
                    }
                } elseif ($item['type'] === 'product') {
                    $product = Product::with(['variants.images', 'categories', 'brand'])->find($item['id']);
                    if ($product) {
                        $this->syncProduct($product, $item['action']);
                    }
                } elseif ($item['type'] === 'kb') {
                    $article = KbArticle::with(['category'])->find($item['id']);
                    if ($article) {
                        $this->syncKbArticle($article, $item['action']);
                    }
                } elseif ($item['type'] === 'brand') {
                    $brand = Brand::find($item['id']);
                    if ($brand) {
                        $this->syncBrand($brand, $item['action']);
                    }
                } elseif ($item['type'] === 'category') {
                    $category = Category::with(['parent'])->find($item['id']);
                    if ($category) {
                        $this->syncCategory($category, $item['action']);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("[VisperitySync] Deferred sync failed for {$item['type']}:{$item['id']}: " . $e->getMessage());
            }
        }
    }

    /**
     * Determine whether a CMS Page or Post is eligible to be indexed or patched in Visperity.
     *
     * Automatically excludes inactive, search-excluded, access-code gated,
     * product-purchase gated, or expired pages.
     */
    public function isCmsPageEligible(CmsPage $page): bool
    {
        if (!$page->is_active) {
            return false;
        }

        if ($page->exclude_from_search) {
            return false;
        }

        // Gated by access code
        if ($page->requires_code && !empty($page->access_code)) {
            return false;
        }

        // Gated by required product purchase
        if (!empty($page->required_product_id)) {
            return false;
        }

        // Expired page
        if ($page->expires_at && $page->expires_at->isPast()) {
            return false;
        }

        if (trim((string) $page->slug) === '') {
            return false;
        }

        return true;
    }

    /**
     * Determine whether a Product is eligible to be indexed or patched in Visperity.
     *
     * Automatically excludes inactive products or products hidden from search results.
     */
    public function isProductEligible(Product $product): bool
    {
        if (!$product->active) {
            return false;
        }

        if (!$product->show_in_results) {
            return false;
        }

        if (trim((string) $product->seo_slug) === '') {
            return false;
        }

        return true;
    }

    /**
     * Determine whether an individual Knowledge Base article is eligible to be indexed or patched.
     *
     * Excludes inactive articles or articles without a valid seo_link.
     */
    public function isKbArticleEligible(KbArticle $article): bool
    {
        if ((int) $article->article_active !== 1) {
            return false;
        }

        if (trim((string) $article->seo_link) === '') {
            return false;
        }

        return true;
    }

    /**
     * Determine whether a Brand is eligible to be indexed or patched in Visperity.
     *
     * Only active brands set to "Visible in Menus & Shop Filters" (`is_visible_in_menu = true`)
     * with a valid slug are eligible.
     */
    public function isBrandEligible(Brand $brand): bool
    {
        if (!$brand->is_visible_in_menu) {
            return false;
        }

        if (trim((string) $brand->slug) === '') {
            return false;
        }

        return true;
    }

    /**
     * Determine whether a Product Category or Subcategory is eligible to be indexed or patched.
     *
     * Only active categories/subcategories set to "Show in Public Nav Menu" (`is_visible_in_menu = true`)
     * with a valid slug are eligible.
     */
    public function isCategoryEligible(Category $category): bool
    {
        if (!$category->is_visible_in_menu) {
            return false;
        }

        if (trim((string) $category->slug) === '') {
            return false;
        }

        return true;
    }

    /**
     * Build the Visperity v4 payload for a Brand (/brands/{slug}).
     *
     * Intentionally omits `content` and `search_excerpt` so Visperity's API scraper fetches the
     * live dynamic brand page (including displayed products and current pricing).
     */
    public function buildBrandPayload(Brand $brand): ?array
    {
        $slug = ltrim(trim((string) $brand->slug), '/');
        if ($slug === '') {
            return null;
        }

        $url   = url('/brands/' . $slug);
        $title = $this->cleanTitle((string) $brand->name);

        $payload = [
            'resource_url'  => $url,
            'title'         => $title,
            'external_id'   => 'brand-' . $brand->id,
            'language_code' => $this->resolveDefaultLanguageCode(),
            'is_active'     => 1,
            'category_tag'  => 'Brand',
        ];

        $image = $this->normalizeAbsoluteImageUrl($this->resolveBrandImageUrl($brand));
        if ($image !== null) {
            $payload['featured_image'] = $image;
        }

        return $payload;
    }

    /**
     * Build the Visperity v4 payload for a Product Category or Subcategory (/section/{slug}).
     *
     * Intentionally omits `content` and `search_excerpt` so Visperity's API scraper fetches the
     * live dynamic category page (including displayed products and current pricing).
     */
    public function buildCategoryPayload(Category $category): ?array
    {
        $slug = ltrim(trim((string) $category->slug), '/');
        if ($slug === '') {
            return null;
        }

        $url   = url('/section/' . $slug);
        $title = $this->cleanTitle((string) $category->name);

        $payload = [
            'resource_url'  => $url,
            'title'         => $title,
            'external_id'   => 'category-' . $category->id,
            'language_code' => $this->resolveDefaultLanguageCode(),
            'is_active'     => 1,
            'category_tag'  => 'Category',
        ];

        $image = $this->normalizeAbsoluteImageUrl($this->resolveCategoryImageUrl($category));
        if ($image !== null) {
            $payload['featured_image'] = $image;
        }

        return $payload;
    }

    /**
     * Build the Visperity v4 payload for an individual Knowledge Base article (/kb/{seo_link}).
     */
    public function buildKbArticlePayload(KbArticle $article): ?array
    {
        $slug = ltrim(trim((string) $article->seo_link), '/');
        if ($slug === '') {
            return null;
        }

        $article->loadMissing('category');
        $kbCatName = ($article->category && !empty($article->category->name))
            ? trim((string) $article->category->name)
            : null;

        $url          = url('/kb/' . $slug);
        $title        = $this->cleanTitle((string) $article->title);
        $bodyContent  = CmsPage::stripShortcodesAndHtml($article->article_content);
        $metaDesc     = CmsPage::stripShortcodesAndHtml($article->meta_description);
        $excerpt      = $this->buildSearchExcerpt($metaDesc, $bodyContent, $title, 'kb', $kbCatName);

        // Guarantee non-empty content so Visperity API never falls back to URL scraping.
        $content = $bodyContent !== '' ? $bodyContent : ($metaDesc !== '' ? $metaDesc : $excerpt);

        $payload = [
            'resource_url'   => $url,
            'title'          => $title,
            'content'        => $content,
            'search_excerpt' => $excerpt,
            'external_id'    => 'kb-' . $article->id,
            'language_code'  => $this->resolveDefaultLanguageCode(),
            'is_active'      => 1,
            'category_tag'   => 'KB Article',
        ];

        return $payload;
    }

    /**
     * Build the Visperity v4 payload for a CMS Page or Post (zero scraping).
     */
    public function buildCmsPagePayload(CmsPage $page): ?array
    {
        $slug = ltrim(trim((string) $page->slug), '/');
        if ($slug === '') {
            return null;
        }

        $url   = $slug === 'home' ? url('/') : url('/' . $slug);
        $title = $this->cleanTitle((string) ($page->meta_title ?: $page->title));

        $contentParts = array_filter([
            CmsPage::stripShortcodesAndHtml($page->content),
            CmsPage::stripShortcodesAndHtml($page->left_col),
            CmsPage::stripShortcodesAndHtml($page->right_col),
        ], fn ($part) => $part !== '');

        $bodyContent = trim(implode("\n\n", $contentParts));
        $metaDesc    = CmsPage::stripShortcodesAndHtml($page->meta_description);
        $excerpt     = $this->buildSearchExcerpt($metaDesc, $bodyContent, $title, 'cms');

        // Guarantee non-empty content so Visperity API never falls back to URL scraping.
        $content = $bodyContent !== '' ? $bodyContent : ($metaDesc !== '' ? $metaDesc : $excerpt);

        $payload = [
            'resource_url'   => $url,
            'title'          => $title,
            'content'        => $content,
            'search_excerpt' => $excerpt,
            'external_id'    => 'cms-' . $page->id,
            'language_code'  => $this->resolveDefaultLanguageCode(),
            'is_active'      => 1,
            'category_tag'   => 'Site Page',
        ];

        $featuredImage = $this->normalizeAbsoluteImageUrl($page->featuredImageUrl());
        if ($featuredImage !== null) {
            $payload['featured_image'] = $featuredImage;
        }

        return $payload;
    }

    /**
     * Build the Visperity v4 payload for a Product (zero scraping, includes current pricing & SKUs).
     */
    public function buildProductPayload(Product $product): ?array
    {
        $slug = ltrim(trim((string) $product->seo_slug), '/');
        if ($slug === '') {
            return null;
        }

        $product->loadMissing(['variants.images', 'categories', 'brand']);

        $url   = url('/items/' . $slug);
        $title = $this->cleanTitle((string) ($product->meta_title ?: $product->title));

        $proseParts = [];
        foreach ([$product->short_description, $product->long_description] as $field) {
            $cleaned = Product::stripShortcodesAndHtml($field);
            if ($cleaned !== '') {
                $proseParts[] = $cleaned;
            }
        }

        foreach (['bullet_point_1', 'bullet_point_2', 'bullet_point_3', 'bullet_point_4'] as $bulletCol) {
            $cleaned = Product::stripShortcodesAndHtml($product->{$bulletCol} ?? null);
            if ($cleaned !== '') {
                $proseParts[] = $cleaned;
            }
        }

        $contentParts = $proseParts;
        if ($product->brand && !empty($product->brand->name)) {
            $contentParts[] = 'Brand: ' . trim((string) $product->brand->name);
        }

        $proseBody     = trim(implode("\n\n", $proseParts));
        $preferredDesc = Product::stripShortcodesAndHtml(
            $product->meta_description
                ?: ($product->search_results_description ?: $product->short_description)
        );
        $excerpt = $this->buildSearchExcerpt($preferredDesc, $proseBody, $title, 'product');

        // Resolve current effective product pricing (sale price, public price, variant fee, or range).
        $resolvedPrice = null;
        if ((int) ($product->hide_product_price ?? 0) !== 1) {
            $priceInfo = $product->getFormattedPriceRange();
            if (empty($priceInfo['is_na']) && !empty($priceInfo['display']) && $priceInfo['display'] !== 'N/A') {
                $resolvedPrice = mb_substr(trim((string) $priceInfo['display']), 0, 50);
            }
        }

        $content = trim(implode("\n\n", $contentParts));
        if ($content === '') {
            $content = $preferredDesc !== '' ? $preferredDesc : $excerpt;
        }

        // Automatically append formatted Price: $... into content before Visperity embeds it
        if ($resolvedPrice !== null) {
            $content = $this->appendPriceToContent($content, $resolvedPrice);
        }

        $payload = [
            'resource_url'   => $url,
            'title'          => $title,
            'content'        => $content,
            'search_excerpt' => $excerpt,
            'external_id'    => 'product-' . $product->id,
            'language_code'  => $this->resolveDefaultLanguageCode(),
            'is_active'      => 1,
        ];

        if ($resolvedPrice !== null) {
            $payload['price'] = $resolvedPrice;
        }

        // Variant SKUs for exact SKU lookup in Visperity Live Search.
        $skus = $product->variants
            ->pluck('sku')
            ->map(fn ($sku) => trim((string) $sku))
            ->filter(fn ($sku) => $sku !== '')
            ->unique()
            ->values()
            ->implode(', ');

        if ($skus !== '') {
            $payload['product_skus'] = $skus;
        }

        $thumb = $this->normalizeAbsoluteImageUrl($product->primaryThumbnailUrl());
        if ($thumb !== null) {
            $payload['featured_image'] = $thumb;
        }

        $payload['category_tag'] = 'Product';

        return $payload;
    }

    /**
     * Sync a single CMS Page or Post to Visperity API v4.
     *
     * @return array{success: bool, skipped?: bool, method?: string, status_code?: int, message: string}
     */
    public function syncCmsPage(CmsPage $page, string $action = 'auto', bool $ignoreOptionToggles = false): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'skipped' => true, 'message' => 'Visperity API credentials are not configured.'];
        }

        if (!$this->isCmsPageEligible($page)) {
            return ['success' => false, 'skipped' => true, 'message' => 'CMS page is inactive, gated, expired, or excluded from search.'];
        }

        $isPost    = ((int) $page->page_type === 2);
        $indexOpt  = $isPost ? 'visperity_index_new_posts' : 'visperity_index_new_pages';
        $patchOpt  = $isPost ? 'visperity_patch_posts'     : 'visperity_patch_pages';

        $syncRecord = $this->findSyncRecord('cms', (int) $page->id);
        $isIndexed  = (bool) ($syncRecord && $syncRecord->indexed_at);

        $resolvedAction = $this->resolveAction($action, $isIndexed);

        if (!$ignoreOptionToggles) {
            if ($resolvedAction === 'post' && !$this->isOptionEnabled($indexOpt)) {
                return ['success' => false, 'skipped' => true, 'message' => "Option {$indexOpt} is disabled."];
            }
            if ($resolvedAction === 'patch' && !$this->isOptionEnabled($patchOpt)) {
                return ['success' => false, 'skipped' => true, 'message' => "Option {$patchOpt} is disabled."];
            }
        }

        $payload = $this->buildCmsPagePayload($page);
        if (!$payload) {
            return ['success' => false, 'skipped' => true, 'message' => 'CMS page has no indexable URL or content.'];
        }

        // On PATCH, explicitly send null if the featured image was removed so Visperity clears stale thumbnails.
        if ($resolvedAction === 'patch' && !array_key_exists('featured_image', $payload)) {
            $payload['featured_image'] = null;
        }

        return $this->dispatchSync(
            entityType: 'cms',
            entityId: (int) $page->id,
            externalId: 'cms-' . $page->id,
            payload: $payload,
            action: $resolvedAction,
            allowPostFallback: $ignoreOptionToggles || $this->isOptionEnabled($indexOpt)
        );
    }

    /**
     * Sync a single Product to Visperity API v4.
     *
     * @return array{success: bool, skipped?: bool, method?: string, status_code?: int, message: string}
     */
    public function syncProduct(Product $product, string $action = 'auto', bool $ignoreOptionToggles = false): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'skipped' => true, 'message' => 'Visperity API credentials are not configured.'];
        }

        if (!$this->isProductEligible($product)) {
            return ['success' => false, 'skipped' => true, 'message' => 'Product is inactive or excluded from search results.'];
        }

        $syncRecord     = $this->findSyncRecord('product', (int) $product->id);
        $isIndexed      = (bool) ($syncRecord && $syncRecord->indexed_at);
        $resolvedAction = $this->resolveAction($action, $isIndexed);

        if (!$ignoreOptionToggles) {
            if ($resolvedAction === 'post' && !$this->isOptionEnabled('visperity_index_new_products')) {
                return ['success' => false, 'skipped' => true, 'message' => 'Option visperity_index_new_products is disabled.'];
            }
            if ($resolvedAction === 'patch' && !$this->isOptionEnabled('visperity_patch_products')) {
                return ['success' => false, 'skipped' => true, 'message' => 'Option visperity_patch_products is disabled.'];
            }
        }

        $payload = $this->buildProductPayload($product);
        if (!$payload) {
            return ['success' => false, 'skipped' => true, 'message' => 'Product has no indexable URL or content.'];
        }

        // On PATCH, explicitly send null if the product thumbnail was removed so Visperity clears stale thumbnails.
        if ($resolvedAction === 'patch' && !array_key_exists('featured_image', $payload)) {
            $payload['featured_image'] = null;
        }

        return $this->dispatchSync(
            entityType: 'product',
            entityId: (int) $product->id,
            externalId: 'product-' . $product->id,
            payload: $payload,
            action: $resolvedAction,
            allowPostFallback: $ignoreOptionToggles || $this->isOptionEnabled('visperity_index_new_products')
        );
    }

    /**
     * Sync an individual Knowledge Base article (/kb/{seo_link}) to Visperity API v4.
     *
     * @return array{success: bool, skipped?: bool, method?: string, status_code?: int, message: string}
     */
    public function syncKbArticle(KbArticle $article, string $action = 'auto', bool $ignoreOptionToggles = false): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'skipped' => true, 'message' => 'Visperity API credentials are not configured.'];
        }

        if (!$this->isKbArticleEligible($article)) {
            return ['success' => false, 'skipped' => true, 'message' => 'KB article is inactive or missing seo_link.'];
        }

        $syncRecord     = $this->findSyncRecord('kb', (int) $article->id);
        $isIndexed      = (bool) ($syncRecord && $syncRecord->indexed_at);
        $resolvedAction = $this->resolveAction($action, $isIndexed);

        if (!$ignoreOptionToggles) {
            if ($resolvedAction === 'post' && !$this->isOptionEnabled('visperity_index_new_kb_articles')) {
                return ['success' => false, 'skipped' => true, 'message' => 'Option visperity_index_new_kb_articles is disabled.'];
            }
            if ($resolvedAction === 'patch' && !$this->isOptionEnabled('visperity_patch_kb_articles')) {
                return ['success' => false, 'skipped' => true, 'message' => 'Option visperity_patch_kb_articles is disabled.'];
            }
        }

        $payload = $this->buildKbArticlePayload($article);
        if (!$payload) {
            return ['success' => false, 'skipped' => true, 'message' => 'KB article has no indexable URL or content.'];
        }

        return $this->dispatchSync(
            entityType: 'kb',
            entityId: (int) $article->id,
            externalId: 'kb-' . $article->id,
            payload: $payload,
            action: $resolvedAction,
            allowPostFallback: $ignoreOptionToggles || $this->isOptionEnabled('visperity_index_new_kb_articles')
        );
    }

    /**
     * Sync a single Brand (/brands/{slug}) to Visperity API v4.
     *
     * @return array{success: bool, skipped?: bool, method?: string, status_code?: int, message: string}
     */
    public function syncBrand(Brand $brand, string $action = 'auto', bool $ignoreOptionToggles = false): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'skipped' => true, 'message' => 'Visperity API credentials are not configured.'];
        }

        if (!$this->isBrandEligible($brand)) {
            return ['success' => false, 'skipped' => true, 'message' => 'Brand is hidden from menus & shop filters or missing slug.'];
        }

        $syncRecord     = $this->findSyncRecord('brand', (int) $brand->id);
        $isIndexed      = (bool) ($syncRecord && $syncRecord->indexed_at);
        $resolvedAction = $this->resolveAction($action, $isIndexed);

        if (!$ignoreOptionToggles) {
            if ($resolvedAction === 'post' && !$this->isOptionEnabled('visperity_index_new_brands')) {
                return ['success' => false, 'skipped' => true, 'message' => 'Option visperity_index_new_brands is disabled.'];
            }
            if ($resolvedAction === 'patch' && !$this->isOptionEnabled('visperity_patch_brands')) {
                return ['success' => false, 'skipped' => true, 'message' => 'Option visperity_patch_brands is disabled.'];
            }
        }

        $payload = $this->buildBrandPayload($brand);
        if (!$payload) {
            return ['success' => false, 'skipped' => true, 'message' => 'Brand has no indexable URL or content.'];
        }

        if ($resolvedAction === 'patch') {
            $payload['rescrape'] = true;
            if (!array_key_exists('featured_image', $payload)) {
                $payload['featured_image'] = null;
            }
        }

        return $this->dispatchSync(
            entityType: 'brand',
            entityId: (int) $brand->id,
            externalId: 'brand-' . $brand->id,
            payload: $payload,
            action: $resolvedAction,
            allowPostFallback: $ignoreOptionToggles || $this->isOptionEnabled('visperity_index_new_brands')
        );
    }

    /**
     * Sync a single Product Category or Subcategory (/section/{slug}) to Visperity API v4.
     *
     * @return array{success: bool, skipped?: bool, method?: string, status_code?: int, message: string}
     */
    public function syncCategory(Category $category, string $action = 'auto', bool $ignoreOptionToggles = false): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'skipped' => true, 'message' => 'Visperity API credentials are not configured.'];
        }

        if (!$this->isCategoryEligible($category)) {
            return ['success' => false, 'skipped' => true, 'message' => 'Category is hidden from public nav menu or missing slug.'];
        }

        $syncRecord     = $this->findSyncRecord('category', (int) $category->id);
        $isIndexed      = (bool) ($syncRecord && $syncRecord->indexed_at);
        $resolvedAction = $this->resolveAction($action, $isIndexed);

        if (!$ignoreOptionToggles) {
            if ($resolvedAction === 'post' && !$this->isOptionEnabled('visperity_index_new_categories')) {
                return ['success' => false, 'skipped' => true, 'message' => 'Option visperity_index_new_categories is disabled.'];
            }
            if ($resolvedAction === 'patch' && !$this->isOptionEnabled('visperity_patch_categories')) {
                return ['success' => false, 'skipped' => true, 'message' => 'Option visperity_patch_categories is disabled.'];
            }
        }

        $payload = $this->buildCategoryPayload($category);
        if (!$payload) {
            return ['success' => false, 'skipped' => true, 'message' => 'Category has no indexable URL or content.'];
        }

        if ($resolvedAction === 'patch') {
            $payload['rescrape'] = true;
            if (!array_key_exists('featured_image', $payload)) {
                $payload['featured_image'] = null;
            }
        }

        return $this->dispatchSync(
            entityType: 'category',
            entityId: (int) $category->id,
            externalId: 'category-' . $category->id,
            payload: $payload,
            action: $resolvedAction,
            allowPostFallback: $ignoreOptionToggles || $this->isOptionEnabled('visperity_index_new_categories')
        );
    }

    /**
     * Mark an existing record as inactive on Visperity (PATCH is_active = 0).
     *
     * @return array{success: bool, skipped?: bool, method?: string, status_code?: int, message: string}
     */
    public function deactivateRemoteRecord(string $entityType, int $entityId, string $title = ''): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'skipped' => true, 'message' => 'Visperity API credentials are not configured.'];
        }

        $externalId = $this->resolveExternalId($entityType, $entityId);
        if ($externalId === null) {
            return ['success' => false, 'skipped' => true, 'message' => 'Unknown Visperity entity type.'];
        }

        $datasetKey = trim((string) CmsSetting::get('visperity_dataset_api_key', ''));
        $secretKey  = trim((string) CmsSetting::get('visperity_api_secret_key', ''));
        $baseUrl    = $this->getApiBaseUrl();

        $result = $this->sendRequest(
            'PATCH',
            "{$baseUrl}/v4/datasets/" . rawurlencode($datasetKey) . '/' . rawurlencode($externalId),
            $secretKey,
            ['is_active' => 0]
        );

        $existing   = $this->findSyncRecord($entityType, $entityId);
        $aiRecordId = $this->extractAiRecordId($result['data']) ?: $existing?->ai_record_id;
        $cleanTitle = $title !== '' ? $this->cleanTitle($title) : ($existing?->title ?: $externalId);
        $message    = $result['success']
            ? 'Marked inactive via PATCH /v4/datasets/{dataset-api-key}/{external-id}'
            : ($result['error'] ?: "HTTP {$result['status_code']}");

        $this->saveSyncRecord(
            entityType: $entityType,
            entityId: $entityId,
            externalId: $externalId,
            title: $cleanTitle,
            method: 'PATCH',
            statusCode: $result['status_code'],
            success: $result['success'],
            aiRecordId: $aiRecordId,
            error: $result['success'] ? null : $message
        );

        return [
            'success'      => $result['success'],
            'method'       => 'PATCH',
            'status_code'  => $result['status_code'],
            'message'      => $message,
            'ai_record_id' => $aiRecordId,
        ];
    }

    /**
     * Delete a record from the connected Visperity dataset (DELETE /v4/datasets/{key}/{external-id}).
     *
     * @return array{success: bool, skipped?: bool, method?: string, status_code?: int, message: string}
     */
    public function deleteRemoteRecord(string $entityType, int $entityId, string $title = ''): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'skipped' => true, 'message' => 'Visperity API credentials are not configured.'];
        }

        $externalId = $this->resolveExternalId($entityType, $entityId);
        if ($externalId === null) {
            return ['success' => false, 'skipped' => true, 'message' => 'Unknown Visperity entity type.'];
        }

        $datasetKey = trim((string) CmsSetting::get('visperity_dataset_api_key', ''));
        $secretKey  = trim((string) CmsSetting::get('visperity_api_secret_key', ''));
        $baseUrl    = $this->getApiBaseUrl();

        $result = $this->sendRequest(
            'DELETE',
            "{$baseUrl}/v4/datasets/" . rawurlencode($datasetKey) . '/' . rawurlencode($externalId),
            $secretKey,
            []
        );

        // Treat HTTP 404 ("already deleted / not found") as clean deletion success.
        $isSuccess  = $result['success'] || $result['status_code'] === 404;
        $existing   = $this->findSyncRecord($entityType, $entityId);
        $aiRecordId = $this->extractAiRecordId($result['data']) ?: $existing?->ai_record_id;
        $cleanTitle = $title !== '' ? $this->cleanTitle($title) : ($existing?->title ?: $externalId);
        $message    = $isSuccess
            ? 'Deleted via DELETE /v4/datasets/{dataset-api-key}/{external-id}'
            : ($result['error'] ?: "HTTP {$result['status_code']}");

        try {
            if (Schema::hasTable('visperity_sync_records')) {
                VisperitySyncRecord::updateOrCreate(
                    [
                        'entity_type' => $entityType,
                        'entity_id'   => $entityId,
                    ],
                    [
                        'external_id'    => $externalId,
                        'ai_record_id'   => $aiRecordId,
                        'title'          => mb_substr($cleanTitle, 0, 255),
                        'last_method'    => 'DELETE',
                        'last_status'    => $result['status_code'],
                        'last_success'   => $isSuccess,
                        'last_error'     => $isSuccess ? null : $message,
                        'indexed_at'     => null,
                        'last_synced_at' => now(),
                    ]
                );
            }
        } catch (\Throwable $e) {
            Log::warning('[VisperitySync] Unable to persist delete sync record: ' . $e->getMessage());
        }

        return [
            'success'      => $isSuccess,
            'method'       => 'DELETE',
            'status_code'  => $result['status_code'],
            'message'      => $message,
            'ai_record_id' => $aiRecordId,
        ];
    }

    protected function resolveExternalId(string $entityType, int $entityId): ?string
    {
        return match ($entityType) {
            'cms'      => 'cms-' . $entityId,
            'product'  => 'product-' . $entityId,
            'kb'       => 'kb-' . $entityId,
            'brand'    => 'brand-' . $entityId,
            'category' => 'category-' . $entityId,
            default    => null,
        };
    }

    /**
     * Count all currently eligible CMS Pages, CMS Posts, Products, Brands, Categories, and KB Articles.
     *
     * @return array{pages: int, posts: int, products: int, brands: int, categories: int, kb_articles: int, total: int}
     */
    public function getEligibleContentCounts(): array
    {
        $pages = 0;
        $posts = 0;
        $products = 0;
        $brands = 0;
        $categories = 0;
        $kbArticles = 0;

        foreach (CmsPage::all() as $page) {
            if (!$this->isCmsPageEligible($page)) {
                continue;
            }
            if ((int) $page->page_type === 2) {
                $posts++;
            } else {
                $pages++;
            }
        }

        foreach (Product::all() as $product) {
            if ($this->isProductEligible($product)) {
                $products++;
            }
        }

        foreach (Brand::all() as $brand) {
            if ($this->isBrandEligible($brand)) {
                $brands++;
            }
        }

        foreach (Category::all() as $category) {
            if ($this->isCategoryEligible($category)) {
                $categories++;
            }
        }

        foreach (KbArticle::all() as $article) {
            if ($this->isKbArticleEligible($article)) {
                $kbArticles++;
            }
        }

        return [
            'pages'       => $pages,
            'posts'       => $posts,
            'products'    => $products,
            'brands'      => $brands,
            'categories'  => $categories,
            'kb_articles' => $kbArticles,
            'total'       => $pages + $posts + $products + $brands + $categories + $kbArticles,
        ];
    }

    /**
     * Delete all existing records from the configured Visperity dataset and clear local sync tracking.
     *
     * @return array{success: bool, deleted: int, failed: int, errors: array<int, string>}
     */
    public function clearRemoteDatasetRecords(?string $secretKey = null, ?string $datasetKey = null, ?string $baseUrl = null): array
    {
        $resolvedSecret  = trim((string) ($secretKey !== null ? $secretKey : CmsSetting::get('visperity_api_secret_key', '')));
        $resolvedDataset = trim((string) ($datasetKey !== null ? $datasetKey : CmsSetting::get('visperity_dataset_api_key', '')));

        if ($resolvedSecret === '' || $resolvedDataset === '') {
            return [
                'success' => false,
                'deleted' => 0,
                'failed'  => 0,
                'errors'  => ['Visperity API credentials are not configured.'],
            ];
        }

        $apiBase = $this->getApiBaseUrl($baseUrl);
        $listUrl = "{$apiBase}/v4/datasets/" . rawurlencode($resolvedDataset);

        try {
            $response = Http::timeout(self::REQUEST_TIMEOUT)
                ->acceptJson()
                ->withHeaders(['accountid' => $resolvedSecret])
                ->get($listUrl);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'deleted' => 0,
                'failed'  => 1,
                'errors'  => ['Failed to list existing Visperity records: ' . $e->getMessage()],
            ];
        }

        $deleted = 0;
        $failed  = 0;
        $errors  = [];

        // HTTP 404 means the dataset currently has zero records — safe to proceed.
        if ($response->status() !== 404) {
            if (!$response->successful()) {
                $decoded = $response->json();
                $errMsg  = is_array($decoded)
                    ? (string) ($decoded['api-error'] ?? $decoded['error'] ?? $decoded['message'] ?? "HTTP {$response->status()}")
                    : "HTTP {$response->status()}";

                return [
                    'success' => false,
                    'deleted' => 0,
                    'failed'  => 1,
                    'errors'  => ["Unable to list existing dataset records: {$errMsg}"],
                ];
            }

            $records = $response->json();
            if (is_array($records)) {
                $recordIds = [];
                foreach ($records as $row) {
                    if (is_array($row) && !empty($row['ai-record-id'])) {
                        $recordIds[(string) $row['ai-record-id']] = true;
                    }
                }

                foreach (array_keys($recordIds) as $aiRecordId) {
                    try {
                        $delResponse = Http::timeout(self::REQUEST_TIMEOUT)
                            ->acceptJson()
                            ->withHeaders(['accountid' => $resolvedSecret])
                            ->delete("{$apiBase}/v4/datasets/" . rawurlencode($resolvedDataset) . '/' . rawurlencode($aiRecordId));

                        if ($delResponse->successful() || $delResponse->status() === 404) {
                            $deleted++;
                        } else {
                            $failed++;
                            if (count($errors) < 10) {
                                $errors[] = "Delete {$aiRecordId}: HTTP {$delResponse->status()}";
                            }
                        }
                    } catch (\Throwable $e) {
                        $failed++;
                        if (count($errors) < 10) {
                            $errors[] = "Delete {$aiRecordId}: " . $e->getMessage();
                        }
                    }
                }
            }
        }

        // Clear local sync tracking records so all subsequent POSTs record fresh timestamps & IDs.
        try {
            if (Schema::hasTable('visperity_sync_records')) {
                VisperitySyncRecord::query()->delete();
            }
        } catch (\Throwable) {
            // ignore
        }

        return [
            'success' => $failed === 0,
            'deleted' => $deleted,
            'failed'  => $failed,
            'errors'  => $errors,
        ];
    }

    /**
     * Bulk-index all eligible CMS Pages, CMS Posts, Products, and KB Articles into Visperity.
     *
     * @param  string $mode 'sync' (POST new / PATCH existing) or 'replace' (wipe existing Visperity records and fresh POST all)
     * @return array{
     *   success: bool,
     *   mode: string,
     *   deleted: int,
     *   total: int,
     *   succeeded: int,
     *   failed: int,
     *   skipped: int,
     *   counts: array{pages: int, posts: int, products: int, kb_articles: int},
     *   errors: array<int, string>,
     *   message: string
     * }
     */
    public function syncAllContent(string $mode = 'sync'): array
    {
        $normalizedMode = $mode === 'replace' ? 'replace' : 'sync';

        if (!$this->isConfigured()) {
            return [
                'success'   => false,
                'mode'      => $normalizedMode,
                'deleted'   => 0,
                'total'     => 0,
                'succeeded' => 0,
                'failed'    => 0,
                'skipped'   => 0,
                'counts'    => ['pages' => 0, 'posts' => 0, 'products' => 0, 'brands' => 0, 'categories' => 0, 'kb_articles' => 0],
                'errors'    => ['Visperity API credentials are not configured.'],
                'message'   => 'Please enter and save both your Dataset API Key and API Secret Key first.',
            ];
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        $deleted = 0;
        $errors  = [];

        if ($normalizedMode === 'replace') {
            $clearResult = $this->clearRemoteDatasetRecords();
            $deleted     = $clearResult['deleted'];
            if (!$clearResult['success']) {
                return [
                    'success'   => false,
                    'mode'      => $normalizedMode,
                    'deleted'   => $deleted,
                    'total'     => 0,
                    'succeeded' => 0,
                    'failed'    => max(1, $clearResult['failed']),
                    'skipped'   => 0,
                    'counts'    => ['pages' => 0, 'posts' => 0, 'products' => 0, 'brands' => 0, 'categories' => 0, 'kb_articles' => 0],
                    'errors'    => $clearResult['errors'],
                    'message'   => 'Unable to clear existing Visperity dataset records before replacing: ' . ($clearResult['errors'][0] ?? 'Unknown error'),
                ];
            }
        }

        $action    = $normalizedMode === 'replace' ? 'post' : 'auto';
        $succeeded = 0;
        $failed    = 0;
        $skipped   = 0;
        $counts    = ['pages' => 0, 'posts' => 0, 'products' => 0, 'brands' => 0, 'categories' => 0, 'kb_articles' => 0];

        $recordOutcome = function (array $res, string $bucket, string $label) use (&$succeeded, &$failed, &$skipped, &$counts, &$errors) {
            if (!empty($res['skipped'])) {
                $skipped++;
                return;
            }
            if (!empty($res['success'])) {
                $succeeded++;
                $counts[$bucket]++;
            } else {
                $failed++;
                if (count($errors) < 10) {
                    $errors[] = "{$label}: " . ($res['message'] ?? 'Sync failed');
                }
            }
        };

        // 1. CMS Pages & Posts
        foreach (CmsPage::with(['categories'])->orderBy('id')->get() as $page) {
            if (!$this->isCmsPageEligible($page)) {
                continue;
            }
            $bucket = ((int) $page->page_type === 2) ? 'posts' : 'pages';
            $res    = $this->syncCmsPage($page, $action, true);
            $recordOutcome($res, $bucket, "cms-{$page->id} ({$page->title})");
        }

        // 2. Products
        foreach (Product::with(['variants.images', 'categories', 'brand'])->orderBy('id')->get() as $product) {
            if (!$this->isProductEligible($product)) {
                continue;
            }
            $res = $this->syncProduct($product, $action, true);
            $recordOutcome($res, 'products', "product-{$product->id} ({$product->title})");
        }

        // 3. Brands
        foreach (Brand::orderBy('id')->get() as $brand) {
            if (!$this->isBrandEligible($brand)) {
                continue;
            }
            $res = $this->syncBrand($brand, $action, true);
            $recordOutcome($res, 'brands', "brand-{$brand->id} ({$brand->name})");
        }

        // 4. Categories & Subcategories
        foreach (Category::with(['parent'])->orderBy('id')->get() as $category) {
            if (!$this->isCategoryEligible($category)) {
                continue;
            }
            $res = $this->syncCategory($category, $action, true);
            $recordOutcome($res, 'categories', "category-{$category->id} ({$category->name})");
        }

        // 5. KB Articles
        foreach (KbArticle::with(['category'])->orderBy('id')->get() as $article) {
            if (!$this->isKbArticleEligible($article)) {
                continue;
            }
            $res = $this->syncKbArticle($article, $action, true);
            $recordOutcome($res, 'kb_articles', "kb-{$article->id} ({$article->title})");
        }

        $total = $succeeded + $failed;

        if ($normalizedMode === 'replace') {
            $summary = "Replaced dataset content ({$deleted} previous record(s) removed): indexed {$succeeded} of {$total} eligible item(s) ({$counts['pages']} page(s), {$counts['posts']} post(s), {$counts['products']} product(s), {$counts['brands']} brand(s), {$counts['categories']} category/categories, {$counts['kb_articles']} KB article(s)).";
        } else {
            $summary = "Synced {$succeeded} of {$total} eligible item(s) ({$counts['pages']} page(s), {$counts['posts']} post(s), {$counts['products']} product(s), {$counts['brands']} brand(s), {$counts['categories']} category/categories, {$counts['kb_articles']} KB article(s)).";
        }

        if ($failed > 0) {
            $summary .= " {$failed} item(s) failed — check the sync log below for details.";
        }

        return [
            'success'   => $failed === 0,
            'mode'      => $normalizedMode,
            'deleted'   => $deleted,
            'total'     => $total,
            'succeeded' => $succeeded,
            'failed'    => $failed,
            'skipped'   => $skipped,
            'counts'    => $counts,
            'errors'    => $errors,
            'message'   => $summary,
        ];
    }

    /**
     * Execute POST or PATCH against Visperity API v4 and record the outcome.
     */
    protected function dispatchSync(
        string $entityType,
        int $entityId,
        string $externalId,
        array $payload,
        string $action,
        bool $allowPostFallback
    ): array {
        $datasetKey = trim((string) CmsSetting::get('visperity_dataset_api_key', ''));
        $secretKey  = trim((string) CmsSetting::get('visperity_api_secret_key', ''));
        $baseUrl    = $this->getApiBaseUrl();

        $method = $action === 'patch' ? 'PATCH' : 'POST';

        if ($method === 'PATCH') {
            // Omit default category_tag on PATCH so custom category tags edited inside Visperity are preserved.
            $patchPayload = $payload;
            unset($patchPayload['category_tag']);

            $result = $this->sendRequest(
                'PATCH',
                "{$baseUrl}/v4/datasets/" . rawurlencode($datasetKey) . '/' . rawurlencode($externalId),
                $secretKey,
                $patchPayload
            );

            // If PATCH returns 400/404 "not found" for a pre-existing record not yet in Visperity,
            // fall back to POST (including the default category_tag) when allowed.
            if (
                !$result['success']
                && in_array($result['status_code'], [400, 404], true)
                && stripos($result['error'], 'not found') !== false
                && $allowPostFallback
            ) {
                $method = 'POST';
                $result = $this->sendRequest(
                    'POST',
                    "{$baseUrl}/v4/datasets/" . rawurlencode($datasetKey),
                    $secretKey,
                    $payload
                );
            }
        } else {
            $result = $this->sendRequest(
                'POST',
                "{$baseUrl}/v4/datasets/" . rawurlencode($datasetKey),
                $secretKey,
                $payload
            );
        }

        $aiRecordId = $this->extractAiRecordId($result['data']);
        $message    = $result['success']
            ? ($method === 'POST' ? 'Indexed via POST /v4/datasets/{dataset-api-key}' : 'Updated via PATCH /v4/datasets/{dataset-api-key}/{external-id}')
            : ($result['error'] ?: "HTTP {$result['status_code']}");

        $this->saveSyncRecord(
            entityType: $entityType,
            entityId: $entityId,
            externalId: $externalId,
            title: (string) ($payload['title'] ?? ''),
            method: $method,
            statusCode: $result['status_code'],
            success: $result['success'],
            aiRecordId: $aiRecordId,
            error: $result['success'] ? null : $message
        );

        return [
            'success'     => $result['success'],
            'method'      => $method,
            'status_code' => $result['status_code'],
            'message'     => $message,
            'ai_record_id'=> $aiRecordId,
        ];
    }

    /**
     * Send an authenticated JSON request to Visperity API v4.
     *
     * @return array{success: bool, status_code: int, data: mixed, error: string}
     */
    protected function sendRequest(string $method, string $url, string $secretKey, array $payload): array
    {
        try {
            $timeout = (!empty($payload['rescrape']) || !array_key_exists('content', $payload))
                ? max(self::REQUEST_TIMEOUT, 30)
                : self::REQUEST_TIMEOUT;

            $client = Http::timeout($timeout)
                ->acceptJson()
                ->asJson()
                ->withHeaders([
                    'accountid' => $secretKey,
                ]);

            $upperMethod = strtoupper($method);
            $response = match ($upperMethod) {
                'PATCH'  => $client->patch($url, $payload),
                'DELETE' => $client->delete($url),
                default  => $client->post($url, $payload),
            };
        } catch (\Throwable $e) {
            return [
                'success'     => false,
                'status_code' => 0,
                'data'        => null,
                'error'       => $e->getMessage(),
            ];
        }

        $status  = $response->status();
        $decoded = $response->json();
        $success = $response->successful();
        $error   = '';

        if (!$success) {
            if (is_array($decoded)) {
                $error = (string) ($decoded['api-error'] ?? $decoded['error'] ?? $decoded['message'] ?? '');
            }
            if ($error === '') {
                $error = "Visperity API returned HTTP {$status}.";
            }
        }

        return [
            'success'     => $success,
            'status_code' => $status,
            'data'        => $decoded,
            'error'       => $error,
        ];
    }

    protected function resolveAction(string $requestedAction, bool $isIndexed): string
    {
        if ($requestedAction === 'post' || $requestedAction === 'patch') {
            return $requestedAction;
        }

        return $isIndexed ? 'patch' : 'post';
    }

    protected function extractAiRecordId(mixed $data): ?string
    {
        if (!is_array($data)) {
            return null;
        }
        if (isset($data[0]) && is_array($data[0]) && !empty($data[0]['ai-record-id'])) {
            return (string) $data[0]['ai-record-id'];
        }
        if (!empty($data['ai-record-id'])) {
            return (string) $data['ai-record-id'];
        }

        return null;
    }

    protected function findSyncRecord(string $entityType, int $entityId): ?VisperitySyncRecord
    {
        try {
            if (!Schema::hasTable('visperity_sync_records')) {
                return null;
            }
            return VisperitySyncRecord::where('entity_type', $entityType)
                ->where('entity_id', $entityId)
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function saveSyncRecord(
        string $entityType,
        int $entityId,
        string $externalId,
        string $title,
        string $method,
        int $statusCode,
        bool $success,
        ?string $aiRecordId,
        ?string $error
    ): void {
        try {
            if (!Schema::hasTable('visperity_sync_records')) {
                return;
            }

            $existing = VisperitySyncRecord::where('entity_type', $entityType)
                ->where('entity_id', $entityId)
                ->first();

            $now = now();

            VisperitySyncRecord::updateOrCreate(
                [
                    'entity_type' => $entityType,
                    'entity_id'   => $entityId,
                ],
                [
                    'external_id'    => $externalId,
                    'ai_record_id'   => $aiRecordId ?: ($existing?->ai_record_id),
                    'title'          => mb_substr($title, 0, 255),
                    'last_method'    => $method,
                    'last_status'    => $statusCode,
                    'last_success'   => $success,
                    'last_error'     => $error,
                    'indexed_at'     => $success ? ($existing?->indexed_at ?: $now) : ($existing?->indexed_at),
                    'last_synced_at' => $now,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('[VisperitySync] Unable to persist sync record: ' . $e->getMessage());
        }
    }

    protected function formatPriceForContent(?string $price): ?string
    {
        $raw = trim((string) $price);
        if ($raw === '') {
            return null;
        }

        $raw = trim((string) preg_replace('/^price\s*:\s*/i', '', $raw));
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^\d{1,3}(?:,\d{3})*(?:\.\d{1,2})?$|^\d+(?:\.\d{1,2})?$/', $raw)) {
            return '$' . $raw;
        }

        if (preg_match('/^(\d{1,3}(?:,\d{3})*(?:\.\d{1,2})?|\d+(?:\.\d{1,2})?)\s*([-–—]|to)\s*(\d{1,3}(?:,\d{3})*(?:\.\d{1,2})?|\d+(?:\.\d{1,2})?)$/i', $raw, $m)) {
            return '$' . $m[1] . ' - $' . $m[3];
        }

        return $raw;
    }

    protected function appendPriceToContent(string $content, ?string $price): string
    {
        $cleaned   = trim((string) preg_replace('/(?:\r?\n){1,2}Price:\s*[^\r\n]+\s*$/iu', '', trim($content)));
        $formatted = $this->formatPriceForContent($price);
        if ($formatted === null) {
            return $cleaned;
        }

        $priceLine = 'Price: ' . $formatted;
        if ($cleaned === '') {
            return $priceLine;
        }

        if (stripos($cleaned, $priceLine) !== false) {
            return $cleaned;
        }

        return $cleaned . "\n\n" . $priceLine;
    }

    protected function cleanTitle(string $title): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $clean = mb_substr($clean, 0, 255);

        return $clean !== '' ? $clean : 'Untitled Document';
    }

    protected function resolveSiteName(): string
    {
        $siteName = trim((string) CmsSetting::get('site_name', ''));
        if ($siteName === '') {
            $siteName = trim((string) config('app.name', ''));
        }

        return $siteName !== '' ? $siteName : 'this site';
    }

    /**
     * Build a clean, informative 1–3 sentence search excerpt from preferred metadata + body prose.
     * Falls back to a natural, site-aware description when no descriptive content is provided
     * so Visperity never generates robotic "No additional details..." filler text.
     */
    protected function buildSearchExcerpt(
        string $preferredText,
        string $bodyContent,
        string $title,
        string $entityType,
        ?string $contextDetail = null
    ): string {
        $sentences = [];
        $seen      = [];
        $titleNorm = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $title) ?? $title));

        $collectFrom = function (string $raw) use (&$sentences, &$seen, $titleNorm): void {
            $raw = trim($raw);
            if ($raw === '') {
                return;
            }

            $paragraphs = preg_split('/\r?\n+/', $raw) ?: [];
            foreach ($paragraphs as $para) {
                $para = trim(preg_replace('/\s+/u', ' ', $para) ?? $para);
                if ($para === '') {
                    continue;
                }

                // Split paragraph into sentences while preserving punctuation
                $parts = preg_split('/(?<=[.!?])\s+/u', $para) ?: [$para];
                foreach ($parts as $sentence) {
                    $sentence = trim($sentence);
                    if ($sentence === '') {
                        continue;
                    }

                    $norm = mb_strtolower(rtrim($sentence, ".!? \t\n\r"));
                    if ($norm === '' || $norm === $titleNorm || isset($seen[$norm])) {
                        continue;
                    }

                    // Ensure sentence ends cleanly with punctuation when combining multiple sentences
                    if (!preg_match('/[.!?]$/u', $sentence)) {
                        $sentence .= '.';
                    }

                    $seen[$norm] = true;
                    $sentences[] = $sentence;
                }
            }
        };

        $collectFrom($preferredText);
        $collectFrom($bodyContent);

        if (empty($sentences)) {
            return $this->buildFallbackExcerpt($title, $entityType, $contextDetail);
        }

        // Assemble 1–3 complete sentences targeting ~160–420 characters instead of a tiny blurb
        $selected  = [];
        $maxChars  = 420;
        $minTarget = 160;
        $totalLen  = 0;

        foreach ($sentences as $sentence) {
            $count = count($selected);
            if ($count >= 3) {
                break;
            }

            $addedLen = ($count > 0 ? 1 : 0) + mb_strlen($sentence);
            if ($count > 0 && ($totalLen + $addedLen) > $maxChars) {
                break;
            }

            $selected[] = $sentence;
            $totalLen  += $addedLen;

            // Stop at 2 sentences if already sufficiently informative and a 3rd would be lengthy
            if ($count === 1 && $totalLen >= $minTarget) {
                // Allow a 3rd sentence only if it fits comfortably under maxChars (checked on next iteration)
                continue;
            }
        }

        $result = trim(implode(' ', $selected));

        if (mb_strlen($result) > $maxChars) {
            $cut = mb_substr($result, 0, $maxChars - 1);
            $lastSpace = mb_strrpos($cut, ' ');
            if ($lastSpace !== false && $lastSpace > 120) {
                $cut = mb_substr($cut, 0, $lastSpace);
            }
            $result = rtrim($cut, " ,;:-") . '…';
        }

        return $result !== '' ? $result : $this->buildFallbackExcerpt($title, $entityType, $contextDetail);
    }

    /**
     * Natural fallback excerpt when a brand, category, product, KB article, or page has no body description.
     */
    protected function buildFallbackExcerpt(string $title, string $entityType, ?string $contextDetail = null): string
    {
        $siteName = $this->resolveSiteName();
        $detail   = is_string($contextDetail) ? trim($contextDetail) : '';

        return match ($entityType) {
            'brand'    => "{$title} is a brand for {$siteName}.",
            'category' => $detail !== ''
                ? "{$title} is a category under {$detail} for {$siteName}."
                : "{$title} is a category for {$siteName}.",
            'product'  => "{$title} is a product for {$siteName}.",
            'kb'       => $detail !== ''
                ? "{$title} is a KB article under {$detail} for {$siteName}."
                : "{$title} is a KB article for {$siteName}.",
            default    => "{$title} is a page for {$siteName}.",
        };
    }

    protected function resolveDefaultLanguageCode(): string
    {
        $locale = (string) config('app.locale', 'en');
        $parts  = explode('_', str_replace('-', '_', $locale));
        $code   = strtolower($parts[0] ?? 'en');

        return preg_replace('/[^a-z]/', '', $code) ?: 'en';
    }

    /**
     * Resolve public image URL for a Brand (logo/icon first, then header image) across Local, S3/CDN, and Direct URLs.
     */
    protected function resolveBrandImageUrl(Brand $brand): ?string
    {
        if (!empty($brand->brand_icon_direct_url)) {
            return trim((string) $brand->brand_icon_direct_url);
        }

        if (!empty($brand->brand_icon)) {
            $raw = trim((string) $brand->brand_icon);
            if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, '/')) {
                return $raw;
            }
            if (!empty($brand->brand_logo_cdn_url)) {
                return rtrim((string) $brand->brand_logo_cdn_url, '/') . '/' . ltrim($raw, '/');
            }
            if ((int) $brand->brand_logo_s3 === 1) {
                return Storage::disk('s3')->url($raw);
            }
            return asset('storage/' . ltrim($raw, '/'));
        }

        return $brand->getHeaderImageUrl();
    }

    /**
     * Resolve public image URL for a Category (category_image first, then header image) across Local, S3/CDN, and Direct URLs.
     */
    protected function resolveCategoryImageUrl(Category $category): ?string
    {
        if (!empty($category->category_image_direct_url)) {
            return trim((string) $category->category_image_direct_url);
        }

        if (!empty($category->category_image)) {
            $raw = trim((string) $category->category_image);
            if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, '/')) {
                return $raw;
            }
            if (!empty($category->category_image_cdn_url)) {
                return rtrim((string) $category->category_image_cdn_url, '/') . '/' . ltrim($raw, '/');
            }
            if ((int) $category->category_image_s3 === 1) {
                return Storage::disk('s3')->url($raw);
            }
            return asset('storage/' . ltrim($raw, '/'));
        }

        return $category->getHeaderImageUrl();
    }

    /**
     * Ensure any resolved image URL (local disk, S3/CDN, or direct URL) is a full absolute URL.
     */
    protected function normalizeAbsoluteImageUrl(?string $imageUrl): ?string
    {
        $imageUrl = is_string($imageUrl) ? trim($imageUrl) : '';
        if ($imageUrl === '') {
            return null;
        }

        if (str_starts_with($imageUrl, 'http://') || str_starts_with($imageUrl, 'https://')) {
            return $imageUrl;
        }

        if (str_starts_with($imageUrl, '//')) {
            return 'https:' . $imageUrl;
        }

        return url('/' . ltrim($imageUrl, '/'));
    }
}
