<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\KbArticle;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateSitemapCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sitemap:generate
                            {--url= : Override base URL (defaults to APP_URL)}
                            {--chunk=50000 : Maximum URLs per sitemap file before splitting into a sitemap index (1–50000)}
                            {--path= : Output directory path (defaults to public/)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate public/sitemap.xml (with automatic sitemap index splitting for catalogs exceeding 50,000 URLs).';

    private const SITEMAP_NS = 'http://www.sitemaps.org/schemas/sitemap/0.9';
    private const MAX_URLS_PER_FILE = 50000;

    /** @var resource|null */
    private $handle = null;

    private int $chunkLimit = self::MAX_URLS_PER_FILE;
    private int $currentChunkIndex = 0;
    private int $currentChunkCount = 0;
    private int $totalUrls = 0;
    private string $outputDir = '';
    private string $baseUrl = '';
    private string $generatedAtIso = '';

    /** @var array<int, string> */
    private array $chunkFiles = [];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $rawUrl = trim((string) ($this->option('url') ?: config('app.url', 'http://localhost')));
        $this->baseUrl = rtrim($rawUrl, '/');

        if ($this->baseUrl === '' || ! filter_var($this->baseUrl, FILTER_VALIDATE_URL)) {
            $this->error("Invalid base URL: '{$rawUrl}'. Set APP_URL in .env or pass --url=https://yourdomain.com.");
            return self::FAILURE;
        }

        $requestedChunk = (int) $this->option('chunk');
        $this->chunkLimit = max(1, min(self::MAX_URLS_PER_FILE, $requestedChunk > 0 ? $requestedChunk : self::MAX_URLS_PER_FILE));

        $this->outputDir = rtrim((string) ($this->option('path') ?: public_path()), '/\\');
        if (! is_dir($this->outputDir) && ! @mkdir($this->outputDir, 0775, true)) {
            $this->error("Output directory does not exist and could not be created: {$this->outputDir}");
            return self::FAILURE;
        }

        $this->generatedAtIso = now()->toAtomString();
        $this->currentChunkIndex = 0;
        $this->currentChunkCount = 0;
        $this->totalUrls = 0;
        $this->chunkFiles = [];

        $counts = [
            'core'       => 0,
            'products'   => 0,
            'categories' => 0,
            'brands'     => 0,
            'cms_pages'  => 0,
            'kb'         => 0,
        ];

        $this->info("Generating sitemap for {$this->baseUrl}...");

        try {
            // 1. Core landing URLs
            $this->writeUrl($this->baseUrl . '/', $this->generatedAtIso, 'daily', '1.0');
            $counts['core']++;

            if (! CmsSetting::isEnabled('disable_shop_landing', false)) {
                $this->writeUrl($this->baseUrl . '/shop', $this->generatedAtIso, 'daily', '0.9');
                $counts['core']++;
            }

            $hasActiveKb = KbArticle::where('article_active', 1)->exists();
            if ($hasActiveKb) {
                $this->writeUrl($this->baseUrl . '/kb', $this->generatedAtIso, 'weekly', '0.7');
                $counts['core']++;
            }

            // 2. Active, visible products (/items/{seo_slug})
            Product::query()
                ->select(['id', 'seo_slug', 'updated_at'])
                ->where('active', 1)
                ->where('show_in_results', 1)
                ->whereNotNull('seo_slug')
                ->where('seo_slug', '!=', '')
                ->chunkById(1000, function ($products) use (&$counts) {
                    foreach ($products as $product) {
                        $url = $this->buildPathUrl('items/' . ltrim((string) $product->seo_slug, '/'));
                        $this->writeUrl($url, $this->formatLastMod($product->updated_at), 'weekly', '0.8');
                        $counts['products']++;
                    }
                });

            // 3. Visible categories (/section/{slug})
            Category::query()
                ->select(['id', 'slug', 'updated_at'])
                ->where('is_visible_in_menu', true)
                ->whereNotNull('slug')
                ->where('slug', '!=', '')
                ->chunkById(1000, function ($categories) use (&$counts) {
                    foreach ($categories as $category) {
                        $url = $this->buildPathUrl('section/' . ltrim((string) $category->slug, '/'));
                        $this->writeUrl($url, $this->formatLastMod($category->updated_at), 'weekly', '0.7');
                        $counts['categories']++;
                    }
                });

            // 4. Visible brands (/brands/{slug})
            Brand::query()
                ->select(['id', 'slug', 'updated_at'])
                ->where('is_visible_in_menu', true)
                ->whereNotNull('slug')
                ->where('slug', '!=', '')
                ->chunkById(1000, function ($brands) use (&$counts) {
                    foreach ($brands as $brand) {
                        $url = $this->buildPathUrl('brands/' . ltrim((string) $brand->slug, '/'));
                        $this->writeUrl($url, $this->formatLastMod($brand->updated_at), 'weekly', '0.7');
                        $counts['brands']++;
                    }
                });

            // 5. Active, public, non-expired, non-gated CMS pages (/{slug})
            $now = now();
            CmsPage::query()
                ->select(['id', 'slug', 'updated_at'])
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->where('exclude_from_search', false)
                      ->orWhereNull('exclude_from_search');
                })
                ->where(function ($q) {
                    $q->where('requires_code', false)
                      ->orWhereNull('requires_code');
                })
                ->where(function ($q) {
                    $q->whereNull('required_product_id')
                      ->orWhere('required_product_id', 0);
                })
                ->where(function ($q) use ($now) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', $now);
                })
                ->whereNotNull('slug')
                ->where('slug', '!=', '')
                ->chunkById(1000, function ($pages) use (&$counts) {
                    foreach ($pages as $page) {
                        $slug = trim((string) $page->slug, '/');
                        if ($slug === '' || strtolower($slug) === 'home') {
                            continue; // Homepage is already included as '/'
                        }
                        $url = $this->buildPathUrl($slug);
                        $this->writeUrl($url, $this->formatLastMod($page->updated_at), 'monthly', '0.6');
                        $counts['cms_pages']++;
                    }
                });

            // 6. Active Knowledge Base articles (/kb/{seo_link})
            KbArticle::query()
                ->select(['id', 'seo_link', 'updated_at'])
                ->where('article_active', 1)
                ->whereNotNull('seo_link')
                ->where('seo_link', '!=', '')
                ->chunkById(1000, function ($articles) use (&$counts) {
                    foreach ($articles as $article) {
                        $url = $this->buildPathUrl('kb/' . ltrim((string) $article->seo_link, '/'));
                        $this->writeUrl($url, $this->formatLastMod($article->updated_at), 'monthly', '0.6');
                        $counts['kb']++;
                    }
                });

            $this->closeCurrentChunk();
            $primaryFile = $this->finalizeFiles();
        } catch (\Throwable $e) {
            $this->closeCurrentChunk();
            $this->error('Failed to generate sitemap: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->newLine();
        $this->table(
            ['Section', 'URLs'],
            [
                ['Core Pages', (string) $counts['core']],
                ['Products', (string) $counts['products']],
                ['Categories', (string) $counts['categories']],
                ['Brands', (string) $counts['brands']],
                ['CMS Pages', (string) $counts['cms_pages']],
                ['Knowledge Base Articles', (string) $counts['kb']],
                ['Total URLs', (string) $this->totalUrls],
            ]
        );

        if (count($this->chunkFiles) > 1) {
            $this->info('Generated sitemap index: ' . $primaryFile . ' (' . count($this->chunkFiles) . ' child sitemaps)');
        } else {
            $this->info('Generated sitemap: ' . $primaryFile);
        }

        return self::SUCCESS;
    }

    private function writeUrl(string $loc, ?string $lastmod, string $changefreq, string $priority): void
    {
        if ($this->handle === null || $this->currentChunkCount >= $this->chunkLimit) {
            $this->openNextChunk();
        }

        $escapedLoc = $this->escapeXml($loc);
        $entry = "  <url>\n"
               . "    <loc>{$escapedLoc}</loc>\n";

        if ($lastmod !== null) {
            $entry .= "    <lastmod>{$this->escapeXml($lastmod)}</lastmod>\n";
        }

        $entry .= "    <changefreq>{$changefreq}</changefreq>\n"
                . "    <priority>{$priority}</priority>\n"
                . "  </url>\n";

        fwrite($this->handle, $entry);
        $this->currentChunkCount++;
        $this->totalUrls++;
    }

    private function openNextChunk(): void
    {
        $this->closeCurrentChunk();

        $this->currentChunkIndex++;
        $this->currentChunkCount = 0;

        $filename = "sitemap-{$this->currentChunkIndex}.xml";
        $filePath = $this->outputDir . DIRECTORY_SEPARATOR . $filename;

        $handle = @fopen($filePath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException("Unable to open sitemap file for writing: {$filePath}");
        }

        $this->handle = $handle;
        $this->chunkFiles[] = $filename;

        fwrite($this->handle, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n");
        fwrite($this->handle, '<urlset xmlns="' . self::SITEMAP_NS . "\">\n");
    }

    private function closeCurrentChunk(): void
    {
        if ($this->handle !== null) {
            fwrite($this->handle, "</urlset>\n");
            fclose($this->handle);
            $this->handle = null;
        }
    }

    private function finalizeFiles(): string
    {
        $mainPath = $this->outputDir . DIRECTORY_SEPARATOR . 'sitemap.xml';

        if (count($this->chunkFiles) <= 1) {
            // Single sitemap file: promote sitemap-1.xml to sitemap.xml
            if (count($this->chunkFiles) === 1) {
                $singleChunkPath = $this->outputDir . DIRECTORY_SEPARATOR . $this->chunkFiles[0];
                if (! @rename($singleChunkPath, $mainPath)) {
                    copy($singleChunkPath, $mainPath);
                    @unlink($singleChunkPath);
                }
            }
            $this->cleanupStaleChunks(0);
            return $mainPath;
        }

        // Multiple chunks: write sitemap.xml as a <sitemapindex>
        $indexHandle = @fopen($mainPath, 'wb');
        if ($indexHandle === false) {
            throw new \RuntimeException("Unable to open sitemap index file for writing: {$mainPath}");
        }

        fwrite($indexHandle, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n");
        fwrite($indexHandle, '<sitemapindex xmlns="' . self::SITEMAP_NS . "\">\n");

        foreach ($this->chunkFiles as $chunkFilename) {
            $loc = $this->escapeXml($this->baseUrl . '/' . $chunkFilename);
            fwrite($indexHandle, "  <sitemap>\n");
            fwrite($indexHandle, "    <loc>{$loc}</loc>\n");
            fwrite($indexHandle, "    <lastmod>{$this->escapeXml($this->generatedAtIso)}</lastmod>\n");
            fwrite($indexHandle, "  </sitemap>\n");
        }

        fwrite($indexHandle, "</sitemapindex>\n");
        fclose($indexHandle);

        $this->cleanupStaleChunks(count($this->chunkFiles));

        return $mainPath;
    }

    private function cleanupStaleChunks(int $keepCount): void
    {
        foreach (glob($this->outputDir . DIRECTORY_SEPARATOR . 'sitemap-*.xml') ?: [] as $existingFile) {
            if (preg_match('/sitemap-(\d+)\.xml$/', basename($existingFile), $matches)) {
                $index = (int) $matches[1];
                if ($index > $keepCount) {
                    @unlink($existingFile);
                }
            }
        }
    }

    private function buildPathUrl(string $relativePath): string
    {
        $segments = array_filter(explode('/', trim($relativePath, '/')), fn ($seg) => $seg !== '');
        $encoded = implode('/', array_map('rawurlencode', $segments));

        return $this->baseUrl . '/' . $encoded;
    }

    private function formatLastMod(mixed $timestamp): ?string
    {
        if (empty($timestamp)) {
            return null;
        }

        try {
            return ($timestamp instanceof Carbon ? $timestamp : Carbon::parse($timestamp))->toAtomString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
