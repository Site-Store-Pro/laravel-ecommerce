<?php

namespace App\Http\Middleware;

use App\Models\CmsSetting;
use App\Services\HtmlSanitizer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckStoreMaintenanceMode
{
    /**
     * Paths that remain accessible to non-admins while Store Maintenance Mode is active
     * so administrators can still sign in and payment/system webhooks continue working.
     */
    private const ALLOWED_AUTH_PATHS = [
        'login',
        'logout',
        'verify-code',
        'forgot-password',
        'reset-password',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (!CmsSetting::isEnabled('store_maintenance_mode', false)) {
            return $next($request);
        }

        // Logged-in Admins (Role ID 3) see all storefront & admin content normally.
        $user = $request->user();
        if ($user && $user->isAdmin()) {
            return $next($request);
        }

        // Allow health checks, system webhooks, and Livewire JS assets
        if (
            $request->is('up')
            || $request->is('webhooks/*')
            || $request->is('livewire/livewire*.js')
            || $request->is('livewire/livewire*.js.map')
        ) {
            return $next($request);
        }

        // Allow direct access to login / logout / 2FA / password reset routes
        if ($this->isAllowedAuthPath($request->path())) {
            return $next($request);
        }

        // Allow Livewire AJAX updates ONLY when every component originates from an allowed auth page
        // (e.g. Breeze/Volt login or 2FA verification submit via POST /livewire/update).
        if ($request->is('livewire/update') && $this->isAllowedLivewireAuthUpdate($request)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => strip_tags((string) CmsSetting::get(
                    'store_maintenance_message',
                    'Our store is currently undergoing scheduled maintenance. Please check back soon.'
                )),
            ], 503, ['Retry-After' => '3600']);
        }

        $heading = trim((string) CmsSetting::get('store_maintenance_heading', "We'll Be Back Soon"));
        $rawMessage = trim((string) CmsSetting::get(
            'store_maintenance_message',
            'Our store is currently undergoing scheduled maintenance. Please check back soon.'
        ));

        if ($rawMessage === '') {
            $rawMessage = 'Our store is currently undergoing scheduled maintenance. Please check back soon.';
        }

        // If the message looks like plain text (no HTML tags), preserve line breaks cleanly.
        $renderedMessage = $rawMessage === strip_tags($rawMessage)
            ? nl2br(e($rawMessage))
            : HtmlSanitizer::sanitize($rawMessage);

        return response()->view('maintenance', [
            'siteName' => CmsSetting::getSiteName(),
            'logo'     => CmsSetting::resolveLogoUrl(),
            'heading'  => $heading !== '' ? $heading : "We'll Be Back Soon",
            'message'  => $renderedMessage,
        ], 503, [
            'Retry-After'  => '3600',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function isAllowedAuthPath(string $path): bool
    {
        $normalized = trim(strtolower($path), '/');
        if ($normalized === '') {
            return false;
        }

        foreach (self::ALLOWED_AUTH_PATHS as $allowed) {
            if ($normalized === $allowed || str_starts_with($normalized, $allowed . '/')) {
                return true;
            }
        }

        return false;
    }

    private function isAllowedLivewireAuthUpdate(Request $request): bool
    {
        $components = $request->input('components');
        if (!is_array($components) || empty($components)) {
            return false;
        }

        foreach ($components as $component) {
            $snapshotRaw = $component['snapshot'] ?? null;
            $snapshot = is_string($snapshotRaw) ? json_decode($snapshotRaw, true) : (is_array($snapshotRaw) ? $snapshotRaw : null);
            $memoPath = is_array($snapshot) ? (string) ($snapshot['memo']['path'] ?? '') : '';

            if (!$this->isAllowedAuthPath($memoPath)) {
                return false;
            }
        }

        return true;
    }
}
