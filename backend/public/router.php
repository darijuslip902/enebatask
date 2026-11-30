<?php
// Only for local development with PHP's built-in server:
//   php -S localhost:8000 -t public public/router.php
// Serves real files (JS, CSS, images) directly and sends everything else to index.php,
// which is what Apache's .htaccess does in production.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}
require __DIR__ . '/index.php';
