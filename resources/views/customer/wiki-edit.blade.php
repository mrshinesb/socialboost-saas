@extends('customer.panel')
@php($heading = $entry ? __('Edit entry') : __('New wiki entry'))
@section('title', $heading)
@section('panel')
    <form class="card" method="post" action="{{ $entry ? route('wiki.update', $entry) : route('wiki.store') }}">
        @csrf
        @if($entry) @method('PUT') @endif
        <h1>{{ $heading }}</h1>
        <label for="wiki-title">{{ __('Title') }}</label>
        <input id="wiki-title" name="title" value="{{ old('title', $entry?->title) }}" required maxlength="120">
        <label for="wiki-content">{{ __('Content') }}</label>
        <textarea id="wiki-content" name="content" rows="12" required maxlength="20000">{{ old('content', $entry?->content) }}</textarea>
        @if($page->wiki_published)<p>{{ __('Changes will appear on your published wiki.') }}</p>@endif
        <button>{{ __('Save') }}</button>
        <p><a href="{{ route('wiki.manage') }}">{{ __('Back to :wiki', ['wiki' => $page->wikiTitle()]) }}</a></p>
    </form>
    @if($entry)
        <form class="wiki-delete-form" method="post" action="{{ route('wiki.destroy', $entry) }}"
            data-confirm="{{ __('Delete this wiki entry?') }}" onsubmit="return confirm(this.dataset.confirm)">
            @csrf @method('DELETE')
            <button class="remove">{{ __('Delete entry') }}</button>
        </form>
    @endif
@endsection
