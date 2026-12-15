<?php

namespace Modules\AdamTicketAgingColors\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Modules\AdamTicketAgingColors\Providers\AdamTicketAgingColorsServiceProvider;

/**
 * Sidebar/chat-list integration contributed by NeptunedGmbH.
 * FreeScout 1.8.255 has no row hook in conv_list. Use a module-owned Blade
 * view only for the verified core template; never rewrite core or generate
 * Blade source at request time. Other versions/templates render normally.
 */
class ConvListAging
{
    const CORE_VIEW_BLOB = '7eada4273ebb367d52572222caceb3df80ae57fc';

    public static function register(AdamTicketAgingColorsServiceProvider $provider): void
    {
        View::composer('conversations.partials.conv_list', function ($view) use ($provider) {
            try {
                if (!Auth::check()) {
                    return;
                }
                $path = $view->getPath();
                $replacement = __DIR__.'/../Resources/views/conversations/conv_list.blade.php';
                $marker = __DIR__.'/../Resources/views/layouts/css_vars.blade.php';
                if (!is_string($path) || !is_readable($path) || !is_readable($replacement) || !is_readable($marker)) {
                    return;
                }
                // Do not replace another module's customized view or an unknown core layout.
                if (realpath($path) !== realpath(resource_path('views/conversations/partials/conv_list.blade.php'))) {
                    return;
                }
                $source = file_get_contents($path);
                if (!is_string($source) || sha1('blob '.strlen($source)."\0".$source) !== self::CORE_VIEW_BLOB) {
                    return;
                }

                $data = $view->getData();
                $conversations = isset($data['conversations']) ? $data['conversations'] : null;
                if (!$conversations || !count($conversations)) {
                    return;
                }

                // Use only models already selected by the authorized core list.
                // No new conversation/folder queries driven by request or channel IDs.
                $user = Auth::user();
                $eligible = [];
                foreach ($conversations as $conversation) {
                    if ($conversation instanceof \App\Conversation && $conversation->isPublished() &&
                        $conversation->isActive() && $user->can('view', $conversation)) {
                        $eligible[] = $conversation;
                    }
                }
                if (!$eligible) {
                    return;
                }
                $provider->preloadConversations($eligible, true);

                $aging = [];
                foreach ($eligible as $conversation) {
                    $cls = $provider->getAgingRowClass($conversation);
                    if ($cls !== '') {
                        $aging[$conversation->id] = [
                            'cls' => $cls,
                            'settings' => MailboxSettings::effectiveSettings((int)$conversation->mailbox_id),
                        ];
                    }
                }
                if (!$aging) {
                    return;
                }

                $view->with('adamtacSidebarAging', $aging);
                $view->setPath($replacement);
            } catch (\Throwable $e) {
                // Optional presentation must never interrupt the core list.
            }
        });
    }
}
