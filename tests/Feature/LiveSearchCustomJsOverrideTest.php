<?php

namespace Tests\Feature;

use App\Models\Plugin;
use App\Plugins\Display\LiveSearchPlugin;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LiveSearchCustomJsOverrideTest extends TestCase
{
    use DatabaseTransactions;

    private function getOrCreateLiveSearchPlugin(): Plugin
    {
        $plugin = Plugin::where('filename', 'live_search_2026')->first();
        if (!$plugin) {
            $plugin = Plugin::create([
                'name'              => 'Live Search Display (2026)',
                'version'           => '1.0',
                'type'              => 'display',
                'author'            => 'Built-in',
                'filename'          => 'live_search_2026',
                'install_type'      => 1,
                'shortcode'         => 'live-search-2026',
                'activation_status' => 1,
            ]);
        }

        return $plugin;
    }

    public function test_default_live_search_renders_alpine_dropdown_when_custom_js_is_empty(): void
    {
        $plugin = $this->getOrCreateLiveSearchPlugin();
        $plugin->saveSettings(['custom_js' => '']);

        $html = (new LiveSearchPlugin())->render([], $plugin);

        $this->assertStringContainsString('x-data="', $html);
        $this->assertStringContainsString('/api/live-search-api?q=', $html);
        $this->assertStringContainsString('x-model="query"', $html);
        $this->assertStringContainsString('x-show="open"', $html);
        $this->assertStringContainsString('method="GET"', $html);
        $this->assertStringContainsString(url('/search'), $html);
    }

    public function test_script_tag_override_disables_default_dropdown_and_does_not_leak_iife_characters(): void
    {
        $plugin = $this->getOrCreateLiveSearchPlugin();
        $embed  = '<script src="https://cdn.visperity.example/live-search.js" defer></script>';

        $plugin->saveSettings([
            'custom_css' => '.live-search-form { border-color: #258886; }',
            'custom_js'  => $embed,
        ]);

        $html = (new LiveSearchPlugin())->render([], $plugin);

        // Keeps GET /search form, Tailwind classes, and CSS styling
        $this->assertStringContainsString('action="' . e(url('/search')) . '" method="GET"', $html);
        $this->assertStringContainsString('class="live-search-form relative flex items-stretch', $html);
        $this->assertStringContainsString('name="q"', $html);
        $this->assertStringContainsString('border-color:#258886', $html);
        $this->assertStringContainsString('wire:ignore', $html);

        // Outputs third-party <script> cleanly without wrapping in (function(){...})();
        $this->assertStringContainsString($embed, $html);
        $this->assertStringNotContainsString('})();', $html);
        $this->assertStringNotContainsString('(function(){', $html);

        // Disables all default live-search dropdown & Alpine fetch behavior
        $this->assertStringNotContainsString('x-data=', $html);
        $this->assertStringNotContainsString('fetchResults', $html);
        $this->assertStringNotContainsString('/api/live-search-api', $html);
        $this->assertStringNotContainsString('x-model="query"', $html);
        $this->assertStringNotContainsString('@input.debounce', $html);
        $this->assertStringNotContainsString('x-show="open"', $html);
    }

    public function test_raw_js_override_without_script_tags_is_wrapped_and_disables_default_dropdown(): void
    {
        $plugin = $this->getOrCreateLiveSearchPlugin();
        $rawJs  = 'window.__customSearchLoaded = true;';

        $plugin->saveSettings(['custom_js' => $rawJs]);

        $html = (new LiveSearchPlugin())->render([], $plugin);

        $this->assertStringContainsString("<script>\n(function(){\n" . $rawJs . "\n})();\n</script>", $html);
        $this->assertStringNotContainsString('x-data=', $html);
        $this->assertStringNotContainsString('/api/live-search-api', $html);
        $this->assertStringNotContainsString('x-show="open"', $html);
        $this->assertStringContainsString('action="' . e(url('/search')) . '" method="GET"', $html);
    }

    public function test_whitespace_only_custom_js_keeps_default_live_search_enabled(): void
    {
        $plugin = $this->getOrCreateLiveSearchPlugin();
        $plugin->saveSettings(['custom_js' => "   \n\t  "]);

        $html = (new LiveSearchPlugin())->render([], $plugin);

        $this->assertStringContainsString('x-data="', $html);
        $this->assertStringContainsString('/api/live-search-api?q=', $html);
        $this->assertStringNotContainsString('})();', $html);
    }
}
