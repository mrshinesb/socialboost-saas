@extends('admin.layout')
@section('title','Template details')
@section('heading','Design')
@section('content')
    <a href="{{ route('admin.templates.index') }}">← Templates</a>
    <h1 class="block">{{ $template->exists ? 'Edit template' : 'New template' }}</h1>
    <form class="card editor" method="post" action="{{ $template->exists ? route('admin.templates.update',$template) : route('admin.templates.store') }}">
        @csrf
        @if($template->exists) @method('PUT') @endif
        @foreach($errors->all() as $error)<p role="alert" class="badge warn">{{ $error }}</p>@endforeach
        <label>Name<input name="name" required maxlength="60" value="{{ old('name',$template->name) }}"></label>
        <label>Category<select name="category" @disabled($template->exists)>
            @foreach(['personal'=>'Personal portfolio','cafe'=>'Café shop'] as $value=>$label)
                <option value="{{ $value }}" @selected(old('category',$template->category)===$value)>{{ $label }}</option>
            @endforeach
        </select></label>
        @if($template->package_id)
            @if(session('saved'))<p role="status" class="badge good">{{ session('saved') }}</p>@endif
            <p>Imported HTML/CSS · <a href="{{ route('admin.templates.preview',$template) }}" target="_blank" rel="noopener">Preview template ↗</a></p>
        @else
        @foreach(['layout'=>$template::LAYOUTS,'palette'=>$template::PALETTES] as $field=>$options)
            <label>{{ ucfirst($field) }}<select name="{{ $field }}">
                @foreach($options as $value=>$label)
                    <option value="{{ $value }}" @selected(old($field,$template->$field)===$value)>{{ $label }}</option>
                @endforeach
            </select></label>
        @endforeach
        @endif
        <label>One-time price (€)<input type="number" required name="price" value="{{ old('price',$template->price_minor/100) }}" step="0.01" min="0" max="999999.99" @readonly($template->is_default)></label>
        <label>Availability<select name="available">
            <option value="1">Available</option>
            @unless($template->is_default)<option value="0" @selected(!old('available',$template->available))>Hidden from new users</option>@endunless
        </select></label>
        <p class="muted">Design edits affect pages already using this template. Hiding it preserves existing pages and approved access.</p>
        <button class="btn">Save template</button>
    </form>
@endsection
