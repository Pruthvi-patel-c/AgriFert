<?php
declare(strict_types=1);

/**
 * Agrifert 2.0 — Dedicated administrator sign-in.
 *
 * Separate from login.php on purpose: a normal customer who lands on
 * admin.php is sent here, and only an account with role = 'admin'
 * (or an email in ADMIN_EMAILS) gets through.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/admin-catalog.php';

if (admin_is_admin()) {
    redirect('admin.php');
}

/** Only these pages may be the post-login destination. */
$next = 'admin.php';
$requested = (string) ($_GET['next'] ?? ($_POST['next'] ?? ''));
if ($requested !== '') {
    $path = (string) parse_url($requested, PHP_URL_PATH);
    if (in_array(basename($path), ['admin.php', 'admin-orders.php'], true)) {
        $next = basename($path);
    }
}

$denied = isset($_GET['denied']);
$error = null;
$email = trim((string) ($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $password = (string) ($_POST['password'] ?? '');
    $lockUntil = (int) ($_SESSION['admin_login_lock_until'] ?? 0);

    if ($lockUntil > time()) {
        $error = t('login_locked');
    } elseif ($email === '' || $password === '') {
        $error = t('error_required');
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $candidate = $stmt->fetch();

        if (is_array($candidate) && password_verify($password, (string) $candidate['password_hash'])) {
            if (admin_user_is_admin($candidate)) {
                unset($_SESSION['admin_login_fails'], $_SESSION['admin_login_lock_until']);
                login_user((int) $candidate['id']);
                flash('success', t('admin_login_welcome', explode(' ', trim((string) $candidate['name']))[0]));
                redirect($next);
            }

            $error = t('admin_login_denied');
        } else {
            $_SESSION['admin_login_fails'] = (int) ($_SESSION['admin_login_fails'] ?? 0) + 1;
            if ($_SESSION['admin_login_fails'] >= 5) {
                $_SESSION['admin_login_lock_until'] = time() + 300;
                $_SESSION['admin_login_fails'] = 0;
                $error = t('login_locked');
            } else {
                $error = t('admin_login_failed');
            }
        }
    }
}

$signedIn = current_user();
$active = '';
$pageTitle = t('admin_login_title');
include __DIR__ . '/includes/header.php';
?>

<div class="container auth-page">
    <div class="auth-aside">
        <div>
            <p class="eyebrow" style="color:var(--gold-soft)"><?= e(t('admin_login_eyebrow')) ?></p>
            <h2><?= e(t('admin_login_title')) ?></h2>
            <p><?= e(t('admin_login_intro')) ?></p>
        </div>
        <ul>
            <li><?= e(t('admin_login_point_items')) ?></li>
            <li><?= e(t('admin_login_point_orders')) ?></li>
            <li><?= e(t('admin_login_point_secure')) ?></li>
        </ul>
    </div>

    <div class="auth-card">
        <h1><?= e(t('admin_login_title')) ?></h1>
        <p><?= e(t('admin_login_intro')) ?></p>

        <?php if ($denied): ?>
            <div class="form-error" role="alert"><?= e(t('admin_login_notice_denied')) ?></div>
        <?php endif; ?>

        <?php if ($signedIn !== null): ?>
            <div class="form-note">
                <?= e(t('admin_login_signed_in', (string) $signedIn['email'])) ?>
                <a href="logout.php"><?= e(t('admin_login_sign_out')) ?></a>
            </div>
        <?php endif; ?>

        <?php if ($error !== null): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>

        <form action="admin-login.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="field">
                <label for="admin-email"><?= e(t('login_email')) ?></label>
                <input id="admin-email" type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required>
            </div>
            <div class="field">
                <label for="admin-password"><?= e(t('login_password')) ?></label>
                <input id="admin-password" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit"><?= e(t('admin_login_button')) ?></button>
        </form>

        <p class="auth-switch">
            <a href="login.php"><?= e(t('admin_login_customer_link')) ?></a>
        </p>
        <p class="admin-help"><?= e(t('admin_login_hint')) ?></p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
