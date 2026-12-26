@props(['label', 'amount', 'currency' => '€'])
{{ $label }}: {{ number_format((float) $amount, 2, ',', ' ') }} {{ $currency }}
