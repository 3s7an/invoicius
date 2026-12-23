<x-mail::message>
{{ __('automatization.mail.greeting') }}

{{ __('automatization.mail.report.body', $data['period']) }}

@foreach (['total_invoiced', 'paid', 'awaiting', 'overdue'] as $stat)
- {{ __("automatization.mail.report.{$stat}") }}: **{{ number_format($data['stats'][$stat], 2, ',', ' ') }} €**
@endforeach

{{ __('automatization.mail.report.invoice_count') }}: {{ count($data['invoices']) }}

<x-mail::button :url="route('dashboard')">
{{ __('automatization.mail.open_app') }}
</x-mail::button>

{{ __('automatization.mail.signature') }}<br>
{{ config('app.name') }}
</x-mail::message>
