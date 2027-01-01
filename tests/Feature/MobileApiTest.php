<?php

namespace Tests\Feature;

use App\Models\PageTemplate;
use App\Models\PromoCode;
use App\Models\SocialPlatform;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    private function signInAs(User $user): void
    {
        auth()->forgetGuards();
        $this->withToken($user->createToken('test-device')->plainTextToken);
    }

    public function test_private_page_media_and_category_work_with_a_bearer_token(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['category' => 'cafe', 'username' => 'myshop']);
        $this->get('/api/v1/page')->assertUnauthorized()->assertJsonStructure(['message']);

        $this->signInAs($owner);
        $this->putJson('/api/v1/preferences', ['language' => 'es', 'currency' => 'GBP'])
            ->assertOk()->assertJsonPath('currency', 'GBP');
        $page = $this->putJson('/api/v1/page', ['display_name' => 'Coffee', 'published' => false])
            ->assertOk()->assertJsonPath('data.published', false)->json('data');
        $this->get($page['qr_url'])->assertOk()->assertHeader('Content-Type', 'image/png');

        $item = $this->post('/api/v1/page/items', [
            'title' => 'Latte', 'price' => '3.50', 'photo' => UploadedFile::fake()->image('latte.png'),
        ])->assertCreated()->assertJsonMissingPath('data.image')->assertJsonPath('data.price_minor', 350)
            ->assertJsonPath('data.currency', 'GBP')->json('data');
        $this->get($item['photo_url'])->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->post('/api/v1/page/items/'.$item['id'], [
            '_method' => 'PUT', 'title' => 'Iced latte', 'price' => '4.00',
            'photo' => UploadedFile::fake()->image('iced.png'),
        ])->assertOk()->assertJsonPath('data.price_minor', 400);
        $this->assertCount(1, Storage::disk('local')->files('pages'));

        $this->getJson('/api/v1/page/items?per_page=1')
            ->assertOk()->assertJsonPath('meta.per_page', 1)->assertJsonPath('data.0.title', 'Iced latte');
        $this->get('/api/v1/page/items?per_page=101')->assertUnprocessable()->assertJsonValidationErrors('per_page');

        $this->signInAs(User::factory()->create());
        $this->get($item['photo_url'])->assertNotFound();
        $this->deleteJson('/api/v1/page/items/'.$item['id'])->assertNotFound();

        $this->signInAs($owner);
        $this->putJson('/api/v1/page/category', ['category' => 'personal'])->assertOk()->assertJsonPath('data.category', 'personal');
        $this->get($item['photo_url'])->assertNotFound();
        $this->putJson('/api/v1/page/category', ['category' => 'cafe'])->assertOk();
        $this->deleteJson('/api/v1/page/items/'.$item['id'])->assertNoContent();
        $this->assertSame([], Storage::disk('local')->files('pages'));
    }

    public function test_paid_requests_and_paper_customization_use_existing_customer_rules(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $workspace = $user->ownedWorkspaces()->create(['name' => 'Studio', 'slug' => 'studio', 'status' => 'active']);
        $workspace->startFreePlan();
        $plan = SubscriptionPlan::create(['name' => 'Plus', 'slug' => 'plus', 'price_minor' => 1000]);
        PromoCode::create(['code' => 'SAVE20', 'discount_type' => 'percentage', 'discount_value' => 20]);
        $this->signInAs($user);

        $this->postJson('/api/v1/subscription/promo', ['plan_id' => $plan->id, 'promo_code' => 'save20'])
            ->assertOk()->assertJsonPath('total_minor', 800);
        $url = '/api/v1/subscription/requests/'.$plan->id;
        $this->postJson($url, ['promo_code' => 'save20', 'quoted_minor' => 700])
            ->assertUnprocessable()->assertJsonValidationErrors('promo_code');
        $pending = $this->postJson($url, ['promo_code' => 'save20', 'quoted_minor' => 800])
            ->assertCreated()->assertJsonPath('data.discount_minor', 200)->json('data.id');
        $this->getJson('/api/v1/subscription')->assertOk()->assertJsonPath('current.plan.slug', 'free')->assertJsonPath('pending.id', $pending);
        $this->deleteJson('/api/v1/subscription/requests/'.$pending)->assertNoContent();

        $paper = PageTemplate::where('layout', 'paper')->where('is_default', true)->firstOrFail();
        $template = PageTemplate::create(['name' => 'Premium', 'category' => 'personal', 'palette' => 'clay',
            'layout' => 'classic', 'available' => true, 'price_minor' => 500]);
        $this->postJson('/api/v1/templates/'.$template->id, ['action' => 'apply', 'price_minor' => 500])->assertForbidden();
        $order = $this->postJson('/api/v1/templates/'.$template->id, ['action' => 'request', 'price_minor' => 500])
            ->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->getJson('/api/v1/templates')->assertOk()->assertJsonFragment(['can_customize' => true])
            ->assertJsonFragment(['id' => $order, 'status' => 'pending']);
        $this->deleteJson('/api/v1/templates/orders/'.$order)->assertNoContent();

        $paperUrl = '/api/v1/templates/'.$paper->id.'/paper';
        $this->post($paperUrl, ['_method' => 'PUT', 'content' => ['name' => 'A Studio'],
            'about' => UploadedFile::fake()->image('about.png')])->assertOk();
        $photo = $this->getJson($paperUrl)->assertOk()->assertJsonPath('settings.content.name', 'A Studio')
            ->assertJsonMissingPath('settings.photos')->assertJsonMissingPath('overrides.photos')->json('photo_urls.about');
        $this->get($photo)->assertOk();
        $this->get('/api/v1/templates/'.$paper->id.'/preview')->assertOk()
            ->assertSee($photo, false)->assertSee('A Studio');
    }

    public function test_workspace_drafts_and_social_account_metadata_enforce_membership(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $workspace = $owner->ownedWorkspaces()->create(['name' => 'Studio', 'slug' => 'studio', 'status' => 'active']);
        $workspace->members()->attach($owner, ['role' => 'owner', 'status' => 'active']);
        $workspace->members()->attach($member, ['role' => 'member', 'status' => 'active']);
        $platform = SocialPlatform::create(['name' => 'Example', 'slug' => 'example']);
        $workspace->socialAccounts()->create(['social_platform_id' => $platform->id, 'external_account_id' => 'provider-id',
            'account_name' => 'Studio', 'status' => 'connected']);
        $base = '/api/v1/workspaces/'.$workspace->id;

        $this->signInAs($owner);
        $id = $this->postJson($base.'/drafts', ['caption' => 'Draft'])->assertCreated()->json('data.id');
        $url = $base.'/drafts/'.$id;
        $this->putJson($url, ['caption' => 'Edited'])->assertOk()->assertJsonPath('data.caption', 'Edited');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('total_posts', 1)->assertJsonPath('connected_accounts', 1);

        $this->signInAs($member);
        $this->getJson($url)->assertOk();
        $this->getJson($base.'/social-accounts')->assertOk()->assertJsonPath('data.0.platform.slug', 'example')
            ->assertJsonMissingPath('data.0.external_account_id')->assertJsonMissingPath('data.0.token');
        $this->deleteJson($url)->assertNotFound();

        $this->signInAs(User::factory()->create());
        $this->getJson($url)->assertNotFound();
        $this->getJson($base.'/social-accounts')->assertNotFound();

        $this->signInAs($owner);
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($base.'/drafts')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_dashboard_offers_ads_only_without_a_current_paid_subscription(): void
    {
        $user = User::factory()->create();
        $free = $user->ownedWorkspaces()->create(['name' => 'Free studio', 'slug' => 'free-studio', 'status' => 'active']);
        $free->members()->attach($user, ['role' => 'owner', 'status' => 'active']);
        $free->startFreePlan();

        $teamOwner = User::factory()->create();
        $team = $teamOwner->ownedWorkspaces()->create(['name' => 'Team', 'slug' => 'team', 'status' => 'active']);
        $plan = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro', 'price_minor' => 1000]);
        $subscription = $team->subscriptions()->create(['subscription_plan_id' => $plan->id, 'status' => 'active']);

        $this->signInAs($user);
        $dashboard = '/api/v1/dashboard?workspace_id='.$free->id;
        $this->getJson($dashboard)->assertOk()->assertJsonPath('ads_eligible', true);

        $team->members()->attach($user, ['role' => 'member', 'status' => 'active']);
        $this->getJson($dashboard)->assertOk()
            ->assertJsonPath('subscription.plan.slug', 'free')->assertJsonPath('ads_eligible', false);

        $subscription->update(['status' => 'trialing', 'trial_ends_at' => now()->addDay()]);
        $this->getJson($dashboard)->assertOk()->assertJsonPath('ads_eligible', false);

        $subscription->update(['trial_ends_at' => now()->subDay()]);
        $this->getJson($dashboard)->assertOk()->assertJsonPath('ads_eligible', true);

        $subscription->update(['status' => 'pending']);
        $this->getJson($dashboard)->assertOk()->assertJsonPath('ads_eligible', true);
    }

    public function test_recovery_returns_json_and_password_reset_revokes_mobile_tokens(): void
    {
        Notification::fake();
        $user = User::factory()->create(['username' => 'studio']);
        $user->createToken('existing');
        $data = ['email' => $user->email];

        $this->post('/api/v1/auth/forgot-username', $data)->assertAccepted();
        $this->post('/api/v1/auth/forgot-password', $data)->assertAccepted();
        $this->post('/api/v1/auth/reset-password', $data + [
            'token' => Password::createToken($user),
            'password' => 'new-test-password',
            'password_confirmation' => 'new-test-password',
        ])->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/v1/auth/login', ['email' => 'studio', 'password' => 'new-test-password'])
            ->assertOk()->assertJsonPath('verification_required', false)->assertJsonStructure(['token']);
    }

    public function test_mobile_video_requires_verification_and_supports_range_requests(): void
    {
        Storage::fake('local');
        $user = User::factory()->unverified()->create(['verification_required' => true]);
        $this->signInAs($user);
        $this->getJson('/api/v1/auth/status')->assertOk()->assertJsonPath('verification_required', true);
        $this->get('/api/v1/page/video')->assertForbidden()->assertJsonPath('code', 'email_verification_required');

        $user->markEmailAsVerified();
        auth()->forgetGuards();
        $video = UploadedFile::fake()->createWithContent('intro.mp4', file_get_contents(public_path('kinetic/reel.mp4')));
        $url = $this->post('/api/v1/page/video', ['video' => $video])
            ->assertOk()->assertJsonMissingPath('data.profile_video')->json('data.video_url');
        $this->get($url, ['Range' => 'bytes=0-127'])->assertStatus(206)->assertHeader('Content-Type', 'video/mp4');
        $this->deleteJson($url)->assertNoContent();
        $this->get($url)->assertNotFound();
        $this->assertSame([], Storage::disk('local')->files('reels'));
    }
}
