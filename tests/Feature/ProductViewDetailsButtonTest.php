<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AdminProductEdit;
use App\Livewire\AdminSiteLabels;
use App\Livewire\CrossSellListWidget;
use App\Livewire\FeaturedItemsWidget;
use App\Livewire\ShopCatalog;
use App\Models\Language;
use App\Models\Product;
use App\Models\ProductCrossSell;
use App\Models\ProductField;
use App\Models\ProductTranslation;
use App\Models\ProductVariant;
use App\Models\SiteLabel;
use App\Models\SiteLabelTranslation;
use App\Models\User;
use App\Services\LanguageService;
use App\Services\SiteLabelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ProductViewDetailsButtonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('user_roles')->insertOrIgnore([
            ['id' => 1, 'name' => 'User'],
            ['id' => 2, 'name' => 'Wholesale'],
            ['id' => 3, 'name' => 'Admin'],
            ['id' => 4, 'name' => 'Order Processor'],
            ['id' => 5, 'name' => 'Ticket Manager'],
        ]);
    }

    private function createProductWithVariant(array $productOverrides = []): Product
    {
        $slug = $productOverrides['seo_slug'] ?? ('test-product-' . uniqid());
        $product = Product::create(array_merge([
            'title'               => 'Test Product',
            'seo_slug'            => $slug,
            'short_description'   => 'Short description',
            'long_description'    => 'Long description',
            'active'              => 1,
            'show_in_results'     => 1,
            'featured_item'       => 0,
            'view_details_active' => false,
            'view_details_label'  => null,
        ], $productOverrides));

        ProductVariant::create([
            'product_id'      => $product->id,
            'sku'             => 'SKU-' . strtoupper(uniqid()),
            'public_price'    => 29.99,
            'wholesale_price' => 19.99,
            'active'          => 1,
            'sort_order'      => 1,
            'download_item'   => 1,
        ]);

        return $product;
    }

    public function test_admin_product_manager_saves_view_details_toggle_label_and_translation(): void
    {
        $admin = User::factory()->create(['role_id' => UserRole::Admin]);

        $en = Language::create([
            'code' => 'en', 'name' => 'English', 'native_name' => 'English',
            'is_default' => true, 'is_active' => true, 'sort_order' => 1,
        ]);
        $es = Language::create([
            'code' => 'es', 'name' => 'Spanish', 'native_name' => 'Español',
            'is_default' => false, 'is_active' => true, 'sort_order' => 2,
        ]);

        $product = $this->createProductWithVariant(['title' => 'Alpha Widget', 'seo_slug' => 'alpha-widget']);

        Livewire::actingAs($admin)
            ->test(AdminProductEdit::class, ['id' => $product->id])
            ->assertSet('view_details_active', false)
            ->set('view_details_active', true)
            ->set('view_details_label', 'Inspect Product')
            ->call('saveAllSections')
            ->assertHasNoErrors();

        $product->refresh();
        $this->assertTrue($product->view_details_active);
        $this->assertSame('Inspect Product', $product->view_details_label);

        // Save Spanish translation for the custom per-item button label
        Livewire::actingAs($admin)
            ->test(AdminProductEdit::class, ['id' => $product->id])
            ->call('selectTranslationLang', 'es', $es->id)
            ->set('trans_title', 'Widget Alfa')
            ->set('trans_view_details_label', 'Ver Producto')
            ->call('saveProductTranslation')
            ->assertHasNoErrors();

        $translation = ProductTranslation::where('product_id', $product->id)
            ->where('language_id', $es->id)
            ->first();

        $this->assertNotNull($translation);
        $this->assertSame('Ver Producto', $translation->view_details_label);
    }

    public function test_dynamic_label_and_translations_integrate_with_site_labels_manager(): void
    {
        $en = Language::create([
            'code' => 'en', 'name' => 'English', 'native_name' => 'English',
            'is_default' => true, 'is_active' => true, 'sort_order' => 1,
        ]);
        $fr = Language::create([
            'code' => 'fr', 'name' => 'French', 'native_name' => 'Français',
            'is_default' => false, 'is_active' => true, 'sort_order' => 2,
        ]);

        // Migration inserted catalog.view_details into site_labels
        $label = SiteLabel::where('label_key', 'catalog.view_details')->first();
        $this->assertNotNull($label);
        $this->assertSame('View Details', $label->label_default);

        // Visible in AdminSiteLabels (Dynamic Labels Manager)
        $admin = User::factory()->create(['role_id' => UserRole::Admin]);
        Livewire::actingAs($admin)
            ->test(AdminSiteLabels::class)
            ->set('search', 'catalog.view_details')
            ->assertSee('catalog.view_details')
            ->assertSee('View Details');

        $product = $this->createProductWithVariant([
            'title'               => 'Label Test Product',
            'seo_slug'            => 'label-test-product',
            'view_details_active' => true,
            'view_details_label'  => null,
        ]);

        // Default label resolves to "View Details"
        app(SiteLabelService::class)->clearAllCache();
        $this->assertSame('View Details', $product->view_details_button_label);

        // Custom override in Dynamic Labels Manager takes effect
        app(SiteLabelService::class)->save('catalog.view_details', 'Learn More');
        $this->assertSame('Learn More', $product->view_details_button_label);

        // Translated dynamic site label takes effect when non-default language is active
        SiteLabelTranslation::create([
            'site_label_id'      => $label->id,
            'language_id'        => $fr->id,
            'label_value'        => 'Voir les détails',
            'translation_status' => 'reviewed',
            'translated_at'      => now(),
        ]);

        app(SiteLabelService::class)->clearAllCache();
        app(LanguageService::class)->setLanguage('fr');

        $productFr = Product::withCurrentTranslations()->find($product->id);
        $this->assertSame('Voir les détails', $productFr->view_details_button_label);

        // Per-item translated label takes precedence over dynamic label when set
        ProductTranslation::create([
            'product_id'         => $product->id,
            'language_id'        => $fr->id,
            'title'              => 'Produit Test',
            'view_details_label' => 'Fiche complète',
            'translation_status' => 'reviewed',
            'translated_at'      => now(),
        ]);

        $productFrCustom = Product::withCurrentTranslations()->find($product->id);
        $this->assertSame('Fiche complète', $productFrCustom->view_details_button_label);

        // Reset to default language
        app(LanguageService::class)->setLanguage('en');
    }

    public function test_view_details_button_renders_on_shop_featured_items_and_cross_sell_displays(): void
    {
        $enabledProduct = $this->createProductWithVariant([
            'title'               => 'Enabled Showcase Item',
            'seo_slug'            => 'enabled-showcase-item',
            'featured_item'       => 1,
            'view_details_active' => true,
            'view_details_label'  => null,
        ]);

        $disabledProduct = $this->createProductWithVariant([
            'title'               => 'Disabled Showcase Item',
            'seo_slug'            => 'disabled-showcase-item',
            'featured_item'       => 1,
            'view_details_active' => false,
            'view_details_label'  => null,
        ]);

        $parentProduct = $this->createProductWithVariant([
            'title'               => 'Parent Item',
            'seo_slug'            => 'parent-item',
            'featured_item'       => 0,
            'view_details_active' => false,
        ]);

        ProductCrossSell::create([
            'product_id'           => $parentProduct->id,
            'cross_sell_product_id'=> $enabledProduct->id,
            'sort_order'           => 1,
            'display_on_item_view' => true,
        ]);
        ProductCrossSell::create([
            'product_id'           => $parentProduct->id,
            'cross_sell_product_id'=> $disabledProduct->id,
            'sort_order'           => 2,
            'display_on_item_view' => true,
        ]);

        $expectedHref = route('shop.product', $enabledProduct->seo_slug);

        // 1. /shop/ catalog — Grid & List views
        foreach (['grid', 'list'] as $mode) {
            $catalog = Livewire::test(ShopCatalog::class)
                ->set('viewMode', $mode)
                ->assertSee('Enabled Showcase Item')
                ->assertSee('Disabled Showcase Item')
                ->assertSeeHtml('btn-view-details')
                ->assertSee('View Details');

            $html = $catalog->html();
            // Exactly 1 View Details button (only for enabledProduct, not disabledProduct)
            $this->assertSame(1, substr_count($html, 'btn-view-details'), "Expected 1 btn-view-details in ShopCatalog {$mode} mode");
            $this->assertStringContainsString('href="' . $expectedHref . '"', $html);
        }

        // 2. Featured Items Plugin Widget — Grid, List & Slider modes
        foreach (['grid', 'list', 'slider'] as $display) {
            $featured = Livewire::test(FeaturedItemsWidget::class, [
                'display' => $display,
                'sort'    => 'name',
            ])
                ->assertSee('Enabled Showcase Item')
                ->assertSee('Disabled Showcase Item')
                ->assertSee('View Details');

            $html = $featured->html();
            $this->assertSame(1, substr_count($html, 'btn-view-details'), "Expected 1 btn-view-details in FeaturedItemsWidget {$display} mode");
            $this->assertStringContainsString('href="' . $expectedHref . '"', $html);
        }

        // 3. Cross-Sell Plugin Widget — Grid, List & Slider modes
        foreach (['grid', 'list', 'slider'] as $display) {
            $crossSell = Livewire::test(CrossSellListWidget::class, [
                'productId' => $parentProduct->id,
                'display'   => $display,
            ])
                ->assertSee('Enabled Showcase Item')
                ->assertSee('Disabled Showcase Item')
                ->assertSee('View Details');

            $html = $crossSell->html();
            $this->assertSame(1, substr_count($html, 'btn-view-details'), "Expected 1 btn-view-details in CrossSellListWidget {$display} mode");
            $this->assertStringContainsString('href="' . $expectedHref . '"', $html);
        }
    }

    public function test_batch_command_enables_view_details_only_on_products_without_multiple_options(): void
    {
        // 1. Single-variant product (no multiple options) -> should be enabled
        $simpleProduct = $this->createProductWithVariant([
            'title'               => 'Simple Product',
            'seo_slug'            => 'simple-product',
            'view_details_active' => false,
        ]);

        // 2. Multi-variant product (multiple options) -> should NOT be enabled
        $multiVariantProduct = $this->createProductWithVariant([
            'title'               => 'Multi Variant Product',
            'seo_slug'            => 'multi-variant-product',
            'view_details_active' => false,
        ]);
        ProductVariant::create([
            'product_id'      => $multiVariantProduct->id,
            'sku'             => 'SKU-SECOND-' . strtoupper(uniqid()),
            'public_price'    => 34.99,
            'wholesale_price' => 24.99,
            'active'          => 1,
            'sort_order'      => 2,
            'download_item'   => 1,
        ]);

        // 3. Single-variant product with a required customization field -> requiresOptions() is true -> should NOT be enabled
        $requiredFieldProduct = $this->createProductWithVariant([
            'title'               => 'Custom Field Product',
            'seo_slug'            => 'custom-field-product',
            'view_details_active' => false,
        ]);
        ProductField::create([
            'product_id'  => $requiredFieldProduct->id,
            'label'       => 'Engraving Text',
            'field_type'  => 'text',
            'is_required' => 1,
            'charge_tax'  => 0,
            'sort_order'  => 1,
        ]);

        // Dry run must NOT modify DB
        $this->artisan('products:enable-view-details', ['--dry-run' => true])
            ->assertExitCode(0);

        $this->assertFalse($simpleProduct->fresh()->view_details_active);
        $this->assertFalse($multiVariantProduct->fresh()->view_details_active);
        $this->assertFalse($requiredFieldProduct->fresh()->view_details_active);

        // Actual run enables only the simple product
        $this->artisan('products:enable-view-details')
            ->assertExitCode(0);

        $this->assertTrue($simpleProduct->fresh()->view_details_active);
        $this->assertFalse($multiVariantProduct->fresh()->view_details_active);
        $this->assertFalse($requiredFieldProduct->fresh()->view_details_active);
    }

    public function test_three_buttons_stack_gracefully_and_quick_shop_batch_command_enables_all_products(): void
    {
        // Product with Quick Shop + View Details + Buy Now all active
        $allThreeProduct = $this->createProductWithVariant([
            'title'               => 'All Three Buttons Item',
            'seo_slug'            => 'all-three-buttons-item',
            'featured_item'       => 1,
            'quick_shop_active'   => true,
            'view_details_active' => true,
        ]);

        // Multi-variant product with Quick Shop initially off
        $multiVariantProduct = $this->createProductWithVariant([
            'title'               => 'Multi Variant Quick Shop Test',
            'seo_slug'            => 'multi-variant-quick-shop-test',
            'featured_item'       => 0,
            'quick_shop_active'   => false,
            'view_details_active' => false,
        ]);
        ProductVariant::create([
            'product_id'      => $multiVariantProduct->id,
            'sku'             => 'SKU-MV2-' . strtoupper(uniqid()),
            'public_price'    => 44.99,
            'wholesale_price' => 29.99,
            'active'          => 1,
            'sort_order'      => 2,
            'download_item'   => 1,
        ]);

        // Inactive product with Quick Shop initially off
        $inactiveProduct = $this->createProductWithVariant([
            'title'             => 'Inactive Quick Shop Test',
            'seo_slug'          => 'inactive-quick-shop-test',
            'active'            => 0,
            'quick_shop_active' => false,
        ]);

        // Verify card-actions-stacked renders on /shop (grid & list) and Featured Items (grid, list, slider)
        foreach (['grid', 'list'] as $mode) {
            Livewire::test(ShopCatalog::class)
                ->set('viewMode', $mode)
                ->assertSeeHtml('card-actions-stacked');
        }
        foreach (['grid', 'list', 'slider'] as $display) {
            Livewire::test(FeaturedItemsWidget::class, ['display' => $display, 'sort' => 'name'])
                ->assertSeeHtml('card-actions-stacked');
        }

        // Dry run must NOT modify DB
        $this->artisan('products:enable-quick-shop', ['--dry-run' => true])
            ->assertExitCode(0);
        $this->assertFalse($multiVariantProduct->fresh()->quick_shop_active);
        $this->assertFalse($inactiveProduct->fresh()->quick_shop_active);

        // Actual run enables Quick Shop on ALL products regardless of options/variants or active status
        $this->artisan('products:enable-quick-shop')
            ->assertExitCode(0);
        $this->assertTrue($allThreeProduct->fresh()->quick_shop_active);
        $this->assertTrue($multiVariantProduct->fresh()->quick_shop_active);
        $this->assertTrue($inactiveProduct->fresh()->quick_shop_active);
    }
}
