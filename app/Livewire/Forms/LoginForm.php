<?php

namespace App\Livewire\Forms;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    #[Validate('boolean')]
    public bool $remember = false;

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): ?string
    {
        $this->ensureIsNotRateLimited();

        // Block guest-checkout and deactivated accounts without authenticating them
        // or disclosing account state (prevents passwordless guest takeover and email enumeration).
        // Guest buyers who want to convert their account should use the Forgot Password flow,
        // which proves email ownership via a signed, expiring reset link before setting a password.
        $candidate = \App\Models\User::where('email', $this->email)->first();
        if ($candidate && ($candidate->isGuest() || ($candidate->active !== null && !$candidate->active))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'form.email' => trans('auth.failed'),
            ]);
        }

        \App\Services\CustomHashContext::$currentEmail = $this->email;
        try {
            $valid = Auth::validate($this->only(['email', 'password']));
        } finally {
            \App\Services\CustomHashContext::$currentEmail = null;
        }

        if (! $valid) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'form.email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        $user = \App\Models\User::where('email', $this->email)->first();

        // Check 2FA requirement for login
        if ($user && \App\Services\TwoFactorAuthService::isLogin2FaEnabled() && ! \App\Services\TwoFactorAuthService::isUserExemptFromLogin2Fa($user)) {
            \App\Services\TwoFactorAuthService::startLoginChallenge($user, $this->remember);
            return '2fa_required';
        }

        // Direct authentication when 2FA is disabled or user is exempt
        \App\Services\CustomHashContext::$currentEmail = $this->email;
        try {
            Auth::login($user, $this->remember);
            $user->update(['last_login_at' => now()]);
        } finally {
            \App\Services\CustomHashContext::$currentEmail = null;
        }

        return null;
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form.email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}
