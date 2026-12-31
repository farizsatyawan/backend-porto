<?php

namespace App\Http\Controllers;

use App\Support\PublicStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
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

        try {
            $storedPath = $storage->putFileAs($directory, $file, $filename);
        } catch (\Throwable $e) {
            $this->logStorageError('upload', $diskName, $directory, $e->getMessage());
            $detail = config('app.debug') ? ' (' . $e->getMessage() . ')' : '';
            abort(500, "Failed to store uploaded file in {$directory}.{$detail}");
        }

        if ($storedPath === false) {
            $this->logStorageError('upload', $diskName, $directory, 'putFileAs returned false');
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
            $diskName = PublicStorage::diskName($disk);

            try {
                PublicStorage::disk($diskName)->delete($relativePath);
            } catch (\Throwable $e) {
                $this->logStorageError('delete', $diskName, $relativePath, $e->getMessage());
            }
        }
    }

    /**
     * Emit storage errors to both stderr (for container/Wasmer logs) and Laravel log.
     */
    private function logStorageError(string $operation, string $diskName, string $target, string $message): void
    {
        error_log("[PublicStorage:{$operation}] disk={$diskName} target={$target} error={$message}");

        try {
            Log::error("PublicStorage {$operation} failed", [
                'disk' => $diskName,
                'target' => $target,
                'error' => $message,
            ]);
        } catch (\Throwable) {
            // Ignore log write failure on read-only local filesystems.
        }
    }
}
