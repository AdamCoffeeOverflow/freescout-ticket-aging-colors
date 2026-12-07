<?php

namespace Modules\AdamTicketAgingColors\Support;

/**
 * Snapshot of an outstanding response target, not a delivery or historical SLA ledger.
 * All calculations use elapsed seconds, not wall-clock subtraction.
 */
class ResponseClock
{
    public static function defaults()
    {
        return [
            'response_first' => 240,
            'response_next' => 480,
            'response_warning' => 75,
            'response_clock' => 'always',
            'response_timezone' => 'UTC',
            'response_start' => '09:00',
            'response_end' => '17:00',
            'response_holidays' => '',
            'response_badge' => true,
        ];
    }

    public static function holidays($value)
    {
        if (!is_string($value) || strlen($value) > 5000) {
            return null;
        }
        $dates = preg_split('/[\s,]+/', trim($value), -1, PREG_SPLIT_NO_EMPTY);
        if (count($dates) > 366) {
            return null;
        }
        $result = [];
        foreach ($dates as $date) {
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
                || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
                return null;
            }
            $result[$date] = true;
        }
        return $result;
    }

    public static function validCalendar(array $settings)
    {
        return in_array($settings['response_timezone'], \DateTimeZone::listIdentifiers(), true)
            && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $settings['response_start'])
            && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $settings['response_end'])
            && strcmp($settings['response_start'], $settings['response_end']) < 0
            && self::holidays($settings['response_holidays']) !== null;
    }

    public static function normalize(array $settings)
    {
        $defaults = self::defaults();
        $values = array_merge($defaults, array_intersect_key($settings, $defaults));
        foreach (['response_first', 'response_next'] as $key) {
            $values[$key] = max(1, min(43200, (int)$values[$key]));
        }
        $values['response_warning'] = max(1, min(99, (int)$values['response_warning']));
        $values['response_badge'] = filter_var($values['response_badge'], FILTER_VALIDATE_BOOLEAN);
        foreach (['response_timezone', 'response_start', 'response_end', 'response_holidays'] as $key) {
            if (!is_string($values[$key])) {
                $values[$key] = $defaults[$key];
            }
        }
        if (!self::validCalendar($values)) {
            // Invalid persisted calendars must not manufacture a response deadline.
            $values['response_clock'] = 'invalid';
        } elseif (!in_array($values['response_clock'], ['always', 'business'], true)) {
            $values['response_clock'] = 'invalid';
        }
        return $values;
    }

    public static function snapshot(\DateTimeInterface $from, \DateTimeInterface $now, $first, array $settings)
    {
        $settings = self::normalize($settings);
        if ($settings['response_clock'] === 'invalid' || $from->getTimestamp() > $now->getTimestamp()) {
            return null;
        }
        $target = $settings[$first ? 'response_first' : 'response_next'] * 60;
        $elapsed = self::elapsed($from, $now, $settings, $target);
        $remaining = max(0, $target - $elapsed);
        // Reserve orange for the warning window; red starts exactly at the target.
        $level = $remaining === 0 ? 'red' : ($elapsed * 100 >= $target * $settings['response_warning'] ? 'orange' : 'green');
        return [
            'level' => $level,
            'remaining' => (int)ceil($remaining / 60),
            'first' => (bool)$first,
        ];
    }

    private static function elapsed(\DateTimeInterface $from, \DateTimeInterface $now, array $settings, $cap)
    {
        $start = $from->getTimestamp();
        $end = $now->getTimestamp();
        if ($settings['response_clock'] === 'always') {
            return min($cap, $end - $start);
        }

        $zone = new \DateTimeZone($settings['response_timezone']);
        $day = (new \DateTimeImmutable('@'.$start))->setTimezone($zone)->setTime(0, 0);
        $holidays = self::holidays($settings['response_holidays']);
        $open = explode(':', $settings['response_start']);
        $close = explode(':', $settings['response_end']);
        $total = 0;
        // Jump by local calendar days to preserve DST; stop as soon as overdue.
        // The configured cap and max 366 holidays bound the loop even for old tickets.
        while ($day->getTimestamp() < $end && $total < $cap) {
            if ((int)$day->format('N') <= 5 && !isset($holidays[$day->format('Y-m-d')])) {
                $a = $day->setTime((int)$open[0], (int)$open[1])->getTimestamp();
                $b = $day->setTime((int)$close[0], (int)$close[1])->getTimestamp();
                $total += max(0, min($end, $b) - max($start, $a));
            }
            $day = $day->modify('+1 day')->setTime(0, 0);
        }
        return min($cap, $total);
    }
}
