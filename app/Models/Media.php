<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = [
        'title',
        'disk',
        'path',
        'filename',
        'mime_type',
        'size_bytes',
        'width',
        'height',
        'alt_text',
        'caption',
        'is_placeholder',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'is_placeholder' => 'boolean',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function programmes(): HasMany
    {
        return $this->hasMany(Programme::class, 'media_id');
    }

    public function stories(): HasMany
    {
        return $this->hasMany(Story::class, 'media_id');
    }

    public function impactRecords(): HasMany
    {
        return $this->hasMany(ImpactRecord::class, 'media_id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class, 'thumbnail_media_id');
    }

    public function blogAuthorPhotos(): HasMany
    {
        return $this->hasMany(BlogAuthor::class, 'media_id');
    }

    public function blogFeaturedPosts(): HasMany
    {
        return $this->hasMany(BlogPost::class, 'featured_media_id');
    }

    public function blogOgPosts(): HasMany
    {
        return $this->hasMany(BlogPost::class, 'og_media_id');
    }

    /**
     * Publicly resolvable asset path relative to the web root (for asset()).
     */
    public function publicRelativePath(): string
    {
        if ($this->disk === 'public') {
            return 'storage/'.ltrim($this->path, '/');
        }

        return ltrim($this->path, '/');
    }

    public function url(): string
    {
        return asset($this->publicRelativePath());
    }

    public function formattedSize(): string
    {
        if ($this->size_bytes <= 0) {
            return '—';
        }

        if ($this->size_bytes >= 1048576) {
            return number_format($this->size_bytes / 1048576, 2).' MB';
        }

        return number_format(max(1, (int) round($this->size_bytes / 1024))).' KB';
    }

    public function usageCount(): int
    {
        $usedInSettings = Setting::query()
            ->where('key', 'logo_media_id')
            ->where('value', (string) $this->id)
            ->count();

        return $this->programmes()->withTrashed()->count()
            + $this->stories()->withTrashed()->count()
            + $this->impactRecords()->withTrashed()->count()
            + $this->videos()->withTrashed()->count()
            + $this->blogAuthorPhotos()->count()
            + $this->blogFeaturedPosts()->withTrashed()->count()
            + $this->blogOgPosts()->withTrashed()->count()
            + $usedInSettings;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicMediaArray(): array
    {
        return [
            'src' => $this->publicRelativePath(),
            'alt' => $this->alt_text,
            'caption' => $this->caption,
            'width' => $this->width ?? 1200,
            'height' => $this->height ?? 900,
            'is_placeholder' => (bool) $this->is_placeholder,
        ];
    }
}
