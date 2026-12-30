@extends('pdf.invoice.layout')

@section('style')
    @page { margin: 52px 56px 220px; }
    .foot { bottom: -176px; }
    .pay { position: fixed; left: 0; right: 0; bottom: -148px; height: 88px; padding: 20px 26px; background: #ecfdf5; border-radius: 20px; }
    .pay td { padding-bottom: 10px; }
    .items td { padding-top: 13px; padding-bottom: 13px; }
@endsection

@section('content')
    <div class="pay">
        <table>
            <tr>
                <td style="width: {{ $qr ? 52 : 62 }}%">
                    <div class="label">{{ $iban ? 'IBAN' : __('invoice.total_due') }}</div>
                    <div class="value nowrap">{{ $iban ?? $total }}</div>
                </td>
                <td><div class="label">{{ __('invoice.variable_symbol') }}</div><div class="value">{{ $varsym }}</div></td>
                @if($qr)
                    <td rowspan="2" style="width: 92px; padding-bottom: 0">@include('pdf.invoice.partials.qr')</td>
                @endif
            </tr>
            <tr>
                <td><div class="label">{{ __('invoice.payee') }}</div><div class="value">{{ $issuer['name'] }}</div></td>
                <td><div class="label">{{ __('invoice.issued') }}</div><div class="value">{{ $issueDate }}</div></td>
            </tr>
        </table>
    </div>
    @include('pdf.invoice.partials.foot')

    <table class="middle">
        <tr>
            <td>@include('pdf.invoice.partials.brand')</td>
            <td class="r"><h1 style="font-size: 12px">{{ __('invoice.title') }} {{ $number }}</h1></td>
        </tr>
    </table>

    {{-- A longer amount gets smaller letters so that it stays on one line. --}}
    <div class="nowrap" style="margin-top: 48px; font-size: {{ min(76, intdiv(960, mb_strlen($total))) }}px; line-height: 1.1; font-weight: bold; color: #047857">{{ $total }}</div>
    <div style="margin-top: 8px; font-size: 18px">{{ __('invoice.pay_by') }} {{ $dueDate }}</div>

    <table class="parties" style="margin-top: 40px; border-top: 1px solid #0b3327">
        <tr>
            <td class="first" style="padding-top: 20px">@include('pdf.invoice.partials.party', ['label' => __('invoice.from'), 'party' => $issuer])</td>
            <td class="last" style="padding-top: 20px">@include('pdf.invoice.partials.party', ['label' => __('invoice.to'), 'party' => $buyer])</td>
        </tr>
    </table>

    <div style="margin-top: 36px">
        @include('pdf.invoice.partials.items', ['columns' => ['name' => 38, 'quantity' => 14, 'unit_price' => 18, 'vat' => 10, 'total' => 20]])
    </div>

    <div class="keep r" style="margin-top: 14px">
        @foreach($sums as $sum)
            <div><span class="label">{{ $sum['label'] }}</span>&nbsp;&nbsp;<span class="value">{{ $sum['value'] }}</span></div>
        @endforeach
    </div>

    @include('pdf.invoice.partials.notes')
@endsection
