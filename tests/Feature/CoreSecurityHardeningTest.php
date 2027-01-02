<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Livewire\AdminDashboard;
use App\Livewire\AdminQueueMonitor;
use App\Livewire\AdminSettings;
use App\Livewire\AdminTicketShow;
use App\Livewire\KbArticleShow;
use App\Livewire\PublicTicketView;
use App\Models\KbArticle;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\CartSessionService;
use App\Services\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class CoreSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        foreach ([
            ['id' => 1, 'name' => 'user'],
            ['id' => 2, 'name' => 'wholesale'],
            ['id' => 3, 'name' => 'admin'],
            ['id' => 4, 'name' => 'order_processor'],
            ['id' => 5, 'name' => 'ticket_manager'],
        ] as $role) {
            \Illuminate\Support\Facades\DB::table('user_roles')->updateOrInsert(
                ['id' => $role['id']],
                ['name' => $role['name'], 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function test_paypal_webhook_fails_closed_when_webhook_id_missing(): void
    {
        config([
            'services.paypal.webhook_id'         => null,
            'services.paypal.sandbox_webhook_id' => null,
        ]);

        $this->postJson(route('webhooks.paypal'), [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource'   => ['id' => 'CAP-123'],
        ])->assertStatus(500);
    }

    public function test_oauth_blocks_guest_and_cross_provider_account_takeover(): void
    {
        // 1. Guest checkout account must NOT be taken over via unverified Facebook OAuth
        $guest = new User();
        $guest->forceFill([
            'name'     => 'Guest Buyer',
            'email'    => 'guest-victim@example.com',
            'password' => User::GUEST_PASSWORD,
            'role_id'  => UserRole::User->value,
        ])->save();

        $fbUser = Mockery::mock(SocialiteUser::class);
        $fbUser->shouldReceive('getEmail')->andReturn('guest-victim@example.com');
        $fbUser->shouldReceive('getId')->andReturn('fb-attacker-1');
        $fbUser->shouldReceive('getName')->andReturn('Attacker');
        $fbUser->user = [];

        Socialite::shouldReceive('driver')->with('facebook')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($fbUser);

        $this->get(route('social.callback', 'facebook'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('form.email');

        $this->assertGuest();
        $this->assertNull($guest->fresh()->provider);

        // 2. Existing Google user must NOT have provider overwritten by another provider
        $googleUser = new User();
        $googleUser->forceFill([
            'name'        => 'Google Customer',
            'email'       => 'google-customer@example.com',
            'password'    => bcrypt('Str0ng!Pass123'),
            'role_id'     => UserRole::User->value,
            'provider'    => 'google',
            'provider_id' => 'google-original-id',
        ])->save();

        $ghUser = Mockery::mock(SocialiteUser::class);
        $ghUser->shouldReceive('getEmail')->andReturn('google-customer@example.com');
        $ghUser->shouldReceive('getId')->andReturn('gh-attacker-999');
        $ghUser->shouldReceive('getName')->andReturn('Attacker');
        $ghUser->user = ['verified' => true];

        Socialite::shouldReceive('driver')->with('github')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($ghUser);

        $this->get(route('social.callback', 'github'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('form.email');

        $this->assertGuest();
        $this->assertSame('google', $googleUser->fresh()->provider);
        $this->assertSame('google-original-id', $googleUser->fresh()->provider_id);
    }

    public function test_admin_queue_monitor_and_settings_block_non_admins(): void
    {
        $regularUser = User::factory()->create(['role_id' => UserRole::User->value]);

        Livewire::actingAs($regularUser)
            ->test(AdminQueueMonitor::class)
            ->assertForbidden();

        Livewire::actingAs($regularUser)
            ->test(AdminSettings::class)
            ->assertForbidden();
    }

    public function test_admin_queue_monitor_rejects_malicious_queue_name(): void
    {
        $admin = User::factory()->create(['role_id' => UserRole::Admin->value]);

        Livewire::actingAs($admin)
            ->test(AdminQueueMonitor::class)
            ->set('queueName', 'default & whoami')
            ->call('startWorker')
            ->assertHasErrors(['queueName']);
    }

    public function test_admin_ticket_reply_validates_attachments_and_stores_privately(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local']);

        $admin = User::factory()->create(['role_id' => UserRole::Admin->value]);
        $owner = User::factory()->create(['role_id' => UserRole::User->value]);
        $ticket = Ticket::create([
            'user_id'     => $owner->id,
            'title'       => 'Support Issue',
            'description' => 'Need help with order',
            'status'      => TicketStatus::Open,
        ]);

        // Disallowed HTML file rejected without 500 error
        $badFile = UploadedFile::fake()->create('exploit.html', 5, 'text/html');
        Livewire::actingAs($admin)
            ->test(AdminTicketShow::class, ['ticket' => $ticket])
            ->set('body', 'Checking this')
            ->set('attachments', [$badFile])
            ->call('reply')
            ->assertHasErrors(['attachments.0']);

        $this->assertDatabaseCount('ticket_attachments', 0);

        // Valid PNG stored on private local disk
        $goodFile = UploadedFile::fake()->create('proof.png', 10, 'image/png');
        Livewire::actingAs($admin)
            ->test(AdminTicketShow::class, ['ticket' => $ticket])
            ->set('body', 'Valid response')
            ->set('attachments', [$goodFile])
            ->call('reply')
            ->assertHasNoErrors();

        $attachment = TicketAttachment::firstOrFail();
        $this->assertSame('local', $attachment->disk);
        Storage::disk('local')->assertExists($attachment->filename);

        // Unauthorized customer gets 403; owner and public token holder get streamed download with nosniff
        $stranger = User::factory()->create(['role_id' => UserRole::User->value]);
        $this->actingAs($stranger)
            ->get(route('tickets.attachments.download', [$ticket, $attachment]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('tickets.attachments.download', [$ticket, $attachment]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get(route('tickets.public.attachments.download', [$ticket->token, $attachment]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_inbound_and_inventory_webhooks_fail_closed(): void
    {
        config(['services.inbound.secret' => '']);
        $this->postJson(route('webhooks.inbound-email'), [], ['X-Webhook-Secret' => ''])
            ->assertForbidden();

        config(['services.inventory_webhook.token' => 'top-secret-inv']);
        // Query-param api_token must no longer authenticate
        $this->postJson('/webhooks/inventory-update?api_token=top-secret-inv', ['sku' => 'TEST'])
            ->assertUnauthorized();
    }

    public function test_language_switch_blocks_open_redirect_to_external_host(): void
    {
        $response = $this->withHeader('Referer', 'https://evil.example.com/phish')
            ->get('/set-language/en');

        $response->assertRedirect('/');
    }

    public function test_cart_session_rejects_unsigned_cart_token(): void
    {
        $attackerToken = (string) Str::uuid();
        $this->get('/shop?cart_token=' . $attackerToken);

        $resolved = CartSessionService::getCartSessionId();
        $this->assertNotSame($attackerToken, $resolved);
    }

    public function test_html_sanitizer_and_security_headers_work(): void
    {
        $clean = HtmlSanitizer::sanitize('<p>Safe</p><script>alert(1)</script><a href="javascript:alert(2)">Bad</a><a href="https://example.com" target="_blank">Ok</a>');
        $this->assertStringContainsString('<p>Safe</p>', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);

        $this->get('/kb')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_user_model_protects_role_id_and_email_verified_at_from_mass_assignment(): void
    {
        $user = new User();
        $this->assertNotContains('role_id', $user->getFillable());
        $this->assertNotContains('email_verified_at', $user->getFillable());
    }
}
