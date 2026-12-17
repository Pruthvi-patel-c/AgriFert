<?php
declare(strict_types=1);

/**
 * Agrifert 2.0 — Admin: add and manage catalogue items with photos.
 *
 * Access: a signed-in user whose `role` is 'admin' (see sql/ai_features.sql),
 * or any account whose email is listed in ADMIN_EMAILS in config/config.php.
 *
 *   admin.php              product list + stats
 *   admin.php?action=new   add a new item (with photo upload)
 *   admin.php?action=edit&id=12
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/admin-catalog.php';

admin_require();

$user = current_user();
$action = (string) ($_GET['action'] ?? 'list');
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$error = null;
$search = trim((string) ($_GET['q'] ?? ''));

/* -------------------------------------------------------------------------
 | POST handling
 * ---------------------------------------------------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $postAction = (string) ($_POST['action'] ?? '');

    if ($postAction === 'save') {
        $editId = isset($_POST['id']) && (int) $_POST['id'] > 0 ? (int) $_POST['id'] : null;
        $file = $_FILES['image'] ?? null;

        $result = admin_save_product(
            $_POST,
            is_array($file) ? $file : null,
            $editId
        );

        if ($result['ok']) {
            flash('success', $editId === null ? t('admin_added') : t('admin_updated'));
            redirect('admin.php?action=edit&id=' . (int) $result['id']);
        }

        $error = (string) $result['error'];
        $action = $editId === null ? 'new' : 'edit';
        $id = (int) ($editId ?? 0);
    }

    if ($postAction === 'delete') {
        $deleteId = (int) ($_POST['id'] ?? 0);
        if ($deleteId > 0 && admin_delete_product($deleteId)) {
            flash('success', t('admin_deleted'));
        } else {
            flash('error', t('admin_delete_failed'));
        }
        redirect('admin.php');
    }

    if ($postAction === 'clear_image') {
        $clearId = (int) ($_POST['id'] ?? 0);
        $row = $clearId > 0 ? product_by_id($clearId) : null;
        if ($row !== null) {
            admin_delete_image($row['image_path'] ?? null);
            db()->prepare('UPDATE products SET image_path = NULL WHERE id = ?')->execute([$clearId]);
            flash('success', t('admin_image_removed'));
            redirect('admin.php?action=edit&id=' . $clearId);
        }
        redirect('admin.php');
    }
}

/* -------------------------------------------------------------------------
 | Data for the view
 * ---------------------------------------------------------------------- */

$editing = null;
if ($action === 'edit' && $id > 0) {
    $editing = product_by_id($id);
    if ($editing === null) {
        flash('error', t('admin_error_missing'));
        redirect('admin.php');
    }
}

$showForm = $action === 'new' || ($action === 'edit' && $editing !== null);
$products = $showForm ? [] : admin_list_products($search);
$stats = admin_stats();

$categories = ['fertilizers', 'seeds', 'protection', 'tools', 'organic'];
$arts = ['bag' => t('admin_art_bag'), 'bottle' => t('admin_art_bottle'), 'seed' => t('admin_art_seed'), 'tool' => t('admin_art_tool'), 'leaf' => t('admin_art_leaf')];
$tones = ['green' => t('admin_tone_green'), 'amber' => t('admin_tone_amber'), 'clay' => t('admin_tone_clay'), 'blue' => t('admin_tone_blue'), 'olive' => t('admin_tone_olive')];
$currentArt = (string) ($editing['art'] ?? 'bag');
$currentTone = (string) ($editing['tone'] ?? 'green');
if (!isset($arts[$currentArt])) {
    $currentArt = 'bag';
}
if (!isset($tones[$currentTone])) {
    $currentTone = 'green';
}

$value = static function (string $key, string $default = '') use ($editing): string {
    if ($editing === null) {
        return $default;
    }
    $raw = $editing[$key] ?? $default;

    return is_scalar($raw) ? (string) $raw : $default;
};

$localizedValue = static function (string $field, string $lang, string $default = '') use ($editing): string {
    if ($editing === null) {
        return $default;
    }
    $raw = $editing[$field] ?? null;
    if (is_array($raw)) {
        return (string) ($raw[$lang] ?? '');
    }
    return (string) $raw;
};

$active = 'admin';
$pageTitle = t('admin_title');
$pageDescription = t('admin_intro');

include __DIR__ . '/includes/header.php';
?>

<div class="container admin-page">
    <div class="admin-head">
        <div>
            <p class="eyebrow"><?= e(t('admin_eyebrow')) ?></p>
            <h1><?= e(t('admin_title')) ?></h1>
            <p class="admin-intro"><?= e(t('admin_intro')) ?></p>
        </div>
        <div class="admin-head-actions">
            <?php if ($showForm): ?>
                <a class="btn btn-ghost" href="admin.php"><?= e(t('admin_back_list')) ?></a>
            <?php else: ?>
                <a class="btn btn-ghost" href="admin-orders.php"><?= e(t('admin_orders_link')) ?></a>
                <a class="btn btn-primary" href="admin.php?action=new">+ <?= e(t('admin_add_item')) ?></a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($error !== null): ?>
        <div class="form-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!$showForm): ?>
        <div class="admin-stats">
            <div class="admin-stat"><strong><?= (int) $stats['products'] ?></strong><span><?= e(t('admin_stat_products')) ?></span></div>
            <div class="admin-stat"><strong><?= (int) $stats['with_photos'] ?></strong><span><?= e(t('admin_stat_photos')) ?></span></div>
            <a class="admin-stat" href="admin-orders.php"><strong><?= (int) $stats['orders'] ?></strong><span><?= e(t('admin_stat_orders')) ?></span></a>
            <div class="admin-stat"><strong><?= (int) $stats['customers'] ?></strong><span><?= e(t('admin_stat_customers')) ?></span></div>
        </div>

        <form class="admin-search" action="admin.php" method="get" role="search">
            <label class="sr-only" for="admin-q"><?= e(t('search')) ?></label>
            <input id="admin-q" type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('admin_search_placeholder')) ?>">
            <button class="btn btn-ghost btn-sm" type="submit"><?= e(t('search')) ?></button>
        </form>

        <?php if ($products === []): ?>
            <div class="empty-state">
                <h2><?= e(t('admin_empty_title')) ?></h2>
                <p><?= e(t('admin_empty_text')) ?></p>
                <a class="btn btn-primary" href="admin.php?action=new"><?= e(t('admin_add_item')) ?></a>
            </div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th><?= e(t('admin_col_item')) ?></th>
                            <th><?= e(t('admin_col_category')) ?></th>
                            <th><?= e(t('admin_col_price')) ?></th>
                            <th><?= e(t('admin_col_stock')) ?></th>
                            <th><?= e(t('admin_col_photo')) ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($products as $product): ?>
                        <?php $photo = admin_product_image($product); ?>
                        <tr>
                            <td>
                                <div class="admin-item">
                                    <span class="admin-thumb">
                                        <?php if ($photo !== null): ?>
                                            <img src="<?= e($photo) ?>" alt="">
                                        <?php else: ?>
                                            <?= product_art($product) ?>
                                        <?php endif; ?>
                                    </span>
                                    <span>
                                        <strong><?= e(localized($product['name'])) ?></strong>
                                        <small><?= e($product['slug']) ?></small>
                                    </span>
                                </div>
                            </td>
                            <td><?= e(category_label($product['category'])) ?></td>
                            <td><?= e(money((int) $product['price'])) ?></td>
                            <td><?= (int) $product['stock'] ?></td>
                            <td>
                                <?php if ($photo !== null): ?>
                                    <span class="pill pill-ok"><?= e(t('admin_yes')) ?></span>
                                <?php else: ?>
                                    <span class="pill"><?= e(t('admin_artwork')) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-row-actions">
                                <a class="btn btn-ghost btn-sm" href="admin.php?action=edit&id=<?= (int) $product['id'] ?>"><?= e(t('admin_edit')) ?></a>
                                <a class="btn btn-ghost btn-sm" href="product.php?slug=<?= e($product['slug']) ?>" target="_blank" rel="noopener"><?= e(t('admin_view')) ?></a>
                                <form action="admin.php" method="post" onsubmit="return confirm('<?= e(t('admin_confirm_delete')) ?>');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button class="btn btn-ghost btn-sm admin-danger" type="submit"><?= e(t('admin_delete')) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <?php
        $formTitle = $editing === null ? t('admin_new_title') : t('admin_edit_title');
        $photo = $editing !== null ? admin_product_image($editing) : null;
        ?>
        <form class="admin-form" action="admin.php" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $editing !== null ? (int) $editing['id'] : 0 ?>">

            <div class="admin-form-grid">
                <div class="admin-form-main">
                    <section class="form-section">
                        <h2><span class="step">1</span> <?= e($formTitle) ?></h2>

                        <div class="form-grid">
                            <div class="field field--full">
                                <label for="name_en"><?= e(t('admin_field_name_en')) ?> *</label>
                                <input id="name_en" name="name_en" type="text" required maxlength="160"
                                       value="<?= e($editing !== null ? $localizedValue('name', 'en') : '') ?>">
                            </div>
                            <div class="field">
                                <label for="name_hi"><?= e(t('admin_field_name_hi')) ?></label>
                                <input id="name_hi" name="name_hi" type="text" maxlength="160"
                                       value="<?= e($editing !== null ? $localizedValue('name', 'hi') : '') ?>">
                            </div>
                            <div class="field">
                                <label for="name_kn"><?= e(t('admin_field_name_kn')) ?></label>
                                <input id="name_kn" name="name_kn" type="text" maxlength="160"
                                       value="<?= e($editing !== null ? $localizedValue('name', 'kn') : '') ?>">
                            </div>

                            <div class="field">
                                <label for="category"><?= e(t('admin_field_category')) ?></label>
                                <select id="category" name="category">
                                    <?php $currentCategory = $editing['category'] ?? 'fertilizers'; ?>
                                    <?php foreach ($categories as $key): ?>
                                        <option value="<?= e($key) ?>" <?= $currentCategory === $key ? 'selected' : '' ?>><?= e(category_label($key)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="unit"><?= e(t('admin_field_unit')) ?></label>
                                <input id="unit" name="unit" type="text" maxlength="40" placeholder="1 kg"
                                       value="<?= e($value('unit')) ?>">
                            </div>

                            <div class="field">
                                <label for="price"><?= e(t('admin_field_price')) ?> *</label>
                                <input id="price" name="price" type="number" min="1" step="1" required
                                       value="<?= e($value('price')) ?>">
                            </div>
                            <div class="field">
                                <label for="mrp"><?= e(t('admin_field_mrp')) ?></label>
                                <input id="mrp" name="mrp" type="number" min="0" step="1"
                                       value="<?= e($value('mrp')) ?>">
                            </div>

                            <div class="field">
                                <label for="stock"><?= e(t('admin_field_stock')) ?></label>
                                <input id="stock" name="stock" type="number" min="0" step="1"
                                       value="<?= e($editing !== null ? (string) $editing['stock'] : '0') ?>">
                            </div>
                            <div class="field">
                                <label for="slug"><?= e(t('admin_field_slug')) ?></label>
                                <input id="slug" name="slug" type="text" maxlength="100" placeholder="<?= e(t('admin_slug_hint')) ?>"
                                       value="<?= e($value('slug')) ?>">
                            </div>
                        </div>
                    </section>

                    <section class="form-section">
                        <h2><span class="step">2</span> <?= e(t('admin_section_text')) ?></h2>
                        <div class="form-grid">
                            <div class="field field--full">
                                <label for="short_en"><?= e(t('admin_field_short_en')) ?></label>
                                <input id="short_en" name="short_en" type="text" maxlength="200"
                                       value="<?= e($editing !== null ? $localizedValue('short_desc', 'en') : '') ?>">
                            </div>
                            <div class="field">
                                <label for="short_hi"><?= e(t('admin_field_short_hi')) ?></label>
                                <input id="short_hi" name="short_hi" type="text" maxlength="200"
                                       value="<?= e($editing !== null ? $localizedValue('short_desc', 'hi') : '') ?>">
                            </div>
                            <div class="field">
                                <label for="short_kn"><?= e(t('admin_field_short_kn')) ?></label>
                                <input id="short_kn" name="short_kn" type="text" maxlength="200"
                                       value="<?= e($editing !== null ? $localizedValue('short_desc', 'kn') : '') ?>">
                            </div>

                            <div class="field field--full">
                                <label for="desc_en"><?= e(t('admin_field_desc_en')) ?></label>
                                <textarea id="desc_en" name="desc_en" rows="4"><?= e($editing !== null ? $localizedValue('description', 'en') : '') ?></textarea>
                            </div>
                            <div class="field">
                                <label for="desc_hi"><?= e(t('admin_field_desc_hi')) ?></label>
                                <textarea id="desc_hi" name="desc_hi" rows="3"><?= e($editing !== null ? $localizedValue('description', 'hi') : '') ?></textarea>
                            </div>
                            <div class="field">
                                <label for="desc_kn"><?= e(t('admin_field_desc_kn')) ?></label>
                                <textarea id="desc_kn" name="desc_kn" rows="3"><?= e($editing !== null ? $localizedValue('description', 'kn') : '') ?></textarea>
                            </div>

                            <div class="field field--full">
                                <label for="dose_en"><?= e(t('admin_field_dose')) ?></label>
                                <input id="dose_en" name="dose_en" type="text" maxlength="300"
                                       value="<?= e($editing !== null ? $localizedValue('dose', 'en') : '') ?>">
                            </div>
                            <div class="field field--full">
                                <label for="crops_en"><?= e(t('admin_field_crops')) ?></label>
                                <input id="crops_en" name="crops_en" type="text" maxlength="200"
                                       value="<?= e($editing !== null ? $localizedValue('crops', 'en') : '') ?>">
                            </div>
                            <input type="hidden" name="dose_hi" value="<?= e($editing !== null ? $localizedValue('dose', 'hi') : '') ?>">
                            <input type="hidden" name="dose_kn" value="<?= e($editing !== null ? $localizedValue('dose', 'kn') : '') ?>">
                            <input type="hidden" name="crops_hi" value="<?= e($editing !== null ? $localizedValue('crops', 'hi') : '') ?>">
                            <input type="hidden" name="crops_kn" value="<?= e($editing !== null ? $localizedValue('crops', 'kn') : '') ?>">
                        </div>
                    </section>
                </div>

                <aside class="admin-form-side">
                    <section class="form-section">
                        <h2><span class="step">3</span> <?= e(t('admin_section_photo')) ?></h2>

                        <?php if ($photo !== null): ?>
                            <div class="admin-photo-preview">
                                <img src="<?= e($photo) ?>" alt="<?= e(t('admin_section_photo')) ?>">
                            </div>
                        <?php else: ?>
                            <div class="admin-photo-preview admin-photo-empty">
                                <?= $editing !== null ? product_art($editing) : '' ?>
                                <p><?= e(t('admin_photo_none')) ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="field" style="margin-top:14px">
                            <label for="image"><?= e(t('admin_field_photo')) ?></label>
                            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
                            <small class="admin-help"><?= e(t('admin_photo_help')) ?></small>
                        </div>

                        <?php if ($photo !== null): ?>
                            <p class="admin-remove-photo">
                                <button class="btn btn-ghost btn-sm admin-danger" type="submit" form="clear-image-form"><?= e(t('admin_remove_photo')) ?></button>
                            </p>
                        <?php endif; ?>

                        <div class="field" style="margin-top:14px">
                            <label><?= e(t('admin_field_art')) ?></label>
                            <div class="art-picker">
                                <?php foreach ($arts as $key => $label): ?>
                                    <label class="art-choice">
                                        <input type="radio" name="art" value="<?= e($key) ?>" <?= $currentArt === $key ? 'checked' : '' ?>>
                                        <?= product_art(['art' => $key, 'tone' => $currentTone ?? 'green']) ?>
                                        <span><?= e($label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <small class="admin-help"><?= e(t('admin_art_help')) ?></small>
                        </div>

                        <div class="field" style="margin-top:14px">
                            <label for="tone"><?= e(t('admin_field_tone')) ?></label>
                            <select id="tone" name="tone">
                                <?php foreach ($tones as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $currentTone === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="checkbox-row" style="margin-top:14px">
                            <input id="featured" name="featured" type="checkbox" value="1" <?= !empty($editing['featured']) ? 'checked' : '' ?>>
                            <label for="featured"><?= e(t('admin_field_featured')) ?></label>
                        </div>
                    </section>

                    <section class="form-section admin-save">
                        <button class="btn btn-primary btn-block" type="submit">
                            <?= e($editing === null ? t('admin_publish') : t('admin_save_changes')) ?>
                        </button>
                        <a class="btn btn-ghost btn-block" href="admin.php" style="margin-top:8px"><?= e(t('common_cancel')) ?></a>
                    </section>
                </aside>
            </div>
        </form>

        <?php if ($photo !== null): ?>
            <form id="clear-image-form" action="admin.php" method="post" hidden>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="clear_image">
                <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
(function () {
    var category = document.getElementById('category');
    var idField = document.querySelector('input[name="id"]');
    if (!category || !idField || idField.value !== '0') {
        return;
    }

    var icons = { fertilizers: 'bag', seeds: 'seed', protection: 'bottle', tools: 'tool', organic: 'leaf' };

    category.addEventListener('change', function () {
        var want = icons[category.value];
        if (!want) {
            return;
        }
        var input = document.querySelector('input[name="art"][value="' + want + '"]');
        if (input) {
            input.checked = true;
        }
    });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
