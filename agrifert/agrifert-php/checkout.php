<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login('checkout.php');

$user = current_user();
$rows = cart_rows();

if ($rows === []) {
    flash('error', t('cart_empty'));
    redirect('cart.php');
}

$subtotal = 0;
foreach ($rows as $row) {
    $subtotal += (int) $row['line_total'];
}
$shipping = shipping_for($subtotal);
$total = $subtotal + $shipping;
$addresses = user_addresses((int) $user['id']);
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $payment = (string) ($_POST['payment'] ?? 'cod');
    if (!in_array($payment, ['cod', 'upi', 'card'], true)) {
        $payment = 'cod';
    }

    $choice = (string) ($_POST['address_choice'] ?? '');
    $address = null;
    $addressId = null;

    if (str_starts_with($choice, 'saved:')) {
        $addressId = (int) substr($choice, 6);
        $address = address_by_id($addressId, (int) $user['id']);
        if ($address === null) {
            $error = t('error_required');
        }
    } else {
        $recipient = trim((string) ($_POST['recipient'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $line1 = trim((string) ($_POST['line1'] ?? ''));
        $line2 = trim((string) ($_POST['line2'] ?? ''));
        $city = trim((string) ($_POST['city'] ?? ''));
        $state = trim((string) ($_POST['state'] ?? ''));
        $pincode = trim((string) ($_POST['pincode'] ?? ''));
        $label = trim((string) ($_POST['label'] ?? 'Home'));
        if ($label === '') { $label = 'Home'; }

        if ($recipient === '' || $phone === '' || $line1 === '' || $city === '' || $state === '' || $pincode === '') {
            $error = t('error_required');
        } else {
            $address = [
                'label' => $label,
                'recipient' => $recipient,
                'phone' => $phone,
                'line1' => $line1,
                'line2' => $line2,
                'city' => $city,
                'state' => $state,
                'pincode' => $pincode,
            ];

            if (!empty($_POST['save_address'])) {
                $isDefault = empty($addresses) ? 1 : 0;
                $insert = db()->prepare(
                    'INSERT INTO addresses (user_id, label, recipient, phone, line1, line2, city, state, pincode, is_default)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    (int) $user['id'], $label, $recipient, $phone, $line1, $line2 ?: null, $city, $state, $pincode, $isDefault,
                ]);
                $addressId = (int) db()->lastInsertId();
                if ($isDefault === 1) {
                    db()->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ? AND id <> ?')
                        ->execute([(int) $user['id'], $addressId]);
                }
            }
        }
    }

    if ($error === null && $address !== null) {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            $orderStmt = $pdo->prepare(
                'INSERT INTO orders
                 (user_id, address_id, subtotal, shipping, total, payment_method, status,
                  ship_label, ship_name, ship_phone, ship_line1, ship_line2, ship_city, ship_state, ship_pincode)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $orderStmt->execute([
                (int) $user['id'], $addressId, $subtotal, $shipping, $total, $payment, 'pending',
                $address['label'], $address['recipient'], $address['phone'], $address['line1'],
                $address['line2'] ?: null, $address['city'], $address['state'], $address['pincode'],
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit, unit_price, qty)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stockStmt = $pdo->prepare('UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?');

            foreach ($rows as $row) {
                $itemStmt->execute([
                    $orderId,
                    (int) $row['id'],
                    localized($row['name']),
                    $row['unit'],
                    (int) $row['price'],
                    (int) $row['qty'],
                ]);
                $stockStmt->execute([(int) $row['qty'], (int) $row['id']]);
            }

            cart_clear();
            $pdo->commit();

            flash('success', t('order_success'));
            redirect('order-success.php?id=' . $orderId);
        } catch (Throwable $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $error = 'Could not place the order. Please try again.';
        }
    }
}

$active = 'shop';
$pageTitle = t('checkout_title');
include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="index.php"><?= e(t('breadcrumb_home')) ?></a><span>/</span>
        <a href="cart.php"><?= e(t('cart_title')) ?></a><span>/</span>
        <span><?= e(t('checkout_title')) ?></span>
    </nav>

    <div class="page-head">
        <h1><?= e(t('checkout_title')) ?></h1>
        <p><?= e(t('checkout_steps')) ?></p>
    </div>

    <?php if ($error !== null): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>

    <form class="checkout-layout" action="checkout.php" method="post">
        <?= csrf_field() ?>
        <div class="checkout-form">
            <section class="form-section">
                <h2><span class="step">1</span><?= e(t('checkout_delivery')) ?></h2>

                <?php if ($addresses !== []): ?>
                    <?php
                    $hasDefault = false;
                    foreach ($addresses as $candidate) {
                        if ((int) $candidate['is_default'] === 1) { $hasDefault = true; break; }
                    }
                    $firstSaved = true;
                    ?>
                    <div class="address-choice">
                        <?php foreach ($addresses as $saved): ?>
                            <?php $isChecked = ((int) $saved['is_default'] === 1 || (!$hasDefault && $firstSaved)); $firstSaved = false; ?>
                            <label class="radio-card">
                                <input type="radio" name="address_choice" value="saved:<?= (int) $saved['id'] ?>" <?= $isChecked ? 'checked' : '' ?>>
                                <span>
                                    <strong><?= e($saved['label']) ?> — <?= e($saved['recipient']) ?></strong>
                                    <span><?= e($saved['line1']) ?><?= $saved['line2'] ? ', ' . e($saved['line2']) : '' ?>, <?= e($saved['city']) ?>, <?= e($saved['state']) ?> <?= e($saved['pincode']) ?> · <?= e($saved['phone']) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                        <label class="radio-card">
                            <input type="radio" name="address_choice" value="new" <?= $addresses === [] ? 'checked' : '' ?>>
                            <span><strong><?= e(t('checkout_new_address')) ?></strong><span><?= e(t('checkout_address_label')) ?></span></span>
                        </label>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="address_choice" value="new">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="field">
                        <label for="label"><?= e(t('checkout_address_label')) ?></label>
                        <input id="label" name="label" value="<?= e($_POST['label'] ?? 'Home') ?>">
                    </div>
                    <div class="field">
                        <label for="recipient"><?= e(t('checkout_recipient')) ?></label>
                        <input id="recipient" name="recipient" value="<?= e($_POST['recipient'] ?? $user['name']) ?>">
                    </div>
                    <div class="field">
                        <label for="phone"><?= e(t('checkout_phone')) ?></label>
                        <input id="phone" name="phone" value="<?= e($_POST['phone'] ?? ($user['phone'] ?? '')) ?>">
                    </div>
                    <div class="field">
                        <label for="pincode"><?= e(t('checkout_pincode')) ?></label>
                        <input id="pincode" name="pincode" value="<?= e($_POST['pincode'] ?? '') ?>" inputmode="numeric">
                    </div>
                    <div class="field field--full">
                        <label for="line1"><?= e(t('checkout_line1')) ?></label>
                        <input id="line1" name="line1" value="<?= e($_POST['line1'] ?? '') ?>">
                    </div>
                    <div class="field field--full">
                        <label for="line2"><?= e(t('checkout_line2')) ?></label>
                        <input id="line2" name="line2" value="<?= e($_POST['line2'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="city"><?= e(t('checkout_city')) ?></label>
                        <input id="city" name="city" value="<?= e($_POST['city'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="state"><?= e(t('checkout_state')) ?></label>
                        <input id="state" name="state" value="<?= e($_POST['state'] ?? '') ?>">
                    </div>
                    <label class="checkbox-row field--full">
                        <input type="checkbox" name="save_address" value="1" <?= $addresses === [] ? 'checked' : '' ?>>
                        <?= e(t('checkout_default')) ?>
                    </label>
                </div>
            </section>

            <section class="form-section">
                <h2><span class="step">2</span><?= e(t('checkout_payment')) ?></h2>
                <div class="payment-options">
                    <label class="radio-card"><input type="radio" name="payment" value="cod" checked><span><strong><?= e(t('checkout_cod')) ?></strong></span></label>
                    <label class="radio-card"><input type="radio" name="payment" value="upi"><span><strong><?= e(t('checkout_upi')) ?></strong></span></label>
                    <label class="radio-card"><input type="radio" name="payment" value="card"><span><strong><?= e(t('checkout_card')) ?></strong></span></label>
                </div>
                <p class="summary-note" style="margin-top:14px"><?= e(t('checkout_note')) ?></p>
            </section>
        </div>

        <aside class="summary-card">
            <h2><?= e(t('checkout_summary')) ?></h2>
            <?php foreach ($rows as $row): ?>
                <div class="summary-row"><span><?= e(localized($row['name'])) ?> × <?= (int) $row['qty'] ?></span><span><?= e(money((int) $row['line_total'])) ?></span></div>
            <?php endforeach; ?>
            <div class="summary-row"><span><?= e(t('cart_subtotal')) ?></span><span><?= e(money($subtotal)) ?></span></div>
            <div class="summary-row"><span><?= e(t('cart_shipping')) ?></span><span><?= $shipping === 0 ? e(t('cart_free')) : e(money($shipping)) ?></span></div>
            <div class="summary-row summary-total"><span><?= e(t('cart_total')) ?></span><span><?= e(money($total)) ?></span></div>
            <button class="btn btn-primary btn-block" type="submit"><?= e(t('checkout_place')) ?></button>
            <p class="summary-note"><?= e(t('footer_note')) ?></p>
        </aside>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
