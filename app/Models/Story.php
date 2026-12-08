<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Story extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'programme_id',
        'media_id',
        'title',
        'slug',
        'category',
        'location',
        'excerpt',
        'content',
        'published_label',
        'published_at',
        'status',
        'is_featured',
        'seo_title',
        'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'date',
            'is_featured' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhereDate('published_at', '<=', now()->toDateString());
            });
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'programme_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    public function impactRecords(): HasMany
    {
        return $this->hasMany(ImpactRecord::class, 'story_id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class, 'story_id');
    }

    /**
     * Split plain-text prose content into clean paragraphs for Blade rendering.
     *
     * @return list<string>
     */
    public function paragraphs(): array
    {
        $parts = preg_split("/\r\n\r\n|\n\n|\r\r/", trim((string) $this->content)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn (string $p): bool => $p !== ''));
    }
}
