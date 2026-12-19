<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\UsernameReminder;
use App\Notifications\VerifyEmailCode;
use App\Services\EmailVerificationCodes;
use Illuminate\Auth\Notifications\ResetPassword;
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
        Notification::assertSentTo($user, VerifyEmailCode::class);
        $this->post('/email/verification-notification')->assertRedirect('/email/verify');
        Notification::assertSentToTimes($user, VerifyEmailCode::class, 2);
        [$first, $second] = Notification::sent($user, VerifyEmailCode::class)->all();
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $second->code);
        $this->post('/email/verify', ['code' => $first->code])->assertSessionHasErrors('code');
        $this->post('/email/verify', ['code' => $second->code])->assertRedirect('/dashboard');
        $this->assertFalse(app(EmailVerificationCodes::class)->consume($user, $second->code));
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $this->get('/dashboard')->assertOk();
    }

    public function test_codes_expire_and_failed_attempts_require_a_new_code(): void
    {
        Notification::fake();
        $this->post('/register', $this->fields() + $this->captchaFields());
        $user = User::sole();
        $code = Notification::sent($user, VerifyEmailCode::class)->first()->code;
        $wrong = $code === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/email/verify', ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post('/email/verify', compact('code'))->assertSessionHasErrors('code');
        $this->post('/email/verification-notification');
        $code = Notification::sent($user, VerifyEmailCode::class)->last()->code;
        $this->travel(11)->minutes();
        $this->post('/email/verify', compact('code'))->assertSessionHasErrors('code');
        $this->assertFalse($user->refresh()->hasVerifiedEmail());
    }

    public function test_api_verifies_using_the_emailed_code_and_embedded_logo(): void
    {
        $token = $this->postJson('/api/v1/auth/register', $this->fields() + $this->captchaFields())->assertCreated()->json('token');
        $mail = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertStringContainsString('cid:', $mail->getHtmlBody());
        $this->assertStringNotContainsString('href=', $mail->getHtmlBody());
        $this->assertSame(1, preg_match('/[0-9]{6}/', $mail->getTextBody(), $matches));
        $this->assertStringContainsString($matches[0], $mail->getHtmlBody());
        $this->withToken($token)->postJson('/api/v1/auth/verify', ['code' => $matches[0]])->assertOk();
        $this->assertTrue(User::sole()->hasVerifiedEmail());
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
        $this->post('/login', ['email' => $user->email, 'password' => 'new-test-password'])->assertRedirect('/dashboard');
    }
}
