@extends('customer.panel')
@section('title', __('My QR'))
@section('panel')
    <section class="card qr">
        <h1>{{ __('My QR') }}</h1>
        <p>{{ $page->display_name }}</p>
        <img src="{{ route('qr.image') }}" alt="QR code for {{ $page->display_name }}">
        @if($page->published)
            <a href="{{ $page->publicUrl() }}">{{ $page->publicUrl() }}</a>
        @else
            <p>{{ __('Your page is private.') }} <a href="{{ route('profile') }}">{{ __('Publish your page') }}</a> {{ __('before sharing this code.') }}</p>
        @endif
        @if(in_array(request()->getHost(), ['127.0.0.1','localhost','::1','[::1]']))
            <p>{{ __('This link only works on this computer. Use a public domain before printing a QR for phones.') }}</p>
        @endif
        <a class="download" href="{{ route('qr.image') }}" download="socialboost-{{ $page->category }}.png">{{ __('Download QR · PNG') }}</a>
    </section>
@endsection
