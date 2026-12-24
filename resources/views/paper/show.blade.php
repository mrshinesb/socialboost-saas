@php
    use App\Models\PortfolioDesign;
    $pageId = $page->id ?? 0;
    $settings = PortfolioDesign::resolve($design,$pageId ? $page : null, $draft ?? null);
    $h = $settings['headings'];
    $c = $settings['content'];
    $colors = $settings['colors'];
    $projects = $pageId ? $page->items->keyBy('id')->all() : PortfolioDesign::sampleProjects();
    $projects = array_diff_key($projects, array_flip($settings['excluded']));
    $photos = array_filter(PortfolioDesign::PHOTOS,fn($key)=>!empty($settings['photos'][$key]) || (!$pageId && !array_key_exists($key,$settings['photos'])));
    if($settings['profile_qr']){
        $photos[] = 'contact';
        $settings['fit']['contact'] = 'contain';
    }
    $rows = [];
    foreach(['services','skills','process','future'] as $key){
        $rows[$key] = array_values(array_filter(array_map('trim',preg_split('/\R/',$c[$key] ?? '')),'strlen'));
    }
    $sections = array_filter([
        'contents'=>true, 'about'=>!empty($c['intro']) || !empty($c['bio']) || in_array('about',$photos),
        'services'=>$rows['services'] || !empty($c['overview']), 'skills'=>$rows['skills'], 'process'=>$rows['process'],
        'projects'=>$projects, 'future'=>$rows['future'] || in_array('future',$photos),
        'contact'=>array_filter(array_intersect_key($c,array_flip(['email','website','social','social_url','location']))) || in_array('contact',$photos),
        'closing'=>true,
    ]);
    $sections = array_diff_key($sections,array_flip($settings['hidden']));
    if(!array_diff(array_keys($sections),['contents','closing'])) unset($sections['contents']);
    uksort($sections,fn ($a,$b) => $settings['positions'][$a] <=> $settings['positions'][$b]);
    $slides = ['cover'=>['cover',null]];
    $toc = [];
    foreach($sections as $section=>$enabled){
        $first = count($slides)+1;
        foreach($section==='projects' ? array_keys($projects) : [null] as $id){
            $slides[$section.($id===null?'':'-'.$id)] = [$section,$id];
        }
        if(!in_array($section,['contents','closing'])) $toc[] = [$h[$section],$first,count($slides)];
    }
@endphp
<main class="paper {{ $settings['font'] }}" style="--paper:{{ $colors['paper'] }};--ink:{{ $colors['ink'] }};--accent:{{ $colors['accent'] }}">
    @foreach($slides as $slide=>[$section,$id])
        @php $number = $loop->iteration; @endphp
        <section data-section="{{ $section }}" @if($id !== null) data-project="{{ $id }}" @endif id="slide-{{ $number }}" class="slide {{ $section }} {{ in_array($section,$photos) ? 'with-photo' : '' }}">
        @if($section==='cover' || $section==='closing')
            <div class="mast">
                <h1><em>{{ $h[$section] }}</em><span>{{ $h[$section==='cover'?'title':'end'] }}</span></h1>
                <span class="rule"></span>
                <strong>{{ $c['name'] }}</strong>
                <p>{{ $c['role'] ?? '' }}</p>
            </div>
        @else
            <header><h2>{{ $h[$section] }}</h2><a href="#slide-1">{{ $c['name'] }}<br>{{ trim(explode('|',$c['role'] ?? '')[0]) }}</a></header>
            @if(in_array($section,$photos))
                <figure class="image-{{ $settings['fit'][$section] ?? 'contain' }}{{ $section==='contact' && $settings['profile_qr'] ? ' profile-qr' : '' }}">
                    @if($section==='contact' && $settings['profile_qr'])
                        <img alt="{{ __('My QR') }}" src="data:image/png;base64,{{ base64_encode($page->qrResponse()->getContent()) }}">
                    @else
                        @include('paper.photo',['slot'=>$section])
                    @endif
                </figure>
            @endif
            @switch($section)
                @case('contents')
                    <nav>@foreach($toc as [$label,$start,$last])
                        <a href="#slide-{{ $start }}">{{ $label }}<b>{{ $start }}{{ $last>$start ? '–'.$last : '' }}</b></a>
                    @endforeach</nav>
                    @break
                @case('about')
                    <div class="copy"><h3>{{ $c['intro'] ?? '' }}</h3><p>{{ $c['bio'] ?? '' }}</p></div>
                    @break
                @case('services')
                    <div class="offer"><p>{{ $c['overview'] ?? '' }}</p><div>@foreach($rows['services'] as $service)<strong>{{ $service }}</strong>@endforeach</div></div>
                    @break
                @case('skills')
                @case('process')
                    <ol>@foreach($rows[$section] as $line)
                        @php $parts = explode('|',$line,2); @endphp
                        <li><span>{{ $section==='skills' ? ['◎','↗','✧','◫','⊕'][$loop->index%5] : $loop->iteration }}</span>
                            <div><h3>{{ trim($parts[0]) }}</h3><p>{{ trim($parts[1] ?? '') }}</p></div>
                        </li>
                    @endforeach</ol>
                    @break
                @case('projects')
                    @php
                        $item = $projects[$id];
                        $case = array_replace($pageId ? ['title'=>$item->title,'outcome'=>$item->description] : $item, array_filter($settings['cases'][$id] ?? [],fn($v)=>filled($v)));
                    @endphp
                    <div class="study"><h3><span>{{ $case['title'] }}</span>@if($pageId && $page->cafe()) · {{ $item->formattedPrice() }}@endif</h3>
                    <div class="facts">
                        @if($pageId && $item->image)<img loading="lazy" src="{{ route(request()->routeIs('api.v1.*') ? 'api.v1.page.items.photo' : 'items.photo',$item) }}" alt="{{ $case['title'] }}">@endif
                        @foreach(['company'=>'Company','role'=>'Role','goal'=>'Goal','outcome'=>'Outcome'] as $field=>$label)
                            @if(filled($case[$field] ?? null))<div data-field="{{ $field }}"><h4>{{ $page->cafe() && $field==='outcome' ? __('Description') : __($label) }}</h4><p>{{ $case[$field] }}</p></div>@endif
                        @endforeach
                    </div>
                    @if($pageId && $item->url)<a href="{{ $item->url }}" rel="noopener noreferrer">{{ __('View project ↗') }}</a>@endif</div>
                    @break
                @case('future')
                    <ul>@foreach($rows['future'] as $goal)<li>{{ $goal }}</li>@endforeach</ul>
                    @break
                @case('contact')
                    <address>
                        @if(!empty($c['email']))<h3>{{ __('Email address') }}</h3><a data-contact="email" href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a>@endif
                        @if(!empty($c['website']))<h3>{{ __('Website') }}</h3><a data-contact="website" href="{{ $c['website'] }}" rel="noopener noreferrer">{{ preg_replace('~^https?://~','',$c['website']) }}</a>@endif
                        @if(!empty($c['social_url']))<h3>{{ __('Social handle') }}</h3><a data-contact="social" href="{{ $c['social_url'] }}" rel="noopener noreferrer">{{ $c['social'] ?? $c['social_url'] }}</a>
                        @elseif(!empty($c['social']))<h3>{{ __('Social handle') }}</h3><span data-contact="social">{{ $c['social'] }}</span>@endif
                        @if(!empty($c['location']))<h3>{{ __('Location') }}</h3><span data-contact="location">{{ $c['location'] }}</span>@endif
                    </address>
                    @break
            @endswitch
            @if($section!=='contents')<a class="folio" href="#slide-{{ isset($sections['contents']) ? array_search('contents',array_keys($slides))+1 : 1 }}">{{ $number }}</a>@endif
        @endif
        </section>
    @endforeach
</main>
