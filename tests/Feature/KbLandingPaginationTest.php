<?php

namespace Tests\Feature;

use App\Livewire\KbLanding;
use App\Models\KbArticle;
use App\Models\KbCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class KbLandingPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('user_roles')->insertOrIgnore([
            ['id' => 1, 'name' => 'User'],
            ['id' => 2, 'name' => 'Wholesale'],
            ['id' => 3, 'name' => 'Admin'],
            ['id' => 4, 'name' => 'Order Processor'],
            ['id' => 5, 'name' => 'Ticket Manager'],
        ]);
    }

    private function seedKbArticles(int $count, string $prefix = 'Shipping Guide'): void
    {
        $category = KbCategory::create([
            'name'       => 'General Help',
            'slug'       => 'general-help-' . uniqid(),
            'sort_order' => 1,
        ]);

        for ($i = 1; $i <= $count; $i++) {
            KbArticle::create([
                'title'           => sprintf('%s %02d', $prefix, $i),
                'seo_link'        => sprintf('%s-%02d-%s', strtolower(str_replace(' ', '-', $prefix)), $i, uniqid()),
                'category_id'     => $category->id,
                'article_content' => sprintf('<p>Detailed help content for %s %02d.</p>', $prefix, $i),
                'article_active'  => 1,
                'sort_order'      => $i,
                'kb_rating'       => 100 - $i,
            ]);
        }
    }

    public function test_kb_landing_hides_pagination_before_any_search_is_conducted(): void
    {
        $this->seedKbArticles(20, 'Popular Article');

        // Direct HTTP request to /kb
        $response = $this->get('/kb');
        $response->assertOk();
        $response->assertSee('Top 15 Most Popular Articles');
        $response->assertSee('15 Articles');
        $response->assertSee('Popular Article 01');
        $response->assertSee('Popular Article 15');
        $response->assertDontSee('Pagination Navigation', false);
        $response->assertDontSee('role="navigation"', false);
        $response->assertDontSee('class="pagination-unit', false);

        // Livewire component without search and with whitespace-only search
        $component = Livewire::test(KbLanding::class)
            ->assertViewHas('articles', fn ($articles) => $articles->count() === 15)
            ->assertDontSeeHtml('Pagination Navigation')
            ->assertDontSeeHtml('pagination-unit');

        $component
            ->call('updateSearch', '   ')
            ->assertViewHas('articles', fn ($articles) => $articles->count() === 15)
            ->assertDontSeeHtml('Pagination Navigation')
            ->assertDontSeeHtml('pagination-unit');
    }

    public function test_kb_search_paginates_at_ten_per_page_and_shows_pagination_only_when_needed(): void
    {
        $this->seedKbArticles(14, 'Billing Help');
        $this->seedKbArticles(6, 'Returns Policy');

        // Search matching 14 articles -> 10 on page 1, 4 on page 2, pagination visible
        $component = Livewire::test(KbLanding::class)
            ->call('updateSearch', 'Billing Help')
            ->assertSee('Search Results')
            ->assertSee('14 Articles')
            ->assertViewHas('articles', fn ($articles) => $articles->perPage() === 10 && $articles->count() === 10 && $articles->total() === 14)
            ->assertSee('Billing Help 01')
            ->assertSee('Billing Help 10')
            ->assertDontSee('Billing Help 11')
            ->assertSeeHtml('Pagination Navigation')
            ->assertSeeHtml('pagination-unit');

        // Navigate to page 2 -> remaining 4 articles
        $component
            ->call('gotoPage', 2)
            ->assertViewHas('articles', fn ($articles) => $articles->currentPage() === 2 && $articles->count() === 4)
            ->assertSee('Billing Help 11')
            ->assertSee('Billing Help 14')
            ->assertDontSee('Billing Help 01');

        // Search matching 6 articles (<= 10) -> all 6 shown, no pagination
        $component
            ->call('updateSearch', 'Returns Policy')
            ->assertSee('6 Articles')
            ->assertViewHas('articles', fn ($articles) => $articles->perPage() === 10 && $articles->count() === 6 && $articles->total() === 6)
            ->assertDontSeeHtml('Pagination Navigation')
            ->assertDontSeeHtml('pagination-unit');

        // Clearing search removes pagination and restores popular articles view
        $component
            ->call('updateSearch', '')
            ->assertSee('Top 15 Most Popular Articles')
            ->assertViewHas('articles', fn ($articles) => $articles->count() === 15)
            ->assertDontSeeHtml('Pagination Navigation')
            ->assertDontSeeHtml('pagination-unit');
    }
}
