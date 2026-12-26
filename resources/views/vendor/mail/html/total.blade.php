@props(['label', 'amount', 'currency' => '€'])
<div class="total">
<div class="total-label">{{ $label }}</div>
<div class="total-amount">{{ number_format((float) $amount, 2, ',', ' ') }} {{ $currency }}</div>
</div>
