<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SocialBoostTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sign_in_and_logout(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'Admin']));
        $user->givePermissionTo(Permission::create(['name' => 'payments.view']));
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/admin/dashboard');
        $this->get('/admin/login')->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk()->assertSee('Recent transactions');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_support_cannot_view_billing(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole(Role::create(['name' => 'Support Manager']));
        $this->actingAs($user)->get('/admin/dashboard')->assertOk()
            ->assertDontSee('Recent transactions')->assertDontSee('Successful payments');
    }

    public function test_inactive_admin_is_blocked_and_attempts_are_limited(): void
    {
        $user = User::factory()->create(['status' => 'inactive']);
        $user->assignRole(Role::create(['name' => 'Admin']));
        $credentials = ['email' => $user->email, 'password' => 'password'];
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', $credentials)->assertSessionHasErrors('email');
            $this->assertGuest();
        }
        $this->post('/admin/login', $credentials)->assertStatus(429);
    }

    public function test_workspace_access_with_a_bearer_token(): void
    {
        $free = SubscriptionPlan::create(['name' => 'Free', 'slug' => 'free']);
        $this->getJson('/api/v1/plans')->assertOk()->assertJsonPath('0.id', $free->id);
        $registration = $this->postJson('/api/v1/auth/register', $this->captchaFields() + [
            'plan_id' => $free->id,
            'name' => 'Test', 'email' => 'test@example.org', 'workspace_name' => 'Example',
            'password' => 'test-password', 'password_confirmation' => 'test-password',
        ])->assertCreated();
        $id = $registration->json('workspace.id');
        $this->withToken($registration->json('token'));
        $this->getJson('/api/v1/workspaces')->assertForbidden();
        User::sole()->markEmailAsVerified();
        auth()->forgetGuards();
        $this->getJson('/api/v1/workspaces')->assertOk()->assertJsonCount(1);
        $this->getJson("/api/v1/dashboard?workspace_id=$id")->assertOk()->assertJsonPath('workspace.id', $id);
        $this->getJson('/api/v1/dashboard?workspace_id=999')->assertForbidden();
        $this->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
