<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

trait HasPublicStorageUrl
{
    /**
     * Build a public storage URL from a stored filename, relative path, or full URL.
     */
    protected function buildPublicStorageUrl(string $directory, ?string $storedValue): ?string
    {
        if (! $storedValue) {
            return null;
        }

        if (preg_match('#^https?://#i', $storedValue)) {
            return $storedValue;
        }

        $trimmed = ltrim(str_replace('\\', '/', $storedValue), '/');
        if (str_starts_with($trimmed, 'storage/')) {
            $trimmed = substr($trimmed, strlen('storage/'));
        }

        $directory = trim($directory, '/');
        $relativePath = str_starts_with($trimmed, $directory . '/')
            ? $trimmed
            : $directory . '/' . $trimmed;

        return Storage::disk('public')->url($relativePath);
    }
}
