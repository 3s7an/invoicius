@extends('pdf.invoice.layout')

@php
    $teeth = '';
    for ($x = 0; $x < 682; $x += 22) {
        $teeth .= 'L'.($x + 11).' 12L'.($x + 22).' 0';
    }
    $zigzag = 'data:image/svg+xml;base64,'.base64_encode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="682" height="12" viewBox="0 0 682 12"><path d="M0 0'.$teeth.'Z" fill="#ffffff"/></svg>'
    );
@endphp

@section('style')
    @page { margin: 76px 96px 250px; }
    .foot { top: 998px; left: -40px; width: 682px; }
    .desk { position: fixed; z-index: -1; top: -76px; left: -96px; width: 794px; height: 1123px; background: #e3f2e9; }
    .paper { position: fixed; z-index: -1; top: -36px; left: -40px; width: 682px; height: 860px; background: #ffffff; border-radius: 20px 20px 0 0; }
    .teeth { position: fixed; z-index: -1; top: 823px; left: -40px; width: 682px; height: 12px; }
    .pay { position: fixed; left: -40px; top: 860px; width: 626px; height: 74px; padding: 18px 28px; background: #063d2f; border-radius: 20px; color: #ffffff; }
    .pay .label { color: #bcdccf; }
    .cut { border-top: 2px dashed #cfe2d7; }
    .items { margin-top: 16px; }
    .items th { padding-bottom: 4px; border-bottom: none; }
    .items td { padding-top: 7px; padding-bottom: 7px; border-bottom: none; }
@endsection

@section('content')
    <div class="desk"></div>
    <div class="paper"></div>
    <img class="teeth" src="{{ $zigzag }}" alt="">
    <div class="pay">
        @if($qr)
            <div style="position: absolute; top: 9px; right: 9px">@include('pdf.invoice.partials.qr')</div>
        @endif
        <div class="company">{{ __('invoice.payment') }}</div>
        <table style="margin-top: 10px{{ $qr ? '; width: 530px' : '' }}">
            <tr>
                @if($iban)
                    <td style="width: 46%"><div class="label">IBAN</div><div class="value nowrap">{{ $iban }}</div></td>
                @endif
                <td><div class="label">{{ __('invoice.amount') }}</div><div class="value nowrap">{{ $total }}</div></td>
                <td><div class="label">{{ __('invoice.variable_symbol') }}</div><div class="value">{{ $varsym }}</div></td>
            </tr>
        </table>
    </div>
    @include('pdf.invoice.partials.foot')

    <table>
        <tr>
            <td>@include('pdf.invoice.partials.brand')</td>
            <td class="r"><h1 style="font-size: 22px">{{ __('invoice.title') }}<br>{{ $number }}</h1></td>
        </tr>
    </table>

    <table class="parties" style="margin-top: 30px">
        <tr>
            <td class="first">@include('pdf.invoice.partials.party', ['label' => __('invoice.to'), 'party' => $buyer])</td>
            <td class="last">@include('pdf.invoice.partials.party', ['label' => __('invoice.from'), 'party' => $issuer])</td>
        </tr>
    </table>

    <div class="cut" style="margin-top: 24px; padding: 14px 0; border-bottom: 2px dashed #cfe2d7">
        <table>
            <tr>
                <td style="width: 130px"><div class="label">{{ __('invoice.issued') }}</div><div class="value">{{ $issueDate }}</div></td>
                <td><div class="label">{{ __('invoice.due') }}</div><div class="value">{{ $dueDate }}</div></td>
            </tr>
        </table>
    </div>

    @include('pdf.invoice.partials.items', ['columns' => ['name' => 34, 'quantity' => 15, 'unit_price' => 19, 'vat' => 10, 'total' => 22]])

    <div class="keep">
        <div class="cut" style="margin-top: 14px"></div>
        <div style="width: 310px; margin: 14px 0 0 292px">@include('pdf.invoice.partials.sums')</div>
    </div>

    @include('pdf.invoice.partials.notes')
@endsection
