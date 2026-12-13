{{-- Older providers render this view from layout.body_bottom without row data.
     Keep that call harmless during upgrades and cache transitions. --}}
@if (!empty($cls) && isset($settings) && is_array($settings))
<span class="adamtac-row-marker" data-adamtac-class="{{ $cls }}" aria-hidden="true"
@foreach (['green','yellow','orange','red'] as $level)
    data-adamtac-{{ $level }}-color="{{ $settings[$level.'_color'] }}"
    data-adamtac-{{ $level }}-intensity="{{ (int)$settings[$level.'_intensity'] }}"
@endforeach
></span>
@endif
