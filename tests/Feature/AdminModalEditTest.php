<?php

namespace Tests\Feature;

use App\Livewire\AdminModalEdit;
use App\Livewire\AdminModalIndex;
use App\Models\CmsModal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdminModalEditTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        DB::table('user_roles')->insertOrIgnore(['id' => 3, 'name' => 'Admin']);

        return User::create([
            'name' => 'Admin User',
            'email' => 'admin_modal_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role_id' => 3,
        ]);
    }

    public function test_admin_modal_edit_renders_with_single_root_element_and_hosted_tinymce(): void
    {
        $admin = $this->createAdminUser();

        Livewire::actingAs($admin)
            ->test(AdminModalEdit::class)
            ->assertStatus(200)
            ->assertSet('show_title', false)
            ->assertSeeHtml('build/node_modules/tinymce/tinymce.min.js')
            ->assertSeeHtml("selector: '#cms_modal_body_editor'")
            ->assertSeeHtml("license_key: 'gpl'")
            ->assertSeeHtml('supercode')
            ->assertSeeHtml("font_size_formats: '12px 13px 14px 16px 18px 24px 30px 32px 34px 36px")
            ->assertSeeHtml('styles fontsize')
            ->assertSeeHtml('wire:model="body"')
            ->assertSeeHtml('wire:model="show_title"')
            ->assertSeeHtml('modal-body-editor-create');
    }

    public function test_saving_new_modal_persists_content_and_auto_close_and_loads_on_edit(): void
    {
        $admin = $this->createAdminUser();
        $htmlBody = '<p><strong>Limited Time Offer!</strong></p><ul><li>Save 20%</li></ul>';

        Livewire::actingAs($admin)
            ->test(AdminModalEdit::class)
            ->set('title', 'Promo Popup')
            ->set('body', $htmlBody)
            ->set('auto_close', true)
            ->set('auto_close_seconds', 10)
            ->call('save')
            ->assertHasNoErrors();

        $modal = CmsModal::where('title', 'Promo Popup')->first();
        $this->assertNotNull($modal);
        $this->assertFalse($modal->show_title);
        $this->assertSame($htmlBody, $modal->body);
        $this->assertTrue($modal->auto_close);
        $this->assertSame(10, $modal->auto_close_seconds);

        Livewire::actingAs($admin)
            ->test(AdminModalEdit::class, ['id' => $modal->id])
            ->assertStatus(200)
            ->assertSet('body', $htmlBody)
            ->assertSet('auto_close', true)
            ->assertSet('auto_close_seconds', 10)
            ->assertSeeHtml('modal-body-editor-' . $modal->id)
            ->assertSeeHtml("selector: '#cms_modal_body_editor'")
            ->assertSeeHtml('build/node_modules/tinymce/tinymce.min.js');
    }

    public function test_auto_close_requires_positive_seconds_when_enabled(): void
    {
        $admin = $this->createAdminUser();

        Livewire::actingAs($admin)
            ->test(AdminModalEdit::class)
            ->set('title', 'Invalid Timer Modal')
            ->set('auto_close', true)
            ->set('auto_close_seconds', 0)
            ->call('save')
            ->assertHasErrors(['auto_close_seconds']);
    }

    public function test_admin_modal_index_displays_auto_close_and_uses_full_navigation_links(): void
    {
        $admin = $this->createAdminUser();

        $modal = CmsModal::create([
            'title' => 'Timed Notice',
            'body' => '<p>Closes automatically</p>',
            'auto_close' => true,
            'auto_close_seconds' => 7,
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(AdminModalIndex::class)
            ->assertStatus(200)
            ->assertSee('Timed Notice')
            ->assertSee('7s')
            ->assertDontSeeHtml('modals/create" wire:navigate')
            ->assertDontSeeHtml('modals/' . $modal->id . '/edit" wire:navigate');
    }
}
