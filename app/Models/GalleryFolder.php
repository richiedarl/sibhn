<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GalleryFolder extends Model
{
    use SoftDeletes;

    public const SOURCE_GOOGLE_DRIVE = 'google_drive';

    public const SOURCE_LOCAL = 'local_archive';

    public const SOURCE_MIXED = 'mixed';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'location',
        'year',
        'source_type',
        'google_drive_folder_url',
        'google_drive_folder_id',
        'programme_id',
        'story_id',
        'cover_image_path',
        'show_on_home',
        'show_on_impact',
        'show_on_programmes',
        'show_on_stories',
        'is_published',
        'sort_order',
        'last_synced_at',
        'last_sync_status',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'show_on_home' => 'boolean',
            'show_on_impact' => 'boolean',
            'show_on_programmes' => 'boolean',
            'show_on_stories' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
            'last_synced_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('year')->orderBy('id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(GalleryItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function visibleItems(): HasMany
    {
        return $this->hasMany(GalleryItem::class)
            ->where('is_visible', true)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicArray(bool $includeItems = true): array
    {
        $items = $includeItems
            ? $this->relationLoaded('visibleItems')
                ? $this->visibleItems
                : $this->visibleItems()->get()
            : collect();

        $photoCount = $items->where('media_type', GalleryItem::TYPE_IMAGE)->count();
        $videoCount = $items->where('media_type', GalleryItem::TYPE_VIDEO)->count();

        $coverUrl = null;
        if ($this->cover_image_path) {
            $coverUrl = str_starts_with($this->cover_image_path, 'http')
                ? $this->cover_image_path
                : asset('storage/'.ltrim($this->cover_image_path, '/'));
        } elseif ($items->isNotEmpty()) {
            $firstVisual = $items->firstWhere('media_type', GalleryItem::TYPE_IMAGE) ?? $items->first();
            $coverUrl = $firstVisual?->resolvedThumbUrl();
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'location' => $this->location,
            'year' => $this->year,
            'source_type' => $this->source_type,
            'google_drive_folder_url' => $this->google_drive_folder_url,
            'programme_slug' => $this->programme?->is_published ? $this->programme->slug : null,
            'programme_title' => $this->programme?->is_published ? $this->programme->short_title : null,
            'story_slug' => ($this->story !== null && $this->story->status === Story::STATUS_PUBLISHED) ? $this->story->slug : null,
            'cover_url' => $coverUrl,
            'total_count' => $items->count(),
            'photo_count' => $photoCount,
            'video_count' => $videoCount,
            'items' => $items->map(fn (GalleryItem $item): array => $item->toPublicArray($this))->values()->all(),
        ];
    }
}
