@if(isset($draftImages[$slot]))
    <img src="{{ $draftImages[$slot] }}" alt="">
@elseif(!empty($settings['photos'][$slot]))
    <img src="{{ route('paper.photo',[$design,$pageId,$slot]) }}" alt="" loading="lazy">
@elseif(!$pageId && !array_key_exists($slot,$settings['photos']))
    <img src="{{ asset('folio/'.$slot.'.jpg') }}" alt="" loading="lazy">
@endif
