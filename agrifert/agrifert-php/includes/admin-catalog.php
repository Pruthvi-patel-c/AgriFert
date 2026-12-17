<?php
declare(strict_types=1);

/**
 * Agrifert 2.0 — Admin catalogue helpers.
 *
 * Everything here is additive: it reads and writes the existing `products`
 * table through prepared statements and stores uploaded photos in
 * uploads/products/. Nothing outside the admin area depends on this file.
 */

if (!function_exists('current_user')) {
    require_once __DIR__ . '/functions.php';
}

const ADMIN_IMAGE_DIR = __DIR__ . '/../uploads/products';
const ADMIN_IMAGE_URL = 'uploads/products/';
const ADMIN_IMAGE_MAX_BYTES = 5 * 1024 * 1024;

/* -------------------------------------------------------------------------
 | Access control
 * ---------------------------------------------------------------------- */

/**
 * True when the signed-in user is an administrator.
 *
 * Checks the `role` column added by sql/ai_features.sql first, then falls back
 * to the ADMIN_EMAILS list in config/config.php so a fresh install works
 * before anyone has been promoted to 'admin'.
 */
function admin_is_admin(): bool
{
    return admin_access();
}

/**
 * True when the given user row is an administrator, without relying on the
 * session. Used by the admin sign-in page before the session is created.
 */
function admin_user_is_admin(array $user): bool
{
    try {
        $stmt = db()->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([(int) ($user['id'] ?? 0)]);
        if ($stmt->fetchColumn() === 'admin') {
            return true;
        }
    } catch (Throwable $e) {
        // Older schema without the role column — fall back to the email list.
    }

    $admins = array_filter(
        array_map('trim', explode(',', ADMIN_EMAILS)),
        static fn(string $value): bool => $value !== ''
    );

    return in_array(
        strtolower((string) ($user['email'] ?? '')),
        array_map('strtolower', $admins),
        true
    );
}

/**
 * Gate for every admin page.
 *
 * Visitors who are not signed in, and customers without the admin role, are
 * both sent to the dedicated admin sign-in page (never to the shop front).
 */
function admin_require(): void
{
    $user = current_user();

    if ($user === null) {
        $target = basename((string) ($_SERVER['PHP_SELF'] ?? 'admin.php'));

        redirect('admin-login.php?next=' . urlencode($target));
    }

    if (!admin_user_is_admin($user)) {
        redirect('admin-login.php?denied=1');
    }
}

/** Promote an existing account to administrator (used by admin.php?promote). */
function admin_grant_role(int $userId): void
{
    try {
        db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute(['admin', $userId]);
    } catch (Throwable $e) {
        // Older schema without the role column: nothing to do.
    }
}

/* -------------------------------------------------------------------------
 | Slugs
 * ---------------------------------------------------------------------- */

function admin_slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');

    return $text === '' ? 'product' : substr($text, 0, 80);
}

function admin_unique_slug(string $base, ?int $ignoreId = null): string
{
    $slug = admin_slugify($base);
    $candidate = $slug;
    $i = 2;

    while (true) {
        $sql = 'SELECT id FROM products WHERE slug = ?';
        $params = [$candidate];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreId;
        }
        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        if ($stmt->fetchColumn() === false) {
            return $candidate;
        }
        $candidate = $slug . '-' . $i;
        $i++;
    }
}

/* -------------------------------------------------------------------------
 | Images
 * ---------------------------------------------------------------------- */

/** Public URL for a product photo, or null when the SVG artwork is used. */
function admin_product_image(array $product): ?string
{
    $path = trim((string) ($product['image_path'] ?? ''));

    return $path === '' ? null : $path;
}

/**
 * Validate and store an uploaded product photo.
 *
 * @return array{ok: bool, path?: string, error?: string}
 */
function admin_store_image(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => t('admin_image_failed')];
    }

    if (($file['size'] ?? 0) < 1 || (int) $file['size'] > ADMIN_IMAGE_MAX_BYTES) {
        return ['ok' => false, 'error' => t('admin_image_too_large')];
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => t('admin_image_failed')];
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    // Prefer fileinfo, fall back to the image header when it is not installed.
    $dims = @getimagesize($file['tmp_name']);
    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
    }
    if ($mime === '' && $dims !== false) {
        $mime = (string) ($dims['mime'] ?? '');
    }

    $ext = $allowed[$mime] ?? null;

    if ($ext === null) {
        return ['ok' => false, 'error' => t('admin_image_format')];
    }

    if ($dims === false || (int) $dims[0] < 120 || (int) $dims[1] < 120) {
        return ['ok' => false, 'error' => t('admin_image_small')];
    }

    if (!is_dir(ADMIN_IMAGE_DIR) && !@mkdir(ADMIN_IMAGE_DIR, 0775, true) && !is_dir(ADMIN_IMAGE_DIR)) {
        return ['ok' => false, 'error' => t('admin_image_dir')];
    }

    $name = 'product-' . date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    $target = ADMIN_IMAGE_DIR . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['ok' => false, 'error' => t('admin_image_failed')];
    }

    @chmod($target, 0644);

    // Re-encode when GD is available: strips anything hidden in the file and
    // keeps product photos to a sensible size.
    if (function_exists('imagecreatefromstring')) {
        $image = @imagecreatefromstring((string) file_get_contents($target));
        if ($image !== false) {
            $quality = 86;
            if ($ext === 'jpg') {
                @imagejpeg($image, $target, $quality);
            } elseif ($ext === 'png') {
                @imagepng($image, $target, 6);
            } elseif ($ext === 'webp' && function_exists('imagewebp')) {
                @imagewebp($image, $target, $quality);
            }
            imagedestroy($image);
        }
    }

    return ['ok' => true, 'path' => ADMIN_IMAGE_URL . $name];
}

function admin_delete_image(?string $path): void
{
    $path = trim((string) $path);
    if ($path === '' || !str_starts_with($path, ADMIN_IMAGE_URL)) {
        return;
    }

    $name = basename($path);
    $file = ADMIN_IMAGE_DIR . '/' . $name;
    if (is_file($file)) {
        @unlink($file);
    }
}

/* -------------------------------------------------------------------------
 | Products
 * ---------------------------------------------------------------------- */

/**
 * Create or update a product.
 *
 * @param array $input  Normalised form values.
 * @param array|null $image  $_FILES entry (optional).
 * @return array{ok: bool, id?: int, error?: string}
 */
function admin_save_product(array $input, ?array $image = null, ?int $id = null): array
{
    $nameEn = trim((string) ($input['name_en'] ?? ''));
    if ($nameEn === '') {
        return ['ok' => false, 'error' => t('admin_error_name')];
    }

    $price = max(0, (int) ($input['price'] ?? 0));
    $mrp = max(0, (int) ($input['mrp'] ?? 0));
    if ($price <= 0) {
        return ['ok' => false, 'error' => t('admin_error_price')];
    }
    if ($mrp < $price) {
        $mrp = $price;
    }

    $category = (string) ($input['category'] ?? 'fertilizers');
    $categories = ['fertilizers', 'seeds', 'protection', 'tools', 'organic'];
    if (!in_array($category, $categories, true)) {
        $category = 'fertilizers';
    }

    $unit = trim((string) ($input['unit'] ?? ''));
    if ($unit === '') {
        $unit = '1 unit';
    }

    $name = [
        'en' => $nameEn,
        'hi' => trim((string) ($input['name_hi'] ?? '')) ?: $nameEn,
        'kn' => trim((string) ($input['name_kn'] ?? '')) ?: $nameEn,
    ];

    $shortEn = trim((string) ($input['short_en'] ?? ''));
    if ($shortEn === '') {
        $shortEn = $nameEn;
    }
    $short = [
        'en' => $shortEn,
        'hi' => trim((string) ($input['short_hi'] ?? '')) ?: $shortEn,
        'kn' => trim((string) ($input['short_kn'] ?? '')) ?: $shortEn,
    ];

    $descEn = trim((string) ($input['desc_en'] ?? '')) ?: $shortEn;
    $description = [
        'en' => $descEn,
        'hi' => trim((string) ($input['desc_hi'] ?? '')) ?: $descEn,
        'kn' => trim((string) ($input['desc_kn'] ?? '')) ?: $descEn,
    ];

    $doseEn = trim((string) ($input['dose_en'] ?? ''));
    $dose = [
        'en' => $doseEn,
        'hi' => trim((string) ($input['dose_hi'] ?? '')) ?: $doseEn,
        'kn' => trim((string) ($input['dose_kn'] ?? '')) ?: $doseEn,
    ];

    $cropsEn = trim((string) ($input['crops_en'] ?? ''));
    $crops = [
        'en' => $cropsEn,
        'hi' => trim((string) ($input['crops_hi'] ?? '')) ?: $cropsEn,
        'kn' => trim((string) ($input['crops_kn'] ?? '')) ?: $cropsEn,
    ];

    $art = (string) ($input['art'] ?? 'bag');
    if (!in_array($art, ['bag', 'bottle', 'seed', 'tool', 'leaf'], true)) {
        $art = 'bag';
    }

    $tone = (string) ($input['tone'] ?? 'green');
    if (!in_array($tone, ['green', 'amber', 'clay', 'blue', 'olive'], true)) {
        $tone = 'green';
    }

    $stock = max(0, (int) ($input['stock'] ?? 0));
    $featured = !empty($input['featured']) ? 1 : 0;

    $search = implode(' ', [
        $name['en'], $name['hi'], $name['kn'],
        $short['en'], $short['hi'], $short['kn'],
        $crops['en'], $crops['hi'], $crops['kn'],
        $category,
    ]);

    $user = current_user();
    $userId = $user !== null ? (int) $user['id'] : null;

    // Existing row (for slug + old image handling).
    $existing = $id !== null ? product_by_id($id) : null;
    if ($id !== null && $existing === null) {
        return ['ok' => false, 'error' => t('admin_error_missing')];
    }

    $slugInput = trim((string) ($input['slug'] ?? ''));
    $slug = $slugInput !== ''
        ? admin_unique_slug($slugInput, $id)
        : ($existing !== null ? (string) $existing['slug'] : admin_unique_slug($name['en'], null));

    $imagePath = $existing['image_path'] ?? null;

    if ($image !== null) {
        $stored = admin_store_image($image);
        if (!$stored['ok']) {
            return ['ok' => false, 'error' => (string) $stored['error']];
        }
        if (!empty($stored['path'])) {
            admin_delete_image($imagePath);
            $imagePath = (string) $stored['path'];
        }
    }

    if (!empty($input['remove_image'])) {
        admin_delete_image($imagePath);
        $imagePath = null;
    }

    try {
        if ($existing === null) {
            $stmt = db()->prepare(
                'INSERT INTO products
                 (slug, category, price, mrp, unit, stock, art, tone, image_path, featured,
                  name, short_desc, description, dose, crops, name_en, search_text, updated_by, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $slug, $category, $price, $mrp, $unit, $stock, $art, $tone, $imagePath, $featured,
                json_encode($name, JSON_UNESCAPED_UNICODE),
                json_encode($short, JSON_UNESCAPED_UNICODE),
                json_encode($description, JSON_UNESCAPED_UNICODE),
                json_encode($dose, JSON_UNESCAPED_UNICODE),
                json_encode($crops, JSON_UNESCAPED_UNICODE),
                $name['en'], $search, $userId,
            ]);
            $newId = (int) db()->lastInsertId();
        } else {
            $stmt = db()->prepare(
                'UPDATE products SET
                    slug = ?, category = ?, price = ?, mrp = ?, unit = ?, stock = ?, art = ?, tone = ?,
                    image_path = ?, featured = ?, name = ?, short_desc = ?, description = ?, dose = ?,
                    crops = ?, name_en = ?, search_text = ?, updated_by = ?, updated_at = NOW()
                 WHERE id = ?'
            );
            $stmt->execute([
                $slug, $category, $price, $mrp, $unit, $stock, $art, $tone, $imagePath, $featured,
                json_encode($name, JSON_UNESCAPED_UNICODE),
                json_encode($short, JSON_UNESCAPED_UNICODE),
                json_encode($description, JSON_UNESCAPED_UNICODE),
                json_encode($dose, JSON_UNESCAPED_UNICODE),
                json_encode($crops, JSON_UNESCAPED_UNICODE),
                $name['en'], $search, $userId, $id,
            ]);
            $newId = $id;
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }

    return ['ok' => true, 'id' => $newId];
}

function admin_delete_product(int $id): bool
{
    $product = product_by_id($id);
    if ($product === null) {
        return false;
    }

    admin_delete_image($product['image_path'] ?? null);

    try {
        // Order items keep their snapshot columns; the FK is SET NULL.
        db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    } catch (Throwable $e) {
        return false;
    }

    return true;
}

/* -------------------------------------------------------------------------
 | Reads for the dashboard
 * ---------------------------------------------------------------------- */

function admin_list_products(string $search = '', int $limit = 200): array
{
    $sql = 'SELECT * FROM products';
    $params = [];

    if ($search !== '') {
        $sql .= ' WHERE name_en LIKE ? OR slug LIKE ? OR category LIKE ?';
        $like = '%' . $search . '%';
        $params = [$like, $like, $like];
    }

    $sql .= ' ORDER BY id DESC LIMIT ' . max(1, min(500, $limit));

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return array_map('hydrate_product', $stmt->fetchAll());
}

function admin_stats(): array
{
    $stats = [
        'products' => 0,
        'with_photos' => 0,
        'orders' => 0,
        'customers' => 0,
    ];

    $safe = static function (string $sql) {
        try {
            return (int) db()->query($sql)->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    };

    $stats['products'] = $safe('SELECT COUNT(*) FROM products');
    $stats['with_photos'] = $safe('SELECT COUNT(*) FROM products WHERE image_path IS NOT NULL AND image_path <> ""');
    $stats['orders'] = $safe('SELECT COUNT(*) FROM orders');
    $stats['customers'] = $safe('SELECT COUNT(*) FROM users');

    return $stats;
}
