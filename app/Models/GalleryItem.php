<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryItem extends Model
{
    public const TYPE_IMAGE = 'image';

    public const TYPE_VIDEO = 'video';

    public const SOURCE_LOCAL = 'local';

    public const SOURCE_GOOGLE_DRIVE = 'google_drive';

    public const SOURCE_UPLOAD = 'upload';

    protected $fillable = [
        'gallery_folder_id',
        'title',
        'original_filename',
        'caption',
        'media_type',
        'source_type',
        'local_path',
        'local_thumb_path',
        'drive_file_id',
        'external_url',
        'thumb_url',
        'zoom_url',
        'embed_url',
        'mime_type',
        'width',
        'height',
        'is_visible',
        'is_featured',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'is_visible' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(GalleryFolder::class, 'gallery_folder_id');
    }

    public function resolvedThumbUrl(): ?string
    {
        if (! empty($this->local_thumb_path)) {
            return asset('storage/'.ltrim($this->local_thumb_path, '/'));
        }

        if ($this->media_type === self::TYPE_IMAGE && ! empty($this->local_path)) {
            return asset('storage/'.ltrim($this->local_path, '/'));
        }

        if (! empty($this->thumb_url)) {
            return $this->thumb_url;
        }

        if (! empty($this->drive_file_id)) {
            return "https://drive.google.com/thumbnail?id={$this->drive_file_id}&sz=w900";
        }

        return null;
    }

    public function resolvedFullUrl(): ?string
    {
        if ($this->media_type === self::TYPE_VIDEO && ! empty($this->local_path)) {
            return asset('storage/'.ltrim($this->local_path, '/'));
        }

        if ($this->media_type === self::TYPE_IMAGE && ! empty($this->local_path)) {
            return asset('storage/'.ltrim($this->local_path, '/'));
        }

        if (! empty($this->zoom_url)) {
            return $this->zoom_url;
        }

        if (! empty($this->drive_file_id)) {
            return "https://drive.google.com/thumbnail?id={$this->drive_file_id}&sz=w2000";
        }

        return $this->resolvedThumbUrl();
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicArray(?GalleryFolder $folder = null): array
    {
        $owner = $folder ?? $this->folder;
        $fallbackThumb = ! empty($this->drive_file_id)
            ? "https://lh3.googleusercontent.com/d/{$this->drive_file_id}=w900"
            : null;
        $fallbackFull = ! empty($this->drive_file_id)
            ? "https://lh3.googleusercontent.com/d/{$this->drive_file_id}=w2000"
            : null;

        return [
            'id' => $this->id,
            'folder_id' => $this->gallery_folder_id,
            'folder_name' => $owner?->name ?? 'SIBHN Outreach',
            'folder_slug' => $owner?->slug ?? '',
            'year' => $owner?->year,
            'location' => $owner?->location,
            'title' => $this->title,
            'caption' => $this->caption ?: ($owner?->location ? "{$this->title} · {$owner->location}" : $this->title),
            'filename' => $this->original_filename,
            'media_type' => $this->media_type,
            'is_video' => $this->media_type === self::TYPE_VIDEO,
            'is_local_video' => $this->media_type === self::TYPE_VIDEO && ! empty($this->local_path),
            'source_type' => $this->source_type,
            'thumb_url' => $this->resolvedThumbUrl(),
            'fallback_thumb_url' => $fallbackThumb,
            'full_url' => $this->resolvedFullUrl(),
            'fallback_full_url' => $fallbackFull,
            'embed_url' => $this->embed_url ?: ($this->drive_file_id ? "https://drive.google.com/file/d/{$this->drive_file_id}/preview" : null),
            'external_url' => $this->external_url ?: ($this->drive_file_id ? "https://drive.google.com/file/d/{$this->drive_file_id}/view" : null),
            'mime_type' => $this->mime_type,
            'width' => $this->width ?? 1200,
            'height' => $this->height ?? 900,
            'is_featured' => (bool) $this->is_featured,
        ];
    }
}
