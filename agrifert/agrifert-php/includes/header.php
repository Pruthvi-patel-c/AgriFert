<?php
declare(strict_types=1);

if (!function_exists('current_user')) {
    require_once __DIR__ . '/bootstrap.php';
}

$pageTitle = $pageTitle ?? t('brand');
$pageDescription = $pageDescription ?? t('tagline');
$active = $active ?? '';
$user = current_user();
$cartCount = cart_count();
$flashes = take_flashes();
$here = basename($_SERVER['PHP_SELF'] ?? 'index.php');

$langCode = current_lang();
$langLabels = ['en' => 'EN', 'hi' => 'हिं', 'kn' => 'ಕ'];
?>
<!doctype html>
<html lang="<?= e($langCode) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(t('brand')) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Devanagari:wght@400;600;700&family=Noto+Serif+Kannada:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/chatbot.css">
    <?php foreach (($extraCss ?? []) as $extraStylesheet): ?>
        <link rel="stylesheet" href="<?= e($extraStylesheet) ?>">
    <?php endforeach; ?>
</head>
<body>
<a class="skip-link" href="#main"><?= e(t('nav_home')) ?></a>

<header class="site-header">
    <div class="top-strip">
        <div class="container top-strip-inner">
            <span><?= e(t('cart_free_note', (string) FREE_SHIPPING_AT)) ?></span>
            <span class="top-strip-right"><?= e(t('hero_note')) ?></span>
        </div>
    </div>

    <div class="header-main container">
        <button class="menu-toggle" type="button" aria-label="<?= e(t('menu')) ?>" aria-expanded="false" aria-controls="mobile-nav">
            <span></span><span></span><span></span>
        </button>

        <a class="brand" href="index.php" aria-label="<?= e(t('brand')) ?>">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M24 43c0-13 6-23 18-28-1 14-7 24-18 28z" fill="currentColor"/>
                    <path d="M24 43c-2-10-8-17-17-21 1 9 7 17 17 21z" fill="currentColor" opacity=".62"/>
                    <path d="M24 43V18" stroke="#f8f5ee" stroke-width="2.2" stroke-linecap="round" opacity=".7"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong><?= e(t('brand')) ?></strong>
                <small><?= e(t('tagline')) ?></small>
            </span>
        </a>

        <form class="header-search" action="shop.php" method="get" role="search">
            <label class="sr-only" for="q"><?= e(t('search')) ?></label>
            <input id="q" type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="<?= e(t('search_placeholder')) ?>">
            <button type="submit" aria-label="<?= e(t('search')) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4.5 4.5"/></svg>
            </button>
        </form>

        <div class="header-actions">
            <details class="lang-menu">
                <summary aria-label="<?= e(t('language')) ?>"><?= e($langLabels[$langCode]) ?></summary>
                <div class="lang-menu-list">
                    <?php foreach ($langLabels as $code => $label): ?>
                        <a href="<?= e($here . current_qs(['lang' => $code])) ?>" hreflang="<?= e($code) ?>" <?= $code === $langCode ? 'aria-current="true"' : '' ?>><?= e(t('lang_' . $code)) ?></a>
                    <?php endforeach; ?>
                </div>
            </details>

            <?php if ($user !== null): ?>
                <a class="action-link account-link" href="account.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 21c.8-4 3.6-6 7.5-6s6.7 2 7.5 6"/></svg>
                    <span><?= e(explode(' ', trim($user['name']))[0]) ?></span>
                </a>
                <form class="logout-form" action="logout.php" method="post">
                    <?= csrf_field() ?>
                    <button class="link-button" type="submit" title="<?= e(t('nav_logout')) ?>"><?= e(t('nav_logout')) ?></button>
                </form>
            <?php else: ?>
                <a class="action-link account-link" href="login.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 21c.8-4 3.6-6 7.5-6s6.7 2 7.5 6"/></svg>
                    <span><?= e(t('nav_login')) ?></span>
                </a>
            <?php endif; ?>

            <a class="action-link cart-link" href="cart.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.6L21 8H6"/><circle cx="10" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/></svg>
                <span><?= e(t('cart')) ?></span>
                <?php if ($cartCount > 0): ?><b class="cart-badge"><?= (int) $cartCount ?></b><?php endif; ?>
            </a>
        </div>
    </div>

    <nav class="main-nav" aria-label="<?= e(t('menu')) ?>">
        <div class="container nav-inner">
            <ul>
                <li><a class="<?= $active === 'home' ? 'is-active' : '' ?>" href="index.php"><?= e(t('nav_home')) ?></a></li>
                <li><a class="<?= $active === 'shop' ? 'is-active' : '' ?>" href="shop.php"><?= e(t('nav_shop')) ?></a></li>
                <li class="nav-has-menu">
                    <a class="<?= $active === 'advisor' ? 'is-active' : '' ?>" href="advisor.php"><?= e(t('nav_advisor')) ?></a>
                </li>
                <li><a class="<?= $active === 'assistant' ? 'is-active' : '' ?>" href="assistant.php"><?= e(t('nav_assistant')) ?></a></li>
                <?php if (admin_access()): ?>
                    <li><a class="<?= $active === 'admin' ? 'is-active' : '' ?>" href="admin.php"><?= e(t('nav_admin')) ?></a></li>
                    <li><a class="<?= $active === 'admin-orders' ? 'is-active' : '' ?>" href="admin-orders.php"><?= e(t('nav_orders')) ?></a></li>
                <?php endif; ?>
                <li><a class="<?= $active === 'about' ? 'is-active' : '' ?>" href="about.php"><?= e(t('nav_about')) ?></a></li>
            </ul>
            <div class="nav-side">
                <a href="shop.php?category=fertilizers"><?= e(t('cat_fertilizers')) ?></a>
                <a href="shop.php?category=seeds"><?= e(t('cat_seeds')) ?></a>
                <a href="shop.php?category=organic"><?= e(t('cat_organic')) ?></a>
                <a class="nav-advisor" href="advisor.php"><?= e(t('advisor_band_cta')) ?> →</a>
            </div>
        </div>
    </nav>

    <div class="mobile-nav" id="mobile-nav" hidden>
        <nav aria-label="<?= e(t('menu')) ?>">
            <a href="index.php"><?= e(t('nav_home')) ?></a>
            <a href="shop.php"><?= e(t('nav_shop')) ?></a>
            <a href="advisor.php"><?= e(t('nav_advisor')) ?></a>
            <a href="assistant.php"><?= e(t('nav_assistant')) ?></a>
            <?php if (admin_access()): ?>
                <a href="admin.php"><?= e(t('nav_admin')) ?></a>
                <a href="admin-orders.php"><?= e(t('nav_orders')) ?></a>
            <?php endif; ?>
            <a href="about.php"><?= e(t('nav_about')) ?></a>
            <a href="cart.php"><?= e(t('cart')) ?> (<?= (int) $cartCount ?>)</a>
            <?php if ($user !== null): ?>
                <a href="account.php"><?= e(t('nav_account')) ?></a>
            <?php else: ?>
                <a href="login.php"><?= e(t('nav_login')) ?></a>
                <a href="register.php"><?= e(t('nav_register')) ?></a>
            <?php endif; ?>
            <div class="mobile-langs">
                <?php foreach ($langLabels as $code => $label): ?>
                    <a href="<?= e($here . current_qs(['lang' => $code])) ?>" <?= $code === $langCode ? 'aria-current="true"' : '' ?>><?= e(t('lang_' . $code)) ?></a>
                <?php endforeach; ?>
            </div>
        </nav>
    </div>
</header>

<main id="main">
    <?php if ($flashes !== []): ?>
        <div class="container flash-stack" role="status">
            <?php foreach ($flashes as $flash): ?>
                <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
