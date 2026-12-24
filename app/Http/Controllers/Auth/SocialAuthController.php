<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class SocialAuthController extends Controller
{
    /**
     * @return RedirectResponse|SymfonyRedirectResponse
     */
    public function redirect(string $provider): RedirectResponse|SymfonyRedirectResponse
    {
        $this->validateProvider($provider);

        // If the user has active cart items, record checkout as intended destination
        if (\App\Services\CartSessionService::getCartCount() > 0) {
            session(['url.intended' => route('shop.checkout')]);
        }

        $driver = Socialite::driver($provider);

        if ($provider === 'github') {
            $driver->scopes(['user:email']);
        }

        return $driver->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        $this->validateProvider($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors(['form.email' => 'Social login failed. Please try again.']);
        }

        $email = $socialUser->getEmail();

        if (! $email) {
            session([
                'social_registration' => [
                    'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User',
                    'provider' => $provider,
                    'provider_id' => $socialUser->getId(),
                ]
            ]);

            return redirect()->route('auth.collect-email');
        }

        $user = User::query()
            ->where('provider', $provider)
            ->where('provider_id', $socialUser->getId())
            ->first();

        if (! $user) {
            $user = User::query()->where('email', $email)->first();

            if ($user) {
                // Never auto-link staff/admin accounts via social email match
                if ($user->isStaff()) {
                    return redirect()->route('login')->withErrors([
                        'form.email' => 'Please sign in using your email and password.',
                    ]);
                }

                // Require verified email claim from Google; do not silently link
                // password-based accounts from providers without a verified email claim.
                $rawUser = is_array($socialUser->user ?? null) ? $socialUser->user : [];
                $providerEmailVerified = ($provider === 'google') && (($rawUser['email_verified'] ?? false) === true);

                if (! $providerEmailVerified && empty($user->provider) && ! $user->isGuest()) {
                    return redirect()->route('login')->withErrors([
                        'form.email' => 'An account with this email already exists. Please sign in with your password.',
                    ]);
                }

                $linkUpdates = [
                    'provider' => $provider,
                    'provider_id' => $socialUser->getId(),
                ];
                if (is_null($user->email_verified_at) && $providerEmailVerified) {
                    $linkUpdates['email_verified_at'] = now();
                }
                $user->forceFill($linkUpdates)->save();
            } else {
                $user = new User();
                $user->forceFill([
                    'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User',
                    'email' => $email,
                    'password' => Hash::make(Str::random(32)),
                    'provider' => $provider,
                    'provider_id' => $socialUser->getId(),
                    'email_verified_at' => now(),
                ])->save();

                event(new Registered($user));
            }
        }

        if ($user->active !== null && ! $user->active) {
            return redirect()->route('login')->withErrors([
                'form.email' => trans('auth.failed'),
            ]);
        }

        $user->update(['last_login_at' => now()]);
        Auth::login($user, remember: true);
        session()->regenerate();

        // Associate unassigned cart items with the newly authenticated user
        \App\Services\CartSessionService::associateCartOnLogin($user->id);

        $isCustomerRole = in_array((int) ($user->role_id instanceof \App\Enums\UserRole ? $user->role_id->value : $user->role_id), [1, 2], true);

        // If there are items in the cart and user is a customer role (1 or 2), redirect to checkout
        if ($isCustomerRole && \App\Services\CartSessionService::getCartCount() > 0) {
            return redirect()->route('shop.checkout');
        }

        return redirect()->intended(route('dashboard'));
    }

    private function validateProvider(string $provider): void
    {
        abort_unless(in_array($provider, ['google', 'facebook', 'github'], true), 404);
    }
}
