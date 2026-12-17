<?php
/**
 * Direct download endpoint for the Agrifert 2.0 zip.
 *
 * Usage:
 *   /download.php?file=agrifert-2.0.zip
 *   /download.php?file=preview.zip
 *
 * The zip lives in the project root, one level above this PHP app.
 * This endpoint must be served by the PHP built-in server with
 * -t agrifert-php so it can reach ../agrifert-2.0.zip.
 */
$projectRoot = dirname(__DIR__);
$allowed = [
    'agrifert-2.0.zip' => $projectRoot . '/agrifert-2.0.zip',
    'preview.zip'      => $projectRoot . '/preview.zip',
];

$file = isset($_GET['file']) && is_string($_GET['file']) ? $_GET['file'] : 'agrifert-2.0.zip';
if (!isset($allowed[$file])) {
    header('HTTP/1.1 404 Not Found');
    echo 'Not found.';
    exit;
}

$path = realpath($allowed[$file]);
if ($path === false || !is_file($path)) {
    header('HTTP/1.1 404 Not Found');
    echo 'File missing.';
    exit;
}

// Prevent directory traversal.
if (strpos($path, $projectRoot . '/') !== 0) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Forbidden.';
    exit;
}

header('Content-Type: application/octet-stream');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . addslashes(basename($path)) . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$chunk = 1024 * 1024;
$fp = fopen($path, 'rb');
if ($fp === false) {
    header('HTTP/1.1 500 Internal Server Error');
    echo 'Could not open file.';
    exit;
}
while (!feof($fp)) {
    echo fread($fp, $chunk);
    flush();
}
fclose($fp);
