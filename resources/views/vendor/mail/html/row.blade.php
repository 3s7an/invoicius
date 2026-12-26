{{-- Pass either a ready `value` or an `amount` with its `currency`. --}}
@props(['label', 'value' => null, 'amount' => null, 'currency' => '€', 'labelNote' => null, 'valueNote' => null, 'dot' => null, 'size' => 'normal'])
<tr>
<td class="row-label">
@if ($dot)
<span class="row-dot dot-{{ $dot }}">&nbsp;</span>
@endif
@if ($labelNote)
<div class="row-strong">{{ $label }}</div>
<div>{{ $labelNote }}</div>
@else
{{ $label }}
@endif
</td>
<td class="row-value row-value-{{ $size }}" align="right">
@if ($amount !== null)
<span class="amount">{{ number_format((float) $amount, 2, ',', ' ') }} {{ $currency }}</span>
@else
{{ $value ?? '—' }}
@endif
@if ($valueNote)
<div class="row-alert">{{ $valueNote }}</div>
@endif
</td>
</tr>
