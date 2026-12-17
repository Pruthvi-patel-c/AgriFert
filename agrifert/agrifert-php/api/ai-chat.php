<?php
declare(strict_types=1);

/**
 * Agrifert 2.0 — AI chat endpoint.
 *
 * POST only, CSRF protected.  Expects JSON body:
 *   { "message": "...", "lang": "en" }
 * Returns the assistant's reply plus product recommendations.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/ai-client.php';

header('Content-Type: application/json; charset=utf-8');

function json_out(array $payload, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

// CSRF check (same secret as the rest of the shop).
if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['_token'] ?? '')) {
    json_out(['ok' => false, 'error' => t('error_csrf')], 419);
}

// Accept JSON body from fetch OR form-encoded body from a plain form fallback.
$rawInput = file_get_contents('php://input');
$body = $rawInput !== '' ? json_decode($rawInput, true) : [];

$message = isset($body['message']) && is_string($body['message'])
    ? trim($body['message'])
    : (isset($_POST['message']) && is_string($_POST['message']) ? trim($_POST['message']) : '');

$lang = isset($body['lang']) && in_array($body['lang'], ['en', 'hi', 'kn'], true)
    ? $body['lang']
    : (($_POST['lang'] ?? '') !== '' && in_array($_POST['lang'], ['en', 'hi', 'kn'], true)
        ? $_POST['lang']
        : current_lang());

if ($message === '') {
    json_out(['ok' => false, 'error' => 'Please enter a message.'], 422);
}

if (mb_strlen($message) > 1000) {
    json_out(['ok' => false, 'error' => 'Message is too long.'], 422);
}

$user = current_user();
$userId = ($user !== null) ? (int) $user['id'] : null;

if (!ai_rate_limit_chat($userId)) {
    json_out([
        'ok' => false,
        'error' => 'Too many messages. Please wait a moment.',
        'retry_after' => 60,
    ], 429);
}

$result = ai_chat($message, $lang, $userId);

// Merge our wrapper fields so the frontend always gets a stable shape.
$wrapper = [
    'ok'        => !empty($result['reply']),
    'reply'     => $result['reply'] ?? '',
    'provider'  => $result['provider'] ?? 'unknown',
    'mode'      => $result['mode'] ?? 'unknown',
    'model'     => $result['model'] ?? '',
    'language'  => $result['language'] ?? $lang,
    'products'  => isset($result['products']) && is_array($result['products']) ? $result['products'] : [],
    'disclaimer' => $result['disclaimer'] ?? '',
    'latency_ms' => isset($result['latency_ms']) ? (int) $result['latency_ms'] : 0,
    'error'     => $result['error'] ?? '',
    'retry_after' => isset($result['retry_after']) ? (int) $result['retry_after'] : 0,
];

json_out($wrapper, $wrapper['ok'] ? 200 : 200);
