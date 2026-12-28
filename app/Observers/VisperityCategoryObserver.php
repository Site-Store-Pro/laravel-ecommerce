<?php

namespace App\Observers;

use App\Models\Category;
use App\Services\VisperitySyncService;

class VisperityCategoryObserver
{
    public function created(Category $category): void
    {
        app(VisperitySyncService::class)->queueCategory($category, 'post');
    }

    public function updated(Category $category): void
    {
        $service = app(VisperitySyncService::class);

        if ($category->wasChanged('is_visible_in_menu') && !$category->is_visible_in_menu) {
            $service->queueDeactivate('category', (int) $category->id, (string) $category->name);
            return;
        }

        $service->queueCategory($category, 'patch');
    }

    public function deleted(Category $category): void
    {
        app(VisperitySyncService::class)->queueDelete('category', (int) $category->id, (string) $category->name);
    }
}
