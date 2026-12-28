<?php

namespace App\Observers;

use App\Models\KbArticle;
use App\Services\VisperitySyncService;

class VisperityKbArticleObserver
{
    public function created(KbArticle $article): void
    {
        app(VisperitySyncService::class)->queueKbArticle($article, 'post');
    }

    public function updated(KbArticle $article): void
    {
        $service = app(VisperitySyncService::class);

        if ($article->wasChanged('article_active') && (int) $article->article_active !== 1) {
            $service->queueDeactivate('kb', (int) $article->id, (string) $article->title);
            return;
        }

        $service->queueKbArticle($article, 'patch');
    }

    public function deleted(KbArticle $article): void
    {
        app(VisperitySyncService::class)->queueDelete('kb', (int) $article->id, (string) $article->title);
    }
}
