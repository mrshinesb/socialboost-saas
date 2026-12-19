@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display:inline-block">
<img src="cid:socialboost-logo" width="56" height="56" alt="SocialBoost" style="vertical-align:middle">
{{ $slot }}
</a>
</td>
</tr>
