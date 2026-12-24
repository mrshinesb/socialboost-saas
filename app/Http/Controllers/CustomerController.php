<?php

namespace App\Http\Controllers;

use App\Actions\RegisterCustomer;
use App\Http\Requests\RegisterRequest;
use App\Models\PromoCode;
use App\Models\SubscriptionPlan;
use App\Services\Region;
use App\Services\RegistrationCaptcha;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function form(Request $request)
    {
        $register = $request->routeIs('register');
        $identity = $register ? $request->session()->get('signup_identity') : null;
        if ($identity && $identity['expires'] <= now()->timestamp) {
            $request->session()->forget('signup_identity');

            return to_route('register')->withErrors(['social' => 'Your social sign-up expired. Please reconnect.']);
        }
        $plans = $register ? SubscriptionPlan::available()->get() : [];
        $providers = config('services.show_social_login')
            ? array_filter(['google', 'facebook'], [SocialAuthController::class, 'configured'])
            : [];

        $captcha = $register ? app(RegistrationCaptcha::class)->issue() : null;

        return view('customer.auth', compact('register', 'identity', 'plans', 'providers', 'captcha'));
    }

    public function previewPromo(Request $request)
    {
        $data = $request->validate(['plan_id' => ['required', 'integer'], 'promo_code' => ['required', 'string', 'max:40']]);
        $plan = SubscriptionPlan::available()->find($data['plan_id']);
        $promo = PromoCode::where('code', strtoupper(trim($data['promo_code'])))->first();
        if (! $plan || ! $promo?->availableFor(null) || ! ($discount = $promo->discount($plan))) {
            throw ValidationException::withMessages(['promo_code' => __('This code is unavailable for the selected plan.')]);
        }

        return response()->json(['total_minor' => $plan->price_minor - $discount,
            'original_price_minor' => $plan->price_minor,
            'discount_minor' => $discount,
            'currency' => $plan->currency,
            'message' => __('First :period :total · Save :discount', [
                'period' => __($plan->billing_interval),
                'total' => Region::money($plan->price_minor - $discount),
                'discount' => Region::money($discount),
            ])]);
    }

    public function register(RegisterRequest $request, RegisterCustomer $register)
    {
        [$user,$workspace] = $register->handle($request->validated(), $request->identity());
        $request->session()->forget('signup_identity');
        if ($pending = $workspace->pendingSubscription) {
            $request->session()->flash('saved', $pending->plan->name.' requested. Free access is active until approval.');
        }
        Auth::login($user);
        $request->session()->regenerate();

        return to_route('verification.notice');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (! str_contains($credentials['email'], '@')) {
            $credentials['username'] = strtolower($credentials['email']);
            unset($credentials['email']);
        }

        if (! Auth::attempt($credentials + ['status' => 'active'], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Check your email or username and password and try again.']);
        }

        $request->session()->forget('signup_identity');
        $request->session()->regenerate();

        $user = $request->user();
        if ($user->needsVerification()) {
            return to_route('verification.notice');
        }
        if ($user->isAdmin()) {
            return to_route('admin.dashboard');
        }
        if ($user->category === 'personal' && $user->hasPublicUsername()
            && $request->session()->get('url.intended') === route('page.wiki', ['username' => $user->username])) {
            return redirect()->intended();
        }

        return to_route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
