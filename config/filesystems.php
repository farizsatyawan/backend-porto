<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Public Asset Disk
    |--------------------------------------------------------------------------
    |
    | Optional override for uploaded public assets (profiles, resumes, projects).
    | When unset, uses FILESYSTEM_DISK (falling back to "public" when default is "local").
    |
    */

    'public_disk' => env('PUBLIC_FILESYSTEM_DISK'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            // Disabled so Laravel's storage.local route does not override the public /storage/{path} fallback route.
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => true,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'bucket' => env('AWS_BUCKET'),
            'url' => \App\Support\PublicStorage::s3PublicUrl(
                env('SUPABASE_PUBLIC_URL') ?: env('AWS_URL'),
                env('AWS_ENDPOINT'),
                env('AWS_BUCKET'),
            ),
            'endpoint' => rtrim((string) env('AWS_ENDPOINT'), '/') ?: null,
            // Default true for path-style S3 endpoints such as Supabase Storage S3 (/storage/v1/s3).
            'use_path_style_endpoint' => filter_var(env('AWS_USE_PATH_STYLE_ENDPOINT', true), FILTER_VALIDATE_BOOL),
            'request_checksum_calculation' => env('AWS_REQUEST_CHECKSUM_CALCULATION', 'when_required'),
            'response_checksum_validation' => env('AWS_RESPONSE_CHECKSUM_VALIDATION', 'when_required'),
            'visibility' => env('AWS_VISIBILITY', 'private'),
            'options' => [
                'before_upload' => [\App\Support\PublicStorage::class, 'stripUnsupportedAcl'],
            ],
            'http' => \App\Support\PublicStorage::s3HttpOptions(),
            'throw' => true,
            'report' => true,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
