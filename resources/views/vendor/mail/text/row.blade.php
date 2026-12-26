@props(['label', 'value' => null, 'amount' => null, 'currency' => '€', 'labelNote' => null, 'valueNote' => null, 'dot' => null, 'size' => 'normal'])
- {{ $label }}{{ $labelNote ? ", {$labelNote}" : '' }}: {{ $amount !== null ? number_format((float) $amount, 2, ',', ' ')." {$currency}" : ($value ?? '—') }}{{ $valueNote ? " ({$valueNote})" : '' }}
