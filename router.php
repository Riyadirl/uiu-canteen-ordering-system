<?php
/** Router for PHP's built-in server (local + Docker/Render). */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file) && !str_ends_with($path, '.php')) {
    return false; // static asset
}
if (is_file($file) && str_ends_with($path, '.php')) {
    require $file;
    return true;
}
if ($path === '/' || $path === '/index.php') {
    require __DIR__ . '/index.php';
    return true;
}
http_response_code(404);
echo '404 Not Found';
return true;
