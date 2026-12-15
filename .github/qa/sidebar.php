<?php
namespace App {
    class Conversation {
        const CONV_LIST_SIZE = 20;
        public $id, $mailbox_id, $last_reply_at = '2026-12-14 08:00:00', $updated_at = '2026-12-14 08:00:00', $created_at = '2026-12-14 08:00:00';
        public $preview = '<script>unsafe</script>', $customer = null, $user_id = 1;
        public $active = true, $published = true, $allowed = true;
        public function __construct($id, $mailbox) { $this->id = $id; $this->mailbox_id = $mailbox; }
        public function isActive() { return $this->active; }
        public function isPublished() { return $this->published; }
        public function getAttribute($key) { return $this->$key ?? null; }
        public function url($a, $b, $c) { return '/conversation/'.$this->id; }
        public function getSubject() { return 'Fixture & ticket'; }
        public function getChannelName() { return 'Chat'; }
    }
    class User {
        public static function dateFormat($value) { return $value; }
        public static function dateDiffForHumans($value) { return 'Today'; }
    }
}
namespace {
    require 'core/vendor/autoload.php';
    class Config { public static function get($key, $default) { return $default; } }
    class Option {
        public static $data = [];
        public static function get($key) { return self::$data[$key] ?? null; }
        public static function set($key, $value) { self::$data[$key] = $value; }
    }
    $app = new \Illuminate\Foundation\Application(realpath('core'));
    \Illuminate\Support\Facades\Facade::setFacadeApplication($app);
    $app->instance('request', \Illuminate\Http\Request::create('/polycast/receive', 'POST', ['channels'=>['conv_list.4'=>[], 'conv_list.7'=>[]]]));
    $app->instance('translator', new class {
        public function getFromJson($key, $replace = [], $locale = null) { return $key; }
        public function get($key, $replace = [], $locale = null) { return $key; }
    });
    $auth = new class {
        public $loggedIn = true;
        public function check() { return $this->loggedIn; }
        public function user() { return $this; }
        public function can($action, $conv) { return $action === 'view' && $conv->allowed; }
    };
    \Illuminate\Support\Facades\Auth::swap($auth);
    $files = new \Illuminate\Filesystem\Filesystem();
    $cache = sys_get_temp_dir().'/adamtac-'.getmypid();
    mkdir($cache);
    $compiler = new \Illuminate\View\Compilers\BladeCompiler($files, $cache);
    $resolver = new \Illuminate\View\Engines\EngineResolver();
    $resolver->register('blade', function () use ($compiler) { return new \Illuminate\View\Engines\CompilerEngine($compiler); });
    $finder = new \Illuminate\View\FileViewFinder($files, [resource_path('views')]);
    $factory = new \Illuminate\View\Factory($resolver, $finder, new \Illuminate\Events\Dispatcher($app));
    $factory->setContainer($app);
    $factory->addNamespace('adamticketagingcolors', realpath('Resources/views'));
    \Illuminate\Support\Facades\View::swap($factory);
    require 'Support/MailboxSettings.php';
    require 'Support/ConvListAging.php';
    require 'Providers/AdamTicketAgingColorsServiceProvider.php';
    $provider = new \Modules\AdamTicketAgingColors\Providers\AdamTicketAgingColorsServiceProvider($app);
    \Modules\AdamTicketAgingColors\Support\ConvListAging::register($provider);
    \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-12-14 12:00:00'));
    $s = \Modules\AdamTicketAgingColors\Support\MailboxSettings::class;
    $base = ['baseline'=>'waiting_since','yellow_unit'=>'hours','yellow_value'=>2,'orange_unit'=>'hours','orange_value'=>5,'red_unit'=>'hours','red_value'=>8,'green_unit'=>'hours','green_value'=>1];
    $s::saveMailboxSettings(10, array_merge($base, ['yellow_intensity'=>35, 'yellow_color'=>'#123456', 'pulse_enabled'=>false]));
    $s::saveMailboxSettings(20, array_merge($base, ['yellow_intensity'=>85, 'yellow_color'=>'#987654']));
    $s::saveMailboxSettings(30, array_merge($base, ['enabled'=>false]));
    function check($ok, $msg) { if (!$ok) throw new \RuntimeException($msg); echo "PASS ".$msg.PHP_EOL; }
    $rows = [];
    foreach ([10,20,10,10,30,10] as $i => $mailbox) $rows[] = new \App\Conversation($i+1, $mailbox);
    $rows[2]->active = false; $rows[3]->published = false; $rows[5]->allowed = false;
    $data = ['conversations'=>$rows, 'current_conversation_id'=>1, 'list_size'=>6];
    $path = resource_path('views/conversations/partials/conv_list.blade.php');
    $src = file_get_contents($path);
    check(sha1('blob '.strlen($src)."\0".$src) === \Modules\AdamTicketAgingColors\Support\ConvListAging::CORE_VIEW_BLOB, 'official partial hash');
    $render = function ($data) use ($factory) { return $factory->make('conversations/partials/conv_list', $data)->render(); };
    $html = $render($data);
    check(substr_count($html, 'data-adamtac-class=') === 2, 'only authorized published active enabled rows receive markers');
    check(strpos($html, 'data-adamtac-yellow-intensity="35"') !== false && strpos($html, 'data-adamtac-yellow-intensity="85"') !== false, 'mixed palettes and intensities');
    check(preg_match('/class="chat-item\s+active\b/', $html), 'native selected row retained');
    check(strpos($html, 'adamtac-no-pulse') !== false && strpos($html, '&lt;script&gt;unsafe&lt;/script&gt;') !== false, 'pulse off and escaped previews');
    check($rows[0]->adamtac_waiting_since_field === 'last_reply_at' && $provider->getAgingRowClass($rows[0]) === 'adamtac-row adamtac-yellow adamtac-no-pulse', 'waiting baseline does not infer folder');
    file_put_contents(getenv('RUNNER_TEMP').'/adamtac-sidebar.html', $html);
    $data['chat_mode'] = true; $data['list_size'] = 2;
    $chat = $render($data);
    check(substr_count($chat, 'data-adamtac-class=') === 2 && strpos($chat, 'chat-tags') !== false && strpos($chat, 'chats-load-more') !== false, 'chat list and pagination retained');
    $auth->loggedIn = false;
    check(strpos($render($data), 'data-adamtac-class=') === false, 'guest core fallback');
    $auth->loggedIn = true;
    try {
        file_put_contents($path, $src."\n{{-- changed fixture --}}\n");
        check(strpos($render($data), 'data-adamtac-class=') === false, 'unknown template core fallback');
    } finally { file_put_contents($path, $src); }
    check(strpos($render($data), 'data-adamtac-class=') !== false, 'subsequent render');
    $files->deleteDirectory($cache);
}
