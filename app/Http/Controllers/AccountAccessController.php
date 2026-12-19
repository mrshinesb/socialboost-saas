<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\UsernameReminder;
use App\Services\RegistrationCaptcha;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AccountAccessController extends Controller
{
    public function captcha(RegistrationCaptcha $captcha)
    {
        return response()->json($captcha->issue())->header('Cache-Control', 'no-store');
    }

    public function recover(Request $request)
    {
        $email = strtolower($request->validate(['email' => ['required', 'email', 'max:255']])['email']);
        $remind = $request->routeIs('username.email');
        $user = User::whereRaw('LOWER(email) = ?', [$email])->where('status', 'active')->first();
        if ($user) {
            if ($remind && $user->username) {
                RateLimiter::attempt("username-reminder:$user->id", 1, fn () => $user->notify(new UsernameReminder), 60);
            } elseif (! $remind) {
                Password::sendResetLink(['email' => $user->email]);
            }
        }

        return back()->with('status', 'If an active account matches that email, you’ll receive '.($remind ? 'a username reminder.' : 'a password reset link.'));
    }

    public function resetForm(Request $request, string $token)
    {
        return view('customer.recovery', ['mode' => 'reset', 'token' => $token, 'email' => $request->string('email')->toString()]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'], 'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);
        $status = Password::reset($data + ['status' => 'active'], function (User $user, string $password) {
            DB::transaction(function () use ($user, $password) {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();
                $user->tokens()->delete();
                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
                }
            });
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? to_route('login')->with('status', 'Password updated. Sign in with your new password.')
            : back()->withErrors(['email' => 'This reset link is invalid or expired. Request a new one.']);
    }

    public function notice(Request $request)
    {
        return $request->user()->needsVerification()
            ? view('customer.verify') : to_route('dashboard');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return to_route('dashboard')->with('saved', 'Email verified. Welcome to SocialBoost.');
    }

    public function resend(Request $request)
    {
        if ($request->user()->needsVerification()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return ($request->expectsJson() || $request->is('api/*')) ? response()->json(['message' => 'Verification email requested.'])
            : to_route('verification.notice')->with('status','Another verification email has been sent.');
    }
}
