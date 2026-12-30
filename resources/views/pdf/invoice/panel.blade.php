@extends('pdf.invoice.layout')

@section('style')
    @page { margin: 48px 40px 90px 272px; }
    .foot { bottom: -44px; }
    .panel { position: fixed; top: -48px; left: -272px; width: 236px; height: 1123px; background: #063d2f; }
    .panel-top, .panel-pay { position: fixed; left: -246px; width: 188px; color: #bcdccf; overflow-wrap: anywhere; }
    .panel-top { top: 0; }
    .panel-pay { bottom: -46px; }
    .panel-top .company, .panel-pay .company, .panel-pay .value { color: #ffffff; }
    .panel-pay .iban { width: 130px; }
    .panel-pay .label { color: #bcdccf; margin-top: 12px; }
    .chip { display: inline-block; padding: 8px 12px; margin-bottom: 14px; background: #ffffff; border-radius: 10px; }
@endsection

@section('content')
    <div class="panel"></div>
    <div class="panel-top">
        @if($logo)
            <div class="chip">@include('pdf.invoice.partials.brand')</div>
        @endif
        <div class="company">{{ $issuer['name'] }}</div>
        @foreach(array_filter([$issuer['person'], $issuer['street'], $issuer['city']]) as $line)
            <div>{{ $line }}</div>
        @endforeach
        <div style="margin-top: 22px">
            @foreach($issuer['ids'] as $id)
                <div>{{ $id }}</div>
            @endforeach
        </div>
    </div>
    <div class="panel-pay">
        @include('pdf.invoice.partials.qr')
        <div class="company" style="margin-top: 14px">{{ __('invoice.payment') }}</div>
        @if($iban)
            <div class="label">IBAN</div>
            <div class="value iban">{{ $iban }}</div>
        @endif
        <div class="label">{{ __('invoice.variable_symbol') }}</div>
        <div class="value">{{ $varsym }}</div>
        <div class="label">{{ __('invoice.amount') }}</div>
        <div class="value">{{ $total }}</div>
    </div>
    @include('pdf.invoice.partials.foot')

    <div class="label" style="font-size: 12px">{{ __('invoice.title') }}</div>
    <h1 style="font-size: 30px">{{ $number }}</h1>

    <table style="margin-top: 22px">
        <tr>
            <td style="width: 130px"><div class="label">{{ __('invoice.issued') }}</div><div class="value">{{ $issueDate }}</div></td>
            <td><div class="label">{{ __('invoice.due') }}</div><div class="value">{{ $dueDate }}</div></td>
        </tr>
    </table>

    <div style="margin: 34px 0 36px">@include('pdf.invoice.partials.party', ['label' => __('invoice.recipient'), 'party' => $buyer])</div>

    @include('pdf.invoice.partials.items', ['columns' => ['name' => 32, 'quantity_price' => 34, 'vat' => 11, 'total' => 23]])

    <div class="keep" style="width: 320px; margin: 20px 0 0 162px">@include('pdf.invoice.partials.sums')</div>

    @include('pdf.invoice.partials.notes')
@endsection
