<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AdminCmsPageEdit;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SwatchesAndMaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed user_roles required by users.role_id FK
        $roles = [
            ['id' => 1, 'name' => 'customer'],
            ['id' => 2, 'name' => 'wholesale'],
            ['id' => 3, 'name' => 'admin'],
            ['id' => 4, 'name' => 'ticket_manager'],
            ['id' => 5, 'name' => 'order_processor'],
        ];
        foreach ($roles as $role) {
            DB::table('user_roles')->updateOrInsert(['id' => $role['id']], $role);
        }

        CmsSetting::flushCache();
    }

    public function test_swatch_url_resolution_priority_and_secret_encryption(): void
    {
        $variant = new ProductVariant([
            'swatch_image_path' => 'images/swatches/sage.png',
            'swatch_image_url'  => 'https://cdn.example.com/override/sage.webp',
            'swatch_image_s3'   => 0,
        ]);

        // Direct URL always overrides local/S3 path
        $this->assertSame('https://cdn.example.com/override/sage.webp', $variant->swatchImageUrl());

        // Local path resolution when direct URL is empty
        $variant->swatch_image_url = null;
        $this->assertStringEndsWith('/storage/images/swatches/sage.png', $variant->swatchImageUrl());

        // Custom S3 with CDN override
        $variant->swatch_image_s3 = 2;
        $variant->swatch_image_cdn_url = 'https://d111111.cloudfront.net';
        $this->assertSame('https://d111111.cloudfront.net/images/swatches/sage.png', $variant->swatchImageUrl());

        // Custom S3 without CDN (pure string resolution)
        $variant->swatch_image_cdn_url = null;
        $variant->swatch_image_s3_bucket_name = 'my-swatch-bucket';
        $variant->swatch_image_s3_region = 'us-west-2';
        $this->assertSame(
            'https://my-swatch-bucket.s3.us-west-2.amazonaws.com/images/swatches/sage.png',
            $variant->swatchImageUrl()
        );

        // Secret encryption round-trip
        $encrypted = ProductVariant::encryptSwatchSecret('super-secret-aws-key');
        $this->assertStringStartsWith('enc:', $encrypted);
        $this->assertSame('super-secret-aws-key', ProductVariant::decryptSwatchSecret($encrypted));
    }

    public function test_product_unique_swatches_deduplicates_by_color_and_caps_at_8(): void
    {
        $product = Product::create([
            'title'           => 'CloudKnit Hoodie',
            'seo_slug'        => 'cloudknit-hoodie',
            'active'          => 1,
            'show_in_results' => 1,
        ]);

        // 10 colors x 2 sizes = 20 variants (should deduplicate to 10, then cap to 8 + overflow 2)
        $colors = ['Sage', 'Charcoal', 'Oatmeal', 'Navy', 'Terracotta', 'Slate', 'Olive', 'Sand', 'Espresso', 'Ivory'];
        $idx = 1;
        foreach ($colors as $color) {
            foreach (['S', 'M'] as $size) {
                ProductVariant::create([
                    'product_id'       => $product->id,
                    'sku'              => 'CK-' . $idx++,
                    'public_price'     => 98.00,
                    'wholesale_price'  => 58.00,
                    'attributes'       => json_encode(['Color' => $color, 'Size' => $size]),
                    'swatch_image_url' => 'https://cdn.example.com/swatches/' . strtolower($color) . '.png',
                ]);
            }
        }

        // Also add a variant with no swatch
        ProductVariant::create([
            'product_id'      => $product->id,
            'sku'             => 'CK-NOSWATCH',
            'public_price'    => 98.00,
            'wholesale_price' => 58.00,
            'attributes'      => json_encode(['Color' => 'Mystery', 'Size' => 'L']),
        ]);

        $product->load('variants');
        $swatches = $product->getUniqueSwatches(8);

        $this->assertCount(8, $swatches['items']);
        $this->assertSame(2, $swatches['overflow']);
        $this->assertSame(10, $swatches['total']);
        $this->assertSame('Sage', $swatches['items'][0]['label']);

        $colorMap = $product->getColorSwatchMap();
        $this->assertCount(10, $colorMap);
        $this->assertSame('https://cdn.example.com/swatches/navy.png', $colorMap['navy']);
        $this->assertArrayNotHasKey('mystery', $colorMap);
    }

    public function test_store_maintenance_mode_blocks_guests_and_non_admins_but_allows_login_and_role3_admin(): void
    {
        CmsSetting::setMany([
            'store_maintenance_mode'    => '1',
            'store_maintenance_heading' => 'Store Under Construction',
            'store_maintenance_message' => '<p>Opening Friday!</p><script>alert(1)</script>',
        ]);
        CmsSetting::flushCache();

        // 1. Guest hitting /shop sees HTTP 503 with sanitized message only
        $guestShop = $this->get('/shop');
        $guestShop->assertStatus(503);
        $guestShop->assertSee('Store Under Construction');
        $guestShop->assertSee('Opening Friday!');
        $guestShop->assertDontSee('<script>alert(1)</script>', false);
        $guestShop->assertHeader('Retry-After', '3600');

        // 2. Guest hitting /login is still allowed
        $guestLogin = $this->get('/login');
        $guestLogin->assertStatus(200);

        // 3. Logged-in Customer (role_id = 1) still gets HTTP 503
        $customer = new User();
        $customer->forceFill([
            'name'              => 'Retail Shopper',
            'email'             => 'shopper@example.com',
            'password'          => bcrypt('SecretPass123!'),
            'role_id'           => 1,
            'email_verified_at' => now(),
        ]);
        $customer->save();

        $customerShop = $this->actingAs($customer)->get('/shop');
        $customerShop->assertStatus(503);
        $customerShop->assertSee('Store Under Construction');

        // 4. Logged-in Admin (role_id = 3) sees full storefront + admin maintenance reminder banner
        $admin = new User();
        $admin->forceFill([
            'name'              => 'Site Admin',
            'email'             => 'admin@example.com',
            'password'          => bcrypt('SecretPass123!'),
            'role_id'           => UserRole::Admin->value,
            'email_verified_at' => now(),
        ]);
        $admin->save();

        $adminShop = $this->actingAs($admin)->get('/shop');
        $adminShop->assertStatus(200);
        $adminShop->assertSee('Maintenance Mode is active');

        // 5. Turning Maintenance Mode OFF restores normal guest access
        CmsSetting::set('store_maintenance_mode', '0');
        CmsSetting::flushCache();

        $liveShop = $this->get('/shop');
        $liveShop->assertStatus(200);
        $liveShop->assertDontSee('Maintenance Mode is active');
    }

    public function test_cms_page_direct_header_and_background_image_urls_override_uploads_and_clear_cleanly(): void
    {
        $admin = new User();
        $admin->forceFill([
            'name'              => 'CMS Admin',
            'email'             => 'cms-admin@example.com',
            'password'          => bcrypt('SecretPass123!'),
            'role_id'           => UserRole::Admin->value,
            'email_verified_at' => now(),
        ]);
        $admin->save();

        if (!DB::table('cms_layouts')->where('id', 1)->exists()) {
            DB::table('cms_layouts')->insert(['id' => 1, 'name' => 'Full Width', 'code' => 'full_width']);
        }
        if (!DB::table('cms_page_types')->where('id', 1)->exists()) {
            DB::table('cms_page_types')->insert(['id' => 1, 'title' => 'Page']);
        }

        $page = CmsPage::create([
            'title'                  => 'Direct URL Showcase',
            'slug'                   => 'direct-url-showcase',
            'content'                => '<p>Hello world</p>',
            'is_active'              => true,
            'layout_type'            => 1,
            'page_type'              => 1,
            'header_image'           => 'cms/uploaded-header.jpg',
            'header_image_url'       => 'https://cdn.example.com/override-header.jpg',
            'background_image'       => 'cms/uploaded-bg.jpg',
            'background_image_url'   => 'https://cdn.example.com/override-bg.jpg',
            'media_image_s3'         => 2,
            'media_image_region'     => 'us-west-2',
            'media_image_bucket_name'=> 'custom-cms-bucket',
            'media_image_cdn_url'    => 'https://d1234.cloudfront.net',
            'author_id'              => $admin->id,
        ]);

        // Direct URLs take precedence over uploaded paths & S3/CDN
        $this->assertSame('https://cdn.example.com/override-header.jpg', $page->headerImageUrl());
        $this->assertSame('https://cdn.example.com/override-bg.jpg', $page->backgroundImageUrl());

        // Frontend CMS blade renders direct URLs even when uploaded paths are NULL
        $page->update(['header_image' => null, 'background_image' => null]);
        $res = $this->get('/direct-url-showcase');
        $res->assertStatus(200);
        $res->assertSee('https://cdn.example.com/override-header.jpg', false);
        $res->assertSee('https://cdn.example.com/override-bg.jpg', false);

        // Clear actions wipe uploads, direct URLs, and shared S3 upload options
        $this->actingAs($admin);
        Livewire::test(AdminCmsPageEdit::class, ['id' => $page->id])
            ->call('clearHeaderImage')
            ->assertSet('header_image_path', null)
            ->assertSet('header_image_url', null)
            ->call('clearBackgroundImage')
            ->assertSet('background_image_path', null)
            ->assertSet('background_image_url', null)
            ->assertSet('media_image_s3', 0)
            ->assertSet('media_image_bucket_name', null)
            ->assertSet('media_image_cdn_url', null);

        $page->refresh();
        $this->assertNull($page->header_image);
        $this->assertNull($page->header_image_url);
        $this->assertNull($page->background_image);
        $this->assertNull($page->background_image_url);
        $this->assertSame(0, (int) $page->media_image_s3);
        $this->assertNull($page->headerImageUrl());
        $this->assertNull($page->backgroundImageUrl());
    }
}
