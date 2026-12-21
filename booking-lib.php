<?php
declare(strict_types=1);
require_once __DIR__ . '/leads-lib.php';
function booking_config(): array { return leads_read(leads_dir() . '/booking-config.json'); }
function booking_zone(): DateTimeZone { return new DateTimeZone('Europe/Moscow'); }
function booking_records(): array {
    $out = [];
    foreach (glob(leads_dir() . '/lead-*.json') ?: [] as $file) {
        $r = leads_read($file);
        if (!empty($r['id'])) $out[$r['id']] = ['file' => $file, 'record' => $r];
    }
    return $out;
}
function booking_resolve(string $ref): ?string {
    foreach (booking_records() as $id => $entry) {
        if ((string)$id === $ref || leads_ref($entry['record']) === $ref) return (string)$id;
    }
    return null;
}
function booking_time(string $value): ?DateTimeImmutable {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $value, booking_zone());
    return $d && $d->format('Y-m-d H:i') === $value ? $d : null;
}
// Accept common Russian date formats. All times are Moscow time.
function booking_parse_datetime(string $text, int $defaultMinutes = 60): ?array {
    $text = trim($text);
    if (strlen($text) > 250) return null;
    $now = new DateTimeImmutable('now', booking_zone());
    $duration = $defaultMinutes;
    if (preg_match('/\bна\s+(\d+(?:[.,]\d+)?)\s*(час(?:а|ов)?|ч\.?|минут(?:а|ы)?|мин\.?)(?:\s+(\d+)\s*(?:минут(?:а|ы)?|мин\.?))?/iu', $text, $m)) {
        $duration = (int)round((float)str_replace(',', '.', $m[1]) * (preg_match('/^ч/iu', $m[2]) ? 60 : 1)) + (int)($m[3] ?? 0);
        $text = str_replace($m[0], ' ', $text);
    } elseif (preg_match('/на\s+час\b/iu', $text, $m)) {
        $duration = 60; $text = str_replace($m[0], ' ', $text);
    }
    if ($duration < 15 || $duration > 480) return null;
    $year = null; $month = null; $day = null; $relative = null;
    if (preg_match('/послезавтра|завтра|сегодня/iu', $text, $m)) {
        $days = preg_match('/послезавтра/iu', $m[0]) ? 2 : (preg_match('/завтра/iu', $m[0]) ? 1 : 0);
        $relative = $now->modify('+' . $days . ' days');
        $text = str_replace($m[0], ' ', $text);
    } elseif (preg_match('/(?<!\d)(\d{4})-(\d{1,2})-(\d{1,2})(?!\d)/', $text, $m)) {
        [$year, $month, $day] = [(int)$m[1], (int)$m[2], (int)$m[3]];
        $text = str_replace($m[0], ' ', $text);
    } elseif (preg_match('/(?<![\d:])(\d{1,2})[.\/](\d{1,2})(?:[.\/](\d{4}|\d{2}))?(?![\d:])/', $text, $m)) {
        $day = (int)$m[1]; $month = (int)$m[2];
        if (!empty($m[3])) $year = strlen($m[3]) === 2 ? 2000 + (int)$m[3] : (int)$m[3];
        $text = str_replace($m[0], ' ', $text);
    } else {
        $months = ['января'=>1,'январь'=>1,'февраля'=>2,'февраль'=>2,'марта'=>3,'март'=>3,'апреля'=>4,'апрель'=>4,'мая'=>5,'май'=>5,'июня'=>6,'июнь'=>6,'июля'=>7,'июль'=>7,'августа'=>8,'август'=>8,'сентября'=>9,'сентябрь'=>9,'октября'=>10,'октябрь'=>10,'ноября'=>11,'ноябрь'=>11,'декабря'=>12,'декабрь'=>12];
        foreach ($months as $name => $number) {
            if (preg_match('/(?<!\d)(\d{1,2})\s+' . $name . '(?:\s+(\d{4})(?!\d))?/iu', $text, $m)) {
                $day = (int)$m[1]; $month = $number; $year = isset($m[2]) ? (int)$m[2] : null;
                $text = str_replace($m[0], ' ', $text); break;
            }
        }
    }
    if (!$relative && ($day === null || $month === null)) return null;
    // Minutes are preserved exactly, including times such as 17:03.
    if (preg_match_all('/(?<![\d:.])(?:в\s*)?(\d{1,2})(?::(\d{2}))?(?![\d:.])/iu', $text, $matches, PREG_SET_ORDER) !== 1) return null;
    $m = $matches[0];
    $hour = (int)$m[1]; $minute = isset($m[2]) ? (int)$m[2] : 0;
    if ($hour > 23 || $minute > 59) return null;
    if ($relative) {
        $date = $relative->setTime($hour, $minute);
    } else {
        $explicitYear = $year !== null;
        $year ??= (int)$now->format('Y');
        if (!checkdate($month, $day, $year)) return null;
        $date = $now->setDate($year, $month, $day)->setTime($hour, $minute);
        if (!$explicitYear && $date < $now) {
            if (!checkdate($month, $day, $year + 1)) return null;
            $date = $date->modify('+1 year');
        }
    }
    if ($date < $now) return null;
    return ['start' => $date->format('Y-m-d H:i'), 'duration' => $duration];
}
function booking_help(): string {
    return "Управление записями · Вершина\n/new — новые заявки с кнопками\n/all — последние заявки с кнопками\n/list — ближайшие записи\n/today — сегодня\n/book НОМЕР 2026-12-22 14:00 60 — назначить на 60 минут\n/move НОМЕР 2026-12-22 15:00 60 — перенести\n/cancel НОМЕР — отменить\n/done НОМЕР — завершить\nВремя московское. Номер берите из уведомления о заявке.";
}
function booking_command(string $text): string {
    $args = preg_split('/\s+/u', trim($text));
    $cmd = strtolower(explode('@', $args[0] ?? '')[0]);
    if (in_array($cmd, ['/start', '/help'], true)) return booking_help();
    if (in_array($cmd, ['/list', '/today'], true)) {
        $rows = [];
        $now = new DateTimeImmutable('now', booking_zone());
        foreach (booking_records() as $id => $entry) {
            $r = $entry['record']; $b = $r['booking'] ?? [];
            if (($b['status'] ?? '') !== 'scheduled') continue;
            $start = booking_time($b['start'] ?? '');
            if (!$start || ($cmd === '/today' ? $start->format('Y-m-d') !== $now->format('Y-m-d') : $start < $now)) continue;
            $rows[] = $b['start'] . ' · ' . leads_ref($r) . ' · ' . $r['service'] . ' · ' . ($r['address'] ?? '');
        }
        sort($rows); return $rows ? implode("\n", array_slice($rows, 0, 8)) : 'Записей пока нет.';
    }
    if (!in_array($cmd, ['/book', '/move', '/cancel', '/done'], true)) return booking_help();
    $ref = strtoupper($args[1] ?? '');
    if (!preg_match('/^(?:[0-9]{6,8}|[A-F0-9]{10})$/D', $ref)) return 'Укажите номер заявки. Список команд /help';
    $id = booking_resolve($ref);
    if (!$id) return 'Заявка не найдена.';
    $start = null; $duration = 0;
    if ($cmd === '/book' || $cmd === '/move') {
        $start = booking_time(($args[2] ?? '') . ' ' . ($args[3] ?? ''));
        $record = booking_records()[$id]['record'] ?? [];
        $default = str_contains($record['service'] ?? '', 'Монтаж') ? 180 : 60;
        $duration = isset($args[4]) && ctype_digit($args[4]) ? (int)$args[4] : $default;
        if (!$start || $start < new DateTimeImmutable('now', booking_zone()) || $duration < 15 || $duration > 480)
            return 'Укажите будущие дату и время и длительность 15–480 минут. Пример /book 011201 2027-01-15 14:00 60';
    }
    $global = fopen(leads_dir() . '/booking.lock', 'c+');
    if (!$global || !flock($global, LOCK_EX)) throw new RuntimeException('Lock unavailable');
    try {
        $entries = booking_records();
        if (!isset($entries[$id])) return 'Заявка не найдена.';
        $entry = $entries[$id]; $file = $entry['file'];
        if ($start) {
            $end = $start->modify('+' . $duration . ' minutes');
            foreach ($entries as $otherId => $other) {
                if ((string)$otherId === $id) continue;
                $b = $other['record']['booking'] ?? [];
                if (($b['status'] ?? '') !== 'scheduled') continue;
                $a = booking_time($b['start'] ?? '');
                if ($a && $a < $end && $a->modify('+' . (int)$b['duration'] . ' minutes') > $start)
                    return 'Это время занято заявкой ' . leads_ref($other['record']) . '. Выберите другое.';
            }
        }
        $lock = fopen($file . '.lock', 'c+');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Lock unavailable');
        try {
            $r = leads_read($file);
            if ($start) {
                $r['booking'] = ['status' => 'scheduled', 'start' => $start->format('Y-m-d H:i'), 'duration' => $duration, 'sequence' => (int)($r['booking']['sequence'] ?? 0) + 1];
                $reply = 'Запись ' . $ref . ' назначена на ' . $r['booking']['start'] . ' (' . $duration . ' мин, МСК).';
            } else {
                if (empty($r['booking'])) return 'У этой заявки нет записи.';
                $r['booking']['status'] = $cmd === '/cancel' ? 'cancelled' : 'done';
                $reply = $cmd === '/cancel' ? 'Запись ' . $ref . ' отменена.' : 'Запись ' . $ref . ' завершена.';
            }
            leads_write($file, $r);
            return $reply;
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    } finally { flock($global, LOCK_UN); fclose($global); }
}
function booking_ics_text(string $v): string {
    return str_replace(["\\", "\r", "\n", ";", ","], ["\\\\", "", "\\n", "\\;", "\\,"], $v);
}
