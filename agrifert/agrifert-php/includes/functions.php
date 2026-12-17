<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

/* -------------------------------------------------------------------------
 | Session
 * ---------------------------------------------------------------------- */

if (session_status() === PHP_SESSION_NONE) {
    $savePath = (string) ini_get('session.save_path');
    if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
        $fallback = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'agrifert-sessions';
        if (!is_dir($fallback)) {
            @mkdir($fallback, 0775, true);
        }
        if (is_dir($fallback) && is_writable($fallback)) {
            session_save_path($fallback);
        }
    }

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => COOKIE_SECURE,
    ]);
    session_start();
}

const SUPPORTED_LANGS = ['en', 'hi', 'kn'];

/* -------------------------------------------------------------------------
 | Language
 * ---------------------------------------------------------------------- */

function current_lang(): string
{
    static $lang = null;

    if ($lang !== null) {
        return $lang;
    }

    $requested = $_GET['lang'] ?? null;
    if (is_string($requested) && in_array($requested, SUPPORTED_LANGS, true)) {
        $_SESSION['lang'] = $requested;
        if (!headers_sent()) {
            setcookie('agrifert_lang', $requested, [
                'expires'  => time() + 31536000,
                'path'     => '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
    }

    $candidate = $_SESSION['lang'] ?? ($_COOKIE['agrifert_lang'] ?? 'en');
    $lang = in_array($candidate, SUPPORTED_LANGS, true) ? $candidate : 'en';

    return $lang;
}

function lang_data(): array
{
    static $data = null;

    if ($data !== null) {
        return $data;
    }

    $lang = current_lang();
    $file = __DIR__ . '/../lang/' . $lang . '.php';
    $data = is_file($file) ? require $file : [];

    if ($lang !== 'en') {
        $english = require __DIR__ . '/../lang/en.php';
        $data = array_merge($english, is_array($data) ? $data : []);
    }

    return $data;
}

function t(string $key, ...$args): string
{
    $data = lang_data();
    $text = $data[$key] ?? $key;

    if ($args !== []) {
        return vsprintf($text, $args);
    }

    return $text;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function localized($value): string
{
    if (is_array($value)) {
        $lang = current_lang();
        if (isset($value[$lang]) && $value[$lang] !== '') {
            return (string) $value[$lang];
        }
        if (isset($value['en'])) {
            return (string) $value['en'];
        }
        $first = reset($value);
        return is_string($first) ? $first : '';
    }

    if (is_string($value) && $value !== '' && ($value[0] === '{' || $value[0] === '[')) {
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return localized($decoded);
        }
    }

    return (string) $value;
}

/* -------------------------------------------------------------------------
 | URLs, redirects and flash messages
 * ---------------------------------------------------------------------- */

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function current_qs(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        }
    }
    return $params === [] ? '' : '?' . http_build_query($params);
}

/* -------------------------------------------------------------------------
 | CSRF
 * ---------------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit(t('error_csrf'));
    }
}

/* -------------------------------------------------------------------------
 | Authentication
 * ---------------------------------------------------------------------- */

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, email, phone, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if (!$row) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $row;
}

function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    cart_merge_on_login();
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

function require_login(string $next = ''): void
{
    if (current_user() !== null) {
        return;
    }

    $target = $next !== '' ? $next : ($_SERVER['REQUEST_URI'] ?? 'account.php');
    redirect('login.php?next=' . urlencode($target));
}

/* -------------------------------------------------------------------------
 | Admin access
 * ---------------------------------------------------------------------- */

/**
 * True when the signed-in visitor may open admin.php.
 *
 * Uses the `role` column (added by sql/ai_features.sql) and falls back to the
 * ADMIN_EMAILS list in config/config.php so a fresh install can be managed
 * before anyone has been promoted.
 */
function admin_access(): bool
{
    $user = current_user();

    if ($user === null) {
        return false;
    }

    try {
        $stmt = db()->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([(int) $user['id']]);
        if ($stmt->fetchColumn() === 'admin') {
            return true;
        }
    } catch (Throwable $e) {
        // Older schema without the role column — use the email list below.
    }

    $admins = array_filter(
        array_map('trim', explode(',', ADMIN_EMAILS)),
        static fn(string $value): bool => $value !== ''
    );

    return in_array(strtolower((string) ($user['email'] ?? '')), array_map('strtolower', $admins), true);
}

/* -------------------------------------------------------------------------
 | Catalogue helpers
 * ---------------------------------------------------------------------- */

function hydrate_product(array $row): array
{
    foreach (['name', 'short_desc', 'description', 'dose', 'crops'] as $field) {
        if (isset($row[$field]) && is_string($row[$field])) {
            $decoded = json_decode($row[$field], true);
            if (is_array($decoded)) {
                $row[$field] = $decoded;
            }
        }
    }
    return $row;
}

function product_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    return $row ? hydrate_product($row) : null;
}

function product_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ? hydrate_product($row) : null;
}

/**
 * Query the catalogue.
 *
 * Supported keys: category, q, sort, featured, limit, exclude.
 */
function products_query(array $opts = []): array
{
    $where = [];
    $params = [];

    if (!empty($opts['category'])) {
        $where[] = 'category = ?';
        $params[] = (string) $opts['category'];
    }

    if (!empty($opts['q'])) {
        $where[] = 'search_text LIKE ?';
        $params[] = '%' . (string) $opts['q'] . '%';
    }

    if (!empty($opts['featured'])) {
        $where[] = 'featured = 1';
    }

    if (!empty($opts['exclude'])) {
        $where[] = 'id <> ?';
        $params[] = (int) $opts['exclude'];
    }

    $sql = 'SELECT * FROM products';
    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sort = $opts['sort'] ?? 'featured';
    switch ($sort) {
        case 'price_asc':
            $sql .= ' ORDER BY price ASC, name_en ASC';
            break;
        case 'price_desc':
            $sql .= ' ORDER BY price DESC, name_en ASC';
            break;
        case 'name':
            $sql .= ' ORDER BY name_en ASC';
            break;
        default:
            $sql .= ' ORDER BY featured DESC, id ASC';
            break;
    }

    if (!empty($opts['limit'])) {
        $sql .= ' LIMIT ' . (int) $opts['limit'];
    }

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return array_map('hydrate_product', $stmt->fetchAll());
}

function category_label(string $key): string
{
    $map = [
        'fertilizers'    => 'cat_fertilizers',
        'seeds'          => 'cat_seeds',
        'protection'     => 'cat_protection',
        'tools'          => 'cat_tools',
        'organic'        => 'cat_organic',
    ];
    return t($map[$key] ?? $key);
}

function money(int $rupees): string
{
    return '₹' . number_format($rupees);
}

function shipping_for(int $subtotal): int
{
    if ($subtotal <= 0) {
        return 0;
    }
    return $subtotal >= FREE_SHIPPING_AT ? 0 : SHIPPING_FLAT;
}

/* -------------------------------------------------------------------------
 | Cart
 * ---------------------------------------------------------------------- */

function cart_map(): array
{
    $user = current_user();

    if ($user !== null) {
        $stmt = db()->prepare('SELECT product_id, qty FROM cart_items WHERE user_id = ? ORDER BY id');
        $stmt->execute([(int) $user['id']]);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['product_id']] = (int) $row['qty'];
        }
        return $map;
    }

    $sessionCart = $_SESSION['cart'] ?? [];
    if (!is_array($sessionCart)) {
        return [];
    }

    $map = [];
    foreach ($sessionCart as $productId => $qty) {
        $id = (int) $productId;
        $qty = (int) $qty;
        if ($id > 0 && $qty > 0) {
            $map[$id] = $qty;
        }
    }
    return $map;
}

function cart_rows(): array
{
    $map = cart_map();
    if ($map === []) {
        return [];
    }

    $ids = array_keys($map);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare('SELECT * FROM products WHERE id IN (' . $placeholders . ')');
    $stmt->execute($ids);

    $found = [];
    foreach ($stmt->fetchAll() as $row) {
        $product = hydrate_product($row);
        $found[(int) $product['id']] = $product;
    }

    $rows = [];
    foreach ($ids as $id) {
        if (!isset($found[$id])) {
            continue;
        }
        $product = $found[$id];
        $product['qty'] = $map[$id];
        $product['line_total'] = (int) $product['price'] * (int) $map[$id];
        $rows[] = $product;
    }

    return $rows;
}

function cart_count(): int
{
    return array_sum(cart_map());
}

function cart_subtotal(): int
{
    $total = 0;
    foreach (cart_rows() as $row) {
        $total += (int) $row['line_total'];
    }
    return $total;
}

function cart_add(int $productId, int $qty = 1): bool
{
    $product = product_by_id($productId);
    if ($product === null || (int) $product['stock'] < 1) {
        return false;
    }

    $qty = max(1, min(20, $qty));
    $stock = (int) $product['stock'];
    $user = current_user();

    if ($user !== null) {
        $stmt = db()->prepare('SELECT qty FROM cart_items WHERE user_id = ? AND product_id = ? LIMIT 1');
        $stmt->execute([(int) $user['id'], $productId]);
        $existing = $stmt->fetchColumn();

        if ($existing !== false) {
            $newQty = min($stock, (int) $existing + $qty);
            $update = db()->prepare('UPDATE cart_items SET qty = ? WHERE user_id = ? AND product_id = ?');
            $update->execute([$newQty, (int) $user['id'], $productId]);
        } else {
            $insert = db()->prepare('INSERT INTO cart_items (user_id, product_id, qty) VALUES (?, ?, ?)');
            $insert->execute([(int) $user['id'], $productId, min($stock, $qty)]);
        }
        return true;
    }

    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart)) {
        $cart = [];
    }
    $existing = (int) ($cart[$productId] ?? 0);
    $cart[$productId] = min($stock, $existing + $qty);
    $_SESSION['cart'] = $cart;

    return true;
}

function cart_set(int $productId, int $qty): void
{
    $product = product_by_id($productId);
    if ($product === null) {
        return;
    }

    $qty = min(20, max(0, $qty));

    if ($qty === 0) {
        cart_remove($productId);
        return;
    }

    $qty = min($qty, (int) $product['stock']);
    $user = current_user();

    if ($user !== null) {
        $stmt = db()->prepare('UPDATE cart_items SET qty = ? WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$qty, (int) $user['id'], $productId]);
        return;
    }

    $_SESSION['cart'][$productId] = $qty;
}

function cart_remove(int $productId): void
{
    $user = current_user();

    if ($user !== null) {
        $stmt = db()->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
        $stmt->execute([(int) $user['id'], $productId]);
        return;
    }

    unset($_SESSION['cart'][$productId]);
}

function cart_clear(): void
{
    $user = current_user();

    if ($user !== null) {
        $stmt = db()->prepare('DELETE FROM cart_items WHERE user_id = ?');
        $stmt->execute([(int) $user['id']]);
    }

    unset($_SESSION['cart']);
}

function cart_merge_on_login(): void
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return;
    }

    foreach ($_SESSION['cart'] as $productId => $qty) {
        cart_add((int) $productId, (int) $qty);
    }

    unset($_SESSION['cart']);
}

/* -------------------------------------------------------------------------
 | Addresses and soil plans
 * ---------------------------------------------------------------------- */

function user_addresses(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function address_by_id(int $id, int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM addresses WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function user_soil_plans(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM soil_profiles WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/* -------------------------------------------------------------------------
 | Advisor
 * ---------------------------------------------------------------------- */

function advisor_data(): array
{
    static $data = null;
    if ($data === null) {
        $data = require __DIR__ . '/../data/advisor.php';
    }
    return $data;
}

/**
 * Soil-test parameters and the low / normal / high limits from a standard
 * soil health card. EC is left out on purpose. Values are in the unit shown.
 *
 * @return array<string, array{min: float, max: float, step: float, decimals: int, unit: string, low: float, high?: float, kind: string}>
 */
function advisor_test_params(): array
{
    return [
        'ph' => ['min' => 0.0, 'max' => 14.0, 'step' => 0.1, 'decimals' => 1, 'unit' => '', 'low' => 6.5, 'high' => 7.5, 'kind' => 'three'],
        'oc' => ['min' => 0.0, 'max' => 10.0, 'step' => 0.01, 'decimals' => 2, 'unit' => '%', 'low' => 0.50, 'high' => 0.75, 'kind' => 'three'],
        'n'  => ['min' => 0.0, 'max' => 2000.0, 'step' => 1.0, 'decimals' => 0, 'unit' => 'kg/ha', 'low' => 280.0, 'high' => 560.0, 'kind' => 'three'],
        'p'  => ['min' => 0.0, 'max' => 500.0, 'step' => 0.1, 'decimals' => 1, 'unit' => 'kg/ha', 'low' => 10.0, 'high' => 25.0, 'kind' => 'three'],
        'k'  => ['min' => 0.0, 'max' => 1000.0, 'step' => 1.0, 'decimals' => 0, 'unit' => 'kg/ha', 'low' => 120.0, 'high' => 280.0, 'kind' => 'three'],
        's'  => ['min' => 0.0, 'max' => 500.0, 'step' => 0.1, 'decimals' => 1, 'unit' => 'ppm', 'low' => 10.0, 'high' => 20.0, 'kind' => 'three'],
        'zn' => ['min' => 0.0, 'max' => 100.0, 'step' => 0.01, 'decimals' => 2, 'unit' => 'ppm', 'low' => 0.6, 'kind' => 'two'],
        'fe' => ['min' => 0.0, 'max' => 500.0, 'step' => 0.1, 'decimals' => 1, 'unit' => 'ppm', 'low' => 4.5, 'kind' => 'two'],
        'cu' => ['min' => 0.0, 'max' => 100.0, 'step' => 0.01, 'decimals' => 2, 'unit' => 'ppm', 'low' => 0.2, 'kind' => 'two'],
        'mn' => ['min' => 0.0, 'max' => 500.0, 'step' => 0.1, 'decimals' => 1, 'unit' => 'ppm', 'low' => 2.0, 'kind' => 'two'],
        'b'  => ['min' => 0.0, 'max' => 100.0, 'step' => 0.01, 'decimals' => 2, 'unit' => 'ppm', 'low' => 0.5, 'kind' => 'two'],
    ];
}

/**
 * Keeps only the soil-test values that are present and inside the allowed range.
 */
function advisor_test_clean(array $input): array
{
    $clean = [];
    foreach (advisor_test_params() as $key => $param) {
        $raw = $input[$key] ?? '';
        if ($raw === null) {
            continue;
        }
        $raw = trim((string) $raw);
        if ($raw === '' || !is_numeric($raw)) {
            continue;
        }
        $value = (float) $raw;
        if ($value < $param['min'] || $value > $param['max']) {
            continue;
        }
        $clean[$key] = round($value, $param['decimals']);
    }
    return $clean;
}

/**
 * Builds a query fragment that carries the entered soil-test values.
 */
function advisor_test_query(array $values): string
{
    $clean = advisor_test_clean($values);
    $parts = [];
    foreach ($clean as $key => $value) {
        $parts[] = '&' . $key . '=' . urlencode((string) $value);
    }
    return implode('', $parts);
}

/**
 * Turns the entered soil-test values into a report with status for each.
 *
 * @return array<int, array{key: string, value: float, unit: string, display: string, status: string, label: string, status_label: string}>
 */
function advisor_soil_test(array $values): array
{
    $params = advisor_test_params();
    $clean = advisor_test_clean($values);
    $results = [];

    foreach ($params as $key => $param) {
        if (!array_key_exists($key, $clean)) {
            continue;
        }
        $value = $clean[$key];
        if ($param['kind'] === 'three') {
            if ($value < $param['low']) {
                $status = 'low';
            } elseif ($value <= (float) $param['high']) {
                $status = 'medium';
            } else {
                $status = 'high';
            }
        } else {
            $status = $value < $param['low'] ? 'low' : 'sufficient';
        }

        $results[] = [
            'key' => $key,
            'value' => $value,
            'unit' => $param['unit'],
            'display' => number_format($value, $param['decimals'], '.', ''),
            'status' => $status,
            'label' => t('test_' . $key),
            'status_label' => t('test_status_' . $status),
        ];
    }

    return $results;
}

/**
 * Returns the plan for a soil, crop, season and month combination.
 *
 * $months is the number of months completed since sowing (0 = just sown).
 * It picks the growth stage from data/advisor.php -> crop_cycle. $seasonKey
 * defaults to the crop's own season and adds one extra weather step.
 * $testValues holds optional soil-test numbers; a low value adds a product
 * for that nutrient and a high pH adds gypsum.
 *
 * @return array{soil: array, crop: array, items: array<int, array{product: array, reason: string}>, season: array, stage: array, months: int, months_total: int, test: array}
 */
function advisor_plan(string $soilKey, string $cropKey, string $seasonKey = '', int $months = 0, array $testValues = []): array
{
    $data = advisor_data();
    $soil = $data['soils'][$soilKey] ?? null;
    $crop = $data['crops'][$cropKey] ?? null;

    if ($soil === null || $crop === null) {
        return ['soil' => [], 'crop' => [], 'items' => [], 'test' => []];
    }

    $test = advisor_soil_test($testValues);

    $soilName = localized($soil['name']);
    $cropName = localized($crop['name']);
    $seasons = $data['seasons'] ?? [];
    $cycle = $data['crop_cycle'][$cropKey] ?? null;

    if ($cycle !== null) {
        if (!isset($seasons[$seasonKey])) {
            $seasonKey = (string) ($cycle['season'] ?? '');
        }
        if (!isset($seasons[$seasonKey])) {
            $seasonKey = (string) array_key_first($seasons);
        }
    }
    $season = $seasons[$seasonKey] ?? null;

    if ($cycle !== null && !empty($cycle['stages'])) {
        $months = max(0, min(24, $months));

        // First stage whose up_to month has not been passed yet.
        $stageEntry = $cycle['stages'][count($cycle['stages']) - 1];
        foreach ($cycle['stages'] as $entry) {
            if ($months <= (int) $entry['up_to']) {
                $stageEntry = $entry;
                break;
            }
        }

        $pairs = $stageEntry['items'];
        $stageKey = (string) $stageEntry['key'];

        // No extra feed once the crop is ripening: a late nitrogen or potash
        // step only delays harvest and lowers quality.
        $extra = $data['season_step'][$seasonKey] ?? null;
        if ($stageKey !== 'maturity' && is_array($extra) && count($extra) === 2) {
            $pairs[] = [(string) $extra[0], (string) $extra[1]];
        }
    } else {
        // Fallback for a crop without a cycle: the old flat four-item plan.
        $pairs = [];
        foreach ($data['plans'][$cropKey] ?? [] as $index => $slug) {
            $pairs[] = [(string) $slug, $index === 0 ? 'base' : ($index === 3 ? 'protect' : 'balance')];
        }
        $stageKey = '';
    }

    $stage = ($data['stages'][$stageKey] ?? null);

    // Soil-test corrections: add a product only when the card shows a low value.
    $testAdds = [
        'ph' => ['low' => ['agricultural-lime', 'ph_low'], 'high' => ['gypsum', 'ph_high']],
        'oc' => ['low' => ['humic-acid', 'oc_low']],
        'n'  => ['low' => ['urea', 'n_low']],
        'p'  => ['low' => ['dap-18-46-0', 'p_low']],
        'k'  => ['low' => ['mop', 'k_low']],
        's'  => ['low' => ['sulphur-90', 's_low']],
        'zn' => ['low' => ['zinc-sulphate', 'zn_low']],
        'fe' => ['low' => ['ferrous-sulphate', 'fe_low']],
        'cu' => ['low' => ['copper-sulphate', 'cu_low']],
        'mn' => ['low' => ['manganese-sulphate', 'mn_low']],
        'b'  => ['low' => ['borax', 'b_low']],
    ];
    $highPh = false;
    foreach ($test as $row) {
        if ($row['key'] === 'ph' && $row['status'] === 'high') {
            $highPh = true;
        }
    }
    foreach ($test as $row) {
        $pick = $testAdds[$row['key']][$row['status']] ?? null;
        if ($pick === null) {
            continue;
        }
        $slug = (string) $pick[0];
        // On high-pH soil, ammonium sulphate gives nitrogen and sulphur and
        // replaces urea, which loses nitrogen faster on alkaline soil.
        if ($row['key'] === 'n' && $highPh) {
            $slug = 'ammonium-sulphate';
            $pairs = array_values(array_filter(
                $pairs,
                static fn (array $pair): bool => (string) $pair[0] !== 'urea'
            ));
        }
        $pairs[] = [$slug, (string) $pick[1]];
    }

    $reasonArgs = [
        'base'    => [$cropName],
        'balance' => [],
        'organic' => [$soilName],
        'micro'   => [$soilName],
        'protect' => [$cropName],
        'finish'  => [],
        'season'  => [],
        'ph_low'  => [],
        'ph_high' => [],
        'oc_low'  => [],
        'n_low'   => [],
        'p_low'   => [],
        'k_low'   => [],
        's_low'   => [],
        'zn_low'  => [],
        'fe_low'  => [],
        'cu_low'  => [],
        'mn_low'  => [],
        'b_low'   => [],
    ];

    $items = [];
    $seen = [];
    foreach ($pairs as $pair) {
        $slug = (string) $pair[0];
        $reasonKey = (string) ($pair[1] ?? 'balance');
        if ($slug === '' || isset($seen[$slug])) {
            continue;
        }
        $product = product_by_slug($slug);
        if ($product === null) {
            continue;
        }
        $seen[$slug] = true;
        $items[] = [
            'product' => $product,
            'reason' => t('adv_reason_' . $reasonKey, ...($reasonArgs[$reasonKey] ?? [])),
            'reason_key' => $reasonKey,
        ];
    }

    return [
        'soil' => $soil,
        'crop' => $crop,
        'items' => $items,
        'season' => $season !== null ? ['key' => $seasonKey] + $season : [],
        'stage' => $stage !== null ? ['key' => $stageKey] + $stage : [],
        'months' => $months,
        'months_total' => (int) ($cycle['months'] ?? 0),
        'test' => $test,
    ];
}

/* -------------------------------------------------------------------------
 | Inline product illustrations
 * ---------------------------------------------------------------------- */

function product_art(array $product, string $class = ''): string
{
    // An uploaded photo always wins over the drawn artwork.
    $photo = trim((string) ($product['image_path'] ?? ''));
    if ($photo !== '') {
        $alt = isset($product['name']) ? localized($product['name']) : '';
        return '<img class="art ' . e($class) . '" src="' . e($photo) . '" alt="' . e($alt) . '" loading="lazy" decoding="async">';
    }

    $tones = [
        'green' => '#2f6b45',
        'amber' => '#b9822f',
        'clay'  => '#a95f43',
        'blue'  => '#3f6a7d',
        'olive' => '#6d7a3a',
    ];

    $tone = $product['tone'] ?? 'green';
    $color = $tones[$tone] ?? $tones['green'];
    $art = $product['art'] ?? 'bag';
    $cls = 'art ' . e($class);

    $shadow = '<ellipse cx="100" cy="174" rx="56" ry="8" fill="rgba(20,40,25,.12)"/>';

    switch ($art) {
        case 'bottle':
            $body = '<rect x="78" y="58" width="44" height="112" rx="12" fill="' . $color . '"/>'
                . '<rect x="86" y="38" width="28" height="24" rx="5" fill="#3b3b36"/>'
                . '<path d="M92 30h16" stroke="#3b3b36" stroke-width="6" stroke-linecap="round"/>'
                . '<rect x="86" y="94" width="28" height="42" rx="3" fill="#fffdf4" opacity=".92"/>'
                . '<path d="M92 106h16M92 116h16M92 126h10" stroke="' . $color . '" stroke-width="2.5" stroke-linecap="round" opacity=".7"/>';
            break;

        case 'seed':
            $body = '<path d="M52 62h96v106a6 6 0 0 1-6 6H58a6 6 0 0 1-6-6z" fill="' . $color . '"/>'
                . '<path d="M52 62l12-16h72l12 16z" fill="#fffdf4" opacity=".22"/>'
                . '<circle cx="100" cy="114" r="27" fill="#fffdf4" opacity=".94"/>'
                . '<path d="M100 128c-11-8-15-19-13-30 11 2 19 11 21 24z" fill="' . $color . '" opacity=".85"/>'
                . '<path d="M100 128V96" stroke="' . $color . '" stroke-width="2" opacity=".5"/>';
            break;

        case 'tool':
            $body = '<rect x="56" y="78" width="84" height="92" rx="15" fill="' . $color . '"/>'
                . '<path d="M100 78V50h32" stroke="#3b3b36" stroke-width="6" fill="none" stroke-linecap="round"/>'
                . '<path d="M130 41l18 9-18 9z" fill="#3b3b36"/>'
                . '<rect x="72" y="98" width="52" height="46" rx="4" fill="#fffdf4" opacity=".92"/>'
                . '<circle cx="98" cy="121" r="13" fill="' . $color . '" opacity=".45"/>'
                . '<path d="M76 168h44" stroke="#3b3b36" stroke-width="5" stroke-linecap="round" opacity=".4"/>';
            break;

        case 'leaf':
            $body = '<path d="M100 164c0-54 21-90 60-110-4 54-25 90-60 110z" fill="' . $color . '"/>'
                . '<path d="M100 164c-8-40-29-66-60-80 2 36 23 66 60 80z" fill="' . $color . '" opacity=".62"/>'
                . '<path d="M100 164V70" stroke="#fffdf4" stroke-width="3" stroke-linecap="round" opacity=".65"/>'
                . '<path d="M100 112l22-20M100 132l-20-16" stroke="#fffdf4" stroke-width="2" stroke-linecap="round" opacity=".5"/>';
            break;

        case 'bag':
        default:
            $body = '<path d="M62 56h76l10 106a13 13 0 0 1-13 14H65a13 13 0 0 1-13-14z" fill="' . $color . '"/>'
                . '<path d="M62 56h76l2 18H60z" fill="#fffdf4" opacity=".22"/>'
                . '<rect x="72" y="88" width="56" height="50" rx="4" fill="#fffdf4" opacity=".94"/>'
                . '<path d="M84 102h32M84 113h32M84 124h21" stroke="' . $color . '" stroke-width="3" stroke-linecap="round" opacity=".7"/>'
                . '<path d="M78 56c0-11 9-19 22-19s22 8 22 19" fill="none" stroke="' . $color . '" stroke-width="5"/>';
            break;
    }

    return '<svg class="' . $cls . '" viewBox="0 0 200 200" role="img" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">'
        . $shadow . $body . '</svg>';
}

function category_icon(string $key): string
{
    $icons = [
        'fertilizers' => '<path d="M24 38h28l5 42a7 7 0 0 1-7 8H26a7 7 0 0 1-7-8z"/><path d="M31 38c0-6 5-11 12-11s12 5 12 11" fill="none"/><path d="M32 58h16M32 68h16" fill="none"/>',
        'seeds'       => '<path d="M38 26c14 0 24 11 24 25S52 76 38 76 14 65 14 51s10-25 24-25z"/><path d="M38 72V40" fill="none"/><path d="M38 52c-8-4-12-11-11-18 8 1 14 7 15 16M38 60c8-4 13-11 12-19-8 1-14 8-15 17" fill="none"/>',
        'protection'  => '<path d="M38 14l24 9v20c0 16-10 27-24 33-14-6-24-17-24-33V23z"/><path d="M28 46l7 8 14-16" fill="none"/>',
        'tools'       => '<rect x="16" y="34" width="30" height="34" rx="6"/><path d="M31 34V22h12" fill="none"/><path d="M43 16l7 6-7 6z"/><path d="M22 46h18v12H22z" fill="none"/>',
        'organic'     => '<path d="M38 76c0-24 10-40 28-50-2 25-12 41-28 50z"/><path d="M38 76C34 58 24 46 10 39c1 17 11 29 28 37z"/><path d="M38 76V30" fill="none"/>',
    ];

    $body = $icons[$key] ?? $icons['organic'];

    return '<svg class="cat-icon" viewBox="0 0 76 90" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}
