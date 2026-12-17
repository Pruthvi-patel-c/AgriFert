<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

header('Content-Type: text/html; charset=utf-8');

$messages = [];
$error = null;

try {
    $serverDsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
    $server = new PDO($serverDsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', DB_NAME) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $messages[] = 'Database `' . DB_NAME . '` is ready.';

    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $schema = file_get_contents(__DIR__ . '/sql/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Could not read sql/schema.sql');
    }

    foreach (preg_split('/;\s*\n/', $schema) as $statement) {
        $statement = preg_replace('/^\s*--.*$/m', '', $statement);
        $statement = trim((string) $statement);
        if ($statement === '') {
            continue;
        }
        $pdo->exec($statement);
    }
    $messages[] = 'Tables created (or already present).';

    /* Agrifert 2.0 — additive AI tables (never drops anything). */
    $aiSchema = file_get_contents(__DIR__ . '/sql/ai_features.sql');
    if ($aiSchema !== false) {
        foreach (preg_split('/;\s*\n/', $aiSchema) as $statement) {
            $statement = preg_replace('/^\s*--.*$/m', '', $statement);
            $statement = trim((string) $statement);
            if ($statement === '') {
                continue;
            }
            $pdo->exec($statement);
        }
        $messages[] = 'AI tables created (chat history, feedback).';
    }

    /* Agrifert 2.0 — additive admin catalogue column (image_path, updated_by, updated_at). */
    $adminSchema = file_get_contents(__DIR__ . '/sql/admin_catalog.sql');
    if ($adminSchema !== false) {
        foreach (preg_split('/;\s*\n/', $adminSchema) as $statement) {
            $statement = preg_replace('/^\s*--.*$/m', '', $statement);
            $statement = trim((string) $statement);
            if ($statement === '') {
                continue;
            }
            $pdo->exec($statement);
        }
        $messages[] = 'Admin catalogue column ready (products.image_path).';
    }

    foreach (['products'] as $subDir) {
        $uploadDir = __DIR__ . '/uploads/' . $subDir;
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }
        $messages[] = is_writable($uploadDir)
            ? 'Upload folder ready (uploads/' . $subDir . ').'
            : 'Warning: uploads/' . $subDir . ' is not writable — check permissions.';
    }

    $count = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $force = isset($_GET['force']) && $_GET['force'] === '1';

    if ($count === 0 || $force) {
        $catalog = require __DIR__ . '/data/catalog.php';
        $insert = $pdo->prepare(
            'INSERT INTO products
             (slug, category, price, mrp, unit, stock, art, tone, featured, name, short_desc, description, dose, crops, name_en, search_text)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
             category = VALUES(category), price = VALUES(price), mrp = VALUES(mrp), unit = VALUES(unit),
             stock = VALUES(stock), art = VALUES(art), tone = VALUES(tone), featured = VALUES(featured),
             name = VALUES(name), short_desc = VALUES(short_desc), description = VALUES(description),
             dose = VALUES(dose), crops = VALUES(crops), name_en = VALUES(name_en), search_text = VALUES(search_text)'
        );

        foreach ($catalog as $product) {
            $search = implode(' ', [
                $product['name']['en'], $product['name']['hi'], $product['name']['kn'],
                $product['short_desc']['en'], $product['short_desc']['hi'], $product['short_desc']['kn'],
                $product['crops']['en'], $product['crops']['hi'], $product['crops']['kn'],
                $product['category'], $product['slug'],
            ]);

            $insert->execute([
                $product['slug'],
                $product['category'],
                $product['price'],
                $product['mrp'],
                $product['unit'],
                $product['stock'],
                $product['art'],
                $product['tone'],
                $product['featured'],
                json_encode($product['name'], JSON_UNESCAPED_UNICODE),
                json_encode($product['short_desc'], JSON_UNESCAPED_UNICODE),
                json_encode($product['description'], JSON_UNESCAPED_UNICODE),
                json_encode($product['dose'], JSON_UNESCAPED_UNICODE),
                json_encode($product['crops'], JSON_UNESCAPED_UNICODE),
                $product['name']['en'],
                $search,
            ]);
        }

        $messages[] = count($catalog) . ' products seeded.';
    } else {
        $messages[] = $count . ' products already in the catalogue. Add ?force=1 to reseed.';
    }
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AgriFert setup</title>
    <style>
        body{font-family:"Times New Roman",Times,serif;background:#f8f5ee;color:#1c2a21;margin:0;padding:48px 20px}
        .card{max-width:680px;margin:0 auto;background:#fffdf8;border:1px solid #e2dccd;border-radius:18px;padding:32px 36px;box-shadow:0 20px 50px rgba(26,50,35,.08)}
        h1{font-size:32px;margin:0 0 6px}
        p{line-height:1.6}
        .ok{color:#1f5134;font-weight:700}
        .bad{color:#a33a2b;font-weight:700}
        code{background:#f0ece0;padding:2px 6px;border-radius:4px}
        ul{padding-left:20px;line-height:1.8}
        .next{margin-top:24px;padding-top:20px;border-top:1px solid #e2dccd}
    </style>
</head>
<body>
<div class="card">
    <h1>AgriFert setup</h1>
    <?php if ($error !== null): ?>
        <p class="bad">Setup failed.</p>
        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <p>Check the database values in <code>config/config.php</code>, make sure MySQL is running, then reload this page.</p>
    <?php else: ?>
        <p class="ok">Everything is ready.</p>
        <ul>
            <?php foreach ($messages as $message): ?>
                <li><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
        <div class="next">
            <p><strong>Next:</strong> open <a href="index.php">the shop</a>, or <a href="register.php">create an account</a>.</p>
            <p><strong>To become the admin:</strong> register first, then run
                <code>UPDATE users SET role = 'admin' WHERE email = 'you@example.com';</code>
                in phpMyAdmin (or list that email in <code>ADMIN_EMAILS</code> inside
                <code>config/config.php</code>). Sign in at <a href="admin-login.php">admin-login.php</a>.</p>
            <p>For safety, delete <code>setup.php</code> after installation.</p>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
