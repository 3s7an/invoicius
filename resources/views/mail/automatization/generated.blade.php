<x-mail::message>
{{ __('automatization.mail.greeting') }}

{{ __('automatization.mail.generated.body', ['number' => $data['invoice_number'] ?? '—', 'recipient' => $data['recipient_name'] ?? '—']) }}

<x-mail::button :url="route('invoices')">
{{ __('automatization.mail.open_app') }}
</x-mail::button>

{{ __('automatization.mail.signature') }}<br>
{{ config('app.name') }}
</x-mail::message>
