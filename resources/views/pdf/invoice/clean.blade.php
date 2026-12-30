@extends('pdf.invoice.layout')

@section('style')
    @page { margin: 56px 56px {{ $iban ? ($qr ? 206 : 160) : 90 }}px; }
    .foot { bottom: {{ $iban ? ($qr ? -154 : -108) : -38 }}px; }
    .facts { margin: 36px 0; background: #ecfdf5; border-radius: 16px; padding: 16px 22px; }
    .pay { position: fixed; left: 0; right: 0; bottom: {{ $qr ? -130 : -84 }}px; height: {{ $qr ? 104 : 58 }}px; padding-top: 18px; border-top: 1px solid #cfe2d7; }
@endsection

@section('content')
    @if($iban)
        <div class="pay">
            <table>
                <tr>
                    @if($qr)
                        <td style="width: 112px">@include('pdf.invoice.partials.qr')</td>
                    @endif
                    <td style="width: {{ $qr ? 42 : 50 }}%"><div class="label">IBAN</div><div class="value nowrap">{{ $iban }}</div></td>
                    <td><div class="label">{{ __('invoice.variable_symbol') }}</div><div class="value nowrap">{{ $varsym }}</div></td>
                    <td class="r"><div class="label">{{ __('invoice.amount') }}</div><div class="value nowrap">{{ $total }}</div></td>
                </tr>
            </table>
        </div>
    @endif
    @include('pdf.invoice.partials.foot')

    <table class="middle">
        <tr>
            <td>@include('pdf.invoice.partials.brand')</td>
            <td class="r">
                <div class="label">{{ __('invoice.title') }}</div>
                <h1 style="font-size: 24px">{{ $number }}</h1>
            </td>
        </tr>
    </table>

    <table class="parties" style="margin-top: 48px">
        <tr>
            <td class="first">@include('pdf.invoice.partials.party', ['label' => __('invoice.issuer'), 'party' => $issuer])</td>
            <td class="last">@include('pdf.invoice.partials.party', ['label' => __('invoice.recipient'), 'party' => $buyer])</td>
        </tr>
    </table>

    <div class="facts">
        <table>
            <tr>
                <td><div class="label">{{ __('invoice.issue_date') }}</div><div class="value">{{ $issueDate }}</div></td>
                <td><div class="label">{{ __('invoice.due_date') }}</div><div class="value">{{ $dueDate }}</div></td>
                <td><div class="label">{{ __('invoice.variable_symbol') }}</div><div class="value">{{ $varsym }}</div></td>
                <td class="r"><div class="label">{{ __('invoice.total_due') }}</div><div class="value nowrap">{{ $total }}</div></td>
            </tr>
        </table>
    </div>

    @include('pdf.invoice.partials.items', ['columns' => ['name' => 38, 'quantity' => 14, 'unit_price' => 18, 'vat' => 10, 'total' => 20]])

    <div class="keep" style="width: 320px; margin: 20px 0 0 362px">@include('pdf.invoice.partials.sums')</div>

    @include('pdf.invoice.partials.notes')
@endsection
