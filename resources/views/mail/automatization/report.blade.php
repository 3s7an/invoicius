@php
    $stats = $data['stats'];
    // Drafts are part of the total, so they are listed whenever there are any.
    $statuses = $stats['draft'] > 0 ? ['paid', 'awaiting', 'overdue', 'draft'] : ['paid', 'awaiting', 'overdue'];
@endphp
<x-mail::message :message="$message ?? null">
# {{ __('automatization.mail.report.title', ['month' => $month]) }}

{{ __('automatization.mail.report.body', [
    'from' => \Illuminate\Support\Facades\Date::parse($data['period']['from'])->format('d.m.Y'),
    'to' => \Illuminate\Support\Facades\Date::parse($data['period']['to'])->format('d.m.Y'),
]) }}

<x-mail::total :label="__('automatization.mail.report.total_invoiced')" :amount="$stats['total_invoiced']" />

<x-mail::bar :amounts="\Illuminate\Support\Arr::only($stats, $statuses)" />

<x-mail::details>
@foreach ($statuses as $status)
<x-mail::row :label="__('automatization.mail.report.'.$status)" :amount="$stats[$status]" :dot="$status" />
@endforeach
<x-mail::row :label="__('automatization.mail.report.invoice_count')" :value="count($data['invoices'])" />
</x-mail::details>

<x-mail::button :url="route('dashboard')">
{{ __('automatization.mail.report.button') }}
</x-mail::button>

<x-slot:footer>
{{ __('automatization.mail.footer', ['url' => route('automatizations.index')]) }}
</x-slot:footer>
</x-mail::message>
