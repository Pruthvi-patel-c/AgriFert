<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect('account.php');
}

$next = (string) ($_GET['next'] ?? ($_POST['next'] ?? 'account.php'));
if ($next === '' || preg_match('#^https?://#i', $next) || str_starts_with($next, '//') || str_contains($next, "\n")) {
    $next = 'account.php';
}

$error = null;
$email = trim((string) ($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $password = (string) ($_POST['password'] ?? '');
    $lockUntil = (int) ($_SESSION['login_lock_until'] ?? 0);

    if ($lockUntil > time()) {
        $error = t('login_locked');
    } elseif ($email === '' || $password === '') {
        $error = t('error_required');
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            unset($_SESSION['login_fails'], $_SESSION['login_lock_until']);
            login_user((int) $user['id']);
            flash('success', t('account_hello', explode(' ', trim($user['name']))[0]));
            redirect($next);
        }

        $_SESSION['login_fails'] = (int) ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= 5) {
            $_SESSION['login_lock_until'] = time() + 300;
            $_SESSION['login_fails'] = 0;
            $error = t('login_locked');
        } else {
            $error = t('login_failed');
        }
    }
}

$active = '';
$pageTitle = t('login_title');
include __DIR__ . '/includes/header.php';
?>

<div class="container auth-page">
    <div class="auth-aside">
        <div>
            <p class="eyebrow" style="color:var(--gold-soft)"><?= e(t('brand')) ?></p>
            <h2><?= e(t('tagline')) ?></h2>
            <p><?= e(t('login_text')) ?></p>
        </div>
        <ul>
            <li><?= e(t('trust_1_title')) ?></li>
            <li><?= e(t('trust_2_title')) ?></li>
            <li><?= e(t('trust_4_title')) ?></li>
        </ul>
    </div>

    <div class="auth-card">
        <h1><?= e(t('login_title')) ?></h1>
        <p><?= e(t('login_text')) ?></p>

        <?php if ($error !== null): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>

        <form action="login.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="field">
                <label for="email"><?= e(t('login_email')) ?></label>
                <input id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
            </div>
            <div class="field">
                <label for="password"><?= e(t('login_password')) ?></label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit"><?= e(t('login_button')) ?></button>
        </form>

        <p class="auth-switch"><?= e(t('login_no_account')) ?> <a href="register.php"><?= e(t('login_register_link')) ?></a></p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
