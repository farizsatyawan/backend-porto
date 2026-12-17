<?php

use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', function () {
    return view('welcome');
});

// Fallback route to serve public storage files when the web server or container
// cannot follow the public/storage symlink directly.
Route::get('/storage/{path}', function (string $path) {
    $normalizedPath = ltrim(str_replace('\\', '/', $path), '/');

    if ($normalizedPath === '' || str_contains($normalizedPath, '..') || str_contains($normalizedPath, "\0")) {
        abort(404);
    }

    $disk = Storage::disk('public');

    if (! $disk->exists($normalizedPath)) {
        abort(404);
    }

    $fullPath = $disk->path($normalizedPath);
    $rootPath = realpath($disk->path(''));
    $realFullPath = realpath($fullPath);

    if (
        $rootPath === false ||
        $realFullPath === false ||
        ! str_starts_with($realFullPath, $rootPath . DIRECTORY_SEPARATOR) ||
        ! is_file($realFullPath)
    ) {
        abort(404);
    }

    $mimeType = null;
    try {
        $mimeType = $disk->mimeType($normalizedPath);
    } catch (\Throwable) {
        $mimeType = null;
    }

    if (! $mimeType || $mimeType === 'application/octet-stream') {
        $mimeType = match (strtolower(pathinfo($realFullPath, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'pdf' => 'application/pdf',
            'json' => 'application/json',
            'txt' => 'text/plain',
            'css' => 'text/css',
            'js' => 'application/javascript',
            default => $mimeType ?: 'application/octet-stream',
        };
    }

    return response()->file($realFullPath, [
        'Content-Type' => $mimeType,
    ]);
})->where('path', '.*')->withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
]);
