<?php

namespace App\Http\Controllers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

abstract class Controller
{
    /**
     * Store an uploaded file on the public disk, ensuring the target directory
     * exists, and optionally remove the previous file after a successful write.
     */
    protected function storePublicFile(
        UploadedFile $file,
        string $directory,
        string $prefix,
        ?string $previousFile = null
    ): string {
        $directory = trim($directory, '/');
        $disk = Storage::disk('public');
        $disk->makeDirectory($directory);

        $extension = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
        $filename = $prefix . '_' . Str::random(10) . '.' . strtolower($extension);

        $storedPath = $disk->putFileAs($directory, $file, $filename);

        if ($storedPath === false) {
            abort(500, "Failed to store uploaded file in {$directory}.");
        }

        if ($previousFile) {
            $this->deletePublicFile($directory, $previousFile);
        }

        return $filename;
    }

    /**
     * Delete a file from the public disk if a valid path can be resolved.
     */
    protected function deletePublicFile(string $directory, ?string $storedValue): void
    {
        $relativePath = $this->resolvePublicRelativePath($directory, $storedValue);

        if ($relativePath !== null) {
            Storage::disk('public')->delete($relativePath);
        }
    }

    /**
     * Resolve a stored filename, relative path, or /storage URL into a path
     * relative to the root of the public disk.
     */
    protected function resolvePublicRelativePath(string $directory, ?string $storedValue): ?string
    {
        if (! $storedValue) {
            return null;
        }

        $candidate = $storedValue;
        if (preg_match('#^https?://#i', $candidate)) {
            $urlPath = parse_url($candidate, PHP_URL_PATH);
            if (! is_string($urlPath) || ! str_contains($urlPath, '/storage/')) {
                return null;
            }
            $candidate = substr($urlPath, strpos($urlPath, '/storage/') + strlen('/storage/'));
        }

        $trimmed = ltrim(str_replace('\\', '/', $candidate), '/');
        if (str_starts_with($trimmed, 'storage/')) {
            $trimmed = substr($trimmed, strlen('storage/'));
        }

        $directory = trim($directory, '/');
        $relativePath = str_starts_with($trimmed, $directory . '/')
            ? $trimmed
            : $directory . '/' . $trimmed;

        if ($relativePath === $directory . '/' || str_contains($relativePath, '..') || str_contains($relativePath, "\0")) {
            return null;
        }

        return $relativePath;
    }
}
