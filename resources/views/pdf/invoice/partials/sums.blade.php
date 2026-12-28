<table class="sums">
    @foreach($sums as $sum)
        <tr>
            <td class="label">{{ $sum['label'] }}</td>
            <td class="r">{{ $sum['value'] }}</td>
        </tr>
    @endforeach
    <tr class="space"><td colspan="2"></td></tr>
    <tr class="due">
        <td>{{ __('invoice.total_due') }}</td>
        <td class="r amount">{{ $total }}</td>
    </tr>
</table>
