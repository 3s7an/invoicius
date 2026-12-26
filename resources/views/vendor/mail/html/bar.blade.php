{{-- Share of each amount in the total. Colours are the invoice status colours. --}}
@props(['amounts'])
@php
    $amounts = array_filter($amounts, fn ($amount): bool => $amount > 0);
    $sum = array_sum($amounts);
@endphp
@if ($sum > 0)
<table class="bar" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
@foreach ($amounts as $color => $amount)
<td class="bar-segment dot-{{ $color }}" width="{{ max(1, (int) round($amount / $sum * 100)) }}%">&nbsp;</td>
@endforeach
</tr>
</table>
@endif
