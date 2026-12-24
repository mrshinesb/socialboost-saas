@extends('customer.panel')
@section('title', __('Profile views'))
@section('panel')
    <div class="bar">
        <h1>{{ __('Profile views') }}</h1>
    </div>
    <p>{{ __('Visits to :page in the last :days days.', ['page' => $page->display_name, 'days' => $summary['days']]) }}</p>

    <dl class="profile-view-stats">
        <div class="card">
            <dt>{{ __('Total views') }}</dt>
            <dd>{{ $summary['total'] }}</dd>
        </div>
        <div class="card">
            <dt>{{ __('Named views') }}</dt>
            <dd>{{ $summary['identified'] }}</dd>
        </div>
        <div class="card">
            <dt>{{ __('Anonymous views') }}</dt>
            <dd>{{ $summary['anonymous'] }}</dd>
        </div>
    </dl>

    <section class="card">
        <h2>{{ __('Recent viewers') }}</h2>
        @forelse($visitors as $visit)
            @if($visit->viewer)
                <p>
                    <strong>{{ $visit->viewer->name }}</strong>
                    @if($visit->viewer->username) <span>{{ '@'.$visit->viewer->username }}</span> @endif
                    <br><time datetime="{{ $visit->viewed_at->toISOString() }}">{{ $visit->viewed_at->locale(app()->getLocale())->translatedFormat('j M Y, H:i T') }}</time>
                </p>
            @endif
        @empty
            <p>{{ __('No visitors have shared their name yet.') }}</p>
        @endforelse
        {{ $visitors->links() }}
    </section>

    <form class="card" method="post" action="{{ route('profile.views.privacy') }}">
        @csrf @method('PUT')
        <h2>{{ __('Visit privacy') }}</h2>
        <input type="hidden" name="share_visits" value="0">
        <label><input type="checkbox" name="share_visits" value="1" @checked($user->share_profile_visits)> {{ __('Share my name and username when I view another profile') }}</label>
        <p>{{ __('Turning this off makes your past visits anonymous.') }}</p>
        <button>{{ __('Save privacy setting') }}</button>
    </form>
@endsection
