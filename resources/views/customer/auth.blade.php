@extends('customer.layout')
@section('title', $register ? __('Create account') : __('Sign in'))
@section('content')
<main class="wrap auth">
    <div class="art" aria-hidden="true">
        <div class="eyebrow">SOCIALBOOST</div>
        <h2>{{ __('Your work.') }}<br>{{ __('Your shop.') }}<br><em>{{ __('One QR.') }}</em></h2>
        <svg viewBox="0 0 480 300" fill="none">
            <g stroke="#c1b9ff" stroke-width="1.5">
                <ellipse cx="240" cy="155" rx="229" ry="81" transform="rotate(-19 240 155)"/>
                <ellipse cx="240" cy="155" rx="213" ry="98" transform="rotate(22 240 155)"/>
            </g>
            <circle cx="389" cy="65" r="10" fill="#ddff91"/>
            <circle cx="78" cy="202" r="15" fill="#ff977f"/>
            <g transform="rotate(-10 240 155)">
                <rect x="139" y="46" width="211" height="220" rx="24" fill="#302291"/>
                <rect x="130" y="37" width="211" height="220" rx="24" fill="white"/>
                <circle cx="166" cy="68" r="13" fill="#ff967e"/>
                <path d="M193 65h74m-74 9h43" stroke="#a9a0ed" stroke-width="6" stroke-linecap="round"/>
                <rect x="148" y="96" width="175" height="110" rx="12" fill="#e1dcff"/>
                <path d="M148 175q43-78 93-15t82-32v65q0 13-13 13H161q-13 0-13-13Z" fill="#8265f6"/>
                <circle cx="264" cy="127" r="18" fill="#ff967e"/>
                <path d="M158 230h91" stroke="#ccc5fb" stroke-width="9" stroke-linecap="round"/>
            </g>
            <g transform="rotate(12 338 194)">
                <rect x="296" y="154" width="86" height="80" rx="24" fill="#ddff91"/>
                <path d="M319 193l14 14 26-28" stroke="#292454" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
            <path d="M76 29q0 32 32 32-32 0-32 32 0-32-32-32 32 0 32-32" fill="#ddff91"/>
        </svg>
    </div>
    <section class="form">
        <h1>{{ $register ? __('Create your account') : __('Welcome back') }}</h1>
        <p>{{ $register ? __('Choose what you want to share.') : __('Sign in to manage your page.') }}</p>
        @if(session('status'))<p role="status">{{ __(session('status')) }}</p>@endif
        @error('social')<small role="alert">{{ $message }}</small>@enderror
        @if($identity)
            <form method="post" action="{{ route('social.reset') }}" class="connected">
                @csrf
                <b>{{ ucfirst($identity['provider']) }}</b> · {{ $identity['email'] }}
                <button class="secondary">{{ __('Use email instead') }}</button>
            </form>
            @error('email')<small role="alert">{{ $message }}</small>@enderror
        @elseif($providers)
            <div class="social-options">
                @foreach($providers as $provider)
                    <a href="{{ route('social.redirect',$provider) }}">{{ __('Continue with') }} {{ ucfirst($provider) }}</a>
                @endforeach
            </div>
            <div class="or-email">{{ __('Or use email') }}</div>
        @endif
        <form method="post" action="{{ route($register ? 'register.store' : 'login') }}">
            @csrf
            @if($register)
                <label>{{ __('Your name or café name') }}<input name="name" autocomplete="name" value="{{ old('name',$identity['name'] ?? '') }}" maxlength="120" required></label>
                <label>{{ __('Username (optional)') }}<input name="username" autocomplete="username" value="{{ old('username') }}" pattern="[a-zA-Z0-9_]{3,32}" maxlength="32" placeholder="{{ __('Choose one or get one automatically') }}"></label>
                <p class="signup-note">{{ __('Your public page will be at /username. Use 3–32 letters, numbers or underscores.') }}</p>
                @error('username')<small role="alert">{{ $message }}</small>@enderror
                @error('name')<small role="alert">{{ $message }}</small>@enderror
            @endif
            @unless($identity)
                <label>{{ $register ? __('Email address') : __('Email or username') }}<input name="email" type="{{ $register ? 'email' : 'text' }}" autocomplete="{{ $register ? 'email' : 'username' }}" value="{{ old('email') }}" maxlength="255" required></label>
                @error('email')<small role="alert">{{ $message }}</small>@enderror
                <div @class(['password-pair'=>$register])>
                    <label>{{ __('Password') }}<input name="password" type="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" @if($register) minlength="10" placeholder="10+ characters" @endif required></label>
                    @if($register)
                        <label>{{ __('Confirm password') }}<input type="password" name="password_confirmation" autocomplete="new-password" minlength="10" required></label>
                    @endif
                </div>
                @error('password')<small role="alert">{{ $message }}</small>@enderror
            @endunless
            @if($register)
                <label>{{ __('Account category') }}
                    <select name="category" required>
                        <option value="personal" @selected(old('category') === 'personal')>{{ __('Personal · Portfolio') }}</option>
                        <option value="cafe" @selected(old('category') === 'cafe')>{{ __('Café · My Shop') }}</option>
                    </select>
                </label>
                @error('category')<small role="alert">{{ $message }}</small>@enderror
                <label>{{ __('Choose a plan') }}
                    <select name="plan_id" id="signup-plan" required>
                        <option value="">{{ __('Select a plan') }}</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} · {{ $plan->rate() }} · {{ $plan->itemLimit() ?? __('Unlimited') }} {{ __('items') }}</option>
                        @endforeach
                    </select>
                </label>
                @error('plan_id')<small role="alert">{{ $message }}</small>@enderror
                <p class="signup-note">{{ __('Paid plans require approval. You’ll have Free access while you wait.') }}</p>
                <label for="signup-code">{{ __('Promo code (optional)') }}</label>
                <div class="code-row">
                    <input name="promo_code" id="signup-code" value="{{ old('promo_code') }}" placeholder="{{ __('Enter promo code') }}" maxlength="40">
                    <button class="secondary" type="button" id="check-code" data-checking="{{ __('Checking…') }}" data-error="{{ __('Unable to check this code. Try again later.') }}"  data-url="{{ route('register.promo') }}" hidden>{{ __('Check code') }}</button>
                </div>
                <input type="hidden" name="quoted_minor" id="signup-quote">
                <div role="status" id="promo-result"></div>
                @error('promo_code')<small role="alert">{{ $message }}</small>@enderror
                <label for="captcha">{{ __('Enter the six digits in the image') }}</label>
                <div class="captcha-row">
                    <img width="204" height="62" id="captcha-image" alt="Six-digit CAPTCHA" src="{{ $captcha['image'] }}">
                    <button class="secondary" id="new-captcha" data-error="{{ __('Could not refresh the code. Try again in a minute.') }}"  type="button" data-url="{{ route('api.v1.auth.captcha') }}">{{ __('New code') }}</button>
                </div>
                <input type="hidden" id="captcha-id" name="captcha_id" value="{{ $captcha['captcha_id'] }}">
                <input id="captcha" name="captcha" autocomplete="off" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
                <small id="captcha-error" role="alert">{{ $errors->first('captcha') ?: $errors->first('captcha_id') }}</small>
                <p class="signup-note">{{ __('We’ll email you a six-digit code to finish registration.') }}</p>
                <script defer src="{{ asset('signup.js') }}"></script>
            @else
                <label class="remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> {{ __('Keep me signed in') }}</label>
            @endif
            <button>{{ $register ? __('Create account') : __('Sign in') }} &nbsp; →</button>
        </form>
        @unless($register)
            <div class="recovery-links"><a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a><a href="{{ route('username.request') }}">{{ __('Forgot username?') }}</a></div>
        @endunless
        <p class="switch">{{ $register ? __('Already have an account?') : __('New to CloudFolio?') }}
            <a href="{{ route($register ? 'login' : 'register') }}">{{ $register ? __('Sign in') : __('Create an account') }}</a>
        </p>
    </section>
</main>
@endsection
