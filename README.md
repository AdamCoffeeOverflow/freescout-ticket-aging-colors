# Ticket Aging Colors (AdamTicketAgingColors)
<img width="192" height="192" alt="module-icon" src="https://github.com/user-attachments/assets/fd6564b1-0788-4115-ad1f-a420a8f278da" />

Author: AdamCoffeeOverflow

<a href="https://www.buymeacoffee.com/AdamOverflow" target="_blank" rel="noopener noreferrer">
  <img
    src="https://img.buymeacoffee.com/button-api/?text=Buy%20me%20coffee!&emoji=%E2%98%95&slug=AdamOverflow&button_colour=FF5F5F&font_colour=ffffff&font_family=Inter&outline_colour=000000&coffee_colour=FFDD00"
    alt="Buy me a coffee"
  />
</a>

FreeScout module that adds a **left-side aging accent bar** on each conversation row in the **ticket list** so you can quickly spot **Active** tickets that have been waiting too long.

![Recording2026-02-10122818-ezgif com-loop-count](https://github.com/user-attachments/assets/f58c38de-805b-40bb-8c71-5402ee73ad7d)


## Development preview: response targets (v2.0.0)

The original three aging baselines remain available. In mailbox settings, choose **Outstanding customer response target** to use first/next response targets instead of legacy aging thresholds. New mode is opt-in; no database migration is needed.

- First response defaults to 240 minutes; next response defaults to 480 minutes; warning defaults to 75% of the target.
- Counts from the oldest published customer message without a later published, non-forward agent message. Customer follow-ups do not reset the clock. Notes and drafts do not satisfy the target.
- Active published email conversations only. Pending and closed tickets are not evaluated; reopening does not erase outstanding history. This is a snapshot, not a historical SLA ledger or a delivery guarantee.
- Select 24/7 or Monday–Friday hours in a named timezone. Optional holidays are local ISO dates. Same-day hours only; no overnight shifts.
- The optional subject badge updates with page/list reloads. The original accent bar and reduced-motion behavior remain available. Semantic urgency colors stay independent of NativeModernTheme; settings and badge shape inherit its optional appearance tokens.

### Verification before release

Run `php tests/response_clock.php` and lint PHP/JS. Then test on the actual FreeScout core and PHP versions: activation/upgrade, admin and restricted mailbox access, same-second threads, notes/drafts/forwards, imports/automated replies, folder/search list refresh, cross-mailbox palettes, business-calendar DST, query plans on MySQL and PostgreSQL, mobile/app and NativeModernTheme on/off. No historical SLA reporting, resolution target, live countdown, dashboard aggregation, or official SLA-specific integration is claimed. No public release until these checks pass.

## What it does

- Applies **only** to tickets in **Active** status.
- Does **not** apply to **Closed** tickets.
- Adds a CSS-driven **accent bar** visible in conversation list, including the mobile conversation list view.
- Lets each mailbox keep the default breathing animation or display a static accent bar.
- Includes English, Russian, and Portuguese (Portugal) translations for the module settings UI.
- Supports **four escalation levels** (New (level 0) / Level 1 / Level 2 / Level 3), each with:
  - Threshold (value + unit)
  - Color (Green, Yellow, Orange, Deep Red)
  - Intensity (0–100) controlling the animated or static bar opacity

 <img width="366" height="505" alt="Screenshot 2026-02-10 122918" src="https://github.com/user-attachments/assets/d02295fc-8df9-495d-9f5d-f546030a9810" />


## Aging baseline (how time is calculated)

Choose one baseline per mailbox:

1. **Last status change (recommended)**  
   Uses the most recent **status changed** line-item on the ticket. If none exists, it falls back to the ticket creation time.

2. **Waiting since**  
   Uses FreeScout’s folder “waiting since” field (when available for the current folder).

Units supported for thresholds: **minutes**, **hours**, **calendar days**, **business days (Mon–Fri)**.

<img width="1565" height="657" alt="Screenshot 2026-02-10 122945" src="https://github.com/user-attachments/assets/0d6e1e48-a955-45a8-a265-435317bdbe1f" />


## Where to configure

Go to: **Mailboxes → (select mailbox) → Settings → Ticket Aging Colors**

Settings are stored per mailbox using FreeScout options with the prefix:
- `adamticketagingcolors.mailbox_settings.{mailbox_id}`

The **Breathing / pulse effect** setting is enabled by default for backward compatibility. Disable it to keep the same color and configured intensity without animation.

## Install
1. Download the **Release** Version for easy install (Do not download via **<> Code link**)
2. Copy the module folder into your FreeScout instance:
   - `Modules/AdamTicketAgingColors`
3. Activate it in **Manage → Modules**.
4. If upgrading from an older version, rebuild FreeScout caches:
   - `php artisan freescout:clear-cache`

FreeScout creates `/public/modules/adamticketagingcolors` as a symlink to the module's `Public` directory. Do not manually copy module assets into the public directory.

## Compatibility

- Built using FreeScout’s module hooks and options conventions.
- No database migrations or schema changes.
- Tested against FreeScout 1.8.x (module.json `requiredAppVersion: 1.8.0`).


### UI Compatibility
- Desktop (`>1000px`): this module keeps the compact aging indicator in FreeScout's **indicator column** (`td.conv-current`) and does not modify `.conv-fader`.
- Responsive/app (`<=1000px`): the module leaves FreeScout's customer-cell sizing and positioning untouched, removes its desktop width constraint from `td.conv-current`, and renders the aging bar on the subject cell containing the `conversations_table.before_subject` marker.
- The same responsive behavior is used for animated, static, and reduced-motion modes, avoiding device-specific breakpoint overrides.


### v1.1.6.1 hotfix compatibility notes
- Hotfix release for the finalized 1.1.6 compatibility/mobile patch set.
- Uses `conversations_table.before_subject` as the stable fallback injection point when a row-class hook is unavailable.
- The JavaScript fallback adds the row classes and marks the real subject cell so mobile CSS can render the bar even when core/theme classes change.
- Escalation thresholds are inclusive: Level 1/2/3 apply once elapsed time is greater than or equal to the configured threshold.

### v1.1.7 compatibility notes

- Adds a per-mailbox switch for disabling the breathing/pulse animation while preserving the solid aging bar.
- Loads versioned CSS and JavaScript from FreeScout's published module URL, avoiding Minify-cache edge cases reported in issue #14.
- Does not read or inline asset files during layout rendering.
- Keeps the documented uppercase module `Public` directory and FreeScout-managed public symlink contract.

### v1.1.10 compatibility notes

- Aligns Ticket Aging Colors with FreeScout's responsive conversation-table breakpoint at `1000px`.
- Limits the module's 5px `conv-current` sizing to desktop layout so the official app and tablet/phone views retain FreeScout's responsive cell geometry.
- Keeps the customer cell untouched while moving the aging indicator to the subject-cell fallback for the full responsive range.

### Missing bars after an update

1. Confirm the module is active in **Manage → Modules**.
2. Confirm `/public/modules/adamticketagingcolors` is a symlink to the module's `Public` directory.
3. Run `php artisan freescout:clear-cache`.
4. Reload the ticket list and confirm the versioned `module.css` and `module.js` URLs return HTTP 200.

## License

Licensed under **AGPL-3.0-only**. See `LICENSE` and `NOTICE`.

### Network use (AGPL §13)

If this module is used on a FreeScout instance that users access over a network (HTTP/HTTPS), you must make the corresponding code for the exact version running on the server available to those users, as required by the AGPL.
