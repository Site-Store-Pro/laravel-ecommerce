<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * New social media channel options for Social Media Icons (2026).
     *
     * @return array<int, array<string, mixed>>
     */
    private function channelOptions(): array
    {
        return [
            [
                'field_name'          => 'pinterest_url',
                'field_label'         => 'Pinterest URL',
                'field_type'          => 'input',
                'field_data_format'   => 'string',
                'field_default_value' => '',
                'field_help'          => 'Leave blank to hide. Example: https://pinterest.com/yourprofile',
                'field_required'      => 'no',
                'sort_order'          => 71,
            ],
            [
                'field_name'          => 'linkedin_url',
                'field_label'         => 'LinkedIn URL',
                'field_type'          => 'input',
                'field_data_format'   => 'string',
                'field_default_value' => '',
                'field_help'          => 'Leave blank to hide. Example: https://linkedin.com/company/yourcompany',
                'field_required'      => 'no',
                'sort_order'          => 72,
            ],
            [
                'field_name'          => 'reddit_url',
                'field_label'         => 'Reddit URL',
                'field_type'          => 'input',
                'field_data_format'   => 'string',
                'field_default_value' => '',
                'field_help'          => 'Leave blank to hide. Example: https://reddit.com/r/yourcommunity',
                'field_required'      => 'no',
                'sort_order'          => 73,
            ],
            [
                'field_name'          => 'telegram_url',
                'field_label'         => 'Telegram URL',
                'field_type'          => 'input',
                'field_data_format'   => 'string',
                'field_default_value' => '',
                'field_help'          => 'Leave blank to hide. Example: https://t.me/yourchannel',
                'field_required'      => 'no',
                'sort_order'          => 74,
            ],
            [
                'field_name'          => 'tiktok_url',
                'field_label'         => 'TikTok URL',
                'field_type'          => 'input',
                'field_data_format'   => 'string',
                'field_default_value' => '',
                'field_help'          => 'Leave blank to hide. Example: https://tiktok.com/@yourhandle',
                'field_required'      => 'no',
                'sort_order'          => 75,
            ],
            [
                'field_name'          => 'discord_url',
                'field_label'         => 'Discord URL',
                'field_type'          => 'input',
                'field_data_format'   => 'string',
                'field_default_value' => '',
                'field_help'          => 'Leave blank to hide. Example: https://discord.gg/yourinvite',
                'field_required'      => 'no',
                'sort_order'          => 76,
            ],
            [
                'field_name'          => 'github_url',
                'field_label'         => 'GitHub URL',
                'field_type'          => 'input',
                'field_data_format'   => 'string',
                'field_default_value' => '',
                'field_help'          => 'Leave blank to hide. Example: https://github.com/yourorg',
                'field_required'      => 'no',
                'sort_order'          => 77,
            ],
        ];
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('plugins') || !Schema::hasTable('plugin_options')) {
            return;
        }

        $plugin = DB::table('plugins')
            ->where('shortcode', 'social-icons-2026')
            ->orWhere('filename', 'social_icons_2026')
            ->first();

        if (!$plugin) {
            return;
        }

        foreach ($this->channelOptions() as $option) {
            $exists = DB::table('plugin_options')
                ->where('plugin_id', $plugin->id)
                ->where('field_name', $option['field_name'])
                ->exists();

            if (!$exists) {
                DB::table('plugin_options')->insert(array_merge(
                    ['plugin_id' => $plugin->id],
                    $option
                ));
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('plugins') || !Schema::hasTable('plugin_options')) {
            return;
        }

        $plugin = DB::table('plugins')
            ->where('shortcode', 'social-icons-2026')
            ->orWhere('filename', 'social_icons_2026')
            ->first();

        if (!$plugin) {
            return;
        }

        $fieldNames = array_column($this->channelOptions(), 'field_name');

        DB::table('plugin_options')
            ->where('plugin_id', $plugin->id)
            ->whereIn('field_name', $fieldNames)
            ->delete();

        if (Schema::hasTable('plugin_settings')) {
            DB::table('plugin_settings')
                ->where('plugin_id', $plugin->id)
                ->whereIn('field_name', $fieldNames)
                ->delete();
        }
    }
};
