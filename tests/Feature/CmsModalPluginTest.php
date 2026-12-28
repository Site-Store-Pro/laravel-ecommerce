<?php

namespace Tests\Feature;

use App\Models\CmsModal;
use App\Plugins\Display\ModalDisplayPlugin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CmsModalPluginTest extends TestCase
{
    use RefreshDatabase;

    public function test_modal_display_plugin_renders_auto_open_modal(): void
    {
        $modal = CmsModal::create([
            'title' => 'Welcome Promotion Modal',
            'body' => '<p>Get 20% off your first order!</p>',
            'position' => 'center',
            'max_width' => '640px',
            'auto_open' => true,
            'open_delay' => 500,
            'cookie_lifetime' => 0,
            'overlay_dismissible' => true,
            'backdrop_blur' => true,
            'is_active' => true,
        ]);

        $plugin = new \App\Models\Plugin([
            'shortcode' => 'modal',
            'type' => 'display',
            'activation_status' => 1,
        ]);

        $pluginService = new ModalDisplayPlugin();
        $html = $pluginService->render(['id' => $modal->id], $plugin);

        // Verify HTML element output & backdrop blur (title hidden by default, accessible via aria-label)
        $this->assertStringContainsString('id="cms-modal-outer-' . $modal->id . '"', $html);
        $this->assertStringContainsString('id="cms-modal-bd-' . $modal->id . '"', $html);
        $this->assertStringContainsString('aria-label="Welcome Promotion Modal"', $html);
        $this->assertStringNotContainsString('<h2', $html);
        $this->assertStringContainsString('Get 20% off your first order!', $html);
        $this->assertStringContainsString('bg-slate-900/65', $html);
        $this->assertStringNotContainsString('backdrop-filter', $html);

        // Verify JavaScript auto-open & outside click dismiss logic
        $this->assertStringContainsString('cmsModalOpen_', $html);
        $this->assertStringContainsString('el.style.display="block"', $html);
        $this->assertStringContainsString('!e.target.closest(".cms-modal-panel")', $html);
    }

    public function test_modal_display_plugin_respects_disabled_backdrop_blur(): void
    {
        $modal = CmsModal::create([
            'title' => 'No Blur Modal',
            'body' => '<p>No backdrop blur here</p>',
            'position' => 'center',
            'backdrop_blur' => false,
            'is_active' => true,
        ]);

        $plugin = new \App\Models\Plugin([
            'shortcode' => 'modal',
            'type' => 'display',
            'activation_status' => 1,
        ]);

        $pluginService = new ModalDisplayPlugin();
        $html = $pluginService->render(['id' => $modal->id], $plugin);

        $this->assertStringContainsString('display: none !important', $html);
        $this->assertStringNotContainsString('id="cms-modal-bd-' . $modal->id . '"', $html);
    }

    public function test_modal_display_plugin_renders_bottom_positioned_modal(): void
    {
        $modal = CmsModal::create([
            'title' => 'Bottom Banner Modal',
            'body' => '<p>Special promotion on bottom</p>',
            'position' => 'bottom',
            'is_active' => true,
        ]);

        $plugin = new \App\Models\Plugin([
            'shortcode' => 'modal',
            'type' => 'display',
            'activation_status' => 1,
        ]);

        $pluginService = new ModalDisplayPlugin();
        $html = $pluginService->render(['id' => $modal->id], $plugin);

        // Verify bottom flex container styling & backdrop div presence
        $this->assertStringContainsString('h-full w-full flex flex-col justify-end', $html);
        $this->assertStringContainsString('rounded-t-3xl', $html);
        $this->assertStringContainsString('id="cms-modal-bd-' . $modal->id . '"', $html);
    }

    public function test_modal_display_plugin_applies_custom_bg_color(): void
    {
        $modal = CmsModal::create([
            'title' => 'Glass White Modal',
            'body' => '<p>Glassmorphism style modal</p>',
            'position' => 'center',
            'bg_color' => 'rgba(255,255,255,0.85)',
            'is_active' => true,
        ]);

        $plugin = new \App\Models\Plugin([
            'shortcode' => 'modal',
            'type' => 'display',
            'activation_status' => 1,
        ]);

        $pluginService = new ModalDisplayPlugin();
        $html = $pluginService->render(['id' => $modal->id], $plugin);

        $this->assertStringContainsString('background-color:rgba(255,255,255,0.85)', $html);
    }

    public function test_modal_display_plugin_renders_auto_close_timer_script(): void
    {
        $modal = CmsModal::create([
            'title' => 'Auto Close Modal',
            'body' => '<p>This modal closes in 8 seconds</p>',
            'position' => 'center',
            'auto_open' => true,
            'auto_close' => true,
            'auto_close_seconds' => 8,
            'is_active' => true,
        ]);

        $plugin = new \App\Models\Plugin([
            'shortcode' => 'modal',
            'type' => 'display',
            'activation_status' => 1,
        ]);

        $pluginService = new ModalDisplayPlugin();
        $html = $pluginService->render(['id' => $modal->id], $plugin);

        $this->assertStringContainsString('var ac=true;', $html);
        $this->assertStringContainsString('var acs=8;', $html);
        $this->assertStringContainsString('acs * 1000', $html);
        $this->assertStringContainsString('clearTimeout(acTimer)', $html);
    }

    public function test_modal_display_plugin_disables_auto_close_when_toggle_is_off(): void
    {
        $modal = CmsModal::create([
            'title' => 'Manual Close Modal',
            'body' => '<p>Stays open until dismissed</p>',
            'position' => 'center',
            'auto_close' => false,
            'auto_close_seconds' => 12,
            'is_active' => true,
        ]);

        $plugin = new \App\Models\Plugin([
            'shortcode' => 'modal',
            'type' => 'display',
            'activation_status' => 1,
        ]);

        $pluginService = new ModalDisplayPlugin();
        $html = $pluginService->render(['id' => $modal->id], $plugin);

        $this->assertStringContainsString('var ac=false;', $html);
    }

    public function test_modal_display_plugin_shows_title_only_when_show_title_is_enabled(): void
    {
        $plugin = new \App\Models\Plugin([
            'shortcode' => 'modal',
            'type' => 'display',
            'activation_status' => 1,
        ]);

        $modalHidden = CmsModal::create([
            'title' => 'Hidden Header Title',
            'body' => '<p>Body only content</p>',
            'is_active' => true,
        ]);

        $modalShown = CmsModal::create([
            'title' => 'Visible Header Title',
            'show_title' => true,
            'body' => '<p>Body with header</p>',
            'is_active' => true,
        ]);

        $pluginService = new ModalDisplayPlugin();

        $hiddenHtml = $pluginService->render(['id' => $modalHidden->id], $plugin);
        $this->assertStringNotContainsString('<h2', $hiddenHtml);
        $this->assertStringContainsString('aria-label="Hidden Header Title"', $hiddenHtml);
        $this->assertStringContainsString('Body only content', $hiddenHtml);

        $shownHtml = $pluginService->render(['id' => $modalShown->id], $plugin);
        $this->assertStringContainsString('aria-labelledby="cms-modal-title-' . $modalShown->id . '"', $shownHtml);
        $this->assertStringContainsString('<h2 id="cms-modal-title-' . $modalShown->id . '"', $shownHtml);
        $this->assertStringContainsString('Visible Header Title', $shownHtml);
        $this->assertStringContainsString('Body with header', $shownHtml);
    }

    public function test_modal_display_plugin_binds_custom_close_class_and_data_attribute(): void
    {
        $modal = CmsModal::create([
            'title' => 'Custom Close Button Modal',
            'body' => '<p>Special offer</p><button type="button" class="cms-modal-close">No Thanks</button>',
            'overlay_dismissible' => false,
            'show_close_button' => false,
            'is_active' => true,
        ]);

        $plugin = new \App\Models\Plugin([
            'shortcode' => 'modal',
            'type' => 'display',
            'activation_status' => 1,
        ]);

        $html = (new ModalDisplayPlugin())->render(['id' => $modal->id], $plugin);

        $this->assertStringContainsString('class="cms-modal-close"', $html);
        $this->assertStringContainsString('e.target.closest(".cms-modal-close,[data-cms-modal-close]")', $html);
        $this->assertStringContainsString('window["cmsModalClose_"+mid]()', $html);
        $this->assertStringContainsString('z-index: 2147483647 !important', $html);
        $this->assertStringContainsString('z-index:2147483647;', $html);
    }
}
