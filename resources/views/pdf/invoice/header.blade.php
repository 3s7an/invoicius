@extends('pdf.invoice.layout')

@section('style')
    @page { margin: 48px 56px 90px; }
    .foot { bottom: -44px; }
    .band { margin: -48px -56px 40px; padding: 44px 56px 40px; background: #063d2f; color: #ffffff; }
    .band .label { color: #bcdccf; }
    .band .chip { display: inline-block; padding: 8px 12px; background: #ffffff; border-radius: 10px; }
    .items { margin-top: 38px; }
    .items th { color: #063d2f; background: #ecfdf5; padding: 9px 10px; border-bottom: none; }
    .items td, .items .name { padding-left: 10px; padding-right: 10px; }
@endsection

@section('content')
    @include('pdf.invoice.partials.foot')

    <div class="band">
        <table class="middle">
            <tr>
                <td>
                    @if($logo)
                        <div class="chip">@include('pdf.invoice.partials.brand')</div>
                    @else
                        @include('pdf.invoice.partials.brand')
                    @endif
                </td>
                <td class="r"><h1 style="font-size: 15px">{{ __('invoice.title') }} {{ $number }}</h1></td>
            </tr>
        </table>

        <table class="bottom" style="margin-top: 36px">
            <tr>
                <td>
                    <div class="label" style="font-size: 12px">{{ __('invoice.total_due') }}</div>
                    {{-- A longer amount gets smaller letters so that it stays on one line. --}}
                    <div class="nowrap" style="font-size: {{ min(38, intdiv(500, mb_strlen($total))) }}px; line-height: 1.15; font-weight: bold">{{ $total }}</div>
                </td>
                <td style="width: 90px"><div class="label">{{ __('invoice.issued') }}</div><div class="value">{{ $issueDate }}</div></td>
                <td style="width: 90px"><div class="label">{{ __('invoice.due') }}</div><div class="value" style="color: #34d399">{{ $dueDate }}</div></td>
                <td style="width: 92px"><div class="label nowrap">{{ __('invoice.variable_symbol') }}</div><div class="value">{{ $varsym }}</div></td>
            </tr>
        </table>
    </div>

    <table class="parties">
        <tr>
            <td class="first">@include('pdf.invoice.partials.party', ['label' => __('invoice.issuer'), 'party' => $issuer])</td>
            <td class="last">@include('pdf.invoice.partials.party', ['label' => __('invoice.recipient'), 'party' => $buyer])</td>
        </tr>
    </table>

    @include('pdf.invoice.partials.items', ['columns' => ['name' => 37, 'quantity' => 14, 'unit_price' => 18, 'vat' => 10, 'total' => 21]])

    <table class="bottom keep" style="margin-top: 26px">
        <tr>
            <td>
                @include('pdf.invoice.partials.qr')
                @if($iban)
                    <div class="label" style="margin-top: 8px">IBAN</div>
                    <div class="value nowrap">{{ $iban }}</div>
                @endif
            </td>
            <td style="width: 310px">@include('pdf.invoice.partials.sums')</td>
        </tr>
    </table>

    @include('pdf.invoice.partials.notes')
@endsection
