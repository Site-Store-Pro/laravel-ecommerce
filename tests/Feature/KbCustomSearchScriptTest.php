<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AdminSettings;
use App\Livewire\KbLanding;
use App\Models\CmsSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class KbCustomSearchScriptTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('user_roles')->insertOrIgnore([
            ['id' => 1, 'name' => 'User'],
            ['id' => 2, 'name' => 'Wholesale'],
            ['id' => 3, 'name' => 'Admin'],
        ]);
    }

    public function test_kb_landing_renders_default_search_bar_when_custom_script_is_empty(): void
    {
        CmsSetting::set('kb_custom_search_js', '');

        Livewire::test(KbLanding::class)
            ->assertSeeHtml('id="kb-search"')
            ->assertDontSeeHtml('class="kb-search-form"');
    }

    public function test_admin_can_save_kb_custom_search_script_and_replaces_default_kb_search_form(): void
    {
        $admin = User::factory()->create([
            'role_id'           => UserRole::Admin->value,
            'email_verified_at' => now(),
        ]);

        $script = '<script src="https://cdn.visperity.example/kb-search.js" data-target=".kb-search-form"></script>';

        // Field is visible on /admin/settings
        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Custom Knowledge Base Search Script (JavaScript)')
            ->assertSeeHtml('id="kb_custom_search_js"');

        // Admin saves custom KB search JS via Livewire
        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('kb_custom_search_js', '  ' . $script . '  ')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals($script, CmsSetting::get('kb_custom_search_js'));

        // KB page with custom script and NO search query: hides default search bar, keeps Browse by Category & Most Popular list
        Livewire::withQueryParams([])
            ->test(KbLanding::class)
            ->assertDontSeeHtml('id="kb-search"')
            ->assertSee('Browse by Category')
            ->assertSee('Top 15 Most Popular Articles')
            ->assertDontSee('Search Results')
            ->assertSeeHtml('<div class="kb-search-form"></div>')
            ->assertSeeHtml($script);

        // KB page with custom script AND non-empty ?search= query: hides default search results area
        Livewire::withQueryParams(['search' => 'billing'])
            ->test(KbLanding::class)
            ->assertDontSeeHtml('id="kb-search"')
            ->assertDontSee('Search Results')
            ->assertDontSee('No articles found')
            ->assertDontSee('Top 15 Most Popular Articles')
            ->assertDontSee('Browse by Category')
            ->assertSeeHtml('<div class="kb-search-form"></div>')
            ->assertSeeHtml($script);

        // Also verify full HTTP GET /kb (no search -> keeps popular list) and GET /kb?search=billing (hides results area)
        $this->get('/kb')
            ->assertOk()
            ->assertDontSee('id="kb-search"', false)
            ->assertSee('Top 15 Most Popular Articles')
            ->assertSee('<div class="kb-search-form"></div>', false)
            ->assertSee($script, false);

        $this->get('/kb?search=billing')
            ->assertOk()
            ->assertDontSee('id="kb-search"', false)
            ->assertDontSee('Search Results')
            ->assertDontSee('No articles found')
            ->assertDontSee('Top 15 Most Popular Articles')
            ->assertSee('<div class="kb-search-form"></div>', false)
            ->assertSee($script, false);

        // Clearing the field restores the default KB search form & results section
        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('kb_custom_search_js', '   ')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals('', CmsSetting::get('kb_custom_search_js'));

        Livewire::withQueryParams(['search' => 'billing'])
            ->test(KbLanding::class)
            ->assertSeeHtml('id="kb-search"')
            ->assertSee('Search Results')
            ->assertDontSeeHtml('<div class="kb-search-form"></div>');

        Livewire::withQueryParams([])
            ->test(KbLanding::class)
            ->assertSeeHtml('id="kb-search"')
            ->assertSee('Top 15 Most Popular Articles')
            ->assertDontSeeHtml('<div class="kb-search-form"></div>');
    }
}
