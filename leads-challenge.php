<?php
declare(strict_types=1);
require __DIR__ . '/leads-lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !leads_limit('challenge', 120, 600)) {
    http_response_code(429); echo json_encode(['error' => 'Повторите позже.']); exit;
}
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax', 'path' => '/']);
session_start();
if (empty($_SESSION['form_token']) || time() - ($_SESSION['form_issued'] ?? 0) > 7200) {
    $_SESSION['form_token'] = bin2hex(random_bytes(24));
    $_SESSION['form_issued'] = time();
}
echo json_encode(['token' => $_SESSION['form_token']]);
