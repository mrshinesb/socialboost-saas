@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display:inline-block">
<img src="cid:cloudfolio-logo" width="56" height="56" alt="CloudFolio" style="vertical-align:middle">
{{ $slot }}
</a>
</td>
</tr>
