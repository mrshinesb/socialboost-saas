<?php

namespace Tests\Feature;

use App\Models\PromoCode;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private SubscriptionPlan $free;

    private SubscriptionPlan $pro;

    private array $data = ['name' => 'Sam', 'category' => 'personal', 'email' => 'sam@example.org',
        'password' => 'test-password', 'password_confirmation' => 'test-password'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->free = SubscriptionPlan::create(['name' => 'Free', 'slug' => 'free']);
        $this->pro = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro', 'price_minor' => 1900]);
        PromoCode::create(['code' => 'SAVE20', 'discount_type' => 'percentage', 'discount_value' => 20, 'plan_slugs' => ['pro']]);
    }

    public function test_plan_is_required_and_invalid_promo_rolls_back_registration(): void
    {
        $this->get('/register')->assertOk()->assertSee('Choose a plan')->assertSee('Enter promo code');
        $this->post('/register', $this->data)->assertSessionHasErrors('plan_id');
        $this->postJson('/api/v1/auth/register', $this->data)->assertJsonValidationErrors('plan_id');
        $this->post('/register', $this->captchaFields() + $this->data + ['plan_id' => $this->free->id, 'promo_code' => 'SAVE20'])->assertSessionHasErrors('promo_code');
        $this->post('/register', $this->captchaFields() + $this->data + ['plan_id' => $this->pro->id, 'promo_code' => 'BAD'])->assertSessionHasErrors('promo_code');
        $this->pro->update(['is_active' => false]);
        $this->post('/register', $this->captchaFields() + $this->data + ['plan_id' => $this->pro->id])->assertSessionHasErrors('plan_id');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('workspaces', 0);
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_registration_with_promo_requests_paid_plan_and_starts_free(): void
    {
        $choice = ['plan_id' => $this->pro->id, 'promo_code' => 'save20'];
        $this->postJson('/register/promo', $choice)->assertOk()->assertJsonPath('total_minor', 1520);
        $this->post('/register', $this->captchaFields() + $this->data + $choice + ['quoted_minor' => 1])->assertSessionHasErrors('promo_code');
        $this->post('/register', $this->captchaFields() + $this->data + $choice + ['quoted_minor' => 1520])->assertRedirect('/email/verify');
        $workspace = User::sole()->billingWorkspace();
        $this->assertSame('free', $workspace->currentSubscription->plan->slug);
        $this->assertSame('pro', $workspace->pendingSubscription->plan->slug);
        $this->assertSame(380, $workspace->pendingSubscription->discount_minor);
        $this->assertDatabaseCount('promo_redemptions', 0);
        $this->get('/email/verify')->assertSee('Pro requested');
    }

    public function test_social_buttons_are_hidden_by_default_and_can_be_restored(): void
    {
        config(['services.google.client_id' => 'test', 'services.google.client_secret' => 'secret']);
        foreach (['/login', '/register'] as $path) {
            $this->get($path)->assertOk()->assertSee('name="email"', false)
                ->assertDontSee('Google')->assertDontSee('Facebook')->assertDontSee('Or use email');
        }

        config(['services.show_social_login' => true]);
        $this->get('/login')->assertSee('Continue with Google')->assertDontSee('Facebook');
        $this->get('/register')->assertSee('Continue with Google')->assertDontSee('Facebook');
    }

    public function test_social_redirect_uses_session_state_and_rejects_an_invalid_callback(): void
    {
        config(['services.google.client_id' => 'test', 'services.google.client_secret' => 'secret']);
        $this->get('/auth/google/redirect')->assertRedirect()->assertSessionHas('state')->assertSessionHas('oauth_provider', 'google');
        $this->get('/auth/google/callback?code=test&state=wrong')->assertRedirect('/login')->assertSessionHasErrors('social');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_registration_requires_plan_and_accepts_only_provider_email(): void
    {
        config(['services.google.client_id' => 'test', 'services.google.client_secret' => 'secret']);
        $remote = (new SocialUser)->setRaw(['email_verified' => true])->map(['id' => '123', 'email' => 'sam@example.org', 'name' => 'Sam']);
        Socialite::shouldReceive('driver')->with('google')->twice()->andReturnSelf();
        Socialite::shouldReceive('user')->twice()->andReturn($remote);
        $this->withSession(['oauth_provider' => 'google'])->get('/auth/google/callback?code=test')->assertRedirect('/register');
        $this->get('/register')->assertSee('sam@example.org')->assertDontSee('Confirm password');
        $fields = ['category' => 'cafe', 'name' => 'Sam Cafe', 'email' => 'fake@example.org'];
        $this->post('/register', $fields)->assertSessionHasErrors('plan_id');
        $this->post('/register', $this->captchaFields() + $fields + ['plan_id' => $this->free->id])->assertRedirect('/email/verify');
        $this->assertDatabaseHas('users', ['email' => 'sam@example.org', 'social_provider' => 'google', 'social_id' => '123']);
        $this->post('/logout');
        $this->withSession(['oauth_provider' => 'google'])->get('/auth/google/callback?code=test')->assertRedirect('/email/verify');
        $this->assertAuthenticatedAs(User::sole());
    }

    public function test_facebook_does_not_link_an_existing_account_by_email(): void
    {
        config(['services.facebook.client_id' => 'test', 'services.facebook.client_secret' => 'secret']);
        User::factory()->create(['email' => 'sam@example.org']);
        $remote = (new SocialUser)->map(['id' => '456', 'email' => 'sam@example.org']);
        Socialite::shouldReceive('driver')->with('facebook')->once()->andReturnSelf();
        Socialite::shouldReceive('user')->once()->andReturn($remote);
        $this->withSession(['oauth_provider' => 'facebook'])->get('/auth/facebook/callback?code=test')->assertSessionHasErrors('social');
        $this->assertGuest();
        $this->assertNull(User::sole()->social_id);
    }
}
