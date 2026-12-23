<?php
declare(strict_types=1);

// All customer data and Telegram credentials live outside the document root.
function leads_dir(): string {
    $dir = getenv('LEADS_PRIVATE_DIR') ?: dirname(__DIR__) . '/.vershina8848-leads';
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Storage unavailable');
    $real = realpath($dir);
    $public = str_replace('\\', '/', (string)realpath(__DIR__));
    $normal = str_replace('\\', '/', (string)$real);
    if (!$real || $normal === $public || str_starts_with($normal, $public . '/')) throw new RuntimeException('Storage must be private');
    return $real;
}
function leads_read(string $path): array {
    if (!is_file($path)) return [];
    $data = json_decode((string)file_get_contents($path), true);
    if (!is_array($data)) throw new RuntimeException('Invalid stored data');
    return $data;
}
function leads_write(string $path, array $data): void {
    $temp = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    if (file_put_contents($temp, $json, LOCK_EX) === false) throw new RuntimeException('Write failed');
    chmod($temp, 0600);
    if (!rename($temp, $path)) { @unlink($temp); throw new RuntimeException('Write failed'); }
}
function leads_settings(): array { return leads_read(leads_dir() . '/telegram.json'); }
function leads_ready(array $settings): bool {
    return !empty($settings['enabled']) && !empty($settings['token']) && !empty($settings['chat_id']);
}
function leads_telegram(string $token, string $method, array $payload = []): array {
    if (!preg_match('/^\d{5,16}:[A-Za-z0-9_-]{20,100}$/D', $token)) throw new RuntimeException('Некорректный токен бота');
    if (!in_array($method, ['getMe', 'getUpdates', 'sendMessage', 'getWebhookInfo', 'setWebhook', 'answerCallbackQuery'], true)) throw new RuntimeException('Invalid method');
    $url = 'https://api.telegram.org/bot' . $token . '/' . $method;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($payload), CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 10]);
        $body = curl_exec($ch); curl_close($ch);
    } else {
        $context = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => http_build_query($payload), 'timeout' => 10, 'ignore_errors' => true], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $body = @file_get_contents($url, false, $context);
    }
    $result = is_string($body) ? json_decode($body, true) : null;
    if (!is_array($result) || empty($result['ok'])) throw new RuntimeException('Telegram не ответил или отклонил запрос. Проверьте токен и нажмите «Старт» у бота.');
    return $result;
}
// Stable human-readable references. Day/month are Moscow time; sequence is shared across years.
function leads_ref(array $lead): string {
    $id = (string)$lead['id'];
    $lock = fopen(leads_dir() . '/references.lock', 'c+');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Reference lock unavailable');
    try {
        $path = leads_dir() . '/references.json';
        $refs = leads_read($path);
        if (isset($refs[$id])) return $refs[$id];
        $date = (new DateTimeImmutable($lead['created_at']))->setTimezone(new DateTimeZone('Europe/Moscow'))->format('dm');
        $used = array_fill_keys(array_values($refs), true);
        for ($n = 1; ; $n++) {
            $ref = $date . str_pad((string)$n, 2, '0', STR_PAD_LEFT);
            if (!isset($used[$ref])) break;
        }
        $refs[$id] = $ref; leads_write($path, $refs); return $ref;
    } finally { flock($lock, LOCK_UN); fclose($lock); }
}
function leads_keyboard(string $id): string {
    return json_encode(['inline_keyboard' => [
        [['text' => '📅 Назначить', 'callback_data' => 'bk:book:' . $id], ['text' => '🔄 Перенести', 'callback_data' => 'bk:move:' . $id]],
        [['text' => '✅ Завершить', 'callback_data' => 'bk:done:' . $id], ['text' => '❌ Отменить', 'callback_data' => 'bk:cancel:' . $id]]
    ]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}
function leads_message(array $lead): string {
    $title = !empty($lead['product']) ? 'Заявка на выбранный кондиционер' : 'Новая заявка';
    $lines = [$title . ' · 8848 ВЕРШИНА', '№ ' . leads_ref($lead), 'Имя: ' . $lead['name'], 'Телефон: ' . $lead['phone']];
    foreach (['service' => 'Услуга', 'product' => 'Кондиционер', 'region' => 'Территория', 'address' => 'Адрес', 'area' => 'Площадь, м²', 'channel' => 'Способ связи', 'task' => 'О проекте'] as $key => $label) {
        if (!empty($lead[$key])) $lines[] = $label . ': ' . $lead[$key];
    }
    $a = $lead['attribution'] ?? [];
    if (!empty($a)) {
        $host = strtolower((string)parse_url($a['referrer'] ?? '', PHP_URL_HOST));
        $search = preg_match('/(^|\.)(yandex\.[a-z.]+|google\.[a-z.]+|bing\.com|mail\.ru|duckduckgo\.com)$/i', $host);
        $label = !empty($a['utm_source']) ? 'UTM: ' . $a['utm_source'] : ($search ? 'Поиск: ' . $host . ' (возможно SEO)' : ($host ? 'Переход: ' . $host : 'Прямой / неизвестный'));
        $lines[] = 'Источник: ' . $label;
        foreach (['utm_medium' => 'Канал', 'utm_campaign' => 'Кампания', 'utm_content' => 'Метка', 'utm_term' => 'Запрос UTM', 'landing' => 'Страница', 'referrer' => 'Откуда'] as $key => $title)
            if (!empty($a[$key])) $lines[] = $title . ': ' . $a[$key];
    }
    $lines[] = 'Заявки: https://vershina8848.ru/leads-admin.php';
    return implode("\n", $lines);
}
function leads_notify(array $lead, array $settings, ?callable $transport = null): void {
    $send = $transport ?? 'leads_telegram';
    $payload = ['chat_id' => $settings['chat_id'], 'text' => leads_message($lead)];
    $booking = leads_read(leads_dir() . '/booking-config.json');
    if (!empty($booking['enabled'])) $payload['reply_markup'] = leads_keyboard($lead['id']);
    $send($settings['token'], 'sendMessage', $payload);
}
function leads_limit(string $scope, int $max, int $seconds): bool {
    $key = hash('sha256', $scope . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $fp = fopen(leads_dir() . '/rate-' . $key . '.json', 'c+');
    if (!$fp || !flock($fp, LOCK_EX)) throw new RuntimeException('Rate limiter unavailable');
    try {
        $old = json_decode(stream_get_contents($fp), true);
        $times = array_values(array_filter(is_array($old) ? $old : [], static fn($t) => is_int($t) && $t > time() - $seconds));
        if (count($times) >= $max) return false;
        $times[] = time(); rewind($fp); ftruncate($fp, 0); fwrite($fp, json_encode($times));
        return true;
    } finally { flock($fp, LOCK_UN); fclose($fp); }
}
function leads_validate(array $input): array {
    $out = [];
    foreach (['name' => 100, 'phone' => 40, 'region' => 80, 'address' => 300, 'service' => 120, 'area' => 12, 'channel' => 40, 'task' => 2000] as $key => $limit) {
        if (isset($input[$key]) && !is_scalar($input[$key])) throw new InvalidArgumentException('Проверьте поля формы.');
        $value = trim((string)($input[$key] ?? ''));
        if (strlen($value) > $limit * 4 || !preg_match('//u', $value) || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value)) throw new InvalidArgumentException('Проверьте поля формы.');
        $out[$key] = $value;
    }
    $digits = preg_replace('/\D/', '', $out['phone']);
    if ($out['name'] === '' || $out['service'] === '' || !preg_match('/^\+?[0-9 () .-]+$/D', $out['phone']) || strlen($digits) < 10 || strlen($digits) > 15) throw new InvalidArgumentException('Укажите имя и корректный телефон.');
    if ($out['area'] !== '' && (!is_numeric($out['area']) || (float)$out['area'] <= 0 || (float)$out['area'] > 100000)) throw new InvalidArgumentException('Проверьте площадь.');
    if (!in_array($out['region'], ['Сочи', 'Краснодарский край'], true) || $out['address'] === '')
        throw new InvalidArgumentException('Выберите Сочи или Краснодарский край и укажите адрес.');
    $services = ['Подбор и продажа кондиционера', 'Монтаж кондиционера', 'Сервис и чистка', 'Демонтаж / перенос', 'Несколько услуг'];
    if (!in_array($out['service'], $services, true)) throw new InvalidArgumentException('Выберите услугу.');
    $source = is_array($input['attribution'] ?? null) ? $input['attribution'] : [];
    $out['attribution'] = [];
    foreach (['landing', 'referrer', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'] as $key) {
        $value = $source[$key] ?? '';
        if (!is_string($value) || !preg_match('//u', $value)) continue;
        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value);
        $out['attribution'][$key] = function_exists('mb_substr') ? mb_substr($value, 0, 250, 'UTF-8') : substr($value, 0, 250);
    }
    $out['product'] = '';
    $out['type'] = 'general';
    foreach (['product_id', 'btu'] as $field) if (isset($input[$field]) && !is_scalar($input[$field])) throw new InvalidArgumentException('Проверьте выбранную модель.');
    if (!empty($input['product_id'])) {
        $products = leads_read(__DIR__ . '/catalog/catalog-data.json');
        foreach ($products as $product) {
            if ((string)$product['id'] !== (string)$input['product_id']) continue;
            $out['product'] = $product['brand'] . ' ' . $product['series'];
            foreach ($product['btuData'] ?? [] as $row) {
                if ((string)$row['btu'] === (string)($input['btu'] ?? '')) $out['product'] .= ' · ' . $row['btu'] . ' BTU · ' . number_format((float)$row['price'], 0, '.', ' ') . ' ₽';
            }
            $out['type'] = 'catalog';
            $out['product_id'] = (string)$product['id'];
            $out['btu'] = (string)($input['btu'] ?? '');
            break;
        }
        if ($out['type'] !== 'catalog') throw new InvalidArgumentException('Выбранная модель не найдена. Вернитесь в каталог.');
    }
    return $out;
}
