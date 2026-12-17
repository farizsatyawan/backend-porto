<?php

namespace App\Models;

use App\Models\Concerns\HasPublicStorageUrl;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use HasPublicStorageUrl;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'headline',
        'sub_headline',
        'description',
        'profile_photo',
        'resume_pdf',
        'github_link',
        'linkedin_link',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
        'resume_pdf_url',
    ];

    /**
     * Get the public URL for the profile photo.
     */
    public function getProfilePhotoUrlAttribute(): ?string
    {
        return $this->buildPublicStorageUrl('profiles', $this->profile_photo);
    }

    /**
     * Get the public URL for the resume PDF.
     */
    public function getResumePdfUrlAttribute(): ?string
    {
        return $this->buildPublicStorageUrl('resumes', $this->resume_pdf);
    }
}
