<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use App\Support\PublicStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_filesystem_config_and_boot_directories_are_configured(): void
    {
        $this->assertFalse(config('filesystems.disks.local.serve'));
        $this->assertSame(storage_path('app/public'), config('filesystems.disks.public.root'));
        $this->assertSame(
            rtrim((string) env('APP_URL', 'http://localhost'), '/') . '/storage',
            config('filesystems.disks.public.url')
        );

        foreach (['profiles', 'resumes', 'projects', 'certificates', 'skills'] as $directory) {
            $this->assertDirectoryExists(storage_path('app/public/' . $directory));
        }
    }

    public function test_fallback_storage_route_serves_files_with_expected_mime_types(): void
    {
        Storage::fake('public');

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        Storage::disk('public')->put('profiles/avatar.png', $pngBytes);
        Storage::disk('public')->put('resumes/cv.pdf', '%PDF-1.4 fake pdf content');

        $imageResponse = $this->get('/storage/profiles/avatar.png');
        $imageResponse->assertOk();
        $imageResponse->assertHeader('Content-Type', 'image/png');

        $pdfResponse = $this->get('/storage/resumes/cv.pdf');
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');

        $this->get('/storage/profiles/missing.png')->assertNotFound();
        $this->get('/storage/../.env')->assertNotFound();
    }

    public function test_profile_upload_update_and_delete_manage_public_files_safely(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());

        $photo = UploadedFile::fake()->image('avatar.png', 100, 100);
        $resume = UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf');

        $createResponse = $this->post('/api/profiles', [
            'headline'      => 'Fullstack Developer',
            'profile_photo' => $photo,
            'resume_pdf'    => $resume,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('success', true);

        $profile = Profile::firstOrFail();
        $oldPhoto = $profile->profile_photo;
        $oldResume = $profile->resume_pdf;

        $this->assertNotNull($oldPhoto);
        $this->assertNotNull($oldResume);
        Storage::disk('public')->assertExists('profiles/' . $oldPhoto);
        Storage::disk('public')->assertExists('resumes/' . $oldResume);
        $this->assertStringEndsWith('/storage/profiles/' . $oldPhoto, (string) $createResponse->json('data.profile_photo_url'));
        $this->assertStringEndsWith('/storage/resumes/' . $oldResume, (string) $createResponse->json('data.resume_pdf_url'));

        // Updating only text fields must preserve existing filenames and files
        $textUpdateResponse = $this->post('/api/profiles/' . $profile->id, [
            'headline'      => 'Updated Headline',
            'profile_photo' => null,
            'resume_pdf'    => null,
        ]);

        $textUpdateResponse->assertOk()
            ->assertJsonPath('data.headline', 'Updated Headline')
            ->assertJsonPath('data.profile_photo', $oldPhoto)
            ->assertJsonPath('data.resume_pdf', $oldResume);

        // Uploading new files must remove the old files
        $newPhoto = UploadedFile::fake()->image('avatar2.jpg', 100, 100);
        $newResume = UploadedFile::fake()->create('resume2.pdf', 120, 'application/pdf');

        $fileUpdateResponse = $this->post('/api/profiles/' . $profile->id, [
            'profile_photo' => $newPhoto,
            'resume_pdf'    => $newResume,
        ]);

        $fileUpdateResponse->assertOk();
        $profile->refresh();

        $this->assertNotSame($oldPhoto, $profile->profile_photo);
        $this->assertNotSame($oldResume, $profile->resume_pdf);
        Storage::disk('public')->assertMissing('profiles/' . $oldPhoto);
        Storage::disk('public')->assertMissing('resumes/' . $oldResume);
        Storage::disk('public')->assertExists('profiles/' . $profile->profile_photo);
        Storage::disk('public')->assertExists('resumes/' . $profile->resume_pdf);

        // Deleting profile removes associated files
        $this->delete('/api/profiles/' . $profile->id)->assertOk();
        Storage::disk('public')->assertMissing('profiles/' . $profile->profile_photo);
        Storage::disk('public')->assertMissing('resumes/' . $profile->resume_pdf);
    }

    public function test_project_upload_update_and_delete_manage_public_image_safely(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());

        $image = UploadedFile::fake()->image('project.png', 200, 200);

        $createResponse = $this->post('/api/projects', [
            'title' => 'Portfolio API',
            'image' => $image,
        ]);

        $createResponse->assertCreated();
        $project = Project::firstOrFail();
        $oldImage = $project->image;

        Storage::disk('public')->assertExists('projects/' . $oldImage);
        $this->assertStringEndsWith('/storage/projects/' . $oldImage, (string) $createResponse->json('data.image_url'));

        $newImage = UploadedFile::fake()->image('project2.webp', 200, 200);
        $this->post('/api/projects/' . $project->id, [
            'image' => $newImage,
        ])->assertOk();

        $project->refresh();
        Storage::disk('public')->assertMissing('projects/' . $oldImage);
        Storage::disk('public')->assertExists('projects/' . $project->image);

        $this->delete('/api/projects/' . $project->id)->assertOk();
        Storage::disk('public')->assertMissing('projects/' . $project->image);
    }

    public function test_view_certificate_serves_pdf_from_public_disk(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('certificates/sample_cert.pdf', '%PDF-1.4 cert content');

        $response = $this->get('/api/view-certificate/sample_cert');
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');

        $this->get('/api/view-certificate/nonexistent')->assertNotFound();
    }

    public function test_s3_disk_configuration_and_upload_lifecycle(): void
    {
        $this->assertSame('s3', config('filesystems.disks.s3.driver'));
        $this->assertSame(env('AWS_VISIBILITY', 'private'), config('filesystems.disks.s3.visibility'));
        $this->assertSame(
            filter_var(env('AWS_USE_PATH_STYLE_ENDPOINT', true), FILTER_VALIDATE_BOOL),
            config('filesystems.disks.s3.use_path_style_endpoint')
        );
        $this->assertSame('when_required', config('filesystems.disks.s3.request_checksum_calculation'));
        $this->assertSame('when_required', config('filesystems.disks.s3.response_checksum_validation'));
        $this->assertSame(
            'profiles/avatar.png',
            PublicStorage::relativePath('profiles', 'https://xyz.supabase.co/storage/v1/object/public/portfolio/profiles/avatar.png')
        );
        $this->assertSame(
            'https://xyz.supabase.co/storage/v1/object/public/porto-assets',
            PublicStorage::s3PublicUrl(null, 'https://xyz.storage.supabase.co/storage/v1/s3', 'porto-assets')
        );
        $this->assertSame(
            'https://cdn.example.com',
            PublicStorage::s3PublicUrl('https://cdn.example.com/', 'https://xyz.storage.supabase.co/storage/v1/s3', 'porto-assets')
        );

        config(['filesystems.disks.s3.endpoint' => 'https://xyz.storage.supabase.co/storage/v1/s3']);
        $command = new \Aws\Command('PutObject', [
            'Bucket' => 'porto-assets',
            'Key' => 'profiles/avatar.png',
            'ACL' => 'public-read',
        ]);
        PublicStorage::stripUnsupportedAcl($command);
        $this->assertFalse(isset($command['ACL']));

        $httpOptions = PublicStorage::s3HttpOptions();
        $this->assertArrayHasKey('verify', $httpOptions);
        $this->assertFileExists($httpOptions['verify']);

        config(['filesystems.default' => 'local', 'filesystems.public_disk' => null]);
        $this->assertSame('public', PublicStorage::diskName());

        config(['filesystems.default' => 's3', 'filesystems.public_disk' => null]);
        $this->assertSame('s3', PublicStorage::diskName());

        Storage::fake('s3');
        Sanctum::actingAs(User::factory()->create());

        $photo = UploadedFile::fake()->image('r2-avatar.png', 100, 100);
        $resume = UploadedFile::fake()->create('r2-resume.pdf', 100, 'application/pdf');

        $createResponse = $this->post('/api/profiles', [
            'headline'      => 'R2 Developer',
            'profile_photo' => $photo,
            'resume_pdf'    => $resume,
        ]);

        $createResponse->assertCreated();
        $profile = Profile::firstOrFail();

        Storage::disk('s3')->assertExists('profiles/' . $profile->profile_photo);
        Storage::disk('s3')->assertExists('resumes/' . $profile->resume_pdf);

        $getResponse = $this->get('/api/profiles');
        $getResponse->assertOk()
            ->assertJsonPath('data.0.profile_photo_url', Storage::disk('s3')->url('profiles/' . $profile->profile_photo))
            ->assertJsonPath('data.0.resume_pdf_url', Storage::disk('s3')->url('resumes/' . $profile->resume_pdf));

        $oldPhoto = $profile->profile_photo;
        $this->post('/api/profiles/' . $profile->id, [
            'profile_photo' => UploadedFile::fake()->image('r2-avatar-2.png', 100, 100),
        ])->assertOk();

        $profile->refresh();
        Storage::disk('s3')->assertMissing('profiles/' . $oldPhoto);
        Storage::disk('s3')->assertExists('profiles/' . $profile->profile_photo);

        $this->delete('/api/profiles/' . $profile->id)->assertOk();
        Storage::disk('s3')->assertMissing('profiles/' . $profile->profile_photo);
        Storage::disk('s3')->assertMissing('resumes/' . $profile->resume_pdf);

        Storage::disk('s3')->put('profiles/legacy_link.jpeg', 'img-bytes');
        $this->get('/storage/profiles/legacy_link.jpeg')
            ->assertRedirect(Storage::disk('s3')->url('profiles/legacy_link.jpeg'));
    }
}
