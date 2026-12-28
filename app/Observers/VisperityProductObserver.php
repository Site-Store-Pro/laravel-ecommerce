<?php

namespace App\Observers;

use App\Models\Product;
use App\Services\VisperitySyncService;

class VisperityProductObserver
{
    public function created(Product $product): void
    {
        app(VisperitySyncService::class)->queueProduct($product, 'post');
    }

    public function updated(Product $product): void
    {
        $service = app(VisperitySyncService::class);

        if ($product->wasChanged('active') && !$product->active) {
            $service->queueDeactivate('product', (int) $product->id, (string) ($product->meta_title ?: $product->title));
            return;
        }

        $service->queueProduct($product, 'patch');
    }

    public function deleted(Product $product): void
    {
        app(VisperitySyncService::class)->queueDelete('product', (int) $product->id, (string) ($product->meta_title ?: $product->title));
    }
}
