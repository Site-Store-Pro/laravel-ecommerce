<?php

namespace Tests\Feature;

use App\Livewire\ProductDetails;
use App\Livewire\QuickShopModal;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class DirectOrderMatrixThumbnailsTest extends TestCase
{
    use DatabaseTransactions;

    private function createMatrixProduct(string $multiVariantLayout = 'table'): Product
    {
        $suffix = rand(10000, 99999);
        $product = Product::create([
            'active'                   => true,
            'show_in_results'          => true,
            'title'                    => 'Direct Order Matrix Product ' . $suffix,
            'meta_title'               => 'Direct Order Matrix Product',
            'short_description'        => 'Product with direct order matrix variants',
            'seo_slug'                 => 'direct-order-matrix-' . $suffix,
            'quick_shop_active'        => true,
            'enable_multi_variant_add' => true,
            'multi_variant_layout'     => $multiVariantLayout,
            'layout_type'              => 1,
        ]);

        // Variant 1: has search_image = 1
        $v1 = ProductVariant::create([
            'product_id'          => $product->id,
            'sku'                 => 'MTX-1-' . $suffix,
            'variant_custom_name' => 'Option One',
            'public_price'        => 19.99,
            'wholesale_price'     => 14.99,
            'sort_order'          => 1,
        ]);
        ProductImage::create([
            'variant_id'     => $v1->id,
            'thumbnail_path' => 'images/thumbnails/matrix-v1-thumb.jpg',
            'main_path'      => 'images/mains/matrix-v1-main.jpg',
            'active'         => 1,
            'search_image'   => 1,
        ]);

        // Variant 2: active = 1, search_image = 0 (typical for non-first variants)
        $v2 = ProductVariant::create([
            'product_id'          => $product->id,
            'sku'                 => 'MTX-2-' . $suffix,
            'variant_custom_name' => 'Option Two',
            'public_price'        => 24.99,
            'wholesale_price'     => 18.99,
            'sort_order'          => 2,
        ]);
        ProductImage::create([
            'variant_id'     => $v2->id,
            'thumbnail_path' => 'images/thumbnails/matrix-v2-thumb.jpg',
            'main_path'      => 'images/mains/matrix-v2-main.jpg',
            'active'         => 1,
            'search_image'   => 0,
        ]);

        // Variant 3: active = 1, search_image = 0, no thumbnail_path (falls back to main_path)
        $v3 = ProductVariant::create([
            'product_id'          => $product->id,
            'sku'                 => 'MTX-3-' . $suffix,
            'variant_custom_name' => 'Option Three',
            'public_price'        => 29.99,
            'wholesale_price'     => 22.99,
            'sort_order'          => 3,
        ]);
        ProductImage::create([
            'variant_id'     => $v3->id,
            'thumbnail_path' => null,
            'main_path'      => 'images/mains/matrix-v3-main.jpg',
            'active'         => 1,
            'search_image'   => 0,
        ]);

        // Variant 4: only inactive image — should NOT return an image URL
        $v4 = ProductVariant::create([
            'product_id'          => $product->id,
            'sku'                 => 'MTX-4-' . $suffix,
            'variant_custom_name' => 'Option Four Inactive Img',
            'public_price'        => 34.99,
            'wholesale_price'     => 25.99,
            'sort_order'          => 4,
        ]);
        ProductImage::create([
            'variant_id'     => $v4->id,
            'thumbnail_path' => 'images/thumbnails/matrix-v4-inactive.jpg',
            'main_path'      => 'images/mains/matrix-v4-inactive.jpg',
            'active'         => 0,
            'search_image'   => 0,
        ]);

        return $product;
    }

    public function test_variant_thumbnail_url_falls_back_to_active_image_when_not_search_image(): void
    {
        $product = $this->createMatrixProduct('table');
        $product->load('variants.images');

        $variants = $product->variants->values();

        $this->assertStringContainsString('matrix-v1-thumb.jpg', (string) $variants[0]->thumbnailImageUrl());
        $this->assertStringContainsString('matrix-v2-thumb.jpg', (string) $variants[1]->thumbnailImageUrl());
        $this->assertStringContainsString('matrix-v3-main.jpg', (string) $variants[2]->thumbnailImageUrl());
        $this->assertNull($variants[3]->thumbnailImageUrl());
    }

    public function test_product_details_page_direct_order_matrix_shows_thumbnails_for_all_variants(): void
    {
        $product = $this->createMatrixProduct('table');

        Livewire::test(ProductDetails::class, ['seo_link' => $product->seo_slug])
            ->assertSeeHtml('matrix-v1-thumb.jpg')
            ->assertSeeHtml('matrix-v2-thumb.jpg')
            ->assertSeeHtml('matrix-v3-main.jpg')
            ->assertDontSeeHtml('matrix-v4-inactive.jpg');
    }

    public function test_quick_shop_modal_direct_order_matrix_grid_shows_thumbnails_for_all_variants(): void
    {
        $product = $this->createMatrixProduct('grid');

        Livewire::test(QuickShopModal::class)
            ->dispatch('open-quick-shop', ['productId' => $product->id])
            ->assertSet('showModal', true)
            ->assertSeeHtml('matrix-v1-thumb.jpg')
            ->assertSeeHtml('matrix-v2-thumb.jpg')
            ->assertSeeHtml('matrix-v3-main.jpg')
            ->assertDontSeeHtml('matrix-v4-inactive.jpg');
    }
}
