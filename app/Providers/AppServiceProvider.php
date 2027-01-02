<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsOrderProcessor;
use App\Http\Middleware\EnsureUserIsStaff;
use App\Http\Middleware\EnsureUserIsTicketManager;
use App\Services\LanguageService;
use App\Services\SiteLabelService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Load global helper functions (siteLabel, etc.)
        require_once app_path('helpers.php');

        // LanguageService as a request-scoped singleton so the session-resolved
        // language is consistent across SetLocale middleware, HasTranslations
        // getAttribute(), LanguageSwitcher, and all other callers per request.
        $this->app->singleton(LanguageService::class);

        // SiteLabelService as a singleton so the runtime[] in-process map is
        // populated once per request — subsequent @label() calls are O(1) array lookups.
        $this->app->singleton(SiteLabelService::class);

        // Request-scoped singleton so deferred Visperity v4 syncs deduplicate across Product + Variant saves.
        $this->app->singleton(\App\Services\VisperitySyncService::class);

        if (config('auth.custom_login_security', false)) {
            $this->app->singleton('hash', function ($app) {
                return new \App\Services\CustomHashManager($app);
            });
        }
    }


    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // If APP_URL has a subfolder path (e.g., https://domain.com/sub/dir),
        // force Laravel's URL generator to use APP_URL as root.
        if ($appUrl = config('app.url')) {
            if (parse_url($appUrl, PHP_URL_PATH)) {
                URL::forceRootUrl($appUrl);
            }
            if (str_starts_with($appUrl, 'https://')) {
                URL::forceScheme('https');
            }
        }

        // @label('key', 'fallback') — outputs HTML-escaped site label value.
        // Used in all public-facing blades to replace hardcoded English strings.
        Blade::directive('label', function (string $expression): string {
            return "<?php echo e(siteLabel($expression)); ?>";
        });

        // Register layouts.public as a component tag <x-layouts.public>
        Blade::component('layouts.public', 'layouts.public');

        // Persist custom authorization middleware across Livewire /livewire/update requests
        Livewire::addPersistentMiddleware([
            EnsureUserIsAdmin::class,
            EnsureUserIsStaff::class,
            EnsureUserIsTicketManager::class,
            EnsureUserIsOrderProcessor::class,
        ]);

        // Dynamically include custom AI response files if they exist
        $ticketPath = app_path('Includes/ai_ticket_response.php');
        if (file_exists($ticketPath)) {
            include_once $ticketPath;
        }

        $kbPath = app_path('Includes/ai_kb_article_content.php');
        if (file_exists($kbPath)) {
            include_once $kbPath;
        }

        Password::defaults(function () {
            return Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols()
                ->uncompromised();
        });

        // Register Visperity AI v4 automatic sync observers for CMS Pages/Posts, KB Articles, Products, Variants, Product Images, Brands, and Categories.
        \App\Models\CmsPage::observe(\App\Observers\VisperityCmsPageObserver::class);
        \App\Models\KbArticle::observe(\App\Observers\VisperityKbArticleObserver::class);
        \App\Models\Product::observe(\App\Observers\VisperityProductObserver::class);
        \App\Models\ProductVariant::observe(\App\Observers\VisperityProductVariantObserver::class);
        \App\Models\ProductImage::observe(\App\Observers\VisperityProductImageObserver::class);
        \App\Models\Brand::observe(\App\Observers\VisperityBrandObserver::class);
        \App\Models\Category::observe(\App\Observers\VisperityCategoryObserver::class);

        // Send optional Customer Registration (Retail) confirmation email when enabled in Admin Settings.
        Event::listen(Registered::class, function (Registered $event): void {
            try {
                $user = $event->user;
                if (! $user instanceof \App\Models\User) {
                    return;
                }

                $roleVal = $user->role_id instanceof \App\Enums\UserRole
                    ? $user->role_id->value
                    : (int) $user->role_id;

                if ($roleVal !== \App\Enums\UserRole::User->value) {
                    return;
                }

                if (! \App\Models\CmsSetting::isEnabled('send_retail_registration_email', false)) {
                    return;
                }

                \App\Services\EmailTemplateService::sendEmail(
                    'registration_retail',
                    $user->email,
                    $user->name,
                    [
                        'customer_name'  => $user->name,
                        'customer_email' => $user->email,
                        'app_name'       => \App\Models\CmsSetting::getSiteName(),
                        'year'           => date('Y'),
                    ]
                );
            } catch (\Throwable $e) {
                Log::error('Failed to send retail registration confirmation email: ' . $e->getMessage());
            }
        });

        // Apply site timezone from CMS settings (admin-configurable).
        // Wrapped in a try/catch so the app still boots during fresh installs
        // before the cms_settings table has been migrated.
        try {
            $tz = \Illuminate\Support\Facades\DB::table('cms_settings')
                ->where('key', 'timezone')
                ->value('value');

            if ($tz && in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
                config(['app.timezone' => $tz]);
                date_default_timezone_set($tz);
            }
        } catch (\Throwable) {
            // Table may not exist yet on a fresh install — silently ignore.
        }
    }
}