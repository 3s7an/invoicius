<div class="label">{{ $label }}</div>
<div class="company">{{ $party['name'] }}</div>
@if($party['person'])
    <div>{{ $party['person'] }}</div>
@endif
@if($party['street'] !== '')
    <div>{{ $party['street'] }}</div>
@endif
@if($party['city'] !== '')
    <div>{{ $party['city'] }}</div>
@endif
@if($party['ids'] !== [])
    <div>{{ implode(' · ', $party['ids']) }}</div>
@endif
