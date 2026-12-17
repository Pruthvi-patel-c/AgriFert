<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

$token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
    json_out(['ok' => false, 'message' => t('error_csrf')], 419);
}

$action = (string) ($_POST['action'] ?? 'add');
$productId = (int) ($_POST['product_id'] ?? 0);
$qty = (int) ($_POST['qty'] ?? 1);

if ($productId <= 0) {
    json_out(['ok' => false, 'message' => t('error_required')], 422);
}

if ($action === 'add') {
    $product = product_by_id($productId);
    if ($product === null) {
        json_out(['ok' => false, 'message' => t('error_not_found')], 404);
    }
    if ((int) $product['stock'] < 1) {
        json_out(['ok' => false, 'message' => t('out_of_stock')], 409);
    }
    cart_add($productId, max(1, min(20, $qty)));
    json_out(['ok' => true, 'count' => cart_count(), 'message' => t('cart_added')]);
}

if ($action === 'update') {
    cart_set($productId, max(0, min(20, $qty)));
    json_out(['ok' => true, 'count' => cart_count(), 'message' => t('cart_updated')]);
}

if ($action === 'remove') {
    cart_remove($productId);
    json_out(['ok' => true, 'count' => cart_count(), 'message' => t('cart_removed')]);
}

json_out(['ok' => false, 'message' => 'Unknown action.'], 400);
