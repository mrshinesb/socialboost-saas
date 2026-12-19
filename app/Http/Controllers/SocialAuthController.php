<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public static function configured(string $provider): bool
    {
        return filled(config("services.$provider.client_id")) && filled(config("services.$provider.client_secret"));
    }

    public function redirect(Request $request, string $provider)
    {
        abort_unless(self::configured($provider), 404);
        $request->session()->forget('signup_identity');
        $request->session()->put('oauth_provider', $provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider)
    {
        abort_unless(self::configured($provider), 404);
        if ($request->session()->pull('oauth_provider') !== $provider || ! $request->filled('code')) {
            return to_route('login')->withErrors(['social' => 'Sign-in was cancelled or expired. Please try again.']);
        }

        try {
            $remote = Socialite::driver($provider)->user();
        } catch (\Exception $error) {
            return to_route('login')->withErrors(['social' => 'Social sign-in failed. Please try again or use email.']);
        }

        $id = (string) $remote->getId();
        if ($id === '' || strlen($id) > 191) {
            return to_route('login')->withErrors(['social' => 'The provider did not return a valid identity.']);
        }
        $user = User::where('social_provider', $provider)->where('social_id', $id)->first();
        if ($user) {
            abort_unless($user->isActive(), 403);
            Auth::login($user);
            $request->session()->regenerate();

            if (str_starts_with((string) $request->session()->get('url.intended'), url('/email/verify').'/')) {
                return redirect()->intended();
            }

            return to_route($request->user()->needsVerification() ? 'verification.notice' : ($request->user()->isAdmin() ? 'admin.dashboard' : 'dashboard'));
        }

        $email = strtolower(trim((string) $remote->getEmail()));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ($provider === 'google' && ! ($remote->getRaw()['email_verified'] ?? false))) {
            return to_route('register')->withErrors(['social' => 'No usable email was provided. Register with your email instead.']);
        }
        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return to_route('login')->withErrors(['social' => 'This email already has an account. Use your original sign-in method.']);
        }

        $request->session()->regenerate();
        $request->session()->put('signup_identity', [
            'provider' => $provider, 'id' => $id, 'email' => $email, 'name' => $remote->getName(), 'expires' => now()->addMinutes(15)->timestamp,
        ]);

        return to_route('register');
    }

    public function reset(Request $request)
    {
        $request->session()->forget('signup_identity');

        return to_route('register');
    }
}
