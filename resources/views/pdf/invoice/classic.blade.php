@extends('pdf.invoice.layout')

@section('style')
    @page { margin: 44px 44px 80px; }
    .foot { bottom: -38px; }
    .box { border: 1px solid #0b3327; border-bottom: none; }
    .box td { padding: 13px 16px; }
    .box td.split { border-left: 1px solid #0b3327; }
    .box .rows td { padding: 3px 0; }
    .items { border: 1px solid #0b3327; }
    .items th { color: #0b3327; padding: 9px 14px 9px 0; border-top: 1px solid #0b3327; }
    .items td { padding: 9px 14px 9px 0; border-bottom: 1px solid #b9c4bf; }
    .items .name { padding-left: 16px; }
    .closing { border: 1px solid #0b3327; border-top: none; }
    .closing td { padding: 14px 16px; }
    .closing .rows td { padding: 3px 0; }
    .closing td.split { border-left: 1px solid #0b3327; }
    .closing td.due { background: #0b3327; color: #ffffff; }
    .closing .due td { padding: 0; vertical-align: middle; font-weight: bold; }
@endsection

@section('content')
    @include('pdf.invoice.partials.foot')

    <table class="box middle">
        <tr>
            <td>@include('pdf.invoice.partials.brand')</td>
            <td class="r"><h1 style="font-size: 18px">{{ __('invoice.title') }} {{ $number }}</h1></td>
        </tr>
    </table>

    <table class="box parties">
        <tr>
            <td>@include('pdf.invoice.partials.party', ['label' => __('invoice.issuer'), 'party' => $issuer])</td>
            <td class="split">@include('pdf.invoice.partials.party', ['label' => __('invoice.recipient'), 'party' => $buyer])</td>
        </tr>
        <tr>
            <td style="border-top: 1px solid #0b3327">
                <table class="rows">
                    @if($iban)
                        <tr><td class="label">IBAN</td><td class="r nowrap value">{{ $iban }}</td></tr>
                    @endif
                    <tr><td class="label">{{ __('invoice.variable_symbol') }}</td><td class="r value">{{ $varsym }}</td></tr>
                </table>
            </td>
            <td class="split" style="border-top: 1px solid #0b3327">
                <table class="rows">
                    <tr><td class="label">{{ __('invoice.issue_date') }}</td><td class="r value">{{ $issueDate }}</td></tr>
                    <tr><td class="label">{{ __('invoice.due_date') }}</td><td class="r value">{{ $dueDate }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    @include('pdf.invoice.partials.items', ['columns' => ['name' => 27, 'quantity' => 13, 'unit_price' => 16, 'base' => 16, 'vat' => 10, 'total' => 18]])

    <table class="closing keep">
        <tr>
            <td rowspan="2">
                @if($vatRecap !== [])
                    <div style="font-weight: bold; margin-bottom: 6px">{{ __('invoice.vat_recap') }}</div>
                    <table class="rows">
                        <tr>
                            <td class="label">{{ __('invoice.rate') }}</td>
                            <td class="label r">{{ __('invoice.columns.base') }}</td>
                            <td class="label r">{{ __('invoice.vat') }}</td>
                        </tr>
                        @foreach($vatRecap as $row)
                            <tr>
                                <td>{{ $row['rate'] }}</td>
                                <td class="r nowrap">{{ $row['base'] }}</td>
                                <td class="r nowrap">{{ $row['vat'] }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </td>
            <td class="split" style="width: 330px">
                <table class="rows">
                    <tr><td class="label">{{ __('invoice.subtotal_excl_vat') }}</td><td class="r nowrap value">{{ $base }}</td></tr>
                    <tr><td class="label">{{ __('invoice.vat') }}</td><td class="r nowrap value">{{ $vat }}</td></tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="due">
                <table>
                    <tr>
                        <td>{{ __('invoice.total_due') }}</td>
                        <td class="r nowrap" style="font-size: 18px; line-height: 1.2">{{ $total }}</td>
                    </tr>
                </table>
            </td>
        </tr>
        @if($qr)
            <tr>
                <td colspan="2" style="border-top: 1px solid #0b3327">@include('pdf.invoice.partials.qr')</td>
            </tr>
        @endif
    </table>

    @include('pdf.invoice.partials.notes')
@endsection
