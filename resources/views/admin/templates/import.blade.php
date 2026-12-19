@extends('admin.layout')
@section('title','Import template')
@section('heading','Design')
@section('content')
    <a href="{{ route('admin.templates.index') }}">← Templates</a>
    <h1 class="block">Import project template</h1>
    <div class="details">
        <form class="card editor" enctype="multipart/form-data" method="post" action="{{ route('admin.templates.upload') }}">
            @csrf
            @foreach($errors->all() as $error)<p role="alert" class="badge warn">{{ $error }}</p>@endforeach
            <label>HTML/CSS ZIP · up to 5 MB<input type="file" name="archive" required accept=".zip,application/zip"></label>
            <label>Template name<input name="name" required maxlength="60" placeholder="Atelier" value="{{ old('name') }}"></label>
            <label>Category<select name="category">
                <option value="personal">Personal portfolio</option>
                <option value="cafe" @selected(old('category')==='cafe')>Café shop</option>
            </select></label>
            <label>One-time price (€)<input type="number" step=".01" min="0" max="999999.99" name="price" value="{{ old('price',0) }}" required></label>
            <p class="muted">Imports start hidden. Preview your template, then change availability to publish it.</p>
            <button class="btn">Import as hidden</button>
        </form>
        <div class="card">
            <h2>Prepare your project</h2>
            <p>Include <code>index.html</code> at the root or inside one project folder. Use UTF-8 HTML and local stylesheets, images and fonts. Keep the uncompressed project under 16 MB.</p>
            <p>Scripts, embedded pages, forms and remote assets are disabled. Static content stays the same for every customer unless you add placeholders.</p>
            <a href="{{ asset('atelier-template.zip') }}" download>Download example ZIP ↓</a>
            <h2 class="block">Customer content</h2>
            @verbatim
            <p>Use <code>{{name}}</code>, <code>{{headline}}</code>, <code>{{bio}}</code> and <code>{{location}}</code> in text. Use <code>{{website}}</code> in a link’s href.</p>
            <p>Add <code>data-sb-repeat="items"</code> to one card. Inside it, use <code>{{item.title}}</code>, <code>{{item.description}}</code>, <code>{{item.price}}</code>, <code>{{item.image}}</code> for image src and <code>{{item.url}}</code> for link href.</p>
            @endverbatim
        </div>
    </div>
@endsection
