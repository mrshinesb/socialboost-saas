<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\UsernameReminder;
use App\Services\EmailVerificationCodes;
use App\Services\RegistrationCaptcha;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountAccessController extends Controller
{
    public function captcha(RegistrationCaptcha $captcha)
    {
        return response()->json($captcha->issue())->header('Cache-Control', 'no-store');
    }

    public function recover(Request $request)
    {
        $email = strtolower($request->validate(['email' => ['required', 'email', 'max:255']])['email']);
        $remind = $request->routeIs('username.email', 'api.v1.auth.forgot-username');
        $user = User::whereRaw('LOWER(email) = ?', [$email])->where('status', 'active')->first();
        if ($user) {
            if ($remind && $user->username) {
                RateLimiter::attempt("username-reminder:$user->id", 1, fn () => $user->notify(new UsernameReminder), 60);
            } elseif (! $remind) {
                Password::sendResetLink(['email' => $user->email]);
            }
        }

        $message = 'If an active account matches that email, you’ll receive '.($remind ? 'a username reminder.' : 'a password reset link.');

        return $request->routeIs('api.v1.*')
            ? response()->json(['message' => $message], 202)
            : back()->with('status', $message);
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

        if ($request->routeIs('api.v1.*')) {
            if ($status !== Password::PASSWORD_RESET) {
                throw ValidationException::withMessages([
                    'email' => 'This reset link is invalid or expired. Request a new one.',
                ]);
            }

            return response()->json(['message' => 'Password updated. Sign in with your new password.']);
        }

        return $status === Password::PASSWORD_RESET
            ? to_route('login')->with('status', 'Password updated. Sign in with your new password.')
            : back()->withErrors(['email' => 'This reset link is invalid or expired. Request a new one.']);
    }

    public function notice(Request $request)
    {
        return $request->user()->needsVerification()
            ? view('customer.verify') : to_route('dashboard');
    }

    public function verify(Request $request, EmailVerificationCodes $codes)
    {
        $user = $request->user();
        $api = $request->expectsJson() || $request->is('api/*');
        if (! $user->needsVerification()) {
            return $api ? response()->json(['message' => 'Already verified.']) : to_route('dashboard');
        }

        $code = $request->input('code');
        if (! is_string($code) || ! preg_match('/^[0-9]{6}$/D', $code) || ! $codes->consume($user, $code)) {
            $error = 'Invalid or expired code. Enter the latest six-digit code or request a new one.';

            return $api ? response()->json(['message' => $error], 422)
                : to_route('verification.notice')->withErrors(['code' => $error]);
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        if ($api) {
            return response()->json(['message' => 'Email verified.']);
        }

        return to_route('dashboard')->with('saved', 'Email verified. Welcome to CloudFolio.');
    }

    public function resend(Request $request)
    {
        if ($request->user()->needsVerification()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return ($request->expectsJson() || $request->is('api/*')) ? response()->json(['message' => 'Verification code requested.'])
            : to_route('verification.notice')->with('status', 'A new code has been sent. Previous codes no longer work.');
    }
}
