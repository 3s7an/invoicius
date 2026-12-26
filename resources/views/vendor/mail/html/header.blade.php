@props(['url', 'logo' => null])
<tr>
<td class="header">
<a href="{{ $url }}"><img src="{{ $logo ?? asset('images/mail-logo.png') }}" class="logo" width="28" height="28" alt=""><span class="wordmark">{!! trim($slot) !!}</span></a>
</td>
</tr>
