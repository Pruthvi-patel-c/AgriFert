<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$orderId = (int) ($_GET['id'] ?? 0);
$user = current_user();

if ($user === null) {
    redirect('login.php?next=' . urlencode('bill.php?id=' . $orderId));
}

$stmt = db()->prepare(
    'SELECT o.*, u.name AS customer_name, u.email AS customer_email
     FROM orders o
     JOIN users u ON u.id = o.user_id
     WHERE o.id = ? LIMIT 1'
);
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order || (!admin_access() && (int) $order['user_id'] !== (int) $user['id'])) {
    http_response_code(404);
    $pageTitle = t('not_found_title');
    include __DIR__ . '/includes/header.php';
    echo '<div class="container"><div class="empty-state" style="margin:48px 0"><h2>' . e(t('not_found_title')) . '</h2><p>' . e(t('not_found_text')) . '</p><a class="btn btn-primary" href="shop.php">' . e(t('not_found_cta')) . '</a></div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$itemsStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$paymentLabels = ['cod' => t('checkout_cod'), 'upi' => t('checkout_upi'), 'card' => t('checkout_card')];
$billNo = 'INV-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
$autoPrint = isset($_GET['print']) && $_GET['print'] === '1';
include __DIR__ . '/includes/header.php';
?>

<div class="container bill-page">
    <div class="bill-actions no-print">
        <a class="btn btn-ghost" href="order-success.php?id=<?= (int) $order['id'] ?>">&larr; <?= e(t('order_number')) ?> #<?= (int) $order['id'] ?></a>
        <button class="btn btn-primary" type="button" onclick="window.print()"><?= e(t('bill_print')) ?></button>
    </div>

    <article class="bill" id="bill">
        <header class="bill-head">
            <div>
                <p class="bill-brand"><?= e(t('brand')) ?></p>
                <p class="bill-muted"><?= e(t('footer_address')) ?></p>
                <p class="bill-muted">care@agrifert.example · +91 80000 00000</p>
            </div>
            <div class="bill-head-right">
                <h1><?= e(t('bill_title')) ?></h1>
                <p><strong><?= e(t('bill_number')) ?>:</strong> <?= e($billNo) ?></p>
                <p><strong><?= e(t('bill_date')) ?>:</strong> <?= e(date('d M Y, H:i', strtotime($order['created_at']))) ?></p>
                <p><strong><?= e(t('order_number')) ?>:</strong> #<?= (int) $order['id'] ?></p>
            </div>
        </header>

        <section class="bill-parties">
            <div>
                <h2><?= e(t('bill_sold_by')) ?></h2>
                <p><strong><?= e(t('brand')) ?></strong></p>
                <p><?= e(t('footer_address')) ?></p>
                <p>care@agrifert.example</p>
                <p>+91 80000 00000</p>
            </div>
            <div>
                <h2><?= e(t('bill_billed_to')) ?></h2>
                <p><strong><?= e($order['ship_name']) ?></strong></p>
                <p><?= e($order['ship_line1']) ?><?= $order['ship_line2'] ? ', ' . e($order['ship_line2']) : '' ?></p>
                <p><?= e($order['ship_city']) ?>, <?= e($order['ship_state']) ?> <?= e($order['ship_pincode']) ?></p>
                <p><?= e($order['ship_phone']) ?></p>
                <?php if (!empty($order['customer_email'])): ?><p><?= e($order['customer_email']) ?></p><?php endif; ?>
            </div>
        </section>

        <div class="table-wrap">
            <table class="bill-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= e(t('bill_item')) ?></th>
                        <th><?= e(t('bill_qty')) ?></th>
                        <th class="num"><?= e(t('bill_rate')) ?></th>
                        <th class="num"><?= e(t('bill_amount')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $line = 1; foreach ($items as $item): ?>
                        <tr>
                            <td><?= $line++ ?></td>
                            <td><?= e($item['product_name']) ?> <small class="bill-muted">· <?= e($item['unit']) ?></small></td>
                            <td><?= (int) $item['qty'] ?></td>
                            <td class="num"><?= e(money((int) $item['unit_price'])) ?></td>
                            <td class="num"><?= e(money((int) $item['unit_price'] * (int) $item['qty'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="bill-summary">
            <div class="bill-summary-row"><span><?= e(t('bill_subtotal')) ?></span><span><?= e(money((int) $order['subtotal'])) ?></span></div>
            <div class="bill-summary-row"><span><?= e(t('bill_delivery')) ?></span><span><?= (int) $order['shipping'] === 0 ? e(t('cart_free')) : e(money((int) $order['shipping'])) ?></span></div>
            <div class="bill-summary-row bill-summary-total"><span><?= e(t('bill_grand_total')) ?></span><span><?= e(money((int) $order['total'])) ?></span></div>
        </div>

        <div class="bill-meta">
            <p><strong><?= e(t('bill_payment')) ?>:</strong> <?= e($paymentLabels[$order['payment_method']] ?? $order['payment_method']) ?></p>
            <p><strong><?= e(t('bill_status')) ?>:</strong> <?= e(t('status_' . $order['status'])) ?></p>
        </div>

        <footer class="bill-foot">
            <p><strong><?= e(t('bill_thanks')) ?></strong></p>
            <p class="bill-muted"><?= e(t('bill_note')) ?></p>
        </footer>
    </article>
</div>

<?php if ($autoPrint): ?>
<script>
window.addEventListener('load', function () { window.print(); });
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
