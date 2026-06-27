@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
@if (trim($slot) === 'Laravel' || trim($slot) === 'AssetCore')
<img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/abbreviate-company-logo.png'))) }}" style="height: 45px; max-width: 100%; width: auto;" alt="AssetCore Logo">
@else
{!! $slot !!}
@endif
</a>
</td>
</tr>
