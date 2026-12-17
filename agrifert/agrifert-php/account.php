<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login('account.php');

$user = current_user();
$userId = (int) $user['id'];
$tabs = ['profile', 'orders', 'addresses', 'plans'];
$tab = (string) ($_GET['tab'] ?? 'profile');
if (!in_array($tab, $tabs, true)) {
    $tab = 'profile';
}
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'profile') {
        $tab = 'profile';
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');

        if ($name === '') {
            $error = t('error_required');
        } elseif ($new !== '') {
            if (strlen($new) < 8) {
                $error = t('register_short');
            } else {
                $hashStmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
                $hashStmt->execute([$userId]);
                $hash = (string) $hashStmt->fetchColumn();
                if (!password_verify($current, $hash)) {
                    $error = t('account_wrong_password');
                } else {
                    db()->prepare('UPDATE users SET name = ?, phone = ?, password_hash = ? WHERE id = ?')
                        ->execute([$name, $phone ?: null, password_hash($new, PASSWORD_DEFAULT), $userId]);
                }
            }
        } else {
            db()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')
                ->execute([$name, $phone ?: null, $userId]);
        }

        if ($error === null) {
            flash('success', t('account_profile_saved'));
            redirect('account.php?tab=profile');
        }
    }

    if ($action === 'address_add') {
        $label = trim((string) ($_POST['label'] ?? 'Home')) ?: 'Home';
        $recipient = trim((string) ($_POST['recipient'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $line1 = trim((string) ($_POST['line1'] ?? ''));
        $line2 = trim((string) ($_POST['line2'] ?? ''));
        $city = trim((string) ($_POST['city'] ?? ''));
        $state = trim((string) ($_POST['state'] ?? ''));
        $pincode = trim((string) ($_POST['pincode'] ?? ''));
        $isDefault = !empty($_POST['is_default']) ? 1 : 0;
        if ($isDefault === 0) {
            $countStmt = db()->prepare('SELECT COUNT(*) FROM addresses WHERE user_id = ?');
            $countStmt->execute([$userId]);
            if ((int) $countStmt->fetchColumn() === 0) {
                $isDefault = 1;
            }
        }

        if ($recipient === '' || $phone === '' || $line1 === '' || $city === '' || $state === '' || $pincode === '') {
            $error = t('error_required');
            $tab = 'addresses';
        } else {
            if ($isDefault === 1) {
                db()->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')->execute([$userId]);
            }
            db()->prepare(
                'INSERT INTO addresses (user_id, label, recipient, phone, line1, line2, city, state, pincode, is_default)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$userId, $label, $recipient, $phone, $line1, $line2 ?: null, $city, $state, $pincode, $isDefault]);
            flash('success', t('account_address_saved'));
            redirect('account.php?tab=addresses');
        }
    }

    if ($action === 'address_delete') {
        db()->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?')
            ->execute([(int) ($_POST['address_id'] ?? 0), $userId]);
        flash('success', t('account_address_deleted'));
        redirect('account.php?tab=addresses');
    }

    if ($action === 'address_default') {
        $id = (int) ($_POST['address_id'] ?? 0);
        db()->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')->execute([$userId]);
        db()->prepare('UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
        flash('success', t('account_address_saved'));
        redirect('account.php?tab=addresses');
    }

    if ($action === 'plan_delete') {
        db()->prepare('DELETE FROM soil_profiles WHERE id = ? AND user_id = ?')
            ->execute([(int) ($_POST['plan_id'] ?? 0), $userId]);
        flash('success', t('account_plan_deleted'));
        redirect('account.php?tab=plans');
    }
}

$addresses = user_addresses($userId);
$plans = user_soil_plans($userId);

$orderStmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$orderStmt->execute([$userId]);
$orders = $orderStmt->fetchAll();

$orderItems = [];
if ($orders !== []) {
    $ids = array_map(static fn(array $order): int => (int) $order['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $itemStmt = db()->prepare('SELECT * FROM order_items WHERE order_id IN (' . $placeholders . ') ORDER BY id');
    $itemStmt->execute($ids);
    foreach ($itemStmt->fetchAll() as $item) {
        $orderItems[(int) $item['order_id']][] = $item;
    }
}

$advisor = advisor_data();
$active = 'account';
$pageTitle = t('account_title');
include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <p class="eyebrow"><?= e(t('account_title')) ?></p>
        <h1><?= e(t('account_hello', explode(' ', trim($user['name']))[0])) ?></h1>
        <p><?= e($user['email']) ?></p>
    </div>

    <?php if ($error !== null): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>

    <div class="account-layout">
        <nav class="account-nav" aria-label="<?= e(t('account_title')) ?>">
            <a class="<?= $tab === 'profile' ? 'is-active' : '' ?>" href="account.php?tab=profile"><?= e(t('account_profile')) ?></a>
            <a class="<?= $tab === 'orders' ? 'is-active' : '' ?>" href="account.php?tab=orders"><?= e(t('account_orders')) ?> (<?= count($orders) ?>)</a>
            <a class="<?= $tab === 'addresses' ? 'is-active' : '' ?>" href="account.php?tab=addresses"><?= e(t('account_addresses')) ?> (<?= count($addresses) ?>)</a>
            <a class="<?= $tab === 'plans' ? 'is-active' : '' ?>" href="account.php?tab=plans"><?= e(t('account_plans')) ?> (<?= count($plans) ?>)</a>
        </nav>

        <div class="account-body">
            <?php if ($tab === 'profile'): ?>
                <section class="account-panel">
                    <h2><?= e(t('account_profile')) ?></h2>
                    <form action="account.php" method="post" class="form-grid">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="profile">
                        <div class="field">
                            <label for="name"><?= e(t('account_name')) ?></label>
                            <input id="name" name="name" value="<?= e($user['name']) ?>" required>
                        </div>
                        <div class="field">
                            <label for="email"><?= e(t('account_email')) ?></label>
                            <input id="email" value="<?= e($user['email']) ?>" disabled>
                        </div>
                        <div class="field">
                            <label for="phone"><?= e(t('account_phone')) ?></label>
                            <input id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>">
                        </div>
                        <div class="field">
                            <label for="current_password"><?= e(t('account_current_password')) ?></label>
                            <input id="current_password" type="password" name="current_password" autocomplete="current-password">
                        </div>
                        <div class="field field--full">
                            <label for="new_password"><?= e(t('account_new_password')) ?></label>
                            <input id="new_password" type="password" name="new_password" autocomplete="new-password">
                        </div>
                        <div class="field field--full">
                            <button class="btn btn-primary" type="submit"><?= e(t('account_save')) ?></button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <?php if ($tab === 'orders'): ?>
                <section class="account-panel">
                    <h2><?= e(t('account_orders')) ?></h2>
                    <?php if ($orders === []): ?>
                        <div class="empty-state" style="padding:32px 18px">
                            <h3><?= e(t('account_no_orders')) ?></h3>
                            <p><?= e(t('account_no_orders_text')) ?></p>
                            <a class="btn btn-primary" href="shop.php"><?= e(t('continue_shopping')) ?></a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                            <div class="order-card">
                                <div class="order-head">
                                    <span><strong>#<?= (int) $order['id'] ?></strong><br><?= e(date('d M Y', strtotime($order['created_at']))) ?></span>
                                    <span class="status status--<?= e($order['status']) ?>"><?= e(t('status_' . $order['status'])) ?></span>
                                </div>
                                <div class="order-items">
                                    <?php foreach ($orderItems[(int) $order['id']] ?? [] as $item): ?>
                                        <div class="order-item">
                                            <span><?= e($item['product_name']) ?> <small>× <?= (int) $item['qty'] ?></small></span>
                                            <span><?= e(money((int) $item['unit_price'] * (int) $item['qty'])) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="order-foot">
                                    <span><?= e(t('order_total')) ?>: <strong><?= e(money((int) $order['total'])) ?></strong></span>
                                    <a class="link-arrow" href="order-success.php?id=<?= (int) $order['id'] ?>"><?= e(t('account_view_order')) ?></a>
                                    <a class="link-arrow" href="bill.php?id=<?= (int) $order['id'] ?>&print=1" target="_blank" rel="noopener"><?= e(t('bill_print')) ?></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ($tab === 'addresses'): ?>
                <section class="account-panel">
                    <h2><?= e(t('account_addresses')) ?></h2>
                    <?php if ($addresses === []): ?>
                        <p><?= e(t('account_no_addresses')) ?></p>
                    <?php else: ?>
                        <div class="address-grid">
                            <?php foreach ($addresses as $address): ?>
                                <div class="address-card <?= (int) $address['is_default'] === 1 ? 'is-default' : '' ?>">
                                    <h3><?= e($address['label']) ?> · <?= e($address['recipient']) ?></h3>
                                    <p><?= e($address['line1']) ?><?= $address['line2'] ? ', ' . e($address['line2']) : '' ?><br><?= e($address['city']) ?>, <?= e($address['state']) ?> <?= e($address['pincode']) ?><br><?= e($address['phone']) ?></p>
                                    <?php if ((int) $address['is_default'] === 1): ?><span class="tag"><?= e(t('account_default')) ?></span><?php endif; ?>
                                    <div class="address-actions">
                                        <?php if ((int) $address['is_default'] !== 1): ?>
                                            <form action="account.php" method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="address_default">
                                                <input type="hidden" name="address_id" value="<?= (int) $address['id'] ?>">
                                                <button class="link-button" type="submit"><?= e(t('account_make_default')) ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="account.php" method="post" data-confirm="<?= e(t('account_delete')) ?>?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="address_delete">
                                            <input type="hidden" name="address_id" value="<?= (int) $address['id'] ?>">
                                            <button class="link-button" type="submit"><?= e(t('account_delete')) ?></button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="account-panel">
                    <h2><?= e(t('account_add_address')) ?></h2>
                    <form action="account.php" method="post" class="form-grid">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="address_add">
                        <div class="field"><label for="label"><?= e(t('checkout_address_label')) ?></label><input id="label" name="label" value="Home"></div>
                        <div class="field"><label for="recipient"><?= e(t('checkout_recipient')) ?></label><input id="recipient" name="recipient" value="<?= e($user['name']) ?>" required></div>
                        <div class="field"><label for="phone"><?= e(t('checkout_phone')) ?></label><input id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>" required></div>
                        <div class="field"><label for="pincode"><?= e(t('checkout_pincode')) ?></label><input id="pincode" name="pincode" required></div>
                        <div class="field field--full"><label for="line1"><?= e(t('checkout_line1')) ?></label><input id="line1" name="line1" required></div>
                        <div class="field field--full"><label for="line2"><?= e(t('checkout_line2')) ?></label><input id="line2" name="line2"></div>
                        <div class="field"><label for="city"><?= e(t('checkout_city')) ?></label><input id="city" name="city" required></div>
                        <div class="field"><label for="state"><?= e(t('checkout_state')) ?></label><input id="state" name="state" required></div>
                        <label class="checkbox-row field--full"><input type="checkbox" name="is_default" value="1"> <?= e(t('checkout_default')) ?></label>
                        <div class="field field--full"><button class="btn btn-primary" type="submit"><?= e(t('account_add_address')) ?></button></div>
                    </form>
                </section>
            <?php endif; ?>

            <?php if ($tab === 'plans'): ?>
                <section class="account-panel">
                    <h2><?= e(t('account_plans')) ?></h2>
                    <?php if ($plans === []): ?>
                        <div class="empty-state" style="padding:32px 18px">
                            <h3><?= e(t('account_no_plans')) ?></h3>
                            <p><?= e(t('account_no_plans_text')) ?></p>
                            <a class="btn btn-primary" href="advisor.php"><?= e(t('advisor_band_cta')) ?></a>
                        </div>
                    <?php else: ?>
                        <div class="plan-grid">
                            <?php foreach ($plans as $plan): ?>
                                <?php
                                $soilName = localized($advisor['soils'][$plan['soil_key']]['name'] ?? $plan['soil_key']);
                                $cropName = localized($advisor['crops'][$plan['crop_key']]['name'] ?? $plan['crop_key']);
                                ?>
                                <div class="plan-card">
                                    <h3><?= e($cropName) ?></h3>
                                    <p><?= e($soilName) ?> · <?= e(date('d M Y', strtotime($plan['created_at']))) ?></p>
                                    <div class="address-actions">
                                        <a class="link-arrow" href="advisor.php?soil=<?= e($plan['soil_key']) ?>&crop=<?= e($plan['crop_key']) ?>"><?= e(t('view_all')) ?></a>
                                        <form action="account.php" method="post" data-confirm="<?= e(t('account_delete')) ?>?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="plan_delete">
                                            <input type="hidden" name="plan_id" value="<?= (int) $plan['id'] ?>">
                                            <button class="link-button" type="submit"><?= e(t('account_delete')) ?></button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
