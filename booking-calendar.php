<?php
declare(strict_types=1);
require __DIR__ . '/booking-lib.php';
$cfg = booking_config();
$token = $_GET['key'] ?? '';
if (!is_string($token) || empty($cfg['feed_key']) || !hash_equals($cfg['feed_key'], $token)) { http_response_code(404); exit; }
header('Content-Type: text/calendar; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
$lines = ['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//8848 Vershina//Bookings//RU','CALSCALE:GREGORIAN','METHOD:PUBLISH','X-WR-CALNAME:Вершина'];
foreach (booking_records() as $id => $entry) {
    $r = $entry['record']; $b = $r['booking'] ?? [];
    if (($b['status'] ?? '') !== 'scheduled') continue;
    $start = booking_time($b['start'] ?? '');
    if (!$start) continue;
    $utc = new DateTimeZone('UTC');
    $end = $start->modify('+' . (int)$b['duration'] . ' minutes');
    $lines[] = 'BEGIN:VEVENT';
    $lines[] = 'UID:' . $id . '@vershina8848.ru';
    $lines[] = 'SEQUENCE:' . (int)($b['sequence'] ?? 0);
    $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
    $lines[] = 'DTSTART:' . $start->setTimezone($utc)->format('Ymd\THis\Z');
    $lines[] = 'DTEND:' . $end->setTimezone($utc)->format('Ymd\THis\Z');
    $lines[] = 'SUMMARY:' . booking_ics_text($r['service'] . ' · ' . $id);
    $lines[] = 'LOCATION:' . booking_ics_text(($r['region'] ?? '') . ' ' . ($r['address'] ?? ''));
    $lines[] = 'END:VEVENT';
}
$lines[] = 'END:VCALENDAR';
foreach ($lines as $line) {
    while (strlen($line) > 73) {
        $n = 73;
        while ($n > 0 && (ord($line[$n]) & 0xC0) === 0x80) $n--;
        echo substr($line, 0, $n) . "\r\n ";
        $line = substr($line, $n);
    }
    echo $line . "\r\n";
}
