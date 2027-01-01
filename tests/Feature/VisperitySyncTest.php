<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AdminSettings;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\VisperitySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class VisperitySyncTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement("INSERT IGNORE INTO `user_roles` (`id`, `name`, `description`) VALUES
            (1, 'User', 'Customer'),
            (2, 'Wholesale', 'Wholesale'),
            (3, 'Admin', 'Admin')");

        DB::statement("INSERT IGNORE INTO `cms_page_types` (`id`, `title`) VALUES (1, 'Page'), (2, 'Post')");
        DB::statement("INSERT IGNORE INTO `cms_layouts` (`id`, `name`, `code`) VALUES (1, 'Default', 'default')");

        $this->admin = User::create([
            'name'              => 'Visperity Admin',
            'email'             => 'visperity-admin@support.local',
            'password'          => bcrypt('password'),
            'role_id'           => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        CmsSetting::flushCache();
    }

    protected function configureVisperity(array $overrides = []): void
    {
        CmsSetting::setMany(array_merge([
            'visperity_dataset_api_key'    => 'SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD',
            'visperity_api_secret_key'     => 'KEDFDNJ6WRZN1PYEDENCMBXQDNDYKDWQ',
            'visperity_api_base_url'       => 'https://api.visperity.com',
            'visperity_index_new_pages'       => '1',
            'visperity_index_new_posts'       => '1',
            'visperity_index_new_products'    => '1',
            'visperity_index_new_brands'      => '1',
            'visperity_index_new_categories'  => '1',
            'visperity_index_new_kb_articles' => '1',
            'visperity_patch_pages'           => '1',
            'visperity_patch_posts'           => '1',
            'visperity_patch_products'        => '1',
            'visperity_patch_brands'          => '1',
            'visperity_patch_categories'      => '1',
            'visperity_patch_kb_articles'     => '1',
        ], $overrides));
    }

    public function test_no_sync_requests_fire_when_credentials_are_missing(): void
    {
        Http::fake();

        CmsPage::create([
            'title'               => 'Unconfigured Page',
            'slug'                => 'unconfigured-page',
            'content'             => '<p>Hello world</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'page_type'           => 1,
            'layout_type'         => 1,
        ]);

        app(VisperitySyncService::class)->flushPending();

        Http::assertNothingSent();
    }

    public function test_cms_page_post_and_patch_use_cms_external_id_and_meta_title(): void
    {
        $this->configureVisperity();

        Http::fake([
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD' => Http::response([
                ['ai-record-id' => 'AI-REC-101', 'resource-title' => 'About Our Company SEO'],
            ], 201),
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/cms-*' => Http::response([
                ['ai-record-id' => 'AI-REC-101', 'resource-title' => 'Updated About SEO'],
            ], 200),
        ]);

        $page = CmsPage::create([
            'title'               => 'About Us',
            'meta_title'          => 'About Our Company SEO',
            'slug'                => 'about-visperity-test',
            'content'             => '<p>Welcome to our store [plugin:brands-2026].</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'page_type'           => 1,
            'layout_type'         => 1,
        ]);

        $service = app(VisperitySyncService::class);
        $service->flushPending();

        Http::assertSent(function ($request) use ($page) {
            return $request->method() === 'POST'
                && $request->url() === 'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD'
                && $request->header('accountid')[0] === 'KEDFDNJ6WRZN1PYEDENCMBXQDNDYKDWQ'
                && $request['external_id'] === 'cms-' . $page->id
                && $request['title'] === 'About Our Company SEO'
                && $request['category_tag'] === 'Site Page'
                && str_contains($request['content'], 'Welcome to our store')
                && !str_contains($request['content'], '[plugin:brands-2026]');
        });

        // Update page -> PATCH /v4/datasets/{key}/cms-{id} (omits category_tag to preserve custom Visperity tags)
        $page->update([
            'meta_title' => 'Updated About SEO',
            'content'    => '<p>Updated body copy.</p>',
        ]);
        $service->flushPending();

        Http::assertSent(function ($request) use ($page) {
            return $request->method() === 'PATCH'
                && $request->url() === 'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/cms-' . $page->id
                && $request['title'] === 'Updated About SEO'
                && !array_key_exists('category_tag', $request->data());
        });
    }

    public function test_gated_inactive_expired_and_search_excluded_cms_pages_are_never_synced_or_patched(): void
    {
        $this->configureVisperity();
        Http::fake();

        $product = Product::create([
            'active'          => false,
            'show_in_results' => false,
            'title'           => 'Gate Product',
            'seo_slug'        => 'gate-product',
            'short_description' => 'Private membership',
        ]);

        // 1. Access-code gated
        $codeGated = CmsPage::create([
            'title'               => 'VIP Code Page',
            'slug'                => 'vip-code-page',
            'content'             => '<p>Secret content</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'requires_code'       => true,
            'access_code'         => 'VIP2026',
            'page_type'           => 1,
            'layout_type'         => 1,
        ]);

        // 2. Product-purchase gated
        $productGated = CmsPage::create([
            'title'               => 'Members Only Course',
            'slug'                => 'members-only-course',
            'content'             => '<p>Paid content</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'required_product_id' => $product->id,
            'page_type'           => 1,
            'layout_type'         => 1,
        ]);

        // 3. Excluded from search
        $searchExcluded = CmsPage::create([
            'title'               => 'Hidden Utility Page',
            'slug'                => 'hidden-utility-page',
            'content'             => '<p>Do not search</p>',
            'is_active'           => true,
            'exclude_from_search' => true,
            'page_type'           => 2,
            'layout_type'         => 1,
        ]);

        // 4. Inactive / draft
        $inactive = CmsPage::create([
            'title'               => 'Draft Post',
            'slug'                => 'draft-post',
            'content'             => '<p>Not live yet</p>',
            'is_active'           => false,
            'exclude_from_search' => false,
            'page_type'           => 2,
            'layout_type'         => 1,
        ]);

        // 5. Expired
        $expired = CmsPage::create([
            'title'               => 'Expired Promo',
            'slug'                => 'expired-promo',
            'content'             => '<p>Old deal</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'expires_at'          => now()->subDay(),
            'page_type'           => 1,
            'layout_type'         => 1,
        ]);

        // Trigger updates too (simulating PATCH attempts)
        $codeGated->update(['content' => '<p>Updated secret</p>']);
        $productGated->update(['content' => '<p>Updated paid</p>']);
        $searchExcluded->update(['content' => '<p>Updated hidden</p>']);
        $inactive->update(['content' => '<p>Updated draft</p>']);
        $expired->update(['content' => '<p>Updated expired</p>']);

        app(VisperitySyncService::class)->flushPending();

        Http::assertNothingSent();
    }

    public function test_active_searchable_product_syncs_with_current_price_and_skus_while_inactive_or_hidden_products_are_excluded(): void
    {
        $this->configureVisperity();

        Http::fake([
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD' => Http::response([
                ['ai-record-id' => 'AI-PROD-55', 'resource-title' => 'Pro Studio Headphones'],
            ], 201),
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/product-*' => Http::response([
                ['ai-record-id' => 'AI-PROD-55', 'resource-title' => 'Pro Studio Headphones'],
            ], 200),
        ]);

        // Excluded: inactive product
        $inactiveProduct = Product::create([
            'active'            => false,
            'show_in_results'   => true,
            'title'             => 'Inactive Item',
            'seo_slug'          => 'inactive-item',
            'short_description' => 'Should not sync',
        ]);
        $inactiveProduct->update(['title' => 'Inactive Item Edited']);

        // Excluded: hidden from search results
        $hiddenProduct = Product::create([
            'active'            => true,
            'show_in_results'   => false,
            'title'             => 'Hidden Catalog Item',
            'seo_slug'          => 'hidden-catalog-item',
            'short_description' => 'Should not sync',
        ]);
        $hiddenProduct->update(['title' => 'Hidden Catalog Item Edited']);

        // Eligible product with active sale price
        $product = Product::create([
            'active'            => true,
            'show_in_results'   => true,
            'title'             => 'Pro Studio Headphones',
            'meta_title'        => 'Pro Studio Headphones',
            'seo_slug'          => 'pro-studio-headphones',
            'short_description' => '<p>Reference monitor headphones.</p>',
            'long_description'  => '<p>Crisp highs and deep bass response.</p>',
        ]);

        $variant = ProductVariant::create([
            'product_id'      => $product->id,
            'sku'             => 'PRO-HP-01',
            'variant_title'   => 'Matte Black',
            'public_price'    => 149.00,
            'wholesale_price' => 99.00,
            'on_sale'         => true,
            'sale_price'      => 119.99,
        ]);

        $service = app(VisperitySyncService::class);
        $service->flushPending();

        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($product) {
            return $request->method() === 'POST'
                && $request['external_id'] === 'product-' . $product->id
                && $request['price'] === '$119.99'
                && str_contains((string) $request['content'], 'Price: $119.99')
                && $request['product_skus'] === 'PRO-HP-01'
                && $request['category_tag'] === 'Product'
                && str_ends_with($request['resource_url'], '/items/pro-studio-headphones');
        });

        // Updating variant price triggers PATCH /v4/datasets/{key}/product-{id} with updated price in both price & content
        $variant->update(['sale_price' => 109.50]);
        $service->flushPending();

        Http::assertSent(function ($request) use ($product) {
            return $request->method() === 'PATCH'
                && $request->url() === 'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/product-' . $product->id
                && $request['price'] === '$109.50'
                && str_contains((string) $request['content'], 'Price: $109.50')
                && !str_contains((string) $request['content'], 'Price: $119.99')
                && !array_key_exists('category_tag', $request->data());
        });
    }

    public function test_admin_settings_saves_visperity_options_and_tests_connection(): void
    {
        Http::fake([
            'https://api.visperity.com/v4/datasets' => Http::response([
                [
                    'api-key'      => 'SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD',
                    'dataset-name' => 'DEMO STORE 2026',
                    'dataset-urls' => '298',
                ],
            ], 200),
        ]);

        Livewire::actingAs($this->admin)
            ->test(AdminSettings::class)
            ->set('visperity_dataset_api_key', 'SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD')
            ->set('visperity_api_secret_key', 'KEDFDNJ6WRZN1PYEDENCMBXQDNDYKDWQ')
            ->set('visperity_patch_posts', false)
            ->call('testVisperityConnection')
            ->assertSet('visperityTestSuccess', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD', CmsSetting::get('visperity_dataset_api_key'));
        $this->assertSame('KEDFDNJ6WRZN1PYEDENCMBXQDNDYKDWQ', CmsSetting::get('visperity_api_secret_key'));
        $this->assertFalse(CmsSetting::isEnabled('visperity_patch_posts'));
        $this->assertTrue(CmsSetting::isEnabled('visperity_index_new_products'));
        $this->assertTrue(CmsSetting::isEnabled('visperity_index_new_brands'));
        $this->assertTrue(CmsSetting::isEnabled('visperity_index_new_categories'));
        $this->assertTrue(CmsSetting::isEnabled('visperity_index_new_kb_articles'));
    }

    public function test_individual_kb_articles_sync_with_kb_external_id_and_inactive_articles_are_excluded(): void
    {
        $this->configureVisperity();

        Http::fake([
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD' => Http::response([
                ['ai-record-id' => 'AI-KB-77', 'resource-title' => 'Product Variants & Pricing Matrix'],
            ], 201),
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/kb-*' => Http::response([
                ['ai-record-id' => 'AI-KB-77', 'resource-title' => 'Product Variants & Pricing Matrix (Updated)'],
            ], 200),
        ]);

        $category = KbCategory::create([
            'name' => 'Storefront Guides',
            'slug' => 'storefront-guides',
        ]);

        // Inactive KB article should never be synced
        $inactiveKb = KbArticle::create([
            'title'            => 'Draft KB Article',
            'seo_link'         => 'draft-kb-article',
            'category_id'      => $category->id,
            'article_content'  => '<p>Unpublished KB draft</p>',
            'article_active'   => 0,
        ]);
        $inactiveKb->update(['title' => 'Still Draft']);

        // Active individual KB article
        $article = KbArticle::create([
            'title'            => 'Product Variants & Pricing Matrix',
            'meta_description' => 'Learn how to configure product variants and direct order pricing.',
            'seo_link'         => 'product-variants-pricing-and-direct-order-matrix',
            'category_id'      => $category->id,
            'article_content'  => '<p>Configure multiple variants, pricing tiers, and direct order matrices.</p>',
            'article_active'   => 1,
        ]);

        $service = app(VisperitySyncService::class);
        $service->flushPending();

        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($article) {
            return $request->method() === 'POST'
                && $request['external_id'] === 'kb-' . $article->id
                && str_ends_with($request['resource_url'], '/kb/product-variants-pricing-and-direct-order-matrix')
                && $request['category_tag'] === 'KB Article'
                && str_contains($request['content'], 'Configure multiple variants');
        });

        // Update KB article -> PATCH /v4/datasets/{key}/kb-{id}
        $article->update([
            'title' => 'Product Variants & Pricing Matrix (Updated)',
        ]);
        $service->flushPending();

        Http::assertSent(function ($request) use ($article) {
            return $request->method() === 'PATCH'
                && $request->url() === 'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/kb-' . $article->id
                && $request['title'] === 'Product Variants & Pricing Matrix (Updated)'
                && !array_key_exists('category_tag', $request->data());
        });
    }

    public function test_database_seeder_keeps_search_page_active_with_default_plugin_above_visperity_container(): void
    {
        $seeder = file_get_contents(database_path('seeders/DatabaseSeeder.php'));

        $this->assertIsString($seeder);
        $this->assertStringContainsString("VALUES (7, 'Search Results', 'search'", $seeder);
        $this->assertStringContainsString('[plugin:live-search-2026 mode=results]', $seeder);
        $this->assertStringContainsString('sbpro-embedded-container', $seeder);
        $this->assertLessThan(
            strpos($seeder, 'sbpro-embedded-container'),
            strpos($seeder, '[plugin:live-search-2026 mode=results]')
        );
        $this->assertStringContainsString('Multi-content search results across products, CMS pages, knowledge base articles, and customer testimonials.', $seeder);
        $this->assertStringContainsString("'320px', 1, 0, 1", $seeder);
    }

    public function test_cms_page_post_and_patch_include_resolved_featured_image_for_local_s3_and_direct_urls(): void
    {
        $this->configureVisperity();

        Http::fake([
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD' => Http::response([
                ['ai-record-id' => 'AI-CMS-IMG-1', 'resource-title' => 'Image Test Page'],
            ], 201),
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/cms-*' => Http::response([
                ['ai-record-id' => 'AI-CMS-IMG-1', 'resource-title' => 'Image Test Page'],
            ], 200),
        ]);

        // 1. Local disk featured image on POST
        $page = CmsPage::create([
            'title'               => 'Image Test Page',
            'slug'                => 'image-test-page',
            'content'             => '<p>Featured image body copy.</p>',
            'featured_image'      => 'cms_featured/hero-local.jpg',
            'featured_image_s3'   => 0,
            'is_active'           => true,
            'exclude_from_search' => false,
            'page_type'           => 1,
            'layout_type'         => 1,
        ]);

        $service = app(VisperitySyncService::class);
        $service->flushPending();

        Http::assertSent(function ($request) use ($page) {
            return $request->method() === 'POST'
                && $request['external_id'] === 'cms-' . $page->id
                && str_starts_with((string) ($request['featured_image'] ?? ''), 'http')
                && str_ends_with((string) ($request['featured_image'] ?? ''), '/storage/cms_featured/hero-local.jpg');
        });

        // 2. S3 + CDN featured image on PATCH
        $page->update([
            'featured_image'         => 'cms_featured/hero-s3.webp',
            'featured_image_s3'      => 1,
            'featured_image_cdn_url' => 'https://cdn.example.com',
        ]);
        $service->flushPending();

        Http::assertSent(function ($request) use ($page) {
            return $request->method() === 'PATCH'
                && $request->url() === 'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/cms-' . $page->id
                && $request['featured_image'] === 'https://cdn.example.com/cms_featured/hero-s3.webp';
        });

        // 3. Direct URL featured image on PATCH
        $page->update([
            'featured_image'         => 'https://images.example.org/direct-banner.png',
            'featured_image_s3'      => 0,
            'featured_image_cdn_url' => null,
        ]);
        $service->flushPending();

        Http::assertSent(function ($request) use ($page) {
            return $request->method() === 'PATCH'
                && $request['featured_image'] === 'https://images.example.org/direct-banner.png';
        });

        // 4. Clearing featured image sends null on PATCH
        $page->update([
            'featured_image' => null,
        ]);
        $service->flushPending();

        Http::assertSent(function ($request) use ($page) {
            return $request->method() === 'PATCH'
                && array_key_exists('featured_image', $request->data())
                && $request['featured_image'] === null;
        });
    }

    public function test_product_post_and_patch_include_primary_variant_thumbnail_for_local_s3_and_direct_urls(): void
    {
        $this->configureVisperity();

        Http::fake([
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD' => Http::response([
                ['ai-record-id' => 'AI-PROD-IMG-9', 'resource-title' => 'Gold Bracelet'],
            ], 201),
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/product-*' => Http::response([
                ['ai-record-id' => 'AI-PROD-IMG-9', 'resource-title' => 'Gold Bracelet'],
            ], 200),
        ]);

        $product = Product::create([
            'active'            => true,
            'show_in_results'   => true,
            'title'             => 'Gold Bracelet',
            'seo_slug'          => 'gold-bracelet-img-test',
            'short_description' => '<p>14k solid gold bracelet.</p>',
        ]);

        $variant = ProductVariant::create([
            'product_id'      => $product->id,
            'sku'             => 'GB-14K',
            'variant_title'   => '7 inch',
            'public_price'    => 299.00,
            'wholesale_price' => 199.00,
        ]);

        // 1. Local disk primary search_image thumbnail on POST
        $image = ProductImage::create([
            'variant_id'       => $variant->id,
            'thumbnail_path'   => 'products/gold-bracelet-thumb.jpg',
            'main_path'        => 'products/gold-bracelet-main.jpg',
            'image_s3'         => 0,
            'image_url_source' => 0,
            'search_image'     => 1,
            'active'           => 1,
        ]);

        $service = app(VisperitySyncService::class);
        $service->flushPending();

        Http::assertSent(function ($request) use ($product) {
            return $request->method() === 'POST'
                && $request['external_id'] === 'product-' . $product->id
                && str_starts_with((string) ($request['featured_image'] ?? ''), 'http')
                && str_ends_with((string) ($request['featured_image'] ?? ''), '/storage/products/gold-bracelet-thumb.jpg');
        });

        // 2. Updating ProductImage to S3 + CDN triggers Product PATCH with thumbnail CDN URL
        $image->update([
            'thumbnail_path' => 'catalog/thumbs/gb-14k.webp',
            'image_s3'       => 1,
            'cdn_url'        => 'https://d23w3zagfzgqcb.cloudfront.net',
        ]);
        $service->flushPending();

        Http::assertSent(function ($request) use ($product) {
            return $request->method() === 'PATCH'
                && $request->url() === 'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/product-' . $product->id
                && $request['featured_image'] === 'https://d23w3zagfzgqcb.cloudfront.net/catalog/thumbs/gb-14k.webp';
        });

        // 3. Updating ProductImage to Direct URL triggers Product PATCH with direct thumbnail URL
        $image->update([
            'thumbnail_path'   => 'https://assets.example.com/thumbs/gb-14k-direct.jpg',
            'image_s3'         => 0,
            'image_url_source' => 1,
            'cdn_url'          => null,
        ]);
        $service->flushPending();

        Http::assertSent(function ($request) use ($product) {
            return $request->method() === 'PATCH'
                && $request['featured_image'] === 'https://assets.example.com/thumbs/gb-14k-direct.jpg';
        });
    }

    public function test_admin_settings_index_all_content_modal_sync_and_replace_modes(): void
    {
        // Create pre-existing content BEFORE configuring Visperity (simulating a new install with existing content)
        $page = CmsPage::create([
            'title'               => 'Shipping Policy',
            'slug'                => 'shipping-policy',
            'content'             => '<p>Free shipping over $50.</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'page_type'           => 1,
            'layout_type'         => 1,
        ]);

        $post = CmsPage::create([
            'title'               => 'Spring Launch Announcement',
            'slug'                => 'spring-launch',
            'content'             => '<p>New arrivals this spring.</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'page_type'           => 2,
            'layout_type'         => 1,
        ]);

        // Ineligible page (excluded from search)
        CmsPage::create([
            'title'               => 'Internal Utility',
            'slug'                => 'internal-utility',
            'content'             => '<p>Hidden</p>',
            'is_active'           => true,
            'exclude_from_search' => true,
            'page_type'           => 1,
            'layout_type'         => 1,
        ]);

        $product = Product::create([
            'active'            => true,
            'show_in_results'   => true,
            'title'             => 'Silver Locket',
            'seo_slug'          => 'silver-locket',
            'short_description' => '<p>Sterling silver locket.</p>',
        ]);

        $kbCategory = KbCategory::create([
            'name' => 'Care Guides',
            'slug' => 'care-guides',
        ]);

        $kbArticle = KbArticle::create([
            'title'           => 'How to Clean Sterling Silver',
            'seo_link'        => 'how-to-clean-sterling-silver',
            'category_id'     => $kbCategory->id,
            'article_content' => '<p>Use a soft polishing cloth.</p>',
            'article_active'  => 1,
        ]);

        $brand = Brand::create([
            'name'               => 'Bella Luna',
            'slug'               => 'bella-luna',
            'description'        => '<p>Handcrafted artisan jewelry.</p>',
            'is_visible_in_menu' => true,
        ]);

        // Hidden brand should be excluded
        Brand::create([
            'name'               => 'Hidden Brand',
            'slug'               => 'hidden-brand',
            'description'        => '<p>Not shown in menus.</p>',
            'is_visible_in_menu' => false,
        ]);

        $category = Category::create([
            'name'               => 'Custom Bracelets',
            'slug'               => 'custom-bracelets',
            'description'        => '<p>Bespoke bracelets.</p>',
            'is_visible_in_menu' => true,
        ]);

        // Hidden category should be excluded
        Category::create([
            'name'               => 'Hidden Category',
            'slug'               => 'hidden-category',
            'description'        => '<p>Internal only.</p>',
            'is_visible_in_menu' => false,
        ]);

        $this->configureVisperity();

        Http::fake([
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD' => function ($request) {
                if ($request->method() === 'GET') {
                    return Http::response([
                        ['ai-record-id' => 'OLD-REC-1', 'resource-url' => 'https://old.example.com/stale'],
                        ['ai-record-id' => 'OLD-REC-2', 'resource-url' => 'https://old.example.com/stale-2'],
                    ], 200);
                }

                return Http::response([
                    ['ai-record-id' => 'NEW-REC-' . ($request['external_id'] ?? 'x'), 'resource-title' => $request['title'] ?? 'Item'],
                ], 201);
            },
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/*' => function ($request) {
                if ($request->method() === 'DELETE') {
                    return Http::response([['status' => 'Record Deleted']], 200);
                }

                return Http::response([
                    ['ai-record-id' => 'PATCHED-REC', 'resource-title' => $request['title'] ?? 'Item'],
                ], 200);
            },
        ]);

        // 1. Open confirmation modal and verify eligible counts, then run Fresh Sync ('sync' mode)
        Livewire::actingAs($this->admin)
            ->test(AdminSettings::class)
            ->call('openVisperityBulkSyncModal')
            ->assertSet('showVisperityBulkSyncModal', true)
            ->assertSet('visperityEligibleCounts.pages', 1)
            ->assertSet('visperityEligibleCounts.posts', 1)
            ->assertSet('visperityEligibleCounts.products', 1)
            ->assertSet('visperityEligibleCounts.brands', 1)
            ->assertSet('visperityEligibleCounts.categories', 1)
            ->assertSet('visperityEligibleCounts.kb_articles', 1)
            ->assertSet('visperityEligibleCounts.total', 6)
            ->call('confirmVisperityBulkSync')
            ->assertSet('showVisperityBulkSyncModal', false)
            ->assertSet('visperityBulkSyncSuccess', true);

        Http::assertSent(fn ($req) => $req->method() === 'POST' && $req['external_id'] === 'cms-' . $page->id && $req['category_tag'] === 'Site Page');
        Http::assertSent(fn ($req) => $req->method() === 'POST' && $req['external_id'] === 'cms-' . $post->id && $req['category_tag'] === 'Site Page');
        Http::assertSent(fn ($req) => $req->method() === 'POST' && $req['external_id'] === 'product-' . $product->id && $req['category_tag'] === 'Product');
        Http::assertSent(fn ($req) => $req->method() === 'POST' && $req['external_id'] === 'brand-' . $brand->id && $req['category_tag'] === 'Brand');
        Http::assertSent(fn ($req) => $req->method() === 'POST' && $req['external_id'] === 'category-' . $category->id && $req['category_tag'] === 'Category');
        Http::assertSent(fn ($req) => $req->method() === 'POST' && $req['external_id'] === 'kb-' . $kbArticle->id && $req['category_tag'] === 'KB Article');

        // 2. Running 'sync' again sends PATCH for already-indexed records (without category_tag)
        Livewire::actingAs($this->admin)
            ->test(AdminSettings::class)
            ->call('openVisperityBulkSyncModal')
            ->set('visperityBulkSyncMode', 'sync')
            ->call('confirmVisperityBulkSync')
            ->assertSet('visperityBulkSyncSuccess', true);

        Http::assertSent(fn ($req) => $req->method() === 'PATCH' && str_ends_with($req->url(), '/product-' . $product->id) && !array_key_exists('category_tag', $req->data()));

        // 3. Running 'replace' deletes existing remote records and performs fresh POST for all 4 items with default category tags
        Livewire::actingAs($this->admin)
            ->test(AdminSettings::class)
            ->call('openVisperityBulkSyncModal')
            ->set('visperityBulkSyncMode', 'replace')
            ->call('confirmVisperityBulkSync')
            ->assertSet('showVisperityBulkSyncModal', false)
            ->assertSet('visperityBulkSyncSuccess', true);

        Http::assertSent(fn ($req) => $req->method() === 'GET' && $req->url() === 'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD');
        Http::assertSent(fn ($req) => $req->method() === 'DELETE' && str_ends_with($req->url(), '/OLD-REC-1'));
        Http::assertSent(fn ($req) => $req->method() === 'DELETE' && str_ends_with($req->url(), '/OLD-REC-2'));
    }

    public function test_deactivating_and_deleting_cms_pages_products_and_kb_articles_syncs_to_visperity(): void
    {
        $this->configureVisperity();

        Http::fake([
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD' => Http::response([
                ['ai-record-id' => 'AI-REC-LIFE-1', 'resource-title' => 'Created'],
            ], 201),
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/*' => function ($request) {
                if ($request->method() === 'DELETE') {
                    return Http::response([['ai-record-id' => 'AI-REC-LIFE-1', 'status' => 'Record Deleted']], 200);
                }

                return Http::response([['ai-record-id' => 'AI-REC-LIFE-1', 'resource-title' => 'Updated']], 200);
            },
        ]);

        $page = CmsPage::create([
            'title'               => 'Lifecycle Page',
            'slug'                => 'lifecycle-page',
            'content'             => '<p>Active page body.</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'page_type'           => 1,
            'layout_type'         => 1,
        ]);

        $product = Product::create([
            'active'            => true,
            'show_in_results'   => true,
            'title'             => 'Lifecycle Watch',
            'seo_slug'          => 'lifecycle-watch',
            'short_description' => '<p>Classic watch.</p>',
        ]);

        $kbCat = KbCategory::create([
            'name' => 'Lifecycle Docs',
            'slug' => 'lifecycle-docs',
        ]);

        $article = KbArticle::create([
            'title'           => 'Lifecycle KB Guide',
            'seo_link'        => 'lifecycle-kb-guide',
            'category_id'     => $kbCat->id,
            'article_content' => '<p>Helpful guide.</p>',
            'article_active'  => 1,
        ]);

        $service = app(VisperitySyncService::class);
        $service->flushPending();

        // 1. Deactivating CMS Page, Product, and KB Article sends PATCH with is_active = 0
        $page->update(['is_active' => false]);
        $product->update(['active' => false]);
        $article->update(['article_active' => 0]);
        $service->flushPending();

        Http::assertSent(fn ($req) => $req->method() === 'PATCH'
            && str_ends_with($req->url(), '/cms-' . $page->id)
            && ($req['is_active'] ?? null) === 0);

        Http::assertSent(fn ($req) => $req->method() === 'PATCH'
            && str_ends_with($req->url(), '/product-' . $product->id)
            && ($req['is_active'] ?? null) === 0);

        Http::assertSent(fn ($req) => $req->method() === 'PATCH'
            && str_ends_with($req->url(), '/kb-' . $article->id)
            && ($req['is_active'] ?? null) === 0);

        // 2. Re-activating CMS Page sends PATCH with is_active = 1
        $page->update(['is_active' => true]);
        $service->flushPending();

        Http::assertSent(fn ($req) => $req->method() === 'PATCH'
            && str_ends_with($req->url(), '/cms-' . $page->id)
            && ($req['is_active'] ?? null) === 1);

        // 3. Deleting CMS Page, Product, and KB Article sends DELETE to Visperity API
        $pageId    = $page->id;
        $productId = $product->id;
        $articleId = $article->id;

        $page->delete();
        $product->delete();
        $article->delete();
        $service->flushPending();

        Http::assertSent(fn ($req) => $req->method() === 'DELETE' && str_ends_with($req->url(), '/cms-' . $pageId));
        Http::assertSent(fn ($req) => $req->method() === 'DELETE' && str_ends_with($req->url(), '/product-' . $productId));
        Http::assertSent(fn ($req) => $req->method() === 'DELETE' && str_ends_with($req->url(), '/kb-' . $articleId));

        $this->assertDatabaseHas('visperity_sync_records', [
            'external_id'  => 'cms-' . $pageId,
            'last_method'  => 'DELETE',
            'last_success' => 1,
            'indexed_at'   => null,
        ]);
        $this->assertDatabaseHas('visperity_sync_records', [
            'external_id'  => 'product-' . $productId,
            'last_method'  => 'DELETE',
            'last_success' => 1,
            'indexed_at'   => null,
        ]);
        $this->assertDatabaseHas('visperity_sync_records', [
            'external_id'  => 'kb-' . $articleId,
            'last_method'  => 'DELETE',
            'last_success' => 1,
            'indexed_at'   => null,
        ]);
    }

    public function test_visible_brands_and_categories_sync_with_default_tags_visibility_deactivation_and_deletion(): void
    {
        $this->configureVisperity();

        Http::fake([
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD' => Http::response([
                ['ai-record-id' => 'AI-BC-1', 'resource-title' => 'Created'],
            ], 201),
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD/*' => function ($request) {
                if ($request->method() === 'DELETE') {
                    return Http::response([['ai-record-id' => 'AI-BC-1', 'status' => 'Record Deleted']], 200);
                }
                return Http::response([['ai-record-id' => 'AI-BC-1', 'resource-title' => 'Updated']], 200);
            },
        ]);

        // Hidden brand & category should never sync
        $hiddenBrand = Brand::create([
            'name'               => 'Private Label Brand',
            'slug'               => 'private-label-brand',
            'description'        => '<p>Hidden brand.</p>',
            'is_visible_in_menu' => false,
        ]);
        $hiddenBrand->update(['description' => '<p>Still hidden.</p>']);

        $hiddenCategory = Category::create([
            'name'               => 'Internal Archive',
            'slug'               => 'internal-archive',
            'description'        => '<p>Hidden category.</p>',
            'is_visible_in_menu' => false,
        ]);
        $hiddenCategory->update(['description' => '<p>Still hidden.</p>']);

        $service = app(VisperitySyncService::class);
        $service->flushPending();
        Http::assertNothingSent();

        // Visible brand with direct icon URL
        $brand = Brand::create([
            'name'                  => 'Old Heritage',
            'slug'                  => 'old-heritage',
            'description'           => '<p>Heirloom jewelry brand.</p>',
            'brand_icon_direct_url' => 'https://cdn.example.com/brands/old-heritage.png',
            'is_visible_in_menu'    => true,
        ]);

        // Visible parent category & subcategory
        $parentCat = Category::create([
            'name'                      => 'Custom Jewelry',
            'slug'                      => 'custom-jewelry',
            'description'               => '<p>Handcrafted jewelry pieces.</p>',
            'category_image_direct_url' => 'https://cdn.example.com/cats/custom-jewelry.jpg',
            'is_visible_in_menu'        => true,
        ]);

        $subCat = Category::create([
            'name'               => 'Bracelets',
            'slug'               => 'bracelets',
            'parent_id'          => $parentCat->id,
            'description'        => '<p>Diamond and gold bracelets.</p>',
            'is_visible_in_menu' => true,
        ]);

        $service->flushPending();

        Http::assertSent(fn ($req) => $req->method() === 'POST'
            && $req['external_id'] === 'brand-' . $brand->id
            && str_ends_with($req['resource_url'], '/brands/old-heritage')
            && $req['category_tag'] === 'Brand'
            && $req['featured_image'] === 'https://cdn.example.com/brands/old-heritage.png'
            && !array_key_exists('content', $req->data())
            && !array_key_exists('search_excerpt', $req->data())
            && ($req['is_active'] ?? null) === 1);

        Http::assertSent(fn ($req) => $req->method() === 'POST'
            && $req['external_id'] === 'category-' . $parentCat->id
            && str_ends_with($req['resource_url'], '/section/custom-jewelry')
            && $req['category_tag'] === 'Category'
            && $req['featured_image'] === 'https://cdn.example.com/cats/custom-jewelry.jpg'
            && !array_key_exists('content', $req->data())
            && !array_key_exists('search_excerpt', $req->data())
            && ($req['is_active'] ?? null) === 1);

        Http::assertSent(fn ($req) => $req->method() === 'POST'
            && $req['external_id'] === 'category-' . $subCat->id
            && str_ends_with($req['resource_url'], '/section/bracelets')
            && $req['category_tag'] === 'Category'
            && !array_key_exists('content', $req->data()));

        // Updating brand & category sends PATCH with rescrape=true (no manual content, no category_tag)
        $brand->update(['description' => '<p>Updated heirloom description.</p>']);
        $subCat->update(['description' => '<p>Updated bracelets description.</p>']);
        $service->flushPending();

        Http::assertSent(fn ($req) => $req->method() === 'PATCH'
            && str_ends_with($req->url(), '/brand-' . $brand->id)
            && ($req['rescrape'] ?? false) === true
            && !array_key_exists('content', $req->data())
            && !array_key_exists('category_tag', $req->data()));

        Http::assertSent(fn ($req) => $req->method() === 'PATCH'
            && str_ends_with($req->url(), '/category-' . $subCat->id)
            && ($req['rescrape'] ?? false) === true
            && !array_key_exists('content', $req->data())
            && !array_key_exists('category_tag', $req->data()));

        // Hiding brand / category from menu sets is_active = 0 on Visperity
        $brand->update(['is_visible_in_menu' => false]);
        $subCat->update(['is_visible_in_menu' => false]);
        $service->flushPending();

        Http::assertSent(fn ($req) => $req->method() === 'PATCH'
            && str_ends_with($req->url(), '/brand-' . $brand->id)
            && ($req['is_active'] ?? null) === 0);

        Http::assertSent(fn ($req) => $req->method() === 'PATCH'
            && str_ends_with($req->url(), '/category-' . $subCat->id)
            && ($req['is_active'] ?? null) === 0);

        // Deleting brand & subcategory sends DELETE to Visperity
        $brandId  = $brand->id;
        $subCatId = $subCat->id;
        $brand->delete();
        $subCat->delete();
        $service->flushPending();

        Http::assertSent(fn ($req) => $req->method() === 'DELETE' && str_ends_with($req->url(), '/brand-' . $brandId));
        Http::assertSent(fn ($req) => $req->method() === 'DELETE' && str_ends_with($req->url(), '/category-' . $subCatId));

        // AdminSettings saves brand & category toggles cleanly
        Livewire::actingAs($this->admin)
            ->test(AdminSettings::class)
            ->set('visperity_index_new_brands', false)
            ->set('visperity_patch_categories', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse(CmsSetting::isEnabled('visperity_index_new_brands'));
        $this->assertTrue(CmsSetting::isEnabled('visperity_index_new_categories'));
        $this->assertTrue(CmsSetting::isEnabled('visperity_patch_brands'));
        $this->assertFalse(CmsSetting::isEnabled('visperity_patch_categories'));
    }

    public function test_excerpt_generation_produces_clean_fallbacks_for_empty_content_and_multi_sentence_excerpts_for_rich_content(): void
    {
        $this->configureVisperity(['site_name' => 'Demo Store']);

        Http::fake([
            'https://api.visperity.com/v4/datasets/SOV04ZV3KQZDEHWDATMEAU42XEJB8LHD' => Http::response([
                ['ai-record-id' => 'AI-EX-1', 'resource-title' => 'Created'],
            ], 201),
        ]);

        // 1. Empty-description Product & KB Article -> clean site-aware fallbacks (never empty, never robotic meta-commentary)
        $emptyProduct = Product::create([
            'active'            => true,
            'show_in_results'   => true,
            'title'             => 'Signature Cufflinks',
            'seo_slug'          => 'signature-cufflinks',
            'short_description' => '',
            'long_description'  => '',
        ]);

        $kbCat = KbCategory::create([
            'name' => 'Policies',
            'slug' => 'policies',
        ]);

        $emptyKb = KbArticle::create([
            'title'           => 'Warranty Registration',
            'seo_link'        => 'warranty-registration',
            'category_id'     => $kbCat->id,
            'article_content' => '',
            'article_active'  => 1,
        ]);

        // 2. Product with a very short blurb + multi-sentence long description -> builds a richer 2-3 sentence excerpt
        $richProduct = Product::create([
            'active'            => true,
            'show_in_results'   => true,
            'title'             => 'Emerald Tennis Bracelet',
            'seo_slug'          => 'emerald-tennis-bracelet',
            'short_description' => 'Hand-set emerald bracelet.',
            'long_description'  => '<p>Crafted in solid 14k yellow gold with ethically sourced natural emeralds. Features a double-safety box clasp for comfortable all-day wear. Arrives in a presentation gift box with a certificate of authenticity.</p>',
        ]);

        app(VisperitySyncService::class)->flushPending();

        Http::assertSent(fn ($req) => $req['external_id'] === 'product-' . $emptyProduct->id
            && $req['search_excerpt'] === 'Signature Cufflinks is a product for Demo Store.');

        Http::assertSent(fn ($req) => $req['external_id'] === 'kb-' . $emptyKb->id
            && $req['search_excerpt'] === 'Warranty Registration is a KB article under Policies for Demo Store.');

        Http::assertSent(function ($req) use ($richProduct) {
            if ($req['external_id'] !== 'product-' . $richProduct->id) {
                return false;
            }
            $excerpt = (string) ($req['search_excerpt'] ?? '');
            return str_contains($excerpt, 'Hand-set emerald bracelet.')
                && str_contains($excerpt, 'Crafted in solid 14k yellow gold')
                && str_contains($excerpt, 'double-safety box clasp')
                && mb_strlen($excerpt) >= 140;
        });
    }
}
