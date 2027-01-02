<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AdminSettings;
use App\Models\CmsModal;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\Plugin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SitewidePluginShortcodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement("INSERT IGNORE INTO `user_roles` (`id`, `name`, `description`) VALUES
            (1, 'User', 'Customer'),
            (2, 'Wholesale', 'Wholesale'),
            (3, 'Admin', 'Admin')");

        DB::statement("INSERT IGNORE INTO `cms_page_types` (`id`, `title`) VALUES (1, 'Page')");
        DB::statement("INSERT IGNORE INTO `cms_layouts` (`id`, `name`, `code`) VALUES (1, 'Default', 'default')");

        Plugin::create([
            'name'              => 'CMS Modal Display',
            'version'           => '1.0',
            'type'              => 'display',
            'author'            => 'Built-in',
            'filename'          => 'modal_display',
            'install_type'      => 1,
            'shortcode'         => 'modal',
            'activation_status' => 1,
        ]);

        CmsSetting::flushCache();
    }

    public function test_admin_settings_saves_even_when_unrelated_required_settings_are_empty_strings_and_renders_sitewide(): void
    {
        // Simulate legacy/imported empty strings in cms_settings that previously caused silent validation failure
        CmsSetting::setMany([
            'theme_border_radius'       => '',
            'timezone'                  => '',
            'file_icon_pack'            => '',
            'product_image_orientation' => '',
            'coupon_entry_position'     => '',
        ]);

        $admin = User::create([
            'name'              => 'Admin',
            'email'             => 'admin-sw@example.com',
            'password'          => bcrypt('password'),
            'role_id'           => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        $modal = CmsModal::create([
            'title'     => 'Sitewide Demo Notice',
            'body'      => '<p>SITEWIDE_MODAL_MARKER_123</p>',
            'position'  => 'center',
            'max_width' => '600px',
            'auto_open' => true,
            'is_active' => true,
        ]);

        $shortcode = "[plugin:modal id={$modal->id}]";

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('sitewide_plugin_shortcode_enabled', true)
            ->set('sitewide_plugin_shortcode', $shortcode)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(CmsSetting::isEnabled('sitewide_plugin_shortcode_enabled', false));
        $this->assertSame($shortcode, CmsSetting::get('sitewide_plugin_shortcode', ''));

        CmsPage::create([
            'title'       => 'Home',
            'slug'        => 'home',
            'content'     => '<p>Home Body</p>',
            'is_active'   => true,
            'page_type'   => 1,
            'layout_type' => 1,
        ]);

        CmsPage::create([
            'title'       => 'About',
            'slug'        => 'about',
            'content'     => '<p>About Body</p>',
            'is_active'   => true,
            'page_type'   => 1,
            'layout_type' => 1,
        ]);

        // Log out admin so guest routes (/login, /register) render instead of redirecting to /dashboard
        Auth::logout();

        // Loads on Home, CMS, Shop, KB, Cart, Login, Register
        $this->get('/')->assertOk()->assertSee('SITEWIDE_MODAL_MARKER_123', false);
        $this->get('/about')->assertOk()->assertSee('SITEWIDE_MODAL_MARKER_123', false);
        $this->get('/shop')->assertOk()->assertSee('SITEWIDE_MODAL_MARKER_123', false);
        $this->get('/kb')->assertOk()->assertSee('SITEWIDE_MODAL_MARKER_123', false);
        $this->get('/cart')->assertOk()->assertSee('SITEWIDE_MODAL_MARKER_123', false);
        $this->get('/login')->assertOk()->assertSee('SITEWIDE_MODAL_MARKER_123', false);
        $this->get('/register')->assertOk()->assertSee('SITEWIDE_MODAL_MARKER_123', false);

        // Does NOT load on customer dashboard or profile
        $customer = User::create([
            'name'              => 'Customer',
            'email'             => 'cust-sw@example.com',
            'password'          => bcrypt('password'),
            'role_id'           => UserRole::User,
            'email_verified_at' => now(),
        ]);
        $this->actingAs($customer)->get('/dashboard')->assertOk()->assertDontSee('SITEWIDE_MODAL_MARKER_123', false);
        $this->actingAs($customer)->get('/profile')->assertOk()->assertDontSee('SITEWIDE_MODAL_MARKER_123', false);
    }

    public function test_disabled_toggle_suppresses_sitewide_shortcode_and_smart_quotes_normalize(): void
    {
        $modal = CmsModal::create([
            'title'     => 'Smart Quote Modal',
            'body'      => '<p>SMART_QUOTE_MARKER_456</p>',
            'position'  => 'center',
            'auto_open' => true,
            'is_active' => true,
        ]);

        CmsPage::create([
            'title'       => 'Home',
            'slug'        => 'home',
            'content'     => '<p>Home Body</p>',
            'is_active'   => true,
            'page_type'   => 1,
            'layout_type' => 1,
        ]);

        // Toggle OFF: must NOT render even with shortcode saved
        CmsSetting::setMany([
            'sitewide_plugin_shortcode_enabled' => '0',
            'sitewide_plugin_shortcode'         => "[plugin:modal id={$modal->id}]",
        ]);
        $this->get('/')->assertOk()->assertDontSee('SMART_QUOTE_MARKER_456', false);

        // Toggle ON with curly quotes & nbsp: MUST normalize and render
        CmsSetting::setMany([
            'sitewide_plugin_shortcode_enabled' => '1',
            'sitewide_plugin_shortcode'         => "[plugin:modal\u{00A0}id=\u{201C}{$modal->id}\u{201D}]",
        ]);
        $this->get('/')->assertOk()->assertSee('SMART_QUOTE_MARKER_456', false);
    }
}
