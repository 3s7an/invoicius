@php
    $invoices = collect($data['invoices']);
    $count = $invoices->count();
@endphp
<x-mail::message :message="$message ?? null">
<x-mail::status color="overdue">{{ __('automatization.mail.reminder.status') }}</x-mail::status>

# {{ trans_choice('automatization.mail.reminder.title', $count) }}

{{ trans_choice('automatization.mail.reminder.body', $count) }}

<x-mail::details>
@foreach ($invoices as $invoice)
<x-mail::row :label="$invoice['number'] ?? '—'" :label-note="$invoice['recipient_name'] ?? '—'" :amount="$invoice['total_price']" :currency="$invoice['currency']" :value-note="__('automatization.mail.reminder.due', ['date' => \Illuminate\Support\Facades\Date::parse($invoice['due_date'])->format('d.m.Y')])" />
@endforeach
@if ($count > 1)
@foreach ($invoices->groupBy('currency') as $currency => $group)
<x-mail::row :label="__('automatization.mail.reminder.total')" :amount="$group->sum('total_price')" :currency="$currency" />
@endforeach
@endif
</x-mail::details>

<x-mail::button :url="route('invoices')">
{{ __('automatization.mail.reminder.button') }}
</x-mail::button>

<x-slot:footer>
{{ __('automatization.mail.footer', ['url' => route('automatizations.index')]) }}
</x-slot:footer>
</x-mail::message>
