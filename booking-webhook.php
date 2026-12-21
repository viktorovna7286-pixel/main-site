<?php
declare(strict_types=1);
require __DIR__ . '/booking-lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
try {
    $cfg = booking_config();
    $secret = $cfg['webhook_secret'] ?? '';
    if (!$secret || !hash_equals($secret, (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? ''))) { http_response_code(403); exit; }
    $raw = file_get_contents('php://input', false, null, 0, 65537);
    if (strlen($raw) > 65536) { http_response_code(413); exit; }
    $update = json_decode($raw, true);
    $m = $update['message'] ?? [];
    $settings = leads_settings();
    $chat = (string)($m['chat']['id'] ?? '');
    if (!leads_ready($settings) || ($m['chat']['type'] ?? '') !== 'private' || $chat !== (string)$settings['chat_id'] || $chat !== (string)($m['from']['id'] ?? '')) { echo 'ok'; exit; }
    $text = $m['text'] ?? '';
    if (!is_string($text) || !str_starts_with($text, '/')) { echo 'ok'; exit; }
    $uid = $update['update_id'] ?? null;
    if (!is_int($uid)) { http_response_code(400); exit; }
    $lock = fopen(leads_dir() . '/booking-updates.lock', 'c+');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Lock unavailable');
    try {
        $mark = leads_dir() . '/booking-update-' . $uid . '.json';
        if (!is_file($mark)) {
            $reply = booking_command($text);
            leads_telegram($settings['token'], 'sendMessage', ['chat_id' => $chat, 'text' => $reply]);
            leads_write($mark, ['processed' => true]);
        }
    } finally { flock($lock, LOCK_UN); fclose($lock); }
    echo 'ok';
} catch (Throwable $e) { error_log('Booking webhook failed'); http_response_code(500); }
