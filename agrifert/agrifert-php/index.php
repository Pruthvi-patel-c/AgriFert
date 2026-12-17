<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$active = 'home';
$pageTitle = t('brand') . ' — ' . t('tagline');
$pageDescription = t('hero_text');

$featured = products_query(['featured' => 1, 'limit' => 8]);
$counts = [];
foreach (db()->query('SELECT category, COUNT(*) AS total FROM products GROUP BY category') as $row) {
    $counts[$row['category']] = (int) $row['total'];
}

$categories = [
    ['key' => 'fertilizers', 'text' => 'cat_fertilizers_text'],
    ['key' => 'seeds', 'text' => 'cat_seeds_text'],
    ['key' => 'protection', 'text' => 'cat_protection_text'],
    ['key' => 'tools', 'text' => 'cat_tools_text'],
    ['key' => 'organic', 'text' => 'cat_organic_text'],
];

include __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="hero-kicker"><?= e(t('hero_kicker')) ?></p>
            <h1><?= e(t('hero_title')) ?></h1>
            <p class="hero-lead"><?= e(t('hero_text')) ?></p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="shop.php"><?= e(t('hero_cta')) ?></a>
                <a class="btn btn-ghost" href="advisor.php"><?= e(t('hero_cta2')) ?></a>
            </div>
            <p class="hero-note"><?= e(t('hero_note')) ?></p>

            <div class="stats-row">
                <div class="stat"><strong><?= count(products_query()) ?>+</strong><span><?= e(t('stat_products')) ?></span></div>
                <div class="stat"><strong>3</strong><span><?= e(t('stat_languages')) ?></span></div>
                <div class="stat"><strong>6–9</strong><span><?= e(t('stat_support')) ?></span></div>
                <div class="stat"><strong>₹999+</strong><span><?= e(t('stat_delivery')) ?></span></div>
            </div>
        </div>

        <div class="hero-art" aria-hidden="true">
            <svg viewBox="0 0 560 570" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="heroSky" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#f4e8c9"/>
                        <stop offset="1" stop-color="#e8efdf"/>
                    </linearGradient>
                    <linearGradient id="heroField" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#c6d7b6"/>
                        <stop offset="1" stop-color="#9fbb92"/>
                    </linearGradient>
                </defs>
                <rect width="560" height="570" fill="url(#heroSky)"/>
                <circle cx="430" cy="112" r="54" fill="#e7c375" opacity=".9"/>
                <circle cx="430" cy="112" r="78" fill="none" stroke="#e7c375" stroke-width="1" opacity=".45"/>
                <path d="M-20 330c95-48 185-48 290 0s190 46 310-6v266H-20z" fill="url(#heroField)"/>
                <path d="M-20 382c105-30 200-30 300 4s190 30 300-2v206H-20z" fill="#8fae83" opacity=".6"/>
                <g stroke="#4f7552" stroke-width="2.4" stroke-linecap="round" opacity=".55">
                    <path d="M60 570c8-74 15-118 24-164M118 570c8-74 15-118 24-164M176 570c8-74 15-118 24-164M234 570c8-74 15-118 24-164M292 570c8-74 15-118 24-164M350 570c8-74 15-118 24-164M408 570c8-74 15-118 24-164M466 570c8-74 15-118 24-164"/>
                </g>
                <g fill="#3f6b45">
                    <path d="M92 438c-18-6-28-20-27-38 18 4 30 16 33 34z"/>
                    <path d="M96 438c18-8 26-22 24-40-17 6-28 19-30 36z"/>
                    <path d="M96 476v-42"/>
                    <path d="M208 420c-17-6-27-19-26-36 17 4 29 15 32 32z"/>
                    <path d="M212 420c17-8 25-21 23-38-16 6-27 18-29 34z"/>
                    <path d="M212 456v-40"/>
                    <path d="M344 404c-19-7-29-21-28-40 19 5 31 17 34 36z"/>
                    <path d="M348 404c19-8 28-23 25-42-18 7-29 20-31 38z"/>
                    <path d="M348 444v-44"/>
                </g>
                <g fill="none" stroke="#3f6b45" stroke-width="2.2" stroke-linecap="round" opacity=".75">
                    <path d="M92 438v38M208 420v36M344 404v40"/>
                </g>
                <g fill="#f6f1e3">
                    <circle cx="150" cy="96" r="3"/><circle cx="196" cy="132" r="2"/><circle cx="92" cy="150" r="2.4"/><circle cx="300" cy="82" r="2"/>
                </g>
            </svg>
            <div class="hero-stamp">
                <strong><?= e(t('brand')) ?></strong>
                <?= e(t('footer_tagline')) ?>
            </div>
        </div>
    </div>
</section>

<section class="section section--paper">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow"><?= e(t('categories_title')) ?></p>
                <h2><?= e(t('categories_title')) ?></h2>
                <p><?= e(t('categories_text')) ?></p>
            </div>
            <a class="link-arrow" href="shop.php"><?= e(t('view_all')) ?></a>
        </div>

        <div class="category-grid">
            <?php foreach ($categories as $category): ?>
                <a class="category-card" href="shop.php?category=<?= e($category['key']) ?>">
                    <?= category_icon($category['key']) ?>
                    <strong><?= e(category_label($category['key'])) ?></strong>
                    <small><?= e(t($category['text'])) ?></small>
                    <?php $catCount = (int) ($counts[$category['key']] ?? 0); ?>
                    <span class="cat-count"><?= e($catCount === 1 ? t('results_one', $catCount) : t('results_many', $catCount)) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow"><?= e(t('featured_title')) ?></p>
                <h2><?= e(t('featured_title')) ?></h2>
                <p><?= e(t('featured_text')) ?></p>
            </div>
            <a class="link-arrow" href="shop.php"><?= e(t('view_all')) ?></a>
        </div>

        <div class="product-grid">
            <?php foreach ($featured as $product): ?>
                <?php include __DIR__ . '/includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <div class="advisor-band">
            <div>
                <p class="eyebrow"><?= e(t('advisor_band_kicker')) ?></p>
                <h2><?= e(t('advisor_band_title')) ?></h2>
                <p><?= e(t('advisor_band_text')) ?></p>
            </div>
            <div class="advisor-band-actions">
                <a class="btn btn-gold" href="advisor.php"><?= e(t('advisor_band_cta')) ?></a>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container trust-grid">
        <div class="trust-item"><h3><?= e(t('trust_1_title')) ?></h3><p><?= e(t('trust_1_text')) ?></p></div>
        <div class="trust-item"><h3><?= e(t('trust_2_title')) ?></h3><p><?= e(t('trust_2_text')) ?></p></div>
        <div class="trust-item"><h3><?= e(t('trust_3_title')) ?></h3><p><?= e(t('trust_3_text')) ?></p></div>
        <div class="trust-item"><h3><?= e(t('trust_4_title')) ?></h3><p><?= e(t('trust_4_text')) ?></p></div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
