<?php

namespace App\Livewire;

use App\Models\CmsSetting;
use App\Models\KbArticle;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.public')]
class KbLanding extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[On('kb-search-updated')]
    public function updateSearch($query): void
    {
        $this->search = $query;
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $customKbSearchJs = trim((string) CmsSetting::get('kb_custom_search_js', ''));
        $searchTerm = trim($this->search);
        $hideDefaultSearchResults = $customKbSearchJs !== '' && $searchTerm !== '';

        if ($hideDefaultSearchResults) {
            $articles = collect();
            $categories = collect();
        } else {
            $baseQuery = KbArticle::query()
                ->withCurrentTranslations()
                ->where('article_active', 1);

            if ($searchTerm !== '') {
                $articles = $baseQuery
                    ->where(function ($inner) use ($searchTerm) {
                        $inner->where('title', 'like', '%' . $searchTerm . '%')
                              ->orWhere('article_content', 'like', '%' . $searchTerm . '%');
                    })
                    ->orderBy('sort_order')
                    ->paginate(10);
            } else {
                $articles = $baseQuery
                    ->orderByDesc('kb_rating')
                    ->take(15)
                    ->get();
            }

            $categories = collect();
            if ($searchTerm === '') {
                $categories = \App\Models\KbCategory::with(['articles' => function($q) {
                    $q->withCurrentTranslations()->where('article_active', 1)->orderBy('sort_order', 'asc');
                }])->withCurrentTranslations()->orderBy('sort_order', 'asc')->get();
            }
        }

        return view('livewire.kb-landing', [
            'articles' => $articles,
            'categories' => $categories,
            'customKbSearchJs' => $customKbSearchJs,
            'hideDefaultSearchResults' => $hideDefaultSearchResults,
        ]);
    }
}
