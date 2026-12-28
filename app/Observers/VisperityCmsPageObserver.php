<?php

namespace App\Observers;

use App\Models\CmsPage;
use App\Services\VisperitySyncService;

class VisperityCmsPageObserver
{
    public function created(CmsPage $page): void
    {
        app(VisperitySyncService::class)->queueCmsPage($page, 'post');
    }

    public function updated(CmsPage $page): void
    {
        $service = app(VisperitySyncService::class);

        if ($page->wasChanged('is_active') && !$page->is_active) {
            $service->queueDeactivate('cms', (int) $page->id, (string) ($page->meta_title ?: $page->title));
            return;
        }

        $service->queueCmsPage($page, 'patch');
    }

    public function deleted(CmsPage $page): void
    {
        app(VisperitySyncService::class)->queueDelete('cms', (int) $page->id, (string) ($page->meta_title ?: $page->title));
    }
}
