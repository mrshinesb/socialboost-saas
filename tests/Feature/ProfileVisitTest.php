<?php

namespace Tests\Feature;

use App\Models\ProfileVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileVisitTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_views_count_once_per_window_and_only_name_opted_in_viewers(): void
    {
        $owner = User::factory()->create(['username' => 'studio', 'category' => 'personal', 'status' => 'active']);
        $page = $owner->currentPage();
        $page->update(['published' => true]);
        $public = $page->publicUrl();

        $this->get(route('page.legacy', $page->public_id))->assertRedirect($public);
        $this->head($public)->assertOk();
        $this->get($public, ['Sec-Purpose' => 'prefetch'])->assertOk();
        $this->assertDatabaseCount('profile_visits', 0);

        $session = $this->get($public)->assertOk()->getCookie(config('session.cookie'));
        $this->withCookie($session->getName(), $session->getValue())->get($public)->assertOk();
        $this->assertDatabaseCount('profile_visits', 1);

        $named = User::factory()->create(['username' => 'visiting', 'category' => 'personal', 'status' => 'active', 'name' => 'Named Visitor', 'share_profile_visits' => true]);
        $this->actingAs($named)->get($public)->assertOk();
        $this->get($public)->assertOk();

        $private = User::factory()->create(['name' => 'Private Visitor', 'status' => 'active']);
        $this->actingAs($private)->get($public)->assertOk();

        $this->actingAs($owner)->get($public)->assertOk();
        $this->get('/dashboard/profile/views')->assertOk()->assertSee('Named Visitor')->assertDontSee('Private Visitor');
        $this->getJson('/api/v1/page/views')->assertOk()
            ->assertJsonPath('summary.total', 3)
            ->assertJsonPath('summary.anonymous', 2)
            ->assertJsonPath('data.0.username', 'visiting')
            ->assertJsonMissingPath('data.0.email');

        $this->actingAs($named)->getJson('/api/v1/page/views')
            ->assertOk()->assertJsonPath('summary.total', 0);
        $this->putJson('/api/v1/page/views/privacy', ['share_visits' => false])
            ->assertOk()->assertJsonPath('share_visits', false);
        $this->put('/dashboard/profile/views/privacy', ['share_visits' => '1'])->assertRedirect('/dashboard/profile/views');

        $this->actingAs($owner)->getJson('/api/v1/page/views')->assertOk()
            ->assertJsonPath('summary.total', 3)
            ->assertJsonPath('summary.anonymous', 3)
            ->assertJsonCount(0, 'data');
    }

    public function test_mobile_owner_preview_and_expired_views_do_not_affect_counts(): void
    {
        $owner = User::factory()->create(['username' => 'studio', 'category' => 'personal', 'status' => 'active']);
        $page = $owner->currentPage();
        $page->update(['published' => true]);
        ProfileVisit::create(['customer_page_id' => $page->id, 'viewed_at' => now()->subDays(31)]);

        $token = $owner->createToken('mobile')->plainTextToken;
        $preview = $this->withToken($token)->getJson('/api/v1/page')->assertOk()->json('data.owner_preview_url');
        $this->getJson('/api/v1/page/views')->assertOk()->assertJsonPath('summary.total', 0);
        auth()->forgetGuards();
        $this->flushHeaders();

        $this->get($preview)->assertOk();
        $this->get(strtok($preview, '?'))->assertForbidden();
        $page->update(['published' => false]);
        $this->get($preview)->assertNotFound();
        $this->get($page->publicUrl())->assertNotFound();
        $this->getJson('/api/v1/page/views')->assertUnauthorized();
        $this->assertDatabaseCount('profile_visits', 1);
    }
}
