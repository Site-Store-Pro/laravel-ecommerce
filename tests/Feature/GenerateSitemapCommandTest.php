<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\KbArticle;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class GenerateSitemapCommandTest extends TestCase
{
    use DatabaseTransactions;

    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = storage_path('framework/testing/sitemap_' . uniqid());
        File::ensureDirectoryExists($this->tempDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempDir);
        parent::tearDown();
    }

    public function test_generates_single_sitemap_with_only_public_active_urls(): void
    {
        $suffix = uniqid();

        $activeProduct = Product::create([
            'active'            => true,
            'show_in_results'   => true,
            'title'             => 'Visible Sitemap Product',
            'meta_title'        => 'Visible Sitemap Product',
            'short_description' => 'Desc',
            'seo_slug'          => 'visible-prod-' . $suffix,
        ]);

        $hiddenProduct = Product::create([
            'active'            => true,
            'show_in_results'   => false,
            'title'             => 'Hidden Sitemap Product',
            'meta_title'        => 'Hidden Sitemap Product',
            'short_description' => 'Desc',
            'seo_slug'          => 'hidden-prod-' . $suffix,
        ]);

        $inactiveProduct = Product::create([
            'active'            => false,
            'show_in_results'   => true,
            'title'             => 'Inactive Sitemap Product',
            'meta_title'        => 'Inactive Sitemap Product',
            'short_description' => 'Desc',
            'seo_slug'          => 'inactive-prod-' . $suffix,
        ]);

        $visibleCat = Category::create([
            'name'               => 'Visible Cat ' . $suffix,
            'slug'               => 'visible-cat-' . $suffix,
            'is_visible_in_menu' => true,
            'sort_order'         => 1,
        ]);

        $hiddenCat = Category::create([
            'name'               => 'Hidden Cat ' . $suffix,
            'slug'               => 'hidden-cat-' . $suffix,
            'is_visible_in_menu' => false,
            'sort_order'         => 2,
        ]);

        $visibleBrand = Brand::create([
            'name'               => 'Visible Brand ' . $suffix,
            'slug'               => 'visible-brand-' . $suffix,
            'is_visible_in_menu' => true,
            'sort_order'         => 1,
        ]);

        $hiddenBrand = Brand::create([
            'name'               => 'Hidden Brand ' . $suffix,
            'slug'               => 'hidden-brand-' . $suffix,
            'is_visible_in_menu' => false,
            'sort_order'         => 2,
        ]);

        $publicPage = CmsPage::create([
            'title'               => 'Public Page',
            'slug'                => 'public-page-' . $suffix,
            'content'             => '<p>Hello</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'requires_code'       => false,
        ]);

        $gatedPage = CmsPage::create([
            'title'               => 'Code Gated Page',
            'slug'                => 'gated-page-' . $suffix,
            'content'             => '<p>Secret</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'requires_code'       => true,
            'access_code'         => '1234',
        ]);

        $productGatedPage = CmsPage::create([
            'title'               => 'Product Gated Page',
            'slug'                => 'product-gated-page-' . $suffix,
            'content'             => '<p>Paid</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'required_product_id' => $activeProduct->id,
        ]);

        $expiredPage = CmsPage::create([
            'title'               => 'Expired Page',
            'slug'                => 'expired-page-' . $suffix,
            'content'             => '<p>Old</p>',
            'is_active'           => true,
            'exclude_from_search' => false,
            'expires_at'          => now()->subDay(),
        ]);

        $excludedPage = CmsPage::create([
            'title'               => 'Excluded Page',
            'slug'                => 'excluded-page-' . $suffix,
            'content'             => '<p>Hidden</p>',
            'is_active'           => true,
            'exclude_from_search' => true,
        ]);

        $activeKb = KbArticle::create([
            'title'           => 'Active KB Article',
            'seo_link'        => 'active-kb-' . $suffix,
            'article_content' => '<p>Help</p>',
            'article_active'  => 1,
        ]);

        $inactiveKb = KbArticle::create([
            'title'           => 'Inactive KB Article',
            'seo_link'        => 'inactive-kb-' . $suffix,
            'article_content' => '<p>Draft</p>',
            'article_active'  => 0,
        ]);

        $this->artisan('sitemap:generate', [
            '--url'  => 'https://example.test',
            '--path' => $this->tempDir,
        ])->assertExitCode(0);

        $sitemapPath = $this->tempDir . DIRECTORY_SEPARATOR . 'sitemap.xml';
        $this->assertFileExists($sitemapPath);

        $xml = file_get_contents($sitemapPath);
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $xml);
        $this->assertStringContainsString('<loc>https://example.test/</loc>', $xml);
        $this->assertStringContainsString("<loc>https://example.test/items/{$activeProduct->seo_slug}</loc>", $xml);
        $this->assertStringContainsString("<loc>https://example.test/section/{$visibleCat->slug}</loc>", $xml);
        $this->assertStringContainsString("<loc>https://example.test/brands/{$visibleBrand->slug}</loc>", $xml);
        $this->assertStringContainsString("<loc>https://example.test/{$publicPage->slug}</loc>", $xml);
        $this->assertStringContainsString("<loc>https://example.test/kb/{$activeKb->seo_link}</loc>", $xml);

        // Excluded items must not appear
        $this->assertStringNotContainsString($hiddenProduct->seo_slug, $xml);
        $this->assertStringNotContainsString($inactiveProduct->seo_slug, $xml);
        $this->assertStringNotContainsString($hiddenCat->slug, $xml);
        $this->assertStringNotContainsString($hiddenBrand->slug, $xml);
        $this->assertStringNotContainsString($gatedPage->slug, $xml);
        $this->assertStringNotContainsString($productGatedPage->slug, $xml);
        $this->assertStringNotContainsString($expiredPage->slug, $xml);
        $this->assertStringNotContainsString($excludedPage->slug, $xml);
        $this->assertStringNotContainsString($inactiveKb->seo_link, $xml);

        // Ensure XML parses cleanly
        $parsed = simplexml_load_string($xml);
        $this->assertNotFalse($parsed);
    }

    public function test_splits_into_sitemap_index_when_exceeding_chunk_limit_and_cleans_stale_chunks(): void
    {
        $suffix = uniqid();
        for ($i = 1; $i <= 5; $i++) {
            Product::create([
                'active'            => true,
                'show_in_results'   => true,
                'title'             => "Chunk Product {$i}",
                'meta_title'        => "Chunk Product {$i}",
                'short_description' => 'Desc',
                'seo_slug'          => "chunk-prod-{$i}-{$suffix}",
            ]);
        }

        // Force small chunk size of 3 URLs per file
        $this->artisan('sitemap:generate', [
            '--url'   => 'https://example.test',
            '--chunk' => 3,
            '--path'  => $this->tempDir,
        ])->assertExitCode(0);

        $indexPath = $this->tempDir . DIRECTORY_SEPARATOR . 'sitemap.xml';
        $this->assertFileExists($indexPath);
        $this->assertFileExists($this->tempDir . DIRECTORY_SEPARATOR . 'sitemap-1.xml');
        $this->assertFileExists($this->tempDir . DIRECTORY_SEPARATOR . 'sitemap-2.xml');

        $indexXml = file_get_contents($indexPath);
        $this->assertStringContainsString('<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $indexXml);
        $this->assertStringContainsString('<loc>https://example.test/sitemap-1.xml</loc>', $indexXml);
        $this->assertStringContainsString('<loc>https://example.test/sitemap-2.xml</loc>', $indexXml);
        $this->assertNotFalse(simplexml_load_string($indexXml));

        // Regenerate with default 50,000 limit and ensure old sitemap-*.xml chunks are cleaned up
        $this->artisan('sitemap:generate', [
            '--url'  => 'https://example.test',
            '--path' => $this->tempDir,
        ])->assertExitCode(0);

        $this->assertFileDoesNotExist($this->tempDir . DIRECTORY_SEPARATOR . 'sitemap-1.xml');
        $this->assertFileDoesNotExist($this->tempDir . DIRECTORY_SEPARATOR . 'sitemap-2.xml');
        $this->assertStringContainsString('<urlset ', file_get_contents($indexPath));
    }
}
