@php
    $offset = $data['due_offset_days'];
    $headline = match (true) {
        $offset < 0 => 'before',
        $offset > 0 => 'after',
        default => 'today',
    };
@endphp
<x-mail::message>
{{ __('automatization.mail.greeting') }}

{{ __("automatization.mail.reminder.{$headline}", ['days' => abs($offset)]) }}

<x-mail::table>
| {{ __('automatization.mail.reminder.number') }} | {{ __('automatization.mail.reminder.recipient') }} | {{ __('automatization.mail.reminder.due_date') }} | {{ __('automatization.mail.reminder.status') }} |
| :--- | :--- | :--- | :--- |
@foreach ($data['invoices'] as $invoice)
| {{ $invoice['number'] ?? '—' }} | {{ str_replace('|', '/', $invoice['recipient_name'] ?? '—') }} | {{ $invoice['due_date'] ?? '—' }} | {{ $invoice['status_name'] ?? '—' }} |
@endforeach
</x-mail::table>

<x-mail::button :url="route('invoices')">
{{ __('automatization.mail.open_app') }}
</x-mail::button>

{{ __('automatization.mail.signature') }}<br>
{{ config('app.name') }}
</x-mail::message>
