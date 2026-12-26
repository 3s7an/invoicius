{{-- With `message` the logo is embedded in the e-mail, otherwise it is loaded from the server. --}}
@props(['message' => null])
@php
    // Embedded here and not in the attribute below, which Blade evaluates twice.
    $logo = $message?->embed(public_path('images/mail-logo.png'));
@endphp
<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')" :logo="$logo">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
{!! $footer ?? '© '.date('Y').' '.e(config('app.name')) !!}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
