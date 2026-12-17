<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Public storage subdirectories that must exist on boot.
     *
     * @var array<int, string>
     */
    private const PUBLIC_STORAGE_DIRECTORIES = [
        'profiles',
        'resumes',
        'projects',
        'certificates',
        'skills',
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->ensurePublicStorageReady();
    }

    /**
     * Ensure public storage directories and symlink exist safely.
     */
    private function ensurePublicStorageReady(): void
    {
        $publicRoot = storage_path('app/public');

        try {
            File::ensureDirectoryExists($publicRoot, 0755, true);

            $publicDisk = Storage::disk('public');
            foreach (self::PUBLIC_STORAGE_DIRECTORIES as $directory) {
                $publicDisk->makeDirectory($directory);
            }
        } catch (\Throwable) {
            // Avoid crashing boot if storage is temporarily read-only during build steps.
        }

        $this->ensurePublicStorageSymlink($publicRoot);
    }

    /**
     * Create the public/storage symlink if missing without crashing restricted environments.
     */
    private function ensurePublicStorageSymlink(string $target): void
    {
        $link = public_path('storage');

        try {
            // Remove broken symlink (e.g. stale container build target) before recreating.
            if (is_link($link) && ! file_exists($link)) {
                @unlink($link);
            }

            if (! file_exists($link) && ! is_link($link)) {
                File::ensureDirectoryExists(dirname($link), 0755, true);
                File::link($target, $link);
            }
        } catch (\Throwable) {
            // Environments without symlink support rely on the /storage/{path} fallback route.
        }
    }
}
