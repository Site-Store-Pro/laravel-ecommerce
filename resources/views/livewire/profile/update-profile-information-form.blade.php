<?php

use App\Models\User;
use App\Services\OptinService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public string $email = '';
    public bool $opt_in = false;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        abort_if(Auth::user()->isGuest(), 403);

        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->opt_in = (bool) Auth::user()->opt_in;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        abort_if($user->isGuest(), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        $user->fill($validated);

        $roleVal = is_object($user->role_id) ? $user->role_id->value : (int) $user->role_id;
        if (in_array($roleVal, [1, 2])) {
            $oldOptIn = (bool) $user->opt_in;
            $user->opt_in = $this->opt_in;
            if ($oldOptIn !== $this->opt_in) {
                OptinService::syncUserOptIn($user, $this->opt_in);
            }
        }

        if ($user->isDirty('email')) {
            if ($user->isAdmin() || $user->role_id == 3 || (is_object($user->role_id) && $user->role_id->value === 3)) {
                $user->email_verified_at = now();
            } else {
                $user->email_verified_at = null;
            }
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard'));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
            @label('profile.profile_info', 'Profile Information')
        </h2>

        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
            @label('profile.profile_info_message', 'Update your account\'s profile information and email address.')
        </p>
    </header>

    <form wire:submit="updateProfileInformation" class="mt-6 space-y-6">
        <div>
            <x-input-label for="name">@label('profile.name', 'Name')</x-input-label>
            <x-text-input wire:model="name" id="name" name="name" type="text" class="mt-1 block w-full" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email">@label('profile.email', 'Email')</x-input-label>
            <x-text-input wire:model="email" id="email" name="email" type="email" class="mt-1 block w-full" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-slate-700 dark:text-slate-300">
                        @label('profile.unverified', 'Your email address is unverified.')

                        <button wire:click.prevent="sendVerification" class="underline text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            @label('profile.resend_verification', 'Click here to re-send the verification email.')
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-emerald-600 dark:text-emerald-400">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        @php
            $roleVal = is_object(auth()->user()->role_id) ? auth()->user()->role_id->value : (int) auth()->user()->role_id;
        @endphp
        @if(in_array($roleVal, [1, 2]))
            <div class="pt-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="opt_in" class="rounded border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-indigo-600 focus:ring-indigo-500">
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-300">@label('profile.opt_in_label', 'Opt-in to Newsletter & Promotional Updates')</span>
                </label>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">@label('profile.opt_in_help', 'Receive promotional discounts, product updates, and news.')</p>
            </div>
        @endif

        <div class="flex items-center gap-4">
            <x-primary-button>@label('profile.save', 'Save')</x-primary-button>

            <x-action-message class="me-3" on="profile-updated">
                @label('profile.saved', 'Saved.')
            </x-action-message>
        </div>
    </form>
</section>
