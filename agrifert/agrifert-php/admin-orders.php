<?php
declare(strict_types=1);

/**
 * Agrifert 2.0 — Admin: monitor orders.
 *
 *   admin-orders.php                 every order, newest first
 *   admin-orders.php?status=pending  filtered by status
 *   admin-orders.php?order=12        one order with its items and address
 *
 * Only an administrator can open this page (see admin_require()).
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/admin-orders.php';

admin_require();

$action = (string) ($_GET['action'] ?? 'list');
$orderId = isset($_GET['order']) ? (int) $_GET['order'] : 0;
$statusFilter = (string) ($_GET['status'] ?? '');
if (!admin_order_status_valid($statusFilter)) {
    $statusFilter = '';
}
$search = trim((string) ($_GET['q'] ?? ''));

/* -------------------------------------------------------------------------
 | POST — change an order's status
 * ---------------------------------------------------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if ((string) ($_POST['action'] ?? '') === 'status') {
        $targetId = (int) ($_POST['order_id'] ?? 0);
        $newStatus = (string) ($_POST['status'] ?? '');

        if (admin_order_status_set($targetId, $newStatus)) {
            flash('success', t('admin_orders_saved', '#' . $targetId, t('status_' . $newStatus)));
        } else {
            flash('error', t('admin_orders_save_failed'));
        }

        redirect('admin-orders.php?order=' . $targetId);
    }
}

$paymentLabels = [
    'cod' => t('checkout_cod'),
    'upi' => t('checkout_upi'),
    'card' => t('checkout_card'),
];

$stats = admin_orders_stats();
$order = $orderId > 0 ? admin_order_find($orderId) : null;

if ($orderId > 0 && $order === null) {
    flash('error', t('admin_orders_missing'));
    redirect('admin-orders.php');
}

$items = $order !== null ? admin_order_items((int) $order['id']) : [];
$orders = $order === null ? admin_orders_list($statusFilter, $search) : [];

$active = 'admin-orders';
$pageTitle = t('admin_orders_title');
$pageDescription = t('admin_orders_intro');

include __DIR__ . '/includes/header.php';
?>

<div class="container admin-page">
    <div class="admin-head">
        <div>
            <p class="eyebrow"><?= e(t('admin_eyebrow')) ?></p>
            <h1><?= $order !== null ? e(t('admin_orders_detail', '#' . (int) $order['id'])) : e(t('admin_orders_title')) ?></h1>
            <p class="admin-intro"><?= e(t('admin_orders_intro')) ?></p>
        </div>
        <div class="admin-head-actions">
            <?php if ($order !== null): ?>
                <a class="btn btn-ghost" href="admin-orders.php"><?= e(t('admin_orders_back')) ?></a>
            <?php endif; ?>
            <a class="btn btn-ghost" href="admin.php"><?= e(t('admin_orders_catalogue')) ?></a>
            <a class="btn btn-primary" href="admin.php?action=new">+ <?= e(t('admin_add_item')) ?></a>
        </div>
    </div>

    <?php if ($order === null): ?>

        <div class="admin-stats">
            <div class="admin-stat"><strong><?= (int) $stats['orders'] ?></strong><span><?= e(t('admin_orders_stat_orders')) ?></span></div>
            <div class="admin-stat"><strong><?= (int) $stats['pending'] ?></strong><span><?= e(t('admin_orders_stat_pending')) ?></span></div>
            <div class="admin-stat"><strong><?= (int) $stats['shipped'] ?></strong><span><?= e(t('admin_orders_stat_shipped')) ?></span></div>
            <div class="admin-stat"><strong><?= (int) $stats['delivered'] ?></strong><span><?= e(t('admin_orders_stat_delivered')) ?></span></div>
            <div class="admin-stat"><strong><?= e(money((int) $stats['revenue'])) ?></strong><span><?= e(t('admin_orders_stat_revenue')) ?></span></div>
        </div>

        <div class="admin-filters">
            <form class="admin-search" action="admin-orders.php" method="get" role="search">
                <?php if ($statusFilter !== ''): ?>
                    <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                <?php endif; ?>
                <label class="sr-only" for="order-q"><?= e(t('search')) ?></label>
                <input id="order-q" type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('admin_orders_search_placeholder')) ?>">
                <button class="btn btn-ghost btn-sm" type="submit"><?= e(t('search')) ?></button>
            </form>

            <nav class="admin-chips" aria-label="<?= e(t('admin_orders_col_status')) ?>">
                <a class="chip <?= $statusFilter === '' ? 'is-active' : '' ?>" href="admin-orders.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>"><?= e(t('admin_orders_all')) ?></a>
                <?php foreach (admin_order_statuses() as $key): ?>
                    <a class="chip <?= $statusFilter === $key ? 'is-active' : '' ?>" href="admin-orders.php?status=<?= e($key) ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"><?= e(t('status_' . $key)) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>

        <?php if ($orders === []): ?>
            <div class="empty-state">
                <h2><?= e(t('admin_orders_empty_title')) ?></h2>
                <p><?= e(t('admin_orders_empty_text')) ?></p>
                <a class="btn btn-primary" href="shop.php"><?= e(t('nav_shop')) ?></a>
            </div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th><?= e(t('admin_orders_col_order')) ?></th>
                            <th><?= e(t('admin_orders_col_date')) ?></th>
                            <th><?= e(t('admin_orders_col_customer')) ?></th>
                            <th><?= e(t('admin_orders_col_items')) ?></th>
                            <th><?= e(t('admin_orders_col_total')) ?></th>
                            <th><?= e(t('admin_orders_col_payment')) ?></th>
                            <th><?= e(t('admin_orders_col_status')) ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $row): ?>
                        <tr>
                            <td><strong>#<?= (int) $row['id'] ?></strong></td>
                            <td><?= e(date('d M Y, H:i', strtotime((string) $row['created_at']))) ?></td>
                            <td>
                                <strong><?= e((string) ($row['ship_name'] ?? '')) ?></strong>
                                <small class="admin-sub"><?= e((string) ($row['customer_email'] ?? '')) ?></small>
                            </td>
                            <td><?= (int) $row['item_count'] ?></td>
                            <td><?= e(money(admin_order_total($row))) ?></td>
                            <td><?= e($paymentLabels[$row['payment_method']] ?? (string) $row['payment_method']) ?></td>
                            <td><span class="status status--<?= e((string) $row['status']) ?>"><?= e(t('status_' . $row['status'])) ?></span></td>
                            <td class="admin-row-actions">
                                <a class="btn btn-ghost btn-sm" href="admin-orders.php?order=<?= (int) $row['id'] ?>"><?= e(t('admin_orders_view')) ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    <?php else: ?>

        <div class="order-detail-grid">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th><?= e(t('admin_orders_items')) ?></th>
                            <th><?= e(t('admin_orders_qty')) ?></th>
                            <th><?= e(t('admin_orders_unit_price')) ?></th>
                            <th><?= e(t('admin_orders_line_total')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($items === []): ?>
                        <tr><td colspan="4"><?= e(t('admin_orders_no_items')) ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $art = [
                            'image_path' => $item['image_path'] ?? null,
                            'art' => $item['art'] ?? 'bag',
                            'tone' => $item['tone'] ?? 'green',
                            'name' => (string) $item['product_name'],
                        ];
                        $line = (int) $item['unit_price'] * (int) $item['qty'];
                        ?>
                        <tr>
                            <td>
                                <div class="admin-item">
                                    <span class="admin-thumb"><?= product_art($art) ?></span>
                                    <span>
                                        <strong><?= e((string) $item['product_name']) ?></strong>
                                        <small><?= e((string) $item['unit']) ?></small>
                                    </span>
                                </div>
                            </td>
                            <td><?= (int) $item['qty'] ?></td>
                            <td><?= e(money((int) $item['unit_price'])) ?></td>
                            <td><?= e(money($line)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <aside class="order-detail-side">
                <section class="form-section">
                    <h2><?= e(t('admin_orders_status')) ?></h2>
                    <p class="admin-now">
                        <span class="status status--<?= e((string) $order['status']) ?>"><?= e(t('status_' . $order['status'])) ?></span>
                    </p>
                    <form action="admin-orders.php" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                        <div class="field">
                            <label for="status"><?= e(t('admin_orders_update_status')) ?></label>
                            <select id="status" name="status">
                                <?php foreach (admin_order_statuses() as $key): ?>
                                    <option value="<?= e($key) ?>" <?= $order['status'] === $key ? 'selected' : '' ?>><?= e(t('status_' . $key)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn-primary btn-block" type="submit"><?= e(t('admin_orders_save')) ?></button>
                    </form>
                </section>

                <section class="form-section">
                    <h2><?= e(t('admin_orders_ship_to')) ?></h2>
                    <p class="order-address">
                        <strong><?= e((string) $order['ship_name']) ?></strong><br>
                        <?= e((string) $order['ship_phone']) ?><br>
                        <?= e((string) $order['ship_line1']) ?><?= !empty($order['ship_line2']) ? '<br>' . e((string) $order['ship_line2']) : '' ?><br>
                        <?= e((string) $order['ship_city']) ?>, <?= e((string) $order['ship_state']) ?> — <?= e((string) $order['ship_pincode']) ?>
                    </p>
                    <p class="admin-sub"><?= e((string) ($order['customer_email'] ?? '')) ?></p>
                </section>

                <section class="form-section">
                    <h2><?= e(t('checkout_summary')) ?></h2>
                    <div class="summary-row"><span><?= e(t('cart_subtotal')) ?></span><span><?= e(money((int) $order['subtotal'])) ?></span></div>
                    <div class="summary-row"><span><?= e(t('cart_shipping')) ?></span><span><?= (int) $order['shipping'] === 0 ? e(t('cart_free')) : e(money((int) $order['shipping'])) ?></span></div>
                    <div class="summary-row summary-total"><span><?= e(t('order_total')) ?></span><span><?= e(money((int) $order['total'])) ?></span></div>
                    <div class="summary-row"><span><?= e(t('order_payment')) ?></span><span><?= e($paymentLabels[$order['payment_method']] ?? (string) $order['payment_method']) ?></span></div>
                    <div class="summary-row"><span><?= e(t('admin_orders_created')) ?></span><span><?= e(date('d M Y, H:i', strtotime((string) $order['created_at']))) ?></span></div>
                </section>
            </aside>
        </div>

    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
