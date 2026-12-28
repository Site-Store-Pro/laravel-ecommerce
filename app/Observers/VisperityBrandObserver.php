<?php

namespace App\Observers;

use App\Models\Brand;
use App\Services\VisperitySyncService;

class VisperityBrandObserver
{
    public function created(Brand $brand): void
    {
        app(VisperitySyncService::class)->queueBrand($brand, 'post');
    }

    public function updated(Brand $brand): void
    {
        $service = app(VisperitySyncService::class);

        if ($brand->wasChanged('is_visible_in_menu') && !$brand->is_visible_in_menu) {
            $service->queueDeactivate('brand', (int) $brand->id, (string) $brand->name);
            return;
        }

        $service->queueBrand($brand, 'patch');
    }

    public function deleted(Brand $brand): void
    {
        app(VisperitySyncService::class)->queueDelete('brand', (int) $brand->id, (string) $brand->name);
    }
}
