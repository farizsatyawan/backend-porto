<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

class PublicStorage
{
    /**
     * Resolve the active disk name for public assets.
     * Falls back to "public" when FILESYSTEM_DISK is "local" so development
     * keeps using storage/app/public and /storage URLs without extra config.
     */
    public static function diskName(?string $disk = null): string
    {
        if (is_string($disk) && $disk !== '') {
            return $disk;
        }

        $configuredPublicDisk = config('filesystems.public_disk');
        if (is_string($configuredPublicDisk) && $configuredPublicDisk !== '') {
            return $configuredPublicDisk;
        }

        $defaultDisk = (string) config('filesystems.default', 'local');

        return $defaultDisk === 'local' ? 'public' : $defaultDisk;
    }

    /**
     * Resolve the active filesystem disk instance.
     */
    public static function disk(?string $disk = null): Filesystem
    {
        return Storage::disk(self::diskName($disk));
    }

    /**
     * Build a full public URL for a stored filename, relative path, or URL.
     */
    public static function url(string $directory, ?string $storedValue, ?string $disk = null): ?string
    {
        if (! $storedValue) {
            return null;
        }

        if (preg_match('#^https?://#i', $storedValue)) {
            return $storedValue;
        }

        $relativePath = self::relativePath($directory, $storedValue);

        if ($relativePath === null) {
            return null;
        }

        return self::disk($disk)->url($relativePath);
    }

    /**
     * Resolve the public base URL for S3-compatible storage.
     * Prioritizes explicit SUPABASE_PUBLIC_URL / AWS_URL, then derives the
     * Supabase public object URL when AWS_ENDPOINT targets /storage/v1/s3.
     */
    public static function s3PublicUrl(?string $explicitUrl, ?string $endpoint, ?string $bucket): ?string
    {
        $trimmedUrl = rtrim((string) $explicitUrl, '/');
        if ($trimmedUrl !== '') {
            return $trimmedUrl;
        }

        $trimmedEndpoint = trim((string) $endpoint);
        $trimmedBucket = trim((string) $bucket, '/');

        if (
            $trimmedEndpoint !== '' &&
            $trimmedBucket !== '' &&
            preg_match('#^(https?://[^/]+?)(?:\.storage)?(\.supabase\.co)/storage/v1/s3/?$#i', $trimmedEndpoint, $matches)
        ) {
            return $matches[1] . $matches[2] . '/storage/v1/object/public/' . $trimmedBucket;
        }

        return null;
    }

    /**
     * Normalize a filename, relative path, /storage path, or full asset URL
     * into a clean path relative to the disk root.
     */
    public static function relativePath(string $directory, ?string $storedValue): ?string
    {
        if (! $storedValue) {
            return null;
        }

        $directory = trim($directory, '/');
        $candidate = $storedValue;

        if (preg_match('#^https?://#i', $candidate)) {
            $urlPath = parse_url($candidate, PHP_URL_PATH);
            if (! is_string($urlPath)) {
                return null;
            }

            if (preg_match('#/(' . preg_quote($directory, '#') . '/.+)$#', $urlPath, $matches)) {
                $candidate = $matches[1];
            } elseif (str_contains($urlPath, '/storage/') && ! str_contains($urlPath, '/storage/v1/')) {
                $candidate = substr($urlPath, strpos($urlPath, '/storage/') + strlen('/storage/'));
            } else {
                return null;
            }
        }

        $trimmed = ltrim(str_replace('\\', '/', $candidate), '/');
        if (str_starts_with($trimmed, 'storage/')) {
            $trimmed = substr($trimmed, strlen('storage/'));
        }

        $relativePath = str_starts_with($trimmed, $directory . '/')
            ? $trimmed
            : $directory . '/' . $trimmed;

        if ($relativePath === $directory . '/' || str_contains($relativePath, '..') || str_contains($relativePath, "\0")) {
            return null;
        }

        return $relativePath;
    }
}
