@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ rtrim($url, '/') }}/apple-touch-icon.png" class="logo" width="64" height="64" alt=""><br>
{!! $slot !!}
</a>
</td>
</tr>
