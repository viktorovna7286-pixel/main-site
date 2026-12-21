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
        $duration = isset($args[4]) && ctype_digit($args[4]) ? (int)$args[4] : 60;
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
