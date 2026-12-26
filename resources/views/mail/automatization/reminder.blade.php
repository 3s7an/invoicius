<x-mail::message>
{{ __('automatization.mail.greeting') }}

{{ __('automatization.mail.reminder.body') }}

<x-mail::table>
| {{ __('automatization.mail.reminder.number') }} | {{ __('automatization.mail.reminder.recipient') }} | {{ __('automatization.mail.reminder.due_date') }} | {{ __('automatization.mail.reminder.amount') }} |
| :--- | :--- | :--- | ---: |
@foreach ($data['invoices'] as $invoice)
| {{ $invoice['number'] ?? '—' }} | {{ str_replace('|', '/', $invoice['recipient_name'] ?? '—') }} | {{ $invoice['due_date'] ?? '—' }} | {{ number_format($invoice['total_price'], 2, ',', ' ') }} {{ $invoice['currency'] }} |
@endforeach
</x-mail::table>

{{ __('automatization.mail.reminder.hint') }}

<x-mail::button :url="route('invoices')">
{{ __('automatization.mail.open_app') }}
</x-mail::button>

{{ __('automatization.mail.signature') }}<br>
{{ config('app.name') }}
</x-mail::message>
