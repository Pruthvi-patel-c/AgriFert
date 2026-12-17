<?php
declare(strict_types=1);

/**
 * Agrifert 2.0 — Admin order helpers.
 *
 * Read-mostly helpers over the existing `orders` / `order_items` tables.
 * Every query is a prepared statement, and the only write is an admin
 * changing an order's status.
 */

if (!function_exists('admin_require')) {
    require_once __DIR__ . '/admin-catalog.php';
}

/** Statuses an administrator may set, in the order they appear in the UI. */
function admin_order_statuses(): array
{
    return ['pending', 'paid', 'shipped', 'delivered', 'cancelled'];
}

function admin_order_status_valid(string $status): bool
{
    return in_array($status, admin_order_statuses(), true);
}

/**
 * Headline numbers for the orders dashboard.
 * Each figure degrades to 0 on a fresh install without the tables.
 */
function admin_orders_stats(): array
{
    $stats = [
        'orders' => 0,
        'pending' => 0,
        'shipped' => 0,
        'delivered' => 0,
        'revenue' => 0,
    ];

    try {
        $row = db()->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'pending'), 0) AS pending,
                    COALESCE(SUM(status IN ('paid', 'shipped')), 0) AS shipped,
                    COALESCE(SUM(status = 'delivered'), 0) AS delivered,
                    COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total ELSE 0 END), 0) AS revenue
             FROM orders"
        )->fetch();

        if (is_array($row)) {
            $stats['orders'] = (int) $row['total'];
            $stats['pending'] = (int) $row['pending'];
            $stats['shipped'] = (int) $row['shipped'];
            $stats['delivered'] = (int) $row['delivered'];
            $stats['revenue'] = (int) $row['revenue'];
        }
    } catch (Throwable $e) {
        // No orders table yet — leave the zeros.
    }

    return $stats;
}

/**
 * Orders for the list view, newest first.
 *
 * @return array<int, array<string, mixed>>
 */
function admin_orders_list(string $status = '', string $q = '', int $limit = 150): array
{
    $sql = 'SELECT o.*, u.name AS customer_name, u.email AS customer_email,
                   (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
            FROM orders o
            LEFT JOIN users u ON u.id = o.user_id
            WHERE 1 = 1';
    $params = [];

    if (admin_order_status_valid($status)) {
        $sql .= ' AND o.status = ?';
        $params[] = $status;
    }

    if ($q !== '') {
        $like = '%' . $q . '%';
        $sql .= ' AND (u.email LIKE ? OR u.name LIKE ? OR o.ship_name LIKE ? OR o.ship_city LIKE ?';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;

        if (ctype_digit($q)) {
            $sql .= ' OR o.id = ?';
            $params[] = (int) $q;
        }

        $sql .= ')';
    }

    $limit = max(1, min(500, $limit));
    $sql .= ' ORDER BY o.id DESC LIMIT ' . $limit;

    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/** A single order with its customer, or null. */
function admin_order_find(int $orderId): ?array
{
    if ($orderId <= 0) {
        return null;
    }

    try {
        $stmt = db()->prepare(
            'SELECT o.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
             FROM orders o
             LEFT JOIN users u ON u.id = o.user_id
             WHERE o.id = ? LIMIT 1'
        );
        $stmt->execute([$orderId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Line items for an order, joined to the catalogue so the admin can show the
 * product photo or its drawn icon.
 *
 * @return array<int, array<string, mixed>>
 */
function admin_order_items(int $orderId): array
{
    try {
        $stmt = db()->prepare(
            'SELECT oi.*, p.image_path, p.art, p.tone, p.slug, p.category
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY oi.id'
        );
        $stmt->execute([$orderId]);

        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/** Move an order to a new status. Returns true when a row changed. */
function admin_order_status_set(int $orderId, string $status): bool
{
    if ($orderId <= 0 || !admin_order_status_valid($status)) {
        return false;
    }

    try {
        $stmt = db()->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $orderId]);

        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/** Total rupees in an order, used in the detail summary. */
function admin_order_total(array $order): int
{
    return (int) ($order['total'] ?? 0);
}
