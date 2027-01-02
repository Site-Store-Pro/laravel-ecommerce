<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class CmsSetting extends Model
{
    protected $table = 'cms_settings';

    protected $fillable = ['key', 'value', 'label', 'type', 'group', 'sort_order'];

    private static ?array $runtimeCache = null;

    /**
     * Get all settings as a key=>value array, cached for 60 minutes.
     */
    public static function allCached(): array
    {
        if (self::$runtimeCache !== null && !app()->runningUnitTests()) {
            return self::$runtimeCache;
        }

        $result = Cache::remember('cms_settings_all', 3600, function () {
            return static::pluck('value', 'key')->toArray();
        });

        if (!app()->runningUnitTests()) {
            self::$runtimeCache = $result;
        }

        return $result;
    }

    /**
     * Retrieve a single setting value by key.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $settings = static::allCached();
        return $settings[$key] ?? $default;
    }

    /**
     * Set / upsert a single setting value and clear the cache.
     */
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value, 'label' => $key]
        );
        self::$runtimeCache = null;
        Cache::forget('cms_settings_all');
        Cache::flush();
    }

    /**
     * Alias for set().
     */
    public static function put(string $key, mixed $value): void
    {
        static::set($key, $value);
    }

    /**
     * Delete a setting key from database and clear the cache.
     */
    public static function forget(string $key): void
    {
        static::where('key', $key)->delete();
        self::$runtimeCache = null;
        Cache::forget('cms_settings_all');
        Cache::flush();
    }

    /**
     * Bulk-set multiple settings at once and clear the cache once.
     */
    public static function setMany(array $data): void
    {
        foreach ($data as $key => $value) {
            static::updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value, 'label' => $key]
            );
        }
        self::$runtimeCache = null;
        Cache::forget('cms_settings_all');
        Cache::flush();
    }

    public static function flushCache(): void
    {
        self::$runtimeCache = null;
        Cache::forget('cms_settings_all');
    }

    /**
     * Check if a boolean-type setting is truthy.
     */
    public static function isEnabled(string $key, bool $default = false): bool
    {
        $val = static::get($key, null);
        if ($val === null) {
            return $default;
        }
        return in_array($val, ['1', 1, true, 'true'], true);
    }

    /**
     * Check if Advanced Shop Search Filtering is enabled.
     */
    public static function isAdvancedSearchEnabled(): bool
    {
        return static::isEnabled('enable_advanced_shop_search', false);
    }

    /**
     * Check if Variant & Option Attribute Filters on Advanced Search are enabled.
     */
    public static function isAdvancedSearchAttributesEnabled(): bool
    {
        return static::isEnabled('enable_advanced_shop_search_attributes', true);
    }

    /**
     * Get the coupon/discount entry position setting (checkout|billing|both|none).
     */
    public static function getCouponEntryPosition(): string
    {
        return (string) static::get('coupon_entry_position', 'checkout');
    }

    /**
     * Get the configured site name, falling back to APP_NAME env.
     */
    public static function getSiteName(): string
    {
        $siteName = static::get('site_name', '');
        return (is_string($siteName) && trim($siteName) !== '') ? trim($siteName) : config('app.name', 'Support Tickets');
    }

    /**
     * Resolve the logo URL or SVG HTML from cms_settings.
     * Returns an array: ['type' => 'url'|'svg'|null, 'value' => '...']
     * Returns ['type' => null, 'value' => null] if no logo is configured.
     */
    public static function resolveLogoUrl(): array
    {
        $settings = static::allCached();
        $type = $settings['logo_type'] ?? null;
        $path = $settings['logo_path'] ?? null;
        $cdnUrl = $settings['logo_cdn_url'] ?? null;
        $svgHtml = $settings['logo_svg_html'] ?? null;

        if (!$type) {
            return ['type' => null, 'value' => null];
        }

        switch ($type) {
            case 'local':
                if ($path) {
                    return ['type' => 'url', 'value' => asset('storage/' . ltrim($path, '/'))];
                }
                break;

            case 's3':
                if ($path) {
                    $bucket = config('filesystems.disks.s3.bucket', '');
                    $region = config('filesystems.disks.s3.region', 'us-east-1');
                    $url = "https://{$bucket}.s3.{$region}.amazonaws.com/" . ltrim($path, '/');
                    if ($cdnUrl) {
                        $url = rtrim($cdnUrl, '/') . '/' . ltrim($path, '/');
                    }
                    return ['type' => 'url', 'value' => $url];
                }
                break;

            case 'custom_s3':
                $bucket  = $settings['logo_s3_bucket'] ?? '';
                $s3Key   = $settings['logo_s3_key'] ?? '';
                $region  = $settings['logo_s3_region'] ?? 'us-east-1';
                if ($bucket && $path) {
                    $url = "https://{$bucket}.s3.{$region}.amazonaws.com/" . ltrim($path, '/');
                    if ($cdnUrl) {
                        $url = rtrim($cdnUrl, '/') . '/' . ltrim($path, '/');
                    }
                    return ['type' => 'url', 'value' => $url];
                }
                break;

            case 'cdn':
                if ($cdnUrl && $path) {
                    return ['type' => 'url', 'value' => rtrim($cdnUrl, '/') . '/' . ltrim($path, '/')];
                }
                break;

            case 'url':
                if ($path) {
                    return ['type' => 'url', 'value' => $path];
                }
                break;

            case 'svg':
                if ($svgHtml) {
                    return ['type' => 'svg', 'value' => $svgHtml];
                }
                break;
        }

        return ['type' => null, 'value' => null];
    }

    /**
     * Resolve the favicon URL or SVG HTML from cms_settings.
     * Returns an array: ['type' => 'url'|'svg'|null, 'value' => '...']
     * Returns ['type' => null, 'value' => null] if no favicon is configured.
     */
    public static function resolveFaviconUrl(): array
    {
        $settings = static::allCached();
        $type = $settings['favicon_type'] ?? null;
        $path = $settings['favicon_path'] ?? null;
        $cdnUrl = $settings['favicon_cdn_url'] ?? null;
        $svgHtml = $settings['favicon_svg_html'] ?? null;

        if (!$type) {
            return ['type' => null, 'value' => null];
        }

        switch ($type) {
            case 'local':
                if ($path) {
                    return ['type' => 'url', 'value' => asset('storage/' . ltrim($path, '/'))];
                }
                break;

            case 's3':
                if ($path) {
                    $bucket = config('filesystems.disks.s3.bucket', '');
                    $region = config('filesystems.disks.s3.region', 'us-east-1');
                    $url = "https://{$bucket}.s3.{$region}.amazonaws.com/" . ltrim($path, '/');
                    if ($cdnUrl) {
                        $url = rtrim($cdnUrl, '/') . '/' . ltrim($path, '/');
                    }
                    return ['type' => 'url', 'value' => $url];
                }
                break;

            case 'custom_s3':
                $bucket  = $settings['favicon_s3_bucket'] ?? '';
                $region  = $settings['favicon_s3_region'] ?? 'us-east-1';
                if ($bucket && $path) {
                    $url = "https://{$bucket}.s3.{$region}.amazonaws.com/" . ltrim($path, '/');
                    if ($cdnUrl) {
                        $url = rtrim($cdnUrl, '/') . '/' . ltrim($path, '/');
                    }
                    return ['type' => 'url', 'value' => $url];
                }
                break;

            case 'cdn':
                if ($cdnUrl && $path) {
                    return ['type' => 'url', 'value' => rtrim($cdnUrl, '/') . '/' . ltrim($path, '/')];
                }
                break;

            case 'url':
                if ($path) {
                    return ['type' => 'url', 'value' => $path];
                }
                break;

            case 'svg':
                if ($svgHtml) {
                    return ['type' => 'svg', 'value' => $svgHtml];
                }
                break;
        }

        return ['type' => null, 'value' => null];
    }

    /**
     * Built-in fallback "IMAGE NOT AVAILABLE" SVG data URI used when no custom
     * default product placeholder image is configured in Admin Settings.
     */
    public static function defaultProductPlaceholderSrc(): string
    {
        return 'data:image/svg+xml;charset=UTF-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20400%20300%22%20width%3D%22100%25%22%20height%3D%22100%25%22%20fill%3D%22none%22%3E%3Crect%20width%3D%22400%22%20height%3D%22300%22%20fill%3D%22%23f8fafc%22%2F%3E%3Cg%20transform%3D%22translate(200%2C%20115)%22%20text-anchor%3D%22middle%22%3E%3Crect%20x%3D%22-40%22%20y%3D%22-30%22%20width%3D%2280%22%20height%3D%2260%22%20rx%3D%228%22%20stroke%3D%22%23cbd5e1%22%20stroke-width%3D%222.5%22%20fill%3D%22%23f1f5f9%22%2F%3E%3Ccircle%20cx%3D%22-15%22%20cy%3D%22-10%22%20r%3D%226%22%20fill%3D%22%2394a3b8%22%2F%3E%3Cpath%20d%3D%22M-30%2020%20L-5%20-5%20L15%2015%20L25%205%20L35%2020%20Z%22%20fill%3D%22%23e2e8f0%22%20stroke%3D%22%2394a3b8%22%20stroke-width%3D%222%22%2F%3E%3Cline%20x1%3D%22-48%22%20y1%3D%22-38%22%20x2%3D%2248%22%20y2%3D%2238%22%20stroke%3D%22%23cbd5e1%22%20stroke-width%3D%223%22%20stroke-linecap%3D%22round%22%2F%3E%3C%2Fg%3E%3Ctext%20x%3D%22200%22%20y%3D%22185%22%20text-anchor%3D%22middle%22%20font-family%3D%22system-ui%2C%20-apple-system%2C%20sans-serif%22%20font-size%3D%2212%22%20font-weight%3D%22700%22%20fill%3D%22%2394a3b8%22%20letter-spacing%3D%220.06em%22%3EIMAGE%20NOT%20AVAILABLE%3C%2Ftext%3E%3C%2Fsvg%3E';
    }

    /**
     * Resolve the custom default product placeholder image URL or SVG HTML from cms_settings.
     * Returns ['type' => 'url'|'svg'|null, 'value' => string|null].
     */
    public static function resolveProductPlaceholderImage(): array
    {
        $settings = static::allCached();
        $type     = trim((string) ($settings['product_placeholder_type'] ?? ''));
        $path     = trim((string) ($settings['product_placeholder_path'] ?? ''));
        $cdnUrl   = trim((string) ($settings['product_placeholder_cdn_url'] ?? ''));
        $svgHtml  = trim((string) ($settings['product_placeholder_svg_html'] ?? ''));

        if ($type === '') {
            return ['type' => null, 'value' => null];
        }

        switch ($type) {
            case 'local':
                if ($path !== '') {
                    return ['type' => 'url', 'value' => asset('storage/' . ltrim($path, '/'))];
                }
                break;

            case 's3':
                if ($path !== '') {
                    $bucket = config('filesystems.disks.s3.bucket', '');
                    $region = config('filesystems.disks.s3.region', 'us-east-1');
                    $url = $cdnUrl !== ''
                        ? rtrim($cdnUrl, '/') . '/' . ltrim($path, '/')
                        : "https://{$bucket}.s3.{$region}.amazonaws.com/" . ltrim($path, '/');
                    return ['type' => 'url', 'value' => $url];
                }
                break;

            case 'custom_s3':
                $bucket = trim((string) ($settings['product_placeholder_s3_bucket'] ?? ''));
                $region = trim((string) ($settings['product_placeholder_s3_region'] ?? 'us-east-1')) ?: 'us-east-1';
                if ($bucket !== '' && $path !== '') {
                    $url = $cdnUrl !== ''
                        ? rtrim($cdnUrl, '/') . '/' . ltrim($path, '/')
                        : "https://{$bucket}.s3.{$region}.amazonaws.com/" . ltrim($path, '/');
                    return ['type' => 'url', 'value' => $url];
                }
                break;

            case 'cdn':
                if ($cdnUrl !== '' && $path !== '') {
                    return ['type' => 'url', 'value' => rtrim($cdnUrl, '/') . '/' . ltrim($path, '/')];
                }
                break;

            case 'url':
                if ($path !== '') {
                    $resolved = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//') || str_starts_with($path, 'data:'))
                        ? $path
                        : asset(ltrim($path, '/'));
                    return ['type' => 'url', 'value' => $resolved];
                }
                break;

            case 'svg':
                if ($svgHtml !== '') {
                    return ['type' => 'svg', 'value' => $svgHtml];
                }
                break;
        }

        return ['type' => null, 'value' => null];
    }

    /**
     * Check whether a custom default product placeholder image has been configured.
     */
    public static function hasCustomProductPlaceholder(): bool
    {
        return static::resolveProductPlaceholderImage()['type'] !== null;
    }

    /**
     * Return an <img src="..."> safe URL or SVG data URI for the default product placeholder.
     * Falls back to the built-in "IMAGE NOT AVAILABLE" SVG when no custom placeholder is configured.
     */
    public static function productPlaceholderSrc(): string
    {
        $resolved = static::resolveProductPlaceholderImage();

        if ($resolved['type'] === 'url' && !empty($resolved['value'])) {
            return $resolved['value'];
        }

        if ($resolved['type'] === 'svg' && !empty($resolved['value'])) {
            return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode(trim($resolved['value']));
        }

        return static::defaultProductPlaceholderSrc();
    }

    /**
     * Resolve the page background image URL from cms_settings.
     * Direct URL overrides all other upload sources if provided.
     */
    public static function resolvePageBgImageUrl(): ?string
    {
        $settings = static::allCached();
        $directUrl = trim($settings['page_bg_image_url'] ?? '');

        // Direct URL override takes highest priority
        if (!empty($directUrl)) {
            return $directUrl;
        }

        $type   = $settings['page_bg_image_type'] ?? null;
        $path   = trim($settings['page_bg_image_path'] ?? '');
        $cdnUrl = trim($settings['page_bg_image_s3_cdn_url'] ?? '');

        if (!$type || empty($path)) return null;

        switch ($type) {
            case 'local':
                return asset('storage/' . ltrim($path, '/'));
            case 's3':
                if (!empty($cdnUrl)) {
                    return rtrim($cdnUrl, '/') . '/' . ltrim($path, '/');
                }
                $bucket = config('filesystems.disks.s3.bucket', '');
                $region = config('filesystems.disks.s3.region', 'us-east-1');
                return "https://{$bucket}.s3.{$region}.amazonaws.com/" . ltrim($path, '/');
            case 'custom_s3':
                $bucket = $settings['page_bg_image_s3_bucket'] ?? '';
                $region = $settings['page_bg_image_s3_region'] ?? 'us-east-1';
                if ($bucket) {
                    if (!empty($cdnUrl)) {
                        return rtrim($cdnUrl, '/') . '/' . ltrim($path, '/');
                    }
                    return "https://{$bucket}.s3.{$region}.amazonaws.com/" . ltrim($path, '/');
                }
                break;
            case 'cdn':
            case 'url':
                return str_starts_with($path, 'http') ? $path : asset('storage/' . ltrim($path, '/'));
        }

        return null;
    }

    /**
     * Resolve the page background video URL from cms_settings.
     * Direct URL overrides all other upload sources if provided.
     */
    public static function resolvePageBgVideoUrl(): ?string
    {
        $settings = static::allCached();
        $directUrl = trim($settings['page_bg_video_url'] ?? '');

        // Direct URL override takes highest priority
        if (!empty($directUrl)) {
            return $directUrl;
        }

        $type   = $settings['page_bg_video_type'] ?? null;
        $path   = trim($settings['page_bg_video_path'] ?? '');
        $cdnUrl = trim($settings['page_bg_video_s3_cdn_url'] ?? '');

        if (!$type || empty($path)) return null;

        switch ($type) {
            case 'local':
                return asset('storage/' . ltrim($path, '/'));
            case 's3':
                if (!empty($cdnUrl)) {
                    return rtrim($cdnUrl, '/') . '/' . ltrim($path, '/');
                }
                $bucket = config('filesystems.disks.s3.bucket', '');
                $region = config('filesystems.disks.s3.region', 'us-east-1');
                return "https://{$bucket}.s3.{$region}.amazonaws.com/" . ltrim($path, '/');
            case 'custom_s3':
                $bucket = $settings['page_bg_video_s3_bucket'] ?? '';
                $region = $settings['page_bg_video_s3_region'] ?? 'us-east-1';
                if ($bucket) {
                    if (!empty($cdnUrl)) {
                        return rtrim($cdnUrl, '/') . '/' . ltrim($path, '/');
                    }
                    return "https://{$bucket}.s3.{$region}.amazonaws.com/" . ltrim($path, '/');
                }
                break;
            case 'cdn':
            case 'url':
                return str_starts_with($path, 'http') ? $path : asset('storage/' . ltrim($path, '/'));
        }

        return null;
    }
}
