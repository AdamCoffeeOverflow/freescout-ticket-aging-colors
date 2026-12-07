@extends('layouts.app')

@section('title_full', __('adamticketagingcolors::messages.title').' - '.$mailbox->name)

@section('sidebar')
  @include('partials/sidebar_menu_toggle')
  @include('mailboxes/sidebar_menu')
@endsection

@section('content')

  <div class="section-heading">
    {{ __('adamticketagingcolors::messages.title') }}
  </div>

  @include('partials/flash_messages')
  @if ($errors->any())
    <div class="alert alert-danger" role="alert">
      <ul>
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="row-container adamtac-settings">
    <p class="adamtac-context">{{ $mailbox->name }} &middot; {{ __('Ticket prioritization and response targets') }}</p>
    <div class="row">
      <div class="col-xs-12">

        <form class="form-horizontal margin-top" method="POST" action="{{ route('adamticketagingcolors.mailboxes.settings.save', ['id' => $mailbox->id]) }}">
          {{ csrf_field() }}

          <div class="adamtac-section">
          <h4>{{ __('Essentials') }}</h4>
          <div class="form-group">
            <label for="enabled" class="col-sm-2 control-label">{{ __('adamticketagingcolors::messages.enabled') }}</label>
            <div class="col-sm-6">
              <div class="controls">
                <div class="onoffswitch-wrap">
                  <div class="onoffswitch">
                    <input type="checkbox" name="enabled" value="1" id="enabled" class="onoffswitch-checkbox" @if (!empty($settings['enabled']))checked="checked"@endif>
                    <label class="onoffswitch-label" for="enabled"></label>
                  </div>
                  <i class="glyphicon glyphicon-info-sign icon-info icon-info-inline" data-toggle="popover" data-trigger="hover" data-html="false" data-placement="left" data-title="{{ __('adamticketagingcolors::messages.title') }}" data-content="{{ __('adamticketagingcolors::messages.enabled_help') }}"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label for="pulse_enabled" class="col-sm-2 control-label">{{ __('adamticketagingcolors::messages.pulse_effect') }}</label>
            <div class="col-sm-6">
              <div class="controls">
                <div class="onoffswitch-wrap">
                  <div class="onoffswitch">
                    <input type="checkbox" name="pulse_enabled" value="1" id="pulse_enabled" class="onoffswitch-checkbox" @if (!empty($settings['pulse_enabled']))checked="checked"@endif>
                    <label class="onoffswitch-label" for="pulse_enabled"></label>
                  </div>
                </div>
                <p class="block-help">
                  {{ __('adamticketagingcolors::messages.pulse_help') }}
                </p>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label for="baseline" class="col-sm-2 control-label">{{ __('adamticketagingcolors::messages.baseline') }}</label>
            <div class="col-sm-6">
              <select name="baseline" id="baseline" class="form-control input-sized">
                <option value="status_change" @if (($settings['baseline'] ?? '') === 'status_change')selected="selected"@endif>{{ __('adamticketagingcolors::messages.baseline_status_change') }}</option>
                <option value="last_activity" @if (($settings['baseline'] ?? '') === 'last_activity')selected="selected"@endif>{{ __('adamticketagingcolors::messages.baseline_last_activity') }}</option>
                <option value="waiting_since" @if (($settings['baseline'] ?? '') === 'waiting_since')selected="selected"@endif>{{ __('adamticketagingcolors::messages.baseline_waiting_since') }}</option>
                <option value="response_sla" @if(old('baseline', $settings['baseline']) === 'response_sla') selected @endif>{{ __('Outstanding customer response target') }}</option>
              </select>
              <p class="block-help">
                {{ __('adamticketagingcolors::messages.waiting_since_help') }}
              </p>
              <p class="block-help text-muted">
                {{ __('adamticketagingcolors::messages.last_activity_help') }}
              </p>
            </div>
          </div>

          </div>
          <section class="adamtac-section" aria-labelledby="adamtac-response-heading">
            <h4 id="adamtac-response-heading">{{ __('Response targets') }}</h4>
            <p class="adamtac-context">{{ __('Used only when Outstanding customer response target is selected. Active email tickets without an outstanding customer message are not marked. Targets measure recorded agent responses, not email delivery.') }}</p>
            <div class="adamtac-target-grid">
              @foreach (['response_first' => __('First response (minutes)'), 'response_next' => __('Next response (minutes)'), 'response_warning' => __('Warning after (%)')] as $key => $label)
                <div>
                  <label for="{{ $key }}">{{ $label }}</label>
                  <input type="number" id="{{ $key }}" name="{{ $key }}" class="form-control" min="1" max="{{ $key === 'response_warning' ? 99 : 43200 }}" required value="{{ old($key, $settings[$key]) }}">
                </div>
              @endforeach
            </div>
            <div class="checkbox">
              <label><input type="checkbox" name="response_badge" value="1" @if(old('response_first') !== null ? old('response_badge') : $settings['response_badge']) checked @endif> {{ __('Show remaining response time beside the subject') }}</label>
            </div>
            <p class="adamtac-context">{{ __('Time is calculated on page load or when the ticket list refreshes.') }}</p>
            <details class="adamtac-calendar" open>
              <summary>{{ __('Working calendar') }}</summary>
              <div class="adamtac-target-grid">
                <div>
                  <label for="response_clock">{{ __('Clock') }}</label>
                  <select id="response_clock" name="response_clock" class="form-control">
                    <option value="always" @if(old('response_clock', $settings['response_clock']) === 'always') selected @endif>{{ __('24/7') }}</option>
                    <option value="business" @if(old('response_clock', $settings['response_clock']) === 'business') selected @endif>{{ __('Monday–Friday working hours') }}</option>
                  </select>
                </div>
                <div>
                  <label for="response_timezone">{{ __('Timezone') }}</label>
                  <select id="response_timezone" name="response_timezone" class="form-control">
                    @foreach (\DateTimeZone::listIdentifiers() as $zone)
                      <option value="{{ $zone }}" @if(old('response_timezone', $settings['response_timezone']) === $zone) selected @endif>{{ $zone }}</option>
                    @endforeach
                  </select>
                </div>
                <div>
                  <label for="response_start">{{ __('Opens') }}</label>
                  <input type="time" id="response_start" name="response_start" class="form-control" required value="{{ old('response_start', $settings['response_start']) }}">
                </div>
                <div>
                  <label for="response_end">{{ __('Closes') }}</label>
                  <input type="time" id="response_end" name="response_end" class="form-control" required value="{{ old('response_end', $settings['response_end']) }}">
                </div>
              </div>
              <label for="response_holidays">{{ __('Holidays (optional)') }}</label>
              <textarea id="response_holidays" name="response_holidays" class="form-control" rows="3" maxlength="5000" placeholder="2026-12-25">{{ old('response_holidays', $settings['response_holidays']) }}</textarea>
              <p class="adamtac-context">{{ __('Enter local dates as YYYY-MM-DD, separated by commas or new lines. Working hours must start and end on the same day.') }}</p>
            </details>
          </section>

          <section class="adamtac-section" aria-labelledby="adamtac-aging-heading">
          <h4 id="adamtac-aging-heading">{{ __('Aging thresholds and appearance') }}</h4>
          <p class="adamtac-context">{{ __('Thresholds apply to the original aging modes. Color intensity and pulse also apply to response targets.') }}</p>
          <div class="form-group">
            <label class="col-sm-2 control-label">{{ __('adamticketagingcolors::messages.rules') }}</label>
            <div class="col-sm-10">
              <p class="block-help">
                {{ __('adamticketagingcolors::messages.rules_help') }}
              </p>
              <p class="text-muted">
                {{ __('adamticketagingcolors::messages.fixed_palette_help') }}
              </p>

              <div class="row">
                <div class="col-sm-6 adamtac-threshold">
                  <h4 class="margin-top-0">{{ __('adamticketagingcolors::messages.new') }}</h4>

                  <label>{{ __('adamticketagingcolors::messages.threshold') }}</label>
                  <div class="row">
                    <div class="col-xs-6">
                      <input type="number" min="0" class="form-control"
                          name="green_value"
                          value="{{ (int)($settings['green_value'] ?? 1) }}">
                    </div>
                    <div class="col-xs-6">
                      <select name="green_unit" class="form-control">
                        @php $u = $settings['green_unit'] ?? 'business_days'; @endphp
                        <option value="minutes" @if($u==='minutes')selected="selected"@endif>{{ __('adamticketagingcolors::messages.minutes') }}</option>
                        <option value="hours" @if($u==='hours')selected="selected"@endif>{{ __('adamticketagingcolors::messages.hours') }}</option>
                        <option value="calendar_days" @if($u==='calendar_days')selected="selected"@endif>{{ __('adamticketagingcolors::messages.calendar_days') }}</option>
                        <option value="business_days" @if($u==='business_days')selected="selected"@endif>{{ __('adamticketagingcolors::messages.business_days') }}</option>
                      </select>
                    </div>
                  </div>

                  <label class="margin-top">{{ __('adamticketagingcolors::messages.color_intensity') }}</label>
                  <div class="row">
                    <div class="col-xs-12">
                      <input type="range" min="5" max="100" step="5"
                          name="green_intensity"
                          id="green_intensity"
                          value="{{ (int)($settings['green_intensity'] ?? 15) }}"
                          class="form-control-range">
                      <small class="text-muted">
                        <span id="green_intensity_val">{{ (int)($settings['green_intensity'] ?? 15) }}</span>%
                      </small>
                    </div>
                  </div>
                </div>

                <div class="col-sm-6 adamtac-threshold">
                  <h4 class="margin-top-0">{{ __('adamticketagingcolors::messages.level_1') }}</h4>

                  <label>{{ __('adamticketagingcolors::messages.threshold') }}</label>
                  <div class="row">
                    <div class="col-xs-6">
                      <input type="number" min="0" class="form-control"
                          name="yellow_value"
                          value="{{ (int)($settings['yellow_value'] ?? ($settings['yellow_days'] ?? 2)) }}">
                    </div>
                    <div class="col-xs-6">
                      <select name="yellow_unit" class="form-control">
                        @php $u = $settings['yellow_unit'] ?? 'business_days'; @endphp
                        <option value="minutes" @if($u==='minutes')selected="selected"@endif>{{ __('adamticketagingcolors::messages.minutes') }}</option>
                        <option value="hours" @if($u==='hours')selected="selected"@endif>{{ __('adamticketagingcolors::messages.hours') }}</option>
                        <option value="calendar_days" @if($u==='calendar_days')selected="selected"@endif>{{ __('adamticketagingcolors::messages.calendar_days') }}</option>
                        <option value="business_days" @if($u==='business_days')selected="selected"@endif>{{ __('adamticketagingcolors::messages.business_days') }}</option>
                      </select>
                    </div>
                  </div>

                  <label class="margin-top">{{ __('adamticketagingcolors::messages.color_intensity') }}</label>
                  <div class="row">
                    <div class="col-xs-12">
                      <input type="range" min="5" max="100" step="5"
                          name="yellow_intensity"
                          id="yellow_intensity"
                          value="{{ (int)($settings['yellow_intensity'] ?? 20) }}"
                          class="form-control-range">
                      <small class="text-muted">
                        <span id="yellow_intensity_val">{{ (int)($settings['yellow_intensity'] ?? 20) }}</span>%
                      </small>
                    </div>
                  </div>
                </div>

                <div class="col-sm-6 adamtac-threshold">
                  <h4 class="margin-top-0">{{ __('adamticketagingcolors::messages.level_2') }}</h4>

                  <label>{{ __('adamticketagingcolors::messages.threshold') }}</label>
                  <div class="row">
                    <div class="col-xs-6">
                      <input type="number" min="0" class="form-control"
                          name="orange_value"
                          value="{{ (int)($settings['orange_value'] ?? ($settings['red_value'] ?? ($settings['red_days'] ?? 4))) }}">
                    </div>
                    <div class="col-xs-6">
                      <select name="orange_unit" class="form-control">
                        @php $u = $settings['orange_unit'] ?? ($settings['red_unit'] ?? 'business_days'); @endphp
                        <option value="minutes" @if($u==='minutes')selected="selected"@endif>{{ __('adamticketagingcolors::messages.minutes') }}</option>
                        <option value="hours" @if($u==='hours')selected="selected"@endif>{{ __('adamticketagingcolors::messages.hours') }}</option>
                        <option value="calendar_days" @if($u==='calendar_days')selected="selected"@endif>{{ __('adamticketagingcolors::messages.calendar_days') }}</option>
                        <option value="business_days" @if($u==='business_days')selected="selected"@endif>{{ __('adamticketagingcolors::messages.business_days') }}</option>
                      </select>
                    </div>
                  </div>

                  <label class="margin-top">{{ __('adamticketagingcolors::messages.color_intensity') }}</label>
                  <div class="row">
                    <div class="col-xs-12">
                      <input type="range" min="5" max="100" step="5"
                          name="orange_intensity"
                          id="orange_intensity"
                          value="{{ (int)($settings['orange_intensity'] ?? ($settings['red_intensity'] ?? 25)) }}"
                          class="form-control-range">
                      <small class="text-muted">
                        <span id="orange_intensity_val">{{ (int)($settings['orange_intensity'] ?? ($settings['red_intensity'] ?? 25)) }}</span>%
                      </small>
                    </div>
                  </div>
                </div>

                <div class="col-sm-6 adamtac-threshold">
                  <h4 class="margin-top-0">{{ __('adamticketagingcolors::messages.level_3') }}</h4>

                  <label>{{ __('adamticketagingcolors::messages.threshold') }}</label>
                  <div class="row">
                    <div class="col-xs-6">
                      <input type="number" min="0" class="form-control"
                          name="red_value"
                          value="{{ (int)($settings['red_value'] ?? ($settings['deep_red_value'] ?? ($settings['deep_red_days'] ?? 6))) }}">
                    </div>
                    <div class="col-xs-6">
                      <select name="red_unit" class="form-control">
                        @php $u = $settings['red_unit'] ?? ($settings['deep_red_unit'] ?? 'business_days'); @endphp
                        <option value="minutes" @if($u==='minutes')selected="selected"@endif>{{ __('adamticketagingcolors::messages.minutes') }}</option>
                        <option value="hours" @if($u==='hours')selected="selected"@endif>{{ __('adamticketagingcolors::messages.hours') }}</option>
                        <option value="calendar_days" @if($u==='calendar_days')selected="selected"@endif>{{ __('adamticketagingcolors::messages.calendar_days') }}</option>
                        <option value="business_days" @if($u==='business_days')selected="selected"@endif>{{ __('adamticketagingcolors::messages.business_days') }}</option>
                      </select>
                    </div>
                  </div>

                  <label class="margin-top">{{ __('adamticketagingcolors::messages.color_intensity') }}</label>
                  <div class="row">
                    <div class="col-xs-12">
                      <input type="range" min="5" max="100" step="5"
                          name="red_intensity"
                          id="red_intensity"
                          value="{{ (int)($settings['red_intensity'] ?? ($settings['deep_red_intensity'] ?? 30)) }}"
                          class="form-control-range">
                      <small class="text-muted">
                        <span id="red_intensity_val">{{ (int)($settings['red_intensity'] ?? ($settings['deep_red_intensity'] ?? 30)) }}</span>%
                      </small>
                    </div>
                  </div>
</div>
              </div>
            </div>
          </div>

          </section>
          <div class="form-group">
            <div class="col-sm-6 col-sm-offset-2">
              <button type="submit" class="btn btn-primary">{{ __('adamticketagingcolors::messages.save') }}</button>
            </div>
          </div>
</form>

      </div>
    </div>
  </div>

@endsection
