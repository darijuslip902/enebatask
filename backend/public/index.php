<?php
// Single entry point for every /api/* request (Apache rewrites to this file).
// Any other path returns the React app's index.html so client-side routes like
// /product/elden-ring-steam-global also work after a page refresh.

require __DIR__ . '/../src/bootstrap.php';

use App\App;
use App\Config;
use App\Database;
use App\Request;
use App\Response;

$request = Request::fromGlobals();

// Basic security headers for every page and API response.
header('X-Content-Type-Options: nosniff');      // browsers must not guess file types
header('X-Frame-Options: DENY');                // the site cannot be embedded in other sites (clickjacking)
header('Referrer-Policy: strict-origin-when-cross-origin');

if (!str_starts_with($request->path, '/api')) {
    $index = __DIR__ . '/index.html';
    if (is_file($index)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($index);
    } else {
        http_response_code(404);
        echo 'Frontend not built. Run "npm run build" in frontend/.';
    }
    return;
}

// CORS is only needed when the frontend runs on a different domain (split deploy).
$origin = $request->header('origin');
if ($origin && in_array($origin, Config::allowedOrigins(), true)) {
    header("Access-Control-Allow-Origin: {$origin}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Vary: Origin');
}
if ($request->method === 'OPTIONS') {
    http_response_code(204);
    return;
}

try {
    $app = new App(Database::connection());
    $response = $app->handle($request);
} catch (\Throwable $e) {
    error_log('[GameVault] ' . $e);
    $response = Response::json(['error' => 'Service temporarily unavailable.'], 503);
}
$response->send();
