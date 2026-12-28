@if($logo)
    <img src="{{ $logo }}" alt="{{ $issuer['name'] }}" class="logo">
@else
    <div class="company">{{ $issuer['name'] }}</div>
@endif
