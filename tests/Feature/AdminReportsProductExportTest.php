<?php

namespace Tests\Feature;

use App\Livewire\AdminReports;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductInventory;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdminReportsProductExportTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        DB::table('user_roles')->insertOrIgnore(['id' => 3, 'name' => 'Admin']);

        return User::factory()->create(['role_id' => 3]);
    }

    public function test_export_products_csv_includes_variant_images_prices_attributes_and_stock(): void
    {
        $admin = $this->createAdminUser();

        $brand = Brand::create([
            'name' => 'Acme Co',
            'slug' => 'acme-co',
            'is_visible_in_menu' => true,
        ]);

        $category = Category::create([
            'name' => 'Apparel',
            'slug' => 'apparel',
            'is_visible_in_menu' => true,
        ]);

        $product = Product::create([
            'title' => 'Classic Cotton Tee',
            'short_description' => 'Soft cotton tee',
            'long_description' => '<p>100% organic cotton</p>',
            'seo_slug' => 'classic-cotton-tee',
            'brand_id' => $brand->id,
            'variant_label' => 'Choose Size:',
        ]);
        $product->categories()->attach($category->id);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'TEE-BLK-M',
            'variant_custom_name' => 'Black Medium',
            'public_price' => 29.99,
            'wholesale_price' => 14.50,
            'attributes' => json_encode(['Color' => 'Black', 'Size' => 'Medium']),
        ]);

        ProductInventory::create([
            'variant_id' => $variant->id,
            'quantity_available' => 42,
            'reserved_stock' => 2,
        ]);

        ProductImage::create([
            'variant_id' => $variant->id,
            'thumbnail_path' => 'https://cdn.example.com/tee-thumb.jpg',
            'main_path' => 'https://cdn.example.com/tee-main.jpg',
            'zoom_path' => 'https://cdn.example.com/tee-zoom-1.jpg',
            'image_url_source' => 1,
            'search_image' => 1,
            'active' => 1,
        ]);

        ProductImage::create([
            'variant_id' => $variant->id,
            'thumbnail_path' => 'https://cdn.example.com/tee-thumb-2.jpg',
            'main_path' => 'https://cdn.example.com/tee-main-2.jpg',
            'zoom_path' => 'https://cdn.example.com/tee-zoom-2.jpg',
            'image_url_source' => 1,
            'search_image' => 0,
            'active' => 1,
        ]);

        // Inactive image should not be included
        ProductImage::create([
            'variant_id' => $variant->id,
            'thumbnail_path' => 'https://cdn.example.com/inactive.jpg',
            'main_path' => 'https://cdn.example.com/inactive.jpg',
            'zoom_path' => 'https://cdn.example.com/inactive-zoom.jpg',
            'image_url_source' => 1,
            'search_image' => 0,
            'active' => 0,
        ]);

        // Product without variants
        Product::create([
            'title' => 'Empty Draft Product',
            'short_description' => 'No variants yet',
            'long_description' => '',
            'seo_slug' => 'empty-draft-product',
        ]);

        $expectedFilename = 'products_export_' . now()->format('Y-m-d') . '.csv';

        $component = Livewire::actingAs($admin)
            ->test(AdminReports::class)
            ->call('exportProducts')
            ->assertFileDownloaded($expectedFilename);

        $downloadEffect = $component->effects['download'] ?? null;
        $this->assertNotNull($downloadEffect);

        $csvContent = base64_decode($downloadEffect['content']);
        $lines = array_map('str_getcsv', array_filter(explode("\n", trim($csvContent))));

        // Header + 2 data rows
        $this->assertCount(3, $lines);
        $this->assertEquals('Title', $lines[0][0]);
        $this->assertEquals('Stock Quantity', $lines[0][16]);

        // Row 1: Classic Cotton Tee variant
        $row1 = $lines[1];
        $this->assertEquals('Classic Cotton Tee', $row1[0]);
        $this->assertEquals('Soft cotton tee', $row1[1]);
        $this->assertEquals('<p>100% organic cotton</p>', $row1[2]);
        $this->assertEquals('Apparel', $row1[3]);
        $this->assertEquals('Acme Co', $row1[4]);
        $this->assertEquals('29.99', $row1[5]);
        $this->assertEquals('14.50', $row1[6]);
        $this->assertEquals('https://cdn.example.com/tee-thumb.jpg', $row1[7]);
        $this->assertEquals('https://cdn.example.com/tee-main.jpg', $row1[8]);
        $this->assertEquals('https://cdn.example.com/tee-zoom-1.jpg, https://cdn.example.com/tee-zoom-2.jpg', $row1[9]);
        $this->assertEquals('1', $row1[10]);
        $this->assertEquals('TEE-BLK-M', $row1[11]);
        $this->assertEquals('Black Medium', $row1[12]);
        $this->assertEquals('Color:Black, Size:Medium', $row1[13]);
        $this->assertEquals('29.99', $row1[14]);
        $this->assertEquals('14.50', $row1[15]);
        $this->assertEquals('42', $row1[16]);

        // Row 2: Product with no variants
        $row2 = $lines[2];
        $this->assertEquals('Empty Draft Product', $row2[0]);
        $this->assertEquals('0.00', $row2[5]);
        $this->assertEquals('', $row2[7]);
        $this->assertEquals('0', $row2[16]);
    }

    public function test_export_products_xlsx_downloads_successfully(): void
    {
        $admin = $this->createAdminUser();

        $product = Product::create([
            'title' => 'Excel Test Item',
            'seo_slug' => 'excel-test-item',
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'XLSX-001',
            'public_price' => 19.99,
            'wholesale_price' => 10.00,
        ]);

        $expectedFilename = 'products_export_' . now()->format('Y-m-d') . '.xlsx';

        Livewire::actingAs($admin)
            ->test(AdminReports::class)
            ->set('productExportFormat', 'xlsx')
            ->call('exportProducts')
            ->assertFileDownloaded($expectedFilename);
    }
}
