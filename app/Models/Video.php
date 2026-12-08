<?php

namespace App\Models;

use App\Support\VideoPlatform;
use App\Support\VideoUploadHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Video extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const PROVIDER_YOUTUBE = VideoPlatform::PROVIDER_YOUTUBE;

    public const PROVIDER_GOOGLE_DRIVE = VideoPlatform::PROVIDER_GOOGLE_DRIVE;

    public const PROVIDER_UPLOAD = VideoPlatform::PROVIDER_UPLOAD;

    public const DISPLAY_LOCATIONS = [
        'show_on_home' => 'Home page',
        'show_on_impact' => 'Impact page',
        'show_on_programmes_index' => 'Programmes overview page',
        'show_on_programme_detail' => 'Individual programme page (requires programme association)',
        'show_on_stories_index' => 'Stories overview page',
        'show_on_story_detail' => 'Individual story page (requires story association)',
    ];

    protected $fillable = [
        'title',
        'description',
        'provider',
        'video_url',
        'external_video_id',
        'google_drive_url',
        'google_drive_file_id',
        'uploaded_video_disk',
        'uploaded_video_path',
        'uploaded_original_filename',
        'uploaded_mime_type',
        'uploaded_file_size',
        'thumbnail_media_id',
        'intervention_year',
        'intervention_date',
        'programme_id',
        'impact_record_id',
        'story_id',
        'show_on_home',
        'show_on_impact',
        'show_on_programmes_index',
        'show_on_programme_detail',
        'show_on_stories_index',
        'show_on_story_detail',
        'is_featured',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'intervention_year' => 'integer',
            'intervention_date' => 'date',
            'uploaded_file_size' => 'integer',
            'show_on_home' => 'boolean',
            'show_on_impact' => 'boolean',
            'show_on_programmes_index' => 'boolean',
            'show_on_programme_detail' => 'boolean',
            'show_on_stories_index' => 'boolean',
            'show_on_story_detail' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('intervention_year')
            ->orderByDesc('intervention_date')
            ->orderByDesc('id');
    }

    public function thumbnail(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'thumbnail_media_id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'programme_id');
    }

    public function impactRecord(): BelongsTo
    {
        return $this->belongsTo(ImpactRecord::class, 'impact_record_id');
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class, 'story_id');
    }

    public function resolvedProvider(): string
    {
        return $this->provider ?: self::PROVIDER_GOOGLE_DRIVE;
    }

    public function isUploaded(): bool
    {
        return $this->resolvedProvider() === self::PROVIDER_UPLOAD;
    }

    public function providerLabel(): string
    {
        return VideoPlatform::providerLabel($this->resolvedProvider());
    }

    public function resolvedVideoId(): string
    {
        return (string) ($this->external_video_id ?: $this->google_drive_file_id);
    }

    public function resolvedSourceUrl(): string
    {
        if ($this->isUploaded()) {
            return (string) ($this->uploadedVideoUrl() ?? '');
        }

        return (string) ($this->video_url ?: $this->google_drive_url);
    }

    public function uploadedVideoUrl(): ?string
    {
        if (! $this->isUploaded() || ! filled($this->uploaded_video_path)) {
            return null;
        }

        $disk = $this->uploaded_video_disk ?: (string) config('sibhn.video_upload.disk', 'public');

        if ($disk === 'public') {
            return asset('storage/'.ltrim((string) $this->uploaded_video_path, '/'));
        }

        return Storage::disk($disk)->url((string) $this->uploaded_video_path);
    }

    public function embedUrl(): ?string
    {
        if ($this->isUploaded()) {
            return null;
        }

        $id = $this->resolvedVideoId();

        return $id !== '' ? VideoPlatform::embedUrl($this->resolvedProvider(), $id) : null;
    }

    public function watchUrl(): ?string
    {
        if ($this->isUploaded()) {
            return $this->uploadedVideoUrl();
        }

        $id = $this->resolvedVideoId();

        return $id !== '' ? VideoPlatform::watchUrl($this->resolvedProvider(), $id) : null;
    }

    public function resolvedYear(): ?int
    {
        return $this->intervention_date?->year ?? $this->intervention_year;
    }

    public function displayDateLabel(): ?string
    {
        if ($this->intervention_date !== null) {
            return $this->intervention_date->format('j M Y');
        }

        return $this->intervention_year !== null ? (string) $this->intervention_year : null;
    }

    public function formattedFileSize(): ?string
    {
        if (! $this->isUploaded() || ! $this->uploaded_file_size) {
            return null;
        }

        return VideoUploadHelper::formatBytes($this->uploaded_file_size);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function thumbnailPayload(): ?array
    {
        if ($this->thumbnail !== null) {
            $payload = $this->thumbnail->toPublicMediaArray();
            $payload['is_external'] = false;

            return $payload;
        }

        $defaultUrl = VideoPlatform::defaultThumbnailUrl($this->resolvedProvider(), $this->resolvedVideoId());
        if ($defaultUrl !== null) {
            return [
                'src' => $defaultUrl,
                'alt' => $this->title,
                'caption' => null,
                'width' => 480,
                'height' => 360,
                'is_external' => true,
            ];
        }

        return null;
    }

    /**
     * Human-readable labels for the currently enabled display locations.
     *
     * @return list<string>
     */
    public function activeLocationLabels(): array
    {
        $shortLabels = [
            'show_on_home' => 'Home',
            'show_on_impact' => 'Impact',
            'show_on_programmes_index' => 'Programmes',
            'show_on_programme_detail' => 'Programme Detail',
            'show_on_stories_index' => 'Stories',
            'show_on_story_detail' => 'Story Detail',
        ];

        $active = [];
        foreach ($shortLabels as $column => $label) {
            if ($this->{$column}) {
                $active[] = $label;
            }
        }

        return $active;
    }

    /**
     * Format video payload for public Blade views and video player components.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'provider' => $this->resolvedProvider(),
            'provider_label' => $this->providerLabel(),
            'is_uploaded' => $this->isUploaded(),
            'file_id' => $this->isUploaded() ? null : $this->resolvedVideoId(),
            'embed_url' => $this->embedUrl(),
            'watch_url' => $this->watchUrl(),
            'video_file_url' => $this->uploadedVideoUrl(),
            'mime_type' => $this->uploaded_mime_type,
            'original_filename' => $this->uploaded_original_filename,
            'file_size' => $this->uploaded_file_size,
            'formatted_file_size' => $this->formattedFileSize(),
            'year' => $this->resolvedYear(),
            'intervention_date' => $this->intervention_date?->toDateString(),
            'display_date' => $this->displayDateLabel(),
            'is_featured' => $this->is_featured,
            'thumbnail' => $this->thumbnailPayload(),
            'programme_title' => $this->programme?->is_published ? $this->programme->short_title : null,
            'programme_slug' => $this->programme?->is_published ? $this->programme->slug : null,
            'impact_title' => $this->impactRecord?->is_published ? $this->impactRecord->title : null,
            'story_title' => ($this->story !== null && $this->story->status === Story::STATUS_PUBLISHED) ? $this->story->title : null,
            'story_slug' => ($this->story !== null && $this->story->status === Story::STATUS_PUBLISHED) ? $this->story->slug : null,
        ];
    }
}
