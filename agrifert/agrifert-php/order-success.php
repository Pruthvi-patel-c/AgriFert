<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login('account.php?tab=orders');

$user = current_user();
$orderId = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$orderId, (int) $user['id']]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    $pageTitle = t('not_found_title');
    include __DIR__ . '/includes/header.php';
    echo '<div class="container"><div class="empty-state" style="margin:48px 0"><h2>' . e(t('not_found_title')) . '</h2><p>' . e(t('not_found_text')) . '</p><a class="btn btn-primary" href="shop.php">' . e(t('not_found_cta')) . '</a></div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$items = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
$items->execute([$orderId]);
$items = $items->fetchAll();

$paymentLabels = ['cod' => t('checkout_cod'), 'upi' => t('checkout_upi'), 'card' => t('checkout_card')];
$active = 'account';
$pageTitle = t('order_success');
include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <p class="eyebrow"><?= e(t('order_success')) ?></p>
        <h1><?= e(t('order_success')) ?></h1>
        <p><?= e(t('order_success_text')) ?></p>
    </div>

    <div class="checkout-layout">
        <div class="account-body">
            <section class="account-panel">
                <h2><?= e(t('order_items')) ?></h2>
                <div class="order-card" style="margin:0">
                    <div class="order-head">
                        <span><strong><?= e(t('order_number')) ?> #<?= (int) $order['id'] ?></strong><br><?= e(t('order_date')) ?> <?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></span>
                        <span class="status status--<?= e($order['status']) ?>"><?= e(t('status_' . $order['status'])) ?></span>
                    </div>
                    <div class="order-items">
                        <?php foreach ($items as $item): ?>
                            <div class="order-item">
                                <span><?= e($item['product_name']) ?> <small>· <?= e($item['unit']) ?> × <?= (int) $item['qty'] ?></small></span>
                                <strong><?= e(money((int) $item['unit_price'] * (int) $item['qty'])) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="order-foot">
                        <span><?= e(t('order_total')) ?></span>
                        <strong><?= e(money((int) $order['total'])) ?></strong>
                    </div>
                </div>
            </section>

            <section class="account-panel">
                <h2><?= e(t('order_delivery_to')) ?></h2>
                <p>
                    <strong><?= e($order['ship_name']) ?></strong><br>
                    <?= e($order['ship_line1']) ?><?= $order['ship_line2'] ? ', ' . e($order['ship_line2']) : '' ?><br>
                    <?= e($order['ship_city']) ?>, <?= e($order['ship_state']) ?> <?= e($order['ship_pincode']) ?><br>
                    <?= e($order['ship_phone']) ?>
                </p>
            </section>
        </div>

        <aside class="summary-card">
            <h2><?= e(t('checkout_summary')) ?></h2>
            <div class="summary-row"><span><?= e(t('cart_subtotal')) ?></span><span><?= e(money((int) $order['subtotal'])) ?></span></div>
            <div class="summary-row"><span><?= e(t('cart_shipping')) ?></span><span><?= (int) $order['shipping'] === 0 ? e(t('cart_free')) : e(money((int) $order['shipping'])) ?></span></div>
            <div class="summary-row summary-total"><span><?= e(t('order_total')) ?></span><span><?= e(money((int) $order['total'])) ?></span></div>
            <div class="summary-row"><span><?= e(t('order_payment')) ?></span><span><?= e($paymentLabels[$order['payment_method']] ?? $order['payment_method']) ?></span></div>
            <a class="btn btn-primary btn-block" href="bill.php?id=<?= (int) $order['id'] ?>&print=1" target="_blank" rel="noopener"><?= e(t('bill_print')) ?></a>
            <a class="btn btn-ghost btn-block" href="shop.php"><?= e(t('order_continue')) ?></a>
            <a class="btn btn-ghost btn-block" href="account.php?tab=orders"><?= e(t('order_view')) ?></a>
        </aside>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
