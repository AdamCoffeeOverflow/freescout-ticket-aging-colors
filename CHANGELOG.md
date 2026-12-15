# Changelog

## 1.2.2 - 2026-12-14

### Fixed

- Show the aging bar in FreeScout's open-ticket sidebar and chat list. Those lists render `conversations/partials/conv_list`, which has no row-class hook. The same level, intensity and pulse as the conversation table are applied to published active sidebar/chat rows (thanks to NeptunedGmbH, #34).
- Guard the replacement against the exact official FreeScout 1.8.255 template, retain the selected-row indicator and reduced-motion behavior, and avoid request-time template generation or folder inference.

## 1.2.1 - 2026-12-13

### Fixed

- Keep the legacy layout view safe when called without conversation row data during module upgrades.
- Remove the separate Manage menu entry. Global Mailbox configuration is linked from the existing Ticket Aging Colors mailbox settings for administrators when Global Mailbox is active.

## 1.2.0 - 2026-12-13

- Add admin-only Global Mailbox profile with inherit/custom modes.
- Apply individual row palette and intensity in mixed-mailbox tables.
- Avoid interpreting synthetic Global Mailbox folder IDs as real folders.
- Paid-module integration still requires live installation testing.

## 1.1.14 - 2026-12-13

### Fixed

- Reuses FreeScout 1.8.255's existing active-row indicator for configured aging colors, intensity and pulse settings.
- Preserves the older layout and mobile marker, with native theme surfaces for optional column highlights.

## 1.1.13 - 2026-12-13

### Added

- Optional per-level customer and conversation column highlighting, with indicator-only defaults for existing and new mailboxes.
- German translations for settings, highlight options and save confirmation.

### Fixed

- Added a static CSS tint fallback for browsers without color-mix support.
- Column highlighting is confined to desktop layouts; the existing responsive indicator remains unchanged.

## 1.1.12 - 2026-09-10

### Fixed

- Removes every responsive override of FreeScout conversation cells and links.
- Removes the broad inherited-background override from non-indicator cells.
- Renders the responsive aging bar only on the module-owned `adamtac-row-marker` already injected inside the subject link.
- Keeps the desktop bar limited to FreeScout's dedicated `conv-current` indicator cell.

## 1.1.11 - TEST BUILD

### Fixed

- Removed the responsive table-cell positioning fallback that could cover FreeScout's absolutely positioned customer name in mobile/app layouts.
- Anchored the responsive aging indicator inside the existing subject link instead of modifying `td.conv-subject` geometry.
- Removed the JavaScript `adamtac-subject-cell` fallback; the marker now only applies aging row classes on older compatible FreeScout layouts.

## 1.1.10 - 2026-09-10

### Fixed

- Fixed the responsive conversation-table CSS conflict identified from issue #21, targeting the official iOS app portrait report and tablet-width views without changing FreeScout core.
- Scoped the 5px `conv-current` sizing to desktop table layout only so Ticket Aging Colors no longer overrides FreeScout's responsive 100%-width cell geometry.
- Aligned the subject-cell aging-bar fallback with FreeScout's `1000px` conversation-table breakpoint instead of switching only below `767px`.
- Kept the customer cell untouched while preserving animated, static, and reduced-motion aging indicators throughout the responsive range.

## 1.1.9 - 2026-09-09

### Added

- Added Portuguese (Portugal) (`pt-PT`) translations for the module settings UI and confirmation message, following the contribution in issue #23.

## 1.1.8 - 2026-09-09

### Fixed

- Fixed the reported FreeScout mobile/app conversation overview issue where enabling Ticket Aging Colors could hide the customer name.
- Removed positional `td:first-child` aging-bar fallbacks and now target FreeScout's explicit `conv-current` indicator cell. The existing `conversations_table.before_subject` marker remains the compatibility path for layouts that need the subject-cell mobile bar.
- Source-verified the conversation-table hooks and markup against FreeScout 1.8.0, 1.8.238, and 1.8.239.

## 1.1.7 - 2026-07-20

### Added

- Per-mailbox setting to disable the accent bar breathing/pulse animation while keeping a static bar at the configured intensity.
- English and Russian translations for the module settings UI and confirmation message.

### Fixed

- Load versioned module CSS and JavaScript directly from FreeScout's published module asset URL to avoid stale or missing Minify-bundle injection on affected Linux installations.

### Improved

- Reuse the active row color variables for static mode instead of duplicating four color-specific override blocks.
- Apply the animation phase delay after the animation shorthand so dynamically inserted companion rows remain synchronized.
