<?php
declare(strict_types=1);

/**
 * AgriFert — AI chat client.
 *
 * PHP talks to the local Python FastAPI service (python-ai/) over HTTP.  The
 * service is authenticated with a shared Bearer token and answers from its
 * built-in trilingual knowledge base, so NO third-party API key is required.
 * Credentials never leave the server.
 *
 * Usage: require_once __DIR__ . '/ai-client.php';
 */

if (!defined('AI_SERVICE_URL')) {
    // Re-read config so standalone includes also work.
    require_once __DIR__ . '/../config/config.php';
}

if (!function_exists('current_user')) {
    require_once __DIR__ . '/functions.php';
}

/* ---------------------------------------------------------------------------
 * Product context sent to the chat endpoint so the assistant can recommend
 * real items from the catalogue.  We load a small, low-priced window.
 * ------------------------------------------------------------------------- */

function ai_products_context(): array
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    try {
        $stmt = db()->query(
            "SELECT id, slug, name, name_en, category, price, unit FROM products
             WHERE stock > 0
             ORDER BY price ASC, id ASC
             LIMIT 18"
        );
    } catch (Throwable $e) {
        $cache = [];
        return $cache;
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $out = [];

    foreach ($rows as $row) {
        if (empty($row['slug'])) {
            continue;
        }

        // products.name is a JSON blob ({en,hi,kn}); name_en is the plain text.
        $nameEn = trim((string) ($row['name_en'] ?? ''));

        if ($nameEn === '') {
            $raw = $row['name'] ?? null;
            if (is_array($raw)) {
                $nameEn = (string) ($raw['en'] ?? '');
            } elseif (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                $nameEn = is_array($decoded)
                    ? (string) ($decoded['en'] ?? '')
                    : $raw;
            }
        }

        // Last resort: turn the slug into a readable label.
        if ($nameEn === '') {
            $nameEn = ucwords(str_replace(['-', '_'], ' ', (string) $row['slug']));
        }

        $out[] = [
            'id'          => (int) $row['id'],
            'slug'        => (string) $row['slug'],
            'name_en_txt' => (string) $nameEn,
            'category'    => (string) ($row['category'] ?? ''),
            'price'       => (int) ($row['price'] ?? 0),
            'unit'        => (string) ($row['unit'] ?? ''),
            'url'         => '/product.php?slug=' . urlencode($row['slug']),
        ];
    }

    $cache = $out;
    return $cache;
}

/* ---------------------------------------------------------------------------
 * HTTP transport for the AI service.
 *
 * The cURL extension is optional. Some XAMPP/WAMP builds ship PHP without it,
 * so this file falls back to the plain PHP stream wrapper. Both paths send the
 * same JSON POST and return the same array shape. Nothing here throws: a
 * missing extension or a stopped service returns ok = false.
 * ------------------------------------------------------------------------- */

function ai_http_post(string $url, string $token, array $payload): array
{
    $body = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $timeout = (int) AI_SERVICE_TIMEOUT;

    if ($timeout < 1) {
        $timeout = 10;
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);

        if ($ch === false) {
            return ['ok' => false, 'error' => 'Could not open connection to the AI service.', 'http_code' => 0];
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_FAILONERROR    => false,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_POST           => 1,
            CURLOPT_POSTFIELDS     => $body,
        ]);

        $response = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = (string) curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return [
                'ok' => false,
                'error' => $error !== '' ? $error : 'Could not reach the AI service.',
                'http_code' => $code,
            ];
        }

        return ['ok' => true, 'body' => (string) $response, 'http_code' => $code];
    }

    // Fallback: no cURL extension. Use PHP's own HTTP stream wrapper.
    if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        return [
            'ok' => false,
            'error' => 'PHP needs the cURL extension or allow_url_fopen = On to reach the AI service.',
            'http_code' => 0,
        ];
    }

    $context = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => "Authorization: Bearer {$token}\r\n"
                             . "Content-Type: application/json\r\n"
                             . "Accept: application/json\r\n"
                             . "Connection: close\r\n",
            'content'       => $body,
            'timeout'       => $timeout,
            'ignore_errors' => true,
        ],
    ]);

    $response = @file_get_contents($url, false, $context);

    $code = 0;
    foreach (($http_response_header ?? []) as $header) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $m)) {
            $code = (int) $m[1];
        }
    }

    if ($response === false) {
        $last = error_get_last();
        return [
            'ok' => false,
            'error' => $last['message'] ?? 'Could not reach the AI service. Is it running?',
            'http_code' => $code,
        ];
    }

    return ['ok' => true, 'body' => (string) $response, 'http_code' => $code];
}

/**
 * Call the AI service and decode its JSON reply.
 * Never throws; always returns an array with an "ok" key.
 */
function ai_call(string $path, array $payload = []): array
{
    $url = rtrim(AI_SERVICE_URL, '/') . '/' . ltrim($path, '/');

    try {
        $transport = ai_http_post($url, (string) AI_SERVICE_TOKEN, $payload);
    } catch (Throwable $e) {
        error_log('agri-ai: request failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'AI service is not reachable.', 'http_code' => 0];
    }

    if (empty($transport['ok'])) {
        return [
            'ok' => false,
            'error' => $transport['error'] ?? 'AI service is not reachable.',
            'http_code' => (int) ($transport['http_code'] ?? 0),
        ];
    }

    $code = (int) ($transport['http_code'] ?? 0);
    $body = (string) ($transport['body'] ?? '');

    if ($code >= 400) {
        return [
            'ok' => false,
            'error' => 'AI service returned HTTP ' . $code,
            'http_code' => $code,
        ];
    }

    $decoded = json_decode($body, true);

    if (!is_array($decoded)) {
        return [
            'ok' => false,
            'error' => 'AI service returned invalid JSON.',
            'http_code' => $code,
        ];
    }

    return $decoded;
}

/* ---------------------------------------------------------------------------
 * Chat
 * ------------------------------------------------------------------------- */

function ai_chat(string $message, string $lang, ?int $userId = null): array
{
    $history = ai_chat_history($userId, AI_CONTEXT_MESSAGES);

    $payload = [
        'message' => $message,
        'history' => $history,
        'lang'    => $lang,
        'context' => ['products' => ai_products_context()],
    ];

    $result = ai_call('/v1/chat', $payload);

    if (!isset($result['reply'])) {
        return array_merge([
            'ok' => false,
            'reply' => '',
            'provider' => 'local',
            'mode' => 'error',
            'model' => '',
            'language' => $lang,
            'products' => [],
            'disclaimer' => '',
            'latency_ms' => 0,
        ], $result);
    }

    ai_chat_save($userId, 'user', $message, $lang);
    ai_chat_save($userId, 'assistant', (string) ($result['reply'] ?? ''), $lang);

    return $result;
}

/* ---------------------------------------------------------------------------
 * Chat history persistence
 * ------------------------------------------------------------------------- */

function ai_chat_save(?int $userId, string $role, string $message, string $lang): void
{
    $sessionId = session_id();
    if ($sessionId === '') {
        return;
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO ai_chat_history (user_id, session_id, role, lang, message)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            substr($sessionId, 0, 64),
            $role,
            $lang,
            $message,
        ]);
    } catch (Throwable $e) {
        error_log('agri-ai: chat save failed: ' . $e->getMessage());
    }
}

function ai_chat_history(?int $userId, int $limit = 40): array
{
    $sessionId = session_id();
    if ($sessionId === '') {
        return [];
    }

    $sql = 'SELECT role, message FROM ai_chat_history';
    $params = [];

    if ($userId !== null) {
        $sql .= ' WHERE user_id = ?';
        $params[] = $userId;
    } else {
        $sql .= ' WHERE session_id = ?';
        $params[] = substr($sessionId, 0, 64);
    }

    $sql .= ' ORDER BY id ASC LIMIT ?';

    try {
        $stmt = db()->prepare($sql);
        $stmt->execute(array_merge($params, [(int) $limit]));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }

    $out = [];
    foreach ($rows as $row) {
        $out[] = [
            'role'    => ($row['role'] === 'assistant') ? 'assistant' : 'user',
            'content' => (string) $row['message'],
        ];
    }

    return $out;
}

function ai_chat_clear(?int $userId): void
{
    $sessionId = session_id();
    if ($sessionId === '') {
        return;
    }

    try {
        if ($userId !== null) {
            db()->prepare('DELETE FROM ai_chat_history WHERE user_id = ?')->execute([$userId]);
        } else {
            db()->prepare('DELETE FROM ai_chat_history WHERE session_id = ?')
                ->execute([substr($sessionId, 0, 64)]);
        }
    } catch (Throwable $e) {
        error_log('agri-ai: chat clear failed: ' . $e->getMessage());
    }
}

/* ---------------------------------------------------------------------------
 * Rate limiting (per session / per user) — mirrors the Python side.
 * ------------------------------------------------------------------------- */

function ai_rate_limit_chat(?int $userId): bool
{
    $key = $userId !== null ? 'ai_chat_' . $userId : 'ai_chat_' . session_id();
    $now = time();
    $window = AI_RATE_CHAT_WINDOW;

    $bucket = $_SESSION['ai_rate_' . $key] ?? [];
    $bucket = array_values(array_filter($bucket, fn(int $t): bool => ($t > $now - $window)));

    if (count($bucket) >= AI_RATE_CHAT_MAX) {
        $_SESSION['ai_rate_' . $key] = $bucket;
        $_SESSION['ai_rate_remaining_' . $key] = 0;
        return false;
    }

    $bucket[] = $now;
    $_SESSION['ai_rate_' . $key] = $bucket;
    $_SESSION['ai_rate_remaining_' . $key] = AI_RATE_CHAT_MAX - count($bucket);
    return true;
}

function ai_rate_remaining_chat(?int $userId): int
{
    $key = $userId !== null ? 'ai_chat_' . $userId : 'ai_chat_' . session_id();
    return (int) ($_SESSION['ai_rate_remaining_' . $key] ?? AI_RATE_CHAT_MAX);
}

/* ---------------------------------------------------------------------------
 * Health check
 * ------------------------------------------------------------------------- */

function ai_service_healthy(): bool
{
    $result = ai_call('/health');
    return !empty($result['ok']);
}

/* ---------------------------------------------------------------------------
 * Feedback persistence
 * ------------------------------------------------------------------------- */

function ai_save_feedback(
    ?int $userId,
    string $featureType,
    ?int $relatedId,
    int $rating,
    string $feedback
): int {
    $sessionId = session_id();
    $sid = $sessionId !== '' ? substr($sessionId, 0, 64) : '';

    $stmt = db()->prepare(
        'INSERT INTO ai_feedback (user_id, session_id, feature_type, related_id, rating, feedback)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $userId,
        $sid,
        $featureType,
        $relatedId,
        $rating,
        $feedback !== '' ? $feedback : '',
    ]);

    return (int) db()->lastInsertId();
}

/* ---------------------------------------------------------------------------
 * Admin helper
 * ------------------------------------------------------------------------- */

function is_admin(): bool
{
    $user = current_user();
    if ($user === null) {
        return false;
    }

    try {
        $stmt = db()->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([(int) $user['id']]);
        $role = $stmt->fetchColumn();
        return $role === 'admin';
    } catch (Throwable $e) {
        $email = $user['email'] ?? '';
        $admins = array_filter(array_map('trim', explode(',', ADMIN_EMAILS)), fn(string $e): bool => $e !== '');
        return in_array(strtolower($email), array_map('strtolower', $admins), true);
    }
}

function require_admin(string $redirect = 'index.php'): void
{
    if (!is_admin()) {
        flash('error', 'You do not have access to this page.');
        redirect($redirect);
    }
}
