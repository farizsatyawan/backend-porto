<?php

namespace App\Models\Concerns;

use App\Support\PublicStorage;

trait HasPublicStorageUrl
{
    /**
     * Build a public storage URL from a stored filename, relative path, or full URL
     * using the active configured public storage disk.
     */
    protected function buildPublicStorageUrl(string $directory, ?string $storedValue): ?string
    {
        return PublicStorage::url($directory, $storedValue);
    }
}
