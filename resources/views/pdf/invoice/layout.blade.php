{{--
    Shared base of the invoice designs. Rendered by dompdf: no flex, grid or CSS variables, so the
    columns are tables and the colours are written out (they match resources/css/base/_theme.css).
    A fixed element repeats on every page; its offsets are counted from the page margins.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('invoice.title') }} {{ $number }}</title>
    <style>
        {{-- Not "*": dompdf would apply it to the page as well and drop the @page margins. --}}
        body, div, h1, table, td, th, img { box-sizing: border-box; margin: 0; padding: 0; }

        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.5; color: #0b3327; }

        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; font-weight: normal; }
        h1 { font-weight: bold; line-height: 1.2; }

        .r { text-align: right; }
        .middle td { vertical-align: middle; }
        .bottom td { vertical-align: bottom; }
        .nowrap { white-space: nowrap; }
        .keep { page-break-inside: avoid; }
        .label { font-size: 10px; color: #4d645a; }
        .value { font-size: 11.5px; font-weight: bold; }
        .company { font-size: 14px; font-weight: bold; line-height: 1.3; }
        .logo { max-width: 140px; max-height: 44px; }

        .qr { display: block; width: 92px; height: 92px; }

        .parties td { width: 50%; }
        .parties td.first { padding-right: 20px; }
        .parties td.last { padding-left: 20px; }

        .items { table-layout: fixed; }
        .items th { font-size: 10px; color: #4d645a; padding: 0 0 8px 8px; border-bottom: 1px solid #0b3327; }
        .items td { padding: 11px 0 11px 8px; border-bottom: 1px solid #cfe2d7; }
        .items .name { padding-left: 0; font-weight: bold; overflow-wrap: anywhere; }
        .items .r { text-align: right; white-space: nowrap; }
        .items .total { font-weight: bold; }
        .items tr { page-break-inside: avoid; }

        .sums td { padding: 3px 0; white-space: nowrap; }
        .sums .label { font-size: 11px; }
        .sums .due td { font-size: 12px; font-weight: bold; padding-top: 10px; border-top: 2px solid #0b3327; vertical-align: middle; }
        .sums .due .amount { font-size: 18px; line-height: 1.2; }
        .sums .space td { padding: 0; height: 6px; }

        .notes { margin-top: 28px; color: #4d645a; }

        .foot { position: fixed; left: 0; right: 0; font-size: 10px; color: #4d645a; }
        .page:after { content: counter(page); }

        @yield('style')
    </style>
</head>
<body>
@yield('content')
</body>
</html>
