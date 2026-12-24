@extends('customer.panel')
@section('title', $page->wikiTitle())
@section('panel')
    <section class="wiki-template wiki-template--{{ $page->personalTemplate('wiki') }}">
        <div class="wiki-heading">
            <h1>{{ $page->wikiTitle() }}</h1>
            <p>{{ $page->wiki_published ? __('Published') : __('Private entries') }}</p>
            <a class="download wiki-new-entry" href="{{ route('wiki.create') }}">{{ __('New wiki entry') }}</a>
            @include('customer.personal-template-picker', ['kind' => 'wiki'])
            @if($page->user->hasPublicUsername())
                <form class="personal-template-picker" method="post" action="{{ route('wiki.visibility') }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="published" value="{{ $page->wiki_published ? '0' : '1' }}">
                    <p>{{ __('Publishing makes all current and future wiki entries visible at your link.') }}</p>
                    <div>
                        <button class="secondary">{{ $page->wiki_published ? __('Make wiki private') : __('Publish wiki') }}</button>
                    </div>
                </form>
                @if($page->wiki_published)
                    @include('customer.share-link', ['id' => 'wiki-share-link', 'label' => __('Wiki link'), 'url' => $page->wikiUrl()])
                    <a href="{{ $page->wikiUrl() }}?view=public">{{ __('View published wiki') }}</a>
                @endif
            @endif
        </div>
        @include('customer.wiki-entries')
    </section>
@endsection
