@if(isset($draftImages[$slot]))
    <img src="{{ $draftImages[$slot] }}" alt="">
@elseif(!empty($settings['photos'][$slot]))
    <img src="{{ route(request()->routeIs('api.v1.*') ? 'api.v1.templates.paper.photo' : 'paper.photo',[$design,$pageId,$slot]) }}" alt="" loading="lazy">
@elseif(!$pageId && !array_key_exists($slot,$settings['photos']))
    <img src="{{ asset('folio/'.$slot.'.jpg') }}" alt="" loading="lazy">
@endif
