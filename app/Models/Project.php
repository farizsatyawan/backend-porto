<?php

namespace App\Models;

use App\Models\Concerns\HasPublicStorageUrl;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasPublicStorageUrl;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'description',
        'image',
        'github_url',
        'demo_url',
        'tech_stack',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'image_url',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tech_stack' => 'array',
        ];
    }

    /**
     * Get the public URL for the project image.
     */
    public function getImageUrlAttribute(): ?string
    {
        return $this->buildPublicStorageUrl('projects', $this->image);
    }
}
