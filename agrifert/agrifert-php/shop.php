<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$allowedCategories = ['fertilizers', 'seeds', 'protection', 'tools', 'organic'];
$category = isset($_GET['category']) ? (string) $_GET['category'] : '';
$category = in_array($category, $allowedCategories, true) ? $category : '';
$q = trim((string) ($_GET['q'] ?? ''));
$sort = (string) ($_GET['sort'] ?? 'featured');
$sort = in_array($sort, ['featured', 'price_asc', 'price_desc', 'name'], true) ? $sort : 'featured';

$products = products_query(['category' => $category, 'q' => $q, 'sort' => $sort]);
$count = count($products);

$counts = [];
foreach (db()->query('SELECT category, COUNT(*) AS total FROM products GROUP BY category') as $row) {
    $counts[$row['category']] = (int) $row['total'];
}

$active = 'shop';
$pageTitle = t('shop_title');
$pageDescription = t('shop_text');

include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="index.php"><?= e(t('breadcrumb_home')) ?></a><span>/</span>
        <a href="shop.php"><?= e(t('breadcrumb_shop')) ?></a>
        <?php if ($category !== ''): ?><span>/</span><span><?= e(category_label($category)) ?></span><?php endif; ?>
    </nav>

    <div class="page-head">
        <h1><?= $category !== '' ? e(category_label($category)) : e(t('shop_title')) ?></h1>
        <p><?= e(t('shop_text')) ?></p>
    </div>

    <div class="shop-toolbar">
        <div class="filter-pills">
            <a class="<?= $category === '' ? 'is-active' : '' ?>" href="shop.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>"><?= e(t('filter_all')) ?></a>
            <?php foreach ($allowedCategories as $key): ?>
                <?php
                $params = ['category' => $key];
                if ($q !== '') { $params['q'] = $q; }
                ?>
                <a class="<?= $category === $key ? 'is-active' : '' ?>" href="shop.php?<?= e(http_build_query($params)) ?>">
                    <?= e(category_label($key)) ?> <small>(<?= (int) ($counts[$key] ?? 0) ?>)</small>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="toolbar-right">
            <span class="result-count"><?= e($count === 1 ? t('results_one', $count) : t('results_many', $count)) ?></span>
            <form action="shop.php" method="get">
                <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
                <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                <label for="sort"><?= e(t('sort_label')) ?></label>
                <select id="sort" name="sort" data-auto-submit>
                    <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>><?= e(t('sort_featured')) ?></option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>><?= e(t('sort_price_low')) ?></option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>><?= e(t('sort_price_high')) ?></option>
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>><?= e(t('sort_name')) ?></option>
                </select>
            </form>
        </div>
    </div>

    <?php if ($products === []): ?>
        <div class="empty-state">
            <h2><?= e(t('no_products')) ?></h2>
            <p><?= e(t('no_products_text')) ?></p>
            <a class="btn btn-primary" href="shop.php"><?= e(t('clear_filters')) ?></a>
        </div>
    <?php else: ?>
        <div class="product-grid product-grid--shop">
            <?php foreach ($products as $product): ?>
                <?php include __DIR__ . '/includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
