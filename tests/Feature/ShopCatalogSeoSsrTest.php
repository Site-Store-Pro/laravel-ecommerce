<?php

namespace Tests\Feature;

use App\Livewire\ShopCatalog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CmsSetting;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class ShopCatalogSeoSsrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_shop_page_renders_products_directly_in_initial_ssr_html_without_wire_init(): void
    {
        $brand = Brand::create(['name' => 'BotBrand', 'slug' => 'bot-brand', 'is_visible_in_menu' => true]);
        $product = Product::create([
            'title'    => 'Crawler Visible Widget',
            'seo_slug' => 'crawler-visible-widget',
            'brand_id' => $brand->id,
        ]);
        ProductVariant::create([
            'product_id'      => $product->id,
            'sku'             => 'CRAWL-1',
            'public_price'    => 29.99,
            'wholesale_price' => 20.00,
        ]);

        $response = $this->get('/shop');

        $response->assertOk();
        $response->assertSee('Crawler Visible Widget');
        $response->assertSee('/items/crawler-visible-widget', false);
        $response->assertDontSee('wire:init="loadProducts"', false);
        $response->assertDontSee('No products found');
    }

    public function test_category_and_brand_routes_render_products_and_crawlable_pagination_links_in_ssr(): void
    {
        $category = Category::create([
            'name'               => 'Audio Gear',
            'slug'               => 'audio-gear',
            'is_visible_in_menu' => true,
        ]);

        for ($i = 1; $i <= 6; $i++) {
            $product = Product::create([
                'title'    => sprintf('Studio Mic %02d', $i),
                'seo_slug' => sprintf('studio-mic-%02d', $i),
            ]);
            $product->categories()->attach($category->id);
            ProductVariant::create([
                'product_id'      => $product->id,
                'sku'             => 'MIC-' . $i,
                'public_price'    => 10.00 * $i,
                'wholesale_price' => 5.00 * $i,
            ]);
        }

        // Page 1 with perPage=4 should show items 1-4 and a crawlable <a href=".../section/audio-gear?...page=2"> link
        $page1 = $this->get('/section/audio-gear?perPage=4');
        $page1->assertOk();
        $page1->assertSee('Studio Mic 01');
        $page1->assertSee('Studio Mic 04');
        $page1->assertDontSee('Studio Mic 05');
        $page1->assertSee('rel="next"', false);
        $page1->assertSee('/section/audio-gear?perPage=4&amp;page=2', false);

        // Page 2 direct GET should render items 5-6 and a crawlable rel="prev" link
        $page2 = $this->get('/section/audio-gear?perPage=4&page=2');
        $page2->assertOk();
        $page2->assertSee('Studio Mic 05');
        $page2->assertSee('Studio Mic 06');
        $page2->assertDontSee('Studio Mic 01');
        $page2->assertSee('rel="prev"', false);
    }

    public function test_advanced_filter_drawer_data_is_deferred_until_opened_without_breaking_active_brand_pills(): void
    {
        CmsSetting::set('enable_advanced_shop_search', '1');
        CmsSetting::set('enable_advanced_search_attributes', '1');
        Cache::forget('cms_settings_all');

        $brand = Brand::create(['name' => 'Deferred Brand', 'slug' => 'deferred-brand', 'is_visible_in_menu' => true]);
        $product = Product::create([
            'title'    => 'Deferred Filter Shirt',
            'seo_slug' => 'deferred-filter-shirt',
            'brand_id' => $brand->id,
        ]);
        ProductVariant::create([
            'product_id'      => $product->id,
            'sku'             => 'DFS-1',
            'public_price'    => 45.00,
            'wholesale_price' => 30.00,
            'attributes'      => json_encode(['Color' => 'Emerald']),
        ]);

        Livewire::test(ShopCatalog::class)
            ->assertViewHas('drawerLoaded', false)
            ->assertViewHas('availableVariantAttributes', [])
            ->assertSee('Deferred Filter Shirt')
            ->set('selectedBrands', [$brand->id])
            ->assertSee('Deferred Brand')
            ->call('loadDrawerFilters')
            ->assertViewHas('drawerLoaded', true)
            ->assertViewHas('availableVariantAttributes', ['Color' => ['Emerald']])
            ->assertSee('Emerald');
    }
}
