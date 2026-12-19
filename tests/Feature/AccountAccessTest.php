<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\UsernameReminder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use RefreshDatabase;

    private function fields(): array
    {
        $plan = SubscriptionPlan::create(['name' => 'Free', 'slug' => 'free']);

        return ['name' => 'Sam', 'username' => 'Sam_42', 'email' => 'sam@example.org', 'password' => 'test-password',
            'password_confirmation' => 'test-password', 'category' => 'personal', 'plan_id' => $plan->id];
    }

    public function test_captcha_expires_and_cannot_be_replayed(): void
    {
        $data = $this->fields();
        $this->get('/register')->assertOk()->assertSee('captcha-image');
        $this->post('/register', $data)->assertSessionHasErrors('captcha');
        $image = $this->getJson('/api/v1/auth/captcha')->assertOk()->assertJsonMissingPath('captcha')->json();
        $this->assertStringStartsWith('data:image/png;base64,', $image['image']);
        $fields = $this->captchaFields();
        $this->post('/register', $data + ['captcha' => '000000'] + $fields)->assertSessionHasErrors('captcha');
        $this->post('/register', $data + $fields)->assertSessionHasErrors('captcha');
        $fields = $this->captchaFields();
        $this->travel(11)->minutes();
        $this->post('/register', $data + $fields)->assertSessionHasErrors('captcha');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_verification_and_resend(): void
    {
        Notification::fake();
        $this->post('/register', $this->fields() + $this->captchaFields())->assertRedirect('/email/verify');
        $user = User::sole();
        $this->assertNull($user->email_verified_at);
        $this->assertSame('sam_42', $user->username);
        $this->get('/dashboard')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk()->assertSee('sam_42');
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->post('/email/verification-notification')->assertRedirect('/email/verify');
        Notification::assertSentToTimes($user, VerifyEmail::class, 2);
        $url = Notification::sent($user, VerifyEmail::class)->first()->toMail($user)->actionUrl;
        $this->get($url.'x')->assertForbidden();
        $this->get($url)->assertRedirect('/dashboard');
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $this->get('/dashboard')->assertOk();
    }

    public function test_username_reminder_and_sign_in(): void
    {
        Notification::fake();
        $user = User::factory()->create(['username' => 'sam_42', 'status' => 'active']);
        $this->get('/forgot-username')->assertOk()->assertSee('Forgot username?');
        $this->post('/forgot-username', ['email' => 'absent@example.org'])->assertSessionHas('status');
        $message = session('status');
        Notification::assertNothingSent();
        $this->post('/forgot-username', ['email' => $user->email])->assertSessionHas('status', $message);
        Notification::assertSentTo($user, UsernameReminder::class, fn ($notification) => str_contains(implode(' ', $notification->toMail($user)->introLines), 'sam_42'));
        $this->post('/login', ['email' => 'SAM_42', 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_password_reset_revokes_tokens_and_link_is_single_use(): void
    {
        Notification::fake();
        $user = User::factory()->create(['status' => 'active']);
        $user->createToken('test');
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
        $mail = Notification::sent($user, ResetPassword::class)->first();
        $this->get($mail->toMail($user)->actionUrl)->assertOk()->assertSee('Set a new password');
        $data = ['email' => $user->email, 'token' => $mail->token, 'password' => 'new-test-password', 'password_confirmation' => 'new-test-password'];
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post('/login',['email' => $user->email, 'password' => 'new-test-password'])->assertRedirect('/dashboard');
    }
}
