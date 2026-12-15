<?php

namespace Modules\AdamTicketAgingColors\Support;

use Modules\AdamTicketAgingColors\Providers\AdamTicketAgingColorsServiceProvider;

/**
 * FreeScout's open-ticket sidebar and the chat list both render
 * conversations/partials/conv_list, which has no row-class hook.
 * Ajax load and polycast refresh share that view, so one render-time
 * patch covers both. Unrecognized markup keeps the original template.
 */
class ConvListAging
{
    const PATCH_PREFIX = 'adamtac-conv-list-';
    // Bump when the injected markup changes so an old patch is not reused.
    const PATCH_REVISION = '1';

    /** @var AdamTicketAgingColorsServiceProvider|null */
    protected static $provider;

    public static function register(AdamTicketAgingColorsServiceProvider $provider): void
    {
        // The provider is not resolvable from the container: rebuilding it
        // asks for the application argument again. Keep the booted instance.
        self::$provider = $provider;

        \View::composer('conversations.partials.conv_list', function ($view) use ($provider) {
            try {
                $data = $view->getData();
                $conversations = isset($data['conversations']) ? $data['conversations'] : null;
                if ($conversations && count($conversations)) {
                    $provider->preloadConversations($conversations, self::folderIdFromRequest());
                }
                self::usePatchedTemplate($view);
            } catch (\Throwable $e) {
                // The sidebar list must keep rendering if aging data is unavailable.
            }
        });
    }

    public static function rowClass($conversation): string
    {
        try {
            if (!self::$provider) {
                return '';
            }
            return self::$provider->getAgingRowClass($conversation);
        } catch (\Throwable $e) {
            return '';
        }
    }

    public static function marker($conversation): string
    {
        try {
            $cls = self::rowClass($conversation);
            if ($cls === '' || !$conversation || !isset($conversation->mailbox_id)) {
                return '';
            }
            $settings = MailboxSettings::effectiveSettings((int)$conversation->mailbox_id);
            return view(AdamTicketAgingColorsServiceProvider::ALIAS.'::layouts.css_vars', [
                'cls' => $cls,
                'settings' => $settings,
            ])->render();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Folder whose waiting-since field applies to this list.
     * The conv_list ajax posts folder_id. Polycast sends the subscribed
     * channel name conv_list.{id} instead. Null keeps the table lookup.
     *
     * @return int|null
     */
    public static function folderIdFromRequest()
    {
        $request = request();
        $direct = $request->route('folder_id');
        if ($direct === null || $direct === '') {
            $direct = $request->input('folder_id');
        }
        if (is_numeric($direct) && (int)$direct > 0) {
            return (int)$direct;
        }

        $channels = $request->input('channels');
        if (!is_array($channels)) {
            return null;
        }
        $ids = [];
        foreach (array_keys($channels) as $name) {
            if (is_string($name) && preg_match('/^conv_list\.(\d+)$/', $name, $m)) {
                $ids[(int)$m[1]] = true;
            }
        }
        if (count($ids) === 1) {
            return (int)array_keys($ids)[0];
        }

        return null;
    }

    public static function usePatchedTemplate($view): void
    {
        $path = $view->getPath();
        if (!is_string($path) || !is_file($path)) {
            return;
        }
        if (strpos(basename($path), self::PATCH_PREFIX) === 0) {
            return;
        }

        $hash = hash_file('sha256', $path);
        if (!is_string($hash) || $hash === '') {
            return;
        }
        $dir = rtrim(storage_path('framework/views'), '/');
        $name = self::PATCH_PREFIX.self::PATCH_REVISION.'-'.$hash.'.blade.php';
        $target = $dir.'/'.$name;
        if (!is_file($target)) {
            $src = file_get_contents($path);
            if (!is_string($src)) {
                return;
            }
            $patched = self::patchTemplate($src);
            if ($patched === null) {
                return;
            }
            if (!is_dir($dir) || !is_writable($dir)) {
                return;
            }
            $tmp = $target.'.'.getmypid().'.tmp';
            if (file_put_contents($tmp, $patched, LOCK_EX) === false) {
                return;
            }
            if (!@rename($tmp, $target)) {
                @unlink($tmp);
                if (!is_file($target)) {
                    return;
                }
            }
            self::deleteStalePatches($dir, $name);
        }
        $view->setPath($target);
    }

    /**
     * Insert the aging class and palette marker into a chat-item row.
     * Returns null when the template is not the expected conv_list markup.
     *
     * @param string $src
     * @return string|null
     */
    public static function patchTemplate($src)
    {
        if (!is_string($src) || $src === '') {
            return null;
        }
        if (!preg_match('/<li\s+class="chat-item\b/', $src, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $offset = $m[0][1];
        // Blade object access (`$conv->id`) contains `>`. Stop at the first
        // `>` that is not that arrow, which is the end of the opening tag.
        $gt = self::openingTagEnd($src, $offset);
        if ($gt === null) {
            return null;
        }
        $tag = substr($src, $offset, $gt - $offset + 1);
        $count = 0;
        $patchedTag = preg_replace(
            '/(class="chat-item\b[^"]*)(")/',
            '$1 {{ \\Modules\\AdamTicketAgingColors\\Support\\ConvListAging::rowClass($conv) }}$2',
            $tag,
            1,
            $count
        );
        if ($count !== 1 || !is_string($patchedTag)) {
            return null;
        }
        $patchedTag .= "\n".'{!! \\Modules\\AdamTicketAgingColors\\Support\\ConvListAging::marker($conv) !!}';

        return substr($src, 0, $offset).$patchedTag.substr($src, $offset + strlen($tag));
    }

    /**
     * @param string $src
     * @param int $start
     * @return int|null
     */
    protected static function openingTagEnd($src, $start)
    {
        $len = strlen($src);
        $i = $start;
        while ($i < $len) {
            $gt = strpos($src, '>', $i);
            if ($gt === false) {
                return null;
            }
            if ($gt === 0 || $src[$gt - 1] !== '-') {
                return $gt;
            }
            $i = $gt + 1;
        }

        return null;
    }

    protected static function deleteStalePatches($dir, $keep): void
    {
        $matches = glob($dir.'/'.self::PATCH_PREFIX.'*.blade.php');
        if (!is_array($matches)) {
            return;
        }
        foreach ($matches as $file) {
            if (basename($file) !== $keep) {
                @unlink($file);
            }
        }
    }
}
