<?php

namespace App\Livewire;

use App\Models\KbArticle;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.public')]
class KbArticleShow extends Component
{
    #[Locked]
    public KbArticle $article;

    #[Locked]
    public bool $hasVoted = false;

    public function mount(string $seo_link): void
    {
        $article = KbArticle::withCurrentTranslations()
            ->where('seo_link', $seo_link)
            ->where('article_active', 1)
            ->first();

        if (! $article) {
            abort(404);
        }

        $this->article = $article;
        $this->hasVoted = session()->has('kb_voted_' . $article->id);
    }

    public function rateArticle(int $value): void
    {
        $sessionKey = 'kb_voted_' . $this->article->id;
        if ($this->hasVoted || session()->has($sessionKey) || ! in_array($value, [1, -1], true)) {
            $this->hasVoted = true;
            return;
        }

        $this->article->increment('kb_rating', $value);
        session()->put($sessionKey, true);
        $this->hasVoted = true;
    }

    public function render(): View
    {
        return view('livewire.kb-article-show')
            ->layoutData([
                'metaTitle'       => $this->article->title,
                'title'           => $this->article->title,
                'metaDescription' => $this->article->meta_description,
                'canonicalUrl'    => url('/kb/' . $this->article->seo_link),
            ]);
    }
}
