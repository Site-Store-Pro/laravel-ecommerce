<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AdminNavMenuEdit;
use App\Livewire\AdminSettings;
use App\Livewire\CategoryMenuWidget;
use App\Livewire\PublicBrandsMenu;
use App\Livewire\ShopCatalog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CmsSetting;
use App\Models\NavMenu;
use App\Models\Plugin;
use App\Models\PluginSetting;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Plugins\Display\CategoriesPlugin;
use App\Services\HeaderFooterCssManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ShopPillAndAdminButtonStylingTest extends TestCase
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

    public function test_custom_shop_filter_pill_colors_override_stale_css_var_entries_and_render_on_shop(): void
    {
        $admin = User::factory()->create(['role_id' => UserRole::Admin]);

        // Seed stale css_var_* defaults (matching DatabaseSeeder / AdminHeaderFooterBuilder behavior)
        CmsSetting::setMany([
            'css_var_shop_category_pill_bg'          => '#EEF2FF',
            'css_var_shop_category_pill_text'        => '#4338CA',
            'css_var_shop_category_pill_border'      => '#C7D2FE',
            'css_var_shop_category_pill_hover_bg'    => '#4338CA',
            'css_var_shop_category_pill_hover_text'  => '#FFFFFF',
            'css_var_shop_category_pill_hover_border'=> '#4338CA',
            'css_var_shop_brand_pill_bg'             => '#F5F3FF',
            'css_var_shop_brand_pill_text'           => '#6D28D9',
            'css_var_shop_brand_pill_border'         => '#DDD6FE',
            'css_var_shop_subcat_pill_bg'            => '#F0FDF4',
            'css_var_shop_subcat_pill_text'          => '#15803D',
            'css_var_shop_subcat_pill_border'        => '#BBF7D0',
        ]);

        // Even before re-saving, direct shop_* settings must take precedence over stale css_var_*
        CmsSetting::set('shop_category_pill_bg', '#123456');
        $vars = HeaderFooterCssManager::getActiveVariables();
        $this->assertSame('#123456', $vars['shop_category_pill_bg']);

        // Save custom pill colors via AdminSettings Livewire component
        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('shop_category_pill_bg', '#1a2b3c')
            ->set('shop_category_pill_text', '#f1f2f3')
            ->set('shop_category_pill_border', '#2a3b4c')
            ->set('shop_category_pill_hover_bg', '#3a4b5c')
            ->set('shop_category_pill_hover_text', '#fafafa')
            ->set('shop_category_pill_hover_border', '#4a5b6c')
            ->set('shop_brand_pill_bg', '#5a1b2c')
            ->set('shop_brand_pill_text', '#fefefe')
            ->set('shop_brand_pill_border', '#6a2b3c')
            ->set('shop_subcat_pill_bg', '#1b5a2c')
            ->set('shop_subcat_pill_text', '#fdfdfd')
            ->set('shop_subcat_pill_border', '#2b6a3c')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'Settings saved successfully.', type: 'success');

        $compiledCss = HeaderFooterCssManager::generateCompiledCss();
        $this->assertStringContainsString('--shop-category-pill-bg:#1a2b3c', $compiledCss);
        $this->assertStringContainsString('--shop-category-pill-text:#f1f2f3', $compiledCss);
        $this->assertStringContainsString('--shop-category-pill-border:#2a3b4c', $compiledCss);
        $this->assertStringContainsString('--shop-category-pill-hover-bg:#3a4b5c', $compiledCss);
        $this->assertStringContainsString('--shop-brand-pill-bg:#5a1b2c', $compiledCss);
        $this->assertStringContainsString('--shop-subcat-pill-bg:#1b5a2c', $compiledCss);
        // Dark mode must also preserve customized pill colors on html.dark body
        $this->assertStringContainsString('html.dark body{--shop-category-pill-bg:#1a2b3c', $compiledCss);

        // Verify /shop page outputs the custom pill CSS variables and excludes pills from link color override
        $response = $this->get('/shop');
        $response->assertStatus(200);
        $response->assertSee('--shop-category-pill-bg:#1a2b3c', false);
        $response->assertSee('--shop-brand-pill-bg:#5a1b2c', false);
        $response->assertSee('--shop-subcat-pill-bg:#1b5a2c', false);
        $response->assertSee(':not(.shop-category-pill):not(.shop-brand-pill):not(.shop-subcat-pill)', false);
    }

    public function test_admin_area_button_styling_applies_in_admin_dashboard_and_isolates_from_storefront(): void
    {
        $admin = User::factory()->create(['role_id' => UserRole::Admin]);
        $customer = User::factory()->create(['role_id' => UserRole::User]);

        CmsSetting::setMany([
            'theme_primary_color'        => '#ff1122',
            'theme_hover_color'          => '#cc0011',
            'theme_text_color'           => '#fff0f0',
            'admin_btn_primary_bg'       => '#0f766e',
            'admin_btn_primary_text'     => '#f0fdfa',
            'admin_btn_primary_hover_bg' => '#115e59',
            'admin_btn_primary_border'   => '#14b8a6',
        ]);

        // Admin visiting /admin/settings gets body.admin-area and admin button CSS rules
        $adminResponse = $this->actingAs($admin)->get('/admin/settings');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('admin-area', false);
        $adminResponse->assertSee('--admin-btn-bg:#0f766e', false);
        $adminResponse->assertSee('--admin-btn-text:#f0fdfa', false);
        $adminResponse->assertSee('--admin-btn-hover-bg:#115e59', false);
        $adminResponse->assertSee('--admin-btn-border:#14b8a6', false);
        $adminResponse->assertSee('body.admin-area button[class*=from-indigo-600]', false);
        $adminResponse->assertSee('body:not(.admin-area) .bg-indigo-600', false);

        // Admin visiting storefront /shop must NOT get body.admin-area (storefront primary theme applies)
        $shopResponse = $this->actingAs($admin)->get('/shop');
        $shopResponse->assertStatus(200);
        $shopResponse->assertDontSee('selection:text-white admin-area"', false);
        $shopResponse->assertSee('--theme-primary:#f12', false);

        // Regular customer visiting dashboard must NOT get admin-area class on body
        $customerResponse = $this->actingAs($customer)->get('/dashboard');
        $customerResponse->assertStatus(200);
        $customerResponse->assertDontSee('selection:text-white admin-area"', false);
    }

    public function test_admin_can_save_admin_button_styling_settings_cleanly(): void
    {
        $admin = User::factory()->create(['role_id' => UserRole::Admin]);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('admin_btn_primary_bg', '#0d9488')
            ->set('admin_btn_primary_text', '#ffffff')
            ->set('admin_btn_primary_hover_bg', '#0f766e')
            ->set('admin_btn_primary_border', '#0d9488')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'Settings saved successfully.', type: 'success');

        $this->assertSame('#0d9488', CmsSetting::get('admin_btn_primary_bg'));
        $this->assertSame('#ffffff', CmsSetting::get('admin_btn_primary_text'));
        $this->assertSame('#0f766e', CmsSetting::get('admin_btn_primary_hover_bg'));
        $this->assertSame('#0d9488', CmsSetting::get('admin_btn_primary_border'));
    }

    public function test_shop_breadcrumb_home_link_does_not_use_wire_navigate_and_pagination_colors_render_on_shop(): void
    {
        $admin = User::factory()->create(['role_id' => UserRole::Admin]);

        // Seed stale css_var_pagination_* defaults to verify /admin/settings values take precedence
        CmsSetting::setMany([
            'show_shop_breadcrumbs'            => '1',
            'css_var_pagination_active_bg'     => '#4f46e5',
            'css_var_pagination_active_text'   => '#ffffff',
            'css_var_pagination_inactive_bg'   => '#ffffff',
            'css_var_pagination_inactive_text' => '#334155',
            'css_var_pagination_hover_bg'      => '#e0e7ff',
        ]);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('pagination_active_bg', '#b91c1c')
            ->set('pagination_active_text', '#fef2f2')
            ->set('pagination_inactive_bg', '#1e293b')
            ->set('pagination_inactive_text', '#e2e8f0')
            ->set('pagination_hover_bg', '#fecaca')
            ->call('save')
            ->assertHasNoErrors();

        $compiledCss = HeaderFooterCssManager::generateCompiledCss();
        $this->assertStringContainsString('--pagination-active-bg:#b91c1c', $compiledCss);
        $this->assertStringContainsString('--pagination-active-text:#fef2f2', $compiledCss);
        $this->assertStringContainsString('--pagination-inactive-bg:#1e293b', $compiledCss);
        $this->assertStringContainsString('--pagination-inactive-text:#e2e8f0', $compiledCss);
        $this->assertStringContainsString('--pagination-hover-bg:#fecaca', $compiledCss);

        // Verify cascade order: inactive < hover < active so hover & active are never overwritten
        $inactivePos = strpos($compiledCss, 'var(--pagination-inactive-bg');
        $hoverPos    = strpos($compiledCss, 'var(--pagination-hover-bg');
        $activePos   = strpos($compiledCss, 'body nav[role=navigation] .pagination-unit [aria-current=page]');
        $this->assertNotFalse($inactivePos);
        $this->assertNotFalse($hoverPos);
        $this->assertNotFalse($activePos);
        $this->assertLessThan($hoverPos, $inactivePos);
        $this->assertLessThan($activePos, $hoverPos);

        // Verify /shop page renders pagination vars and Home breadcrumb WITHOUT wire:navigate
        $response = $this->get('/shop');
        $response->assertStatus(200);
        $response->assertSee('--pagination-active-bg:#b91c1c', false);
        $response->assertSee('--pagination-inactive-bg:#1e293b', false);
        $response->assertSee('--pagination-hover-bg:#fecaca', false);
        $response->assertSee('<a href="' . url('/') . '" class="text-slate-500', false);
        $response->assertDontSee('<a href="' . url('/') . '" wire:navigate', false);
    }

    public function test_active_filter_pills_and_clear_filters_custom_styling_applies_on_shop(): void
    {
        $admin = User::factory()->create(['role_id' => UserRole::Admin]);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('shop_active_filter_pill_bg', '#0f172a')
            ->set('shop_active_filter_pill_text', '#f8fafc')
            ->set('shop_active_filter_pill_border', '#38bdf8')
            ->set('shop_active_filter_pill_remove_hover', '#facc15')
            ->set('shop_clear_filters_color', '#0ea5e9')
            ->set('shop_clear_filters_hover_color', '#0284c7')
            ->set('shop_active_filter_custom_css', '.shop-active-filter-pill { border-radius: 6px !important; }')
            ->call('save')
            ->assertHasNoErrors();

        $compiledCss = HeaderFooterCssManager::generateCompiledCss();
        $this->assertStringContainsString('body .shop-active-filter-pill,html.dark body .shop-active-filter-pill{background-color:#0f172a!important;color:#f8fafc!important;border-color:#38bdf8!important}', $compiledCss);
        $this->assertStringContainsString('body .shop-active-filter-pill-remove:hover,html.dark body .shop-active-filter-pill-remove:hover{color:#facc15!important}', $compiledCss);
        $this->assertStringContainsString('body .shop-clear-filters-link,html.dark body .shop-clear-filters-link{color:#0ea5e9!important}', $compiledCss);
        $this->assertStringContainsString('body .shop-clear-filters-link:hover,html.dark body .shop-clear-filters-link:hover{color:#0284c7!important}', $compiledCss);
        $this->assertStringContainsString('.shop-active-filter-pill{border-radius:6px!important}', $compiledCss);

        // Verify /shop with an active search filter renders the custom-styled pill & clear link classes
        $response = $this->get('/shop?search=widget');
        $response->assertStatus(200);
        $response->assertSee('shop-active-filters-bar', false);
        $response->assertSee('shop-active-filter-pill', false);
        $response->assertSee('shop-active-filter-pill-remove', false);
        $response->assertSee('shop-clear-filters-link', false);
        $response->assertSee('background-color:#0f172a!important', false);
        $response->assertSee('color:#0ea5e9!important', false);
    }

    public function test_categories_plugin_image_shape_defaults_to_circle_and_can_be_overridden_via_custom_css(): void
    {
        Category::create([
            'name'                    => 'Electronics',
            'slug'                    => 'electronics',
            'parent_id'               => null,
            'is_visible_in_menu'      => true,
            'category_image'          => '/storage/categories/electronics.png',
            'display_label_in_plugins'=> true,
            'display_image_in_plugins'=> true,
            'sort_order'              => 1,
        ]);

        $plugin = Plugin::create([
            'name'              => 'Top Level Categories Display (2026)',
            'version'           => '1.0',
            'type'              => 'display',
            'author'            => 'Built-in',
            'filename'          => 'categories_2026',
            'install_type'      => 1,
            'shortcode'         => 'categories-2026',
            'activation_status' => 1,
        ]);

        PluginSetting::create([
            'plugin_id'   => $plugin->id,
            'field_name'  => 'custom_css',
            'field_value' => '.categories-plugin-image-wrap { border-radius: 8px; }',
        ]);

        $renderer = new CategoriesPlugin();

        foreach (['grid', 'slider'] as $mode) {
            $html = $renderer->render(['display' => $mode], $plugin->fresh());
            $this->assertStringContainsString('categories-plugin-image-wrap', $html);
            $this->assertStringNotContainsString('rounded-full', $html);
            $this->assertStringNotContainsString('w-20 h-20', $html);

            $basePos   = strpos($html, '.categories-plugin-image-wrap{width:100%;border-radius:9999px}');
            $customPos = strpos($html, '.categories-plugin-image-wrap{border-radius:8px}');
            $this->assertNotFalse($basePos);
            $this->assertNotFalse($customPos);
            $this->assertLessThan($customPos, $basePos);
        }
    }

    public function test_advanced_filter_attribute_checkbox_toggles_individual_option_without_boolean_reset(): void
    {
        CmsSetting::setMany([
            'enable_advanced_shop_search'            => '1',
            'enable_advanced_shop_search_attributes' => '1',
        ]);

        $redShirt = Product::create(['title' => 'Red Cotton Tee', 'seo_slug' => 'red-cotton-tee']);
        ProductVariant::create([
            'product_id'      => $redShirt->id,
            'sku'             => 'TEE-RED-M',
            'public_price'    => 25.00,
            'wholesale_price' => 15.00,
            'attributes'      => json_encode(['Color' => 'Red', 'Size' => 'M']),
        ]);

        $blueShirt = Product::create(['title' => 'Blue Cotton Tee', 'seo_slug' => 'blue-cotton-tee']);
        ProductVariant::create([
            'product_id'      => $blueShirt->id,
            'sku'             => 'TEE-BLUE-L',
            'public_price'    => 25.00,
            'wholesale_price' => 15.00,
            'attributes'      => json_encode(['Color' => 'Blue', 'Size' => 'L']),
        ]);

        Livewire::test(ShopCatalog::class)
            ->call('loadDrawerFilters')
            ->assertDontSeeHtml('wire:model.live="selectedAttributes.')
            ->assertSeeHtml('toggleSelectedAttribute(')
            ->call('toggleSelectedAttribute', 'Color', 'Red')
            ->assertSet('selectedAttributes', ['Color' => ['Red']])
            ->assertSee('Red Cotton Tee')
            ->assertDontSee('Blue Cotton Tee')
            ->call('toggleSelectedAttribute', 'Color', 'Blue')
            ->assertSet('selectedAttributes', ['Color' => ['Red', 'Blue']])
            ->assertSee('Red Cotton Tee')
            ->assertSee('Blue Cotton Tee')
            ->call('toggleSelectedAttribute', 'Color', 'Red')
            ->assertSet('selectedAttributes', ['Color' => ['Blue']])
            ->assertDontSee('Red Cotton Tee')
            ->assertSee('Blue Cotton Tee')
            ->call('toggleSelectedAttribute', 'Color', 'Blue')
            ->assertSet('selectedAttributes', []);
    }

    public function test_header_css_reference_cleans_unused_top_nav_vars_and_nav_builder_includes_categories_and_brands_css_references(): void
    {
        $admin = User::factory()->create(['role_id' => UserRole::Admin]);

        // 1. Default Header CSS reference removes dead --top-nav-menu-* vars and points to /admin/nav-builder/1/edit
        $defaultHeaderCss = HeaderFooterCssManager::getDefaultHeaderCss();
        $this->assertStringContainsString('/admin/nav-builder/1/edit', $defaultHeaderCss);
        $this->assertStringNotContainsString('--top-nav-menu-desktop-drop-down-background-color', $defaultHeaderCss);
        $this->assertStringNotContainsString('--top-nav-menu-mobile-font-size', $defaultHeaderCss);
        $this->assertStringContainsString('--top-nav-container-background', $defaultHeaderCss);

        // 2. Nav Builder Appearance tab exposes Store Categories & Brands Mega Menu CSS references
        $menu = NavMenu::create([
            'name'         => 'Main Menu',
            'slug'         => 'main-menu',
            'is_primary'   => true,
            'is_active'    => true,
            'color_scheme' => 'default',
            'sticky'       => true,
            'show_logo'    => true,
            'alignment'    => 'left',
        ]);

        Livewire::actingAs($admin)
            ->test(AdminNavMenuEdit::class, ['menu' => $menu])
            ->set('activeTab', 'appearance')
            ->assertSee('.nav-categories-dropdown')
            ->assertSee('.nav-categories-subitem')
            ->assertSee('.nav-brands-mega-menu')
            ->assertSee('.nav-brands-logo-wrap')
            ->set('menuCustomCss', '.nav-brands-mega-menu { width: 40rem !important; }')
            ->call('saveAppearance')
            ->assertHasNoErrors();

        $this->assertSame('.nav-brands-mega-menu { width: 40rem !important; }', $menu->fresh()->custom_css);

        // 3. CategoryMenuWidget & PublicBrandsMenu render the documented semantic CSS classes
        Livewire::test(CategoryMenuWidget::class)
            ->assertSeeHtml('nav-categories-menu')
            ->assertSeeHtml('nav-categories-dropdown');

        Livewire::test(PublicBrandsMenu::class)
            ->assertSeeHtml('nav-brands-menu')
            ->assertSeeHtml('nav-brands-mega-menu');
    }
}
