<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialProfilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_profiles_sync_between_web_and_mobile_without_connecting_platforms(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'category' => 'personal']);
        $workspace = $owner->ownedWorkspaces()->create(['name' => 'Studio', 'slug' => 'studio', 'status' => 'active']);
        $workspace->members()->attach($owner, ['role' => 'owner', 'status' => 'active']);
        $web = '/dashboard/social-accounts/'.$workspace->id;
        $api = '/api/v1/workspaces/'.$workspace->id.'/social-accounts';

        $this->actingAs($owner)->get(route('social-accounts.index'))
            ->assertOk()->assertSee('Add account')->assertSee('X (Twitter)');
        $this->post($web, [
            'platform' => 'youtube', 'account_handle' => '@studio', 'profile_url' => 'https://www.youtube.com/@studio',
        ])->assertRedirect($web);
        $profile = $workspace->socialAccounts()->sole();
        $this->assertSame('manual', $profile->status);
        $this->assertNull($profile->connected_at);
        $this->get($web)->assertOk()->assertSee('href="https://www.youtube.com/@studio"', false);

        auth()->forgetGuards();
        $this->withToken($owner->createToken('test')->plainTextToken)
            ->putJson($api.'/'.$profile->id, [
                'account_handle' => '@studio-next', 'profile_url' => 'https://www.youtube.com/@studio-next',
            ])->assertNoContent();
        $this->getJson($api)->assertOk()->assertJsonPath('data.0.account_handle', '@studio-next')
            ->assertJsonPath('data.0.profile_url', 'https://www.youtube.com/@studio-next')
            ->assertJsonMissingPath('data.0.external_account_id');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('connected_accounts', 0);

        $viewer = User::factory()->create();
        $workspace->members()->attach($viewer, ['role' => 'member', 'status' => 'active']);
        auth()->forgetGuards();
        $this->withToken($viewer->createToken('test')->plainTextToken)
            ->putJson($api.'/'.$profile->id, [
                'account_handle' => 'other', 'profile_url' => 'https://example.com/other',
            ])->assertNotFound();
    }
}
