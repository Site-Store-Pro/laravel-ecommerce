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

class ProductGallerySwipeTest extends TestCase
{
    use DatabaseTransactions;

    private function createProductWithImages(int $layoutType = 1): array
    {
        $suffix = rand(10000, 99999);
        $product = Product::create([
            'active'            => true,
            'show_in_results'   => true,
            'title'             => 'Swipe Gallery Product ' . $suffix,
            'meta_title'        => 'Swipe Gallery Product',
            'short_description' => 'Product with multiple gallery images',
            'seo_slug'          => 'swipe-gallery-product-' . $suffix,
            'quick_shop_active' => true,
            'layout_type'       => $layoutType,
        ]);

        $variant = ProductVariant::create([
            'product_id'      => $product->id,
            'sku'             => 'SWIPE-' . $suffix,
            'public_price'    => 49.99,
            'wholesale_price' => 39.99,
            'shipping'        => 1,
            'download_item'   => 0,
        ]);

        $img1 = ProductImage::create([
            'variant_id'     => $variant->id,
            'thumbnail_path' => 'images/thumbnails/swipe-1-thumb.jpg',
            'main_path'      => 'images/mains/swipe-1-main.jpg',
            'zoom_path'      => 'images/zooms/swipe-1-zoom.jpg',
            'image_alt'      => 'First Angle',
            'active'         => 1,
        ]);

        $img2 = ProductImage::create([
            'variant_id'     => $variant->id,
            'thumbnail_path' => 'images/thumbnails/swipe-2-thumb.jpg',
            'main_path'      => 'images/mains/swipe-2-main.jpg',
            'zoom_path'      => 'images/zooms/swipe-2-zoom.jpg',
            'image_alt'      => 'Second Angle',
            'active'         => 1,
        ]);

        return [$product, $variant, $img1, $img2];
    }

    public function test_product_details_page_gallery_and_lightbox_include_swipe_handlers(): void
    {
        [$product] = $this->createProductWithImages(1);

        $component = Livewire::test(ProductDetails::class, ['seo_link' => $product->seo_slug]);

        $component
            // Main gallery touch & mouse swipe bindings
            ->assertSeeHtml("startSwipe(\$event, 'main', 'touch')")
            ->assertSeeHtml("moveSwipe(\$event, 'main', 'touch')")
            ->assertSeeHtml("endSwipe(\$event, 'main', 'touch')")
            ->assertSeeHtml("startSwipe(\$event, 'main', 'mouse')")
            ->assertSeeHtml('style="touch-action: pan-y;"')
            ->assertSeeHtml("swipeImageStyle('main')")
            // Zoom lightbox touch & mouse swipe bindings
            ->assertSeeHtml("startSwipe(\$event, 'lightbox', 'touch')")
            ->assertSeeHtml("moveSwipe(\$event, 'lightbox', 'touch')")
            ->assertSeeHtml("endSwipe(\$event, 'lightbox', 'touch')")
            ->assertSeeHtml("startSwipe(\$event, 'lightbox', 'mouse')")
            ->assertSeeHtml("swipeImageStyle('lightbox')")
            ->assertSeeHtml('handleLightboxBackdropClick()')
            // Keyboard & drag polish
            ->assertSeeHtml('@keydown.arrow-left.window')
            ->assertSeeHtml('@keydown.arrow-right.window')
            ->assertSeeHtml('draggable="false"')
            // Both images present in gallery JSON
            ->assertSeeHtml('swipe-1-main.jpg')
            ->assertSeeHtml('swipe-2-main.jpg');
    }

    public function test_quick_shop_modal_gallery_and_lightbox_include_swipe_handlers(): void
    {
        [$product] = $this->createProductWithImages(2);

        $component = Livewire::test(QuickShopModal::class)
            ->dispatch('open-quick-shop', ['productId' => $product->id])
            ->assertSet('showModal', true);

        $component
            // Main gallery swipe in Quick Shop modal
            ->assertSeeHtml("startSwipe(\$event, 'main', 'touch')")
            ->assertSeeHtml("moveSwipe(\$event, 'main', 'touch')")
            ->assertSeeHtml("endSwipe(\$event, 'main', 'touch')")
            ->assertSeeHtml("startSwipe(\$event, 'main', 'mouse')")
            // Zoom lightbox swipe from Quick Shop modal
            ->assertSeeHtml("startSwipe(\$event, 'lightbox', 'touch')")
            ->assertSeeHtml("moveSwipe(\$event, 'lightbox', 'touch')")
            ->assertSeeHtml("endSwipe(\$event, 'lightbox', 'touch')")
            ->assertSeeHtml("startSwipe(\$event, 'lightbox', 'mouse')")
            ->assertSeeHtml('swipe-1-main.jpg')
            ->assertSeeHtml('swipe-2-main.jpg');
    }
}
