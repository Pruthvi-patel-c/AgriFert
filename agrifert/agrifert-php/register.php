<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect('account.php');
}

$error = null;
$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if ($name === '' || $email === '' || $password === '' || $confirm === '') {
        $error = t('error_required');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('error_email');
    } elseif (strlen($password) < 8) {
        $error = t('register_short');
    } elseif ($password !== $confirm) {
        $error = t('register_mismatch');
    } else {
        $exists = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetchColumn()) {
            $error = t('register_exists');
        } else {
            try {
                $insert = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
                $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int) db()->lastInsertId();
                login_user($userId);
                flash('success', t('account_hello', explode(' ', $name)[0]));
                redirect('account.php');
            } catch (PDOException $exception) {
                $error = $exception->getCode() === '23000' ? t('register_exists') : t('error_required');
            }
        }
    }
}

$active = '';
$pageTitle = t('register_title');
include __DIR__ . '/includes/header.php';
?>

<div class="container auth-page">
    <div class="auth-aside">
        <div>
            <p class="eyebrow" style="color:var(--gold-soft)"><?= e(t('brand')) ?></p>
            <h2><?= e(t('register_title')) ?></h2>
            <p><?= e(t('register_text')) ?></p>
        </div>
        <ul>
            <li><?= e(t('trust_3_title')) ?></li>
            <li><?= e(t('trust_4_title')) ?></li>
            <li><?= e(t('advisor_band_kicker')) ?></li>
        </ul>
    </div>

    <div class="auth-card">
        <h1><?= e(t('register_title')) ?></h1>
        <p><?= e(t('register_text')) ?></p>

        <?php if ($error !== null): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>

        <form action="register.php" method="post">
            <?= csrf_field() ?>
            <div class="field">
                <label for="name"><?= e(t('register_name')) ?></label>
                <input id="name" name="name" value="<?= e($name) ?>" autocomplete="name" required>
            </div>
            <div class="field">
                <label for="email"><?= e(t('register_email')) ?></label>
                <input id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
            </div>
            <div class="field">
                <label for="password"><?= e(t('register_password')) ?></label>
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required>
            </div>
            <div class="field">
                <label for="confirm"><?= e(t('register_confirm')) ?></label>
                <input id="confirm" type="password" name="confirm" autocomplete="new-password" minlength="8" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit"><?= e(t('register_button')) ?></button>
        </form>

        <p class="auth-switch"><?= e(t('register_have_account')) ?> <a href="login.php"><?= e(t('register_login_link')) ?></a></p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
