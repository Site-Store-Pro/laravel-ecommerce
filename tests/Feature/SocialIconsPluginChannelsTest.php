<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AdminPlugins;
use App\Models\Plugin;
use App\Models\PluginOption;
use App\Models\User;
use App\Plugins\Display\SocialIconsPlugin;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SocialIconsPluginChannelsTest extends TestCase
{
    use DatabaseTransactions;

    private function getOrCreateSocialIconsPlugin(): Plugin
    {
        $plugin = Plugin::where('shortcode', 'social-icons-2026')
            ->orWhere('filename', 'social_icons_2026')
            ->first();

        if (!$plugin) {
            $plugin = Plugin::create([
                'name'              => 'Social Media Icons (2026)',
                'version'           => '1.0',
                'type'              => 'display',
                'author'            => 'Built-in',
                'filename'          => 'social_icons_2026',
                'install_type'      => 1,
                'shortcode'         => 'social-icons-2026',
                'activation_status' => 1,
            ]);
        }

        return $plugin;
    }

    public function test_new_social_channels_render_from_plugin_settings(): void
    {
        $plugin = $this->getOrCreateSocialIconsPlugin();

        $plugin->saveSettings([
            'facebook_url'  => '',
            'twitter_url'   => '',
            'instagram_url' => '',
            'youtube_url'   => '',
            'pinterest_url' => 'https://pinterest.com/testbrand',
            'linkedin_url'  => 'https://linkedin.com/company/testbrand',
            'reddit_url'    => 'https://reddit.com/r/testbrand',
            'telegram_url'  => 'https://t.me/testbrand',
            'tiktok_url'    => 'https://tiktok.com/@testbrand',
            'discord_url'   => 'https://discord.gg/testbrand',
            'github_url'    => 'https://github.com/testbrand',
        ]);

        $html = (new SocialIconsPlugin())->render([], $plugin);

        $expected = [
            ['https://pinterest.com/testbrand',        'Pinterest', 'fa-brands fa-pinterest-p'],
            ['https://linkedin.com/company/testbrand', 'LinkedIn',  'fa-brands fa-linkedin-in'],
            ['https://reddit.com/r/testbrand',         'Reddit',    'fa-brands fa-reddit-alien'],
            ['https://t.me/testbrand',                 'Telegram',  'fa-brands fa-telegram'],
            ['https://tiktok.com/@testbrand',          'TikTok',    'fa-brands fa-tiktok'],
            ['https://discord.gg/testbrand',           'Discord',   'fa-brands fa-discord'],
            ['https://github.com/testbrand',           'GitHub',    'fa-brands fa-github'],
        ];

        foreach ($expected as [$url, $title, $iconClass]) {
            $this->assertStringContainsString('href="' . $url . '"', $html);
            $this->assertStringContainsString('title="' . $title . '"', $html);
            $this->assertStringContainsString('<i class="' . $iconClass . '"></i>', $html);
        }
    }

    public function test_new_social_channels_render_via_shortcode_params_and_ignore_whitespace(): void
    {
        $plugin = $this->getOrCreateSocialIconsPlugin();
        $plugin->saveSettings([
            'facebook_url'  => '',
            'twitter_url'   => '',
            'instagram_url' => '',
            'youtube_url'   => '',
            'pinterest_url' => '   ',
            'linkedin_url'  => '',
            'reddit_url'    => '',
            'telegram_url'  => '',
            'tiktok_url'    => '',
            'discord_url'   => '',
            'github_url'    => '',
        ]);

        $html = (new SocialIconsPlugin())->render([
            'reddit'   => 'https://reddit.com/r/shortcode',
            'telegram' => 'https://t.me/shortcode',
            'discord'  => 'https://discord.gg/shortcode',
            'github'   => 'https://github.com/shortcode',
        ], $plugin);

        $this->assertStringContainsString('https://reddit.com/r/shortcode', $html);
        $this->assertStringContainsString('fa-brands fa-reddit-alien', $html);
        $this->assertStringContainsString('https://t.me/shortcode', $html);
        $this->assertStringContainsString('fa-brands fa-telegram', $html);
        $this->assertStringContainsString('https://discord.gg/shortcode', $html);
        $this->assertStringContainsString('fa-brands fa-discord', $html);
        $this->assertStringContainsString('https://github.com/shortcode', $html);
        $this->assertStringContainsString('fa-brands fa-github', $html);

        // Blank/whitespace channels should not render
        $this->assertStringNotContainsString('fa-pinterest-p', $html);
        $this->assertStringNotContainsString('fa-linkedin-in', $html);
        $this->assertStringNotContainsString('fa-tiktok', $html);
    }

    public function test_new_social_channels_fallback_when_font_awesome_disabled(): void
    {
        $plugin = $this->getOrCreateSocialIconsPlugin();

        $html = (new SocialIconsPlugin())->render([
            'font_awesome' => 'off',
            'reddit'       => 'https://reddit.com/r/plain',
            'discord'      => 'https://discord.gg/plain',
            'github'       => 'https://github.com/plain',
        ], $plugin);

        $this->assertStringNotContainsString('fa-brands', $html);
        $this->assertStringContainsString('>Re<', $html);
        $this->assertStringContainsString('>Di<', $html);
        $this->assertStringContainsString('>Gi<', $html);
    }

    public function test_migration_is_idempotent_and_admin_plugins_exposes_and_saves_all_new_channel_urls(): void
    {
        $plugin = $this->getOrCreateSocialIconsPlugin();

        // Execute the migration twice to verify it adds all 7 options without creating duplicates
        $migration = require database_path('migrations/2026_12_24_000001_add_social_channels_to_social_icons_plugin.php');
        $migration->up();
        $migration->up();

        $expectedFields = [
            'pinterest_url' => 'Pinterest URL',
            'linkedin_url'  => 'LinkedIn URL',
            'reddit_url'    => 'Reddit URL',
            'telegram_url'  => 'Telegram URL',
            'tiktok_url'    => 'TikTok URL',
            'discord_url'   => 'Discord URL',
            'github_url'    => 'GitHub URL',
        ];

        $existingFields = PluginOption::where('plugin_id', $plugin->id)
            ->pluck('field_label', 'field_name')
            ->toArray();

        foreach ($expectedFields as $fieldName => $fieldLabel) {
            $this->assertArrayHasKey($fieldName, $existingFields, "Missing plugin_options field: {$fieldName}");
            $this->assertSame($fieldLabel, $existingFields[$fieldName]);
            $this->assertSame(
                1,
                PluginOption::where('plugin_id', $plugin->id)->where('field_name', $fieldName)->count(),
                "Duplicate plugin_options rows detected for: {$fieldName}"
            );
        }

        DB::table('user_roles')->insertOrIgnore([
            'id'   => UserRole::Admin->value,
            'name' => 'Admin',
        ]);

        $admin = User::factory()->create([
            'role_id' => UserRole::Admin,
        ]);

        $this->actingAs($admin);

        Livewire::test(AdminPlugins::class)
            ->call('selectPlugin', $plugin->id)
            ->assertSee('Pinterest URL')
            ->assertSee('LinkedIn URL')
            ->assertSee('Reddit URL')
            ->assertSee('Telegram URL')
            ->assertSee('TikTok URL')
            ->assertSee('Discord URL')
            ->assertSee('GitHub URL')
            ->set('settings.pinterest_url', 'https://pinterest.com/saved')
            ->set('settings.linkedin_url', 'https://linkedin.com/company/saved')
            ->set('settings.reddit_url', 'https://reddit.com/r/saved')
            ->set('settings.telegram_url', 'https://t.me/saved')
            ->set('settings.tiktok_url', 'https://tiktok.com/@saved')
            ->set('settings.discord_url', 'https://discord.gg/saved')
            ->set('settings.github_url', 'https://github.com/saved')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $freshSettings = $plugin->fresh()->getSettings();

        $this->assertSame('https://pinterest.com/saved', $freshSettings['pinterest_url']);
        $this->assertSame('https://linkedin.com/company/saved', $freshSettings['linkedin_url']);
        $this->assertSame('https://reddit.com/r/saved', $freshSettings['reddit_url']);
        $this->assertSame('https://t.me/saved', $freshSettings['telegram_url']);
        $this->assertSame('https://tiktok.com/@saved', $freshSettings['tiktok_url']);
        $this->assertSame('https://discord.gg/saved', $freshSettings['discord_url']);
        $this->assertSame('https://github.com/saved', $freshSettings['github_url']);
    }
}
