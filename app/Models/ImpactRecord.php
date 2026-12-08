<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImpactRecord extends Model
{
    use SoftDeletes;

    public const TYPE_TIMELINE = 'timeline';

    public const TYPE_JUSTICE = 'justice_featured';

    protected $fillable = [
        'programme_id',
        'story_id',
        'media_id',
        'record_type',
        'title',
        'year',
        'location',
        'lga_community',
        'description',
        'highlights',
        'beneficiary_figure',
        'is_featured',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'highlights' => 'array',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'programme_id');
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class, 'story_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class, 'impact_record_id');
    }
}
