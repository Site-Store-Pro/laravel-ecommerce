<?php

namespace App\Livewire;

use App\Models\CmsPage;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CmsPageRating extends Component
{
    #[Locked]
    public int $pageId;

    #[Locked]
    public ?CmsPage $page = null;

    #[Locked]
    public bool $hasVoted = false;

    public function mount(int $pageId): void
    {
        $this->pageId = $pageId;
        $this->page = CmsPage::find($pageId);
        $this->hasVoted = session()->has('cms_page_voted_' . $pageId);
    }

    public function ratePage(int $value): void
    {
        $sessionKey = 'cms_page_voted_' . $this->pageId;
        if ($this->hasVoted || session()->has($sessionKey) || ! in_array($value, [1, -1], true) || ! $this->page) {
            $this->hasVoted = true;
            return;
        }

        $this->page->increment('page_ranking', $value);
        session()->put($sessionKey, true);
        $this->hasVoted = true;
    }

    public function render(): View
    {
        return view('livewire.cms-page-rating');
    }
}
