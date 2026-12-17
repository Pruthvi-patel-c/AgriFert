<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

http_response_code(404);
$active = '';
$pageTitle = t('not_found_title');
include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="empty-state" style="margin:48px 0 60px">
        <p class="eyebrow">404</p>
        <h1><?= e(t('not_found_title')) ?></h1>
        <p><?= e(t('not_found_text')) ?></p>
        <a class="btn btn-primary" href="shop.php"><?= e(t('not_found_cta')) ?></a>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
