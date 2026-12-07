<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CmsPage;
use App\Models\CmsPageRevision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CmsPageCustomCssLongtextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement("INSERT IGNORE INTO `user_roles` (`id`, `name`, `description`) VALUES
            (1, 'User', 'Customer'),
            (2, 'Wholesale', 'Wholesale'),
            (3, 'Admin', 'Admin')");

        DB::statement("INSERT IGNORE INTO `cms_page_types` (`id`, `title`) VALUES (1, 'Standard Page')");
        DB::statement("INSERT IGNORE INTO `cms_layouts` (`id`, `name`, `code`) VALUES (1, 'Default', 'default')");
    }

    public function test_custom_css_columns_are_longtext_and_store_large_css_payloads(): void
    {
        $this->assertSame('longtext', strtolower(Schema::getColumnType('cms_pages', 'custom_css')));
        $this->assertSame('longtext', strtolower(Schema::getColumnType('cms_page_revisions', 'custom_css')));

        $admin = User::factory()->create(['role_id' => UserRole::Admin->value]);

        // Exceeds MySQL TEXT limit (65,535 bytes)
        $largeCss = str_repeat(".cms-custom-rule { color: #123456; padding: 10px; }\n", 2000);
        $this->assertGreaterThan(65535, strlen($largeCss));

        $page = CmsPage::create([
            'title' => 'Heavy Styled Page',
            'slug' => 'heavy-styled-page',
            'content' => '<p>Styled content</p>',
            'custom_css' => $largeCss,
            'is_active' => true,
            'author_id' => $admin->id,
        ]);

        $revision = CmsPageRevision::create([
            'cms_page_id' => $page->id,
            'title' => $page->title,
            'content' => $page->content,
            'custom_css' => $largeCss,
            'revision_type' => 'manual',
            'author_id' => $admin->id,
        ]);

        $this->assertSame($largeCss, $page->fresh()->custom_css);
        $this->assertSame($largeCss, $revision->fresh()->custom_css);
    }

    public function test_custom_css_columns_remain_nullable(): void
    {
        $admin = User::factory()->create(['role_id' => UserRole::Admin->value]);

        $page = CmsPage::create([
            'title' => 'Minimal Page',
            'slug' => 'minimal-page',
            'content' => '<p>Minimal content</p>',
            'custom_css' => null,
            'is_active' => true,
            'author_id' => $admin->id,
        ]);

        $revision = CmsPageRevision::create([
            'cms_page_id' => $page->id,
            'title' => $page->title,
            'content' => $page->content,
            'custom_css' => null,
            'revision_type' => 'manual',
            'author_id' => $admin->id,
        ]);

        $this->assertNull($page->fresh()->custom_css);
        $this->assertNull($revision->fresh()->custom_css);
    }
}
