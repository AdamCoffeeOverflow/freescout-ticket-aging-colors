<?php

namespace Modules\AdamTicketAgingColors\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mailbox;
use Illuminate\Http\Request;
use Modules\AdamTicketAgingColors\Support\MailboxSettings;

class MailboxSettingsController extends Controller
{
    public function edit($id)
    {
        $mailbox = Mailbox::findOrFail($id);
        $this->authorize('update', $mailbox);

        $settings = MailboxSettings::getMergedForMailbox((int)$mailbox->id);

        return view('adamticketagingcolors::mailboxes.settings', [
            'mailbox' => $mailbox,
            'settings' => $settings,
        ]);
    }

    public function editGlobal()
    {
        $this->authorizeGlobal();

        return view('adamticketagingcolors::mailboxes.settings', [
            'isGlobal' => true,
            'mode' => MailboxSettings::globalMode(),
            'settings' => MailboxSettings::getMergedForMailbox(0),
        ]);
    }

    public function saveGlobal(Request $request)
    {
        $this->authorizeGlobal();
        $request->validate(['mode' => 'required|in:inherit,custom']);
        $mode = $request->only(['mode']);
        $data = $this->validatedSettings($request);
        $data['mode'] = $mode['mode'];
        MailboxSettings::saveMailboxSettings(0, $data);

        // Option::set() has no success return. Read durable state without cache.
        $saved = \Option::get(MailboxSettings::optionKey(0), false, true, false);
        if (is_string($saved)) {
            $saved = json_decode($saved, true);
        }
        if (!is_array($saved) || $saved != $data) {
            abort(500, __('adamticketagingcolors::messages.save_failed'));
        }

        \Session::flash('flash_success_floating', __('adamticketagingcolors::messages.settings_saved'));
        return redirect()->route('adamticketagingcolors.global.settings');
    }

    protected function authorizeGlobal(): void
    {
        if (!\Auth::check() || !\Auth::user()->isAdmin()) {
            abort(403);
        }
    }

    /**
     * Persist mailbox aging color settings from the request and redirect to the mailbox settings page.
     *
     * Validates input, normalizes legacy payload keys, saves merged settings for the mailbox,
     * and flashes a success message before redirecting.
     *
     * @param int $id The mailbox ID to update.
     * @param \Illuminate\Http\Request $request Incoming request containing settings payload.
     * @return \Illuminate\Http\RedirectResponse Redirect to the mailbox settings route for the given mailbox.
     */
    public function save($id, Request $request)
    {
        $mailbox = Mailbox::findOrFail($id);
        $this->authorize('update', $mailbox);

        $data = $this->validatedSettings($request);
        MailboxSettings::saveMailboxSettings((int)$mailbox->id, $data);
        \Session::flash('flash_success_floating', __('adamticketagingcolors::messages.settings_saved'));
        return redirect()->route('adamticketagingcolors.mailboxes.settings', ['id' => $mailbox->id]);
    }

    protected function validatedSettings(Request $request): array
    {
        $rules = [
            'enabled' => 'nullable|in:1',
            'pulse_enabled' => 'nullable|in:1',
            'green_scope' => 'nullable|in:indicator,customer,conversation',
            'yellow_scope' => 'nullable|in:indicator,customer,conversation',
            'orange_scope' => 'nullable|in:indicator,customer,conversation',
            'red_scope' => 'nullable|in:indicator,customer,conversation',
            'baseline' => 'nullable|in:status_change,waiting_since,last_activity',
            'green_value' => 'nullable|integer|min:0|max:100000',
            'yellow_value' => 'nullable|integer|min:0|max:100000',
            'orange_value' => 'nullable|integer|min:0|max:100000',
            'red_value' => 'nullable|integer|min:0|max:100000',
            'green_unit' => 'nullable|in:minutes,hours,business_days,calendar_days',
            'yellow_unit' => 'nullable|in:minutes,hours,business_days,calendar_days',
            'orange_unit' => 'nullable|in:minutes,hours,business_days,calendar_days',
            'red_unit' => 'nullable|in:minutes,hours,business_days,calendar_days',
            'green_intensity' => 'nullable|integer|min:5|max:100',
            'yellow_intensity' => 'nullable|integer|min:5|max:100',
            'orange_intensity' => 'nullable|integer|min:5|max:100',
            'red_intensity' => 'nullable|integer|min:5|max:100',
            'yellow_days' => 'nullable|integer|min:0|max:100000',
            'red_days' => 'nullable|integer|min:0|max:100000',
            'deep_red_value' => 'nullable|integer|min:0|max:100000',
            'deep_red_days' => 'nullable|integer|min:0|max:100000',
            'deep_red_unit' => 'nullable|in:minutes,hours,business_days,calendar_days',
            'deep_red_intensity' => 'nullable|integer|min:5|max:100',
        ];
        $request->validate($rules);
        $input = $request->only(array_keys($rules));

        $defaults = MailboxSettings::defaults();

        $data = [

            'enabled' => (bool)(($input['enabled'] ?? null) ?? false),
            'pulse_enabled' => (bool)(($input['pulse_enabled'] ?? null) ?? false),
            'green_scope' => ($input['green_scope'] ?? 'indicator'),
            'yellow_scope' => ($input['yellow_scope'] ?? 'indicator'),
            'orange_scope' => ($input['orange_scope'] ?? 'indicator'),
            'red_scope' => ($input['red_scope'] ?? 'indicator'),
            // Laravel version compatibility: Request::boolean() may not exist on older FreeScout stacks.
            'baseline' => ($input['baseline'] ?? 'status_change'),

            // Level 0 (green/new) applies when elapsed time is <= threshold
            'green_value' => max(0, (int)($input['green_value'] ?? 1)),
            'green_unit'  => ($input['green_unit'] ?? 'business_days'),
            'green_intensity' => max(5, min(100, (int)($input['green_intensity'] ?? 15))),

            // Level thresholds (value + unit + intensity)
            'yellow_value' => max(0, (int)($input['yellow_value'] ?? (int)($input['yellow_days'] ?? 2))),
            'yellow_unit'  => ($input['yellow_unit'] ?? 'business_days'),
            'yellow_intensity' => max(5, min(100, (int)($input['yellow_intensity'] ?? 20))),
            // Level 2 (orange): modern key is orange_*. Legacy level-2 payloads only provided red_days.
            // Do not fall back to modern red_* keys here; those now belong to Level 3.
            'orange_value'    => max(0, (int)($input['orange_value'] ?? (int)($input['red_days'] ?? (int)$defaults['orange_value']))),
            'orange_unit'     => ($input['orange_unit'] ?? $defaults['orange_unit']),
            'orange_intensity' => max(5, min(100, (int)($input['orange_intensity'] ?? (int)$defaults['orange_intensity']))),

            // Level 3 (red): modern key is red_*. Legacy level-3 payloads used deep_red_* / deep_red_days.
            'red_value' => max(0, (int)($input['red_value'] ?? (int)($input['deep_red_value'] ?? (int)($input['deep_red_days'] ?? 6)))),
            'red_unit'  => ($input['red_unit'] ?? ($input['deep_red_unit'] ?? 'business_days')),
            'red_intensity' => max(5, min(100, (int)($input['red_intensity'] ?? (int)($input['deep_red_intensity'] ?? 30)))),

            // Fixed palette (UI no longer exposes color pickers)
            'green_color' => $defaults['green_color'],
            'yellow_color' => $defaults['yellow_color'],
            'orange_color' => $defaults['orange_color'],
            'red_color' => $defaults['red_color'],

        ];

        // Normalize baseline values (defensive; validation already covers the common cases).
        $allowed = ['status_change','last_activity','waiting_since'];
        if (!in_array($data['baseline'], $allowed)) {
            $data['baseline'] = 'status_change';
        }

        $allowedScopes = ['indicator', 'customer', 'conversation'];
        $scopeDefaults = [
            'green_scope' => 'indicator',
            'yellow_scope' => 'indicator',
            'orange_scope' => 'indicator',
            'red_scope' => 'indicator',
        ];
        foreach ($scopeDefaults as $key => $fallback) {
            if (!in_array($data[$key], $allowedScopes, true)) {
                $data[$key] = $fallback;
            }
        }

        return $data;
    }
}
