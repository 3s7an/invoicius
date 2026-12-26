<x-mail::message :message="$message ?? null">
<x-mail::status color="draft">{{ __('automatization.mail.generated.status') }}</x-mail::status>

# {{ __('automatization.mail.generated.title') }}

{{ __('automatization.mail.generated.body') }}

<x-mail::details>
<x-mail::row :label="__('automatization.mail.generated.number')" :value="$data['invoice_number']" />
<x-mail::row :label="__('automatization.mail.generated.recipient')" :value="$data['recipient_name']" />
<x-mail::row :label="__('automatization.mail.generated.due_date')" :value="\Illuminate\Support\Facades\Date::parse($data['due_date'])->format('d.m.Y')" />
<x-mail::row :label="__('automatization.mail.generated.amount')" :amount="$data['total_price']" :currency="$data['currency']" size="large" />
</x-mail::details>

<x-mail::button :url="route('invoices.edit', $data['invoice_id'])">
{{ __('automatization.mail.generated.button') }}
</x-mail::button>

<x-slot:footer>
{{ __('automatization.mail.footer', ['url' => route('automatizations.index')]) }}
</x-slot:footer>
</x-mail::message>
