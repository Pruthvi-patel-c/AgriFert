<?php
declare(strict_types=1);

/** @var array $product */
$stock = (int) ($product['stock'] ?? 0);
$save = (int) ($product['mrp'] ?? 0) - (int) ($product['price'] ?? 0);
?>
<article class="product-card">
    <a class="product-card-art" href="product.php?slug=<?= e($product['slug']) ?>" aria-label="<?= e(localized($product['name'])) ?>">
        <span class="product-badges">
            <?php if (!empty($product['featured'])): ?><span class="badge"><?= e(t('featured_title')) ?></span><?php endif; ?>
            <?php if ($save > 0): ?><span class="badge badge-save"><?= e(t('save')) ?> ₹<?= (int) $save ?></span><?php endif; ?>
        </span>
        <?= product_art($product) ?>
    </a>
    <div class="product-card-body">
        <h3 class="product-title"><a href="product.php?slug=<?= e($product['slug']) ?>"><?= e(localized($product['name'])) ?></a></h3>
        <p class="product-short"><?= e(localized($product['short_desc'])) ?></p>
        <div class="product-price">
            <span class="price"><?= e(money((int) $product['price'])) ?></span>
            <?php if ($save > 0): ?><span class="mrp"><?= e(money((int) $product['mrp'])) ?></span><?php endif; ?>
            <span class="unit">/ <?= e($product['unit']) ?></span>
        </div>
        <div class="card-actions">
            <?php if ($stock > 0): ?>
                <form action="cart.php" method="post" data-cart-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="qty" value="1">
                    <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">
                    <button class="btn btn-primary btn-sm" type="submit"><?= e(t('add_to_cart')) ?></button>
                </form>
            <?php else: ?>
                <span class="btn btn-ghost btn-sm" aria-disabled="true"><?= e(t('out_of_stock')) ?></span>
            <?php endif; ?>
        </div>
    </div>
</article>
