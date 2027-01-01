<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ConfirmAccountDeletion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_deletion_requires_an_email_link_and_an_explicit_confirmation(): void
    {
        Storage::fake('local');
        Notification::fake();
        $customer = User::factory()->create(['category' => 'personal']);
        $other = User::factory()->create(['category' => 'personal']);
        $page = $customer->currentPage();
        $page->update(['profile_video' => 'reels/demo.mp4', 'published' => true]);
        Storage::disk('local')->put('reels/demo.mp4', 'demo');
        $customer->wikiEntries()->create(['title' => 'Notes', 'content' => 'Private']);
        $customer->createToken('test-device');

        $this->get('/privacy-policy')->assertOk()->assertSee('CloudFolio privacy policy');
        $this->get('/delete-account')->assertOk();
        $this->post('/delete-account', ['email' => $customer->email])->assertRedirect('/delete-account');
        $confirmation = Notification::sent($customer, ConfirmAccountDeletion::class)->sole()->url;
        $this->post(url('/delete-account/confirm/'.$customer->id), ['confirm' => '1'])->assertForbidden();
        $this->get($confirmation)->assertOk()->assertSee('Permanently delete my account');
        $this->post($confirmation)->assertSessionHasErrors('confirm');
        $this->assertModelExists($customer);

        $this->post($confirmation, ['confirm' => '1'])->assertRedirect('/delete-account');
        $this->assertModelMissing($customer);
        $this->assertModelMissing($page);
        $this->assertDatabaseMissing('wiki_entries', ['user_id' => $customer->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $customer->id]);
        Storage::disk('local')->assertMissing('reels/demo.mp4');
        $this->assertModelExists($other);
        $this->get($confirmation)->assertNotFound();
    }

    public function test_deletion_preserves_workspaces_with_other_members_for_support_review(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $member = User::factory()->create();
        $workspace = $customer->ownedWorkspaces()->create(['name' => 'Shared studio', 'slug' => 'shared-studio', 'status' => 'active']);
        $workspace->members()->attach($member, ['role' => 'member', 'status' => 'active']);

        $this->post('/delete-account', ['email' => $customer->email])->assertRedirect('/delete-account');
        $confirmation = Notification::sent($customer, ConfirmAccountDeletion::class)->sole()->url;
        $this->post($confirmation, ['confirm' => '1'])->assertRedirect('/support/contact');
        $this->assertModelExists($customer);
        $this->assertModelExists($member);
        $this->assertModelExists($workspace);
    }
}
