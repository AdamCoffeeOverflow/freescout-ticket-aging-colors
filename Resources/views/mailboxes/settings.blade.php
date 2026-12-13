@extends('layouts.app')

@section('title_full', !empty($isGlobal) ? __('adamticketagingcolors::messages.global_title') : __('adamticketagingcolors::messages.title').' - '.$mailbox->name)

@section('sidebar')
  @if (empty($isGlobal))
    @include('partials/sidebar_menu_toggle')
    @include('mailboxes/sidebar_menu')
  @endif
@endsection

@section('content')

  <div class="section-heading">
    {{ !empty($isGlobal) ? __('adamticketagingcolors::messages.global_title') : __('adamticketagingcolors::messages.title') }}
  </div>

  @include('partials/flash_messages')

  @if (empty($isGlobal) && Auth::check() && Auth::user()->isAdmin() && \App\Module::isActive('globalmailbox'))
    <p>
      <a href="{{ route('adamticketagingcolors.global.settings') }}">{{ __('adamticketagingcolors::messages.global_mode') }}</a>
    </p>
  @endif

  <div class="row-container adamtac-settings">
    <div class="row">
      <div class="col-xs-12">

        <form class="form-horizontal margin-top" method="POST" action="{{ !empty($isGlobal) ? route('adamticketagingcolors.global.settings.save') : route('adamticketagingcolors.mailboxes.settings.save', ['id' => $mailbox->id]) }}">
          {{ csrf_field() }}

          @if (!empty($isGlobal))
            <div class="form-group">
              <label for="mode" class="col-sm-2 control-label">{{ __('adamticketagingcolors::messages.global_mode') }}</label>
              <div class="col-sm-6">
                <select id="mode" name="mode" class="form-control">
                  <option value="inherit" @if ($mode === 'inherit') selected @endif>{{ __('adamticketagingcolors::messages.global_inherit') }}</option>
                  <option value="custom" @if ($mode === 'custom') selected @endif>{{ __('adamticketagingcolors::messages.global_custom') }}</option>
                </select>
                <p class="block-help">{{ __('adamticketagingcolors::messages.global_help') }}</p>
              </div>
            </div>
          @endif

          <div class="form-group">
            <label for="enabled" class="col-sm-2 control-label">{{ __('adamticketagingcolors::messages.enabled') }}</label>
            <div class="col-sm-6">
              <div class="controls">
                <div class="onoffswitch-wrap">
                  <div class="onoffswitch">
                    <input type="checkbox" name="enabled" value="1" id="enabled" class="onoffswitch-checkbox" @if (!empty($settings['enabled']))checked="checked"@endif>
                    <label class="onoffswitch-label" for="enabled"></label>
                  </div>
                  <i class="glyphicon glyphicon-info-sign icon-info icon-info-inline" data-toggle="popover" data-trigger="hover" data-html="true" data-placement="left" data-title="{{ __('adamticketagingcolors::messages.title') }}" data-content="{{ __('adamticketagingcolors::messages.enabled_help') }}"></i>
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
              </select>
              <p class="block-help">
                {{ __('adamticketagingcolors::messages.waiting_since_help') }}
              </p>
              <p class="block-help text-muted">
                {{ __('adamticketagingcolors::messages.last_activity_help') }}
              </p>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-2 control-label">{{ __('adamticketagingcolors::messages.rules') }}</label>
            <div class="col-sm-10">
              <p class="block-help">
                {{ __('adamticketagingcolors::messages.rules_help') }}
              </p>
              <p class="text-muted">
                {{ __('adamticketagingcolors::messages.fixed_palette_help') }}
              </p>
              <p class="block-help">
                {{ __('adamticketagingcolors::messages.highlight_scope_help') }}
              </p>

              <div class="row">
                <div class="col-sm-3">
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

                  <label class="margin-top">{{ __('adamticketagingcolors::messages.highlight_scope') }}</label>
                  <select name="green_scope" class="form-control">
                    @php $scope = $settings['green_scope'] ?? 'indicator'; @endphp
                    <option value="indicator" @if ($scope === 'indicator')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_indicator') }}</option>
                    <option value="customer" @if ($scope === 'customer')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_customer') }}</option>
                    <option value="conversation" @if ($scope === 'conversation')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_conversation') }}</option>
                  </select>
                </div>

                <div class="col-sm-3">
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

                  <label class="margin-top">{{ __('adamticketagingcolors::messages.highlight_scope') }}</label>
                  <select name="yellow_scope" class="form-control">
                    @php $scope = $settings['yellow_scope'] ?? 'indicator'; @endphp
                    <option value="indicator" @if ($scope === 'indicator')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_indicator') }}</option>
                    <option value="customer" @if ($scope === 'customer')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_customer') }}</option>
                    <option value="conversation" @if ($scope === 'conversation')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_conversation') }}</option>
                  </select>
                </div>

                <div class="col-sm-3">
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

                  <label class="margin-top">{{ __('adamticketagingcolors::messages.highlight_scope') }}</label>
                  <select name="orange_scope" class="form-control">
                    @php $scope = $settings['orange_scope'] ?? 'indicator'; @endphp
                    <option value="indicator" @if ($scope === 'indicator')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_indicator') }}</option>
                    <option value="customer" @if ($scope === 'customer')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_customer') }}</option>
                    <option value="conversation" @if ($scope === 'conversation')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_conversation') }}</option>
                  </select>
                </div>

                <div class="col-sm-3">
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

                  <label class="margin-top">{{ __('adamticketagingcolors::messages.highlight_scope') }}</label>
                  <select name="red_scope" class="form-control">
                    @php $scope = $settings['red_scope'] ?? 'indicator'; @endphp
                    <option value="indicator" @if ($scope === 'indicator')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_indicator') }}</option>
                    <option value="customer" @if ($scope === 'customer')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_customer') }}</option>
                    <option value="conversation" @if ($scope === 'conversation')selected="selected"@endif>{{ __('adamticketagingcolors::messages.highlight_conversation') }}</option>
                  </select>
</div>
              </div>
            </div>
          </div>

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
