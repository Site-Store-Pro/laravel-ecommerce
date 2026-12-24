<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AdminCreateUser;
use App\Livewire\AdminEditUser;
use App\Livewire\AdminUsers;
use App\Livewire\Checkout;
use App\Livewire\CheckoutSuccess;
use App\Livewire\PublicTicketView;
use App\Livewire\ReportCustomerSpend;
use App\Models\CmsSetting;
use App\Models\Order;
use App\Models\OrderStatusList;
use App\Models\ShoppingCartLog;
use App\Models\Ticket;
use App\Models\User;
use App\Services\GoogleAnalyticsService;
use App\Services\TwoFactorAuthService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class UserTableSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();

        foreach (UserRole::cases() as $role) {
            DB::table('user_roles')->insertOrIgnore([
                'id'          => $role->value,
                'name'        => $role->label(),
                'description' => $role->description(),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        OrderStatusList::updateOrCreate(
            ['orderstatuscode' => 1],
            [
                'orderstatus'     => 'Pending',
                'customerdisplay' => 'Processing',
                'Active'          => 1,
                'sortorder'       => 1,
            ]
        );
    }

    private function createCartItem(string $sessionId): ShoppingCartLog
    {
        return ShoppingCartLog::create([
            'cart_log_session'    => $sessionId,
            'user_id'             => 0,
            'order_id'            => 0,
            'item_id'             => 1,
            'item_name'           => 'Digital Item',
            'item_qty'            => 1,
            'item_price'          => 25.00,
            'item_discount_price' => 0.00,
            'item_weight'         => 0.00,
            'item_handling_fee'   => 0.00,
            'item_tax_class'      => 0,
            'item_shippable'      => 0,
            'item_downloadable'   => 1,
        ]);
    }

    public function test_guest_checkout_cannot_authenticate_as_existing_admin_user(): void
    {
        $admin = User::factory()->create([
            'email'             => 'sec_admin_checkout@example.com',
            'role_id'           => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        $sessionId = 'sec-checkout-admin-test';
        $this->createCartItem($sessionId);

        Livewire::withCookie('cart_session_id', $sessionId)
            ->test(Checkout::class)
            ->set('name', 'Attacker')
            ->set('email', $admin->email)
            ->call('saveDetailsAndContinue')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_guest_checkout_cannot_overwrite_or_login_existing_unverified_user(): void
    {
        $victim = User::factory()->unverified()->create([
            'name'              => 'Original Name',
            'email'             => 'sec_unverified_victim@example.com',
            'password'          => Hash::make('Original#Pass123!'),
            'shipping_address1' => '123 Private Ln',
        ]);
        $originalHash = $victim->password;

        $sessionId = 'sec-checkout-unverified-test';
        $this->createCartItem($sessionId);

        Livewire::withCookie('cart_session_id', $sessionId)
            ->test(Checkout::class)
            ->set('name', 'Hijacker')
            ->set('email', $victim->email)
            ->set('password', 'Hijacked#Pass99!')
            ->set('password_confirmation', 'Hijacked#Pass99!')
            ->call('saveDetailsAndContinue')
            ->assertHasErrors(['email']);

        $this->assertGuest();
        $victim->refresh();
        $this->assertSame('Original Name', $victim->name);
        $this->assertSame($originalHash, $victim->password);
        $this->assertSame('123 Private Ln', $victim->shipping_address1);
    }

    public function test_login_form_does_not_passwordlessly_login_guest_checkout_accounts(): void
    {
        $guest = User::factory()->unverified()->create([
            'email'             => 'sec_guest_buyer@example.com',
            'password'          => User::GUEST_PASSWORD,
            'shipping_address1' => '999 Secret St',
        ]);

        Volt::test('pages.auth.login')
            ->set('form.email', $guest->email)
            ->set('form.password', 'anything-at-all')
            ->call('login')
            ->assertHasErrors(['form.email'])
            ->assertNoRedirect();

        $this->assertGuest();
    }

    public function test_unverified_user_cannot_access_profile_route(): void
    {
        $unverified = User::factory()->unverified()->create([
            'email' => 'sec_unverified_profile@example.com',
        ]);

        $this->actingAs($unverified)
            ->get(route('profile'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_checkout_login_is_rate_limited_and_respects_login_2fa(): void
    {
        CmsSetting::set('enable_login_2fa', '1');

        $user = User::factory()->create([
            'email'         => 'sec_checkout_2fa@example.com',
            'password'      => Hash::make('Secret#Pass123!'),
            'last_login_at' => now()->subDays(45),
        ]);

        $sessionId = 'sec-checkout-login-test';
        $this->createCartItem($sessionId);

        // Valid credentials trigger 2FA instead of direct login
        Livewire::withCookie('cart_session_id', $sessionId)
            ->test(Checkout::class)
            ->set('loginEmail', $user->email)
            ->set('loginPassword', 'Secret#Pass123!')
            ->call('loginUser')
            ->assertRedirect(route('auth.verify-code', ['context' => 'login']));

        $this->assertGuest();

        // Rate limiting after 5 failed attempts
        $throttleEmail = 'sec_throttle_checkout@example.com';
        RateLimiter::clear(strtolower($throttleEmail) . '|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            Livewire::withCookie('cart_session_id', $sessionId)
                ->test(Checkout::class)
                ->set('loginEmail', $throttleEmail)
                ->set('loginPassword', 'wrong-password')
                ->call('loginUser')
                ->assertHasErrors(['login_error']);
        }

        // 6th attempt should be throttled
        $component = Livewire::withCookie('cart_session_id', $sessionId)
            ->test(Checkout::class)
            ->set('loginEmail', $throttleEmail)
            ->set('loginPassword', 'wrong-password')
            ->call('loginUser')
            ->assertHasErrors(['login_error']);

        $this->assertStringContainsString('Too many login attempts', $component->errors()->first('login_error'));
    }

    public function test_two_factor_code_invalidated_after_max_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'sec_2fa_lockout@example.com',
        ]);

        TwoFactorAuthService::startLoginChallenge($user);
        $realCode = session('2fa_code');

        for ($i = 0; $i < TwoFactorAuthService::MAX_VERIFY_ATTEMPTS; $i++) {
            $wrongCode = $realCode === '111111' ? '222222' : '111111';
            $this->assertFalse(TwoFactorAuthService::verifyCode($wrongCode, 'login'));
        }

        // Challenge must now be cleared, so even the original code no longer works
        $this->assertNull(session('2fa_code'));
        $this->assertFalse(TwoFactorAuthService::verifyCode($realCode, 'login'));
        $this->assertGuest();
    }

    public function test_user_model_hides_sensitive_tokens_and_restricts_mass_assignment(): void
    {
        $user = User::factory()->create([
            'email'              => 'sec_hidden@example.com',
            'provider_id'        => 'oauth-secret-id',
            'stripe_customer_id' => 'cus_secret_123',
            'paddle_customer_id' => 'ctm_secret_456',
        ]);

        $serialized = $user->toArray();

        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertArrayNotHasKey('remember_token', $serialized);
        $this->assertArrayNotHasKey('user_token_1', $serialized);
        $this->assertArrayNotHasKey('user_token_2', $serialized);
        $this->assertArrayNotHasKey('provider_id', $serialized);
        $this->assertArrayNotHasKey('stripe_customer_id', $serialized);
        $this->assertArrayNotHasKey('paddle_customer_id', $serialized);

        $originalToken1 = $user->user_token_1;
        $user->fill([
            'user_token_1'          => 'attacker-token',
            'user_token_2'          => 'attacker-token-2',
            'active'                => 0,
            'provider'              => 'google',
            'provider_id'           => 'hijacked',
            'rewards_status'        => 999,
            'preferred_discount_id' => 999,
        ]);

        $this->assertSame($originalToken1, $user->user_token_1);
        $this->assertNotSame('hijacked', $user->provider_id);
        $this->assertNotSame(999, $user->rewards_status);
    }

    public function test_forgot_password_does_not_enumerate_social_or_nonexistent_accounts(): void
    {
        $socialUser = User::factory()->create([
            'email'       => 'sec_social_enum@example.com',
            'provider'    => 'google',
            'provider_id' => 'g-9999',
        ]);

        Volt::test('pages.auth.forgot-password')
            ->set('email', $socialUser->email)
            ->call('sendPasswordResetLink')
            ->assertHasNoErrors(['email'])
            ->assertDontSee('Google')
            ->assertSee('If an account exists for that email address, we have sent a password reset link.');

        Volt::test('pages.auth.forgot-password')
            ->set('email', 'definitely-does-not-exist@example.com')
            ->call('sendPasswordResetLink')
            ->assertHasNoErrors(['email'])
            ->assertSee('If an account exists for that email address, we have sent a password reset link.');
    }

    public function test_admin_user_components_enforce_authorization_directly(): void
    {
        $customer = User::factory()->create([
            'email'   => 'sec_regular_customer@example.com',
            'role_id' => UserRole::User,
        ]);
        $target = User::factory()->create([
            'email' => 'sec_target_user@example.com',
        ]);

        $this->actingAs($customer);

        Livewire::test(AdminUsers::class)->assertForbidden();
        Livewire::test(AdminCreateUser::class)->assertForbidden();
        Livewire::test(AdminEditUser::class, ['user' => $target])->assertForbidden();
        Livewire::test(ReportCustomerSpend::class)->assertForbidden();
    }

    public function test_checkout_success_hides_pii_from_unauthenticated_third_party_and_ga_omits_external_id(): void
    {
        $customer = User::factory()->create([
            'name'                => 'Private Buyer',
            'email'               => 'private.buyer@example.com',
            'shipping_address1'   => '742 Evergreen Terrace',
            'shipping_city'       => 'Springfield',
            'shipping_state'      => 'IL',
            'shopping_postalcode' => '62704',
            'shipping_country'    => 'United States',
            'shipping_countrycode'=> 'US',
        ]);

        $order = Order::create([
            'order_invoice_no'      => 'INVSEC9999',
            'order_external_id'     => '11111111-2222-4333-8444-555555555555',
            'order_user_id'         => $customer->id,
            'order_status'          => 1,
            'order_date'            => now(),
            'order_subtotal'        => 50.00,
            'order_taxes'           => 0.00,
            'order_discounts'       => 0.00,
            'order_shipping'        => 0.00,
            'order_handling'        => 0.00,
            'order_total'           => 50.00,
            'order_shipping_method' => 1,
            'order_download'        => 0,
        ]);

        // Unauthenticated third party should not see customer email or street address
        Livewire::test(CheckoutSuccess::class, ['external_id' => $order->order_external_id])
            ->assertDontSee('private.buyer@example.com')
            ->assertDontSee('742 Evergreen Terrace');

        // Authenticated order owner should see their receipt details
        $this->actingAs($customer);
        Livewire::test(CheckoutSuccess::class, ['external_id' => $order->order_external_id])
            ->assertSee('private.buyer@example.com')
            ->assertSee('742 Evergreen Terrace');

        // GA payload must use invoice number, not secret external_id
        $ga = GoogleAnalyticsService::formatOrder($order->load('details'));
        $this->assertSame('INVSEC9999', $ga['transaction_id']);
    }

    public function test_public_ticket_view_does_not_expose_owner_email(): void
    {
        $owner = User::factory()->create([
            'name'  => 'Ticket Owner',
            'email' => 'secret.ticket.owner@example.com',
        ]);

        $ticket = Ticket::create([
            'user_id'     => $owner->id,
            'title'       => 'Help Request',
            'description' => 'Need assistance',
        ]);

        Livewire::test(PublicTicketView::class, ['token' => $ticket->token])
            ->assertSet('author_email', '')
            ->assertDontSee('secret.ticket.owner@example.com');
    }

    public function test_order_tracker_plugin_masks_street_address_and_requires_csrf_for_cancel(): void
    {
        $customer = User::factory()->create([
            'name'                => 'Tracked Buyer',
            'email'               => 'tracked.buyer@example.com',
            'shipping_address1'   => '888 Hidden Street',
            'shipping_city'       => 'Austin',
            'shipping_state'      => 'TX',
            'shopping_postalcode' => '73301',
            'shipping_country'    => 'United States',
            'shipping_countrycode'=> 'US',
        ]);

        $order = Order::create([
            'order_invoice_no'      => 'TRKSEC8888',
            'order_external_id'     => '22222222-2222-4333-8444-555555555555',
            'order_user_id'         => $customer->id,
            'order_status'          => 1,
            'order_date'            => now(),
            'order_subtotal'        => 25.00,
            'order_taxes'           => 0.00,
            'order_discounts'       => 0.00,
            'order_shipping'        => 0.00,
            'order_handling'        => 0.00,
            'order_total'           => 25.00,
            'order_shipping_method' => 1,
            'order_download'        => 0,
        ]);

        $pluginModel = new \App\Models\Plugin([
            'slug'      => 'order-tracker-2026',
            'name'      => 'Order Status Tracker',
            'installed' => 1,
            'active'    => 1,
        ]);

        $tracker = new \App\Plugins\Display\OrderStatusTrackerPlugin();

        request()->merge([
            'ost_order_number' => 'TRKSEC8888',
            'ost_email'        => 'tracked.buyer@example.com',
            'ost_submit'       => '1',
        ]);

        $html = $tracker->render([], $pluginModel);
        $this->assertStringNotContainsString('888 Hidden Street', $html);
        $this->assertStringNotContainsString('73301', $html);
        $this->assertStringContainsString('Austin, TX', $html);

        // Subscription cancellation without CSRF token must be rejected
        request()->merge([
            'ost_cancel_sub_id' => 999,
            '_token'            => 'invalid-token',
        ]);
        $htmlInvalidCsrf = $tracker->render([], $pluginModel);
        $this->assertStringContainsString('Security verification failed', $htmlInvalidCsrf);
    }
}
