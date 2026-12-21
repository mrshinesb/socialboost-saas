@extends($page ? 'customer.panel' : 'admin.layout')
@section('title', $page?->cafe() ? __('Customize menu') : __('Customize portfolio'))
@section('heading','Paper Portfolio')
@section($page ? 'panel' : 'content')
@php
    $schema = \App\Models\PortfolioDesign::class;
    $prefix = $page ? 'templates.' : 'admin.templates.';
@endphp
<style>
.paper-editor{max-width:950px;margin:auto}.paper-editor details,.paper-editor footer{margin:14px 0}.paper-editor summary{cursor:pointer;font-size:1.15rem;font-weight:650}.paper-editor .fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,255px),1fr));gap:16px;margin-top:18px}.paper-editor label{display:block;font-weight:600}.paper-editor :is(input:not([type=checkbox]),textarea,select){display:block;width:100%;margin:7px 0;padding:10px;font:inherit;font-weight:400;border-radius:8px;border:1px solid #ccd2df;background:white}.paper-editor input[type=color]{height:50px;padding:4px}.paper-editor input[type=checkbox]{width:auto;margin-right:8px}.paper-editor footer{position:sticky;bottom:10px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;z-index:2}.paper-editor small{display:block;color:#57596c;line-height:1.6}.paper-editor h3{margin-top:24px}
.paper-editor footer .btn{width:auto;margin:0;padding:12px 20px}.paper-editor footer button.secondary{background:#edeafc;color:#4633b8}.paper-editor footer{justify-content:flex-end;box-shadow:0 6px 26px #15214414;padding:12px}.paper-editor .fields>*{min-width:0}.paper-editor summary{padding:4px 0}.paper-editor input[type=checkbox]{vertical-align:middle}
.paper-editor .crop-frame{aspect-ratio:8/9;background:#f4f4f8;border-radius:10px;overflow:hidden}
.paper-editor [data-photo="contact"] .crop-frame{aspect-ratio:248/166.5}
.paper-editor .crop-frame img{display:block;width:100%;height:100%;object-fit:contain;object-position:center}
.paper-editor [data-photo]:has(select option[value=cover]:checked) img{object-fit:cover}
.paper-editor textarea{resize:vertical}
@media(max-width:540px){.paper-editor footer{justify-content:center;gap:6px}.paper-editor footer .btn{padding:10px;font-size:14px}}
</style>
<script src="{{ asset('folio/photos.js') }}" defer></script>
@if($page)
    @include('paper.toolbar')
@endif
<div class="paper-editor">
    <a href="{{ route($prefix.'index') }}">← {{ __('Templates') }}</a>
    <h1>{{ $template->name }}</h1>
    @if($page)<a class="visual-link" href="{{ route('templates.paper.edit',[$template,'visual'=>1]) }}">{{ __('Visual editor') }} →</a>@endif
    @unless($page)
        @if(session('saved'))<p role="status">{{ session('saved') }}</p>@endif
        @foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
        <p>Colors, typography, visibility and headings set the defaults. Text, projects and photos below are only for the sample.</p>
    @else
        <p>{{ __('Blank fields use your profile and project details. Saving updates any live page using this design.') }}</p>
    @endunless
    <form id="paper-fields" method="post" enctype="multipart/form-data" action="{{ route($prefix.'paper.save',$template) }}">
        @csrf @method('PUT')
        <details class="card" open>
            <summary>{{ __('Appearance') }}</summary>
            <div class="fields">
                @foreach(['paper'=>'Background','ink'=>'Text','accent'=>'Accent'] as $key=>$label)
                    <label>{{ __($label) }}<input type="color" name="colors[{{ $key }}]" value="{{ old('colors.'.$key,$settings['colors'][$key]) }}"></label>
                @endforeach
                <label>{{ __('Typography') }}<select name="font">
                    @foreach(['classic'=>'Classic','modern'=>'Modern','serif'=>'Serif'] as $key=>$label)
                        <option value="{{ $key }}" @selected(old('font',$settings['font']) === $key)>{{ $label }}</option>
                    @endforeach
                </select></label>
            </div>
        </details>
        <details class="card" @if($errors->any()) open @endif>
            <summary>{{ __('Headings and visibility') }}</summary>
            <div class="fields">
            @foreach($schema::HEADINGS as $key=>$label)
                <div><label>{{ __($label) }}<input name="headings[{{ $key }}]" maxlength="80" placeholder="{{ $settings['headings'][$key] }}" value="{{ old('headings.'.$key,$saved['headings'][$key] ?? '') }}"></label>
                @if(in_array($key,$schema::SECTIONS))
                    <label>{{ __('Position') }}<input type="number" min="1" max="99" required name="positions[{{ $key }}]" value="{{ old('positions.'.$key,$settings['positions'][$key]) }}"></label>
                    <label><input type="checkbox" name="hidden[]" value="{{ $key }}" @checked(in_array($key,old('hidden',session()->hasOldInput('font') ? [] : $settings['hidden'])))>{{ __('Hide section') }}</label>
                @endif</div>
            @endforeach
            </div>
        </details>
        <details class="card" open>
            <summary>{{ __('Portfolio content') }}</summary>
            <p>{{ __('Enter one service, skill, step or goal per line. Use Title | Details for skills and steps.') }}</p>
            <div class="fields">
            @foreach($schema::FIELDS as $key=>$label)
                @php $value = old('content.'.$key, $saved['content'][$key] ?? ($page ? '' : ($settings['content'][$key] ?? ''))); @endphp
                <label>{{ __($label) }}
                @if(in_array($key,['intro','bio','overview','services','skills','process','future']))
                    <textarea name="content[{{ $key }}]" rows="5" maxlength="2500" placeholder="{{ $settings['content'][$key] ?? '' }}">{{ $value }}</textarea>
                @else
                    <input type="{{ $key==='email' ? 'email' : (in_array($key,['website','social_url']) ? 'url' : 'text') }}" name="content[{{ $key }}]" value="{{ $value }}" placeholder="{{ $settings['content'][$key] ?? '' }}">
                @endif
                </label>
            @endforeach
            </div>
        </details>
        <details class="card" @if($errors->any()) open @endif>
            <summary>{{ __('Photos') }} · JPG, PNG, WebP · 2 MB</summary>
            @if($page)
                <input type="hidden" name="profile_qr" value="0">
                <label><input type="checkbox" name="profile_qr" value="1" @checked(old('profile_qr',$settings['profile_qr']))>{{ __('Use my profile QR instead of the contact image') }}</label>
            @endif
            <div class="fields">
            @foreach($schema::PHOTOS as $slot)
                <div data-photo="{{ $slot }}">
                    <div class="crop-frame">
                        @include('paper.photo',['design'=>$template,'pageId'=>$page?->id ?? 0])
                    </div>
                    <label>{{ $settings['headings'][$slot] }}<input type="file" accept="image/png,image/jpeg,image/webp" name="{{ $slot }}"></label>
                    <label>{{ __('Image fit') }}<select name="fit[{{ $slot }}]">
                        <option value="contain">{{ __('Show full image') }}</option>
                        <option value="cover" @selected(old('fit.'.$slot,$settings['fit'][$slot] ?? 'contain')==='cover')>{{ __('Auto-crop to frame') }}</option>
                    </select></label>
                    <label><input type="checkbox" name="remove[]" @checked(in_array($slot,old('remove',[]))) value="{{ $slot }}">{{ __('Remove') }}</label>
                </div>
            @endforeach
            </div>
        </details>
        <details class="card" @if($errors->any()) open @endif>
            <summary>{{ $page?->cafe() ? __('Menu') : __('Projects') }} · {{ count($projects) }}</summary>
            @if($page)<a href="{{ route('dashboard') }}">{{ $page->cafe() ? __('Add menu item') : __('Add project') }} ↗</a>@endif
            @foreach($projects as $id=>$item)
                <h3>{{ $loop->iteration }} · {{ $item['title'] }}</h3>
                <label><input type="checkbox" name="excluded[]" value="{{ $id }}" @checked(in_array($id,old('excluded',session()->hasOldInput('font') ? [] : $settings['excluded'])))>{{ __('Hide this item') }}</label>
                <div class="fields">
                @foreach(($page?->cafe() ? ['title'=>'Item name','outcome'=>'Description'] : ['title'=>'Project title','company'=>'Company','goal'=>'Goal','role'=>'Role','outcome'=>'Outcome']) as $field=>$label)
                    <label>{{ __($label) }}<textarea rows="{{ $field==='title' ? 1 : 3 }}" maxlength="1500" name="cases[{{ $id }}][{{ $field }}]" placeholder="{{ $item[$field] ?? ($field==='outcome' ? ($item['description'] ?? '') : '') }}">{{ old("cases.$id.$field",$settings['cases'][$id][$field] ?? ($page ? '' : $item[$field])) }}</textarea></label>
                @endforeach
                </div>
            @endforeach
        </details>
        <footer class="card">
            <button type="submit" class="btn" name="intent" value="save">{{ __('Save changes') }}</button>
            <button type="submit" class="btn secondary" name="intent" value="preview" formtarget="_blank">{{ __('Preview') }} ↗</button>
        </footer>
    </form>
</div>
@endsection
