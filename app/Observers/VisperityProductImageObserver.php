<?php

namespace App\Observers;

use App\Models\ProductImage;
use App\Services\VisperitySyncService;

class VisperityProductImageObserver
{
    public function saved(ProductImage $image): void
    {
        $this->queueParentProduct($image);
    }

    public function deleted(ProductImage $image): void
    {
        $this->queueParentProduct($image);
    }

    protected function queueParentProduct(ProductImage $image): void
    {
        $productId = $image->variant?->product_id;

        if (empty($productId) && !empty($image->variant_id)) {
            $productId = \App\Models\ProductVariant::where('id', $image->variant_id)->value('product_id');
        }

        if (!empty($productId)) {
            app(VisperitySyncService::class)->queueProductById((int) $productId, 'patch');
        }
    }
}
