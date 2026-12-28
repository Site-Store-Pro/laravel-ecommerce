<?php

namespace App\Observers;

use App\Models\ProductVariant;
use App\Services\VisperitySyncService;

class VisperityProductVariantObserver
{
    public function saved(ProductVariant $variant): void
    {
        if (!empty($variant->product_id)) {
            app(VisperitySyncService::class)->queueProductById((int) $variant->product_id, 'patch');
        }
    }

    public function deleted(ProductVariant $variant): void
    {
        if (!empty($variant->product_id)) {
            app(VisperitySyncService::class)->queueProductById((int) $variant->product_id, 'patch');
        }
    }
}
