<?php

namespace Modules\AdamTicketAgingColors\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\AdamTicketAgingColors\Support\MailboxSettings;
use App\Thread;
use App\Conversation;
use Modules\AdamTicketAgingColors\Support\ResponseClock;
use Carbon\Carbon;

// Module alias constant (FreeScout best practice)
if (!defined('ADAMTICKETAGINGCOLORS_MODULE')) {
    define('ADAMTICKETAGINGCOLORS_MODULE', 'adamticketagingcolors');
}

class AdamTicketAgingColorsServiceProvider extends ServiceProvider
{
    const ALIAS = ADAMTICKETAGINGCOLORS_MODULE;
    const VERSION = '2.0.0';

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

    protected function getAgingRowClass($conversation): string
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
            if (!$mailboxId || !Auth::check() || !Auth::user()->hasAccessToMailbox($mailboxId)) {
                return '';
            }

            $settingsCache = $request->attributes->get('adamtac_mailbox_settings_cache', []);
            if (!isset($settingsCache[$mailboxId])) {
                $settingsCache[$mailboxId] = MailboxSettings::getMergedForMailbox($mailboxId);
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

            $baseline = $settings['baseline'] ?? 'status_change';
            if ($baseline === 'response_sla') {
                $snapshots = $request->attributes->get('adamtac_response_snapshots', []);
                $snapshot = $snapshots[(int)$conversation->id] ?? null;
                return $snapshot ? 'adamtac-row adamtac-'.$snapshot['level'].$pulseClass : '';
            }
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
            if (!$from || $from->gt($now)) {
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
                return 'adamtac-row adamtac-red'.$pulseClass;
            }
            if ($l2v > 0 && $elapsedForUnit($l2u) >= $l2v) {
                return 'adamtac-row adamtac-orange'.$pulseClass;
            }
            if ($l1v > 0 && $elapsedForUnit($l1u) >= $l1v) {
                return 'adamtac-row adamtac-yellow'.$pulseClass;
            }
            if ($l0v > 0 && $elapsedForUnit($l0u) <= $l0v) {
                return 'adamtac-row adamtac-green'.$pulseClass;
            }
        } catch (\Throwable $e) {
            // The ticket table should never break because of the visual indicator.
        }

        return '';
    }

    /**
     * Batch-read only the authorized visible email conversations.
     * A later customer follow-up never resets the oldest unanswered message.
     * Published agent message records are evidence of a recorded response,
     * not evidence of SMTP delivery.
     */
    protected function preloadResponseSnapshots($conversations, array $settings_by_mailbox)
    {
        $ids = [];
        $mailboxes = [];
        foreach ($conversations as $conversation) {
            $mailbox_id = (int)$conversation->mailbox_id;
            $settings = $settings_by_mailbox[$mailbox_id] ?? [];
            if (!empty($settings['enabled']) && ($settings['baseline'] ?? '') === 'response_sla'
                && (int)$conversation->type === Conversation::TYPE_EMAIL
                && (int)$conversation->state === Conversation::STATE_PUBLISHED
                && $conversation->isActive()) {
                $id = (int)$conversation->id;
                $ids[] = $id;
                $mailboxes[$id] = $mailbox_id;
            }
        }
        $request = request();
        $snapshots = $request->attributes->get('adamtac_response_snapshots', []);
        foreach ($conversations as $conversation) {
            unset($snapshots[(int)$conversation->id]);
        }
        $request->attributes->set('adamtac_response_snapshots', $snapshots);
        if (!$ids) {
            return;
        }

        $now = $request->attributes->get('adamtac_now', Carbon::now());
        $request->attributes->set('adamtac_now', $now);
        $agent = function ($query, $alias) use ($now) {
            $query->where($alias.'.type', Thread::TYPE_MESSAGE)
                ->where($alias.'.state', Thread::STATE_PUBLISHED)
                ->whereNotNull($alias.'.created_by_user_id')
                ->where($alias.'.created_at', '<=', $now)
                ->where(function ($q) use ($alias) {
                    $q->whereNull($alias.'.subtype')->orWhere($alias.'.subtype', '<>', Thread::SUBTYPE_FORWARD);
                });
        };

        try {
            foreach (array_chunk(array_unique($ids), 200) as $batch) {
                $waiting = DB::table('threads as c')
                    ->select('c.conversation_id', DB::raw('MIN(c.created_at) as waiting_at'))
                    ->whereIn('c.conversation_id', $batch)
                    ->where('c.type', Thread::TYPE_CUSTOMER)
                    ->where('c.state', Thread::STATE_PUBLISHED)
                    ->where('c.created_at', '<=', $now)
                    ->whereNotExists(function ($q) use ($agent) {
                        $q->select(DB::raw('1'))->from('threads as a')
                            ->whereRaw('a.conversation_id = c.conversation_id')
                            ->whereRaw('(a.created_at > c.created_at OR (a.created_at = c.created_at AND a.id > c.id))');
                        $agent($q, 'a');
                    })
                    ->groupBy('c.conversation_id')->get();

                $previous = DB::table('threads as a')->whereIn('a.conversation_id', $batch);
                $agent($previous, 'a');
                $responded = $previous->select('a.conversation_id')->distinct()->pluck('a.conversation_id')->all();
                $responded = array_fill_keys($responded, true);

                foreach ($waiting as $row) {
                    $id = (int)$row->conversation_id;
                    $settings = $settings_by_mailbox[$mailboxes[$id]];
                    $snapshot = ResponseClock::snapshot(
                        Carbon::parse($row->waiting_at),
                        $now,
                        !isset($responded[$id]),
                        $settings
                    );
                    if ($snapshot) {
                        $snapshot['badge'] = $settings['response_badge'];
                        $snapshots[$id] = $snapshot;
                    }
                }
            }
            $request->attributes->set('adamtac_response_snapshots', $snapshots);
        } catch (\Throwable $e) {
            // Optional UI must not break the mailbox. Never log SQL bindings or thread content.
            \Log::warning('Ticket Aging Colors: response snapshot unavailable', ['exception_class' => get_class($e)]);
        }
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
            if (!$conversations || !count($conversations)) {
                return $conversations;
            }

            // Fast exit: if none of the mailboxes on this page has the module enabled,
            // skip any additional DB work.
            $mailboxIds = [];
            if (!Auth::check()) {
                return $conversations;
            }
            foreach ($conversations as $c) {
                if (!isset($c->mailbox_id)) {
                    continue;
                }
                if (Auth::user()->hasAccessToMailbox((int)$c->mailbox_id)) {
                    $mailboxIds[(int)$c->mailbox_id] = true;
                }
            }

            $settings_by_mailbox = [];
            $anyEnabled = false;
            $needsStatusChangeBaseline = false;
            $needsWaitingSinceBaseline = false;
            foreach (array_keys($mailboxIds) as $mid) {
                try {
                    $s = MailboxSettings::getMergedForMailbox((int)$mid);
                    $settings_by_mailbox[$mid] = $s;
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

            request()->attributes->set('adamtac_mailbox_settings_cache', $settings_by_mailbox);
            $this->preloadResponseSnapshots($conversations, $settings_by_mailbox);

            // Collect conversation IDs
            $ids = [];
            foreach ($conversations as $c) {
                if (isset($settings_by_mailbox[(int)$c->mailbox_id])) {
                    $ids[] = (int)$c->id;
                }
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
            $folderId = request()->route('folder_id') ?? request()->get('folder_id') ?? request()->input('folder_id');
            if ($needsWaitingSinceBaseline && $folderId) {
                try {
                    $folder = \App\Folder::find((int)$folderId);
                    if ($folder && Auth::user()->hasAccessToMailbox((int)$folder->mailbox_id)) {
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

            echo '<span class="adamtac-row-marker" data-adamtac-class="'.e($cls).'" aria-hidden="true"></span>';
            $snapshots = request()->attributes->get('adamtac_response_snapshots', []);
            $snapshot = $snapshots[(int)$conversation->id] ?? null;
            if ($snapshot && $snapshot['badge']) {
                $target = $snapshot['first'] ? __('First response') : __('Next response');
                $label = $snapshot['remaining'] === 0 ? __('Overdue') : __(':minutes min left', ['minutes' => $snapshot['remaining']]);
                echo '<span class="adamtac-response-badge adamtac-response-'.$snapshot['level'].'" title="'.e($target.': '.$label).'">'.e($label).'</span> ';
            }
        }, 10, 1);

        // Expose settings to the layout so CSS variables can be set per mailbox view.
        \Eventy::addAction('layout.body_bottom', function() {
            // We set CSS vars per mailbox on pages that have mailbox_id in body attrs.
            // This is lightweight; actual values are read from options when needed.
            echo view(self::ALIAS.'::layouts/css_vars')->render();
        }, 10, 1);
    }
}
