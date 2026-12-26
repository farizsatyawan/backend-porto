<?php

namespace App\Http\Controllers;

use App\Support\PublicStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

abstract class Controller
{
    /**
     * Store an uploaded file on the active public disk, ensuring local directories
     * exist when needed, and optionally remove the previous file after success.
     */
    protected function storePublicFile(
        UploadedFile $file,
        string $directory,
        string $prefix,
        ?string $previousFile = null,
        ?string $disk = null
    ): string {
        $directory = trim($directory, '/');
        $diskName = PublicStorage::diskName($disk);
        $storage = PublicStorage::disk($diskName);

        if (config("filesystems.disks.{$diskName}.driver") === 'local') {
            $storage->makeDirectory($directory);
        }

        $extension = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
        $filename = $prefix . '_' . Str::random(10) . '.' . strtolower($extension);

        $storedPath = $storage->putFileAs($directory, $file, $filename);

        if ($storedPath === false) {
            abort(500, "Failed to store uploaded file in {$directory}.");
        }

        if ($previousFile) {
            $this->deletePublicFile($directory, $previousFile, $diskName);
        }

        return $filename;
    }

    /**
     * Delete a file from the active public disk if a valid path can be resolved.
     */
    protected function deletePublicFile(string $directory, ?string $storedValue, ?string $disk = null): void
    {
        $relativePath = PublicStorage::relativePath($directory, $storedValue);

        if ($relativePath !== null) {
            PublicStorage::disk($disk)->delete($relativePath);
        }
    }
}
