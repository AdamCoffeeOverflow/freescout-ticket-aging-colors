<?php

namespace Modules\AdamTicketAgingColors\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\AdamTicketAgingColors\Support\ConvListAging;
use Modules\AdamTicketAgingColors\Support\MailboxSettings;
use App\Thread;
use Carbon\Carbon;

// Module alias constant (FreeScout best practice)
if (!defined('ADAMTICKETAGINGCOLORS_MODULE')) {
    define('ADAMTICKETAGINGCOLORS_MODULE', 'adamticketagingcolors');
}

class AdamTicketAgingColorsServiceProvider extends ServiceProvider
{
    const ALIAS = ADAMTICKETAGINGCOLORS_MODULE;
    const VERSION = '1.2.2';

    public function boot()
    {
        $this->registerConfig();
        $this->registerViews();
        $this->registerTranslations();
        $this->registerRoutes();
        $this->registerAssets();
        $this->registerHooks();
    }

    public function register()
    {
        // No bindings required.
    }

    protected function registerConfig(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', self::ALIAS);
    }

    protected function registerViews(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', self::ALIAS);
    }

    protected function registerTranslations(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', self::ALIAS);
    }

    protected function registerRoutes(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
    }

    /**
     * Register versioned public assets directly.
     *
     * Some supported installations do not rebuild the Minify bundle after a
     * third-party module update. Direct self-hosted URLs keep the normal
     * FreeScout Public-directory symlink contract while avoiding request-time
     * file reads or duplicated inline CSS/JavaScript fallbacks.
     */
    protected function registerAssets(): void
    {
        \Eventy::addAction('layout.head', function() {
            echo '<link rel="stylesheet" href="'.e($this->publicAssetUrl('css/module.css')).'">';
        }, 20);

        // layout.body_bottom is rendered before FreeScout's core script bundle.
        // `defer` ensures jQuery is available when this module initializes.
        \Eventy::addAction('layout.body_bottom', function() {
            echo '<script defer src="'.e($this->publicAssetUrl('js/module.js')).'"></script>';
        }, 20);
    }

    protected function publicAssetUrl(string $path): string
    {
        $base = rtrim(\Module::getPublicPath(self::ALIAS), '/');
        $url = asset($base.'/'.ltrim($path, '/'));

        return $url.'?v='.rawurlencode(self::VERSION);
    }

    public function getAgingRowClass($conversation): string
    {
        try {
            // Keep caches request-scoped to avoid cross-request data retention under long-lived workers.
            $request = request();
            $now = $request->attributes->get('adamtac_now');
            if (!$now) {
                $now = Carbon::now();
                $request->attributes->set('adamtac_now', $now);
            }

            // Only apply to Active tickets. Deleted/closed/spam/pending rows are intentionally ignored.
            if (!$conversation || !method_exists($conversation, 'isActive') || !$conversation->isActive()) {
                return '';
            }

            $mailboxId = (int)$conversation->mailbox_id;
            if (!$mailboxId) {
                return '';
            }

            $settingsCache = $request->attributes->get('adamtac_mailbox_settings_cache', []);
            if (!isset($settingsCache[$mailboxId])) {
                $settingsCache[$mailboxId] = MailboxSettings::effectiveSettings($mailboxId);
                $request->attributes->set('adamtac_mailbox_settings_cache', $settingsCache);
            }
            $settings = $settingsCache[$mailboxId];

            if (empty($settings['enabled'])) {
                return '';
            }

            // Existing mailboxes default to the animated behavior. When the
            // mailbox setting is disabled, CSS keeps the same bar and opacity
            // but renders it as a static indicator.
            $pulseClass = empty($settings['pulse_enabled']) ? ' adamtac-no-pulse' : '';
            $scopeClassFor = function (string $level) use ($settings): string {
                $scope = (string)($settings[$level.'_scope'] ?? 'indicator');
                if ($scope === 'customer') {
                    return ' adamtac-hl-customer';
                }
                if ($scope === 'conversation') {
                    return ' adamtac-hl-customer adamtac-hl-subject';
                }
                return '';
            };

            $baseline = $settings['baseline'] ?? 'status_change';
            $from = null;

            if ($baseline === 'status_change') {
                $from = $conversation->adamtac_last_status_changed_at ?? null;
                if (!$from) {
                    // If no status-change line item exists, fall back to created_at.
                    $from = $conversation->created_at;
                }
            } elseif ($baseline === 'waiting_since') {
                $field = $conversation->adamtac_waiting_since_field ?? null;
                if (!is_string($field) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $field)) {
                    // Defensive: invalid attribute key should never be used for dynamic access.
                    return '';
                }

                // Prefer Eloquent's attribute API to avoid magic-property surprises.
                if (method_exists($conversation, 'getAttribute')) {
                    $from = $conversation->getAttribute($field) ?: $conversation->updated_at;
                } else {
                    $from = $conversation->$field ?: $conversation->updated_at;
                }
            } else {
                // last_activity (legacy option)
                $from = $conversation->updated_at;
            }

            if ($from && !($from instanceof Carbon)) {
                $from = Carbon::parse($from);
            }
            if (!$from) {
                return '';
            }

            // Determine elapsed time in a given unit.
            $elapsedCache = [];
            $elapsedForUnit = function(string $unit) use ($from, $now, &$elapsedCache): int {
                if (isset($elapsedCache[$unit])) {
                    return $elapsedCache[$unit];
                }

                switch ($unit) {
                    case 'minutes':
                        $elapsedCache[$unit] = $from->diffInMinutes($now);
                        break;
                    case 'hours':
                        $elapsedCache[$unit] = $from->diffInHours($now);
                        break;
                    case 'calendar_days':
                        $elapsedCache[$unit] = $from->diffInDays($now);
                        break;
                    case 'business_days':
                    default:
                        $elapsedCache[$unit] = MailboxSettings::businessDaysBetween($from, $now);
                        break;
                }

                return $elapsedCache[$unit];
            };

            $l0v = (int)($settings['green_value'] ?? 1);
            $l0u = (string)($settings['green_unit'] ?? 'business_days');
            $l1v = (int)($settings['yellow_value'] ?? 2);
            $l1u = (string)($settings['yellow_unit'] ?? 'business_days');
            $l2v = (int)($settings['orange_value'] ?? 4);
            $l2u = (string)($settings['orange_unit'] ?? 'business_days');
            $l3v = (int)($settings['red_value'] ?? 6);
            $l3u = (string)($settings['red_unit'] ?? 'business_days');

            if ($l3v > 0 && $elapsedForUnit($l3u) >= $l3v) {
                return 'adamtac-row adamtac-red'.$pulseClass.$scopeClassFor('red');
            }
            if ($l2v > 0 && $elapsedForUnit($l2u) >= $l2v) {
                return 'adamtac-row adamtac-orange'.$pulseClass.$scopeClassFor('orange');
            }
            if ($l1v > 0 && $elapsedForUnit($l1u) >= $l1v) {
                return 'adamtac-row adamtac-yellow'.$pulseClass.$scopeClassFor('yellow');
            }
            if ($l0v > 0 && $elapsedForUnit($l0u) <= $l0v) {
                return 'adamtac-row adamtac-green'.$pulseClass.$scopeClassFor('green');
            }
        } catch (\Throwable $e) {
            // The ticket table should never break because of the visual indicator.
        }

        return '';
    }

    protected function registerHooks(): void
    {
        // Add a mailbox left menu entry (separate page like other mailbox settings).
        \Eventy::addAction('mailboxes.settings.menu', function($mailbox) {
            // Permission check: mimic core menu behavior
            if (!Auth::check() || !Auth::user()->can('update', $mailbox)) {
                return;
            }
            echo view(self::ALIAS.'::mailboxes/menu_item', ['mailbox' => $mailbox])->render();
        });

        // Preload data for conversations table.
        // Priority 30: run after most modules (ex: CustomFields) so we don't lose preloaded props.
        \Eventy::addFilter('conversations_table.preload_table_data', function($conversations) {
            return $this->preloadConversations($conversations);
        }, 30, 1);

        // Newer FreeScout builds expose a row-class hook directly inside the <tr class="..."> attribute.
        // Keep using it when present because it is the cleanest path and needs no JavaScript.
        \Eventy::addAction('conversations_table.row_class', function($conversation) {
            $cls = $this->getAgingRowClass($conversation);

            // IMPORTANT: this hook is an *Action* used inside the <tr class="..."> attribute.
            // Actions must echo output (return values are ignored).
            if ($cls) {
                echo ' '.$cls.' ';
            }
        }, 10, 1);

        // Compatibility fallback for released FreeScout builds where conversations_table.row_class
        // is not available. This older hook exists in the table markup; JS reads this marker and
        // applies the same row classes to the closest <tr>.
        \Eventy::addAction('conversations_table.before_subject', function($conversation) {
            $cls = $this->getAgingRowClass($conversation);
            if (!$cls) {
                return;
            }

            $settings = MailboxSettings::effectiveSettings((int)$conversation->mailbox_id);
            echo view(self::ALIAS.'::layouts/css_vars', ['cls' => $cls, 'settings' => $settings])->render();
        }, 10, 1);

        // The open-ticket sidebar and the chat list share conv_list and have no row hook.
        ConvListAging::register($this);
    }

    /**
     * Attach the timestamps the aging class needs.
     * Published active sidebar rows use the native last_reply_at baseline.
     * The main table retains its folder-specific lookup.
     */
    public function preloadConversations($conversations, $sidebar = false)
    {
        if (!$conversations || !count($conversations)) {
            return $conversations;
        }

        // Fast exit: if none of the mailboxes on this page has the module enabled,
        // skip any additional DB work.
        $mailboxIds = [];
        foreach ($conversations as $c) {
            if (!isset($c->mailbox_id)) {
                continue;
            }
            $mailboxIds[(int)$c->mailbox_id] = true;
        }

        $anyEnabled = false;
        $needsStatusChangeBaseline = false;
        $needsWaitingSinceBaseline = false;
        foreach (array_keys($mailboxIds) as $mid) {
            try {
                $s = MailboxSettings::effectiveSettings((int)$mid);
                if (!empty($s['enabled'])) {
                    $anyEnabled = true;
                    $baseline = $s['baseline'] ?? 'status_change';
                    if ($baseline === 'status_change') {
                        $needsStatusChangeBaseline = true;
                    }
                    if ($baseline === 'waiting_since') {
                        $needsWaitingSinceBaseline = true;
                    }
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }
        if (!$anyEnabled) {
            return $conversations;
        }

        // Collect conversation IDs
        $ids = [];
        foreach ($conversations as $c) {
            $ids[] = $c->id;
        }

        $map = [];
        if ($needsStatusChangeBaseline) {
            // Last status change timestamp per conversation (max lineitem status_changed)
            $rows = DB::table('threads')
                ->select('conversation_id', DB::raw('MAX(created_at) as last_status_changed_at'))
                ->whereIn('conversation_id', $ids)
                ->where('type', Thread::TYPE_LINEITEM)
                ->where('action_type', Thread::ACTION_TYPE_STATUS_CHANGED)
                ->groupBy('conversation_id')
                ->get();

            foreach ($rows as $r) {
                $map[(int)$r->conversation_id] = $r->last_status_changed_at;
            }
        }

        // Waiting-since field for this folder (if any).
        $waitingSinceField = null;
        $folderId = $sidebar ? null : (request()->route('folder_id') ?? request()->get('folder_id') ?? request()->input('folder_id'));
        if ($needsWaitingSinceBaseline && ($sidebar || MailboxSettings::isGlobalMailboxRequest())) {
            // Published active sidebar rows and global active folders use last_reply_at.
            // Do not infer a folder from a polycast subscription or chat request.
            $waitingSinceField = 'last_reply_at';
        } elseif ($needsWaitingSinceBaseline && $folderId && count($mailboxIds) === 1) {
            try {
                $folder = \App\Folder::where('mailbox_id', (int)array_keys($mailboxIds)[0])->find((int)$folderId);
                if ($folder && Auth::check() && Auth::user()->can('view', $folder)) {
                    $waitingSinceField = $folder->getWaitingSinceField();
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }
        if ($waitingSinceField && !is_string($waitingSinceField)) {
            $waitingSinceField = null;
        }
        if ($waitingSinceField && !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $waitingSinceField)) {
            $waitingSinceField = null;
        }

        foreach ($conversations as $c) {
            $c->adamtac_last_status_changed_at = $map[$c->id] ?? null;
            $c->adamtac_waiting_since_field = $waitingSinceField; // same for all in folder view
        }

        return $conversations;
    }
}
