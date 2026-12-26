@props(['color'])
<div class="status"><span class="pill pill-{{ $color }}"><span class="pill-dot dot-{{ $color }}">&nbsp;</span>{!! trim($slot) !!}</span></div>
