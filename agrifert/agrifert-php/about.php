<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$active = 'about';
$pageTitle = t('about_title');
$pageDescription = t('about_text');
include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="index.php"><?= e(t('breadcrumb_home')) ?></a><span>/</span>
        <span><?= e(t('nav_about')) ?></span>
    </nav>

    <section class="about-hero">
        <div>
            <p class="eyebrow"><?= e(t('nav_about')) ?></p>
            <h1><?= e(t('about_title')) ?></h1>
            <p><?= e(t('about_text')) ?></p>
            <a class="btn btn-primary" href="shop.php"><?= e(t('hero_cta')) ?></a>
        </div>
        <div class="about-art" aria-hidden="true">
            <svg viewBox="0 0 460 330" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="aboutSky" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#f4e8c9"/><stop offset="1" stop-color="#e8efdf"/>
                    </linearGradient>
                </defs>
                <rect width="460" height="330" rx="18" fill="url(#aboutSky)"/>
                <circle cx="352" cy="72" r="38" fill="#e7c375" opacity=".85"/>
                <path d="M-10 208c80-36 160-36 240 0s150 34 240 0v132H-10z" fill="#b9cdae"/>
                <path d="M-10 250c90-24 170-24 250 2s150 22 230-2v90H-10z" fill="#93b189" opacity=".75"/>
                <g stroke="#4f7552" stroke-width="2" stroke-linecap="round" opacity=".7">
                    <path d="M64 330c5-48 10-78 17-108M116 330c5-48 10-78 17-108M168 330c5-48 10-78 17-108M220 330c5-48 10-78 17-108M272 330c5-48 10-78 17-108M324 330c5-48 10-78 17-108M376 330c5-48 10-78 17-108"/>
                </g>
                <g fill="#2f5b3b">
                    <path d="M81 222c-13-5-20-15-19-27 13 3 22 12 24 24z"/>
                    <path d="M85 222c13-6 19-16 17-28-12 4-20 13-21 26z"/>
                    <path d="M85 252v-30"/>
                    <path d="M237 210c-13-5-20-15-19-27 13 3 22 12 24 24z"/>
                    <path d="M241 210c13-6 19-16 17-28-12 4-20 13-21 26z"/>
                    <path d="M241 240v-30"/>
                </g>
            </svg>
        </div>
    </section>

    <section class="section section--paper" style="border-radius:22px;border:1px solid var(--line);margin-bottom:26px">
        <div class="container">
            <div class="about-grid">
                <article class="value-card">
                    <h3><?= e(t('about_mission_title')) ?></h3>
                    <p><?= e(t('about_mission_text')) ?></p>
                </article>
                <article class="value-card">
                    <h3><?= e(t('about_tech_title')) ?></h3>
                    <p><?= e(t('about_tech_text')) ?></p>
                </article>
                <article class="value-card">
                    <h3><?= e(t('about_lang_title')) ?></h3>
                    <p><?= e(t('about_lang_text')) ?></p>
                </article>
            </div>
        </div>
    </section>

    <section class="account-panel" style="margin-bottom:30px">
        <h2><?= e(t('about_values_title')) ?></h2>
        <p><?= e(t('about_values_text')) ?></p>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
