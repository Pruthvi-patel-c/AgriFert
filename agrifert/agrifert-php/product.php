<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$product = $slug !== '' ? product_by_slug($slug) : null;

if ($product === null) {
    http_response_code(404);
    $pageTitle = t('not_found_title');
    include __DIR__ . '/includes/header.php';
    echo '<div class="container"><div class="empty-state" style="margin:48px 0"><h2>' . e(t('not_found_title')) . '</h2><p>' . e(t('not_found_text')) . '</p><a class="btn btn-primary" href="shop.php">' . e(t('not_found_cta')) . '</a></div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$stock = (int) $product['stock'];
$save = (int) $product['mrp'] - (int) $product['price'];
$related = products_query(['category' => $product['category'], 'exclude' => (int) $product['id'], 'limit' => 4]);

$active = 'shop';
$pageTitle = localized($product['name']);
$pageDescription = localized($product['short_desc']);

include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="index.php"><?= e(t('breadcrumb_home')) ?></a><span>/</span>
        <a href="shop.php"><?= e(t('breadcrumb_shop')) ?></a><span>/</span>
        <a href="shop.php?category=<?= e($product['category']) ?>"><?= e(category_label($product['category'])) ?></a><span>/</span>
        <span><?= e(localized($product['name'])) ?></span>
    </nav>

    <div class="product-layout">
        <div class="product-visual">
            <?php if ($save > 0): ?><span class="badge badge-save"><?= e(t('save')) ?> ₹<?= (int) $save ?></span><?php endif; ?>
            <?= product_art($product) ?>
        </div>

        <div class="product-detail">
            <p class="eyebrow"><?= e(category_label($product['category'])) ?></p>
            <h1><?= e(localized($product['name'])) ?></h1>
            <p class="product-sub"><?= e(localized($product['short_desc'])) ?></p>

            <div class="price-line">
                <span class="price"><?= e(money((int) $product['price'])) ?></span>
                <?php if ($save > 0): ?>
                    <span class="mrp"><?= e(money((int) $product['mrp'])) ?></span>
                    <span class="save"><?= e(t('save')) ?> ₹<?= (int) $save ?></span>
                <?php endif; ?>
                <span class="unit"><?= e(t('per_unit', $product['unit'])) ?></span>
            </div>

            <p>
                <?php if ($stock > 0): ?>
                    <span class="stock-pill <?= $stock <= 10 ? 'low' : '' ?>"><?= $stock <= 10 ? e(t('low_stock', $stock)) : e(t('in_stock')) ?></span>
                <?php else: ?>
                    <span class="stock-pill out"><?= e(t('out_of_stock')) ?></span>
                <?php endif; ?>
            </p>

            <?php if ($stock > 0): ?>
                <div class="buy-row">
                    <form action="cart.php" method="post" data-cart-form>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <input type="hidden" name="redirect" value="product.php?slug=<?= e($product['slug']) ?>">
                        <div class="qty-control" data-qty>
                            <button type="button" data-qty-down aria-label="-">−</button>
                            <input type="number" name="qty" value="1" min="1" max="20" aria-label="<?= e(t('quantity')) ?>">
                            <button type="button" data-qty-up aria-label="+">+</button>
                        </div>
                        <button class="btn btn-primary" type="submit"><?= e(t('add_to_cart')) ?></button>
                    </form>

                    <form action="cart.php" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <input type="hidden" name="qty" value="1">
                        <input type="hidden" name="redirect" value="checkout.php">
                        <button class="btn btn-ghost" type="submit"><?= e(t('buy_now')) ?></button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="info-grid">
                <div class="info-block info-block--wide">
                    <h3><?= e(t('product_description')) ?></h3>
                    <p><?= e(localized($product['description'])) ?></p>
                </div>
                <div class="info-block">
                    <h3><?= e(t('product_dose')) ?></h3>
                    <p><?= e(localized($product['dose'])) ?></p>
                </div>
                <div class="info-block">
                    <h3><?= e(t('product_crops')) ?></h3>
                    <p><?= e(localized($product['crops'])) ?></p>
                </div>
            </div>

            <p style="margin-top:18px"><a class="link-arrow" href="shop.php"><?= e(t('product_back')) ?></a></p>
        </div>
    </div>
</div>

<?php if ($related !== []): ?>
    <section class="section section--paper">
        <div class="container">
            <div class="section-head">
                <div><h2><?= e(t('product_related')) ?></h2></div>
                <a class="link-arrow" href="shop.php?category=<?= e($product['category']) ?>"><?= e(t('view_all')) ?></a>
            </div>
            <div class="product-grid">
                <?php foreach ($related as $product): ?>
                    <?php include __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
