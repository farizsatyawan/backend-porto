<?php

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'
);

$publicPath = realpath(__DIR__);
$targetPath = $publicPath !== false ? realpath(__DIR__ . $uri) : false;

// Serve existing files under public/ directly; forward all other paths
// (including /storage/*.jpeg or *.pdf) to Laravel's front controller.
if (
    $uri !== '/' &&
    $publicPath !== false &&
    $targetPath !== false &&
    str_starts_with($targetPath, $publicPath . DIRECTORY_SEPARATOR) &&
    is_file($targetPath)
) {
    return false;
}

require_once __DIR__ . '/index.php';
