<?php
declare(strict_types=1);
require __DIR__ . '/booking-lib.php';
function booking_send_page(array $settings, string $chat, string $mode, int $page): void {
    $entries = booking_records();
    uasort($entries, static fn($a, $b) => strcmp($a['record']['created_at'], $b['record']['created_at']));
    foreach ($entries as $entry) leads_ref($entry['record']);
    $entries = array_reverse($entries, true);
    if ($mode === 'new') $entries = array_filter($entries, static fn($e) => empty($e['record']['booking']) && ($e['record']['status'] ?? '') === 'new');
    $pages = max(1, (int)ceil(count($entries) / 5));
    $page = max(1, min($pages, $page));
    $send = static function(string $text, string $markup) use ($settings, $chat): void {
        leads_telegram($settings['token'], 'sendMessage', ['chat_id' => $chat, 'text' => $text, 'reply_markup' => $markup]);
    };
    foreach (array_slice($entries, ($page - 1) * 5, 5) as $entry) {
        $r = $entry['record'];
        $send(leads_message($r), leads_keyboard($r['id']));
    }
    $buttons = [];
    if ($page > 1) $buttons[] = ['text' => '←', 'callback_data' => 'bk:page:' . $mode . ':' . ($page - 1)];
    if ($page < $pages) $buttons[] = ['text' => '→', 'callback_data' => 'bk:page:' . $mode . ':' . ($page + 1)];
    if ($buttons) $send('Страница ' . $page . ' из ' . $pages, json_encode(['inline_keyboard' => [$buttons]], JSON_UNESCAPED_UNICODE));
    elseif (!$entries) leads_telegram($settings['token'], 'sendMessage', ['chat_id' => $chat, 'text' => 'Заявок пока нет.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
try {
    $cfg = booking_config();
    $secret = $cfg['webhook_secret'] ?? '';
    if (!$secret || !hash_equals($secret, (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? ''))) { http_response_code(403); exit; }
    $raw = file_get_contents('php://input', false, null, 0, 65537);
    if (strlen($raw) > 65536) { http_response_code(413); exit; }
    $update = json_decode($raw, true);
    $callback = $update['callback_query'] ?? null;
    $m = $callback ? ($callback['message'] ?? []) : ($update['message'] ?? []);
    $from = $callback ? ($callback['from'] ?? []) : ($m['from'] ?? []);
    $settings = leads_settings();
    $chat = (string)($m['chat']['id'] ?? '');
    if (!leads_ready($settings) || ($m['chat']['type'] ?? '') !== 'private' || $chat !== (string)$settings['chat_id'] || $chat !== (string)($from['id'] ?? '')) { echo 'ok'; exit; }
    $uid = $update['update_id'] ?? null;
    if (!is_int($uid)) { http_response_code(400); exit; }
    $lock = fopen(leads_dir() . '/booking-updates.lock', 'c+');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Lock unavailable');
    try {
        $mark = leads_dir() . '/booking-update-' . $uid . '.json';
        if (is_file($mark)) { echo 'ok'; exit; }
        $pendingPath = leads_dir() . '/booking-pending.json';
        $send = static function(string $text, ?string $markup = null) use ($settings, $chat): void {
            $payload = ['chat_id' => $chat, 'text' => $text];
            if ($markup !== null) $payload['reply_markup'] = $markup;
            leads_telegram($settings['token'], 'sendMessage', $payload);
        };
        if ($callback) {
            try { leads_telegram($settings['token'], 'answerCallbackQuery', ['callback_query_id' => $callback['id']]); } catch (Throwable $ignored) {}
            $data = $callback['data'] ?? '';
            if (is_string($data) && preg_match('/^bk:page:(all|new):([0-9]{1,6})$/D', $data, $pageMatch)) {
                booking_send_page($settings, $chat, $pageMatch[1], (int)$pageMatch[2]);
            } elseif (is_string($data) && preg_match('/^bk:(book|move|done|cancel|confirm-done|confirm-cancel):([A-F0-9]{10})$/D', $data, $match)) {
                $action = $match[1]; $id = $match[2];
                $entries = booking_records();
                if (!isset($entries[$id])) { $send('Заявка не найдена.'); }
                else {
                    $ref = leads_ref($entries[$id]['record']);
                    if (in_array($action, ['book', 'move'], true)) {
                        leads_write($pendingPath, ['action' => $action, 'id' => $id]);
                        $send('Заявка ' . $ref . '. Напишите дату и время по Москве, например «12 февраля в 17:30» или «15.01 в 14:05». Для монтажа по умолчанию 3 часа, для остальных услуг 1 час. Можно указать «на 2 часа».');
                    } elseif (in_array($action, ['done', 'cancel'], true)) {
                        $markup = json_encode(['inline_keyboard' => [[['text' => 'Подтвердить', 'callback_data' => 'bk:confirm-' . $action . ':' . $id]]]], JSON_UNESCAPED_UNICODE);
                        $send(($action === 'done' ? 'Завершить' : 'Отменить') . ' запись ' . $ref . '?', $markup);
                    } else {
                        $send(booking_command('/' . substr($action, 8) . ' ' . $id));
                    }
                }
            }
        } else {
            $text = $m['text'] ?? '';
            if (is_string($text)) {
                $cmd = strtolower(explode('@', trim($text))[0]);
                if (in_array($cmd, ['/all', '/new'], true)) {
                    booking_send_page($settings, $chat, $cmd === '/new' ? 'new' : 'all', 1);
                } elseif (str_starts_with(trim($text), '/')) {
                    $send(booking_command($text));
                } else {
                    $pending = leads_read($pendingPath);
                    if (!empty($pending['action']) && !empty($pending['id'])) {
                        $entries = booking_records();
                        $record = $entries[$pending['id']]['record'] ?? [];
                        $default = str_contains($record['service'] ?? '', 'Монтаж') ? 180 : 60;
                        $parsed = booking_parse_datetime($text, $default);
                        if (!$parsed) {
                            $send('Не удалось распознать будущую дату и время. Например: 12 февраля в 17:30 или 15.01 в 14:05 на 2 часа.');
                        } else {
                            $reply = booking_command('/' . $pending['action'] . ' ' . $pending['id'] . ' ' . $parsed['start'] . ' ' . $parsed['duration']);
                            $send($reply);
                            if (str_starts_with($reply, 'Запись ')) leads_write($pendingPath, []);
                        }
                    }
                }
            }
        }
        leads_write($mark, ['processed' => true]);
    } finally { flock($lock, LOCK_UN); fclose($lock); }
    echo 'ok';
} catch (Throwable $e) { error_log('Booking webhook failed'); http_response_code(500); }
