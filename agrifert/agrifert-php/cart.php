<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = (string) ($_POST['action'] ?? '');
    $productId = (int) ($_POST['product_id'] ?? 0);
    $qty = (int) ($_POST['qty'] ?? 1);
    $back = (string) ($_POST['redirect'] ?? 'cart.php');
    if (!is_string($back) || $back === '' || preg_match('#^https?://#i', $back) || str_starts_with($back, '//')) {
        $back = 'cart.php';
    }

    if ($action === 'add' && $productId > 0) {
        if (cart_add($productId, $qty)) {
            flash('success', t('cart_added'));
        } else {
            flash('error', t('out_of_stock'));
        }
    } elseif ($action === 'update' && $productId > 0) {
        cart_set($productId, $qty);
        flash('success', t('cart_updated'));
    } elseif ($action === 'remove' && $productId > 0) {
        cart_remove($productId);
        flash('success', t('cart_removed'));
    } elseif ($action === 'clear') {
        cart_clear();
        flash('success', t('cart_removed'));
    }

    redirect($back);
}

$rows = cart_rows();
$subtotal = 0;
foreach ($rows as $row) {
    $subtotal += (int) $row['line_total'];
}
$shipping = shipping_for($subtotal);
$total = $subtotal + $shipping;

$active = 'shop';
$pageTitle = t('cart_title');
include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="index.php"><?= e(t('breadcrumb_home')) ?></a><span>/</span>
        <span><?= e(t('cart_title')) ?></span>
    </nav>

    <div class="page-head">
        <h1><?= e(t('cart_title')) ?></h1>
        <p><?= e(t('cart_free_note', (string) FREE_SHIPPING_AT)) ?></p>
    </div>

    <?php if ($rows === []): ?>
        <div class="empty-state">
            <h2><?= e(t('cart_empty')) ?></h2>
            <p><?= e(t('cart_empty_text')) ?></p>
            <a class="btn btn-primary" href="shop.php"><?= e(t('continue_shopping')) ?></a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-list">
                <?php foreach ($rows as $row): ?>
                    <div class="cart-row">
                        <a class="cart-thumb" href="product.php?slug=<?= e($row['slug']) ?>">
                            <?= product_art($row) ?>
                        </a>
                        <div class="cart-info">
                            <h3><a href="product.php?slug=<?= e($row['slug']) ?>"><?= e(localized($row['name'])) ?></a></h3>
                            <p class="cart-meta"><?= e($row['unit']) ?> · <?= e(money((int) $row['price'])) ?> <?= e(t('per_unit', $row['unit'])) ?></p>
                            <div class="cart-controls">
                                <form action="cart.php" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?= (int) $row['id'] ?>">
                                    <div class="qty-control" data-qty>
                                        <button type="button" data-qty-down aria-label="-">−</button>
                                        <input type="number" name="qty" value="<?= (int) $row['qty'] ?>" min="0" max="<?= (int) $row['stock'] ?>" aria-label="<?= e(t('cart_qty')) ?>" data-auto-submit>
                                        <button type="button" data-qty-up aria-label="+">+</button>
                                    </div>
                                    <button class="link-button" type="submit"><?= e(t('cart_update')) ?></button>
                                </form>
                                <form action="cart.php" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?= (int) $row['id'] ?>">
                                    <button class="link-button" type="submit"><?= e(t('cart_remove')) ?></button>
                                </form>
                            </div>
                        </div>
                        <div class="cart-line-total">
                            <?= e(money((int) $row['line_total'])) ?>
                            <small><?= (int) $row['qty'] ?> × <?= e(money((int) $row['price'])) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <aside class="summary-card">
                <h2><?= e(t('checkout_summary')) ?></h2>
                <div class="summary-row"><span><?= e(t('cart_subtotal')) ?></span><span><?= e(money($subtotal)) ?></span></div>
                <div class="summary-row"><span><?= e(t('cart_shipping')) ?></span><span><?= $shipping === 0 ? e(t('cart_free')) : e(money($shipping)) ?></span></div>
                <div class="summary-row summary-total"><span><?= e(t('cart_total')) ?></span><span><?= e(money($total)) ?></span></div>

                <?php if (current_user() !== null): ?>
                    <a class="btn btn-primary btn-block" href="checkout.php"><?= e(t('cart_checkout')) ?></a>
                <?php else: ?>
                    <a class="btn btn-primary btn-block" href="login.php?next=<?= e(urlencode('checkout.php')) ?>"><?= e(t('cart_checkout')) ?></a>
                    <p class="summary-note"><?= e(t('cart_login_note')) ?></p>
                <?php endif; ?>

                <p class="summary-note"><?= e(t('footer_note')) ?></p>
            </aside>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
