<?php

namespace Tests\Feature;

use App\Models\PageTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaperTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_starts_with_two_free_category_defaults(): void
    {
        $this->assertSame(2, PageTemplate::count());
        foreach (['personal' => 'Paper Portfolio', 'cafe' => 'Café Sol'] as $category => $name) {
            $owner = User::factory()->create(['category' => $category, 'status' => 'active']);
            $template = $owner->currentPage()->template;
            $this->assertSame($name, $template->name);
            $this->assertTrue((bool) $template->is_default);
            $this->assertSame(0, $template->price_minor);
            $this->actingAs($owner)->get('/dashboard/templates')->assertOk()->assertSee($name)->assertDontSee('Kinetic');
        }
    }

    public function test_visual_editor_preserves_access_and_only_publishes_on_save(): void
    {
        $template = PageTemplate::create(['name' => 'Premium Paper', 'category' => 'personal', 'layout' => 'paper', 'palette' => 'clay', 'price_minor' => 1200]);
        $owner = User::factory()->create(['category' => 'personal', 'username' => 'creative', 'status' => 'active']);
        $edit = route('templates.paper.edit', [$template, 'visual' => 1]);
        $preview = route('templates.preview', $template);
        $save = route('templates.paper.save', $template);
        $this->actingAs($owner)->get($preview)->assertOk()->assertDontSee($edit);
        $this->get($edit)->assertForbidden();
        $this->putJson($save, ['intent' => 'save'])->assertForbidden();
        $template->orders()->create(['user_id' => $owner->id, 'price_minor' => 1200, 'status' => 'approved']);
        $page = $owner->currentPage();
        $page->template()->associate($template);
        $page->update(['published' => true]);
        $this->get($preview)->assertSee($edit);
        $this->get($edit)->assertOk()->assertSee('paper-canvas')->assertSee('folio/editor.js')->assertSee('paper-fields');
        $this->putJson($save, ['intent' => 'save', 'content' => ['website' => 'invalid']])->assertJsonValidationErrors('content.website');
        $changes = ['headings' => ['cover' => 'Illustration'], 'content' => ['name' => 'Demo Studio']];
        $this->putJson($save, ['intent' => 'preview'] + $changes)->assertOk()->assertSee('Illustration')->assertSee('Demo Studio');
        $this->get('/creative')->assertDontSee('Demo Studio');
        $this->putJson($save, ['intent' => 'save'] + $changes)->assertOk()->assertJsonPath('message', 'Portfolio design saved.');
        $this->post('/logout');
        $this->get('/creative')->assertSee('Demo Studio')->assertSee('Illustration')->assertDontSee('paper-canvas')->assertDontSee('folio/editor.js');
    }

    public function test_paper_draft_is_private_and_photo_and_project_controls_round_trip(): void
    {
        $disk = Storage::fake('local');
        $template = PageTemplate::where('layout', 'paper')->sole();
        $owner = User::factory()->create(['category' => 'personal', 'username' => 'studio', 'status' => 'active']);
        $page = $owner->currentPage();
        $page->update(['published' => true]);
        $one = $page->items()->create(['title' => 'First item']);
        $two = $page->items()->create(['title' => 'Second item']);
        $edit = route('templates.paper.edit', $template);
        $form = [
            'font' => 'serif', 'colors' => ['paper' => '#fefefe', 'accent' => '#123456', 'ink' => '#111111'],
            'positions' => ['process' => 1, 'contents' => 2], 'hidden' => ['closing'],
            'headings' => ['cover' => 'Works', 'title' => 'Volume I', 'process' => 'Our steps'],
            'content' => ['intro' => 'Our team', 'services' => "Design\nDevelopment", 'skills' => 'Print | Posters', 'process' => 'Review | Iterate', 'future' => 'Tour', 'website' => 'https://example.org', 'social_url' => 'https://example.org/studio', 'social' => '@studio', 'email' => 'hello@example.org'],
            'excluded' => [$two->id], 'cases' => [$one->id => ['title' => 'Study A', 'company' => 'Client A', 'goal' => 'Our goal', 'role' => 'Our role', 'outcome' => 'Our result']],
            'fit' => ['about' => 'contain', 'future' => 'cover', 'contact' => 'contain'],
        ];
        $draft = $form;
        unset($draft['fit']);
        $this->actingAs($owner)->put($edit, $draft + ['intent' => 'preview', 'about' => UploadedFile::fake()->image('draft.jpg', 200, 400)])
            ->assertSee('<figure class="image-contain">', false)->assertDontSee('image-cover')
            ->assertOk()->assertSee('Study A')->assertSee('data:image/jpeg;base64,', false)->assertDontSee('Second item');
        $this->assertDatabaseCount('portfolio_designs', 0);
        $this->assertEmpty($disk->allFiles());
        $this->get('/studio')->assertSee('Second item')->assertDontSee('Study A');
        $this->put($edit, $form + ['about' => UploadedFile::fake()->image('about.png'), 'future' => UploadedFile::fake()->image('future.jpg'), 'contact' => UploadedFile::fake()->image('contact.jpg')])->assertSessionHasNoErrors();
        $this->assertCount(3, $disk->allFiles());
        $this->get($edit)->assertOk()->assertSee('Volume I')->assertSee('Client A');
        $this->get('/studio')->assertSeeInOrder(['Our steps', 'Table of Contents'])->assertSee('Review')->assertSee('Iterate')
            ->assertSee('#123456')->assertSee('paper serif')->assertSee('image-contain')->assertSee('image-cover')->assertSee('Posters')->assertSee('Development')
            ->assertSee('Our goal')->assertSee('Our role')->assertSee('Our result')->assertSee('mailto:hello@example.org')->assertSee('https://example.org/studio')
            ->assertDontSee('Second item')->assertDontSee('slide closing');
        $this->put($edit, ['intent' => 'preview', 'remove' => ['about'], 'profile_qr' => 1] + $form)->assertOk()->assertSee('data:image/png;base64,', false);
        $this->assertCount(3, $disk->allFiles());
        $this->put($edit, ['remove' => ['about'], 'profile_qr' => 1, 'hidden' => ['future'], 'excluded' => [], 'future' => UploadedFile::fake()->image('new.png')] + $form)->assertSessionHasNoErrors();
        $this->assertCount(2, $disk->allFiles());
        $this->post('/logout');
        $this->get('/studio')->assertSee('Second item')->assertSee('data:image/png;base64,', false)->assertDontSee('Tour');
        foreach (['about', 'future', 'contact'] as $slot) {
            $this->get(route('paper.photo', [$template, $page, $slot]))->assertNotFound();
        }
    }

    public function test_paper_sample_free_customization_and_public_visibility(): void
    {
        Storage::fake('local');
        $template = PageTemplate::where('layout', 'paper')->sole();
        $this->assertSame(0, $template->price_minor);
        $this->get('/templates/paper')->assertOk()->assertSee('Olivia Wilson')->assertSee('slide-11')->assertSee('Wellness Email Funnel')->assertSee('Free');
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole(Role::create(['name' => 'Admin']));
        $admin->givePermissionTo(Permission::create(['name' => 'settings.manage']));
        $path = "/admin/templates/$template->id/paper";
        $this->actingAs($admin)->get('/admin/templates')->assertSee($path);
        $this->get($path)->assertOk()->assertSee('Olivia Wilson');
        $this->put($path, ['content' => ['name' => 'Demo only'], 'colors' => ['accent' => '#115599']])->assertSessionHasNoErrors();
        $this->get('/templates/paper')->assertSee('Demo only')->assertSee('#115599');
        $user = User::factory()->create(['name' => 'Taylor', 'username' => 'tay', 'status' => 'active', 'category' => 'personal']);
        $page = $user->currentPage();
        $project = $page->items()->create(['title' => 'Book design']);
        $base = "/dashboard/templates/$template->id";
        $this->actingAs($user)->get('/dashboard/templates')->assertOk()->assertSee('Paper Portfolio')->assertSee('Free');
        $this->get("$base/preview")->assertOk()->assertDontSee('Demo only')->assertSee('Taylor')->assertSee('Book design');
        $this->assertSame($template->id, $page->page_template_id);
        $this->assertDatabaseCount('template_orders', 0);
        $this->actingAs($user)->get("$base/paper")->assertOk()->assertSee('Book design');
        $this->put("$base/paper", ['content' => ['website' => 'javascript:bad']])->assertSessionHasErrors('content.website');
        $this->put("$base/paper", [
            'headings' => ['cover' => 'Creative'], 'content' => ['intro' => 'Art director', 'skills' => "Type | Lettering\nColor | Print", 'email' => 'public@example.org'],
            'positions' => ['skills' => 2, 'about' => 3], 'hidden' => ['closing'], 'cases' => [$project->id => ['company' => 'Paper Press']],
            'about' => UploadedFile::fake()->image('portrait.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $image = route('paper.photo', [$template, $page->id, 'about']);
        $this->get("$base/preview")->assertOk()->assertSee('Creative')->assertSeeInOrder(['Lettering', 'Art director'])->assertSee('Paper Press')->assertSee('image-contain')->assertSee($image);
        $this->get($image)->assertOk();
        $this->post('/logout');
        $this->get($image)->assertNotFound();
        $page->update(['published' => true]);
        $this->get('/tay')->assertOk()->assertSee('public@example.org')->assertSee('Art director')->assertDontSee('Olivia Wilson')->assertDontSee('class="slide closing', false);
        $this->get($image)->assertOk();
        $this->get('/templates/paper')->assertDontSee('Paper Press');
    }
}
