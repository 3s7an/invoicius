{{-- $columns: key of the item => width in % --}}
<table class="items">
    <thead>
        <tr>
            @foreach($columns as $key => $width)
                <th class="{{ $key }} {{ $key === 'name' ? '' : 'r' }}" style="width: {{ $width }}%; font-weight: normal">{{ __("invoice.columns.{$key}") }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($items as $item)
            <tr>
                @foreach($columns as $key => $width)
                    <td class="{{ $key }} {{ $key === 'name' ? '' : 'r' }}">{{ $item[$key] }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
