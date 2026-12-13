<span class="adamtac-row-marker" data-adamtac-class="{{ $cls }}" aria-hidden="true"
@foreach (['green','yellow','orange','red'] as $level)
    data-adamtac-{{ $level }}-color="{{ $settings[$level.'_color'] }}"
    data-adamtac-{{ $level }}-intensity="{{ (int)$settings[$level.'_intensity'] }}"
@endforeach
></span>
