<?php
require __DIR__.'/../Support/ResponseClock.php';

use Modules\AdamTicketAgingColors\Support\ResponseClock;

function check($expected, $actual, $label)
{
    if ($expected !== $actual) {
        fwrite(STDERR, $label.': expected '.var_export($expected, true).', got '.var_export($actual, true).PHP_EOL);
        exit(1);
    }
}
function snap($from, $now, $settings, $first = true)
{
    return ResponseClock::snapshot(new DateTimeImmutable($from), new DateTimeImmutable($now), $first, $settings);
}
$s = array_merge(ResponseClock::defaults(), ['response_first' => 60, 'response_next' => 120]);
check('green', snap('2026-12-01T09:00:00Z', '2026-12-01T09:44:59Z', $s)['level'], 'Before warning');
check('orange', snap('2026-12-01T09:00:00Z', '2026-12-01T09:45:00Z', $s)['level'], 'Warning inclusive');
check('red', snap('2026-12-01T09:00:00Z', '2026-12-01T10:00:00Z', $s)['level'], 'Deadline inclusive');
check(60, snap('2026-12-01T09:00:00Z', '2026-12-01T10:00:00Z', $s, false)['remaining'], 'Next response');
check(null, snap('2026-12-01T10:00:00Z', '2026-12-01T09:00:00Z', $s), 'Future customer reply');
$b = array_merge($s, ['response_clock' => 'business', 'response_timezone' => 'America/Toronto', 'response_holidays' => '2026-12-07']);
check(30, snap('2026-12-04T16:30:00-05:00', '2026-12-08T09:00:00-05:00', $b)['remaining'], 'Weekend and holiday');
check('red', snap('2026-12-04T16:30:00-05:00', '2026-12-08T09:30:00-05:00', $b)['level'], 'Holiday deadline');
$b['response_holidays'] = '';
check('red', snap('2026-03-06T16:30:00-05:00', '2026-03-09T09:30:00-04:00', $b)['level'], 'DST weekend');
$b['response_holidays'] = '2026-02-30';
check(null, snap('2026-12-04T16:30:00-05:00', '2026-12-08T09:00:00-05:00', $b), 'Invalid calendar');
echo "Response clock checks passed\n";
