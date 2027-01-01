@extends('customer.panel')
@section('title', __('Social accounts'))
@push('styles')
    <style>
        .social-options { display:flex; flex-wrap:wrap; gap:.75rem; margin:.75rem 0; }
        .social-options label { display:flex; gap:.4rem; align-items:center; cursor:pointer; }
        .social-options input { width:auto; }
        .social-badge { display:inline-grid; width:1.75rem; height:1.75rem; place-items:center; border-radius:.45rem; color:white; background:#262633; font-weight:800; }
        .social-badge--facebook { background:#165fcc; }
        .social-badge--youtube { background:#c81528; }
        .social-profile { margin-block:.75rem; overflow-wrap:anywhere; }
        .social-add { cursor:pointer; width:fit-content; }
    </style>
@endpush
@section('panel')
    <h1>{{ __('Social accounts') }}</h1>
    @if($workspaces->count() > 1)
        <nav class="social-options" aria-label="{{ __('Workspaces') }}">
            @foreach($workspaces as $option)
                <a href="{{ route('social-accounts.index', $option) }}" @if($option->id === $workspace?->id) aria-current="page" @endif>{{ $option->name }}</a>
            @endforeach
        </nav>
    @endif
    @php($symbols = ['facebook' => 'f', 'x' => '𝕏', 'twitter' => '𝕏', 'youtube' => '▶', 'tiktok' => '♪'])
    @if($canEdit)
        <details class="social-profile" @if($errors->any() && !old('editing')) open @endif>
            <summary class="secondary social-add">{{ __('Add account') }}</summary>
            <form class="card" method="post" action="{{ route('social-accounts.store', $workspace) }}">
                @csrf
                <fieldset>
                    <legend>{{ __('Platform') }}</legend>
                    <div class="social-options">
                        @foreach($platforms as $slug => $name)
                            <label>
                                <input name="platform" type="radio" value="{{ $slug }}" required @checked(old('platform') === $slug)>
                                <span class="social-badge social-badge--{{ $slug }}" aria-hidden="true">{{ $symbols[$slug] }}</span>
                                {{ $name }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                @include('customer.social-profile-fields', ['profile' => null])
            </form>
        </details>
    @endif
    @forelse($accounts ?? [] as $profile)
        <article class="card social-profile">
            <h2><span class="social-badge social-badge--{{ $profile->platform->slug }}" aria-hidden="true">{{ $symbols[$profile->platform->slug] ?? '↗' }}</span>
                {{ $profile->account_handle ?: $profile->account_name }}</h2>
            <p>{{ $platforms[$profile->platform->slug] ?? $profile->platform->name }}</p>
            @if($profile->profile_url)
                <a href="{{ $profile->profile_url }}" target="_blank" rel="noopener noreferrer">{{ $profile->profile_url }}</a>
            @endif
            @if($canEdit)
                <details @if((int) old('editing') === $profile->id) open @endif>
                    <summary>{{ __('Edit account') }}</summary>
                    <form method="post" action="{{ route('social-accounts.update', [$workspace, $profile]) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="editing" value="{{ $profile->id }}">
                        @include('customer.social-profile-fields')
                    </form>
                </details>
            @endif
        </article>
    @empty
        <p>{{ __('No social profiles saved.') }}</p>
    @endforelse
    @if($accounts) {{ $accounts->links() }} @endif
@endsection
