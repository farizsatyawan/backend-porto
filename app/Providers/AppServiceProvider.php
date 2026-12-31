<?php

namespace App\Providers;

use App\Support\PublicStorage;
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
     * Ensure local public storage directories exist when using the local public disk.
     */
    private function ensurePublicStorageReady(): void
    {
        if (PublicStorage::diskName() !== 'public') {
            return;
        }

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
    }
}
