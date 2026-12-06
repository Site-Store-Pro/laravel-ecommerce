<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AdminFaqs;
use App\Models\CmsFaq;
use App\Models\Plugin;
use App\Models\User;
use App\Plugins\Display\FaqsPlugin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class FaqsHtmlEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('user_roles')->insertOrIgnore([
            ['id' => 1, 'name' => 'User'],
            ['id' => 2, 'name' => 'Wholesale'],
            ['id' => 3, 'name' => 'Admin'],
            ['id' => 4, 'name' => 'Order Processor'],
            ['id' => 5, 'name' => 'Ticket Manager'],
        ]);
    }

    public function test_admin_faq_manager_includes_tinymce_matching_kb_editor_and_saves_html_answers(): void
    {
        $admin = User::factory()->create(['role_id' => UserRole::Admin]);

        $htmlAnswer = '<p>See our <a href="/returns"><strong>Returns Policy</strong></a>:</p><ul><li>30-day window</li><li>Original packaging</li></ul>';

        Livewire::actingAs($admin)
            ->test(AdminFaqs::class)
            ->call('startCreate')
            ->assertSeeHtml('build/node_modules/tinymce/tinymce.min.js')
            ->assertSeeHtml("selector: '#faq_answer'")
            ->assertSeeHtml("license_key: 'gpl'")
            ->assertSeeHtml('supercode')
            ->assertSeeHtml("font_size_formats: '12px 13px 14px 16px 18px 24px 30px 32px 34px 36px")
            ->assertSeeHtml('styles fontsize')
            ->set('question', 'What is your return policy?')
            ->set('answer', $htmlAnswer)
            ->set('is_active', true)
            ->call('saveFaq')
            ->assertHasNoErrors();

        $faq = CmsFaq::where('question', 'What is your return policy?')->first();
        $this->assertNotNull($faq);
        $this->assertSame($htmlAnswer, $faq->answer);

        // Editing an existing FAQ loads TinyMCE with the saved HTML answer
        Livewire::actingAs($admin)
            ->test(AdminFaqs::class)
            ->call('editFaq', $faq->id)
            ->assertSet('answer', $htmlAnswer)
            ->assertSeeHtml('faq-answer-editor-' . $faq->id)
            ->set('answer', '<p>Updated <em>HTML</em> answer.</p>')
            ->call('saveFaq')
            ->assertHasNoErrors();

        $this->assertSame('<p>Updated <em>HTML</em> answer.</p>', $faq->fresh()->answer);
    }

    public function test_faqs_plugin_renders_html_answers_and_preserves_plain_text_line_breaks(): void
    {
        $htmlAnswer = '<p>Visit our <a href="/support"><strong>Help Center</strong></a>.</p><ul><li>Fast response</li><li>24/7 portal</li></ul>';

        CmsFaq::create([
            'question'   => 'How do I get support?',
            'answer'     => $htmlAnswer,
            'is_active'  => true,
            'sort_order' => 1,
        ]);

        CmsFaq::create([
            'question'   => 'Plain text legacy FAQ?',
            'answer'     => "First line\nSecond line",
            'is_active'  => true,
            'sort_order' => 2,
        ]);

        $plugin = Plugin::create([
            'name'       => 'FAQ Accordion Display',
            'slug'       => 'faqs-2026',
            'type'       => 'display',
            'class'      => FaqsPlugin::class,
            'is_active'  => true,
        ]);

        $renderer = new FaqsPlugin();

        // Single-open mode (allow_multiple = 0)
        $singleHtml = $renderer->render(['allow_multiple' => '0'], $plugin);
        $this->assertStringContainsString('faq-answer-content', $singleHtml);
        $this->assertStringContainsString('<a href="/support"><strong>Help Center</strong></a>', $singleHtml);
        $this->assertStringContainsString('<ul><li>Fast response</li><li>24/7 portal</li></ul>', $singleHtml);
        $this->assertStringNotContainsString('&lt;p&gt;Visit our', $singleHtml);
        $this->assertStringContainsString("First line<br />\nSecond line", $singleHtml);

        // Multi-open mode (allow_multiple = 1)
        $multiHtml = $renderer->render(['allow_multiple' => '1'], $plugin);
        $this->assertStringContainsString('<a href="/support"><strong>Help Center</strong></a>', $multiHtml);
        $this->assertStringContainsString('<ul><li>Fast response</li><li>24/7 portal</li></ul>', $multiHtml);
        $this->assertStringNotContainsString('&lt;p&gt;Visit our', $multiHtml);
        $this->assertStringContainsString("First line<br />\nSecond line", $multiHtml);
    }
}
